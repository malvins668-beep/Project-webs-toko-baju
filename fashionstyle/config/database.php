<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

$projectRoot = realpath(dirname(__DIR__));
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$basePath = $projectRoot && $documentRoot && str_starts_with($projectRoot, $documentRoot)
    ? str_replace('\\', '/', substr($projectRoot, strlen($documentRoot)))
    : '/fashionstyle';
define('FS_BASE_URL', rtrim($basePath, '/'));

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('FASHIONSTYLE_DB_HOST') ?: '127.0.0.1';
    $port = getenv('FASHIONSTYLE_DB_PORT') ?: '3306';
    $database = getenv('FASHIONSTYLE_DB_NAME') ?: 'fashionstyle_marketplace';
    $username = getenv('FASHIONSTYLE_DB_USER') ?: 'root';
    $password = getenv('FASHIONSTYLE_DB_PASS') ?: '';

    $server = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    initialize_database($pdo);
    return $pdo;
}

function initialize_database(PDO $pdo): void
{
    $statements = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','seller','buyer') NOT NULL DEFAULT 'buyer',
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS stores (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL UNIQUE,
            name VARCHAR(150) NOT NULL,
            description TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(80) NOT NULL UNIQUE
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS products (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            store_id INT UNSIGNED NOT NULL,
            category_id INT UNSIGNED NULL,
            name VARCHAR(180) NOT NULL,
            description TEXT NOT NULL,
            price DECIMAL(12,2) NOT NULL,
            image VARCHAR(255) NOT NULL DEFAULT 'kaos.jpg',
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            moderation_status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
            INDEX (status), INDEX (category_id)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS product_variants (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            product_id INT UNSIGNED NOT NULL,
            size VARCHAR(20) NOT NULL,
            color VARCHAR(60) NOT NULL DEFAULT 'Default',
            stock INT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE KEY product_variant (product_id, size, color),
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS cart_items (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            variant_id INT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            UNIQUE KEY user_variant (user_id, variant_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS orders (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            buyer_id INT UNSIGNED NOT NULL,
            total DECIMAL(12,2) NOT NULL,
            address TEXT NOT NULL,
            payment_method VARCHAR(40) NOT NULL,
            status ENUM('pending','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (buyer_id) REFERENCES users(id)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS order_items (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NOT NULL,
            variant_id INT UNSIGNED NULL,
            seller_id INT UNSIGNED NOT NULL,
            product_name VARCHAR(180) NOT NULL,
            size VARCHAR(20) NOT NULL,
            color VARCHAR(60) NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            unit_price DECIMAL(12,2) NOT NULL,
            seller_status ENUM('pending','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id),
            FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
            FOREIGN KEY (seller_id) REFERENCES users(id),
            INDEX (seller_id)
        ) ENGINE=InnoDB",
    ];
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
    if (!$pdo->query("SHOW COLUMNS FROM order_items LIKE 'seller_status'")->fetch()) {
        $pdo->exec("ALTER TABLE order_items ADD seller_status ENUM('pending','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'pending'");
    }
    $moderationColumn = $pdo->query("SHOW COLUMNS FROM products LIKE 'moderation_status'")->fetch();
    if (!$moderationColumn) {
        $pdo->exec("ALTER TABLE products ADD moderation_status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'approved'");
        $pdo->exec("ALTER TABLE products MODIFY moderation_status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'pending'");
    } elseif (!str_contains($moderationColumn['Type'], "'pending'")) {
        $pdo->exec("ALTER TABLE products MODIFY moderation_status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'pending'");
    }
    $pdo->exec("UPDATE order_items oi JOIN orders o ON o.id=oi.order_id SET oi.seller_status='cancelled' WHERE o.status='cancelled' AND oi.seller_status='pending'");

    $pdo->exec("INSERT IGNORE INTO categories (name) VALUES ('Kaos'),('Kemeja'),('Hoodie'),('Celana'),('Jaket')");
    $pdo->exec("UPDATE users SET name='VINStyle Admin', email='admin@vinstyle.test' WHERE email='admin@fashionstyle.test'");
    $pdo->exec("UPDATE users SET name='VINStyle Official', email='seller@vinstyle.test' WHERE email='seller@fashionstyle.test'");
    $pdo->exec("UPDATE users SET email='buyer@vinstyle.test' WHERE email='buyer@fashionstyle.test'");
    $pdo->exec("UPDATE stores SET name='VINStyle Essentials' WHERE name='FashionStyle Essentials'");
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        $insertUser = $pdo->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)');
        $insertUser->execute(['VINStyle Admin', 'admin@vinstyle.test', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
        $adminId = (int) $pdo->lastInsertId();
        $insertUser->execute(['VINStyle Official', 'seller@vinstyle.test', password_hash('seller123', PASSWORD_DEFAULT), 'seller']);
        $sellerId = (int) $pdo->lastInsertId();
        $insertUser->execute(['Pembeli Demo', 'buyer@vinstyle.test', password_hash('buyer123', PASSWORD_DEFAULT), 'buyer']);

        $store = $pdo->prepare('INSERT INTO stores (user_id,name,description) VALUES (?,?,?)');
        $store->execute([$sellerId, 'VINStyle Essentials', 'Pilihan pakaian nyaman untuk setiap hari.']);
        $storeId = (int) $pdo->lastInsertId();
        $categoryIds = $pdo->query('SELECT name,id FROM categories')->fetchAll(PDO::FETCH_KEY_PAIR);
        $products = [
            ['Kaos Basic', 'Kaos basic lembut untuk dipakai sehari-hari.', 75000, 'kaos.jpg', 'Kaos', ['S','M','L','XL'], 'Abu-abu'],
            ['Kemeja Casual', 'Kemeja kasual untuk acara santai maupun semi-formal.', 135000, 'kemeja.jpg', 'Kemeja', ['S','M','L','XL'], 'Putih'],
            ['Hoodie Polos', 'Hoodie hangat dengan desain sederhana dan nyaman.', 185000, 'hoodie.jpg', 'Hoodie', ['S','M','L','XL'], 'Hitam'],
            ['Celana Jeans', 'Celana jeans serbaguna yang mudah dipadukan.', 160000, 'jeans.jpg', 'Celana', ['28','30','32','34','36'], 'Biru'],
            ['Jaket Denim', 'Jaket denim untuk melengkapi penampilan kasual.', 220000, 'jaket.jpg', 'Jaket', ['S','M','L','XL'], 'Biru tua'],
            ['Kemeja Flanel', 'Kemeja flanel bermotif untuk gaya santai.', 150000, 'flannel.jpg', 'Kemeja', ['S','M','L','XL'], 'Merah kotak-kotak'],
        ];
        $insertProduct = $pdo->prepare("INSERT INTO products (store_id,category_id,name,description,price,image,moderation_status) VALUES (?,?,?,?,?,?,'approved')");
        $insertVariant = $pdo->prepare('INSERT INTO product_variants (product_id,size,color,stock) VALUES (?,?,?,?)');
        foreach ($products as [$name,$description,$price,$image,$category,$sizes,$color]) {
            $insertProduct->execute([$storeId, $categoryIds[$category] ?? null, $name, $description, $price, $image]);
            $productId = (int) $pdo->lastInsertId();
            foreach ($sizes as $size) {
                $insertVariant->execute([$productId, $size, $color, 12]);
            }
        }
    }
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return FS_BASE_URL . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function money(mixed $value): string
{
    return 'Rp' . number_format((float) $value, 0, ',', '.');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_role(string ...$roles): void
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Masuk terlebih dahulu untuk melanjutkan.');
        header('Location: ' . url('login.php'));
        exit;
    }

    $statement = db()->prepare('SELECT id,name,email,role,status FROM users WHERE id=? LIMIT 1');
    $statement->execute([$user['id']]);
    $freshUser = $statement->fetch();
    if (!$freshUser || $freshUser['status'] !== 'active') {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        flash('error', 'Akun ini sudah dinonaktifkan. Hubungi admin untuk bantuan.');
        header('Location: ' . url('login.php'));
        exit;
    }
    if (!in_array($freshUser['role'], $roles, true)) {
        $_SESSION['user'] = $freshUser;
        $roleName = ['admin' => 'admin', 'seller' => 'penjual', 'buyer' => 'pembeli'][$freshUser['role']];
        flash('error', 'Halaman ini tidak tersedia untuk akun ' . $roleName . '. Anda diarahkan ke halaman akun yang sesuai.');
        $destination = match ($freshUser['role']) {
            'admin' => 'admin/dashboard.php',
            'seller' => 'seller/dashboard.php',
            default => 'index.php',
        };
        header('Location: ' . url($destination));
        exit;
    }
    $_SESSION['user'] = $freshUser;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.');
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

function product_image(string $image): string
{
    if ($image !== '' && is_file(dirname(__DIR__) . '/assets/images/' . basename($image))) {
        return asset('images/' . basename($image));
    }
    return asset('images/kaos.jpg');
}

function status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Menunggu', 'processing' => 'Diproses', 'shipped' => 'Dikirim',
        'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'active' => 'Aktif',
        'inactive' => 'Nonaktif', 'pending_review' => 'Menunggu review admin',
        'approved' => 'Disetujui admin', 'blocked' => 'Ditahan admin',
        default => ucfirst($status),
    };
}

function order_status_hint(string $status): string
{
    return match ($status) {
        'pending' => 'Menunggu penjual menyiapkan pesanan.',
        'processing' => 'Pesanan sedang disiapkan.',
        'shipped' => 'Pesanan sudah dikirim.',
        'completed' => 'Pesanan selesai.',
        'cancelled' => 'Pesanan dibatalkan dan stok dikembalikan.',
        default => '',
    };
}
