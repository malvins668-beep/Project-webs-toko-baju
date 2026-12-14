<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('buyer');
$pdo = db();
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo->beginTransaction();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $lockOrder = $pdo->prepare("SELECT id FROM orders WHERE id=? AND buyer_id=? AND status='pending' FOR UPDATE");
    $lockOrder->execute([$orderId,$user['id']]);
    if (!$lockOrder->fetch()) {
        $pdo->rollBack();
        flash('error', 'Pesanan tidak dapat dibatalkan setelah diproses.');
    } else {
        $lines = $pdo->prepare('SELECT variant_id,quantity FROM order_items WHERE order_id=? AND variant_id IS NOT NULL FOR UPDATE');
        $lines->execute([$orderId]);
        $restore = $pdo->prepare('UPDATE product_variants SET stock=stock+? WHERE id=?');
        foreach ($lines->fetchAll() as $line) $restore->execute([(int) $line['quantity'],(int) $line['variant_id']]);
        $cancelLines = $pdo->prepare("UPDATE order_items SET seller_status='cancelled' WHERE order_id=? AND seller_status='pending'");
        $cancelLines->execute([$orderId]);
        $cancel = $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND buyer_id=? AND status='pending'");
        $cancel->execute([$orderId,$user['id']]);
        $pdo->commit();
        flash('success', 'Pesanan dibatalkan dan stok dikembalikan.');
    }
    header('Location: ' . url('buyer/orders.php'));
    exit;
}
$query = $pdo->prepare('SELECT o.*,COUNT(oi.id) AS item_count FROM orders o LEFT JOIN order_items oi ON oi.order_id=o.id WHERE o.buyer_id=? GROUP BY o.id ORDER BY o.created_at DESC');
$query->execute([$user['id']]);
$orders = $query->fetchAll();
$lineQuery = $pdo->prepare('SELECT product_name,size,color,quantity,unit_price FROM order_items WHERE order_id=?');
$pageTitle = 'Pesanan saya';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell">
    <div class="page-heading"><div><p class="eyebrow">RIWAYAT BELANJA</p><h1>Pesanan saya</h1><p>Lihat perkembangan setiap pesanan di sini.</p></div><a class="button secondary" href="<?= h(url('index.php#koleksi')); ?>">Belanja lagi</a></div>
    <nav class="flow-steps" aria-label="Tahapan belanja"><a href="<?= h(url('buyer/cart.php')); ?>"><b>01</b> Keranjang</a><a href="<?= h(url('buyer/checkout.php')); ?>"><b>02</b> Alamat &amp; pembayaran</a><span class="current" aria-current="step"><b>03</b> Pesanan</span></nav>
    <?php if (!$orders): ?><div class="empty-state"><h3>Belum ada pesanan</h3><p>Pesanan pertamamu akan muncul di sini.</p><a class="button" href="<?= h(url('index.php#koleksi')); ?>">Jelajahi koleksi</a></div>
    <?php else: ?><div class="panel"><div class="table-wrap"><table><thead><tr><th>Pesanan</th><th>Tanggal</th><th>Item</th><th>Pembayaran</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($orders as $order): ?><tr><td>#<?= (int) $order['id']; ?></td><td><?= h(date('d M Y', strtotime($order['created_at']))); ?></td><td><?= (int) $order['item_count']; ?> produk</td><td><?= h(strtoupper($order['payment_method'])); ?></td><td><?= money($order['total']); ?></td><td><span class="status-badge <?= h($order['status']); ?>"><?= h(status_label($order['status'])); ?></span><br><small class="status-hint"><?= h(order_status_hint($order['status'])); ?></small></td><td><?php if ($order['status'] === 'pending'): ?><form method="post" class="inline-form"><?= csrf_field(); ?><input type="hidden" name="order_id" value="<?= (int) $order['id']; ?>"><button class="small-button danger" type="submit" data-confirm="Batalkan pesanan ini? Stok akan dikembalikan.">Batalkan</button></form><?php endif; ?></td></tr>
        <tr><td colspan="7"><details><summary>Lihat detail pesanan</summary><?php $lineQuery->execute([$order['id']]); foreach ($lineQuery->fetchAll() as $line): ?><p><?= h($line['product_name']); ?> · <?= h($line['size']); ?> / <?= h($line['color']); ?> × <?= (int) $line['quantity']; ?> · <?= money($line['unit_price']); ?></p><?php endforeach; ?><small>Alamat kirim: <?= h($order['address']); ?></small></details></td></tr>
        <?php endforeach; ?>
    </tbody></table></div></div><?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
