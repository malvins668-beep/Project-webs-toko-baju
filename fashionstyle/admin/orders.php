<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('admin');
$pdo = db();
$transitions = [
    'pending' => ['processing','cancelled'],
    'processing' => ['shipped','cancelled'],
    'shipped' => ['completed'],
    'completed' => [],
    'cancelled' => [],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $status = $_POST['status'] ?? '';
    if (!array_key_exists($status, array_flip(['pending','processing','shipped','completed','cancelled']))) flash('error', 'Status pesanan tidak valid.');
    else {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $pdo->beginTransaction();
        $currentQuery = $pdo->prepare('SELECT status FROM orders WHERE id=? FOR UPDATE');
        $currentQuery->execute([$orderId]);
        $currentStatus = $currentQuery->fetchColumn();
        if ($currentStatus === false || !in_array($status, $transitions[$currentStatus] ?? [], true)) {
            $pdo->rollBack();
            flash('error', 'Perubahan status tidak sesuai alur pesanan. Status selesai atau batal tidak dapat dibuka kembali.');
        } else {
            if ($status === 'cancelled') {
                $lines = $pdo->prepare('SELECT variant_id,quantity FROM order_items WHERE order_id=? AND variant_id IS NOT NULL FOR UPDATE');
                $lines->execute([$orderId]);
                $restore = $pdo->prepare('UPDATE product_variants SET stock=stock+? WHERE id=?');
                foreach ($lines->fetchAll() as $line) $restore->execute([(int) $line['quantity'],(int) $line['variant_id']]);
                $cancelLines = $pdo->prepare("UPDATE order_items SET seller_status='cancelled' WHERE order_id=?");
                $cancelLines->execute([$orderId]);
            } elseif ($status !== 'cancelled') {
                $syncLines = $pdo->prepare('UPDATE order_items SET seller_status=? WHERE order_id=?');
                $syncLines->execute([$status,$orderId]);
            }
            $update = $pdo->prepare('UPDATE orders SET status=? WHERE id=?');
            $update->execute([$status,$orderId]);
            $pdo->commit();
            flash('success', 'Status pesanan diperbarui.');
        }
    }
    header('Location: ' . url('admin/orders.php'));
    exit;
}
$orders = $pdo->query('SELECT o.*,u.name AS buyer,u.email,COUNT(oi.id) AS item_count FROM orders o JOIN users u ON u.id=o.buyer_id LEFT JOIN order_items oi ON oi.order_id=o.id GROUP BY o.id ORDER BY o.created_at DESC')->fetchAll();
$pageTitle = 'Kelola pesanan';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell"><div class="page-heading"><div><p class="eyebrow">TRANSAKSI MARKETPLACE</p><h1>Pesanan</h1><p>Alur: menunggu → diproses → dikirim → selesai. Admin dapat membatalkan sebelum dikirim.</p></div></div><div class="dashboard-layout"><aside class="side-nav"><a href="<?= h(url('admin/dashboard.php')); ?>">Ringkasan</a><a href="<?= h(url('admin/users.php')); ?>">Pengguna</a><a href="<?= h(url('admin/products.php')); ?>">Produk</a><a class="active" href="<?= h(url('admin/orders.php')); ?>">Pesanan</a></aside><section class="panel dashboard-main"><div class="table-wrap"><table><thead><tr><th>Pesanan</th><th>Pembeli</th><th>Item</th><th>Total</th><th>Dibuat</th><th>Status</th><th>Ubah status</th></tr></thead><tbody><?php foreach ($orders as $order): ?><tr><td>#<?= (int) $order['id']; ?></td><td><?= h($order['buyer']); ?><br><small><?= h($order['email']); ?></small></td><td><?= (int) $order['item_count']; ?></td><td><?= money($order['total']); ?></td><td><?= h(date('d M Y H:i', strtotime($order['created_at']))); ?></td><td><span class="status-badge <?= h($order['status']); ?>"><?= h(status_label($order['status'])); ?></span></td><td><?php if ($transitions[$order['status']] ?? []): ?><form method="post" class="inline-actions"><?= csrf_field(); ?><input type="hidden" name="order_id" value="<?= (int) $order['id']; ?>"><select name="status" aria-label="Status pesanan"><?php foreach ($transitions[$order['status']] as $status): ?><option value="<?= h($status); ?>"><?= h(status_label($status)); ?></option><?php endforeach; ?></select><button class="small-button" type="submit">Perbarui</button></form><?php else: ?><small>Status akhir</small><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section></div></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
