<?php /** @var array $kpis @var array $topPendingCustomers @var array $recentUnpaidInvoices @var array $systemStats */ ?>
<?php use App\Core\View; ?>

<h1>Admin Dashboard</h1>

<!-- Business & Financial KPI Grid -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon blue">💰</div>
        <div class="kpi-details">
            <span class="kpi-label">Total Invoiced Sales</span>
            <span class="kpi-value text-bold"><?= View::money($kpis['total_sales']) ?></span>
            <span class="kpi-sub"><?= (int) $kpis['total_invoices'] ?> invoices generated</span>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon green">💳</div>
        <div class="kpi-details">
            <span class="kpi-label">Payments Received</span>
            <span class="kpi-value text-success"><?= View::money($kpis['total_received']) ?></span>
            <span class="kpi-sub">Total collected cash</span>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon red">⚠️</div>
        <div class="kpi-details">
            <span class="kpi-label">Total Outstanding</span>
            <span class="kpi-value text-danger"><?= View::money($kpis['pending_balance']) ?></span>
            <span class="kpi-sub">Across all customers</span>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon purple">🛒</div>
        <div class="kpi-details">
            <span class="kpi-label">Total Orders</span>
            <span class="kpi-value"><?= (int) $kpis['total_purchases'] ?></span>
            <span class="kpi-sub">Lifetime purchase orders</span>
        </div>
    </div>
</div>

<!-- Top Customers by Pending Balance -->
<div class="card">
    <div class="card-header">
        <h2>Top Customers by Outstanding Balance</h2>
        <a href="<?= base_path('/users?role=customer') ?>" class="btn btn-sm">All Customers &rarr;</a>
    </div>

    <?php if (empty($topPendingCustomers)): ?>
        <p class="text-muted">No pending customer balances found. All accounts are settled.</p>
    <?php else: ?>
        <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Customer Name</th>
                    <th class="hide-mobile">Invoices</th>
                    <th class="hide-mobile">Total Paid</th>
                    <th>Pending Balance</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topPendingCustomers as $c): ?>
                <tr>
                    <td>
                        <strong><?= View::e($c['name']) ?></strong>
                        <?php if (!empty($c['phone'])): ?>
                            <span class="text-muted" style="font-size:12px; display:block;"><?= View::e($c['phone']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="hide-mobile"><?= (int) $c['invoice_count'] ?> Invoices</td>
                    <td class="hide-mobile text-success"><?= View::money($c['total_paid']) ?></td>
                    <td>
                        <strong class="text-danger" style="font-size:14px;"><?= View::money($c['balance_due']) ?></strong>
                    </td>
                    <td style="text-align:right;">
                        <div class="action-btn-group">
                            <a href="<?= base_path('/users/' . (int) $c['id']) ?>" class="btn-action btn-action-view" title="View Customer Profile">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                <span>Profile</span>
                            </a>
                            <a href="<?= base_path('/payments/create') ?>" class="btn-action" title="Record Payment" style="color:#16a34a;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                                <span>Pay</span>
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

<!-- Recent Unpaid / Open Invoices -->
<div class="card">
    <div class="card-header">
        <h2>Recent Unpaid Invoices</h2>
        <a href="<?= base_path('/settlements') ?>" class="btn btn-sm">All Settlements &rarr;</a>
    </div>

    <?php if (empty($recentUnpaidInvoices)): ?>
        <p class="text-muted">No unpaid invoices at this time.</p>
    <?php else: ?>
        <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Customer</th>
                    <th class="hide-mobile">Period</th>
                    <th class="hide-mobile">Total Due</th>
                    <th>Balance Due</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentUnpaidInvoices as $inv): ?>
                <tr>
                    <td><strong>#<?= (int) $inv['invoice_no'] ?></strong></td>
                    <td><?= View::e($inv['customer_name']) ?></td>
                    <td class="hide-mobile"><?= View::date($inv['from_date']) ?> &ndash; <?= View::date($inv['to_date']) ?></td>
                    <td class="hide-mobile"><?= View::money($inv['total_due']) ?></td>
                    <td>
                        <strong class="text-danger"><?= View::money($inv['balance_due']) ?></strong>
                    </td>
                    <td style="text-align:right;">
                        <div class="action-btn-group">
                            <a href="<?= base_path('/settlements/' . (int) $inv['invoice_no'] . '/view') ?>" class="btn-action btn-action-view" title="View Invoice">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                <span>View</span>
                            </a>
                            <a href="<?= base_path('/settlements/' . (int) $inv['invoice_no'] . '/download') ?>" class="btn-action" title="Download PDF" style="color:#2563eb;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                <span>PDF</span>
                            </a>
                            <a href="<?= base_path('/payments/create?invoice_no=' . (int) $inv['invoice_no']) ?>" class="btn-action" title="Record Payment" style="color:#16a34a;">
                                <span>Pay</span>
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

<!-- System Health Overview Bar -->
<div class="system-health-bar">
    <div class="health-stat">
        <span class="num"><?= (int) $systemStats['active_customers'] ?></span>
        <span class="lbl">Active Customers</span>
    </div>
    <div class="health-stat">
        <span class="num"><?= (int) $systemStats['inactive_customers'] ?></span>
        <span class="lbl">Inactive Customers</span>
    </div>
    <div class="health-stat">
        <span class="num"><?= (int) $systemStats['total_products'] ?></span>
        <span class="lbl">Active Products</span>
    </div>
    <div class="health-stat">
        <span class="num"><?= (int) $systemStats['total_managers'] ?></span>
        <span class="lbl">Managers</span>
    </div>
    <div class="health-stat">
        <span class="num"><?= (int) $systemStats['total_admins'] ?></span>
        <span class="lbl">Admins</span>
    </div>
</div>