<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Core\View;
use RuntimeException;
use Throwable;

class PurchaseController extends BaseController
{
    /**
     * Purchase list.
     * Staff: all purchases (filterable by customer), edit/delete unsettled only.
     * Customer: own purchases only, grouped by date, insert-only (no actions).
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $isStaff = Auth::isStaff();

        $selectedCustomerId = $this->get('customer_id');
        $params = [];
        $where = [];

        if (!$isStaff) {
            // Customers are hard-scoped to their own rows server-side.
            $where[] = 'p.customer_id = ?';
            $params[] = Auth::id();
        } elseif ($selectedCustomerId !== null && $selectedCustomerId !== '' && is_numeric($selectedCustomerId)) {
            $where[] = 'p.customer_id = ?';
            $params[] = (int) $selectedCustomerId;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $purchases = $db->query(
            "SELECT p.*, u.name AS customer_name, pr.name AS product_name, pr.unit
             FROM purchases p
             JOIN users u ON u.id = p.customer_id
             JOIN products pr ON pr.id = p.product_id
             {$whereSql}
             ORDER BY p.purchase_date DESC, p.purchase_time DESC, p.id DESC",
            $params
        );

        $customers = $isStaff
            ? $db->query("SELECT id, name FROM users WHERE role = 'customer' ORDER BY name")
            : [];

        $this->view('purchases/index', [
            'title' => $isStaff ? 'Purchases' : 'My Purchases',
            'purchases' => $purchases,
            'customers' => $customers,
            'selectedCustomerId' => $selectedCustomerId,
            'isStaff' => $isStaff,
        ]);
    }

    /**
     * Log purchase form.
     * Admin/Manager pick any customer; Customer is self only (server-enforced).
     */
    public function create(): void
    {
        $db = Database::getInstance();
        $isStaff = Auth::isStaff();

        $customers = $isStaff
            ? $db->query("SELECT id, name FROM users WHERE role = 'customer' AND status = 'active' ORDER BY name")
            : [];

        $products = $db->query("SELECT * FROM products WHERE status = 'active' ORDER BY created_at ASC, id ASC");

        $this->view('purchases/create', [
            'title' => 'New Purchase',
            'customers' => $customers,
            'products' => $products,
            'isStaff' => $isStaff,
        ]);
    }

    /**
     * Store cart purchase items. No price at entry: date + product + quantity only.
     */
    public function store(): void
    {
        $this->csrfCheck();

        $db = Database::getInstance();
        $isStaff = Auth::isStaff();

        // Customer role can ONLY log purchases for themselves; Staff must select a customer.
        if ($isStaff) {
            $rawCustomerId = $this->post('customer_id');
            if ($rawCustomerId === null || $rawCustomerId === '' || (int) $rawCustomerId <= 0) {
                View::flash('error', 'Please select a customer.');
                $this->redirect('/purchases/create');
                return;
            }
            $customerId = (int) $rawCustomerId;
        } else {
            $customerId = (int) Auth::id();
        }

        $data = $this->purchaseHeaderData($customerId);

        $validator = new Validator();
        $valid = $validator->validate($data, [
            'customer_id' => 'required|numeric|min:1',
            'purchase_date' => 'required|date',
            'purchase_time' => 'required|time',
        ]);

        if (!$valid) {
            View::flash('error', $validator->firstError());
            $this->redirect('/purchases/create');
            return;
        }

        $items = $this->cartItemsFromRequest($this->post('items', []));

        if ($items === []) {
            View::flash('error', 'Add at least one product to the cart.');
            $this->redirect('/purchases/create');
            return;
        }

        $itemError = $this->validateCartItems($items);

        if ($itemError !== null) {
            View::flash('error', $itemError);
            $this->redirect('/purchases/create');
            return;
        }

        $items = $this->normalizeCartItems($items);

        $customer = $db->fetchOne(
            "SELECT id FROM users WHERE id = ? AND role = 'customer' AND status = 'active'",
            [$data['customer_id']]
        );

        if (!$customer) {
            View::flash('error', 'Invalid customer.');
            $this->redirect('/purchases/create');
            return;
        }

        // No future dates.
        if ($data['purchase_date'] > date('Y-m-d')) {
            View::flash('error', 'Purchase date cannot be in the future.');
            $this->redirect('/purchases/create');
            return;
        }

        // Normalize HH:MM to HH:MM:SS.
        if (strlen((string) $data['purchase_time']) === 5) {
            $data['purchase_time'] .= ':00';
        }

        try {
            $db->beginTransaction();

            foreach ($items as $item) {
                $product = $db->fetchOne(
                    "SELECT id FROM products WHERE id = ? AND status = 'active'",
                    [$item['product_id']]
                );

                if (!$product) {
                    throw new RuntimeException('One or more selected products are no longer active.');
                }

                $db->insert(
                    'INSERT INTO purchases (customer_id, product_id, quantity, purchase_date, purchase_time, created_by)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $data['customer_id'],
                        $item['product_id'],
                        $item['quantity'],
                        $data['purchase_date'],
                        $data['purchase_time'],
                        Auth::id(),
                    ]
                );
            }

            $db->commit();
        } catch (Throwable $e) {
            if ($db->getPdo()->inTransaction()) {
                $db->rollBack();
            }

            View::flash('error', $e->getMessage() ?: 'Unable to save purchase cart.');
            $this->redirect('/purchases/create');
            return;
        }

        View::flash('success', count($items) . ' purchase item(s) logged successfully.');
        $this->redirect('/purchases');
    }

    private function purchaseHeaderData(int $customerId): array
    {
        return [
            'customer_id' => $customerId,
            'purchase_date' => $this->post('purchase_date'),
            'purchase_time' => $this->post('purchase_time'),
        ];
    }

    private function cartItemsFromRequest($items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $cartItems = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $productId = $item['product_id'] ?? null;
            $quantity = $item['quantity'] ?? null;

            if ($productId === null || $quantity === null) {
                continue;
            }

            $cartItems[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
            ];
        }

        return $cartItems;
    }

    private function normalizeCartItems(array $items): array
    {
        $cartItems = [];

        foreach ($items as $item) {
            $key = (string) (int) $item['product_id'];

            if (!isset($cartItems[$key])) {
                $cartItems[$key] = [
                    'product_id' => (int) $item['product_id'],
                    'quantity' => 0.0,
                ];
            }

            $cartItems[$key]['quantity'] += (float) $item['quantity'];
        }

        return array_values($cartItems);
    }

    private function validateCartItems(array $items): ?string
    {
        foreach ($items as $item) {
            if (!isset($item['product_id'], $item['quantity'])) {
                return 'Invalid cart item.';
            }

            if (filter_var($item['product_id'], FILTER_VALIDATE_INT) === false) {
                return 'Invalid product selected.';
            }

            if (!is_numeric($item['quantity']) || (float) $item['quantity'] < 0.01) {
                return 'Each cart item quantity must be at least 0.01.';
            }
        }

        return null;
    }

    /**
     * Show the edit purchase form (staff only, unsettled only).
     */
    public function edit(int $id): void
    {
        $db = Database::getInstance();
        $purchase = $db->fetchOne('SELECT * FROM purchases WHERE id = ?', [$id]);

        if (!$purchase) {
            View::flash('error', 'Purchase not found.');
            $this->redirect('/purchases');
            return;
        }

        // Locked once settled.
        if ($purchase['invoice_no'] !== null) {
            View::flash('error', 'Settled purchases cannot be edited.');
            $this->redirect('/purchases');
            return;
        }

        $customers = $db->query(
            "SELECT id, name FROM users WHERE role = 'customer' AND status = 'active' ORDER BY name"
        );
        $products = $db->query("SELECT * FROM products WHERE status = 'active' ORDER BY name");

        $this->view('purchases/edit', [
            'title' => 'Edit Purchase',
            'purchase' => $purchase,
            'customers' => $customers,
            'products' => $products,
        ]);
    }

    /**
     * Update a purchase (staff only, unsettled only).
     */
    public function update(int $id): void
    {
        $this->csrfCheck();

        $db = Database::getInstance();
        $purchase = $db->fetchOne('SELECT * FROM purchases WHERE id = ?', [$id]);

        if (!$purchase) {
            View::flash('error', 'Purchase not found.');
            $this->redirect('/purchases');
            return;
        }

        if ($purchase['invoice_no'] !== null) {
            View::flash('error', 'Settled purchases cannot be edited.');
            $this->redirect('/purchases');
            return;
        }

        $data = [
            'customer_id' => $this->post('customer_id'),
            'product_id' => $this->post('product_id'),
            'quantity' => $this->post('quantity'),
            'purchase_date' => $this->post('purchase_date'),
            'purchase_time' => $this->post('purchase_time'),
        ];

        $validator = new Validator();
        $valid = $validator->validate($data, [
            'customer_id' => 'required|numeric',
            'product_id' => 'required|numeric',
            'quantity' => 'required|numeric|min:0.01',
            'purchase_date' => 'required|date',
            'purchase_time' => 'required|time',
        ]);

        if (!$valid) {
            View::flash('error', $validator->firstError());
            $this->redirect('/purchases/' . $id . '/edit');
            return;
        }

        if ($data['purchase_date'] > date('Y-m-d')) {
            View::flash('error', 'Purchase date cannot be in the future.');
            $this->redirect('/purchases/' . $id . '/edit');
            return;
        }

        if (strlen((string) $data['purchase_time']) === 5) {
            $data['purchase_time'] .= ':00';
        }

        $db->execute(
            'UPDATE purchases SET customer_id = ?, product_id = ?, quantity = ?, purchase_date = ?, purchase_time = ?, updated_by = ? WHERE id = ? AND invoice_no IS NULL',
            [
                $data['customer_id'],
                $data['product_id'],
                $data['quantity'],
                $data['purchase_date'],
                $data['purchase_time'],
                Auth::id(),
                $id,
            ]
        );

        View::flash('success', 'Purchase updated successfully.');
        $this->redirect('/purchases');
    }

    /**
     * Delete a purchase (staff only, unsettled only).
     */
    public function destroy(int $id): void
    {
        $this->csrfCheck();

        $db = Database::getInstance();
        $purchase = $db->fetchOne('SELECT * FROM purchases WHERE id = ?', [$id]);

        if (!$purchase) {
            View::flash('error', 'Purchase not found.');
            $this->redirect('/purchases');
            return;
        }

        if ($purchase['invoice_no'] !== null) {
            View::flash('error', 'Settled purchases cannot be deleted.');
            $this->redirect('/purchases');
            return;
        }

        $db->execute('DELETE FROM purchases WHERE id = ? AND invoice_no IS NULL', [$id]);

        View::flash('success', 'Purchase deleted successfully.');
        $this->redirect('/purchases');
    }
}
