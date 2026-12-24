<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); $id = (int)($_POST['id'] ?? 0); $aksi = $_POST['aksi'] ?? '';
    if (in_array($aksi, ['dibaca', 'dibalas'], true)) { db()->prepare('UPDATE pesan SET status=? WHERE id=?')->execute([$aksi, $id]); flash('success', 'Status pesan diperbarui.'); }
    elseif ($aksi === 'hapus') { db()->prepare('DELETE FROM pesan WHERE id=?')->execute([$id]); flash('success', 'Pesan dihapus.'); }
    redirect('pesan.php');
}
$rows = db()->query('SELECT * FROM pesan ORDER BY (status="baru") DESC, id DESC LIMIT 200')->fetchAll();
$judul = 'Pesan masuk'; $aktif = 'pesan';
require __DIR__ . '/includes/header.php';
?>
<?php if (!$rows): ?><div class="card pad"><p class="muted">Belum ada pesan dari pengunjung website.</p></div><?php endif; ?>
<?php foreach ($rows as $p): $hp = preg_replace('/\D/', '', $p['kontak']); $wa = strlen($hp) >= 9 ? (strpos($hp, '0') === 0 ? '62' . substr($hp, 1) : $hp) : ''; ?>
  <article class="card pad msg<?= $p['status'] === 'baru' ? ' new' : '' ?>">
    <header><div><b><?= e($p['nama']) ?></b> <span class="badge <?= ['baru' => 'info', 'dibaca' => 'muted', 'dibalas' => 'ok'][$p['status']] ?>"><?= ucfirst($p['status']) ?></span><small class="muted"><?= e($p['kontak']) ?> &middot; <?= tgl_id($p['created_at'], true) ?></small></div></header>
    <p><?= nl2br(e($p['pesan'])) ?></p>
    <div class="actions">
      <?php if ($wa): ?><a class="btn sm primary-o" target="_blank" rel="noopener" href="https://wa.me/<?= $wa ?>?text=<?= rawurlencode('Halo ' . $p['nama'] . ', terima kasih sudah menghubungi Kopi Nusa.') ?>">Balas lewat WhatsApp</a><?php endif; ?>
      <?php if ($p['status'] === 'baru'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="dibaca"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn sm">Tandai dibaca</button></form><?php endif; ?>
      <?php if ($p['status'] !== 'dibalas'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="dibalas"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn sm">Tandai dibalas</button></form><?php endif; ?>
      <form method="post" data-confirm="Hapus pesan ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn sm danger-o">Hapus</button></form>
    </div></article>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
