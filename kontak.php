<?php
$pesanTerkirim = false;
$nama = "";
$email = "";
$isiPesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $isiPesan = trim($_POST["pesan"] ?? "");

    if ($nama !== "" && filter_var($email, FILTER_VALIDATE_EMAIL) && $isiPesan !== "") {
        $pesanTerkirim = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak | VINStyle</title>
    <link rel="stylesheet" href="style.css?v=20261013">
</head>
<body>
<header class="navbar">
    <a class="logo" href="index.php">VIN<span>Style</span></a>
    <nav>
        <a href="index.php">Beranda</a>
        <a href="produk.php">Produk</a>
        <a href="tentang.php">Tentang Kami</a>
        <a class="active" href="kontak.php">Kontak</a>
    </nav>
</header>
<main class="page-wrap">
    <section class="page-intro">
        <p class="eyebrow">HUBUNGI KAMI</p>
        <h1>Kontak VINStyle</h1>
        <p>Hubungi kami jika Anda memiliki pertanyaan atau masukan.</p>
    </section>
    <div class="contact-layout">
        <section class="info-panel">
            <h2>Informasi Toko</h2>
            <p><strong>Nama toko:</strong> V I N Style</p>
            <p><strong>Alamat:</strong> Jl. Cutmutia. 10, Bekasi</p>
            <p><strong>Jam operasional:</strong> Senin–Sabtu, 09.00–20.00</p>
            <p><strong>Email:</strong> VINStore@gmail.com</p>
            <p class="note"></p>Hubungi kami jika Anda memiliki pertanyaan atau masukan.
        </section>
        <section class="info-panel">
            <h2>Kirim Pesan</h2>
            <?php if ($pesanTerkirim): ?>
                <div class="success">
                    Terima kasih, <?= htmlspecialchars($nama); ?>. Formulir berhasil diperiksa.
                    <br><small>Catatan: pesan ini belum dikirim ke email atau disimpan ke database.</small>
                </div>
            <?php endif; ?>
            <form method="post" action="kontak.php">
                <label for="nama">Nama</label>
                <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama); ?>" required>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email); ?>" required>
                <label for="pesan">Pesan</label>
                <textarea id="pesan" name="pesan" rows="4" required><?= htmlspecialchars($isiPesan); ?></textarea>
                <button class="button" type="submit">Kirim Pesan</button>
            </form>
        </section>
    </div>
</main>
<footer><p>© <?= date("Y"); ?> VINStyle. Website informasi toko baju.</p></footer>
</body>
</html>
