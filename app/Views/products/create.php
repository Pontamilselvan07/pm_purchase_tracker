<div class="card">
    <div class="card-header">
        <h2>Create Product</h2>
        <a href="<?= base_path('/products') ?>" class="btn">Back to Products</a>
    </div>
    <form method="POST" action="<?= base_path('/products/store') ?>">
        <?= \App\Core\CSRF::field() ?>
        <div class="form-group">
            <label for="name">Product Name</label>
            <input type="text" id="name" name="name" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="unit">Unit</label>
            <select id="unit" name="unit" class="form-control" required>
                <option value="kg">Kilogram (kg)</option>
                <option value="piece">Piece</option>
            </select>
        </div>
        <div class="form-group">
            <label for="default_rate">Default Rate</label>
            <input type="number" id="default_rate" name="default_rate" class="form-control" step="0.01" min="0">
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        <button type="submit" class="btn btn-success">Create Product</button>
    </form>
</div>