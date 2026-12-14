<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
require_role('admin');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['user_id'] ?? 0);
    $role = $_POST['role'] ?? '';
    $status = $_POST['status'] ?? '';
    if ($id === (int) current_user()['id']) {
        flash('error', 'Perubahan akun admin yang sedang digunakan dibatasi.');
    } elseif (!in_array($role, ['admin','seller','buyer'], true) || !in_array($status, ['active','inactive'], true)) {
        flash('error', 'Peran atau status tidak valid.');
    } else {
        if ($role === 'seller') {
            $store = $pdo->prepare("INSERT INTO stores (user_id,name,description) SELECT id,CONCAT(name,' Store'),'Toko VINStyle' FROM users WHERE id=? ON DUPLICATE KEY UPDATE user_id=VALUES(user_id)");
            $store->execute([$id]);
        }
        $update = $pdo->prepare('UPDATE users SET role=?,status=? WHERE id=?');
        $update->execute([$role,$status,$id]);
        flash('success', 'Akun pengguna diperbarui.');
    }
    header('Location: ' . url('admin/users.php'));
    exit;
}
$users = $pdo->query('SELECT u.id,u.name,u.email,u.role,u.status,u.created_at,s.name AS store_name FROM users u LEFT JOIN stores s ON s.user_id=u.id ORDER BY u.created_at DESC')->fetchAll();
$pageTitle = 'Kelola pengguna';
require dirname(__DIR__) . '/includes/header.php';
?>
<main class="page-shell"><div class="page-heading"><div><p class="eyebrow">AKUN DAN AKSES</p><h1>Pengguna</h1><p>Kelola peran serta akses masuk akun.</p></div></div><div class="dashboard-layout"><aside class="side-nav"><a href="<?= h(url('admin/dashboard.php')); ?>">Ringkasan</a><a class="active" href="<?= h(url('admin/users.php')); ?>">Pengguna</a><a href="<?= h(url('admin/products.php')); ?>">Produk</a><a href="<?= h(url('admin/orders.php')); ?>">Pesanan</a></aside><section class="panel dashboard-main"><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Email</th><th>Toko</th><th>Akses</th><th>Status</th><th>Kelola</th></tr></thead><tbody><?php foreach ($users as $account): ?><tr><td><?= h($account['name']); ?></td><td><?= h($account['email']); ?></td><td><?= h($account['store_name'] ?? '-'); ?></td><td><?= h(ucfirst($account['role'])); ?></td><td><span class="status-badge <?= h($account['status']); ?>"><?= h(status_label($account['status'])); ?></span></td><td><?php if ((int) $account['id'] === (int) current_user()['id']): ?><small>Akun aktif</small><?php else: ?><form method="post" class="inline-actions"><?= csrf_field(); ?><input type="hidden" name="user_id" value="<?= (int) $account['id']; ?>"><select name="role" aria-label="Peran"><option value="buyer" <?= $account['role']==='buyer'?'selected':''; ?>>Pembeli</option><option value="seller" <?= $account['role']==='seller'?'selected':''; ?>>Penjual</option><option value="admin" <?= $account['role']==='admin'?'selected':''; ?>>Admin</option></select><select name="status" aria-label="Status"><option value="active" <?= $account['status']==='active'?'selected':''; ?>>Aktif</option><option value="inactive" <?= $account['status']==='inactive'?'selected':''; ?>>Nonaktif</option></select><button class="small-button" type="submit">Simpan</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section></div></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
