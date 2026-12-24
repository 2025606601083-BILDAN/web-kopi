<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($aksi === 'simpan') {
            $un = trim($_POST['username']); $nm = trim($_POST['nama_lengkap']); $pw = $_POST['password'] ?? '';
            $role = in_array($_POST['role'], ['superadmin', 'admin', 'kasir'], true) ? $_POST['role'] : 'kasir';
            $status = $_POST['status'] === 'nonaktif' ? 'nonaktif' : 'aktif';
            if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $un)) throw new RuntimeException('Username 3-50 karakter: huruf, angka, titik, strip, garis bawah.');
            if ($nm === '') throw new RuntimeException('Nama lengkap wajib diisi.');
            $dup = db()->prepare('SELECT id FROM users WHERE username=? AND id<>?'); $dup->execute([$un, $id]);
            if ($dup->fetch()) throw new RuntimeException('Username sudah dipakai.');
            if ($id === uid() && ($role !== 'superadmin' || $status !== 'aktif')) throw new RuntimeException('Anda tidak bisa menurunkan atau menonaktifkan akun sendiri.');
            if ($id) {
                db()->prepare('UPDATE users SET username=?,nama_lengkap=?,email=?,role=?,status=? WHERE id=?')->execute([$un, $nm, trim($_POST['email']) ?: null, $role, $status, $id]);
                if ($pw !== '') { if (strlen($pw) < 6) throw new RuntimeException('Password minimal 6 karakter.'); db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pw, PASSWORD_BCRYPT), $id]); }
            } else {
                if (strlen($pw) < 6) throw new RuntimeException('Password minimal 6 karakter.');
                db()->prepare('INSERT INTO users (username,password,nama_lengkap,email,role,status) VALUES (?,?,?,?,?,?)')->execute([$un, password_hash($pw, PASSWORD_BCRYPT), $nm, trim($_POST['email']) ?: null, $role, $status]);
            }
            log_aktivitas(uid(), 'Simpan pengguna', $un . ' (' . $role . ')'); flash('success', 'Pengguna "' . $un . '" disimpan.');
        } elseif ($aksi === 'hapus') {
            if ($id === uid()) throw new RuntimeException('Anda tidak bisa menghapus akun sendiri.');
            $n = db()->prepare('SELECT username FROM users WHERE id=?'); $n->execute([$id]); $un = $n->fetchColumn();
            if ($un) { db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]); log_aktivitas(uid(), 'Hapus pengguna', $un); flash('success', 'Pengguna "' . $un . '" dihapus.'); }
        }
    } catch (Throwable $ex) { flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Perubahan gagal disimpan.'); }
    redirect('users.php');
}
$rows = db()->query('SELECT * FROM users ORDER BY FIELD(role,"superadmin","admin","kasir"), username')->fetchAll();
$judul = 'Pengguna'; $aktif = 'users';
require __DIR__ . '/includes/header.php';
?>
<div class="toolbar"><span class="muted">Superadmin mengatur semuanya, admin mengelola operasional, kasir hanya memakai kasir dan absensi.</span><span class="spacer"></span><button class="btn primary" data-open="modalUser" data-reset>Tambah pengguna</button></div>
<div class="card"><div class="table-wrap"><table class="tbl">
  <thead><tr><th>Username</th><th>Nama</th><th>Peran</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $u): ?>
    <tr><td><b><?= e($u['username']) ?></b></td><td><?= e($u['nama_lengkap']) ?><small class="muted"><?= e($u['email']) ?></small></td><td><span class="badge info"><?= ucfirst($u['role']) ?></span></td>
    <td><span class="badge <?= $u['status'] === 'aktif' ? 'ok' : 'muted' ?>"><?= ucfirst($u['status']) ?></span></td>
    <td class="actions"><button class="btn sm" data-open="modalUser" data-fill='<?= e(json_encode(array_diff_key($u, ['password' => 1]))) ?>'>Ubah</button>
    <?php if ((int)$u['id'] !== uid()): ?><form method="post" class="inline" data-confirm="Hapus pengguna <?= e($u['username']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn sm danger-o">Hapus</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<div class="modal" id="modalUser" hidden><form method="post" class="modal-box small" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" data-f="id">
  <h2 data-title="Tambah pengguna|Ubah pengguna">Tambah pengguna</h2>
  <div class="row2"><label>Username<input name="username" data-f="username" required maxlength="50"></label><label>Peran<select name="role" data-f="role"><option value="kasir">Kasir</option><option value="admin">Admin</option><option value="superadmin">Superadmin</option></select></label></div>
  <label>Nama lengkap<input name="nama_lengkap" data-f="nama_lengkap" required maxlength="100"></label>
  <label>Email<input type="email" name="email" data-f="email" maxlength="100"></label>
  <div class="row2"><label>Password<input type="password" name="password" minlength="6" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah"></label><label>Status<select name="status" data-f="status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label></div>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn primary">Simpan</button></div></form></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
