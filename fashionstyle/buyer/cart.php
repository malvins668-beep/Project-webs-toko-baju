<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('buyer');
$pdo = db();
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $variantId = (int) ($_POST['variant_id'] ?? 0);
        $quantity = max(1, min(99, (int) ($_POST['quantity'] ?? 1)));
        $find = $pdo->prepare('SELECT v.stock,p.status,p.moderation_status FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=?');
        $find->execute([$variantId]);
        $variant = $find->fetch();
        if (!$variant || $variant['status'] !== 'active' || $variant['moderation_status'] !== 'approved' || (int) $variant['stock'] < 1) {
            flash('error', 'Produk atau ukuran tersebut sudah tidak tersedia. Muat ulang katalog untuk melihat stok terbaru.');
        } else {
            $add = $pdo->prepare('INSERT INTO cart_items (user_id,variant_id,quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity=LEAST(VALUES(quantity)+quantity, ?)');
            $add->execute([$user['id'], $variantId, min($quantity, (int) $variant['stock']), (int) $variant['stock']]);
            flash('success', 'Produk ditambahkan ke keranjang.');
        }
        header('Location: ' . url('buyer/cart.php'));
        exit;
    }
    if ($action === 'update') {
        $update = $pdo->prepare('UPDATE cart_items ci JOIN product_variants v ON v.id=ci.variant_id SET ci.quantity=LEAST(?,v.stock) WHERE ci.id=? AND ci.user_id=?');
        foreach (($_POST['quantities'] ?? []) as $id => $quantity) {
            if (ctype_digit((string) $id)) $update->execute([max(1, (int) $quantity), (int) $id, $user['id']]);
        }
        flash('success', 'Keranjang diperbarui.');
    }
    if ($action === 'remove') {
        $remove = $pdo->prepare('DELETE FROM cart_items WHERE id=? AND user_id=?');
        $remove->execute([(int) ($_POST['item_id'] ?? 0), $user['id']]);
        flash('success', 'Produk dihapus dari keranjang.');
    }
    header('Location: ' . url('buyer/cart.php'));
    exit;
}
$query = $pdo->prepare("SELECT ci.id AS cart_id,ci.quantity,p.id AS product_id,p.name,p.price,p.image,p.status AS product_status,p.moderation_status,s.name AS store_name,v.id AS variant_id,v.size,v.color,v.stock FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id JOIN stores s ON s.id=p.store_id WHERE ci.user_id=? ORDER BY ci.id DESC");
$query->execute([$user['id']]);
$items = $query->fetchAll();
$total = array_sum(array_map(static fn($item) => (float) $item['price'] * (int) $item['quantity'], $items));
$cartProblem = null;
foreach ($items as $item) {
    if ($item['product_status'] !== 'active' || $item['moderation_status'] !== 'approved') {
        $cartProblem = $item['name'] . ' sudah tidak dijual. Hapus produk tersebut dari keranjang untuk melanjutkan.';
        break;
    }
    if ((int) $item['stock'] < 1 || (int) $item['quantity'] > (int) $item['stock']) {
        $cartProblem = 'Stok ' . $item['name'] . ' berubah. Perbarui jumlah atau hapus produk tersebut sebelum checkout.';
        break;
    }
}
$pageTitle = 'Keranjang';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell">
    <div class="page-heading"><div><p class="eyebrow">PILIHANMU</p><h1>Keranjang belanja</h1><p><?= count($items); ?> item siap diperiksa.</p></div><a class="button secondary" href="<?= h(url('index.php#koleksi')); ?>">Lanjut belanja</a></div>
    <nav class="flow-steps" aria-label="Tahapan belanja"><span class="current" aria-current="step"><b>01</b> Keranjang</span><a href="<?= h(url('buyer/checkout.php')); ?>"><b>02</b> Alamat &amp; pembayaran</a><a href="<?= h(url('buyer/orders.php')); ?>"><b>03</b> Pesanan</a></nav>
    <?php if (!$items): ?><div class="empty-state"><h3>Keranjangmu masih kosong</h3><p>Temukan pakaian yang kamu suka dari koleksi kami.</p><a class="button" href="<?= h(url('index.php#koleksi')); ?>">Jelajahi koleksi</a></div>
    <?php else: ?>
        <div class="split-panels">
            <section class="panel"><form method="post"><?= csrf_field(); ?><input type="hidden" name="action" value="update"><div class="table-wrap"><table><thead><tr><th>Produk</th><th>Varian</th><th>Harga</th><th>Jumlah</th><th></th></tr></thead><tbody>
                <?php foreach ($items as $item): ?><tr><td><div class="table-product"><img src="<?= h(product_image($item['image'])); ?>" alt=""><strong><?= h($item['name']); ?></strong></div><?php if ($item['product_status'] !== 'active' || $item['moderation_status'] !== 'approved'): ?><small class="status-badge inactive">Tidak tersedia</small><?php endif; ?></td><td><?= h($item['size']); ?> · <?= h($item['color']); ?><br><small>Stok <?= (int) $item['stock']; ?></small></td><td><?= money($item['price']); ?></td><td><input style="width:75px" type="number" min="1" max="<?= max(1, (int) $item['stock']); ?>" name="quantities[<?= (int) $item['cart_id']; ?>]" value="<?= (int) $item['quantity']; ?>" data-quantity <?= $item['product_status'] !== 'active' || $item['moderation_status'] !== 'approved' || (int) $item['stock'] < 1 ? 'disabled' : ''; ?>></td><td><button class="small-button danger" type="submit" formaction="<?= h(url('buyer/cart.php')); ?>" name="action" value="remove" formnovalidate onclick="this.form.item_id.value='<?= (int) $item['cart_id']; ?>'">Hapus</button></td></tr><?php endforeach; ?>
            </tbody></table></div><input type="hidden" name="item_id" value=""><button class="button secondary" type="submit" style="margin-top:14px">Perbarui keranjang</button></form></section>
            <aside class="panel buyer-summary"><h2>Ringkasan</h2><div class="summary-line"><span><?= count($items); ?> produk</span><span><?= money($total); ?></span></div><div class="summary-line summary-total"><span>Total</span><span><?= money($total); ?></span></div><?php if ($cartProblem): ?><p class="alert"><?= h($cartProblem); ?></p><?php else: ?><a class="button" href="<?= h(url('buyer/checkout.php')); ?>">Lanjut checkout</a><?php endif; ?><small>Harga dan stok diperiksa kembali saat checkout.</small></aside>
        </div>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
