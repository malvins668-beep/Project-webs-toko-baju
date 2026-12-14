<?php
$pageTitle = $pageTitle ?? 'VINStyle';
$activeNav = $activeNav ?? '';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f7f8f5">
    <title><?= h($pageTitle); ?> | VINStyle</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= h(asset('css/style.css?v=2')); ?>">
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= h(url('index.php')); ?>">VIN<span>Style</span><i>marketplace</i></a>
    <nav class="main-nav" aria-label="Navigasi utama">
        <a class="<?= $activeNav === 'home' ? 'active' : ''; ?>" href="<?= h(url('index.php')); ?>">Beranda</a>
        <a class="<?= $activeNav === 'catalog' ? 'active' : ''; ?>" href="<?= h(url('index.php#koleksi')); ?>">Koleksi</a>
        <?php if ($user): ?>
            <?php if ($user['role'] === 'buyer'): ?>
                <a href="<?= h(url('buyer/cart.php')); ?>">Keranjang</a>
                <a href="<?= h(url('buyer/orders.php')); ?>">Pesanan</a>
            <?php elseif ($user['role'] === 'seller'): ?>
                <a href="<?= h(url('seller/dashboard.php')); ?>">Dashboard</a>
                <a href="<?= h(url('seller/products.php')); ?>">Produk saya</a>
                <a href="<?= h(url('seller/orders.php')); ?>">Pesanan masuk</a>
            <?php else: ?>
                <a href="<?= h(url('admin/dashboard.php')); ?>">Dashboard</a>
                <a href="<?= h(url('admin/users.php')); ?>">Pengguna</a>
                <a href="<?= h(url('admin/products.php')); ?>">Moderasi</a>
                <a href="<?= h(url('admin/orders.php')); ?>">Pesanan</a>
            <?php endif; ?>
            <span class="nav-user"><?= h($user['name']); ?></span>
            <form class="inline-form" method="post" action="<?= h(url('logout.php')); ?>"><?= csrf_field(); ?><button class="nav-button" type="submit">Keluar</button></form>
        <?php else: ?>
            <a class="login-link" href="<?= h(url('login.php')); ?>">Masuk</a>
            <a class="nav-cta" href="<?= h(url('register.php')); ?>">Buat akun</a>
        <?php endif; ?>
    </nav>
</header>
<?php if ($message = flash('success')): ?><div class="flash success-flash" role="status"><?= h($message); ?></div><?php endif; ?>
<?php if ($message = flash('error')): ?><div class="flash error-flash" role="alert"><?= h($message); ?></div><?php endif; ?>
