<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);
const KAT_MASUK = ['Modal Usaha', 'Pemasukan Lain'];
const KAT_KELUAR = ['Belanja Bahan', 'Gaji', 'Sewa & Listrik', 'Peralatan', 'Promosi', 'Operasional Lain'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['aksi'] ?? '') === 'tambah') {
        $jenis = $_POST['jenis'] === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
        $jml = (int)$_POST['jumlah']; $kat = trim($_POST['kategori']) ?: 'Lainnya'; $tgl = $_POST['tanggal'] ?: date('Y-m-d');
        if ($jml > 0) {
            db()->prepare('INSERT INTO keuangan (tanggal,jenis,kategori,jumlah,keterangan,user_id) VALUES (?,?,?,?,?,?)')->execute([$tgl, $jenis, mb_substr($kat, 0, 60), $jml, mb_substr(trim($_POST['keterangan']), 0, 255) ?: null, uid()]);
            log_aktivitas(uid(), 'Catat keuangan', $jenis . ' ' . rupiah($jml) . ' - ' . $kat);
            flash('success', 'Catatan ' . $jenis . ' tersimpan.');
        } else flash('danger', 'Jumlah harus lebih dari nol.');
    } elseif (($_POST['aksi'] ?? '') === 'hapus') {
        db()->prepare('DELETE FROM keuangan WHERE id=? AND referensi IS NULL')->execute([(int)$_POST['id']]);
        flash('success', 'Catatan dihapus.');
    }
    redirect('keuangan.php?bulan=' . urlencode($_POST['bulan'] ?? date('Y-m')));
}

$bulan = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$st = db()->prepare('SELECT k.*, u.nama_lengkap FROM keuangan k LEFT JOIN users u ON u.id=k.user_id WHERE DATE_FORMAT(k.tanggal,"%Y-%m")=? ORDER BY k.tanggal DESC, k.id DESC');
$st->execute([$bulan]); $rows = $st->fetchAll();
$masuk = 0; $keluar = 0;
foreach ($rows as $r) {
    if ($r['jenis'] === 'pemasukan') $masuk += $r['jumlah'];
    elseif ($r['kategori'] === 'Pembatalan Penjualan') $masuk -= $r['jumlah'];
    else $keluar += $r['jumlah'];
}
$st = db()->prepare('SELECT COALESCE(SUM(CASE WHEN jenis="pemasukan" THEN jumlah WHEN kategori="Pembatalan Penjualan" THEN -jumlah ELSE -jumlah END),0) FROM keuangan WHERE DATE_FORMAT(tanggal,"%Y-%m") < ?');
$st->execute([$bulan]); $saldoAwal = (float)$st->fetchColumn();

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="keuangan-' . $bulan . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, ['Tanggal', 'Jenis', 'Kategori', 'Keterangan', 'Referensi', 'Jumlah']);
    foreach ($rows as $r) fputcsv($o, [$r['tanggal'], $r['jenis'], $r['kategori'], $r['keterangan'], $r['referensi'], $r['jumlah']]);
    exit;
}
$judul = 'Pencatatan keuangan'; $aktif = 'keuangan';
require __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
  <form method="get" class="inline-form"><label class="inline">Bulan <input type="month" name="bulan" value="<?= e($bulan) ?>" onchange="this.form.submit()"></label></form>
  <span class="spacer"></span>
  <a class="btn" href="?bulan=<?= e($bulan) ?>&export=1">Unduh CSV</a>
  <button class="btn primary" data-open="modalKeu">Catat transaksi</button>
</div>
<div class="stats">
  <div class="stat"><span>Saldo awal bulan</span><b><?= rupiah($saldoAwal) ?></b></div>
  <div class="stat"><span>Pemasukan</span><b class="pos"><?= rupiah($masuk) ?></b><small>Penjualan tercatat otomatis</small></div>
  <div class="stat"><span>Pengeluaran</span><b class="neg"><?= rupiah($keluar) ?></b></div>
  <div class="stat"><span>Saldo akhir</span><b><?= rupiah($saldoAwal + $masuk - $keluar) ?></b><small>Selisih bulan ini <?= rupiah($masuk - $keluar) ?></small></div>
</div>
<div class="card"><div class="table-wrap"><table class="tbl">
  <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Referensi</th><th class="num">Jumlah</th><th></th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada catatan pada bulan ini.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): $plus = $r['jenis'] === 'pemasukan'; ?>
    <tr><td><?= tgl_id($r['tanggal']) ?></td><td><span class="badge <?= $plus ? 'ok' : ($r['kategori'] === 'Pembatalan Penjualan' ? 'muted' : 'warn') ?>"><?= e($r['kategori']) ?></span></td>
    <td><?= e($r['keterangan']) ?></td><td><?= e($r['referensi']) ?></td>
    <td class="num <?= $plus ? 'pos' : 'neg' ?>"><?= $plus ? '+' : '-' ?><?= rupiah($r['jumlah']) ?></td>
    <td class="actions"><?php if (!$r['referensi']): ?><form method="post" class="inline" data-confirm="Hapus catatan ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="bulan" value="<?= e($bulan) ?>"><button class="btn sm danger-o">Hapus</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>

<div class="modal" id="modalKeu" hidden><form method="post" class="modal-box small"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah"><input type="hidden" name="bulan" value="<?= e($bulan) ?>">
  <h2>Catat transaksi</h2>
  <div class="seg" id="segJenis"><button type="button" class="active" data-v="pengeluaran">Pengeluaran</button><button type="button" data-v="pemasukan">Pemasukan</button></div>
  <input type="hidden" name="jenis" id="inJenis" value="pengeluaran">
  <label>Kategori<input name="kategori" id="inKat" list="listKat" required maxlength="60"><datalist id="listKat"></datalist></label>
  <div class="row2"><label>Jumlah (Rp)<input type="number" name="jumlah" min="1" required></label><label>Tanggal<input type="date" name="tanggal" value="<?= date('Y-m-d') ?>"></label></div>
  <label>Keterangan<input name="keterangan" maxlength="255"></label>
  <p class="muted small">Penjualan dan restock bahan sudah tercatat otomatis. Pakai form ini untuk biaya lain seperti gaji, sewa, atau modal.</p>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn primary">Simpan</button></div></form></div>
<?php
$extra_js = '<script>(function(){const K={pengeluaran:' . json_encode(KAT_KELUAR) . ',pemasukan:' . json_encode(KAT_MASUK) . '};
const seg=document.getElementById("segJenis"),inJ=document.getElementById("inJenis"),dl=document.getElementById("listKat"),inK=document.getElementById("inKat");
function setJ(v){inJ.value=v;dl.innerHTML=K[v].map(x=>"<option value=\""+x+"\">").join("");inK.value=K[v][0];seg.querySelectorAll("button").forEach(b=>b.classList.toggle("active",b.dataset.v===v));}
seg.addEventListener("click",e=>{const b=e.target.closest("button");if(b)setJ(b.dataset.v)});setJ("pengeluaran");})();</script>';
require __DIR__ . '/includes/footer.php'; ?>
