<?php
$namaToko = "VINStyle";
$tagline = "Gaya nyaman, harga bersahabat.";

$produk = [
    ["nama" => "Kaos Basic", "harga" => 75000, "kategori" => "Kaos", "warna" => "Abu-abu", "deskripsi" => "Kaos basic yang nyaman dipakai untuk kegiatan sehari-hari.", "ukuran" => ["S", "M", "L", "XL"], "gambar" => "kaos.jpg"],
    ["nama" => "Kemeja Casual", "harga" => 135000, "kategori" => "Kemeja", "warna" => "Putih", "deskripsi" => "Kemeja kasual untuk acara santai maupun semi-formal.", "ukuran" => ["S", "M", "L", "XL"], "gambar" => "kemeja.jpg"],
    ["nama" => "Hoodie Polos", "harga" => 185000, "kategori" => "Hoodie", "warna" => "Hitam", "deskripsi" => "Hoodie polos yang nyaman untuk menemani aktivitas sehari-hari.", "ukuran" => ["S", "M", "L", "XL"], "gambar" => "hoodie.jpg"],
    ["nama" => "Celana Jeans", "harga" => 160000, "kategori" => "Celana", "warna" => "Biru", "deskripsi" => "Celana jeans yang mudah dipadukan dengan berbagai atasan.", "ukuran" => ["28", "30", "32", "34", "36"], "gambar" => "jeans.jpg"],
];

function rupiah($angka) {
    return "Rp" . number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($namaToko); ?> | Beranda</title>
    <link rel="stylesheet" href="style.css?v=20261013">
</head>
<body>
<header class="navbar">
    <a class="logo" href="index.php">VIN<span>Style</span></a>
    <nav>
        <a class="active" href="index.php">Beranda</a>
        <a href="produk.php">Produk</a>
        <a href="tentang.php">Tentang Kami</a>
        <a href="kontak.php">Kontak</a>
    </nav>
</header>

<main>
    <section class="hero">
        <div class="hero-text">
            <p class="eyebrow">SELAMAT DATANG DI VINSTYLE</p>
            <h1>Temukan gaya yang cocok untukmu.</h1>
            <p><?= htmlspecialchars($tagline); ?> Kami menyediakan pilihan pakaian untuk kegiatan sehari-hari.</p>
            <a class="button" href="produk.php">Lihat Produk</a>
        </div>
        <div class="hero-art">
            <img src="images/hero.jpg" alt="Koleksi pakaian VINStyle">
        </div>
    </section>

    <section class="section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">PILIHAN KAMI</p>
                <h2>Produk unggulan</h2>
            </div>
            <a class="text-link" href="produk.php">Lihat semua produk →</a>
        </div>
        <div class="product-grid">
            <?php foreach (array_slice($produk, 0, 3) as $item): ?>
                <button class="product-card" type="button" data-product="<?= htmlspecialchars(json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, "UTF-8"); ?>">
                    <div class="product-art">
                        <img src="images/<?= htmlspecialchars($item["gambar"]); ?>" alt="<?= htmlspecialchars($item["nama"]); ?>">
                    </div>
                    <div class="product-info">
                        <p class="category"><?= htmlspecialchars($item["kategori"]); ?></p>
                        <h3><?= htmlspecialchars($item["nama"]); ?></h3>
                        <p class="price"><?= rupiah($item["harga"]); ?></p>
                    </div>
                </button>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<dialog class="product-dialog" aria-labelledby="detail-title">
    <div class="product-dialog-content">
        <div class="dialog-image-wrap"><img data-detail-image src="" alt=""></div>
        <div class="dialog-info">
            <button class="dialog-close" type="button" aria-label="Tutup detail produk">×</button>
            <p class="eyebrow" data-detail-category></p>
            <h2 id="detail-title" data-detail-title></h2>
            <p class="price dialog-price" data-detail-price></p>
            <div class="size-section">
                <h3>Ukuran tersedia</h3>
                <div class="size-list" data-detail-sizes></div>
            </div>
            <p class="dialog-description" data-detail-description></p>
        </div>
    </div>
</dialog>

<footer>
    <p>© <?= date("Y"); ?> VINStyle. Website informasi toko baju.</p>
</footer>
<script src="script.js?v=20261012" defer></script>
</body>
</html>
