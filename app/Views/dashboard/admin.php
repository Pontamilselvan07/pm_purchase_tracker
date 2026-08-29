<?php /** @var array $stats @var array $recentSettlements */ ?>
<?php use App\Core\View; ?>

<h1>Admin Dashboard</h1>

<div class="grid-2">
    <div class="card stat">
        <div class="value"><?= (int) $stats['total_customers'] ?></div>
        <div class="label">Total Customers</div>
    </div>
    <div class="card stat">
        <div class="value"><?= (int) $stats['total_products'] ?></div>
        <div class="label">Total Products</div>
    </div>
</div>

<div class="card stat" style="border:2px solid #e74c3c;">
    <div class="value text-danger"><?= View::money($stats['outstanding_total']) ?></div>
    <div class="label">Outstanding Balance (latest invoice per customer)</div>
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
    <?php endif; ?>
    <p class="mt-20"><a href="<?= base_path('/settlements') ?>" class="btn btn-sm">View all settlements</a></p>
</div>