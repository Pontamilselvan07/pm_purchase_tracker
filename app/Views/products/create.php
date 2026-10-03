<div class="card" style="max-width:600px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h2 style="margin:0;">New Product</h2>
        <a href="<?= base_path('/products') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">&larr; Back</a>
    </div>
    <form method="POST" action="<?= base_path('/products/store') ?>">
        <?= \App\Core\CSRF::field() ?>
        <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" class="form-control" placeholder="e.g. சாதா, SP, க.ஸ்நாக்ஸ்" required>
        </div>
        <div class="form-group">
            <label for="short_name">Short Name / Badge Text (1-3 chars)</label>
            <input type="text" id="short_name" name="short_name" class="form-control" maxlength="10" placeholder="e.g. சா, SP, க, கப">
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