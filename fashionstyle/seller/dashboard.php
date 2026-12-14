<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('seller');
$pdo = db();
$user = current_user();
$storeQuery = $pdo->prepare('SELECT * FROM stores WHERE user_id=?');
$storeQuery->execute([$user['id']]);
$store = $storeQuery->fetch();
$productStats = $pdo->prepare("SELECT COUNT(DISTINCT p.id) AS products,COALESCE(SUM(v.stock),0) AS stock FROM products p LEFT JOIN product_variants v ON v.product_id=p.id WHERE p.store_id=? AND p.status='active' AND p.moderation_status='approved'");
$productStats->execute([$store['id']]);
$summary = $productStats->fetch();
$orderStats = $pdo->prepare('SELECT COUNT(DISTINCT oi.order_id) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE oi.seller_id=? AND o.status<>\'cancelled\'');
$orderStats->execute([$user['id']]);
$recentQuery = $pdo->prepare('SELECT o.id,o.status,o.created_at,u.name AS buyer,COUNT(oi.id) AS items,SUM(oi.quantity*oi.unit_price) AS total FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN users u ON u.id=o.buyer_id WHERE oi.seller_id=? GROUP BY o.id ORDER BY o.created_at DESC LIMIT 8');
$recentQuery->execute([$user['id']]);
$recent = $recentQuery->fetchAll();
$pageTitle = 'Dashboard penjual';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell"><div class="page-heading"><div><p class="eyebrow">RUANG TOKO</p><h1><?= h($store['name'] ?? 'Toko saya'); ?></h1><p>Kelola produk, stok, dan pesanan tokomu.</p></div><a class="button" href="<?= h(url('seller/products.php')); ?>">Kelola produk</a></div>
<div class="dashboard-layout"><aside class="side-nav"><a class="active" href="<?= h(url('seller/dashboard.php')); ?>">Ringkasan</a><a href="<?= h(url('seller/products.php')); ?>">Produk saya</a><a href="<?= h(url('seller/orders.php')); ?>">Pesanan masuk</a></aside><div class="dashboard-main"><section class="stats-grid"><article class="stat-card"><span>Produk aktif</span><strong><?= (int) ($summary['products'] ?? 0); ?></strong></article><article class="stat-card"><span>Total stok</span><strong><?= (int) ($summary['stock'] ?? 0); ?></strong></article><article class="stat-card"><span>Pesanan masuk</span><strong><?= (int) $orderStats->fetchColumn(); ?></strong></article><article class="stat-card"><span>Nama toko</span><strong style="font-size:1rem"><?= h($store['name'] ?? '-'); ?></strong></article></section><section class="panel"><div class="panel-heading"><h2>Pesanan terbaru</h2><a href="<?= h(url('seller/orders.php')); ?>">Lihat semua</a></div><div class="table-wrap"><table><thead><tr><th>Pesanan</th><th>Pembeli</th><th>Item toko</th><th>Total toko</th><th>Status</th></tr></thead><tbody><?php foreach ($recent as $order): ?><tr><td>#<?= (int) $order['id']; ?></td><td><?= h($order['buyer']); ?></td><td><?= (int) $order['items']; ?></td><td><?= money($order['total']); ?></td><td><span class="status-badge <?= h($order['status']); ?>"><?= h(status_label($order['status'])); ?></span></td></tr><?php endforeach; ?><?php if (!$recent): ?><tr><td colspan="5">Belum ada pesanan masuk.</td></tr><?php endif; ?></tbody></table></div></section></div></div></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
