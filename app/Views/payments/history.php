<?php /** @var array $invoice @var array $payments @var bool $isStaff */ ?>
<?php use App\Core\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:10px;">
    <div style="display:flex; align-items:center; gap:10px;">
        <a href="<?= base_path('/settlements') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">&larr; Back</a>
        <h1 style="margin:0; font-size:1.4rem;">Payment History</h1>
    </div>
    <span class="badge badge-primary" style="font-size:13px; padding:6px 12px;">Invoice #<?= (int) $invoice['invoice_no'] ?></span>
</div>

<p class="text-muted">
    Customer: <strong><?= View::e($invoice['customer_name']) ?></strong> |
    Period: <?= View::date($invoice['from_date']) ?> – <?= View::date($invoice['to_date']) ?> |
    Total Due: <strong><?= View::money($invoice['total_due']) ?></strong> |
    Balance: <strong class="<?= (float) $invoice['balance_due'] > 0 ? 'text-danger' : 'text-success' ?>">
        <?= View::money($invoice['balance_due']) ?>
    </strong>
</p>

<div class="card">
    <?php if (count($payments) === 0): ?>
        <p class="text-muted">No payments recorded for this invoice yet.</p>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Recorded By</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $i => $p): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= View::date($p['payment_date']) ?></td>
                    <td class="text-success text-bold"><?= View::money($p['amount']) ?></td>
                    <td>
                        <?php if (!empty($p['payment_method'])): ?>
                            <?= View::e(str_replace('_', ' ', ucfirst((string) $p['payment_method']))) ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= View::e($p['created_by_name'] ?? '—') ?></td>
                    <td><?= View::e($p['notes'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="2">Total Paid</td>
                    <td class="text-success"><?= View::money($invoice['amount_paid']) ?></td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php endif; ?>
</div>

<p>
    <a href="<?= base_path('/settlements') ?>" class="btn" data-back>Back to Settlements</a>
    <?php if ($isStaff && (float) $invoice['balance_due'] > 0): ?>
        <a href="<?= base_path('/payments/create?invoice_no=' . (int) $invoice['invoice_no']) ?>" class="btn btn-success">Record Another Payment</a>
    <?php endif; ?>
</p>
