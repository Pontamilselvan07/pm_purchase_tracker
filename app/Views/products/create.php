<div class="card" style="max-width:600px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h1 style="margin:0; font-size:1.4rem;">New Product</h1>
        <a href="<?= base_path('/products') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">&larr; Back</a>
    </div>
    <form method="POST" action="<?= base_path('/products/store') ?>" id="product-create-form">
        <?= \App\Core\CSRF::field() ?>
        <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" class="form-control" placeholder="e.g. சாதா, SP, க.ஸ்நாக்ஸ்" minlength="2" maxlength="100" required>
        </div>
        <div class="form-group">
            <label for="short_name">Short Name / Avatar Text (optional, 1-3 chars)</label>
            <input type="text" id="short_name" name="short_name" class="form-control" maxlength="10" placeholder="e.g. சா, SP, க, கப">
        </div>
        <div class="form-group">
            <label for="unit">Unit *</label>
            <select id="unit" name="unit" class="form-control" required>
                <option value="kg">Kilogram (kg)</option>
                <option value="piece">Piece (pcs)</option>
            </select>
        </div>
        <div class="form-group">
            <label for="default_rate">Default Standard Rate (₹)</label>
            <input type="number" id="default_rate" name="default_rate" class="form-control" step="0.01" min="0" max="999999" placeholder="0.00">
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        <div style="display:flex; gap:10px; align-items:center; margin-top:14px;">
            <button type="submit" class="btn btn-success">Create Product</button>
            <a href="<?= base_path('/products') ?>" class="btn" data-back style="background:#95a5a6;">Cancel</a>
        </div>
    </form>
</div>