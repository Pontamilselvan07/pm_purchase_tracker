<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Core\View;

class UserController extends BaseController
{
    /**
     * List all users with pagination.
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $page = max(1, (int) ($this->get('page') ?? 1));
        $perPage = 10;

        $totalRecords = (int) ($db->fetchOne('SELECT COUNT(*) AS total FROM users')['total'] ?? 0);
        $totalPages = max(1, (int) ceil($totalRecords / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $users = $db->query(
            "SELECT * FROM users ORDER BY role, name LIMIT {$perPage} OFFSET {$offset}"
        );

        $this->view('users/index', [
            'title' => 'Users',
            'users' => $users,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalRecords' => $totalRecords,
        ]);
    }

    /**
     * Show detailed user view.
     */
    public function show(int $id): void
    {
        $db = Database::getInstance();
        $user = $db->fetchOne('SELECT * FROM users WHERE id = ?', [$id]);

        if (!$user) {
            View::flash('error', 'User not found.');
            $this->redirect('/users');
            return;
        }

        $purchaseStats = $db->fetchOne(
            "SELECT COUNT(p.id) AS total_purchases,
                    SUM(CASE WHEN p.invoice_no IS NULL THEN 1 ELSE 0 END) AS unsettled_purchases
             FROM purchases p
             WHERE p.customer_id = ?",
            [$id]
        );

        $invoiceStats = $db->fetchOne(
            "SELECT COUNT(i.invoice_no) AS total_invoices,
                    COALESCE(SUM(CASE WHEN i.carried_forward_to IS NULL THEN i.balance_due ELSE 0 END), 0) AS total_balance_due
             FROM invoices i
             WHERE i.customer_id = ?",
            [$id]
        );

        $this->view('users/show', [
            'title' => $user['name'],
            'user' => $user,
            'purchaseStats' => $purchaseStats,
            'invoiceStats' => $invoiceStats,
        ]);
    }

    /**
     * Show the create user form.
     */
    public function create(): void
    {
        $this->view('users/create', [
            'title' => 'Create User',
        ]);
    }

    /**
     * Store a new user.
     */
    public function store(): void
    {
        $this->csrfCheck();

        $data = [
            'name' => $this->post('name'),
            'phone' => $this->post('phone'),
            'email' => $this->post('email'),
            'username' => $this->post('username'),
            'password' => $this->post('password'),
            'role' => $this->post('role'),
            'status' => $this->post('status', 'active'),
        ];

        $validator = new Validator();
        $valid = $validator->validate($data, [
            'name' => 'required|min_length:2',
            'phone' => 'required|min_length:7|unique:users,phone',
            'email' => 'email|unique:users',
            'username' => 'required|min_length:3|unique:users',
            'password' => 'required|min_length:6',
            'role' => 'required|in:admin,manager,customer',
            'status' => 'required|in:active,inactive',
        ]);

        if (!$valid) {
            View::flash('error', $validator->firstError());
            $this->redirect('/users/create');
        }

        $db = Database::getInstance();
        $db->insert(
            'INSERT INTO users (name, phone, email, username, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['phone'],
                $data['email'] ?: null,
                $data['username'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role'],
                $data['status'],
            ]
        );

        View::flash('success', 'User created successfully.');
        $this->redirect('/users');
    }

    /**
     * Show the edit user form.
     */
    public function edit(int $id): void
    {
        $db = Database::getInstance();
        $user = $db->fetchOne('SELECT * FROM users WHERE id = ?', [$id]);

        if (!$user) {
            View::flash('error', 'User not found.');
            $this->redirect('/users');
        }

        $this->view('users/edit', [
            'title' => 'Edit User',
            'user' => $user,
        ]);
    }

    /**
     * Update a user.
     */
    public function update(int $id): void
    {
        $this->csrfCheck();

        $db = Database::getInstance();
        $user = $db->fetchOne('SELECT * FROM users WHERE id = ?', [$id]);

        if (!$user) {
            View::flash('error', 'User not found.');
            $this->redirect('/users');
        }

        // Prevent admin from deactivating/demoting themselves
        if ($id === Auth::id() && $this->post('status') === 'inactive') {
            View::flash('error', 'You cannot deactivate your own account.');
            $this->redirect('/users/' . $id . '/edit');
        }

        $data = [
            'name' => $this->post('name'),
            'phone' => $this->post('phone'),
            'email' => $this->post('email'),
            'username' => $this->post('username'),
            'role' => $this->post('role'),
            'status' => $this->post('status', 'active'),
        ];

        $validator = new Validator();
        $valid = $validator->validate($data, [
            'name' => 'required|min_length:2',
            'phone' => 'required|min_length:7|unique:users,phone,' . $id,
            'username' => 'required|min_length:3|unique:users,username,' . $id,
            'role' => 'required|in:admin,manager,customer',
            'status' => 'required|in:active,inactive',
        ]);

        if (!$valid) {
            View::flash('error', $validator->firstError());
            $this->redirect('/users/' . $id . '/edit');
        }

        // Optional password change
        $password = $this->post('password');
        if (!empty($password)) {
            if (strlen($password) < 6) {
                View::flash('error', 'Password must be at least 6 characters.');
                $this->redirect('/users/' . $id . '/edit');
            }
            $db->execute(
                'UPDATE users SET name = ?, phone = ?, email = ?, username = ?, password = ?, role = ?, status = ? WHERE id = ?',
                [
                    $data['name'],
                    $data['phone'],
                    $data['email'] ?: null,
                    $data['username'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $data['role'],
                    $data['status'],
                    $id,
                ]
            );
        } else {
            $db->execute(
                'UPDATE users SET name = ?, phone = ?, email = ?, username = ?, role = ?, status = ? WHERE id = ?',
                [
                    $data['name'],
                    $data['phone'],
                    $data['email'] ?: null,
                    $data['username'],
                    $data['role'],
                    $data['status'],
                    $id,
                ]
            );
        }

        View::flash('success', 'User updated successfully.');
        $this->redirect('/users');
    }

    /**
     * Delete a user (soft-delete via status = inactive).
     */
    public function destroy(int $id): void
    {
        $this->csrfCheck();

        $db = Database::getInstance();
        $user = $db->fetchOne('SELECT * FROM users WHERE id = ?', [$id]);

        if (!$user) {
            View::flash('error', 'User not found.');
            $this->redirect('/users');
        }

        // Prevent deleting self
        if ($user['id'] == Auth::id()) {
            View::flash('error', 'You cannot delete your own account.');
            $this->redirect('/users');
        }

        // Check if user has purchases or invoices
        $purchaseCount = $db->fetchOne('SELECT COUNT(*) as cnt FROM purchases WHERE customer_id = ?', [$id]);
        $invoiceCount = $db->fetchOne('SELECT COUNT(*) as cnt FROM invoices WHERE customer_id = ?', [$id]);

        if ($purchaseCount['cnt'] > 0 || $invoiceCount['cnt'] > 0) {
            // Soft delete — deactivate
            $db->execute('UPDATE users SET status = ? WHERE id = ?', ['inactive', $id]);
            View::flash('success', 'User has purchase/invoice history. Account deactivated instead of deleted.');
        } else {
            // Hard delete
            $db->execute('DELETE FROM users WHERE id = ?', [$id]);
            View::flash('success', 'User deleted successfully.');
        }

        $this->redirect('/users');
    }
}