<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);
$rows = db()->query('SELECT l.*, u.username FROM log_aktivitas l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 300')->fetchAll();
$judul = 'Log aktivitas'; $aktif = 'log';
require __DIR__ . '/includes/header.php';
?>
<div class="toolbar"><input type="search" id="cari" data-filter="tblLog" placeholder="Cari aktivitas..." aria-label="Cari aktivitas"><span class="muted">300 aktivitas terakhir</span></div>
<div class="card"><div class="table-wrap"><table class="tbl compact" id="tblLog"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Detail</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $l): ?><tr><td><?= tgl_id($l['created_at'], true) ?></td><td><?= e($l['username'] ?? '-') ?></td><td><b><?= e($l['aksi']) ?></b></td><td><?= e($l['detail']) ?></td><td><?= e($l['ip_address']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
