<?php
require_once __DIR__ . '/config/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL);
csrf_verify();
$back = BASE_URL . '#kontak';
if (!empty($_POST['website'])) redirect($back); // honeypot untuk bot
$nama = trim($_POST['nama'] ?? ''); $kontak = trim($_POST['kontak'] ?? ''); $pesan = trim($_POST['pesan'] ?? '');
if ($nama === '' || $kontak === '' || mb_strlen($pesan) < 5) { flash('danger', 'Lengkapi nama, kontak, dan pesan (minimal 5 karakter).'); redirect($back); }
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$c = db()->prepare('SELECT COUNT(*) FROM pesan WHERE ip_address=? AND created_at > NOW() - INTERVAL 1 HOUR'); $c->execute([$ip]);
if ($c->fetchColumn() >= 5) { flash('danger', 'Terlalu banyak pesan dari perangkat ini. Coba lagi satu jam lagi.'); redirect($back); }
db()->prepare('INSERT INTO pesan (nama,kontak,pesan,ip_address) VALUES (?,?,?,?)')->execute([mb_substr($nama, 0, 100), mb_substr($kontak, 0, 100), mb_substr($pesan, 0, 1000), $ip]);
flash('success', 'Terima kasih, pesan Anda sudah kami terima. Kami akan menghubungi Anda secepatnya.');
redirect($back);
