<?php /** @var array $stats @var array $recentPurchases @var array $recentSettlements */ ?>
<?php use App\Core\View; ?>

<h1>Manager Dashboard</h1>

<div class="grid-2">
    <div class="card stat">
        <div class="value"><?= (int) $stats['today_count'] ?> <span style="font-size:0.5em;">(<?= View::e(rtrim(rtrim(number_format($stats['today_qty'], 2), '0'), '.')) ?> qty)</span></div>
        <div class="label">Today's Purchases</div>
    </div>
    <div class="card stat">
        <div class="value"><?= (int) $stats['unsettled_count'] ?></div>
        <div class="label">Unsettled Purchases</div>
    </div>
</div>

<div class="card stat" style="border:2px solid #e74c3c;">
    <div class="value text-danger"><?= View::money($stats['outstanding_total']) ?></div>
    <div class="label">Outstanding Balance Across All Customers (latest invoice per customer)</div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Recent Purchases</h2>
        <?php if (count($recentPurchases) === 0): ?>
            <p class="text-muted">No purchases yet.</p>
        <?php else: ?>
            <div class="table-wrapper">
            <table>
                <thead><tr><th>Date</th><th>Customer</th><th>Product</th><th>Qty</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($recentPurchases as $p): ?>
                    <tr>
                        <td><?= View::date($p['purchase_date']) ?></td>
                        <td><?= View::e($p['customer_name']) ?></td>
                        <td><?= View::e($p['product_name']) ?></td>
                        <td><?= View::e(rtrim(rtrim(number_format((float) $p['quantity'], 2), '0'), '.')) ?> <?= View::e($p['unit']) ?></td>
                        <td>
                            <?php if ($p['invoice_no'] !== null): ?>
                                <span class="badge badge-settled">#<?= (int) $p['invoice_no'] ?></span>
                            <?php else: ?>
                                <span class="badge badge-unsettled">Unsettled</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <p class="mt-20"><a href="<?= base_path('/purchases') ?>" class="btn btn-sm">View all purchases</a></p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Recent Settlements</h2>
        <?php if (count($recentSettlements) === 0): ?>
            <p class="text-muted">No settlements yet.</p>
        <?php else: ?>
            <div class="table-wrapper">
            <table>
                <thead><tr><th>No</th><th>Customer</th><th>Total</th><th>Paid</th><th>Balance</th></tr></thead>
                <tbody>
                    <?php foreach ($recentSettlements as $i): ?>
                    <tr>
                        <td>#<?= (int) $i['invoice_no'] ?></td>
                        <td><?= View::e($i['customer_name']) ?></td>
                        <td><?= View::money($i['total_due']) ?></td>
                        <td class="text-success"><?= View::money($i['amount_paid']) ?></td>
                        <td class="<?= (float) $i['balance_due'] > 0 ? 'text-danger' : 'text-muted' ?>"><?= View::money($i['balance_due']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <p class="mt-20"><a href="<?= base_path('/settlements') ?>" class="btn btn-sm">View all settlements</a></p>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Quick Actions</h2>
    <a href="<?= base_path('/products') ?>" class="btn">Manage Products</a>
    <a href="<?= base_path('/purchases/create') ?>" class="btn btn-success">Log Purchase</a>
    <a href="<?= base_path('/settlements/create') ?>" class="btn">Create Settlement</a>
    <a href="<?= base_path('/payments/create') ?>" class="btn">Record Payment</a>
</div>
