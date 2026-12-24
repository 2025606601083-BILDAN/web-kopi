<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($aksi === 'hapus') {
        $f = db()->prepare('SELECT foto,nama FROM menu WHERE id=?'); $f->execute([$id]); $m = $f->fetch();
        if ($m) { db()->prepare('DELETE FROM menu WHERE id=?')->execute([$id]); hapus_file($m['foto']); log_aktivitas(uid(), 'Hapus menu', $m['nama']); flash('success', 'Menu "' . $m['nama'] . '" dihapus.'); }
    } elseif ($aksi === 'toggle') {
        db()->prepare('UPDATE menu SET tersedia = 1 - tersedia WHERE id=?')->execute([$id]);
        flash('success', 'Status menu diperbarui.');
    } elseif ($aksi === 'kategori') {
        $n = trim($_POST['nama_kat'] ?? '');
        if ($n !== '') { $mx = (int)db()->query('SELECT COALESCE(MAX(urutan),0) FROM kategori_menu')->fetchColumn(); db()->prepare('INSERT INTO kategori_menu (nama,urutan) VALUES (?,?)')->execute([$n, $mx + 1]); flash('success', 'Kategori ditambahkan.'); }
    }
    redirect('menu.php');
}

$kats = db()->query('SELECT * FROM kategori_menu ORDER BY urutan,id')->fetchAll();
$fk = (int)($_GET['kat'] ?? 0);
$sql = 'SELECT m.*, k.nama AS kategori, ' . SQL_BISA_DIBUAT . ' AS bisa FROM menu m LEFT JOIN kategori_menu k ON k.id=m.kategori_id' . ($fk ? ' WHERE m.kategori_id=' . $fk : '') . ' ORDER BY k.urutan, m.nama';
$menus = db()->query($sql)->fetchAll();
$judul = 'Daftar menu'; $aktif = 'menu';
require __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
  <input type="search" id="cari" data-filter="tblMenu" placeholder="Cari menu..." aria-label="Cari menu">
  <select onchange="location='menu.php'+(this.value?'?kat='+this.value:'')" aria-label="Filter kategori">
    <option value="">Semua kategori</option><?php foreach ($kats as $k): ?><option value="<?= $k['id'] ?>"<?= $fk === (int)$k['id'] ? ' selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" data-open="modalKat">Tambah kategori</button>
  <a class="btn primary" href="menu_form.php">Tambah menu</a>
</div>
<div class="card"><div class="table-wrap">
<table class="tbl" id="tblMenu">
  <thead><tr><th>Menu</th><th>Kategori</th><th class="num">Harga</th><th class="num">HPP</th><th class="num">Margin</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($menus as $m): $margin = $m['harga'] > 0 ? round(($m['harga'] - $m['hpp']) / $m['harga'] * 100) : 0; ?>
    <tr>
      <td><div class="cell-menu"><span class="thumb"><?php if ($m['foto'] && is_file(ROOT_PATH . $m['foto'])): ?><img src="<?= BASE_URL . e($m['foto']) ?>" alt=""><?php else: echo svg_cup(ikon_kategori((string)$m['kategori'])); endif; ?></span>
        <div><b><?= e($m['nama']) ?></b><?= $m['unggulan'] ? ' <span class="badge info">Andalan</span>' : '' ?><small class="muted"><?= e($m['kode']) ?></small></div></div></td>
      <td><?= e($m['kategori'] ?? '-') ?></td>
      <td class="num"><?= rupiah($m['harga']) ?></td>
      <td class="num"><?= rupiah($m['hpp']) ?></td>
      <td class="num"><?= $margin ?>%</td>
      <td><?php if (!$m['tersedia']): ?><span class="badge muted">Nonaktif</span><?php elseif (!$m['bisa']): ?><span class="badge danger">Bahan habis</span><?php else: ?><span class="badge ok">Tersedia</span><?php endif; ?></td>
      <td class="actions">
        <a class="btn sm" href="menu_form.php?id=<?= $m['id'] ?>">Ubah</a>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn sm"><?= $m['tersedia'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
        <form method="post" class="inline" data-confirm="Hapus menu <?= e($m['nama']) ?>? Riwayat pesanan tetap tersimpan."><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn sm danger-o">Hapus</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>

<div class="modal" id="modalKat" hidden><form method="post" class="modal-box small"><?= csrf_field() ?><input type="hidden" name="aksi" value="kategori">
  <h2>Tambah kategori</h2><label>Nama kategori<input name="nama_kat" required maxlength="80"></label>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn primary">Simpan</button></div></form></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
