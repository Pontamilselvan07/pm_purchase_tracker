<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \App\Core\View::e($title ?? 'Purchase Tracker') ?></title>
    <link rel="stylesheet" href="<?= \App\Core\View::e(base_path('/css/app.css')) ?>">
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
    <script src="<?= \App\Core\View::e(base_path('/js/app.js')) ?>"></script>
    <?php foreach (($scripts ?? []) as $script): ?>
        <script src="<?= \App\Core\View::e(base_path($script)) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
