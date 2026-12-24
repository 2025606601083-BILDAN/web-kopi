<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);
$dari = $_GET['dari'] ?? date('Y-m-01'); $sampai = $_GET['sampai'] ?? date('Y-m-d');
$pdo = db();
$q = function ($sql, $p) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchAll(); };
$P = [$dari, $sampai];

$sum = $q("SELECT COUNT(*) n, COALESCE(SUM(total),0) omzet, COALESCE(SUM(total_hpp),0) hpp, COALESCE(SUM(diskon),0) diskon FROM pesanan WHERE status='selesai' AND DATE(created_at) BETWEEN ? AND ?", $P)[0];
$biaya = (float)$q("SELECT COALESCE(SUM(jumlah),0) t FROM keuangan WHERE jenis='pengeluaran' AND kategori NOT IN ('Pembatalan Penjualan','Belanja Bahan') AND tanggal BETWEEN ? AND ?", $P)[0]['t'];
$belanja = (float)$q("SELECT COALESCE(SUM(jumlah),0) t FROM keuangan WHERE jenis='pengeluaran' AND kategori='Belanja Bahan' AND tanggal BETWEEN ? AND ?", $P)[0]['t'];
$perHari = $q("SELECT DATE(created_at) d, COUNT(*) n, SUM(total) omzet, SUM(total_hpp) hpp FROM pesanan WHERE status='selesai' AND DATE(created_at) BETWEEN ? AND ? GROUP BY d ORDER BY d", $P);
$perMenu = $q("SELECT d.nama_menu, SUM(d.qty) q, SUM(d.subtotal) t, SUM(d.hpp*d.qty) h FROM pesanan_detail d JOIN pesanan p ON p.id=d.pesanan_id WHERE p.status='selesai' AND DATE(p.created_at) BETWEEN ? AND ? GROUP BY d.nama_menu ORDER BY q DESC", $P);
$perBayar = $q("SELECT metode_bayar m, COUNT(*) n, SUM(total) t FROM pesanan WHERE status='selesai' AND DATE(created_at) BETWEEN ? AND ? GROUP BY m", $P);
$laba = $sum['omzet'] - $sum['hpp']; $labaBersih = $laba - $biaya;

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="laporan-' . $dari . '_' . $sampai . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Laporan Kopi Nusa', $dari, $sampai]); fputcsv($o, []);
    fputcsv($o, ['Ringkasan']); fputcsv($o, ['Pesanan', $sum['n']]); fputcsv($o, ['Omzet', $sum['omzet']]); fputcsv($o, ['HPP', $sum['hpp']]); fputcsv($o, ['Laba kotor', $laba]); fputcsv($o, ['Biaya operasional', $biaya]); fputcsv($o, ['Laba bersih (estimasi)', $labaBersih]); fputcsv($o, []);
    fputcsv($o, ['Tanggal', 'Pesanan', 'Omzet', 'HPP', 'Laba kotor']); foreach ($perHari as $r) fputcsv($o, [$r['d'], $r['n'], $r['omzet'], $r['hpp'], $r['omzet'] - $r['hpp']]); fputcsv($o, []);
    fputcsv($o, ['Menu', 'Terjual', 'Penjualan', 'Laba kotor']); foreach ($perMenu as $r) fputcsv($o, [$r['nama_menu'], $r['q'], $r['t'], $r['t'] - $r['h']]);
    exit;
}
$judul = 'Laporan'; $aktif = 'laporan';
$extra_js = '<script src="' . BASE_URL . 'assets/js/vendor/chart.umd.js"></script><script>
new Chart(document.getElementById("chartHari"),{type:"line",data:{labels:' . json_encode(array_map(fn($r) => date('d/m', strtotime($r['d'])), $perHari)) . ',datasets:[{data:' . json_encode(array_map(fn($r) => (float)$r['omzet'], $perHari)) . ',borderColor:"#0287ee",backgroundColor:"rgba(2,135,238,.12)",fill:true,tension:.3,pointRadius:3}]},
options:{plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>"Rp "+new Intl.NumberFormat("id-ID").format(c.raw)}}},scales:{y:{beginAtZero:true,ticks:{callback:v=>v>=1000?(v/1000)+"rb":v}},x:{grid:{display:false}}},maintainAspectRatio:false}});</script>';
require __DIR__ . '/includes/header.php';
?>
<form class="filters card no-print" method="get">
  <label>Dari<input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label>Sampai<input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
  <button class="btn primary">Tampilkan</button>
  <span class="spacer"></span>
  <a class="btn" href="?dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>&export=1">Unduh CSV</a>
  <button type="button" class="btn" onclick="window.print()">Cetak</button>
</form>
<p class="print-only">Laporan Kopi Nusa, <?= tgl_id($dari) ?> sampai <?= tgl_id($sampai) ?></p>
<div class="stats">
  <div class="stat"><span>Omzet</span><b><?= rupiah($sum['omzet']) ?></b><small><?= angka($sum['n']) ?> pesanan, rata-rata <?= rupiah($sum['n'] ? $sum['omzet'] / $sum['n'] : 0) ?></small></div>
  <div class="stat"><span>Laba kotor</span><b><?= rupiah($laba) ?></b><small>Omzet dikurangi HPP <?= rupiah($sum['hpp']) ?></small></div>
  <div class="stat"><span>Biaya operasional</span><b><?= rupiah($biaya) ?></b><small>Gaji, sewa, dan lainnya</small></div>
  <div class="stat"><span>Laba bersih (estimasi)</span><b class="<?= $labaBersih < 0 ? 'neg' : 'pos' ?>"><?= rupiah($labaBersih) ?></b><small>Belanja bahan <?= rupiah($belanja) ?> sudah masuk HPP</small></div>
</div>
<div class="card pad"><h2>Omzet harian</h2><div class="chart-box"><canvas id="chartHari" aria-label="Grafik omzet harian"></canvas></div></div>
<div class="grid2">
  <div class="card pad"><h2>Penjualan per menu</h2>
    <div class="table-wrap"><table class="tbl compact"><thead><tr><th>Menu</th><th class="num">Terjual</th><th class="num">Penjualan</th><th class="num">Laba kotor</th></tr></thead><tbody>
    <?php if (!$perMenu): ?><tr><td colspan="4" class="empty">Belum ada penjualan.</td></tr><?php endif; ?>
    <?php foreach ($perMenu as $r): ?><tr><td><?= e($r['nama_menu']) ?></td><td class="num"><?= angka($r['q']) ?></td><td class="num"><?= rupiah($r['t']) ?></td><td class="num"><?= rupiah($r['t'] - $r['h']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
  <div>
    <div class="card pad"><h2>Metode pembayaran</h2><table class="tbl compact"><thead><tr><th>Metode</th><th class="num">Pesanan</th><th class="num">Nilai</th></tr></thead><tbody>
      <?php foreach ($perBayar as $r): ?><tr><td><?= ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'][$r['m']] ?></td><td class="num"><?= angka($r['n']) ?></td><td class="num"><?= rupiah($r['t']) ?></td></tr><?php endforeach; ?>
      <?php if (!$perBayar): ?><tr><td colspan="3" class="empty">Belum ada data.</td></tr><?php endif; ?></tbody></table></div>
    <div class="card pad"><h2>Rekap harian</h2><div class="table-wrap short"><table class="tbl compact"><thead><tr><th>Tanggal</th><th class="num">Pesanan</th><th class="num">Omzet</th></tr></thead><tbody>
      <?php foreach (array_reverse($perHari) as $r): ?><tr><td><?= tgl_id($r['d']) ?></td><td class="num"><?= angka($r['n']) ?></td><td class="num"><?= rupiah($r['omzet']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
