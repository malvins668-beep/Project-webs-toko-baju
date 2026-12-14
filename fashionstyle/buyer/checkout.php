<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('buyer');
$pdo = db();
$user = current_user();
$error = null;
$loadCart = $pdo->prepare("SELECT ci.id AS cart_id,ci.quantity,p.id AS product_id,p.name,p.price,p.status AS product_status,p.moderation_status,v.id AS variant_id,v.size,v.color,v.stock,p.store_id,s.user_id AS seller_id FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id JOIN stores s ON s.id=p.store_id WHERE ci.user_id=?");
$loadCart->execute([$user['id']]);
$items = $loadCart->fetchAll();
$total = array_sum(array_map(static fn($item) => (float) $item['price'] * (int) $item['quantity'], $items));
$cartProblem = null;
foreach ($items as $item) {
    if ($item['product_status'] !== 'active' || $item['moderation_status'] !== 'approved') {
        $cartProblem = $item['name'] . ' sudah tidak dijual. Hapus dari keranjang sebelum checkout.';
        break;
    }
    if ((int) $item['stock'] < (int) $item['quantity']) {
        $cartProblem = 'Stok ' . $item['name'] . ' berubah. Perbarui keranjang sebelum checkout.';
        break;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $address = trim($_POST['address'] ?? '');
    $payment = $_POST['payment_method'] ?? '';
    if (!$items) $error = 'Keranjang kosong. Tambahkan produk sebelum checkout.';
    elseif ($cartProblem) $error = $cartProblem;
    elseif (mb_strlen($address) < 10) $error = 'Alamat pengiriman harus diisi dengan lengkap.';
    elseif (!in_array($payment, ['transfer', 'cod', 'ewallet'], true)) $error = 'Pilih metode pembayaran yang tersedia.';
    else {
        try {
            $pdo->beginTransaction();
            $locked = $pdo->prepare("SELECT ci.id AS cart_id,ci.quantity,p.id AS product_id,p.name,p.price,p.status AS product_status,p.moderation_status,v.id AS variant_id,v.stock,v.size,v.color,s.user_id AS seller_id FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id JOIN stores s ON s.id=p.store_id WHERE ci.user_id=? FOR UPDATE");
            $locked->execute([$user['id']]);
            $lockedItems = $locked->fetchAll();
            if (!$lockedItems) throw new RuntimeException('Keranjang kosong. Tambahkan produk sebelum checkout.');
            $lockedTotal = 0;
            foreach ($lockedItems as $item) {
                if ($item['product_status'] !== 'active' || $item['moderation_status'] !== 'approved') throw new RuntimeException($item['name'] . ' tidak tersedia. Hapus produk tersebut dari keranjang.');
                if ((int) $item['quantity'] < 1 || (int) $item['stock'] < (int) $item['quantity']) throw new RuntimeException('Stok ' . $item['name'] . ' berubah. Periksa kembali keranjang.');
                $lockedTotal += (float) $item['price'] * (int) $item['quantity'];
            }
            $createOrder = $pdo->prepare('INSERT INTO orders (buyer_id,total,address,payment_method) VALUES (?,?,?,?)');
            $createOrder->execute([$user['id'], $lockedTotal, $address, $payment]);
            $orderId = (int) $pdo->lastInsertId();
            $insertLine = $pdo->prepare('INSERT INTO order_items (order_id,product_id,variant_id,seller_id,product_name,size,color,quantity,unit_price) VALUES (?,?,?,?,?,?,?,?,?)');
            $deduct = $pdo->prepare('UPDATE product_variants SET stock=stock-? WHERE id=? AND stock>=?');
            foreach ($lockedItems as $item) {
                $insertLine->execute([$orderId, $item['product_id'], $item['variant_id'], $item['seller_id'], $item['name'], $item['size'], $item['color'], $item['quantity'], $item['price']]);
                $deduct->execute([$item['quantity'], $item['variant_id'], $item['quantity']]);
                if ($deduct->rowCount() !== 1) throw new RuntimeException('Stok berubah saat checkout. Silakan coba lagi.');
            }
            $clear = $pdo->prepare('DELETE FROM cart_items WHERE user_id=?');
            $clear->execute([$user['id']]);
            $pdo->commit();
            flash('success', 'Pesanan #' . $orderId . ' berhasil dibuat.');
            header('Location: ' . url('buyer/orders.php'));
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception instanceof PDOException ? 'Checkout gagal diproses. Periksa koneksi database dan coba kembali.' : $exception->getMessage();
        }
    }
}
$pageTitle = 'Checkout';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell">
    <div class="page-heading"><div><p class="eyebrow">SELANGKAH LAGI</p><h1>Checkout</h1><p>Pastikan alamat dan ringkasan pesananmu sudah benar.</p></div></div>
    <nav class="flow-steps" aria-label="Tahapan belanja"><a href="<?= h(url('buyer/cart.php')); ?>"><b>01</b> Keranjang</a><span class="current" aria-current="step"><b>02</b> Alamat &amp; pembayaran</span><a href="<?= h(url('buyer/orders.php')); ?>"><b>03</b> Pesanan</a></nav>
    <?php if ($error): ?><div class="alert"><?= h($error); ?></div><?php elseif ($cartProblem): ?><div class="alert"><?= h($cartProblem); ?> <a href="<?= h(url('buyer/cart.php')); ?>">Kembali ke keranjang</a>.</div><?php endif; ?>
    <?php if (!$items): ?><div class="empty-state"><h3>Belum ada produk untuk checkout</h3><a class="button" href="<?= h(url('buyer/cart.php')); ?>">Kembali ke keranjang</a></div>
    <?php else: ?><form class="split-panels" method="post"><?= csrf_field(); ?><section class="panel form-stack"><h2>Informasi pengiriman</h2><label>Alamat lengkap<textarea name="address" required minlength="10"><?= h($_POST['address'] ?? ''); ?></textarea></label><label>Metode pembayaran<select name="payment_method" required><option value="transfer">Transfer bank</option><option value="ewallet">E-wallet</option><option value="cod">Bayar di tempat (COD)</option></select></label><button class="button" type="submit" <?= $cartProblem ? 'disabled' : ''; ?>>Buat pesanan</button></section><aside class="panel buyer-summary"><h2>Pesananmu</h2><?php foreach ($items as $item): ?><div class="summary-line"><span><?= h($item['name']); ?> · <?= h($item['size']); ?> × <?= (int) $item['quantity']; ?></span><span><?= money((float) $item['price'] * (int) $item['quantity']); ?></span></div><?php endforeach; ?><div class="summary-line summary-total"><span>Total pembayaran</span><span><?= money($total); ?></span></div><small>Harga dan stok dikonfirmasi kembali sebelum pesanan dibuat.</small></aside></form><?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
