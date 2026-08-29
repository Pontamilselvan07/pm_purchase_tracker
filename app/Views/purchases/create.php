<?php /** @var array $customers @var array $products @var bool $isStaff */ ?>
<?php use App\Core\View; ?>

<h1>Log Purchase</h1>

<div class="card" style="max-width:560px;">
    <form method="post" action="<?= base_path('/purchases/store') ?>">
        <?= \App\Core\CSRF::field() ?>

        <?php if ($isStaff): ?>
        <div class="form-group">
            <label for="customer_id">Customer *</label>
            <select name="customer_id" id="customer_id" required>
                <option value="">-- Select customer --</option>
                <?php foreach ($customers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= View::e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="product_id">Product *</label>
            <select name="product_id" id="product_id" required>
                <option value="">-- Select product --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>"><?= View::e($p['name']) ?> (<?= View::e($p['unit']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" name="quantity" id="quantity" step="0.01" min="0.01" required placeholder="e.g. 2.50">
            </div>
            <div class="form-group">
                <label for="purchase_date">Date *</label>
                <input type="date" name="purchase_date" id="purchase_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label for="purchase_time">Time *</label>
            <input type="time" name="purchase_time" id="purchase_time" value="<?= date('H:i') ?>" required>
        </div>

        <p class="text-muted" style="margin-bottom:15px;">No price is entered here — rates are applied at settlement.</p>

        <button type="submit" class="btn btn-success">Save Purchase</button>
        <a href="<?= base_path('/purchases') ?>" class="btn" style="background:#95a5a6;">Cancel</a>
    </form>
</div>