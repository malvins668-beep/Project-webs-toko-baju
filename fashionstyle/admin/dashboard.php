<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('admin');
$pdo = db();
$stats = [
    'Pengguna' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'Produk aktif' => (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status='active' AND moderation_status='approved'")->fetchColumn(),
    'Pesanan' => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'Nilai transaksi' => money($pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status<>'cancelled'")->fetchColumn()),
];
$recent = $pdo->query('SELECT o.id,o.total,o.status,o.created_at,u.name AS buyer FROM orders o JOIN users u ON u.id=o.buyer_id ORDER BY o.created_at DESC LIMIT 8')->fetchAll();
$pageTitle = 'Dashboard admin';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell"><div class="page-heading"><div><p class="eyebrow">PUSAT KENDALI</p><h1>Dashboard admin</h1><p>Ringkasan aktivitas VINStyle Marketplace.</p></div></div>
<div class="dashboard-layout"><aside class="side-nav"><a class="active" href="<?= h(url('admin/dashboard.php')); ?>">Ringkasan</a><a href="<?= h(url('admin/users.php')); ?>">Pengguna</a><a href="<?= h(url('admin/products.php')); ?>">Produk</a><a href="<?= h(url('admin/orders.php')); ?>">Pesanan</a></aside>
<div class="dashboard-main"><section class="stats-grid"><?php foreach ($stats as $label => $value): ?><article class="stat-card"><span><?= h($label); ?></span><strong><?= h($value); ?></strong></article><?php endforeach; ?></section>
<section class="panel"><div class="panel-heading"><h2>Pesanan terbaru</h2><a href="<?= h(url('admin/orders.php')); ?>">Kelola pesanan</a></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Pembeli</th><th>Total</th><th>Tanggal</th><th>Status</th></tr></thead><tbody><?php foreach ($recent as $order): ?><tr><td>#<?= (int) $order['id']; ?></td><td><?= h($order['buyer']); ?></td><td><?= money($order['total']); ?></td><td><?= h(date('d M Y', strtotime($order['created_at']))); ?></td><td><span class="status-badge <?= h($order['status']); ?>"><?= h(status_label($order['status'])); ?></span></td></tr><?php endforeach; ?><?php if (!$recent): ?><tr><td colspan="5">Belum ada transaksi.</td></tr><?php endif; ?></tbody></table></div></section></div></div></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
