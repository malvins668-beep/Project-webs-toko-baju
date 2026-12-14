<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('seller');
$pdo = db();
$user = current_user();
$nextStatus = ['pending' => 'processing','processing' => 'shipped','shipped' => 'completed'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $status = $_POST['seller_status'] ?? '';
    $pdo->beginTransaction();
    $find = $pdo->prepare('SELECT oi.order_id,oi.seller_status,o.status AS order_status FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE oi.id=? AND oi.seller_id=? FOR UPDATE');
    $find->execute([$itemId,$user['id']]);
    $current = $find->fetch();
    if (!$current || ($nextStatus[$current['seller_status']] ?? null) !== $status || $current['order_status'] === 'cancelled') {
        $pdo->rollBack();
        flash('error', 'Perubahan tidak valid. Ikuti urutan diproses, dikirim, lalu selesai.');
    } else {
        $orderId = (int) $current['order_id'];
        $updateItem = $pdo->prepare('UPDATE order_items SET seller_status=? WHERE id=? AND seller_id=?');
        $updateItem->execute([$status,$itemId,$user['id']]);
        $statuses = $pdo->prepare('SELECT seller_status FROM order_items WHERE order_id=?');
        $statuses->execute([$orderId]);
        $all = array_column($statuses->fetchAll(), 'seller_status');
        if (in_array('processing', $all, true)) $overall = 'processing';
        elseif (in_array('pending', $all, true)) $overall = 'pending';
        elseif (in_array('shipped', $all, true)) $overall = 'shipped';
        else $overall = 'completed';
        $updateOrder = $pdo->prepare('UPDATE orders SET status=? WHERE id=? AND status<>\'cancelled\'');
        $updateOrder->execute([$overall,$orderId]);
        $pdo->commit();
        flash('success', 'Status pengiriman toko diperbarui.');
    }
    header('Location: ' . url('seller/orders.php'));
    exit;
}
$query = $pdo->prepare('SELECT oi.id AS item_id,oi.order_id,oi.product_name,oi.size,oi.color,oi.quantity,oi.unit_price,oi.seller_status,o.status AS order_status,o.address,o.payment_method,o.created_at,u.name AS buyer FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN users u ON u.id=o.buyer_id WHERE oi.seller_id=? ORDER BY o.created_at DESC,oi.id DESC');
$query->execute([$user['id']]);
$items = $query->fetchAll();
$pageTitle = 'Pesanan masuk';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell"><div class="page-heading"><div><p class="eyebrow">PEMENUHAN PESANAN</p><h1>Pesanan masuk</h1><p>Proses berurutan: menunggu → diproses → dikirim → selesai.</p></div></div><div class="dashboard-layout"><aside class="side-nav"><a href="<?= h(url('seller/dashboard.php')); ?>">Ringkasan</a><a href="<?= h(url('seller/products.php')); ?>">Produk saya</a><a class="active" href="<?= h(url('seller/orders.php')); ?>">Pesanan masuk</a></aside><section class="panel dashboard-main"><div class="table-wrap"><table><thead><tr><th>Pesanan</th><th>Pembeli</th><th>Produk</th><th>Jumlah</th><th>Subtotal</th><th>Alamat</th><th>Status item</th><th>Perbarui</th></tr></thead><tbody><?php foreach ($items as $item): ?><?php $next = $nextStatus[$item['seller_status']] ?? null; ?><tr><td>#<?= (int) $item['order_id']; ?><br><small><?= h(date('d M Y', strtotime($item['created_at']))); ?></small></td><td><?= h($item['buyer']); ?><br><small><?= h(strtoupper($item['payment_method'])); ?></small></td><td><?= h($item['product_name']); ?><br><small><?= h($item['size']); ?> · <?= h($item['color']); ?></small></td><td><?= (int) $item['quantity']; ?></td><td><?= money((float) $item['unit_price'] * (int) $item['quantity']); ?></td><td><?= h($item['address']); ?></td><td><span class="status-badge <?= h($item['seller_status']); ?>"><?= h(status_label($item['seller_status'])); ?></span></td><td><?php if ($next && $item['order_status'] !== 'cancelled'): ?><form method="post" class="inline-form"><?= csrf_field(); ?><input type="hidden" name="item_id" value="<?= (int) $item['item_id']; ?>"><input type="hidden" name="seller_status" value="<?= h($next); ?>"><button class="small-button" type="submit">Tandai <?= h(status_label($next)); ?></button></form><?php else: ?><small>Status akhir</small><?php endif; ?></td></tr><?php endforeach; ?><?php if (!$items): ?><tr><td colspan="8">Belum ada pesanan untuk toko ini.</td></tr><?php endif; ?></tbody></table></div></section></div></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
