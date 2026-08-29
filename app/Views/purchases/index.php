<?php /** @var array $purchases @var array $customers @var mixed $selectedCustomerId @var bool $isStaff */ ?>
<?php use App\Core\View; ?>

<h1><?= $isStaff ? 'Purchases' : 'My Purchases' ?></h1>

<?php if ($isStaff): ?>
<div class="card">
    <form method="get" action="<?= base_path('/purchases') ?>" style="display:flex; gap:10px; align-items:flex-end;">
        <div class="form-group" style="margin-bottom:0; flex:1; max-width:320px;">
            <label for="customer_id">Filter by customer</label>
            <select name="customer_id" id="customer_id">
                <option value="">All customers</option>
                <?php foreach ($customers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= ($selectedCustomerId !== null && (string) $selectedCustomerId === (string) $c['id']) ? 'selected' : '' ?>>
                        <?= View::e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn">Filter</button>
        <a href="<?= base_path('/purchases/create') ?>" class="btn btn-success">+ Log Purchase</a>
    </form>
</div>
<?php else: ?>
<p style="margin-bottom:15px;"><a href="<?= base_path('/purchases/create') ?>" class="btn btn-success">+ Add Purchase</a></p>
<?php endif; ?>

<div class="card">
<?php if (count($purchases) === 0): ?>
    <p class="text-muted">No purchases found.</p>
<?php else: ?>
    <div class="table-wrapper">
    <table>
            <thead>
                <tr>
                    <?php if ($isStaff): ?><th>Customer</th><?php endif; ?>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <?php if ($isStaff): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $lastDate = null; ?>
                <?php foreach ($purchases as $p): ?>
                    <?php if (!$isStaff && $lastDate !== null && $lastDate !== $p['purchase_date']): ?>
                        <tr><td colspan="6" style="border-top:2px solid #2c3e50;"></td></tr>
                    <?php endif; ?>
                    <?php $lastDate = $p['purchase_date']; ?>
                    <tr>
                        <?php if ($isStaff): ?><td><?= View::e($p['customer_name']) ?></td><?php endif; ?>
                        <td><?= View::date($p['purchase_date']) ?> <span class="text-muted">(<?= View::dayName($p['purchase_date']) ?>)</span></td>
                        <td><?= View::e(substr((string) $p['purchase_time'], 0, 5)) ?></td>
                        <td><?= View::e($p['product_name']) ?></td>
                        <td><?= View::e(rtrim(rtrim(number_format((float) $p['quantity'], 2), '0'), '.')) ?> <?= View::e($p['unit']) ?></td>
                        <td>
                            <?php if ($p['invoice_no'] !== null): ?>
                                <span class="badge badge-settled">Settled #<?= (int) $p['invoice_no'] ?></span>
                            <?php else: ?>
                                <span class="badge badge-unsettled">Unsettled</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($isStaff): ?>
                        <td>
                            <?php if ($p['invoice_no'] === null): ?>
                                <a class="btn btn-sm" href="<?= base_path('/purchases/' . (int) $p['id'] . '/edit') ?>">Edit</a>
                                <form method="post" action="<?= base_path('/purchases/' . (int) $p['id'] . '/delete') ?>" style="display:inline;" onsubmit="return confirm('Delete this purchase?');">
                                    <?= \App\Core\CSRF::field() ?>
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">Locked</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>