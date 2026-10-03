<?php /** @var array $user @var array $purchaseStats @var array $invoiceStats */ ?>
<?php use App\Core\View; ?>

<div class="container" style="max-width:720px; padding:0;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h1 style="margin:0; font-size:1.4rem;"><?= View::e($user['name']) ?></h1>
        <div style="display:flex; gap:8px; align-items:center;">
            <a href="<?= base_path('/users') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">
                &larr; Back
            </a>
            <a href="<?= base_path('/users/' . (int) $user['id'] . '/edit') ?>" class="btn btn-sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit
            </a>
        </div>
    </div>

    <!-- User Profile Details Card -->
    <div class="detail-card">
        <div class="detail-grid">
            <div class="detail-item">
                <span class="detail-label">Full Name</span>
                <span class="detail-val"><?= View::e($user['name']) ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Username</span>
                <span class="detail-val"><?= View::e($user['username']) ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Phone Number</span>
                <span class="detail-val"><?= View::e($user['phone']) ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Email Address</span>
                <span class="detail-val" style="font-size:13.5px;"><?= View::e($user['email'] ?? '—') ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">System Role</span>
                <div>
                    <span class="badge badge-primary"><?= View::e(ucfirst($user['role'])) ?></span>
                </div>
            </div>
            <div class="detail-item">
                <span class="detail-label">Account Status</span>
                <div>
                    <span class="badge <?= $user['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                        <?= View::e(ucfirst($user['status'])) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Stats Card (if Customer) -->
    <?php if ($user['role'] === 'customer'): ?>
    <div class="card">
        <h2>Customer Purchases & Settlement Overview</h2>
        <div class="grid-2">
            <div class="stat">
                <div class="value" style="color:#2563eb;"><?= (int) ($purchaseStats['total_purchases'] ?? 0) ?></div>
                <div class="label">Total Purchases (<?= (int) ($purchaseStats['unsettled_purchases'] ?? 0) ?> Unsettled)</div>
            </div>
            <div class="stat">
                <div class="value" style="color:<?= (float) ($invoiceStats['total_balance_due'] ?? 0) > 0 ? '#dc2626' : '#16a34a' ?>;">
                    <?= View::money($invoiceStats['total_balance_due'] ?? 0) ?>
                </div>
                <div class="label">Outstanding Balance (<?= (int) ($invoiceStats['total_invoices'] ?? 0) ?> Invoices)</div>
            </div>
        </div>
        <div style="display:flex; gap:10px; margin-top:14px; justify-content:center;">
            <a href="<?= base_path('/purchases?customer_id=' . (int) $user['id']) ?>" class="btn btn-sm">View Purchases</a>
            <a href="<?= base_path('/settlements?customer_id=' . (int) $user['id']) ?>" class="btn btn-sm" style="background:#6c757d;">View Invoices</a>
        </div>
    </div>
    <?php endif; ?>
</div>