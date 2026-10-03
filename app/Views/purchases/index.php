<?php /** @var array $purchases @var array $customers @var mixed $selectedCustomerId @var bool $isStaff @var bool $isAdmin @var int $page @var int $totalPages @var int $totalRecords */ ?>
<?php use App\Core\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
    <h1 style="margin:0;"><?= $isStaff ? 'Purchases' : 'My Purchases' ?></h1>
    <a href="<?= base_path('/purchases/create') ?>" class="btn btn-success">+ Add Purchase</a>
</div>

<div class="card" style="margin-bottom:16px; padding:14px 18px;">
    <form method="get" action="<?= base_path('/purchases') ?>" class="filter-form" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
        <?php if ($isStaff): ?>
            <div class="form-group" style="margin-bottom:0; flex:1; min-width:180px; max-width:280px;">
                <label for="customer_id">Customer</label>
                <select name="customer_id" id="customer_id">
                    <option value="">All customers</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= ($selectedCustomerId !== null && (string) $selectedCustomerId === (string) $c['id']) ? 'selected' : '' ?>>
                            <?= View::e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="form-group" style="margin-bottom:0; flex:1; min-width:160px; max-width:240px;">
            <label for="status">Settlement Status</label>
            <select name="status" id="status">
                <option value="">All Statuses</option>
                <option value="unsettled" <?= (!empty($selectedStatus) && $selectedStatus === 'unsettled') ? 'selected' : '' ?>>Unsettled Only</option>
                <option value="settled" <?= (!empty($selectedStatus) && $selectedStatus === 'settled') ? 'selected' : '' ?>>Settled Only</option>
            </select>
        </div>

        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn">Filter</button>
            <?php if (!empty($selectedCustomerId) || !empty($selectedStatus)): ?>
                <a href="<?= base_path('/purchases') ?>" class="btn btn-cancel">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if (count($purchases) === 0): ?>
    <div class="card">
        <p class="text-muted">No purchases found.</p>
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
                    <?php if ($isStaff): ?><th>Customer</th><?php endif; ?>
                    <th>
                        <a href="?<?= http_build_query($sortParams) ?>" style="color:inherit; text-decoration:none; display:inline-flex; align-items:center; gap:4px;" title="Sort by Date (Currently <?= strtoupper($currentSort) ?>)">
                            Date <span style="font-size:11px; color:#2563eb;"><?= $currentSort === 'asc' ? '▲' : '▼' ?></span>
                        </a>
                    </th>
                    <th>Time</th>
                    <th class="hide-mobile">Items</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($purchases as $p): ?>
                    <tr>
                        <?php if ($isStaff): ?>
                            <td>
                                <strong><?= View::e($p['customer_name']) ?></strong>
                            </td>
                        <?php endif; ?>
                        <td>
                            <strong><?= View::date($p['purchase_date']) ?></strong>
                            <span class="text-muted hide-mobile" style="font-size:12px;">(<?= View::dayName($p['purchase_date']) ?>)</span>
                        </td>
                        <td><?= View::time($p['purchase_time']) ?></td>
                        <td class="hide-mobile">
                            <span class="badge badge-primary">
                                <?= (int) $p['total_items'] ?> <?= (int) $p['total_items'] === 1 ? 'item' : 'items' ?>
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
                                <?php if ($p['invoice_no'] === null && $isStaff): ?>
                                    <a href="<?= base_path('/purchases/' . (int) $p['id'] . '/edit') ?>" class="btn-action btn-action-edit" title="Edit Purchase">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        <span>Edit</span>
                                    </a>
                                <?php endif; ?>
                                <a href="<?= base_path('/purchases/' . (int) $p['id']) ?>" class="btn-action btn-action-view" title="View Purchase Details">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    <span>View</span>
                                </a>
                                <?php if ($p['invoice_no'] === null && !empty($isAdmin)): ?>
                                    <form method="post" action="<?= base_path('/purchases/' . (int) $p['id'] . '/delete') ?>" onsubmit="return confirm('Delete this purchase order and all its items?');">
                                        <?= \App\Core\CSRF::field() ?>
                                        <button type="submit" class="btn-action btn-action-delete" title="Delete Purchase">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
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
            <span class="pagination-info">Page <?= (int) $page ?> of <?= (int) $totalPages ?> (<?= (int) $totalRecords ?> total purchases)</span>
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