<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Validator;
use App\Core\View;

class ProductController extends BaseController
{
    /**
     * List all products with pagination.
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $page = max(1, (int) ($this->get('page') ?? 1));
        $perPage = 10;

        $totalRecords = (int) ($db->fetchOne('SELECT COUNT(*) AS total FROM products')['total'] ?? 0);
        $totalPages = max(1, (int) ceil($totalRecords / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $products = $db->query(
            "SELECT * FROM products ORDER BY name ASC LIMIT {$perPage} OFFSET {$offset}"
        );

        $this->view('products/index', [
            'title' => 'Products',
            'products' => $products,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalRecords' => $totalRecords,
        ]);
    }

    /**
     * Show detailed product view.
     */
    public function show(int $id): void
    {
        $db = Database::getInstance();
        $product = $db->fetchOne('SELECT * FROM products WHERE id = ?', [$id]);

        if (!$product) {
            View::flash('error', 'Product not found.');
            $this->redirect('/products');
            return;
        }

        // Stats for this product
        $stats = $db->fetchOne(
            "SELECT COUNT(DISTINCT pi.purchase_id) AS total_orders,
                    COALESCE(SUM(pi.quantity), 0) AS total_sold
             FROM purchase_items pi
             WHERE pi.product_id = ?",
            [$id]
        );

        $this->view('products/show', [
            'title' => $product['name'],
            'product' => $product,
            'stats' => $stats,
        ]);
    }

    /**
     * Show the create product form.
     */
    public function create(): void
    {
        $this->view('products/create', [
            'title' => 'Create Product',
        ]);
    }

    /**
     * Store a new product.
     */
    public function store(): void
    {
        $this->csrfCheck();

        $data = [
            'name' => $this->post('name'),
            'short_name' => $this->post('short_name'),
            'unit' => $this->post('unit'),
            'default_rate' => $this->post('default_rate'),
            'status' => $this->post('status', 'active'),
        ];

        $validator = new Validator();
        $valid = $validator->validate($data, [
            'name' => 'required|min_length:2',
            'unit' => 'required|in:kg,piece',
            'default_rate' => 'numeric|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        if (!$valid) {
            View::flash('error', $validator->firstError());
            $this->redirect('/products/create');
        }

        $db = Database::getInstance();
        $db->insert(
            'INSERT INTO products (name, short_name, unit, default_rate, status) VALUES (?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['short_name'] !== '' ? $data['short_name'] : null,
                $data['unit'],
                $data['default_rate'] !== '' ? $data['default_rate'] : null,
                $data['status'],
            ]
        );

        View::flash('success', 'Product created successfully.');
        $this->redirect('/products');
    }

    /**
     * Show the edit product form.
     */
    public function edit(int $id): void
    {
        $db = Database::getInstance();
        $product = $db->fetchOne('SELECT * FROM products WHERE id = ?', [$id]);

        if (!$product) {
            View::flash('error', 'Product not found.');
            $this->redirect('/products');
        }

        $this->view('products/edit', [
            'title' => 'Edit Product',
            'product' => $product,
        ]);
    }

    /**
     * Update a product.
     */
    public function update(int $id): void
    {
        $this->csrfCheck();

        $db = Database::getInstance();
        $product = $db->fetchOne('SELECT * FROM products WHERE id = ?', [$id]);

        if (!$product) {
            View::flash('error', 'Product not found.');
            $this->redirect('/products');
        }

        $data = [
            'name' => $this->post('name'),
            'short_name' => $this->post('short_name'),
            'unit' => $this->post('unit'),
            'default_rate' => $this->post('default_rate'),
            'status' => $this->post('status', 'active'),
        ];

        $validator = new Validator();
        $valid = $validator->validate($data, [
            'name' => 'required|min_length:2',
            'unit' => 'required|in:kg,piece',
            'default_rate' => 'numeric|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        if (!$valid) {
            View::flash('error', $validator->firstError());
            $this->redirect('/products/' . $id . '/edit');
        }

        $db->execute(
            'UPDATE products SET name = ?, short_name = ?, unit = ?, default_rate = ?, status = ? WHERE id = ?',
            [
                $data['name'],
                $data['short_name'] !== '' ? $data['short_name'] : null,
                $data['unit'],
                $data['default_rate'] !== '' ? $data['default_rate'] : null,
                $data['status'],
                $id,
            ]
        );

        View::flash('success', 'Product updated successfully.');
        $this->redirect('/products');
    }

    /**
     * Delete a product (soft-delete via status = inactive).
     */
    public function destroy(int $id): void
    {
        $this->csrfCheck();

        $db = Database::getInstance();
        $product = $db->fetchOne('SELECT * FROM products WHERE id = ?', [$id]);

        if (!$product) {
            View::flash('error', 'Product not found.');
            $this->redirect('/products');
        }

        // Check if product has purchases
        $purchaseCount = $db->fetchOne('SELECT COUNT(*) as cnt FROM purchase_items WHERE product_id = ?', [$id]);

        if ($purchaseCount['cnt'] > 0) {
            // Soft delete — deactivate
            $db->execute('UPDATE products SET status = ? WHERE id = ?', ['inactive', $id]);
            View::flash('success', 'Product has purchase history. Deactivated instead of deleted.');
        } else {
            // Hard delete
            $db->execute('DELETE FROM products WHERE id = ?', [$id]);
            View::flash('success', 'Product deleted successfully.');
        }

        $this->redirect('/products');
    }
}