<?php /** @var array $product @var array $stats */ ?>
<?php use App\Core\View; ?>
<?php $stylesheets = ['/css/purchase-cart.css']; ?>

<?php
$unit = $product['unit'] === 'piece' ? 'pcs' : $product['unit'];
$shortName = !empty($product['short_name']) ? $product['short_name'] : mb_substr($product['name'], 0, 2);
?>

<div class="container" style="max-width:720px; padding:0;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h1 style="margin:0; font-size:1.4rem;"><?= View::e($product['name']) ?></h1>
        <div style="display:flex; gap:8px; align-items:center;">
            <a href="<?= base_path('/products') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">
                &larr; Back
            </a>
            <a href="<?= base_path('/products/' . (int) $product['id'] . '/edit') ?>" class="btn btn-sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit
            </a>
        </div>
    </div>

    <div class="detail-card">
        <div style="display:flex; align-items:center; gap:16px; margin-bottom:20px; padding-bottom:16px; border-bottom:1px solid #e2e8f0;">
            <span class="product-avatar c-1" style="width:48px; height:48px; font-size:18px;"><?= View::e($shortName) ?></span>
            <div>
                <h2 style="margin:0; font-size:1.2rem;"><?= View::e($product['name']) ?></h2>
                <span class="text-muted" style="font-size:13px;">Short Code: <strong><?= View::e($shortName) ?></strong></span>
            </div>
        </div>

        <div class="detail-grid">
            <div class="detail-item">
                <span class="detail-label">Measuring Unit</span>
                <span class="detail-val"><?= View::e(ucfirst($product['unit'])) ?> (<?= View::e($unit) ?>)</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Default Rate</span>
                <span class="detail-val">
                    <?= $product['default_rate'] !== null ? View::money($product['default_rate']) : 'None' ?>
                </span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Status</span>
                <div>
                    <span class="badge <?= $product['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                        <?= View::e(ucfirst($product['status'])) ?>
                    </span>
                </div>
            </div>
            <div class="detail-item">
                <span class="detail-label">Created At</span>
                <span class="detail-val" style="font-size:13.5px;"><?= View::date($product['created_at']) ?></span>
            </div>
        </div>
    </div>

    <!-- Product Analytics / Order Statistics -->
    <div class="card">
        <h2>Product Activity Summary</h2>
        <div class="grid-2">
            <div class="stat">
                <div class="value" style="color:#2563eb;"><?= (int) ($stats['total_orders'] ?? 0) ?></div>
                <div class="label">Total Orders Included</div>
            </div>
            <div class="stat">
                <div class="value" style="color:#16a34a;"><?= rtrim(rtrim(number_format((float) ($stats['total_sold'] ?? 0), 2), '0'), '.') ?> <?= View::e($unit) ?></div>
                <div class="label">Total Units Logged</div>
            </div>
        </div>
    </div>
</div>