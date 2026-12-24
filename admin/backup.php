<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $pdo = db();
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="backup-kopi-nusa-' . date('Ymd-His') . '.sql"');
    echo "-- Backup Kopi Nusa " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $c = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM);
        echo "DROP TABLE IF EXISTS `$t`;\n" . $c[1] . ";\n\n";
        $st = $pdo->query("SELECT * FROM `$t`");
        while ($r = $st->fetch(PDO::FETCH_NUM)) {
            echo "INSERT INTO `$t` VALUES (" . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $r)) . ");\n";
        }
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    log_aktivitas(uid(), 'Backup database', '');
    exit;
}
$judul = 'Backup database'; $aktif = 'backup';
require __DIR__ . '/includes/header.php';
?>
<div class="card pad narrow">
  <h2>Unduh cadangan data</h2>
  <p>File .sql berisi seluruh data: menu, stok, pesanan, keuangan, pegawai, dan konten website. Simpan di tempat aman dan lakukan secara rutin, misalnya seminggu sekali.</p>
  <p class="muted">Foto yang diunggah (folder <code>uploads/</code>) tidak ikut dalam file ini, salin folder itu secara terpisah.</p>
  <form method="post"><?= csrf_field() ?><button class="btn primary">Unduh backup (.sql)</button></form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
