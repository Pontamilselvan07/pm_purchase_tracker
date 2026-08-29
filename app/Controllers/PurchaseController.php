<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Core\View;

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

        $products = $db->query("SELECT * FROM products WHERE status = 'active' ORDER BY name");

        $this->view('purchases/create', [
            'title' => 'Log Purchase',
            'customers' => $customers,
            'products' => $products,
            'isStaff' => $isStaff,
        ]);
    }

    /**
     * Store a new purchase. No price at entry — date + product + quantity only.
     */
    public function store(): void
    {
        $this->csrfCheck();

        $db = Database::getInstance();
        $isStaff = Auth::isStaff();

        // Customer role can ONLY log purchases for themselves.
        $customerId = $isStaff ? (int) $this->post('customer_id') : (int) Auth::id();

        $data = [
            'customer_id' => $customerId,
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
            $this->redirect('/purchases/create');
            return;
        }

        // Customer/product must exist and be active.
        $customer = $db->fetchOne(
            "SELECT id FROM users WHERE id = ? AND role = 'customer' AND status = 'active'",
            [$data['customer_id']]
        );
        $product = $db->fetchOne(
            "SELECT id FROM products WHERE id = ? AND status = 'active'",
            [$data['product_id']]
        );

        if (!$customer || !$product) {
            View::flash('error', 'Invalid customer or product.');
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

        $db->insert(
            'INSERT INTO purchases (customer_id, product_id, quantity, purchase_date, purchase_time, created_by)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $data['customer_id'],
                $data['product_id'],
                $data['quantity'],
                $data['purchase_date'],
                $data['purchase_time'],
                Auth::id(),
            ]
        );

        View::flash('success', 'Purchase logged successfully.');
        $this->redirect('/purchases');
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