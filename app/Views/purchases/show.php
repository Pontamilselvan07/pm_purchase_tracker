<?php /** @var array $purchase @var array $items @var bool $isStaff @var bool $isAdmin */ ?>
<?php use App\Core\View; ?>
<?php $stylesheets = ['/css/purchase-cart.css']; ?>

<div class="purchase-container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <div>
            <a href="<?= base_path('/purchases') ?>" class="btn-action" style="border:1px solid #cbd5e1; border-radius:6px; margin-bottom:6px;">
                &larr; Back to Purchases
            </a>
            <h1 style="margin:0; font-size:1.4rem;">Purchase Order #<?= (int) $purchase['id'] ?></h1>
        </div>
        <div style="display:flex; gap:8px;">
            <?php if ($purchase['invoice_no'] === null && $isStaff): ?>
                <a href="<?= base_path('/purchases/' . (int) $purchase['id'] . '/edit') ?>" class="btn btn-sm">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    Edit
                </a>
            <?php endif; ?>
            <?php if ($purchase['invoice_no'] === null && !empty($isAdmin)): ?>
                <form method="post" action="<?= base_path('/purchases/' . (int) $purchase['id'] . '/delete') ?>" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this purchase order?');">
                    <?= \App\Core\CSRF::field() ?>
                    <button type="submit" class="btn btn-sm btn-danger">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Delete
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Purchase Info Details Card -->
    <div class="detail-card">
        <div class="detail-grid">
            <?php if ($isStaff): ?>
                <div class="detail-item">
                    <span class="detail-label">Customer</span>
                    <span class="detail-val"><?= View::e($purchase['customer_name']) ?></span>
                    <?php if (!empty($purchase['customer_phone'])): ?>
                        <span class="text-muted" style="font-size:12px;"><?= View::e($purchase['customer_phone']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Status</span>
                    <div>
                        <?php if ($purchase['invoice_no'] !== null): ?>
                            <span class="badge badge-settled">Settled Invoice #<?= (int) $purchase['invoice_no'] ?></span>
                        <?php else: ?>
                            <span class="badge badge-unsettled">Unsettled</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Date & Time</span>
                    <span class="detail-val"><?= View::date($purchase['purchase_date']) ?></span>
                    <span class="text-muted" style="font-size:12px;"><?= View::time($purchase['purchase_time']) ?> (<?= View::dayName($purchase['purchase_date']) ?>)</span>
                </div>
                <?php if (!empty($purchase['created_by_name'])): ?>
                <div class="detail-item">
                    <span class="detail-label">Logged By</span>
                    <span class="detail-val" style="font-size:13.5px;"><?= View::e($purchase['created_by_name']) ?></span>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="detail-item">
                    <span class="detail-label">Date & Time</span>
                    <span class="detail-val"><?= View::date($purchase['purchase_date']) ?></span>
                    <span class="text-muted" style="font-size:12px;"><?= View::time($purchase['purchase_time']) ?> (<?= View::dayName($purchase['purchase_date']) ?>)</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Status</span>
                    <div>
                        <?php if ($purchase['invoice_no'] !== null): ?>
                            <span class="badge badge-settled">Settled Invoice #<?= (int) $purchase['invoice_no'] ?></span>
                        <?php else: ?>
                            <span class="badge badge-unsettled">Unsettled</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Line Items Table Card -->
    <div class="card">
        <div class="card-header">
            <h2>Purchased Items (<?= count($items) ?>)</h2>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="width:40px;">#</th>
                        <th>Product</th>
                        <th style="text-align:right;">Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $unitTotals = [];
                    foreach ($items as $idx => $it):
                        $qty = (float) $it['quantity'];
                        $unit = $it['unit'] === 'piece' ? 'pcs' : $it['unit'];
                        $unitTotals[$unit] = ($unitTotals[$unit] ?? 0) + $qty;
                        $shortName = !empty($it['short_name']) ? $it['short_name'] : mb_substr($it['product_name'], 0, 2);
                    ?>
                    <tr>
                        <td class="text-muted" style="font-size:12px;"><?= $idx + 1 ?></td>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span class="product-avatar c-<?= ($idx % 5) + 1 ?>"><?= View::e($shortName) ?></span>
                                <strong><?= View::e($it['product_name']) ?></strong>
                            </div>
                        </td>
                        <td style="text-align:right; font-size:15px; font-weight:700;">
                            <?= View::e(rtrim(rtrim(number_format($qty, 2), '0'), '.')) ?> <span style="font-size:12px; font-weight:600; color:#64748b;"><?= View::e($unit) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php
        $unitStrings = [];
        foreach ($unitTotals as $u => $val) {
            $unitStrings[] = rtrim(rtrim(number_format($val, 2), '0'), '.') . ' ' . $u;
        }
        $formattedTotalQty = implode(' | ', $unitStrings) ?: '0 kg';
        ?>

        <div class="cart-bottom-summary" style="margin-top:16px; margin-bottom:0;">
            <div class="summary-left">
                <span class="summary-box-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                </span>
                <div>
                    <span class="summary-label">Total Items</span>
                    <strong class="summary-val-blue"><?= count($items) ?> <?= count($items) === 1 ? 'Product' : 'Products' ?></strong>
                </div>
            </div>
            <div class="summary-right">
                <span class="summary-label">Total Quantity</span>
                <strong class="summary-val-blue"><?= View::e($formattedTotalQty) ?></strong>
            </div>
        </div>
    </div>
</div>