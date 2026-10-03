<div class="card" style="max-width:600px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h1 style="margin:0; font-size:1.4rem;">New User</h1>
        <a href="<?= base_path('/users') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">&larr; Back</a>
    </div>
    <form method="POST" action="<?= base_path('/users/store') ?>" id="user-create-form">
        <?= \App\Core\CSRF::field() ?>
        <div class="form-group">
            <label for="name">Name *</label>
            <input type="text" id="name" name="name" minlength="2" maxlength="100" placeholder="Full Name" required>
        </div>
        <div class="form-group">
            <label for="phone">Phone Number *</label>
            <input type="tel" id="phone" name="phone" minlength="7" maxlength="15" placeholder="e.g. 9876543210" required>
        </div>
        <div class="form-group">
            <label for="email">Email (optional)</label>
            <input type="email" id="email" name="email" maxlength="100" placeholder="user@example.com">
        </div>
        <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+" title="Letters, numbers, and underscores only" placeholder="username" required>
        </div>
        <div class="form-group">
            <label for="password">Password * (min 6 chars)</label>
            <input type="password" id="password" name="password" minlength="6" placeholder="••••••••" required>
        </div>
        <div class="form-group">
            <label for="role">Role *</label>
            <select id="role" name="role" required>
                <option value="customer">Customer</option>
                <option value="manager">Manager</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        <div style="display:flex; gap:10px; align-items:center; margin-top:14px;">
            <button type="submit" class="btn btn-success">Create User</button>
            <a href="<?= base_path('/users') ?>" class="btn" data-back style="background:#95a5a6;">Cancel</a>
        </div>
    </form>
</div>