<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \App\Core\View::e($title ?? 'Purchase Tracker') ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; color: #333; }
        .container { max-width: 1100px; margin: 0 auto; padding: 15px; }
        .navbar { background: #2c3e50; color: #fff; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; position: relative; }
        .navbar a { color: #fff; text-decoration: none; }
        .navbar .brand { font-weight: bold; font-size: 1.2em; }
        .navbar .brand a:hover { text-decoration: none; }
        .nav-toggle { display: none; background: none; border: none; color: #fff; font-size: 24px; cursor: pointer; padding: 5px; }
        .nav-links { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .nav-links a:hover { text-decoration: underline; }
        .flash { padding: 12px 20px; margin: 15px 0; border-radius: 4px; }
        .flash.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .flash.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .card { background: #fff; border-radius: 6px; padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .card h2 { margin-bottom: 15px; }
        .table-wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; min-width: 600px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; white-space: nowrap; }
        .btn { display: inline-block; padding: 8px 16px; background: #3498db; color: #fff; border: none; border-radius: 4px; text-decoration: none; cursor: pointer; font-size: 14px; }
        .btn:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #229954; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #3498db; }
        .error-text { color: #e74c3c; font-size: 13px; margin-top: 4px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mt-20 { margin-top: 20px; }
        .mb-20 { margin-bottom: 20px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .stat { text-align: center; padding: 20px; }
        .stat .value { font-size: 2em; font-weight: bold; color: #2c3e50; }
        .stat .label { color: #7f8c8d; margin-top: 5px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 12px; font-size: 12px; }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-inactive { background: #f8d7da; color: #721c24; }
        .badge-settled { background: #cce5ff; color: #004085; }
        .badge-unsettled { background: #fff3cd; color: #856404; }
        .text-muted { color: #7f8c8d; }
        .text-success { color: #27ae60; }
        .text-danger { color: #e74c3c; }
        .text-bold { font-weight: bold; }
        .total-row td { font-weight: bold; background: #f8f9fa; }
        .day-section { margin-top: 20px; }
        .day-section h3 { margin-bottom: 10px; color: #2c3e50; }
        .login-wrapper { max-width: 400px; margin: 80px auto; }
        .login-wrapper .card { padding: 30px; }
        .login-wrapper h1 { text-align: center; margin-bottom: 20px; color: #2c3e50; }
        .nav-right { display: flex; align-items: center; }
        .nav-right .user-info { margin-right: 15px; font-size: 14px; }
        .nav-right .logout { color: #e74c3c; }

        @media (max-width: 768px) {
            .container { padding: 10px; }
            .navbar { flex-wrap: wrap; padding: 10px 15px; }
            .nav-toggle { display: block; }
            .nav-links { display: none; width: 100%; flex-direction: column; align-items: flex-start; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.2); }
            .nav-links.active { display: flex; }
            .nav-links a { padding: 8px 0; width: 100%; }
            .grid-2 { grid-template-columns: 1fr; }
            table { font-size: 13px; min-width: 500px; }
            th, td { padding: 8px 6px; }
            .card { padding: 15px; }
            .btn { padding: 10px 16px; font-size: 14px; }
            h1 { font-size: 1.4em; }
            h2 { font-size: 1.1em; }
            .stat .value { font-size: 1.5em; }
        }

        @media (max-width: 480px) {
            .container { padding: 8px; }
            .card { padding: 12px; margin-bottom: 12px; }
            table { font-size: 12px; min-width: 400px; }
            th, td { padding: 6px 4px; }
            .btn { padding: 8px 12px; font-size: 13px; width: 100%; text-align: center; }
            .btn-sm { padding: 6px 10px; font-size: 11px; }
            h1 { font-size: 1.2em; }
            .form-group input, .form-group select { padding: 8px 10px; font-size: 13px; }
        }
    </style>
    <?php foreach (($stylesheets ?? []) as $stylesheet): ?>
        <link rel="stylesheet" href="<?= \App\Core\View::e(base_path($stylesheet)) ?>">
    <?php endforeach; ?>
</head>
<body>
    <?php if (\App\Core\Auth::check()): ?>
    <nav class="navbar">
        <div class="brand"><a href="<?= base_path() ?>">Purchase Tracker</a></div>
        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">&#9776;</button>
        <div class="nav-links" id="navLinks">
            <?php if (\App\Core\Auth::isAdmin()): ?>
                <a href="<?= base_path('/admin/dashboard') ?>">Dashboard</a>
                <a href="<?= base_path('/users') ?>">Users</a>
                <a href="<?= base_path('/products') ?>">Products</a>
                <a href="<?= base_path('/purchases') ?>">Purchases</a>
                <a href="<?= base_path('/settlements') ?>">Settlements</a>
                <a href="<?= base_path('/payments/create') ?>">Record Payment</a>
            <?php elseif (\App\Core\Auth::isManager()): ?>
                <a href="<?= base_path('/manager/dashboard') ?>">Dashboard</a>
                <a href="<?= base_path('/products') ?>">Products</a>
                <a href="<?= base_path('/purchases') ?>">Purchases</a>
                <a href="<?= base_path('/settlements') ?>">Settlements</a>
                <a href="<?= base_path('/payments/create') ?>">Record Payment</a>
            <?php else: ?>
                <a href="<?= base_path('/customer/dashboard') ?>">Dashboard</a>
                <a href="<?= base_path('/purchases/create') ?>">Add Purchase</a>
                <a href="<?= base_path('/purchases') ?>">My Purchases</a>
                <a href="<?= base_path('/settlements') ?>">My Settlements</a>
            <?php endif; ?>
            <a href="<?= base_path('/logout') ?>">Logout</a>
        </div>
    </nav>
    <?php endif; ?>

    <div class="container">
        <?php foreach (\App\Core\View::getFlash() as $type => $message): ?>
            <div class="flash <?= \App\Core\View::e($type) ?>"><?= \App\Core\View::e($message) ?></div>
        <?php endforeach; ?>

        <?= $content ?>
    </div>

    <script>
        document.getElementById('navToggle').addEventListener('click', function() {
            document.getElementById('navLinks').classList.toggle('active');
        });
    </script>
    <?php foreach (($scripts ?? []) as $script): ?>
        <script src="<?= \App\Core\View::e(base_path($script)) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
