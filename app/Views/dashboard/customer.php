<?php /** @var float $outstanding @var array|null $latestInvoice @var array $recentPurchases @var array $myInvoices */ ?>
<?php use App\Core\View; ?>

<h1>My Dashboard</h1>

<div class="grid-2">
    <div class="card stat" style="border:2px solid <?= $outstanding > 0 ? '#e74c3c' : '#27ae60' ?>;">
        <div class="value <?= $outstanding > 0 ? 'text-danger' : 'text-success' ?>"><?= View::money($outstanding) ?></div>
        <div class="label">My Outstanding Balance</div>
    </div>
    <div class="card stat">
        <div style="padding-top:20px;">
            <a href="<?= base_path('/purchases/create') ?>" class="btn btn-success" style="font-size:16px; padding:12px 24px;">+ Add Purchase</a>
            <p class="text-muted mt-20">Log today's purchase — no price needed at entry.</p>
        </div>
    </div>
</div>

<div class="card">
    <h2>My Recent Purchases</h2>
    <?php if (count($recentPurchases) === 0): ?>
        <p class="text-muted">No purchases yet. Use "Add Purchase" to log your first one.</p>
    <?php else: ?>
        <div class="table-wrapper">
        <table>
            <thead><tr><th>Date</th><th>Time</th><th>Product</th><th>Quantity</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($recentPurchases as $p): ?>
                <tr>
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
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>My Settlements</h2>
    <?php if (count($myInvoices) === 0): ?>
        <p class="text-muted">No settlements yet.</p>
    <?php else: ?>
        <div class="table-wrapper">
        <table>
            <thead><tr><th>Invoice</th><th>Period</th><th>Total Due</th><th>Paid</th><th>Balance</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($myInvoices as $i): ?>
                <tr>
                    <td>#<?= (int) $i['invoice_no'] ?></td>
                    <td><?= View::date($i['from_date']) ?> – <?= View::date($i['to_date']) ?></td>
                    <td><?= View::money($i['total_due']) ?></td>
                    <td class="text-success"><?= View::money($i['amount_paid']) ?></td>
                    <td class="<?= (float) $i['balance_due'] > 0 ? 'text-danger text-bold' : 'text-muted' ?>"><?= View::money($i['balance_due']) ?></td>
                    <td><a href="<?= base_path('/settlements/' . (int) $i['invoice_no'] . '/download') ?>" class="btn btn-sm">Download PDF</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>