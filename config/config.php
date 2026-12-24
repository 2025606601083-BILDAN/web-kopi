<?php
/**
 * KOPI NUSA - Konfigurasi utama
 * Sesuaikan DB_USER / DB_PASS dengan MySQL di komputer/hosting Anda.
 * (XAMPP biasanya root + password kosong, Laragon/MAMP biasanya root + root)
 */
date_default_timezone_set('Asia/Jakarta');

const DB_HOST = '127.0.0.1';
const DB_NAME = 'kopi_nusay';
const DB_USER = 'root';
const DB_PASS = 'root';
const APP_NAME = 'Kopi Nusa';
const APP_DEBUG = false;

error_reporting(APP_DEBUG ? E_ALL : 0);
ini_set('display_errors', APP_DEBUG ? '1' : '0');

// BASE_URL dihitung otomatis dari lokasi folder project terhadap document root
$__root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$__base = ($__doc !== '' && strpos($__root, $__doc) === 0) ? substr($__root, strlen($__doc)) : '';
define('BASE_URL', rtrim($__base, '/') . '/');
define('ROOT_PATH', dirname(__DIR__) . '/');

if (session_status() === PHP_SESSION_NONE) {
    session_name('kopinusa_sess');
    session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (PDOException $ex) {
        http_response_code(503);
        die('<div style="font-family:sans-serif;max-width:560px;margin:60px auto;padding:24px;border:1px solid #fca5a5;background:#fef2f2;border-radius:12px;color:#991b1b">'
          . '<h2>Koneksi database gagal</h2><p>Pastikan MySQL menyala, database <b>' . DB_NAME . '</b> sudah dibuat dan di-import, '
          . 'lalu cek DB_USER dan DB_PASS di <code>config/config.php</code>.</p>'
          . (APP_DEBUG ? '<p><small>' . htmlspecialchars($ex->getMessage()) . '</small></p>' : '') . '</div>');
    }
    return $pdo;
}

/* ---------- Helper umum ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function angka($n, int $dec = 0): string {
    $n = (float)$n;
    if ($dec === 0 && floor($n) != $n) $dec = 2;
    return number_format($n, $dec, ',', '.');
}
function tgl_id($d, bool $jam = false): string {
    if (!$d) return '-';
    $t = strtotime($d);
    $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $t) . ' ' . $bln[(int)date('n', $t)] . ' ' . date('Y', $t) . ($jam ? ', ' . date('H:i', $t) : '');
}
function redirect(string $url): void { header('Location: ' . $url); exit; }
function url(string $p = ''): string { return BASE_URL . ltrim($p, '/'); }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_verify(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)$t)) {
        http_response_code(419);
        die('Sesi formulir kedaluwarsa. Silakan kembali dan muat ulang halaman.');
    }
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_pull(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function log_aktivitas(?int $uid, string $aksi, string $detail = ''): void {
    try {
        db()->prepare('INSERT INTO log_aktivitas (user_id,aksi,detail,ip_address) VALUES (?,?,?,?)')
            ->execute([$uid, $aksi, $detail, $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable $t) {}
}
function catat_pengunjung(string $halaman = ''): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $c = db()->prepare('SELECT id FROM pengunjung WHERE ip_address=? AND tanggal=CURDATE() LIMIT 1');
        $c->execute([$ip]);
        if (!$c->fetch()) db()->prepare('INSERT INTO pengunjung (ip_address,halaman,tanggal) VALUES (?,?,CURDATE())')->execute([$ip, $halaman]);
    } catch (Throwable $t) {}
}
function setting(string $k, string $def = ''): string {
    static $c = null;
    if ($c === null) { $c = []; foreach (db()->query('SELECT kunci,nilai FROM profil') as $r) $c[$r['kunci']] = $r['nilai']; }
    return $c[$k] ?? $def;
}

/** Upload gambar aman. Return path relatif (mis. uploads/menu/xxx.jpg) atau null. */
function upload_gambar(array $f, string $sub): ?string {
    if (empty($f['tmp_name']) || $f['error'] !== UPLOAD_ERR_OK) return null;
    if ($f['size'] > 3 * 1024 * 1024) { flash('danger', 'Ukuran gambar maksimal 3 MB.'); return null; }
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext) { flash('danger', 'Format gambar harus JPG, PNG, atau WEBP.'); return null; }
    $dir = ROOT_PATH . 'uploads/' . $sub . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) return null;
    return 'uploads/' . $sub . '/' . $name;
}
function hapus_file(?string $rel): void {
    if ($rel && strpos($rel, 'uploads/') === 0 && is_file(ROOT_PATH . $rel)) @unlink(ROOT_PATH . $rel);
}

/** SQL kondisi "porsi menu bisa dibuat" berdasarkan stok bahan (alias menu = m) */
const SQL_BISA_DIBUAT = "NOT EXISTS (SELECT 1 FROM resep r JOIN bahan b ON b.id=r.bahan_id WHERE r.menu_id=m.id AND b.stok < r.jumlah)";

function ikon_kategori(string $kat): string {
    $k = strtolower($kat);
    if (strpos($k, 'camilan') !== false) return 'snack';
    if (strpos($k, 'teh') !== false || strpos($k, 'non') !== false) return 'glass';
    if (strpos($k, 'susu') !== false) return 'iced';
    return 'cup';
}
/** Placeholder gambar menu: logo Kopi Nusa pudar (dipakai bila menu belum punya foto) */
function svg_cup(string $tipe = ''): string {
    return '<img class="ph-logo" src="' . BASE_URL . 'assets/img/logo-512.png" alt="">';
}
