<?php /** @var array $stats @var array $customerOverview @var array $recentPurchases */ ?>
<?php use App\Core\View; ?>

<h1>Manager Dashboard</h1>

<!-- Operational KPI Cards -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon blue">📦</div>
        <div class="kpi-details">
            <span class="kpi-label">Today's Purchases</span>
            <span class="kpi-value"><?= (int) $stats['today_count'] ?> Orders</span>
            <span class="kpi-sub"><?= View::e(rtrim(rtrim(number_format($stats['today_qty'], 2), '0'), '.')) ?> units logged</span>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon orange">⏳</div>
        <div class="kpi-details">
            <span class="kpi-label">Unsettled Orders</span>
            <span class="kpi-value" style="color:#ea580c;"><?= (int) $stats['unsettled_count'] ?></span>
            <span class="kpi-sub">Awaiting settlement</span>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon green">🏷️</div>
        <div class="kpi-details">
            <span class="kpi-label">Active Products</span>
            <span class="kpi-value"><?= (int) $stats['active_products'] ?></span>
            <span class="kpi-sub">Available catalog</span>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon purple">👥</div>
        <div class="kpi-details">
            <span class="kpi-label">Active Customers</span>
            <span class="kpi-value"><?= (int) $stats['active_customers'] ?></span>
            <span class="kpi-sub">Registered accounts</span>
        </div>
    </div>
</div>

<!-- Customer Unsettled Purchases Overview -->
<div class="card">
    <div class="card-header">
        <h2>Customer Purchase Status & Pending Orders</h2>
        <a href="<?= base_path('/purchases/create') ?>" class="btn btn-success btn-sm">+ Log Purchase</a>
    </div>

    <?php if (empty($customerOverview)): ?>
        <p class="text-muted">No active customers found.</p>
    <?php else: ?>
        <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Customer Name</th>
                    <th class="hide-mobile">Phone</th>
                    <th>Unsettled Purchases</th>
                    <th style="text-align:right;">Quick Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customerOverview as $cust): ?>
                <?php $unsettled = (int) $cust['unsettled_count']; ?>
                <tr>
                    <td><strong><?= View::e($cust['name']) ?></strong></td>
                    <td class="hide-mobile"><?= View::e($cust['phone'] ?? '-') ?></td>
                    <td>
                        <?php if ($unsettled > 0): ?>
                            <span class="badge badge-unsettled">
                                ⏳ <?= $unsettled ?> <?= $unsettled === 1 ? 'Order' : 'Orders' ?> Pending
                            </span>
                        <?php else: ?>
                            <span class="badge badge-active">
                                ✓ Up to Date
                            </span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;">
                        <div class="action-btn-group">
                            <a href="<?= base_path('/purchases/create?customer_id=' . (int) $cust['id']) ?>" class="btn-action" title="Log Purchase" style="color:#16a34a;">
                                <span>+ Order</span>
                            </a>
                            <a href="<?= base_path('/purchases?customer_id=' . (int) $cust['id']) ?>" class="btn-action btn-action-view" title="View Customer Purchases">
                                <span>Orders</span>
                            </a>
                            <?php if ($unsettled > 0): ?>
                                <a href="<?= base_path('/settlements/create?customer_id=' . (int) $cust['id']) ?>" class="btn-action" title="Create Settlement" style="color:#2563eb;">
                                    <span>Settle</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<!-- Recent Purchases Activity -->
<div class="card">
    <div class="card-header">
        <h2>Recent Purchase Activity</h2>
        <a href="<?= base_path('/purchases') ?>" class="btn btn-sm">View all purchases &rarr;</a>
    </div>

    <?php if (empty($recentPurchases)): ?>
        <p class="text-muted">No recent purchase orders found.</p>
    <?php else: ?>
        <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Customer</th>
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
                    <td><strong><?= View::e($p['customer_name']) ?></strong></td>
                    <td><?= View::date($p['purchase_date']) ?> <span class="text-muted" style="font-size:12px;">(<?= View::dayName($p['purchase_date']) ?>)</span></td>
                    <td class="hide-mobile"><?= View::time($p['purchase_time']) ?></td>
                    <td>
                        <span class="badge badge-primary">
                            <?= (int) $p['total_items'] ?> <?= (int) $p['total_items'] === 1 ? 'Product' : 'Products' ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($p['invoice_no'] !== null): ?>
                            <span class="badge badge-settled">#<?= (int) $p['invoice_no'] ?></span>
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
</div>

<!-- Quick Navigation Bar -->
<div class="card">
    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <span style="font-weight:700; color:var(--dark-color); margin-right:8px;">Quick Links:</span>
        <a href="<?= base_path('/purchases/create') ?>" class="btn btn-success btn-sm">+ Log Purchase</a>
        <a href="<?= base_path('/settlements/create') ?>" class="btn btn-sm">+ Create Settlement</a>
        <a href="<?= base_path('/payments/create') ?>" class="btn btn-sm" style="background:#0284c7; border-color:#0284c7;">+ Record Payment</a>
        <a href="<?= base_path('/products') ?>" class="btn btn-cancel btn-sm">Manage Products</a>
        <a href="<?= base_path('/settlements') ?>" class="btn btn-cancel btn-sm">Settlement History</a>
    </div>
</div>