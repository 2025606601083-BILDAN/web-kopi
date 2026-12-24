<?php
require_once __DIR__ . '/../config/auth.php';
cek_login();
$u = db()->prepare('SELECT * FROM users WHERE id=?'); $u->execute([uid()]); $u = $u->fetch();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        if (($_POST['aksi'] ?? '') === 'profil') {
            $nm = trim($_POST['nama_lengkap']); if ($nm === '') throw new RuntimeException('Nama wajib diisi.');
            $foto = $u['foto_profil'];
            if (!empty($_FILES['foto']['name'])) { $n = upload_gambar($_FILES['foto'], 'profil'); if ($n) { hapus_file($foto); $foto = $n; } }
            db()->prepare('UPDATE users SET nama_lengkap=?, email=?, foto_profil=? WHERE id=?')->execute([$nm, trim($_POST['email']) ?: null, $foto, uid()]);
            $_SESSION['nama'] = $nm; $_SESSION['foto'] = $foto; log_aktivitas(uid(), 'Ubah profil'); flash('success', 'Profil diperbarui.');
        } elseif (($_POST['aksi'] ?? '') === 'password') {
            if (!password_verify($_POST['lama'] ?? '', $u['password'])) throw new RuntimeException('Password lama salah.');
            if (strlen($_POST['baru'] ?? '') < 6) throw new RuntimeException('Password baru minimal 6 karakter.');
            if ($_POST['baru'] !== $_POST['ulang']) throw new RuntimeException('Konfirmasi password tidak cocok.');
            db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['baru'], PASSWORD_BCRYPT), uid()]);
            log_aktivitas(uid(), 'Ganti password'); flash('success', 'Password berhasil diganti.');
        }
    } catch (RuntimeException $ex) { flash('danger', $ex->getMessage()); }
    redirect('profil.php');
}
$judul = 'Profil saya'; $aktif = 'profil';
require __DIR__ . '/includes/header.php';
?>
<div class="grid2">
  <form method="post" enctype="multipart/form-data" class="card pad stack"><?= csrf_field() ?><input type="hidden" name="aksi" value="profil"><h2>Data akun</h2>
    <label>Username<input value="<?= e($u['username']) ?>" disabled></label>
    <label>Nama lengkap<input name="nama_lengkap" value="<?= e($u['nama_lengkap']) ?>" required maxlength="100"></label>
    <label>Email<input type="email" name="email" value="<?= e($u['email']) ?>" maxlength="100"></label>
    <label>Foto profil<input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
    <button class="btn primary">Simpan profil</button></form>
  <form method="post" class="card pad stack" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="aksi" value="password"><h2>Ganti password</h2>
    <label>Password lama<input type="password" name="lama" required autocomplete="current-password"></label>
    <label>Password baru<input type="password" name="baru" required minlength="6" autocomplete="new-password"></label>
    <label>Ulangi password baru<input type="password" name="ulang" required minlength="6" autocomplete="new-password"></label>
    <button class="btn primary">Ganti password</button></form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
