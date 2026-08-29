<?php /** @var array $invoices @var array $customers @var mixed $selectedCustomerId @var bool $isStaff */ ?>
<?php use App\Core\View; ?>

<h1><?= $isStaff ? 'Settlement History' : 'My Settlements' ?></h1>

<?php if ($isStaff): ?>
<div class="card">
    <form method="get" action="<?= base_path('/settlements') ?>" style="display:flex; gap:10px; align-items:flex-end;">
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
        <a href="<?= base_path('/settlements/create') ?>" class="btn btn-success">+ Create Settlement</a>
    </form>
</div>
<?php else: ?>
<p style="margin-bottom:15px;"><a href="<?= base_path('/purchases/create') ?>" class="btn btn-success">+ Add Purchase</a></p>
<?php endif; ?>

<div class="card">
<?php if (count($invoices) === 0): ?>
    <p class="text-muted">No settlements found.</p>
<?php else: ?>
    <div class="table-wrapper">
    <table>
            <thead>
                <tr>
                    <th>Invoice No</th>
                    <?php if ($isStaff): ?><th>Customer</th><?php endif; ?>
                    <th>Period</th>
                    <th>Previous Bal.</th>
                    <th>Current Amt</th>
                    <th>Total Due</th>
                    <th>Paid</th>
                    <th>Balance Due</th>
                    <th>Payment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoices as $i): ?>
                <tr>
                    <td>#<?= (int) $i['invoice_no'] ?></td>
                    <?php if ($isStaff): ?><td><?= View::e($i['customer_name']) ?></td><?php endif; ?>
                    <td><?= View::date($i['from_date']) ?> – <?= View::date($i['to_date']) ?></td>
                    <td><?= View::money($i['previous_balance']) ?></td>
                    <td><?= View::money($i['current_amount']) ?></td>
                    <td class="text-bold"><?= View::money($i['total_due']) ?></td>
                    <td class="text-success"><?= View::money($i['amount_paid']) ?></td>
                    <td class="<?= (float) $i['balance_due'] > 0 ? 'text-danger text-bold' : 'text-muted' ?>">
                        <?= View::money($i['balance_due']) ?>
                    </td>
                    <td>
                        <?php if (!empty($i['payment_method'])): ?>
                            <?= View::e(str_replace('_', ' ', ucfirst((string) $i['payment_method']))) ?><br>
                            <span class="text-muted" style="font-size:12px;"><?= View::date($i['payment_date']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= base_path('/settlements/' . (int) $i['invoice_no'] . '/download') ?>" class="btn btn-sm">PDF</a>
                        <a href="<?= base_path('/payments/' . (int) $i['invoice_no'] . '/history') ?>" class="btn btn-sm" style="background:#6c757d;">History</a>
                        <?php if ($isStaff && (float) $i['balance_due'] > 0): ?>
                            <a href="<?= base_path('/payments/create?invoice_no=' . (int) $i['invoice_no']) ?>" class="btn btn-sm btn-success">Pay</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>