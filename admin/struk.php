<?php
require_once __DIR__ . '/../config/auth.php';
cek_login();
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT p.*, u.nama_lengkap AS kasir FROM pesanan p LEFT JOIN users u ON u.id=p.user_id WHERE p.id=?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { http_response_code(404); die('Pesanan tidak ditemukan.'); }
$d = db()->prepare('SELECT * FROM pesanan_detail WHERE pesanan_id=? ORDER BY id');
$d->execute([$id]);
$items = $d->fetchAll();
$metode = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'][$p['metode_bayar']];
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Struk <?= e($p['kode']) ?></title>
<style>
 body{font-family:'Courier New',monospace;background:#eef3f8;margin:0;padding:16px;color:#111}
 .struk{width:300px;margin:0 auto;background:#fff;padding:16px 14px;box-shadow:0 2px 12px rgba(0,0,0,.12);font-size:12.5px;line-height:1.45}
 h1{font-size:18px;text-align:center;margin:0}.c{text-align:center}.sm{font-size:11px;color:#555}
 hr{border:0;border-top:1px dashed #777;margin:8px 0}.r{display:flex;justify-content:space-between;gap:8px}
 .it{margin:4px 0}.tot{font-weight:bold;font-size:14px}
 .batal{border:2px solid #c00;color:#c00;text-align:center;font-weight:bold;padding:4px;margin:8px 0}
 .bar{text-align:center;margin-top:14px}button{font:inherit;padding:8px 16px;border-radius:8px;border:0;background:#0287ee;color:#fff;cursor:pointer}
 @media print{body{background:#fff;padding:0}.struk{box-shadow:none;width:100%}.bar{display:none}}
</style></head><body>
<div class="struk">
  <img src="<?= BASE_URL ?>assets/img/logo-512.png" alt="" width="64" height="64" style="display:block;margin:0 auto 6px"><h1>KOPI NUSA</h1>
  <div class="c sm"><?= e(setting('tagline')) ?><br><?= e(setting('alamat')) ?></div>
  <hr>
  <div class="r"><span>No</span><span><?= e($p['kode']) ?></span></div>
  <div class="r"><span>Tanggal</span><span><?= tgl_id($p['created_at'], true) ?></span></div>
  <div class="r"><span>Kasir</span><span><?= e($p['kasir'] ?? '-') ?></span></div>
  <?php if ($p['nama_pelanggan']): ?><div class="r"><span>Pelanggan</span><span><?= e($p['nama_pelanggan']) ?></span></div><?php endif; ?>
  <div class="r"><span><?= $p['tipe'] === 'dine_in' ? 'Makan di tempat' : 'Bawa pulang' ?></span><span><?= $p['meja'] ? 'Meja ' . e($p['meja']) : '' ?></span></div>
  <hr>
  <?php foreach ($items as $i): ?>
    <div class="it"><?= e($i['nama_menu']) ?><div class="r"><span><?= (int)$i['qty'] ?> x <?= number_format($i['harga'], 0, ',', '.') ?></span><span><?= number_format($i['subtotal'], 0, ',', '.') ?></span></div></div>
  <?php endforeach; ?>
  <hr>
  <div class="r"><span>Subtotal</span><span><?= number_format($p['subtotal'], 0, ',', '.') ?></span></div>
  <?php if ($p['diskon'] > 0): ?><div class="r"><span>Diskon</span><span>-<?= number_format($p['diskon'], 0, ',', '.') ?></span></div><?php endif; ?>
  <div class="r tot"><span>Total</span><span><?= number_format($p['total'], 0, ',', '.') ?></span></div>
  <div class="r"><span>Bayar (<?= $metode ?>)</span><span><?= number_format($p['bayar'], 0, ',', '.') ?></span></div>
  <div class="r"><span>Kembalian</span><span><?= number_format($p['kembalian'], 0, ',', '.') ?></span></div>
  <?php if ($p['status'] === 'batal'): ?><div class="batal">PESANAN DIBATALKAN</div><?php endif; ?>
  <hr>
  <div class="c sm">Terima kasih sudah mampir.<br>Seduhan Lokal, Rasa Istimewa</div>
  <div class="bar"><button onclick="window.print()">Cetak</button></div>
</div>
<?php if (!empty($_GET['print'])): ?><script>window.addEventListener('load',()=>setTimeout(()=>window.print(),300));</script><?php endif; ?>
</body></html>
