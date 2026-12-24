<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);
$pdo = db();
$one = fn($sql, $p = []) => (function () use ($pdo, $sql, $p) { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetch(PDO::FETCH_NUM); })();

[$omzetHari, $pesHari, $hppHari] = $one("SELECT COALESCE(SUM(total),0), COUNT(*), COALESCE(SUM(total_hpp),0) FROM pesanan WHERE status='selesai' AND DATE(created_at)=CURDATE()");
[$omzetBln, $pesBln, $hppBln] = $one("SELECT COALESCE(SUM(total),0), COUNT(*), COALESCE(SUM(total_hpp),0) FROM pesanan WHERE status='selesai' AND DATE_FORMAT(created_at,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')");
[$kemarin] = $one("SELECT COALESCE(SUM(total),0) FROM pesanan WHERE status='selesai' AND DATE(created_at)=CURDATE() - INTERVAL 1 DAY");
[$visitHari] = $one('SELECT COUNT(*) FROM pengunjung WHERE tanggal=CURDATE()');
[$visit7] = $one('SELECT COUNT(*) FROM pengunjung WHERE tanggal >= CURDATE() - INTERVAL 6 DAY');

$seri = [];
foreach ($pdo->query("SELECT DATE(created_at) d, SUM(total) t FROM pesanan WHERE status='selesai' AND created_at >= CURDATE() - INTERVAL 6 DAY GROUP BY d") as $r) $seri[$r['d']] = (float)$r['t'];
$labels = []; $vals = [];
for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $labels[] = date('d/m', strtotime($d)); $vals[] = $seri[$d] ?? 0; }

$terlaris = $pdo->query("SELECT d.nama_menu, SUM(d.qty) q, SUM(d.subtotal) t FROM pesanan_detail d JOIN pesanan p ON p.id=d.pesanan_id WHERE p.status='selesai' AND p.created_at >= CURDATE() - INTERVAL 29 DAY GROUP BY d.nama_menu ORDER BY q DESC LIMIT 6")->fetchAll();
$terbaru = $pdo->query("SELECT * FROM pesanan ORDER BY created_at DESC, id DESC LIMIT 6")->fetchAll();
$maxQ = max(1, ...array_map(fn($r) => (float)$r['q'], $terlaris ?: [['q' => 1]]));

$judul = 'Dashboard'; $aktif = 'dashboard';
$extra_js = '<script src="' . BASE_URL . 'assets/js/vendor/chart.umd.js"></script><script>
const css=getComputedStyle(document.documentElement);
new Chart(document.getElementById("chart7"),{type:"bar",data:{labels:' . json_encode($labels) . ',datasets:[{data:' . json_encode($vals) . ',backgroundColor:css.getPropertyValue("--blue").trim()||"#0287ee",borderRadius:6,maxBarThickness:38}]},
options:{plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>"Rp "+new Intl.NumberFormat("id-ID").format(c.raw)}}},scales:{y:{beginAtZero:true,ticks:{callback:v=>v>=1000?(v/1000)+"rb":v}},x:{grid:{display:false}}},maintainAspectRatio:false}});
</script>';
require __DIR__ . '/includes/header.php';
$selisih = $kemarin > 0 ? round(($omzetHari - $kemarin) / $kemarin * 100) : null;
?>
<div class="stats">
  <div class="stat"><span>Penjualan hari ini</span><b><?= rupiah($omzetHari) ?></b><small class="<?= $selisih !== null && $selisih < 0 ? 'neg' : 'pos' ?>"><?= $selisih === null ? 'Belum ada data kemarin' : ($selisih >= 0 ? '+' : '') . $selisih . '% dari kemarin' ?></small></div>
  <div class="stat"><span>Pesanan hari ini</span><b><?= angka($pesHari) ?></b><small>Laba kotor <?= rupiah($omzetHari - $hppHari) ?></small></div>
  <div class="stat"><span>Penjualan bulan ini</span><b><?= rupiah($omzetBln) ?></b><small><?= angka($pesBln) ?> pesanan, laba kotor <?= rupiah($omzetBln - $hppBln) ?></small></div>
  <div class="stat<?= $_lowN ? ' alert-stat' : '' ?>"><span>Bahan menipis</span><b><?= angka($_lowN) ?></b><small><?= $_lowN ? '<a href="bahan.php?filter=menipis">Lihat dan restock</a>' : 'Semua stok aman' ?></small></div>
</div>

<div class="grid2">
  <div class="card pad"><h2>Penjualan 7 hari terakhir</h2><div class="chart-box"><canvas id="chart7" aria-label="Grafik penjualan 7 hari"></canvas></div></div>
  <div class="card pad"><h2>Stok menipis</h2>
    <?php if (!$_low): ?><p class="muted">Tidak ada bahan yang menipis.</p><?php endif; ?>
    <ul class="plain">
      <?php foreach ($_low as $b): ?><li><div><b><?= e($b['nama']) ?></b><small class="muted">Minimum <?= angka($b['stok_minimum']) ?> <?= e($b['satuan']) ?></small></div><span class="badge <?= $b['stok'] <= 0 ? 'danger' : 'warn' ?>"><?= angka($b['stok']) ?> <?= e($b['satuan']) ?></span></li><?php endforeach; ?>
    </ul>
  </div>
</div>

<div class="grid2">
  <div class="card pad"><h2>Menu terlaris (30 hari)</h2>
    <?php if (!$terlaris): ?><p class="muted">Belum ada penjualan.</p><?php endif; ?>
    <?php foreach ($terlaris as $t): ?>
      <div class="bar-row"><div class="bar-label"><span><?= e($t['nama_menu']) ?></span><b><?= angka($t['q']) ?> terjual</b></div><div class="bar"><i style="width:<?= round($t['q'] / $maxQ * 100) ?>%"></i></div></div>
    <?php endforeach; ?>
  </div>
  <div class="card pad"><h2>Pesanan terbaru</h2>
    <?php if (!$terbaru): ?><p class="muted">Belum ada pesanan.</p><?php endif; ?>
    <ul class="plain">
      <?php foreach ($terbaru as $p): ?><li><div><b><?= e($p['kode']) ?></b><small class="muted"><?= tgl_id($p['created_at'], true) ?></small></div><span><?= rupiah($p['total']) ?> <?= $p['status'] === 'batal' ? '<span class="badge danger">Batal</span>' : '' ?></span></li><?php endforeach; ?>
    </ul>
    <a class="more" href="pesanan.php">Lihat semua pesanan</a>
  </div>
</div>
<p class="muted small">Pengunjung website: <?= angka($visitHari) ?> hari ini, <?= angka($visit7) ?> dalam 7 hari terakhir.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
