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
        $selectedStatus = $this->get('status'); // 'unsettled', 'settled', or empty
        $currentSort = strtolower((string) ($this->get('sort') ?? 'desc'));
        if ($currentSort !== 'asc') {
            $currentSort = 'desc';
        }
        $orderDir = ($currentSort === 'asc') ? 'ASC' : 'DESC';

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

        if ($selectedStatus === 'unsettled') {
            $where[] = 'p.invoice_no IS NULL';
        } elseif ($selectedStatus === 'settled') {
            $where[] = 'p.invoice_no IS NOT NULL';
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $page = max(1, (int) ($this->get('page') ?? 1));
        $perPage = 10;

        $countRow = $db->fetchOne(
            "SELECT COUNT(DISTINCT p.id) AS total
             FROM purchases p
             {$whereSql}",
            $params
        );
        $totalRecords = (int) ($countRow['total'] ?? 0);
        $totalPages = max(1, (int) ceil($totalRecords / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $purchases = $db->query(
            "SELECT p.*, u.name AS customer_name,
                    COUNT(pi.id) AS total_items,
                    COALESCE(SUM(pi.quantity), 0) AS total_quantity,
                    GROUP_CONCAT(
                        CONCAT(pr.name, ' (', TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM ROUND(pi.quantity, 2))), ' ', CASE WHEN pr.unit = 'piece' THEN 'pcs' ELSE pr.unit END, ')')
                        ORDER BY pi.id SEPARATOR ', '
                    ) AS items_summary
             FROM purchases p
             JOIN users u ON u.id = p.customer_id
             LEFT JOIN purchase_items pi ON pi.purchase_id = p.id
             LEFT JOIN products pr ON pr.id = pi.product_id
             {$whereSql}
             GROUP BY p.id
             ORDER BY p.purchase_date {$orderDir}, p.purchase_time {$orderDir}, p.id {$orderDir}
             LIMIT {$perPage} OFFSET {$offset}",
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
            'selectedStatus' => $selectedStatus,
            'currentSort' => $currentSort,
            'isStaff' => $isStaff,
            'isAdmin' => Auth::isAdmin(),
            'page' => $page,
            'totalPages' => $totalPages,
            'totalRecords' => $totalRecords,
        ]);
    }

    /**
     * Show detailed purchase order view.
     */
    public function show(int $id): void
    {
        $db = Database::getInstance();
        $isStaff = Auth::isStaff();

        $purchase = $db->fetchOne(
            "SELECT p.*, u.name AS customer_name, u.phone AS customer_phone,
                    cb.name AS created_by_name
             FROM purchases p
             JOIN users u ON u.id = p.customer_id
             LEFT JOIN users cb ON cb.id = p.created_by
             WHERE p.id = ?",
            [$id]
        );

        if (!$purchase) {
            View::flash('error', 'Purchase not found.');
            $this->redirect('/purchases');
            return;
        }

        if (!$isStaff && (int) $purchase['customer_id'] !== (int) Auth::id()) {
            View::flash('error', 'Access denied.');
            $this->redirect('/purchases');
            return;
        }

        $items = $db->query(
            "SELECT pi.*, pr.name AS product_name, pr.unit, pr.short_name
             FROM purchase_items pi
             JOIN products pr ON pr.id = pi.product_id
             WHERE pi.purchase_id = ?
             ORDER BY pi.id ASC",
            [$id]
        );

        $this->view('purchases/show', [
            'title' => 'Purchase #' . $id,
            'purchase' => $purchase,
            'items' => $items,
            'isStaff' => $isStaff,
            'isAdmin' => Auth::isAdmin(),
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

            // 1. Insert master purchase header
            $purchaseId = $db->insert(
                'INSERT INTO purchases (customer_id, purchase_date, purchase_time, created_by)
                 VALUES (?, ?, ?, ?)',
                [
                    $data['customer_id'],
                    $data['purchase_date'],
                    $data['purchase_time'],
                    Auth::id(),
                ]
            );

            // 2. Insert detail line items
            foreach ($items as $item) {
                $product = $db->fetchOne(
                    "SELECT id FROM products WHERE id = ? AND status = 'active'",
                    [$item['product_id']]
                );

                if (!$product) {
                    throw new RuntimeException('One or more selected products are no longer active.');
                }

                $db->insert(
                    'INSERT INTO purchase_items (purchase_id, product_id, quantity)
                     VALUES (?, ?, ?)',
                    [
                        $purchaseId,
                        $item['product_id'],
                        $item['quantity'],
                    ]
                );
            }

            $db->commit();
        } catch (Throwable $e) {
            if ($db->getPdo()->inTransaction()) {
                $db->rollBack();
            }

            View::flash('error', $e->getMessage() ?: 'Unable to save purchase.');
            $this->redirect('/purchases/create');
            return;
        }

        View::flash('success', 'Purchase #' . $purchaseId . ' with ' . count($items) . ' item(s) logged successfully.');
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

        $items = $db->query(
            'SELECT pi.*, pr.name AS product_name, pr.unit, pr.short_name
             FROM purchase_items pi
             JOIN products pr ON pr.id = pi.product_id
             WHERE pi.purchase_id = ?
             ORDER BY pi.id ASC',
            [$id]
        );

        $customers = $db->query(
            "SELECT id, name FROM users WHERE role = 'customer' AND status = 'active' ORDER BY name"
        );
        $products = $db->query("SELECT * FROM products WHERE status = 'active' ORDER BY created_at ASC, id ASC");

        $this->view('purchases/edit', [
            'title' => 'Edit Purchase #' . $id,
            'purchase' => $purchase,
            'items' => $items,
            'customers' => $customers,
            'products' => $products,
            'isStaff' => Auth::isStaff(),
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
            'purchase_date' => $this->post('purchase_date'),
            'purchase_time' => $this->post('purchase_time'),
        ];

        $validator = new Validator();
        $valid = $validator->validate($data, [
            'customer_id' => 'required|numeric|min:1',
            'purchase_date' => 'required|date',
            'purchase_time' => 'required|time',
        ]);

        if (!$valid) {
            View::flash('error', $validator->firstError());
            $this->redirect('/purchases/' . $id . '/edit');
            return;
        }

        $items = $this->cartItemsFromRequest($this->post('items', []));

        if ($items === []) {
            View::flash('error', 'Add at least one product to the purchase.');
            $this->redirect('/purchases/' . $id . '/edit');
            return;
        }

        $itemError = $this->validateCartItems($items);
        if ($itemError !== null) {
            View::flash('error', $itemError);
            $this->redirect('/purchases/' . $id . '/edit');
            return;
        }

        $items = $this->normalizeCartItems($items);

        if ($data['purchase_date'] > date('Y-m-d')) {
            View::flash('error', 'Purchase date cannot be in the future.');
            $this->redirect('/purchases/' . $id . '/edit');
            return;
        }

        if (strlen((string) $data['purchase_time']) === 5) {
            $data['purchase_time'] .= ':00';
        }

        try {
            $db->beginTransaction();

            // 1. Update purchase header
            $db->execute(
                'UPDATE purchases SET customer_id = ?, purchase_date = ?, purchase_time = ?, updated_by = ? WHERE id = ? AND invoice_no IS NULL',
                [
                    $data['customer_id'],
                    $data['purchase_date'],
                    $data['purchase_time'],
                    Auth::id(),
                    $id,
                ]
            );

            // 2. Replace detail items
            $db->execute('DELETE FROM purchase_items WHERE purchase_id = ?', [$id]);

            foreach ($items as $item) {
                $db->insert(
                    'INSERT INTO purchase_items (purchase_id, product_id, quantity) VALUES (?, ?, ?)',
                    [
                        $id,
                        $item['product_id'],
                        $item['quantity'],
                    ]
                );
            }

            $db->commit();
        } catch (Throwable $e) {
            if ($db->getPdo()->inTransaction()) {
                $db->rollBack();
            }

            View::flash('error', $e->getMessage() ?: 'Unable to update purchase.');
            $this->redirect('/purchases/' . $id . '/edit');
            return;
        }

        View::flash('success', 'Purchase #' . $id . ' updated successfully.');
        $this->redirect('/purchases');
    }

    /**
     * Delete a purchase (admin only, unsettled only).
     */
    public function destroy(int $id): void
    {
        $this->csrfCheck();

        if (!Auth::isAdmin()) {
            View::flash('error', 'Only administrators have permission to delete purchases.');
            $this->redirect('/purchases');
            return;
        }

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

        // Deleting from purchases cascades to purchase_items via FK ON DELETE CASCADE
        $db->execute('DELETE FROM purchases WHERE id = ? AND invoice_no IS NULL', [$id]);

        View::flash('success', 'Purchase #' . $id . ' deleted successfully.');
        $this->redirect('/purchases');
    }
}
