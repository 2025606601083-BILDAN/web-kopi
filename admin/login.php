<?php
require_once __DIR__ . '/../config/auth.php';
if (!empty($_SESSION['user_id'])) redirect(home_admin());

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $gagal = db()->prepare("SELECT COUNT(*) FROM log_aktivitas WHERE aksi='Login gagal' AND ip_address=? AND created_at > NOW() - INTERVAL 10 MINUTE");
    $gagal->execute([$ip]);
    if ($gagal->fetchColumn() >= 5) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam 10 menit.';
    } else {
        $u = trim($_POST['username'] ?? '');
        $st = db()->prepare("SELECT * FROM users WHERE username=? AND status='aktif'");
        $st->execute([$u]);
        $user = $st->fetch();
        if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['foto'] = $user['foto_profil'];
            log_aktivitas((int)$user['id'], 'Login', 'Berhasil masuk');
            redirect(home_admin());
        }
        log_aktivitas(null, 'Login gagal', 'Username: ' . $u);
        $error = 'Username atau password salah.';
    }
}
?><!DOCTYPE html>
<html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - Kopi Nusa</title>
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/img/apple-touch-icon.png">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css">
</head><body class="login-body">
<div class="login-card">
  <div class="login-sign">
    <small>Seduhan Lokal</small>
    <img class="login-logo" src="<?= BASE_URL ?>assets/img/logo-wordmark.png" alt="Kopi Nusa" width="488" height="197">
    <small>Rasa Istimewa</small>
  </div>
  <form method="post" class="login-form" autocomplete="on">
    <h1>Masuk ke sistem</h1>
    <p class="muted">Untuk pemilik, admin, dan kasir Kopi Nusa.</p>
    <?php if ($error): ?><div class="alert danger"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label>Username<input name="username" required autofocus autocomplete="username"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn primary block">Masuk</button>
    <a class="back-link" href="<?= BASE_URL ?>">Kembali ke website</a>
  </form>
</div>
</body></html>
