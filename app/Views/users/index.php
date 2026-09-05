<?php /** @var array $users @var int $page @var int $totalPages @var int $totalRecords */ ?>
<?php use App\Core\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
    <h1 style="margin:0;">Users</h1>
    <a href="<?= base_path('/users/create') ?>" class="btn btn-success">+ New User</a>
</div>

<div class="table-wrapper">
<table>
    <thead>
        <tr>
            <th>Name</th>
            <th class="hide-mobile">Username</th>
            <th>Phone</th>
            <th class="hide-mobile">Email</th>
            <th>Role</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $user): ?>
        <tr>
            <td><strong><?= View::e($user['name']) ?></strong></td>
            <td class="hide-mobile"><?= View::e($user['username']) ?></td>
            <td><?= View::e($user['phone']) ?></td>
            <td class="hide-mobile"><?= View::e($user['email'] ?? '-') ?></td>
            <td>
                <span class="badge badge-primary"><?= View::e(ucfirst($user['role'])) ?></span>
            </td>
            <td>
                <span class="badge <?= $user['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                    <?= View::e(ucfirst($user['status'])) ?>
                </span>
            </td>
            <td style="text-align:right;">
                <div class="action-btn-group">
                    <a href="<?= base_path('/users/' . (int) $user['id'] . '/edit') ?>" class="btn-action btn-action-edit" title="Edit User">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                        <span>Edit</span>
                    </a>
                    <a href="<?= base_path('/users/' . (int) $user['id']) ?>" class="btn-action btn-action-view" title="View User Profile">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        <span>View</span>
                    </a>
                    <?php if ((int) $user['id'] !== (int) \App\Core\Auth::id()): ?>
                    <form method="POST" action="<?= base_path('/users/' . (int) $user['id'] . '/delete') ?>" onsubmit="return confirm('Delete this user?');">
                        <?= \App\Core\CSRF::field() ?>
                        <button type="submit" class="btn-action btn-action-delete" title="Delete User">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            <span>Delete</span>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($users)): ?>
        <tr>
            <td colspan="7" class="text-center text-muted">No users found.</td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<?php if (!empty($totalPages) && $totalPages > 1): ?>
<div class="pagination-bar">
    <span class="pagination-info">Page <?= (int) $page ?> of <?= (int) $totalPages ?> (<?= (int) $totalRecords ?> total users)</span>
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