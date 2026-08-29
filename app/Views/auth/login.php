<div class="login-wrapper">
    <div class="card">
        <h1>Purchase Tracker</h1>
        <form method="POST" action="<?= base_path('/login') ?>">
            <?= \App\Core\CSRF::field() ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-success" style="width:100%;">Login</button>
        </form>
    </div>
</div>