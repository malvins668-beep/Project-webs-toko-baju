<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
$pageTitle = 'Fashion, dengan caramu';
$activeNav = 'home';
$products = $categories = [];
$databaseError = null;
try {
    $pdo = db();
    $search = trim($_GET['q'] ?? '');
    $category = trim($_GET['kategori'] ?? '');
    $categories = $pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
    $sql = "SELECT p.*,c.name AS category_name,s.name AS store_name,p.price AS min_price,COALESCE(SUM(v.stock),0) AS stock
            FROM products p JOIN stores s ON s.id=p.store_id LEFT JOIN categories c ON c.id=p.category_id
            LEFT JOIN product_variants v ON v.product_id=p.id WHERE p.status='active' AND p.moderation_status='approved'";
    $params = [];
    if ($search !== '') { $sql .= ' AND (p.name LIKE ? OR p.description LIKE ? OR s.name LIKE ?)'; $term = '%' . $search . '%'; array_push($params, $term, $term, $term); }
    if (ctype_digit($category)) { $sql .= ' AND p.category_id=?'; $params[] = (int) $category; }
    $sql .= ' GROUP BY p.id ORDER BY p.created_at DESC LIMIT 24';
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $products = $statement->fetchAll();
} catch (Throwable $exception) {
    $databaseError = 'Nyalakan MySQL pada XAMPP untuk menggunakan marketplace. Setelah itu muat ulang halaman ini.';
}
require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="hero">
        <div class="hero-copy">
            <p class="eyebrow">VINSTYLE MARKETPLACE</p>
            <h1>Gaya yang terasa <em>paling kamu.</em></h1>
            <p>Temukan pilihan busana dari toko-toko independen. Lihat detail ukuran, pilih warna, dan belanja dengan nyaman.</p>
            <a class="button" href="#koleksi">Jelajahi koleksi</a>
        </div>
        <div class="hero-media"><img src="<?= h(asset('images/hero.jpg')); ?>" alt="Koleksi busana pilihan VINStyle"></div>
    </section>
    <section class="page-shell" id="koleksi">
        <?php if ($databaseError): ?>
            <div class="panel"><h2>Marketplace siap dibuka</h2><p><?= h($databaseError); ?></p><a class="button" href="<?= h(url('login.php')); ?>">Masuk atau daftar</a></div>
        <?php else: ?>
            <div class="section-heading"><div><p class="eyebrow">TEMUKAN FAVORITMU</p><h2>Koleksi pilihan</h2></div><span><?= count($products); ?> produk</span></div>
            <div class="home-categories">
                <?php foreach ($categories as $item): ?><a class="home-category" href="<?= h(url('index.php?kategori=' . $item['id'] . '#koleksi')); ?>"><?= h($item['name']); ?></a><?php endforeach; ?>
            </div>
            <form class="catalog-tools" method="get" action="<?= h(url('index.php')); ?>#koleksi">
                <input type="search" name="q" value="<?= h($_GET['q'] ?? ''); ?>" placeholder="Cari nama produk, kategori, atau toko..." aria-label="Cari produk">
                <select name="kategori" aria-label="Pilih kategori"><option value="">Semua kategori</option><?php foreach ($categories as $item): ?><option value="<?= (int) $item['id']; ?>" <?= (string) ($_GET['kategori'] ?? '') === (string) $item['id'] ? 'selected' : ''; ?>><?= h($item['name']); ?></option><?php endforeach; ?></select>
                <button class="button" type="submit">Cari produk</button>
            </form>
            <?php if (!$products): ?><div class="empty-state"><h3>Belum ada produk yang cocok</h3><p>Coba kata pencarian atau kategori lainnya.</p></div><?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                        <a class="product-card" href="<?= h(url('detail.php?id=' . $product['id'])); ?>">
                            <div class="product-photo"><img src="<?= h(product_image($product['image'])); ?>" alt="<?= h($product['name']); ?>" loading="lazy"></div>
                            <div class="product-details"><p class="product-category"><?= h($product['category_name'] ?? 'Fashion'); ?></p><h3><?= h($product['name']); ?></h3><p class="product-price"><?= money($product['min_price'] ?? $product['price']); ?></p><p class="product-store"><?= h($product['store_name']); ?></p></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
