<?php
require_once __DIR__ . '/../config/auth.php';
cek_login();
$me = db()->prepare("SELECT * FROM pegawai WHERE user_id=? AND status='aktif'"); $me->execute([uid()]); $me = $me->fetch();
$hari = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); $aksi = $_POST['aksi'] ?? '';
    if (in_array($aksi, ['masuk', 'pulang'], true)) {
        if (!$me) flash('danger', 'Akun Anda belum ditautkan ke data pegawai. Minta admin menautkannya.');
        else {
            $c = db()->prepare('SELECT * FROM absensi WHERE pegawai_id=? AND tanggal=?'); $c->execute([$me['id'], $hari]); $a = $c->fetch();
            if ($aksi === 'masuk') {
                if ($a && $a['jam_masuk']) flash('warning', 'Anda sudah absen masuk hari ini.');
                else { db()->prepare("INSERT INTO absensi (pegawai_id,tanggal,jam_masuk,status) VALUES (?,?,CURTIME(),'hadir') ON DUPLICATE KEY UPDATE jam_masuk=CURTIME(), status='hadir'")->execute([$me['id'], $hari]); log_aktivitas(uid(), 'Absen masuk'); flash('success', 'Absen masuk tercatat pukul ' . date('H:i') . '.'); }
            } else {
                if (!$a || !$a['jam_masuk']) flash('warning', 'Absen masuk dulu sebelum absen pulang.');
                elseif ($a['jam_pulang']) flash('warning', 'Anda sudah absen pulang hari ini.');
                else { db()->prepare('UPDATE absensi SET jam_pulang=CURTIME() WHERE id=?')->execute([$a['id']]); log_aktivitas(uid(), 'Absen pulang'); flash('success', 'Absen pulang tercatat pukul ' . date('H:i') . '.'); }
            }
        }
    } elseif ($aksi === 'edit' && is_admin()) {
        $st = in_array($_POST['status'], ['hadir', 'izin', 'sakit', 'alfa'], true) ? $_POST['status'] : 'hadir';
        db()->prepare('INSERT INTO absensi (pegawai_id,tanggal,jam_masuk,jam_pulang,status,keterangan) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE jam_masuk=VALUES(jam_masuk), jam_pulang=VALUES(jam_pulang), status=VALUES(status), keterangan=VALUES(keterangan)')
            ->execute([(int)$_POST['pegawai_id'], $_POST['tanggal'], $_POST['jam_masuk'] ?: null, $_POST['jam_pulang'] ?: null, $st, trim($_POST['keterangan']) ?: null]);
        log_aktivitas(uid(), 'Ubah absensi', 'Pegawai #' . (int)$_POST['pegawai_id'] . ' ' . $_POST['tanggal']); flash('success', 'Absensi disimpan.');
    }
    redirect('absensi.php' . (isset($_GET['tanggal']) ? '?tanggal=' . urlencode($_GET['tanggal']) : ''));
}

$tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tanggal'] ?? '') ? $_GET['tanggal'] : $hari;
$hariIni = null;
if ($me) { $c = db()->prepare('SELECT * FROM absensi WHERE pegawai_id=? AND tanggal=?'); $c->execute([$me['id'], $hari]); $hariIni = $c->fetch(); }
$rekap = [];
if (is_admin()) {
    $st = db()->prepare("SELECT p.id pid, p.nama, p.jabatan, a.jam_masuk, a.jam_pulang, a.status, a.keterangan FROM pegawai p LEFT JOIN absensi a ON a.pegawai_id=p.id AND a.tanggal=? WHERE p.status='aktif' ORDER BY p.nama");
    $st->execute([$tgl]); $rekap = $st->fetchAll();
}
$judul = 'Absensi'; $aktif = 'absensi';
require __DIR__ . '/includes/header.php';
?>
<div class="card pad absen-box">
  <div><h2>Absensi hari ini</h2><p class="muted"><?= tgl_id($hari) ?></p>
    <?php if (!$me): ?><p>Akun ini belum ditautkan ke data pegawai.</p><?php else: ?>
    <p>Masuk <b><?= $hariIni && $hariIni['jam_masuk'] ? substr($hariIni['jam_masuk'], 0, 5) : '-' ?></b> &nbsp; Pulang <b><?= $hariIni && $hariIni['jam_pulang'] ? substr($hariIni['jam_pulang'], 0, 5) : '-' ?></b></p><?php endif; ?></div>
  <?php if ($me): ?><div class="modal-actions">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="masuk"><button class="btn primary"<?= $hariIni && $hariIni['jam_masuk'] ? ' disabled' : '' ?>>Absen masuk</button></form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="pulang"><button class="btn"<?= !$hariIni || !$hariIni['jam_masuk'] || $hariIni['jam_pulang'] ? ' disabled' : '' ?>>Absen pulang</button></form></div><?php endif; ?>
</div>
<?php if (is_admin()): ?>
<div class="toolbar"><form method="get" class="inline-form"><label class="inline">Tanggal <input type="date" name="tanggal" value="<?= e($tgl) ?>" onchange="this.form.submit()"></label></form></div>
<div class="card"><div class="table-wrap"><table class="tbl">
  <thead><tr><th>Pegawai</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Keterangan</th><th></th></tr></thead><tbody>
  <?php foreach ($rekap as $r): $s = $r['status'] ?: 'belum'; ?>
    <tr><td><b><?= e($r['nama']) ?></b><small class="muted"><?= e($r['jabatan']) ?></small></td><td><?= $r['jam_masuk'] ? substr($r['jam_masuk'], 0, 5) : '-' ?></td><td><?= $r['jam_pulang'] ? substr($r['jam_pulang'], 0, 5) : '-' ?></td>
    <td><span class="badge <?= ['hadir' => 'ok', 'izin' => 'info', 'sakit' => 'warn', 'alfa' => 'danger', 'belum' => 'muted'][$s] ?>"><?= $s === 'belum' ? 'Belum absen' : ucfirst($s) ?></span></td><td><?= e($r['keterangan']) ?></td>
    <td class="actions"><button class="btn sm" data-open="modalAbs" data-fill='<?= e(json_encode(['pegawai_id' => $r['pid'], 'nama' => $r['nama'], 'jam_masuk' => $r['jam_masuk'] ? substr($r['jam_masuk'], 0, 5) : '', 'jam_pulang' => $r['jam_pulang'] ? substr($r['jam_pulang'], 0, 5) : '', 'status' => $r['status'] ?: 'hadir', 'keterangan' => $r['keterangan']])) ?>'>Ubah</button></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<div class="modal" id="modalAbs" hidden><form method="post" class="modal-box small"><?= csrf_field() ?><input type="hidden" name="aksi" value="edit"><input type="hidden" name="pegawai_id" data-f="pegawai_id"><input type="hidden" name="tanggal" value="<?= e($tgl) ?>">
  <h2>Ubah absensi <span data-t="nama"></span></h2>
  <label>Status<select name="status" data-f="status"><option value="hadir">Hadir</option><option value="izin">Izin</option><option value="sakit">Sakit</option><option value="alfa">Alfa</option></select></label>
  <div class="row2"><label>Jam masuk<input type="time" name="jam_masuk" data-f="jam_masuk"></label><label>Jam pulang<input type="time" name="jam_pulang" data-f="jam_pulang"></label></div>
  <label>Keterangan<input name="keterangan" data-f="keterangan" maxlength="255"></label>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn primary">Simpan</button></div></form></div>
<?php endif; require __DIR__ . '/includes/footer.php'; ?>
