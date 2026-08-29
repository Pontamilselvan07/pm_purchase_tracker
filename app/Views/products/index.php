<div class="card">
    <div class="card-header">
        <h2>Products</h2>
        <a href="<?= base_path('/products/create') ?>" class="btn btn-success">Add Product</a>
    </div>
    <div class="table-wrapper">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Unit</th>
                <th>Default Rate</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
            <tr>
                <td><?= \App\Core\View::e($product['id']) ?></td>
                <td><?= \App\Core\View::e($product['name']) ?></td>
                <td><?= \App\Core\View::e($product['unit']) ?></td>
                <td><?= $product['default_rate'] !== null ? number_format($product['default_rate'], 2) : '-' ?></td>
                <td>
                    <span class="badge <?= $product['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                        <?= \App\Core\View::e($product['status']) ?>
                    </span>
                </td>
                <td>
                    <a href="<?= base_path('/products/' . $product['id'] . '/edit') ?>" class="btn btn-sm">Edit</a>
                    <form method="POST" action="<?= base_path('/products/' . $product['id'] . '/delete') ?>" style="display:inline;">
                        <?= \App\Core\CSRF::field() ?>
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($products)): ?>
            <tr>
                <td colspan="6" class="text-center">No products found.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>