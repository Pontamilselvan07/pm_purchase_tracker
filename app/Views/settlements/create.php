<?php /** @var array $customers */ ?>
<?php use App\Core\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
    <h1 style="margin:0; font-size:1.4rem;">New Settlement</h1>
    <a href="<?= base_path('/settlements') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">&larr; Back</a>
</div>

<div class="card" style="max-width:560px;">
    <form method="post" action="<?= base_path('/settlements/preview') ?>">
        <?= \App\Core\CSRF::field() ?>

        <div class="form-group">
            <label for="customer_id">Customer *</label>
            <select name="customer_id" id="customer_id" required>
                <option value="">-- Select customer --</option>
                <?php foreach ($customers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= View::e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="from_date">From Date *</label>
                <input type="date" name="from_date" id="from_date" required>
            </div>
            <div class="form-group">
                <label for="to_date">To Date *</label>
                <input type="date" name="to_date" id="to_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
            </div>
        </div>

        <p class="text-muted" style="margin-bottom:15px;">
            Only unsettled purchases within this range will be included.
            If the range has no unsettled purchases, no invoice can be created.
        </p>

        <button type="submit" class="btn btn-success">Preview Settlement</button>
        <a href="<?= base_path('/settlements') ?>" class="btn" data-back style="background:#95a5a6;">Cancel</a>
    </form>
</div>