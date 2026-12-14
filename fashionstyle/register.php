<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
$error = null;
try {
    $pdo = db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'buyer';
        $storeName = trim($_POST['store_name'] ?? '');
        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            throw new RuntimeException('Isi nama dan email yang valid. Kata sandi minimal 8 karakter.');
        }
        if (!in_array($role, ['buyer', 'seller'], true)) {
            throw new RuntimeException('Jenis akun tidak valid.');
        }
        if ($role === 'seller' && mb_strlen($storeName) < 2) {
            throw new RuntimeException('Nama toko minimal 2 karakter.');
        }
        $pdo->beginTransaction();
        $statement = $pdo->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)');
        $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        $userId = (int) $pdo->lastInsertId();
        if ($role === 'seller') {
            $store = $pdo->prepare('INSERT INTO stores (user_id,name,description) VALUES (?,?,?)');
            $store->execute([$userId, $storeName, 'Toko VINStyle']);
        }
        $pdo->commit();
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $userId, 'name' => $name, 'email' => $email, 'role' => $role, 'status' => 'active'];
        header('Location: ' . url($role === 'seller' ? 'seller/dashboard.php' : 'index.php'));
        exit;
    }
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    $error = $exception instanceof PDOException && $exception->getCode() === '23000'
        ? 'Email ini sudah terdaftar.'
        : ($exception instanceof PDOException ? 'MySQL belum tersambung. Nyalakan MySQL di XAMPP lalu muat ulang halaman.' : $exception->getMessage());
}
$pageTitle = 'Buat akun';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-layout register-layout">
    <section class="auth-story">
        <p class="eyebrow">MULAI DARI SINI</p>
        <h1>Gaya baru. <em>Kesempatan baru.</em></h1>
        <p>Belanja dari toko independen atau mulai membangun tokomu sendiri.</p>
        <img src="<?= h(asset('images/hero.jpg')); ?>" alt="Koleksi VINStyle">
    </section>
    <section class="auth-panel">
        <p class="eyebrow">GABUNG VINSTYLE</p>
        <h2>Buat akun baru</h2>
        <?php if ($error): ?><div class="alert"><?= h($error); ?></div><?php endif; ?>
        <form method="post" class="form-stack" data-role-form>
            <?= csrf_field(); ?>
            <label>Nama lengkap<input name="name" autocomplete="name" required value="<?= h($_POST['name'] ?? ''); ?>"></label>
            <label>Email<input type="email" name="email" autocomplete="email" required value="<?= h($_POST['email'] ?? ''); ?>"></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
            <label>Daftar sebagai<select name="role" data-role-select><option value="buyer">Pembeli</option><option value="seller" <?= ($_POST['role'] ?? '') === 'seller' ? 'selected' : ''; ?>>Penjual</option></select></label>
            <label data-store-field hidden>Nama toko<input name="store_name" value="<?= h($_POST['store_name'] ?? ''); ?>"></label>
            <button class="button primary-button" type="submit">Buat akun</button>
        </form>
        <p class="form-footnote">Sudah punya akun? <a href="<?= h(url('login.php')); ?>">Masuk</a>.</p>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
