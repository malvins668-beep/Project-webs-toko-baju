<?php
$produk = [
    ["nama" => "Kaos Basic", "harga" => 75000, "kategori" => "Kaos", "warna" => "Abu-abu", "deskripsi" => "Kaos sederhana yang nyaman dipakai sehari-hari.", "ukuran" => ["S", "M", "L", "XL"], "gambar" => "kaos.jpg"],
    ["nama" => "Kemeja Casual", "harga" => 135000, "kategori" => "Kemeja", "warna" => "Putih", "deskripsi" => "Kemeja kasual untuk acara santai maupun semi-formal.", "ukuran" => ["S", "M", "L", "XL"], "gambar" => "kemeja.jpg"],
    ["nama" => "Hoodie Polos", "harga" => 185000, "kategori" => "Hoodie", "warna" => "Hitam", "deskripsi" => "Hoodie polos dengan gaya simpel dan kekinian.", "ukuran" => ["S", "M", "L", "XL"], "gambar" => "hoodie.jpg"],
    ["nama" => "Celana Jeans", "harga" => 160000, "kategori" => "Celana", "warna" => "Biru", "deskripsi" => "Celana jeans yang mudah dipadukan dengan berbagai atasan.", "ukuran" => ["28", "30", "32", "34", "36"], "gambar" => "jeans.jpg"],
    ["nama" => "Jaket Denim", "harga" => 220000, "kategori" => "Jaket", "warna" => "Biru tua", "deskripsi" => "Jaket denim untuk melengkapi penampilan kasual.", "ukuran" => ["S", "M", "L", "XL"], "gambar" => "jaket.jpg"],
    ["nama" => "Kemeja Flanel", "harga" => 150000, "kategori" => "Kemeja", "warna" => "Merah kotak-kotak", "deskripsi" => "Kemeja flanel dengan motif yang menarik.", "ukuran" => ["S", "M", "L", "XL"], "gambar" => "flannel.jpg"],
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
    <title>Produk | VINStyle</title>
    <link rel="stylesheet" href="style.css?v=20261013">
</head>
<body>
<header class="navbar">
    <a class="logo" href="index.php">VIN<span>Style</span></a>
    <nav>
        <a href="index.php">Beranda</a>
        <a class="active" href="produk.php">Produk</a>
        <a href="tentang.php">Tentang Kami</a>
        <a href="kontak.php">Kontak</a>
    </nav>
</header>
<main class="page-wrap">
    <section class="page-intro">
        <p class="eyebrow">KOLEKSI VINSTYLE</p>
        <h1>Daftar Produk</h1>
        <p>Berikut adalah pilihan pakaian beserta kategori, warna, deskripsi, dan harganya.</p>
    </section>
    <div class="product-grid">
        <?php foreach ($produk as $item): ?>
            <button class="product-card" type="button" data-product="<?= htmlspecialchars(json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, "UTF-8"); ?>">
                <div class="product-art">
                    <img src="images/<?= htmlspecialchars($item["gambar"]); ?>" alt="<?= htmlspecialchars($item["nama"]); ?>">
                </div>
                <div class="product-info">
                    <p class="category"><?= htmlspecialchars($item["kategori"]); ?> · <?= htmlspecialchars($item["warna"]); ?></p>
                    <h3><?= htmlspecialchars($item["nama"]); ?></h3>
                    <p class="description"><?= htmlspecialchars($item["deskripsi"]); ?></p>
                    <p class="price"><?= rupiah($item["harga"]); ?></p>
                </div>
            </button>
        <?php endforeach; ?>
    </div>
    <p class="note">Catatan: harga dan produk pada website ini merupakan contoh untuk keperluan tugas kuliah.</p>
</main>
<footer><p>© <?= date("Y"); ?> VINStyle. Website informasi toko baju.</p></footer>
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
<script src="script.js?v=20261012" defer></script>
</body>
</html>
