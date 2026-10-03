<?php /** @var array $invoice @var array $purchases @var array $payments @var bool $isStaff */ ?>
<?php use App\Core\View; ?>
<?php $rateSnapshot = !empty($invoice['rate_snapshot']) ? json_decode($invoice['rate_snapshot'], true) : []; ?>

<div class="container" style="max-width:840px; padding:0;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h1 style="margin:0; font-size:1.4rem;">Invoice #<?= (int) $invoice['invoice_no'] ?></h1>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <a href="<?= base_path('/settlements') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">
                &larr; Back
            </a>
            <a href="<?= base_path('/settlements/' . (int) $invoice['invoice_no'] . '/download') ?>" class="btn btn-sm" style="background:#2563eb;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                Download PDF
            </a>
            <?php if (!empty($invoice['carried_forward_to'])): ?>
                <a href="<?= base_path('/settlements/' . (int) $invoice['carried_forward_to'] . '/view') ?>" class="btn btn-sm" style="background:#475569;">
                    View Invoice #<?= (int) $invoice['carried_forward_to'] ?> &rarr;
                </a>
            <?php elseif ($isStaff && (float) $invoice['balance_due'] > 0): ?>
                <a href="<?= base_path('/payments/create?invoice_no=' . (int) $invoice['invoice_no']) ?>" class="btn btn-sm btn-success">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                    Record Payment
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($invoice['carried_forward_to'])): ?>
        <div style="background:#eff6ff; border:1px solid #bfdbfe; border-left:4px solid #3b82f6; padding:12px 16px; border-radius:8px; margin-bottom:18px; color:#1e40af; font-size:13.5px; line-height:1.5;">
            ℹ️ <strong>Balance Rolled Forward:</strong> The remaining unpaid balance of <strong><?= View::money($invoice['balance_due']) ?></strong> on this invoice was carried forward into <a href="<?= base_path('/settlements/' . (int) $invoice['carried_forward_to'] . '/view') ?>" style="color:#1d4ed8; font-weight:bold; text-decoration:underline;">Invoice #<?= (int) $invoice['carried_forward_to'] ?></a>. All payments should be recorded against Invoice #<?= (int) $invoice['carried_forward_to'] ?>.
        </div>
    <?php endif; ?>

    <!-- Settlement Overview Details Card -->
    <div class="detail-card">
        <div class="detail-grid">
            <div class="detail-item">
                <span class="detail-label">Customer</span>
                <span class="detail-val"><?= View::e($invoice['customer_name']) ?></span>
                <?php if (!empty($invoice['customer_phone'])): ?>
                    <span class="text-muted" style="font-size:12px;"><?= View::e($invoice['customer_phone']) ?></span>
                <?php endif; ?>
            </div>
            <div class="detail-item">
                <span class="detail-label">Billing Period</span>
                <span class="detail-val" style="font-size:13.5px;">
                    <?= View::date($invoice['from_date']) ?> &ndash; <?= View::date($invoice['to_date']) ?>
                </span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Invoice Date</span>
                <span class="detail-val" style="font-size:13.5px;"><?= View::date($invoice['created_at']) ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Payment Status</span>
                <div>
                    <?php if (!empty($invoice['carried_forward_to'])): ?>
                        <span class="badge" style="background:#64748b; color:#fff;">Carried to #<?= (int) $invoice['carried_forward_to'] ?></span>
                    <?php elseif ((float) $invoice['balance_due'] <= 0): ?>
                        <span class="badge badge-active">Paid in Full</span>
                    <?php else: ?>
                        <span class="badge badge-inactive">Balance Due</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Financial Accounting Statement Summary (Standalone Table Card) -->
    <h2 style="margin-top:24px; margin-bottom:8px;">Statement Summary</h2>
    <div class="table-wrapper">
        <table>
            <tbody>
                <tr>
                    <td>Previous Outstanding Balance</td>
                    <td style="text-align:right; font-weight:600;"><?= View::money($invoice['previous_balance']) ?></td>
                </tr>
                <tr>
                    <td>Current Billing Period Charges</td>
                    <td style="text-align:right; font-weight:600;"><?= View::money($invoice['current_amount']) ?></td>
                </tr>
                <tr class="total-row">
                    <td>Total Amount Payable</td>
                    <td style="text-align:right; font-size:15px;"><?= View::money($invoice['total_due']) ?></td>
                </tr>
                <tr>
                    <td>Total Amount Paid</td>
                    <td style="text-align:right; color:#16a34a; font-weight:700;"><?= View::money($invoice['amount_paid']) ?></td>
                </tr>
                <tr style="background:<?= (float) $invoice['balance_due'] > 0 ? '#fef2f2' : '#f0fdf4' ?>;">
                    <td style="font-weight:700; color:<?= (float) $invoice['balance_due'] > 0 ? '#dc2626' : '#166534' ?>;">Remaining Balance Due</td>
                    <td style="text-align:right; font-size:16px; font-weight:800; color:<?= (float) $invoice['balance_due'] > 0 ? '#dc2626' : '#166534' ?>;">
                        <?= View::money($invoice['balance_due']) ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Included Purchases & Items (Standalone Table Card) -->
    <h2 style="margin-top:24px; margin-bottom:8px;">Purchases Included (<?= count($purchases) ?> Line Items)</h2>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Date <span class="sort-arrow" style="color:var(--primary-color); font-size:10px;">▼</span></th>
                    <th class="hide-mobile">Time</th>
                    <th>Product</th>
                    <th style="text-align:right;">Quantity</th>
                    <?php if (!empty($rateSnapshot)): ?>
                        <th class="hide-mobile" style="text-align:right;">Rate</th>
                        <th style="text-align:right;">Amount</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($purchases as $p): ?>
                    <?php
                        $unit = $p['unit'] === 'piece' ? 'pcs' : $p['unit'];
                        $pid = (int) $p['product_id'];
                        $appliedRate = isset($rateSnapshot[$pid]) ? (float) $rateSnapshot[$pid] : null;
                        $itemAmount = $appliedRate !== null ? round((float) $p['quantity'] * $appliedRate, 2) : null;
                    ?>
                    <tr>
                        <td>
                            <strong><?= View::date($p['purchase_date']) ?></strong>
                            <div class="hide-desktop text-muted" style="font-size:11px;"><?= View::time($p['purchase_time']) ?></div>
                        </td>
                        <td class="hide-mobile"><?= View::time($p['purchase_time']) ?></td>
                        <td><strong><?= View::e($p['product_name']) ?></strong></td>
                        <td style="text-align:right; font-weight:700;">
                            <?= rtrim(rtrim(number_format((float) $p['quantity'], 2), '0'), '.') ?> <?= View::e($unit) ?>
                        </td>
                        <?php if (!empty($rateSnapshot)): ?>
                            <td class="hide-mobile" style="text-align:right;">
                                <?= $appliedRate !== null ? View::money($appliedRate) : '—' ?>
                            </td>
                            <td style="text-align:right; font-weight:700; color:#2563eb;">
                                <?= $itemAmount !== null ? View::money($itemAmount) : '—' ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Payment History (Standalone Table Card) -->
    <?php if (!empty($payments)): ?>
        <h2 style="margin-top:24px; margin-bottom:8px;">Payment Records (<?= count($payments) ?>)</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Payment Date</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th class="hide-mobile">Reference</th>
                        <th class="hide-mobile">Recorded By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $pay): ?>
                    <tr>
                        <td><?= View::date($pay['payment_date']) ?></td>
                        <td class="text-success text-bold"><?= View::money($pay['amount']) ?></td>
                        <td>
                            <?= View::e(ucfirst(str_replace('_', ' ', (string) $pay['payment_method']))) ?>
                            <div class="hide-desktop text-muted" style="font-size:11px;"><?= View::e($pay['reference_no'] ?? '') ?></div>
                        </td>
                        <td class="hide-mobile"><?= View::e($pay['reference_no'] ?? '—') ?></td>
                        <td class="hide-mobile"><?= View::e($pay['recorded_by_name'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>