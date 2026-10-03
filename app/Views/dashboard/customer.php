<?php /** @var float $outstanding @var array|null $latestInvoice @var array $recentPurchases @var array $myInvoices */ ?>
<?php use App\Core\View; ?>

<h1>My Dashboard</h1>

<!-- Outstanding Balance Status Card -->
<div class="card stat" style="border-left: 4px solid <?= $outstanding > 0 ? '#ef4444' : '#22c55e' ?>; text-align: left; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; padding: 18px 22px;">
    <div>
        <div class="label" style="font-size: 12px; margin-bottom: 2px;">My Outstanding Balance</div>
        <div class="value <?= $outstanding > 0 ? 'text-danger' : 'text-success' ?>" style="font-size: 1.8rem; font-weight: 800;">
            <?= View::money($outstanding) ?>
        </div>
    </div>
    <div>
        <span class="badge <?= $outstanding > 0 ? 'badge-danger' : 'badge-success' ?>" style="font-size: 13px; padding: 6px 14px; font-weight: 700;">
            <?= $outstanding > 0 ? 'Payment Due' : 'All Clear / Paid in Full' ?>
        </span>
    </div>
</div>

<!-- Recent Purchases Section -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-top:24px; margin-bottom:10px; flex-wrap:wrap; gap:10px;">
    <h2 style="margin:0;">My Recent Purchases</h2>
    <a href="<?= base_path('/purchases') ?>" class="btn btn-sm">View all purchases &rarr;</a>
</div>

<?php if (count($recentPurchases) === 0): ?>
    <div class="card">
        <p class="text-muted">No purchases logged yet.</p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th class="hide-mobile">Time</th>
                <th>Items</th>
                <th>Status</th>
                <th style="text-align:right;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recentPurchases as $p): ?>
            <tr>
                <td>
                    <strong><?= View::date($p['purchase_date']) ?></strong>
                    <span class="text-muted" style="font-size:12px;">(<?= View::dayName($p['purchase_date']) ?>)</span>
                </td>
                <td class="hide-mobile"><?= View::time($p['purchase_time']) ?></td>
                <td>
                    <span class="badge badge-primary">
                        <?= (int) $p['total_items'] ?> <?= (int) $p['total_items'] === 1 ? 'Product' : 'Products' ?>
                    </span>
                </td>
                <td>
                    <?php if ($p['invoice_no'] !== null): ?>
                        <span class="badge badge-settled">Settled #<?= (int) $p['invoice_no'] ?></span>
                    <?php else: ?>
                        <span class="badge badge-unsettled">Unsettled</span>
                    <?php endif; ?>
                </td>
                <td style="text-align:right;">
                    <div class="action-btn-group">
                        <a href="<?= base_path('/purchases/' . (int) $p['id']) ?>" class="btn-action btn-action-view" title="View Purchase Details">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <span>View</span>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<!-- Recent Settlements Section -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-top:24px; margin-bottom:10px; flex-wrap:wrap; gap:10px;">
    <h2 style="margin:0;">My Settlements</h2>
    <a href="<?= base_path('/settlements') ?>" class="btn btn-sm">View all settlements &rarr;</a>
</div>

<?php if (count($myInvoices) === 0): ?>
    <div class="card">
        <p class="text-muted">No settlements generated yet.</p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Invoice #</th>
                <th class="hide-mobile">Billing Period</th>
                <th class="hide-mobile">Total Due</th>
                <th class="hide-mobile">Paid</th>
                <th>Balance Due</th>
                <th style="text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($myInvoices as $i): ?>
            <tr>
                <td><strong>#<?= (int) $i['invoice_no'] ?></strong></td>
                <td class="hide-mobile"><?= View::date($i['from_date']) ?> &ndash; <?= View::date($i['to_date']) ?></td>
                <td class="hide-mobile text-bold"><?= View::money($i['total_due']) ?></td>
                <td class="hide-mobile text-success"><?= View::money($i['amount_paid']) ?></td>
                <td>
                    <?php if (!empty($i['carried_forward_to'])): ?>
                        <span class="badge" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; font-size:11.5px; font-weight:600;" title="Unpaid balance was rolled over into Invoice #<?= (int) $i['carried_forward_to'] ?>">
                            Carried to #<?= (int) $i['carried_forward_to'] ?>
                        </span>
                    <?php elseif ((float) $i['balance_due'] > 0): ?>
                        <span class="text-danger text-bold"><?= View::money($i['balance_due']) ?></span>
                    <?php else: ?>
                        <span class="text-muted"><?= View::money($i['balance_due']) ?></span>
                    <?php endif; ?>
                </td>
                <td style="text-align:right;">
                    <div class="action-btn-group">
                        <a href="<?= base_path('/settlements/' . (int) $i['invoice_no'] . '/view') ?>" class="btn-action btn-action-view" title="View Statement">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <span>View</span>
                        </a>
                        <a href="<?= base_path('/settlements/' . (int) $i['invoice_no'] . '/download') ?>" class="btn-action" title="Download PDF" style="color:#2563eb;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                            <span>PDF</span>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>