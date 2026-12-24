<?php
require_once __DIR__ . '/../config/auth.php';
cek_login();

/* Batalkan pesanan: stok bahan dikembalikan, keuangan dikoreksi (khusus admin) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'batal') {
    csrf_verify(); cek_role(['superadmin', 'admin']);
    $pdo = db(); $pid = (int)$_POST['id'];
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM pesanan WHERE id=? FOR UPDATE'); $st->execute([$pid]); $p = $st->fetch();
        if (!$p || $p['status'] !== 'selesai') throw new RuntimeException('Pesanan tidak ditemukan atau sudah dibatalkan.');
        $pdo->prepare("UPDATE pesanan SET status='batal' WHERE id=?")->execute([$pid]);
        $st = $pdo->prepare('SELECT r.bahan_id, SUM(r.jumlah * d.qty) AS jml FROM pesanan_detail d JOIN resep r ON r.menu_id=d.menu_id WHERE d.pesanan_id=? GROUP BY r.bahan_id');
        $st->execute([$pid]);
        foreach ($st->fetchAll() as $r) {
            $pdo->prepare('UPDATE bahan SET stok = stok + ? WHERE id=?')->execute([$r['jml'], $r['bahan_id']]);
            $akhir = $pdo->query('SELECT stok FROM bahan WHERE id=' . (int)$r['bahan_id'])->fetchColumn();
            $pdo->prepare("INSERT INTO mutasi_stok (bahan_id,jenis,jumlah,stok_akhir,referensi,keterangan,user_id) VALUES (?,'batal',?,?,?,?,?)")
                ->execute([$r['bahan_id'], $r['jml'], $akhir, $p['kode'], 'Pesanan dibatalkan', uid()]);
        }
        $pdo->prepare("INSERT INTO keuangan (tanggal,jenis,kategori,jumlah,keterangan,referensi,user_id) VALUES (CURDATE(),'pengeluaran','Pembatalan Penjualan',?,?,?,?)")
            ->execute([$p['total'], 'Koreksi pesanan batal', $p['kode'], uid()]);
        log_aktivitas(uid(), 'Batal pesanan', $p['kode']);
        $pdo->commit();
        flash('success', 'Pesanan ' . $p['kode'] . ' dibatalkan. Stok dikembalikan dan keuangan dikoreksi.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Gagal membatalkan pesanan.');
    }
    redirect('pesanan.php?' . http_build_query(array_intersect_key($_GET, array_flip(['dari', 'sampai', 'status', 'metode', 'q', 'hal']))));
}

$dari   = $_GET['dari']   ?? date('Y-m-d', strtotime('-29 days'));
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$status = $_GET['status'] ?? '';
$metode = $_GET['metode'] ?? '';
$q      = trim($_GET['q'] ?? '');
$where = ['DATE(p.created_at) BETWEEN ? AND ?']; $par = [$dari, $sampai];
if (in_array($status, ['selesai', 'batal'], true)) { $where[] = 'p.status=?'; $par[] = $status; }
if (in_array($metode, ['tunai', 'qris', 'transfer'], true)) { $where[] = 'p.metode_bayar=?'; $par[] = $metode; }
if ($q !== '') { $where[] = '(p.kode LIKE ? OR p.nama_pelanggan LIKE ?)'; $par[] = "%$q%"; $par[] = "%$q%"; }
$W = implode(' AND ', $where);

$st = db()->prepare("SELECT COUNT(*), COALESCE(SUM(CASE WHEN p.status='selesai' THEN p.total END),0), SUM(p.status='batal') FROM pesanan p WHERE $W");
$st->execute($par); [$jml, $omzet, $nBatal] = array_map('floatval', $st->fetch(PDO::FETCH_NUM));

$per = 40; $hal = max(1, (int)($_GET['hal'] ?? 1)); $off = ($hal - 1) * $per;
$st = db()->prepare("SELECT p.*, u.nama_lengkap AS kasir FROM pesanan p LEFT JOIN users u ON u.id=p.user_id WHERE $W ORDER BY p.created_at DESC, p.id DESC LIMIT $per OFFSET $off");
$st->execute($par); $rows = $st->fetchAll();
$detail = [];
if ($rows) {
    $ids = array_column($rows, 'id');
    $d = db()->query('SELECT * FROM pesanan_detail WHERE pesanan_id IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY id');
    foreach ($d as $r) $detail[$r['pesanan_id']][] = $r;
}
$pages = max(1, (int)ceil($jml / $per));
$qs = fn($h) => '?' . http_build_query(array_merge(array_filter(['dari' => $dari, 'sampai' => $sampai, 'status' => $status, 'metode' => $metode, 'q' => $q]), ['hal' => $h]));

$judul = 'Riwayat pesanan'; $aktif = 'pesanan';
require __DIR__ . '/includes/header.php';
?>
<form class="filters card" method="get">
  <label>Dari<input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label>Sampai<input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
  <label>Status<select name="status"><option value="">Semua</option><option value="selesai"<?= $status === 'selesai' ? ' selected' : '' ?>>Selesai</option><option value="batal"<?= $status === 'batal' ? ' selected' : '' ?>>Batal</option></select></label>
  <label>Pembayaran<select name="metode"><option value="">Semua</option><?php foreach (['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'] as $k => $v): ?><option value="<?= $k ?>"<?= $metode === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
  <label class="grow">Cari<input name="q" value="<?= e($q) ?>" placeholder="Nomor pesanan atau nama pelanggan"></label>
  <button class="btn primary">Terapkan</button>
</form>

<div class="stats three">
  <div class="stat"><span>Jumlah pesanan</span><b><?= angka($jml) ?></b></div>
  <div class="stat"><span>Omzet (tidak termasuk batal)</span><b><?= rupiah($omzet) ?></b></div>
  <div class="stat"><span>Pesanan batal</span><b><?= angka($nBatal) ?></b></div>
</div>

<div class="card">
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>No. pesanan</th><th>Waktu</th><th>Pelanggan</th><th>Pembayaran</th><th class="num">Total</th><th>Kasir</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">Belum ada pesanan pada rentang ini.</td></tr><?php endif; ?>
    <?php foreach ($rows as $p): ?>
      <tr>
        <td><b><?= e($p['kode']) ?></b></td>
        <td><?= tgl_id($p['created_at'], true) ?></td>
        <td><?= e($p['nama_pelanggan'] ?: '-') ?><?= $p['meja'] ? ' <small class="muted">Meja ' . e($p['meja']) . '</small>' : '' ?></td>
        <td><?= ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'][$p['metode_bayar']] ?></td>
        <td class="num"><?= rupiah($p['total']) ?></td>
        <td><?= e($p['kasir'] ?? '-') ?></td>
        <td><span class="badge <?= $p['status'] === 'selesai' ? 'ok' : 'danger' ?>"><?= $p['status'] === 'selesai' ? 'Selesai' : 'Batal' ?></span></td>
        <td class="actions">
          <button class="btn sm" data-toggle-row="d<?= $p['id'] ?>">Rincian</button>
          <a class="btn sm" href="struk.php?id=<?= $p['id'] ?>" target="_blank" rel="noopener">Struk</a>
          <?php if (is_admin() && $p['status'] === 'selesai'): ?>
          <form method="post" class="inline" data-confirm="Batalkan pesanan <?= e($p['kode']) ?>? Stok akan dikembalikan.">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn sm danger-o">Batalkan</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <tr class="subrow" id="d<?= $p['id'] ?>" hidden><td colspan="8">
        <ul class="items">
          <?php foreach ($detail[$p['id']] ?? [] as $i): ?><li><span><?= (int)$i['qty'] ?> x <?= e($i['nama_menu']) ?></span><span><?= rupiah($i['subtotal']) ?></span></li><?php endforeach; ?>
          <?php if ($p['diskon'] > 0): ?><li><span>Diskon</span><span>-<?= rupiah($p['diskon']) ?></span></li><?php endif; ?>
        </ul>
        <?php if ($p['catatan']): ?><p class="muted">Catatan: <?= e($p['catatan']) ?></p><?php endif; ?>
      </td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php if ($hal > 1): ?><a class="btn sm" href="<?= $qs($hal - 1) ?>">Sebelumnya</a><?php endif; ?>
    <span>Halaman <?= $hal ?> dari <?= $pages ?></span>
    <?php if ($hal < $pages): ?><a class="btn sm" href="<?= $qs($hal + 1) ?>">Berikutnya</a><?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
