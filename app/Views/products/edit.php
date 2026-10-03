<div class="card" style="max-width:600px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h1 style="margin:0; font-size:1.4rem;">Edit Product</h1>
        <a href="<?= base_path('/products') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">&larr; Back</a>
    </div>
    <form method="POST" action="<?= base_path('/products/' . $product['id'] . '/update') ?>" id="product-edit-form">
        <?= \App\Core\CSRF::field() ?>
        <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" class="form-control" value="<?= \App\Core\View::e($product['name']) ?>" minlength="2" maxlength="100" required>
        </div>
        <div class="form-group">
            <label for="short_name">Short Name / Avatar Text (optional, 1-3 chars)</label>
            <input type="text" id="short_name" name="short_name" class="form-control" maxlength="10" value="<?= \App\Core\View::e($product['short_name'] ?? '') ?>" placeholder="e.g. சா, SP, க, கப">
        </div>
        <div class="form-group">
            <label for="unit">Unit *</label>
            <select id="unit" name="unit" class="form-control" required>
                <option value="kg" <?= $product['unit'] === 'kg' ? 'selected' : '' ?>>Kilogram (kg)</option>
                <option value="piece" <?= $product['unit'] === 'piece' ? 'selected' : '' ?>>Piece (pcs)</option>
            </select>
        </div>
        <div class="form-group">
            <label for="default_rate">Default Standard Rate (₹)</label>
            <input type="number" id="default_rate" name="default_rate" class="form-control" step="0.01" min="0" max="999999" value="<?= $product['default_rate'] !== null ? $product['default_rate'] : '' ?>" placeholder="0.00">
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div style="display:flex; gap:10px; align-items:center; margin-top:14px;">
            <button type="submit" class="btn btn-success">Update Product</button>
            <a href="<?= base_path('/products') ?>" class="btn" data-back style="background:#95a5a6;">Cancel</a>
        </div>
    </form>
</div>