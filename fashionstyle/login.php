<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
$error = null;
try {
    $pdo = db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $statement = $pdo->prepare('SELECT id,name,email,password,role,status FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $account = $statement->fetch();
        if (!$account || !password_verify($password, $account['password']) || $account['status'] !== 'active') {
            throw new RuntimeException('Email atau kata sandi salah, atau akun sedang dinonaktifkan.');
        }
        session_regenerate_id(true);
        unset($account['password']);
        $_SESSION['user'] = $account;
        $destination = match ($account['role']) {
            'admin' => 'admin/dashboard.php', 'seller' => 'seller/dashboard.php', default => 'index.php',
        };
        header('Location: ' . url($destination));
        exit;
    }
} catch (Throwable $exception) {
    $error = $exception instanceof PDOException
        ? 'MySQL belum tersambung. Nyalakan MySQL di XAMPP lalu muat ulang halaman.'
        : $exception->getMessage();
}
$pageTitle = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-layout">
    <section class="auth-story">
        <p class="eyebrow">RUANG GAYA MILIKMU</p>
        <h1>Temukan yang terasa <em>paling kamu.</em></h1>
        <p>Masuk untuk mengelola toko, menyimpan pilihan, dan mengikuti pesananmu.</p>
        <img src="<?= h(asset('images/hero.jpg')); ?>" alt="Pilihan busana VINStyle">
    </section>
    <section class="auth-panel">
        <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
        <h2>Masuk akun</h2>
        <?php if ($error): ?><div class="alert"><?= h($error); ?></div><?php endif; ?>
        <form method="post" class="form-stack">
            <?= csrf_field(); ?>
            <label>Email<input type="email" name="email" autocomplete="email" required value="<?= h($_POST['email'] ?? ''); ?>"></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
            <button class="button primary-button" type="submit">Masuk</button>
        </form>
        <p class="form-footnote">Belum punya akun? <a href="<?= h(url('register.php')); ?>">Daftar sebagai pembeli atau penjual</a>.</p>
        <div class="demo-accounts"><strong>Akun demo</strong><span>admin@vinstyle.test / admin123</span><span>seller@vinstyle.test / seller123</span><span>buyer@vinstyle.test / buyer123</span></div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
