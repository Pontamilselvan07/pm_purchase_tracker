<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; flex-wrap:wrap; gap:10px;">
        <h2>Users</h2>
        <a href="<?= base_path('/users/create') ?>" class="btn btn-success">+ New User</a>
    </div>

    <div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?= \App\Core\View::e($user['name']) ?></td>
                <td><?= \App\Core\View::e($user['username']) ?></td>
                <td><?= \App\Core\View::e($user['phone']) ?></td>
                <td><?= \App\Core\View::e($user['email'] ?? '-') ?></td>
                <td><?= \App\Core\View::e(ucfirst($user['role'])) ?></td>
                <td>
                    <span class="badge <?= $user['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                        <?= \App\Core\View::e(ucfirst($user['status'])) ?>
                    </span>
                </td>
                <td>
                    <a href="<?= base_path('/users/' . $user['id'] . '/edit') ?>" class="btn btn-sm">Edit</a>
                    <?php if ($user['id'] != \App\Core\Auth::id()): ?>
                    <form method="POST" action="<?= base_path('/users/' . $user['id'] . '/delete') ?>" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                        <?= \App\Core\CSRF::field() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>