<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($aksi === 'simpan') {
            $nip = trim($_POST['nip']); $nama = trim($_POST['nama']);
            if ($nip === '' || $nama === '') throw new RuntimeException('NIP dan nama wajib diisi.');
            $dup = db()->prepare('SELECT id FROM pegawai WHERE nip=? AND id<>?'); $dup->execute([$nip, $id]);
            if ($dup->fetch()) throw new RuntimeException('NIP sudah dipakai pegawai lain.');
            $v = [$nip, $nama, trim($_POST['jabatan']) ?: null, trim($_POST['no_telp']) ?: null, trim($_POST['email']) ?: null, trim($_POST['alamat']) ?: null,
                  $_POST['tanggal_masuk'] ?: null, $_POST['status'] === 'nonaktif' ? 'nonaktif' : 'aktif', (int)$_POST['user_id'] ?: null];
            if ($id) db()->prepare('UPDATE pegawai SET nip=?,nama=?,jabatan=?,no_telp=?,email=?,alamat=?,tanggal_masuk=?,status=?,user_id=? WHERE id=?')->execute([...$v, $id]);
            else db()->prepare('INSERT INTO pegawai (nip,nama,jabatan,no_telp,email,alamat,tanggal_masuk,status,user_id) VALUES (?,?,?,?,?,?,?,?,?)')->execute($v);
            log_aktivitas(uid(), 'Simpan pegawai', $nama); flash('success', 'Data pegawai "' . $nama . '" disimpan.');
        } elseif ($aksi === 'hapus') {
            $n = db()->prepare('SELECT nama FROM pegawai WHERE id=?'); $n->execute([$id]); $nm = $n->fetchColumn();
            if ($nm) { db()->prepare('DELETE FROM pegawai WHERE id=?')->execute([$id]); log_aktivitas(uid(), 'Hapus pegawai', $nm); flash('success', 'Pegawai "' . $nm . '" dihapus.'); }
        }
    } catch (Throwable $ex) { flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Perubahan gagal disimpan.'); }
    redirect('pegawai.php');
}
$rows = db()->query('SELECT p.*, u.username FROM pegawai p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.status, p.nama')->fetchAll();
$users = db()->query("SELECT id, username, nama_lengkap FROM users WHERE status='aktif' ORDER BY username")->fetchAll();
$judul = 'Data pegawai'; $aktif = 'pegawai';
require __DIR__ . '/includes/header.php';
?>
<div class="toolbar"><input type="search" id="cari" data-filter="tblPeg" placeholder="Cari pegawai..." aria-label="Cari pegawai"><button class="btn primary" data-open="modalPeg" data-reset>Tambah pegawai</button></div>
<div class="card"><div class="table-wrap"><table class="tbl" id="tblPeg">
  <thead><tr><th>Pegawai</th><th>Jabatan</th><th>Kontak</th><th>Masuk</th><th>Akun login</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $p): ?>
    <tr><td><b><?= e($p['nama']) ?></b><small class="muted"><?= e($p['nip']) ?></small></td><td><?= e($p['jabatan'] ?: '-') ?></td>
    <td><?= e($p['no_telp'] ?: '-') ?><small class="muted"><?= e($p['email']) ?></small></td><td><?= tgl_id($p['tanggal_masuk']) ?></td><td><?= e($p['username'] ?: '-') ?></td>
    <td><span class="badge <?= $p['status'] === 'aktif' ? 'ok' : 'muted' ?>"><?= ucfirst($p['status']) ?></span></td>
    <td class="actions"><button class="btn sm" data-open="modalPeg" data-fill='<?= e(json_encode($p)) ?>'>Ubah</button>
      <form method="post" class="inline" data-confirm="Hapus pegawai <?= e($p['nama']) ?> beserta data absensinya?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn sm danger-o">Hapus</button></form></td></tr>
  <?php endforeach; ?></tbody></table></div></div>

<div class="modal" id="modalPeg" hidden><form method="post" class="modal-box"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" data-f="id">
  <h2 data-title="Tambah pegawai|Ubah pegawai">Tambah pegawai</h2>
  <div class="row2"><label>NIP<input name="nip" data-f="nip" required maxlength="30"></label><label>Nama<input name="nama" data-f="nama" required maxlength="100"></label></div>
  <div class="row2"><label>Jabatan<input name="jabatan" data-f="jabatan" maxlength="100" placeholder="Barista, Kasir..."></label><label>Tanggal masuk<input type="date" name="tanggal_masuk" data-f="tanggal_masuk"></label></div>
  <div class="row2"><label>No. telepon<input name="no_telp" data-f="no_telp" maxlength="20"></label><label>Email<input type="email" name="email" data-f="email" maxlength="100"></label></div>
  <label>Alamat<input name="alamat" data-f="alamat"></label>
  <div class="row2"><label>Akun login<select name="user_id" data-f="user_id"><option value="">Tidak ditautkan</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['username']) ?> (<?= e($u['nama_lengkap']) ?>)</option><?php endforeach; ?></select></label>
  <label>Status<select name="status" data-f="status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label></div>
  <p class="muted small">Tautkan ke akun login supaya pegawai bisa absen sendiri dari halaman Absensi.</p>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn primary">Simpan</button></div></form></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
