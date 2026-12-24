<?php
/* Layout admin: set $judul dan $aktif sebelum require file ini */
$_icons = [
 'home'=>'<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
 'pos'=>'<rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 21h8M12 18v3M7 9h4M7 13h10"/>',
 'list'=>'<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
 'cup'=>'<path d="M5 8h12v6a5 5 0 0 1-5 5h-2a5 5 0 0 1-5-5V8zM17 10h2a2 2 0 0 1 0 4h-2M8 2v3M12 2v3"/>',
 'box'=>'<path d="M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8"/>',
 'wallet'=>'<path d="M3 7a2 2 0 0 1 2-2h14v4M3 7v10a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1v-9H5a2 2 0 0 1-2-2zM16 14h2"/>',
 'chart'=>'<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
 'globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
 'image'=>'<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
 'mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
 'users'=>'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
 'check'=>'<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
 'key'=>'<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3"/>',
 'file'=>'<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5zM14 3v5h5M9 13h6M9 17h6"/>',
 'db'=>'<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
 'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
 'out'=>'<path d="M9 21H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h4M16 17l5-5-5-5M21 12H9"/>',
 'bell'=>'<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8zM10 21a2 2 0 0 0 4 0"/>',
 'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
 'moon'=>'<path d="M21 13a9 9 0 1 1-10-10 7 7 0 0 0 10 10z"/>',
];
function ico(string $n): string {
    global $_icons;
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($_icons[$n] ?? '') . '</svg>';
}
$_nama = $_SESSION['nama'] ?? 'User';
$_ws = preg_split('/\s+/', trim($_nama));
$_ini = strtoupper(mb_substr($_ws[0] ?? 'U', 0, 1) . (isset($_ws[1]) ? mb_substr($_ws[1], 0, 1) : ''));
$_foto = $_SESSION['foto'] ?? '';
$_low = db()->query("SELECT nama, stok, stok_minimum, satuan FROM bahan WHERE stok <= stok_minimum ORDER BY stok/NULLIF(stok_minimum,0) ASC, nama LIMIT 8")->fetchAll();
$_lowN = (int)db()->query("SELECT COUNT(*) FROM bahan WHERE stok <= stok_minimum")->fetchColumn();
$_pesanBaru = is_admin() ? (int)db()->query("SELECT COUNT(*) FROM pesan WHERE status='baru'")->fetchColumn() : 0;
function _nav(string $key, string $href, string $icon, string $label, string $aktif, int $badge = 0): string {
    return '<a href="' . BASE_URL . 'admin/' . $href . '" class="nav-item' . ($aktif === $key ? ' active' : '') . '">' . ico($icon) . '<span>' . $label . '</span>'
        . ($badge ? '<em class="nav-badge">' . $badge . '</em>' : '') . '</a>';
}
$aktif = $aktif ?? '';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Admin') ?> - Kopi Nusa</title>
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/img/apple-touch-icon.png">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css">
<script>if(localStorage.getItem('nusaDark')==='1')document.documentElement.classList.add('dark');</script>
</head>
<body>
<div class="toast-wrap" id="toasts" data-flash='<?= e(json_encode(flash_pull())) ?>'></div>
<div class="shell">
<div class="scrim" id="scrim"></div>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="<?= home_admin() ?>"><img src="<?= BASE_URL ?>assets/img/logo-512.png" alt="" width="40" height="40" class="brand-logo"><div><b>Kopi Nusa</b><small>Manajemen usaha</small></div></a>
  <nav>
    <?php if (is_admin()) echo _nav('dashboard', 'index.php', 'home', 'Dashboard', $aktif); ?>
    <div class="nav-group">Penjualan</div>
    <?= _nav('pos', 'pos.php', 'pos', 'Kasir', $aktif) ?>
    <?= _nav('pesanan', 'pesanan.php', 'list', 'Riwayat pesanan', $aktif) ?>
    <?php if (is_admin()): ?>
    <div class="nav-group">Menu dan stok</div>
    <?= _nav('menu', 'menu.php', 'cup', 'Daftar menu', $aktif) ?>
    <?= _nav('bahan', 'bahan.php', 'box', 'Stok bahan', $aktif, $_lowN) ?>
    <div class="nav-group">Keuangan</div>
    <?= _nav('keuangan', 'keuangan.php', 'wallet', 'Pencatatan keuangan', $aktif) ?>
    <?= _nav('laporan', 'laporan.php', 'chart', 'Laporan', $aktif) ?>
    <div class="nav-group">Website</div>
    <?= _nav('website', 'website.php', 'globe', 'Profil kedai', $aktif) ?>
    <?= _nav('galeri', 'galeri.php', 'image', 'Galeri', $aktif) ?>
    <?= _nav('pesan', 'pesan.php', 'mail', 'Pesan masuk', $aktif, $_pesanBaru) ?>
    <?php endif; ?>
    <div class="nav-group">Tim</div>
    <?php if (is_admin()) echo _nav('pegawai', 'pegawai.php', 'users', 'Data pegawai', $aktif); ?>
    <?= _nav('absensi', 'absensi.php', 'check', 'Absensi', $aktif) ?>
    <?php if (is_admin()): ?>
    <div class="nav-group">Sistem</div>
    <?php if (is_super()) echo _nav('users', 'users.php', 'key', 'Pengguna', $aktif); ?>
    <?= _nav('log', 'log.php', 'file', 'Log aktivitas', $aktif) ?>
    <?php if (is_super()) echo _nav('backup', 'backup.php', 'db', 'Backup database', $aktif); ?>
    <?php endif; ?>
    <div class="nav-group">Akun</div>
    <?= _nav('profil', 'profil.php', 'user', 'Profil saya', $aktif) ?>
    <a class="nav-item" href="<?= BASE_URL ?>" target="_blank" rel="noopener"><?= ico('globe') ?><span>Lihat website</span></a>
    <a class="nav-item" href="<?= BASE_URL ?>admin/logout.php"><?= ico('out') ?><span>Keluar</span></a>
  </nav>
</aside>
<div class="main">
  <header class="topbar">
    <button class="icon-btn only-mobile" id="btnSidebar" aria-label="Buka menu"><?= ico('menu') ?></button>
    <h1><?= e($judul ?? '') ?></h1>
    <div class="topbar-right">
      <button class="icon-btn" id="btnDark" aria-label="Mode gelap"><?= ico('moon') ?></button>
      <div class="notif">
        <button class="icon-btn" id="btnNotif" aria-label="Notifikasi stok" aria-expanded="false"><?= ico('bell') ?><?php if ($_lowN): ?><span class="dot"><?= $_lowN ?></span><?php endif; ?></button>
        <div class="notif-panel" id="notifPanel" hidden>
          <div class="notif-head">Stok menipis<?= $_lowN ? ' (' . $_lowN . ')' : '' ?></div>
          <?php if (!$_low): ?><p class="muted pad">Semua stok bahan masih aman.</p><?php endif; ?>
          <?php foreach ($_low as $b): ?>
            <div class="notif-item"><b><?= e($b['nama']) ?></b><span>Sisa <?= angka($b['stok']) ?> <?= e($b['satuan']) ?> dari minimum <?= angka($b['stok_minimum']) ?></span></div>
          <?php endforeach; ?>
          <?php if (is_admin()): ?><a class="notif-foot" href="<?= BASE_URL ?>admin/bahan.php?filter=menipis">Buka stok bahan</a><?php endif; ?>
        </div>
      </div>
      <a class="me" href="<?= BASE_URL ?>admin/profil.php">
        <?php if ($_foto && is_file(ROOT_PATH . $_foto)): ?><img src="<?= BASE_URL . e($_foto) ?>" alt="" class="avatar"><?php else: ?><span class="avatar"><?= e($_ini) ?></span><?php endif; ?>
        <span class="me-text"><b><?= e($_nama) ?></b><small><?= e(ucfirst(role())) ?></small></span>
      </a>
    </div>
  </header>
  <main class="content">
