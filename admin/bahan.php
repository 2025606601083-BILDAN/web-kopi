<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);

function hitung_ulang_hpp(int $bahanId): void {
    db()->prepare('UPDATE menu m SET m.hpp = ROUND((SELECT COALESCE(SUM(r.jumlah * b.harga_satuan),0) FROM resep r JOIN bahan b ON b.id=r.bahan_id WHERE r.menu_id=m.id)) WHERE m.id IN (SELECT menu_id FROM resep WHERE bahan_id=?)')->execute([$bahanId]);
}
function num($v): float { return (float)str_replace(',', '.', (string)$v); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $pdo = db(); $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($aksi === 'simpan') {
            $kode = strtoupper(trim($_POST['kode'])); $nama = trim($_POST['nama']); $sat = trim($_POST['satuan']) ?: 'pcs';
            $min = max(0, num($_POST['stok_minimum'])); $harga = max(0, num($_POST['harga_satuan']));
            if ($kode === '' || $nama === '') throw new RuntimeException('Kode dan nama bahan wajib diisi.');
            $dup = $pdo->prepare('SELECT id FROM bahan WHERE kode=? AND id<>?'); $dup->execute([$kode, $id]);
            if ($dup->fetch()) throw new RuntimeException('Kode bahan sudah dipakai.');
            if ($id) {
                $pdo->prepare('UPDATE bahan SET kode=?,nama=?,satuan=?,stok_minimum=?,harga_satuan=? WHERE id=?')->execute([$kode, $nama, $sat, $min, $harga, $id]);
                hitung_ulang_hpp($id);
            } else {
                $stok = max(0, num($_POST['stok'] ?? 0));
                $pdo->prepare('INSERT INTO bahan (kode,nama,satuan,stok,stok_minimum,harga_satuan) VALUES (?,?,?,?,?,?)')->execute([$kode, $nama, $sat, $stok, $min, $harga]);
                $nid = (int)$pdo->lastInsertId();
                if ($stok > 0) $pdo->prepare("INSERT INTO mutasi_stok (bahan_id,jenis,jumlah,stok_akhir,keterangan,user_id) VALUES (?,'masuk',?,?,'Stok awal',?)")->execute([$nid, $stok, $stok, uid()]);
            }
            log_aktivitas(uid(), 'Simpan bahan', $nama); flash('success', 'Bahan "' . $nama . '" disimpan.');
        } elseif ($aksi === 'restock') {
            $jml = num($_POST['jumlah']); $total = max(0, (int)$_POST['total_harga']);
            if ($jml <= 0) throw new RuntimeException('Jumlah restock harus lebih dari nol.');
            $pdo->beginTransaction();
            $b = $pdo->prepare('SELECT * FROM bahan WHERE id=? FOR UPDATE'); $b->execute([$id]); $b = $b->fetch();
            if (!$b) throw new RuntimeException('Bahan tidak ditemukan.');
            $akhir = $b['stok'] + $jml;
            $pdo->prepare('UPDATE bahan SET stok=? WHERE id=?')->execute([$akhir, $id]);
            $pdo->prepare("INSERT INTO mutasi_stok (bahan_id,jenis,jumlah,stok_akhir,keterangan,user_id) VALUES (?,'masuk',?,?,?,?)")->execute([$id, $jml, $akhir, trim($_POST['catatan'] ?? '') ?: 'Restock', uid()]);
            if ($total > 0 && isset($_POST['catat_keuangan']))
                $pdo->prepare("INSERT INTO keuangan (tanggal,jenis,kategori,jumlah,keterangan,user_id) VALUES (CURDATE(),'pengeluaran','Belanja Bahan',?,?,?)")->execute([$total, 'Restock ' . $b['nama'] . ' (' . angka($jml) . ' ' . $b['satuan'] . ')', uid()]);
            if ($total > 0 && isset($_POST['update_harga'])) {
                $pdo->prepare('UPDATE bahan SET harga_satuan=? WHERE id=?')->execute([round($total / $jml, 2), $id]); hitung_ulang_hpp($id);
            }
            log_aktivitas(uid(), 'Restock bahan', $b['nama'] . ' +' . angka($jml));
            $pdo->commit(); flash('success', 'Stok ' . $b['nama'] . ' bertambah ' . angka($jml) . ' ' . $b['satuan'] . '.');
        } elseif ($aksi === 'sesuaikan') {
            $baru = max(0, num($_POST['stok_baru']));
            $pdo->beginTransaction();
            $b = $pdo->prepare('SELECT * FROM bahan WHERE id=? FOR UPDATE'); $b->execute([$id]); $b = $b->fetch();
            if (!$b) throw new RuntimeException('Bahan tidak ditemukan.');
            $pdo->prepare('UPDATE bahan SET stok=? WHERE id=?')->execute([$baru, $id]);
            $pdo->prepare("INSERT INTO mutasi_stok (bahan_id,jenis,jumlah,stok_akhir,keterangan,user_id) VALUES (?,'penyesuaian',?,?,?,?)")->execute([$id, $baru - $b['stok'], $baru, trim($_POST['catatan'] ?? '') ?: 'Stok opname', uid()]);
            log_aktivitas(uid(), 'Penyesuaian stok', $b['nama'] . ': ' . angka($b['stok']) . ' -> ' . angka($baru));
            $pdo->commit(); flash('success', 'Stok ' . $b['nama'] . ' disesuaikan menjadi ' . angka($baru) . ' ' . $b['satuan'] . '.');
        } elseif ($aksi === 'hapus') {
            $b = $pdo->prepare('SELECT nama FROM bahan WHERE id=?'); $b->execute([$id]); $nm = $b->fetchColumn();
            if ($nm) { $pdo->prepare('DELETE FROM bahan WHERE id=?')->execute([$id]); log_aktivitas(uid(), 'Hapus bahan', $nm); flash('success', 'Bahan "' . $nm . '" dihapus beserta bagian resepnya.'); }
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Perubahan gagal disimpan.');
    }
    redirect('bahan.php' . (isset($_GET['filter']) ? '?filter=' . urlencode($_GET['filter']) : ''));
}

$filter = $_GET['filter'] ?? '';
$bahan = db()->query('SELECT * FROM bahan' . ($filter === 'menipis' ? ' WHERE stok <= stok_minimum' : '') . ' ORDER BY (stok <= stok_minimum) DESC, nama')->fetchAll();
$mutasi = db()->query('SELECT s.*, b.nama, b.satuan, u.nama_lengkap FROM mutasi_stok s JOIN bahan b ON b.id=s.bahan_id LEFT JOIN users u ON u.id=s.user_id ORDER BY s.id DESC LIMIT 30')->fetchAll();
$nilai = array_sum(array_map(fn($b) => $b['stok'] * $b['harga_satuan'], $bahan));
$judul = 'Stok bahan'; $aktif = 'bahan';
require __DIR__ . '/includes/header.php';
?>
<?php if ($_lowN): ?><div class="alert warning"><b><?= $_lowN ?> bahan hampir habis.</b> Segera belanja agar menu tidak kehabisan bahan. <a href="?filter=menipis">Tampilkan hanya yang menipis</a></div><?php endif; ?>
<div class="toolbar">
  <input type="search" id="cari" data-filter="tblBahan" placeholder="Cari bahan..." aria-label="Cari bahan">
  <a class="btn<?= $filter === '' ? ' active' : '' ?>" href="bahan.php">Semua</a>
  <a class="btn<?= $filter === 'menipis' ? ' active' : '' ?>" href="?filter=menipis">Menipis</a>
  <button class="btn primary" data-open="modalBahan" data-reset>Tambah bahan</button>
</div>
<div class="card"><div class="table-wrap">
<table class="tbl" id="tblBahan">
  <thead><tr><th>Bahan</th><th class="num">Stok</th><th class="num">Minimum</th><th class="num">Harga satuan</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php if (!$bahan): ?><tr><td colspan="6" class="empty">Tidak ada bahan.</td></tr><?php endif; ?>
  <?php foreach ($bahan as $b): $habis = $b['stok'] <= 0; $tipis = $b['stok'] <= $b['stok_minimum']; $j = e(json_encode($b)); ?>
    <tr>
      <td><b><?= e($b['nama']) ?></b><small class="muted"><?= e($b['kode']) ?></small></td>
      <td class="num"><b><?= angka($b['stok']) ?></b> <?= e($b['satuan']) ?></td>
      <td class="num"><?= angka($b['stok_minimum']) ?></td>
      <td class="num"><?= rupiah($b['harga_satuan']) ?> / <?= e($b['satuan']) ?></td>
      <td><span class="badge <?= $habis ? 'danger' : ($tipis ? 'warn' : 'ok') ?>"><?= $habis ? 'Habis' : ($tipis ? 'Menipis' : 'Aman') ?></span></td>
      <td class="actions">
        <button class="btn sm primary-o" data-open="modalRestock" data-fill='<?= $j ?>'>Restock</button>
        <button class="btn sm" data-open="modalSesuai" data-fill='<?= $j ?>'>Sesuaikan</button>
        <button class="btn sm" data-open="modalBahan" data-fill='<?= $j ?>'>Ubah</button>
        <form method="post" class="inline" data-confirm="Hapus bahan <?= e($b['nama']) ?>? Bahan ini juga dilepas dari resep menu."><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn sm danger-o">Hapus</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<div class="card-foot">Nilai persediaan yang tampil: <b><?= rupiah($nilai) ?></b></div></div>

<h2 class="sec-title">Riwayat stok terbaru</h2>
<div class="card"><div class="table-wrap"><table class="tbl">
  <thead><tr><th>Waktu</th><th>Bahan</th><th>Jenis</th><th class="num">Jumlah</th><th class="num">Stok akhir</th><th>Keterangan</th></tr></thead>
  <tbody>
  <?php if (!$mutasi): ?><tr><td colspan="6" class="empty">Belum ada pergerakan stok.</td></tr><?php endif; ?>
  <?php foreach ($mutasi as $s): $plus = in_array($s['jenis'], ['masuk', 'batal'], true) || ($s['jenis'] === 'penyesuaian' && $s['jumlah'] > 0); ?>
    <tr><td><?= tgl_id($s['created_at'], true) ?></td><td><?= e($s['nama']) ?></td>
    <td><span class="badge <?= ['masuk' => 'ok', 'keluar' => 'info', 'batal' => 'muted', 'penyesuaian' => 'warn'][$s['jenis']] ?>"><?= ['masuk' => 'Masuk', 'keluar' => 'Terpakai', 'batal' => 'Pembatalan', 'penyesuaian' => 'Penyesuaian'][$s['jenis']] ?></span></td>
    <td class="num <?= $plus ? 'pos' : 'neg' ?>"><?= $plus ? '+' : '-' ?><?= angka(abs($s['jumlah'])) ?> <?= e($s['satuan']) ?></td>
    <td class="num"><?= angka($s['stok_akhir']) ?></td><td><?= e(trim(($s['referensi'] ? $s['referensi'] . ' - ' : '') . $s['keterangan'], ' -')) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>

<div class="modal" id="modalBahan" hidden><form method="post" class="modal-box"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" data-f="id">
  <h2 data-title="Tambah bahan|Ubah bahan">Tambah bahan</h2>
  <div class="row2"><label>Kode<input name="kode" data-f="kode" required maxlength="20"></label><label>Satuan<input name="satuan" data-f="satuan" required maxlength="20" placeholder="gram, ml, pcs"></label></div>
  <label>Nama bahan<input name="nama" data-f="nama" required maxlength="120"></label>
  <div class="row2"><label data-new-only>Stok awal<input type="number" name="stok" step="0.01" min="0" value="0"></label><label>Stok minimum<input type="number" name="stok_minimum" data-f="stok_minimum" step="0.01" min="0" required></label></div>
  <label>Harga per satuan (Rp)<input type="number" name="harga_satuan" data-f="harga_satuan" step="0.01" min="0" required></label>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn primary">Simpan</button></div></form></div>

<div class="modal" id="modalRestock" hidden><form method="post" class="modal-box small"><?= csrf_field() ?><input type="hidden" name="aksi" value="restock"><input type="hidden" name="id" data-f="id">
  <h2>Restock <span data-t="nama"></span></h2>
  <label>Jumlah masuk (<span data-t="satuan"></span>)<input type="number" name="jumlah" step="0.01" min="0.01" required></label>
  <label>Total harga beli (Rp)<input type="number" name="total_harga" min="0" step="100" value="0"></label>
  <label class="check"><input type="checkbox" name="catat_keuangan" checked> Catat sebagai pengeluaran belanja bahan</label>
  <label class="check"><input type="checkbox" name="update_harga"> Perbarui harga satuan dan HPP menu dari pembelian ini</label>
  <label>Catatan<input name="catatan" maxlength="200" placeholder="Misal: beli di toko X"></label>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn primary">Tambah stok</button></div></form></div>

<div class="modal" id="modalSesuai" hidden><form method="post" class="modal-box small"><?= csrf_field() ?><input type="hidden" name="aksi" value="sesuaikan"><input type="hidden" name="id" data-f="id">
  <h2>Sesuaikan stok <span data-t="nama"></span></h2><p class="muted">Pakai ini setelah menghitung stok fisik (stok opname). Stok sistem saat ini: <b data-t="stok"></b> <span data-t="satuan"></span>.</p>
  <label>Stok sebenarnya<input type="number" name="stok_baru" step="0.01" min="0" required></label>
  <label>Alasan<input name="catatan" maxlength="200" placeholder="Misal: tumpah, rusak, hitung ulang"></label>
  <div class="modal-actions"><button type="button" class="btn" data-close>Batal</button><button class="btn primary">Simpan penyesuaian</button></div></form></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
