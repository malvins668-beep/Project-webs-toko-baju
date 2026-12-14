<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
$product = null;
$variants = [];
$error = null;
try {
    $pdo = db();
    $statement = $pdo->prepare("SELECT p.*,c.name AS category_name,s.name AS store_name FROM products p JOIN stores s ON s.id=p.store_id LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.status='active' AND p.moderation_status='approved'");
    $statement->execute([(int) ($_GET['id'] ?? 0)]);
    $product = $statement->fetch();
    if ($product) {
        $variantQuery = $pdo->prepare('SELECT id,size,color,stock FROM product_variants WHERE product_id=? AND stock>0 ORDER BY size,color');
        $variantQuery->execute([$product['id']]);
        $variants = $variantQuery->fetchAll();
    }
} catch (Throwable $exception) { $error = 'Nyalakan MySQL pada XAMPP lalu muat ulang halaman ini.'; }
$pageTitle = $product['name'] ?? 'Detail produk';
$activeNav = 'catalog';
require __DIR__ . '/includes/header.php';
?>
<main class="page-shell">
    <?php if ($error): ?><div class="panel"><p><?= h($error); ?></p></div>
    <?php elseif (!$product): ?><div class="empty-state"><h3>Produk tidak ditemukan</h3><a href="<?= h(url('index.php')); ?>">Kembali ke koleksi</a></div>
    <?php else: ?>
        <p><a class="legacy-link" href="<?= h(url('index.php')); ?>">← Kembali ke koleksi</a></p>
        <div class="detail-layout">
            <div class="detail-photo"><img src="<?= h(product_image($product['image'])); ?>" alt="<?= h($product['name']); ?>"></div>
            <section class="detail-info">
                <p class="eyebrow"><?= h($product['category_name'] ?? 'Fashion'); ?> · <?= h($product['store_name']); ?></p>
                <h1><?= h($product['name']); ?></h1>
                <p class="detail-price"><?= money($product['price']); ?></p>
                <div class="product-meta"><div><span>Kategori</span><strong><?= h($product['category_name'] ?? '-'); ?></strong></div><div><span>Stok tersedia</span><strong><?= array_sum(array_column($variants, 'stock')); ?> item</strong></div></div>
                <p class="detail-description"><?= nl2br(h($product['description'])); ?></p>
                <?php if (!$variants): ?><div class="alert">Stok produk sedang habis.</div>
                <?php elseif (($user = current_user()) && $user['role'] === 'buyer'): ?>
                    <form class="form-stack" method="post" action="<?= h(url('buyer/cart.php')); ?>">
                        <?= csrf_field(); ?><input type="hidden" name="action" value="add">
                        <label>Pilih ukuran dan warna<select name="variant_id" required><?php foreach ($variants as $variant): ?><option value="<?= (int) $variant['id']; ?>"><?= h($variant['size']); ?> · <?= h($variant['color']); ?> (stok <?= (int) $variant['stock']; ?>)</option><?php endforeach; ?></select></label>
                        <label>Jumlah<input type="number" name="quantity" min="1" max="99" value="1" data-quantity required></label>
                        <button class="button" type="submit">Tambah ke keranjang</button>
                    </form>
                <?php elseif (current_user()): ?><p class="alert">Akun ini bukan akun pembeli. Keluar, lalu masuk atau daftar sebagai pembeli untuk berbelanja.</p>
                <?php else: ?><a class="button" href="<?= h(url('login.php')); ?>">Masuk untuk membeli</a><?php endif; ?>
            </section>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
