<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Core\View;

class UserController extends BaseController
{
    /**
     * List all users.
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $users = $db->query('SELECT * FROM users ORDER BY role, name');

        $this->view('users/index', [
            'title' => 'Users',
            'users' => $users,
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