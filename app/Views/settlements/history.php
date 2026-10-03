<?php /** @var array $invoices @var array $customers @var mixed $selectedCustomerId @var bool $isStaff @var int $page @var int $totalPages @var int $totalRecords */ ?>
<?php use App\Core\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
    <h1 style="margin:0;"><?= $isStaff ? 'Settlements' : 'My Settlements' ?></h1>
    <?php if ($isStaff): ?>
        <a href="<?= base_path('/settlements/create') ?>" class="btn btn-success">+ New Settlement</a>
    <?php else: ?>
        <a href="<?= base_path('/settlements/estimate') ?>" class="btn btn-sm" style="background:#2563eb; color:#ffffff; font-weight:600;">
            🧮 View Estimate
        </a>
    <?php endif; ?>
</div>

<?php if ($isStaff): ?>
<div class="card" style="margin-bottom:16px;">
    <form method="get" action="<?= base_path('/settlements') ?>" class="filter-form" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
        <div class="form-group" style="margin-bottom:0; flex:1; min-width:200px; max-width:320px;">
            <label for="customer_id">Filter by customer</label>
            <select name="customer_id" id="customer_id">
                <option value="">All customers</option>
                <?php foreach ($customers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= ($selectedCustomerId !== null && (string) $selectedCustomerId === (string) $c['id']) ? 'selected' : '' ?>>
                        <?= View::e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn">Filter</button>
            <?php if (!empty($selectedCustomerId)): ?>
                <a href="<?= base_path('/settlements') ?>" class="btn btn-cancel">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>
<?php endif; ?>

<?php if (count($invoices) === 0): ?>
    <div class="card">
        <p class="text-muted">No settlements found.</p>
    </div>
<?php else: ?>
    <?php
    $sortToggle = ($currentSort === 'asc') ? 'desc' : 'asc';
    $sortParams = array_merge($_GET, ['sort' => $sortToggle, 'page' => 1]);
    ?>
    <div class="table-wrapper">
    <table>
            <thead>
                <tr>
                    <th>
                        <a href="?<?= http_build_query($sortParams) ?>" style="color:inherit; text-decoration:none; display:inline-flex; align-items:center; gap:4px;" title="Sort (Currently <?= strtoupper($currentSort) ?>)">
                            Invoice # <span style="font-size:11px; color:#2563eb;"><?= $currentSort === 'asc' ? '▲' : '▼' ?></span>
                        </a>
                    </th>
                    <?php if ($isStaff): ?><th>Customer</th><?php endif; ?>
                    <th class="hide-mobile">
                        <a href="?<?= http_build_query($sortParams) ?>" style="color:inherit; text-decoration:none; display:inline-flex; align-items:center; gap:4px;" title="Sort (Currently <?= strtoupper($currentSort) ?>)">
                            Period <span style="font-size:11px; color:#2563eb;"><?= $currentSort === 'asc' ? '▲' : '▼' ?></span>
                        </a>
                    </th>
                    <th class="hide-mobile">Total Due</th>
                    <th class="hide-mobile">Paid</th>
                    <th>Balance Due</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoices as $i): ?>
                <tr>
                    <td><strong>#<?= (int) $i['invoice_no'] ?></strong></td>
                    <?php if ($isStaff): ?><td><?= View::e($i['customer_name']) ?></td><?php endif; ?>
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
                            <a href="<?= base_path('/settlements/' . (int) $i['invoice_no'] . '/view') ?>" class="btn-action btn-action-view" title="View Statement Details">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                <span>View</span>
                            </a>
                            <a href="<?= base_path('/settlements/' . (int) $i['invoice_no'] . '/download') ?>" class="btn-action" title="Download PDF" style="color:#2563eb;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                <span>PDF</span>
                            </a>
                            <?php if ($isStaff && (float) $i['balance_due'] > 0 && empty($i['carried_forward_to'])): ?>
                                <a href="<?= base_path('/payments/create?invoice_no=' . (int) $i['invoice_no']) ?>" class="btn-action" title="Record Payment" style="color:#16a34a;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                                    <span>Pay</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <?php if (!empty($totalPages) && $totalPages > 1): ?>
        <div class="pagination-bar">
            <span class="pagination-info">Page <?= (int) $page ?> of <?= (int) $totalPages ?> (<?= (int) $totalRecords ?> total settlements)</span>
            <div class="pagination-controls">
                <?php $queryParams = $_GET; ?>
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page - 1])) ?>" class="btn-page">&lt; Prev</a>
                <?php else: ?>
                    <span class="btn-page disabled">&lt; Prev</span>
                <?php endif; ?>

                <span class="btn-page active"><?= (int) $page ?></span>

                <?php if ($page < $totalPages): ?>
                    <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page + 1])) ?>" class="btn-page">Next &gt;</a>
                <?php else: ?>
                    <span class="btn-page disabled">Next &gt;</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

<?php endif; ?>