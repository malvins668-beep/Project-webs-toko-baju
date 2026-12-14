<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('admin');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $moderationStatus = $_POST['moderation_status'] ?? '';
    if (!in_array($moderationStatus, ['approved','blocked'], true)) {
        flash('error', 'Status moderasi produk tidak valid.');
    } else {
        $update = $pdo->prepare('UPDATE products SET moderation_status=?,status=IF(?=\'blocked\',\'inactive\',status) WHERE id=?');
        $update->execute([$moderationStatus,$moderationStatus,(int) ($_POST['product_id'] ?? 0)]);
        flash('success', $moderationStatus === 'blocked' ? 'Produk diblokir dari katalog pembeli.' : 'Produk disetujui. Produk tampil jika penjual juga mengaktifkan listing.');
    }
    header('Location: ' . url('admin/products.php'));
    exit;
}
$products = $pdo->query("SELECT p.id,p.name,p.price,p.image,p.status,p.moderation_status,c.name AS category_name,s.name AS store_name,COALESCE(SUM(v.stock),0) AS stock FROM products p JOIN stores s ON s.id=p.store_id LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN product_variants v ON v.product_id=p.id GROUP BY p.id ORDER BY FIELD(p.moderation_status,'pending','blocked','approved'),p.created_at DESC")->fetchAll();
$pageTitle = 'Moderasi produk';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell"><div class="page-heading"><div><p class="eyebrow">KATALOG MARKETPLACE</p><h1>Moderasi produk</h1><p>Produk baru menunggu persetujuan admin. Listing aktif tetap dikendalikan penjual.</p></div></div><div class="dashboard-layout"><aside class="side-nav"><a href="<?= h(url('admin/dashboard.php')); ?>">Ringkasan</a><a href="<?= h(url('admin/users.php')); ?>">Pengguna</a><a class="active" href="<?= h(url('admin/products.php')); ?>">Produk</a><a href="<?= h(url('admin/orders.php')); ?>">Pesanan</a></aside><section class="panel dashboard-main"><div class="table-wrap"><table><thead><tr><th>Produk</th><th>Toko</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Listing toko</th><th>Moderasi admin</th><th>Aksi</th></tr></thead><tbody><?php foreach ($products as $product): ?><tr><td><div class="table-product"><img src="<?= h(product_image($product['image'])); ?>" alt=""><strong><?= h($product['name']); ?></strong></div></td><td><?= h($product['store_name']); ?></td><td><?= h($product['category_name'] ?? '-'); ?></td><td><?= money($product['price']); ?></td><td><?= (int) $product['stock']; ?></td><td><span class="status-badge <?= h($product['status']); ?>"><?= h(status_label($product['status'])); ?></span></td><td><span class="status-badge <?= h($product['moderation_status']); ?>"><?= h(status_label($product['moderation_status'])); ?></span></td><td><div class="inline-actions"><?php if ($product['moderation_status'] !== 'approved'): ?><form method="post" class="inline-form"><?= csrf_field(); ?><input type="hidden" name="product_id" value="<?= (int) $product['id']; ?>"><input type="hidden" name="moderation_status" value="approved"><button class="small-button" type="submit">Setujui</button></form><?php endif; ?><?php if ($product['moderation_status'] !== 'blocked'): ?><form method="post" class="inline-form"><?= csrf_field(); ?><input type="hidden" name="product_id" value="<?= (int) $product['id']; ?>"><input type="hidden" name="moderation_status" value="blocked"><button class="small-button danger" type="submit" data-confirm="Blokir produk ini? Produk akan disembunyikan dari katalog.">Blokir</button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div></section></div></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
