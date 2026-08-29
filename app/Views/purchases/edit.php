<?php /** @var array $purchase @var array $customers @var array $products */ ?>
<?php use App\Core\View; ?>

<h1>Edit Purchase #<?= (int) $purchase['id'] ?></h1>

<div class="card" style="max-width:560px;">
    <form method="post" action="<?= base_path('/purchases/' . (int) $purchase['id'] . '/update') ?>">
        <?= \App\Core\CSRF::field() ?>

        <div class="form-group">
            <label for="customer_id">Customer *</label>
            <select name="customer_id" id="customer_id" required>
                <?php foreach ($customers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= ((int) $purchase['customer_id'] === (int) $c['id']) ? 'selected' : '' ?>>
                        <?= View::e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="product_id">Product *</label>
            <select name="product_id" id="product_id" required>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= ((int) $purchase['product_id'] === (int) $p['id']) ? 'selected' : '' ?>>
                        <?= View::e($p['name']) ?> (<?= View::e($p['unit']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" name="quantity" id="quantity" step="0.01" min="0.01"
                       value="<?= View::e(rtrim(rtrim(number_format((float) $purchase['quantity'], 2), '0'), '.')) ?>" required>
            </div>
            <div class="form-group">
                <label for="purchase_date">Date *</label>
                <input type="date" name="purchase_date" id="purchase_date"
                       value="<?= View::e($purchase['purchase_date']) ?>" max="<?= date('Y-m-d') ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label for="purchase_time">Time *</label>
            <input type="time" name="purchase_time" id="purchase_time"
                   value="<?= View::e(substr((string) $purchase['purchase_time'], 0, 5)) ?>" required>
        </div>

        <button type="submit" class="btn btn-success">Update Purchase</button>
        <a href="<?= base_path('/purchases') ?>" class="btn" style="background:#95a5a6;">Cancel</a>
    </form>
</div>