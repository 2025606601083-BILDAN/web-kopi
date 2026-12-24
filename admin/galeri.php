<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($aksi === 'tambah') {
        $judul = trim($_POST['judul']); $f = upload_gambar($_FILES['gambar'] ?? [], 'galeri');
        if ($judul === '') flash('danger', 'Judul foto wajib diisi.');
        elseif ($f) {
            $mx = (int)db()->query('SELECT COALESCE(MAX(urutan),0) FROM galeri')->fetchColumn();
            db()->prepare('INSERT INTO galeri (judul,gambar,urutan) VALUES (?,?,?)')->execute([mb_substr($judul, 0, 150), $f, $mx + 1]);
            log_aktivitas(uid(), 'Tambah foto galeri', $judul); flash('success', 'Foto ditambahkan ke galeri.');
        } elseif (empty($_SESSION['flash'])) flash('danger', 'Pilih file foto terlebih dulu.');
    } elseif ($aksi === 'toggle') { db()->prepare('UPDATE galeri SET aktif = 1 - aktif WHERE id=?')->execute([$id]); flash('success', 'Status foto diperbarui.'); }
    elseif ($aksi === 'hapus') {
        $g = db()->prepare('SELECT * FROM galeri WHERE id=?'); $g->execute([$id]); $g = $g->fetch();
        if ($g) { db()->prepare('DELETE FROM galeri WHERE id=?')->execute([$id]); hapus_file($g['gambar']); log_aktivitas(uid(), 'Hapus foto galeri', $g['judul']); flash('success', 'Foto dihapus.'); }
    }
    redirect('galeri.php');
}
$rows = db()->query('SELECT * FROM galeri ORDER BY urutan, id')->fetchAll();
$judul = 'Galeri'; $aktif = 'galeri';
require __DIR__ . '/includes/header.php';
?>
<form method="post" enctype="multipart/form-data" class="card pad inline-add"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
  <label>Judul foto<input name="judul" required maxlength="150" placeholder="Misal: Es Kopi Susu Nusa"></label>
  <label>File foto (JPG, PNG, WEBP, maks 3 MB)<input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" required></label>
  <button class="btn primary">Tambah foto</button></form>
<div class="gallery-admin">
<?php foreach ($rows as $g): ?>
  <figure class="card<?= $g['aktif'] ? '' : ' off' ?>"><img src="<?= BASE_URL . e($g['gambar']) ?>" alt="<?= e($g['judul']) ?>" loading="lazy">
    <figcaption><b><?= e($g['judul']) ?></b><div class="actions">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="<?= $g['id'] ?>"><button class="btn sm"><?= $g['aktif'] ? 'Sembunyikan' : 'Tampilkan' ?></button></form>
      <form method="post" data-confirm="Hapus foto ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $g['id'] ?>"><button class="btn sm danger-o">Hapus</button></form></div></figcaption></figure>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="muted">Belum ada foto. Tambahkan foto booth, menu, atau suasana kedai.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
