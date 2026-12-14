<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('seller');
$pdo = db();
$user = current_user();
$storeQuery = $pdo->prepare('SELECT id FROM stores WHERE user_id=?');
$storeQuery->execute([$user['id']]);
$storeId = (int) $storeQuery->fetchColumn();
$categories = $pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$error = null;
$editing = null;
if (!empty($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $editQuery = $pdo->prepare('SELECT * FROM products WHERE id=? AND store_id=?');
    $editQuery->execute([(int) $_GET['edit'],$storeId]);
    $editing = $editQuery->fetch() ?: null;
    if ($editing) {
        $variantQuery = $pdo->prepare('SELECT size,color,stock FROM product_variants WHERE product_id=? ORDER BY size');
        $variantQuery->execute([$editing['id']]);
        $editing['variants'] = $variantQuery->fetchAll();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save';
    $productId = (int) ($_POST['product_id'] ?? 0);
    if ($action === 'listing_status') {
        $listingStatus = $_POST['listing_status'] ?? '';
        $findProduct = $pdo->prepare('SELECT moderation_status FROM products WHERE id=? AND store_id=?');
        $findProduct->execute([$productId,$storeId]);
        $moderationStatus = $findProduct->fetchColumn();
        if (!in_array($listingStatus, ['active','inactive'], true) || $moderationStatus === false || ($listingStatus === 'active' && $moderationStatus !== 'approved')) {
            flash('error', 'Listing tidak dapat diaktifkan. Pastikan produk disetujui admin terlebih dahulu.');
        } else {
            $update = $pdo->prepare('UPDATE products SET status=? WHERE id=? AND store_id=?');
            $update->execute([$listingStatus,$productId,$storeId]);
            flash('success', $listingStatus === 'active' ? 'Listing produk aktif dan dapat dilihat pembeli.' : 'Listing dinonaktifkan. Produk tidak tampil pada katalog.');
        }
        header('Location: ' . url('seller/products.php'));
        exit;
    }
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $color = trim($_POST['color'] ?? '');
    $variantText = trim($_POST['variants'] ?? '');
    $variantRows = [];
    foreach (explode(',', $variantText) as $entry) {
        if (!preg_match('/^\s*([A-Za-z0-9-]{1,20})\s*:\s*(\d{1,6})\s*$/', $entry, $matches)) {
            if (trim($entry) !== '') { $error = 'Format stok tidak valid. Contoh: S:12, M:10, L:8'; break; }
        } else {
            $variantRows[$matches[1]] = (int) $matches[2];
        }
    }
    if (!$error && (mb_strlen($name) < 2 || mb_strlen($description) < 8 || $price === false || $price <= 0 || $color === '' || !$variantRows)) $error = 'Lengkapi nama, deskripsi, harga, warna, dan setidaknya satu ukuran dengan stok.';
    $imageName = $editing['image'] ?? 'kaos.jpg';
    if (!$error && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK || $_FILES['image']['size'] > 5 * 1024 * 1024) $error = 'Gambar gagal diunggah atau ukurannya melebihi 5 MB.';
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg','image/png' => 'png','image/webp' => 'webp'];
            if (!isset($extensions[$mime])) $error = 'Gunakan gambar JPG, PNG, atau WEBP.';
            else {
                $imageName = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
                if (!move_uploaded_file($_FILES['image']['tmp_name'], dirname(__DIR__) . '/assets/images/' . $imageName)) $error = 'Gambar tidak dapat disimpan. Periksa izin folder assets/images.';
            }
        }
    }
    if (!$error) {
        try {
            $pdo->beginTransaction();
            if ($productId > 0) {
                $ownerCheck = $pdo->prepare('SELECT id FROM products WHERE id=? AND store_id=? FOR UPDATE');
                $ownerCheck->execute([$productId,$storeId]);
                if (!$ownerCheck->fetch()) throw new RuntimeException('Produk tidak ditemukan di toko ini.');
                $save = $pdo->prepare('UPDATE products SET category_id=?,name=?,description=?,price=?,image=? WHERE id=? AND store_id=?');
                $save->execute([$categoryId ?: null,$name,$description,$price,$imageName,$productId,$storeId]);
                $zero = $pdo->prepare('UPDATE product_variants SET stock=0 WHERE product_id=?');
                $zero->execute([$productId]);
            } else {
                $save = $pdo->prepare("INSERT INTO products (store_id,category_id,name,description,price,image,status,moderation_status) VALUES (?,?,?,?,?,?,'inactive','pending')");
                $save->execute([$storeId,$categoryId ?: null,$name,$description,$price,$imageName]);
                $productId = (int) $pdo->lastInsertId();
            }
            $variant = $pdo->prepare('INSERT INTO product_variants (product_id,size,color,stock) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE stock=VALUES(stock)');
            foreach ($variantRows as $size => $stock) $variant->execute([$productId,$size,$color,$stock]);
            $pdo->commit();
            flash('success', $action === 'save' && (int) ($_POST['product_id'] ?? 0) === 0
                ? 'Produk dikirim untuk ditinjau admin. Setelah disetujui, aktifkan listing dari daftar produk.'
                : 'Produk dan stok berhasil disimpan.');
            header('Location: ' . url('seller/products.php'));
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception instanceof PDOException ? 'Produk gagal disimpan. Periksa koneksi database.' : $exception->getMessage();
        }
    }
}
$listQuery = $pdo->prepare('SELECT p.id,p.name,p.price,p.image,p.status,p.moderation_status,c.name AS category_name,COALESCE(SUM(v.stock),0) AS stock FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN product_variants v ON v.product_id=p.id WHERE p.store_id=? GROUP BY p.id ORDER BY p.created_at DESC');
$listQuery->execute([$storeId]);
$products = $listQuery->fetchAll();
$pageTitle = 'Produk saya';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell"><div class="page-heading"><div><p class="eyebrow">KATALOG TOKO</p><h1>Produk saya</h1><p>Atur harga, foto, ukuran, dan stok produk.</p></div><a class="button" href="<?= h(url('seller/products.php#form-produk')); ?>">Tambah produk</a></div>
<div class="dashboard-layout"><aside class="side-nav"><a href="<?= h(url('seller/dashboard.php')); ?>">Ringkasan</a><a class="active" href="<?= h(url('seller/products.php')); ?>">Produk saya</a><a href="<?= h(url('seller/orders.php')); ?>">Pesanan masuk</a></aside><div class="dashboard-main">
<section class="panel" id="form-produk"><h2><?= $editing ? 'Ubah produk' : 'Tambah produk'; ?></h2><?php if ($error): ?><div class="alert"><?= h($error); ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="product-form-grid form-stack"><?= csrf_field(); ?><input type="hidden" name="action" value="save"><input type="hidden" name="product_id" value="<?= (int) ($editing['id'] ?? 0); ?>">
<label>Nama produk<input name="name" required value="<?= h($editing['name'] ?? $_POST['name'] ?? ''); ?>"></label><label>Kategori<select name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id']; ?>" <?= (string) ($editing['category_id'] ?? $_POST['category_id'] ?? '') === (string) $category['id'] ? 'selected' : ''; ?>><?= h($category['name']); ?></option><?php endforeach; ?></select></label>
<label>Harga (Rp)<input type="number" name="price" min="1" step="1000" required value="<?= h($editing['price'] ?? $_POST['price'] ?? ''); ?>"></label><label>Warna<input name="color" required value="<?= h($editing['variants'][0]['color'] ?? $_POST['color'] ?? ''); ?>"></label>
<label class="full">Deskripsi<textarea name="description" required minlength="8"><?= h($editing['description'] ?? $_POST['description'] ?? ''); ?></textarea></label><label>Stok per ukuran<input name="variants" placeholder="S:12, M:10, L:8" required value="<?= h($editing ? implode(', ', array_map(static fn($v) => $v['size'] . ':' . $v['stock'], $editing['variants'])) : ($_POST['variants'] ?? '')); ?>"><small>Gunakan format ukuran:stok, pisahkan dengan koma.</small></label>
<div><label>Foto produk (maks. 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-preview="#product-preview"></label><img class="upload-preview" id="product-preview" src="<?= h(product_image($editing['image'] ?? 'kaos.jpg')); ?>" alt="Pratinjau produk"></div><div class="full inline-actions"><button class="button" type="submit">Simpan produk</button><?php if ($editing): ?><a class="button secondary" href="<?= h(url('seller/products.php')); ?>">Batal</a><?php endif; ?></div></form></section>
<section class="panel"><h2>Daftar produk</h2><p class="form-footnote">Alur produk: kirim ke admin untuk ditinjau, tunggu persetujuan, lalu aktifkan listing agar pembeli dapat melihatnya.</p><div class="table-wrap"><table><thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Listing toko</th><th>Moderasi admin</th><th>Aksi</th></tr></thead><tbody><?php foreach ($products as $product): ?><tr><td><div class="table-product"><img src="<?= h(product_image($product['image'])); ?>" alt=""><strong><?= h($product['name']); ?></strong></div></td><td><?= h($product['category_name'] ?? '-'); ?></td><td><?= money($product['price']); ?></td><td><?= (int) $product['stock']; ?></td><td><span class="status-badge <?= h($product['status']); ?>"><?= h(status_label($product['status'])); ?></span></td><td><span class="status-badge <?= h($product['moderation_status']); ?>"><?= h(status_label($product['moderation_status'])); ?></span></td><td><div class="inline-actions"><a class="small-button" href="<?= h(url('seller/products.php?edit=' . $product['id'] . '#form-produk')); ?>">Edit</a><?php if ($product['moderation_status'] !== 'approved'): ?><small><?= $product['moderation_status'] === 'blocked' ? 'Hubungi admin' : 'Menunggu admin'; ?></small><?php elseif ($product['status'] === 'active'): ?><form method="post" class="inline-form"><?= csrf_field(); ?><input type="hidden" name="action" value="listing_status"><input type="hidden" name="listing_status" value="inactive"><input type="hidden" name="product_id" value="<?= (int) $product['id']; ?>"><button class="small-button danger" type="submit" data-confirm="Nonaktifkan listing ini?">Tutup listing</button></form><?php else: ?><form method="post" class="inline-form"><?= csrf_field(); ?><input type="hidden" name="action" value="listing_status"><input type="hidden" name="listing_status" value="active"><input type="hidden" name="product_id" value="<?= (int) $product['id']; ?>"><button class="small-button" type="submit">Aktifkan listing</button></form><?php endif; ?></div></td></tr><?php endforeach; ?><?php if (!$products): ?><tr><td colspan="7">Belum ada produk di toko ini.</td></tr><?php endif; ?></tbody></table></div></section></div></div></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
