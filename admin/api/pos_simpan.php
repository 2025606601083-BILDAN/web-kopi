<?php
/* Simpan pesanan dari kasir: hitung total di server, kurangi stok bahan sesuai resep, catat keuangan. */
require_once __DIR__ . '/../../config/auth.php';
header('Content-Type: application/json; charset=utf-8');
function out(bool $ok, string $msg, array $extra = []): void { echo json_encode(array_merge(['ok' => $ok, 'pesan' => $msg], $extra)); exit; }

if (empty($_SESSION['user_id'])) { http_response_code(401); out(false, 'Sesi habis. Silakan login ulang.'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Metode tidak valid.');
if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { http_response_code(419); out(false, 'Token tidak valid. Muat ulang halaman kasir.'); }

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$qty = [];
foreach (($in['items'] ?? []) as $it) {
    $id = (int)($it['id'] ?? 0); $q = (int)($it['qty'] ?? 0);
    if ($id > 0 && $q > 0) $qty[$id] = min(99, ($qty[$id] ?? 0) + $q);
}
if (!$qty) out(false, 'Keranjang masih kosong.');

$metode = in_array($in['metode'] ?? '', ['tunai', 'qris', 'transfer'], true) ? $in['metode'] : 'tunai';
$tipe   = ($in['tipe'] ?? '') === 'bawa_pulang' ? 'bawa_pulang' : 'dine_in';
$nama   = mb_substr(trim($in['nama'] ?? ''), 0, 100) ?: null;
$meja   = mb_substr(trim($in['meja'] ?? ''), 0, 20) ?: null;
$catat  = mb_substr(trim($in['catatan'] ?? ''), 0, 255) ?: null;
$diskon = max(0, (int)($in['diskon'] ?? 0));
$bayarIn = max(0, (int)($in['bayar'] ?? 0));

$pdo = db();
$pdo->beginTransaction();
try {
    $ids = array_keys($qty);
    $ph  = implode(',', array_fill(0, count($ids), '?'));

    $st = $pdo->prepare("SELECT id,nama,harga,hpp,tersedia FROM menu WHERE id IN ($ph) FOR UPDATE");
    $st->execute($ids);
    $menu = [];
    foreach ($st as $r) $menu[(int)$r['id']] = $r;
    foreach ($ids as $id) {
        if (!isset($menu[$id])) throw new RuntimeException('Ada menu yang sudah dihapus. Muat ulang halaman kasir.');
        if (!$menu[$id]['tersedia']) throw new RuntimeException($menu[$id]['nama'] . ' sedang dinonaktifkan.');
    }

    // Kebutuhan bahan dari resep
    $st = $pdo->prepare("SELECT menu_id,bahan_id,jumlah FROM resep WHERE menu_id IN ($ph)");
    $st->execute($ids);
    $need = [];
    foreach ($st as $r) $need[(int)$r['bahan_id']] = ($need[(int)$r['bahan_id']] ?? 0) + $r['jumlah'] * $qty[(int)$r['menu_id']];

    $bahan = [];
    if ($need) {
        $bids = array_keys($need); sort($bids);
        $st = $pdo->prepare('SELECT id,nama,stok,stok_minimum,satuan FROM bahan WHERE id IN (' . implode(',', array_fill(0, count($bids), '?')) . ') ORDER BY id FOR UPDATE');
        $st->execute($bids);
        foreach ($st as $b) {
            $bahan[(int)$b['id']] = $b;
            if ($b['stok'] < $need[(int)$b['id']] - 0.0001)
                throw new RuntimeException('Stok ' . $b['nama'] . ' tidak cukup (sisa ' . angka($b['stok']) . ' ' . $b['satuan'] . ').');
        }
    }

    $subtotal = 0; $totalHpp = 0;
    foreach ($qty as $id => $q) { $subtotal += $menu[$id]['harga'] * $q; $totalHpp += $menu[$id]['hpp'] * $q; }
    if ($diskon > $subtotal) $diskon = (int)$subtotal;
    $total = $subtotal - $diskon;
    if ($metode === 'tunai') {
        if ($bayarIn < $total) throw new RuntimeException('Uang yang dibayar kurang dari total.');
        $bayar = $bayarIn;
    } else { $bayar = $total; }
    $kembali = $bayar - $total;

    // Nomor pesanan harian: NSA + yymmdd + urutan
    $prefix = 'NSA' . date('ymd');
    $n = (int)$pdo->query("SELECT COUNT(*) FROM pesanan WHERE kode LIKE '{$prefix}-%'")->fetchColumn();
    $cek = $pdo->prepare('SELECT 1 FROM pesanan WHERE kode=?');
    do { $n++; $kode = $prefix . '-' . str_pad((string)$n, 3, '0', STR_PAD_LEFT); $cek->execute([$kode]); } while ($cek->fetch());

    $pdo->prepare('INSERT INTO pesanan (kode,nama_pelanggan,meja,tipe,metode_bayar,subtotal,diskon,total,bayar,kembalian,total_hpp,status,catatan,user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$kode, $nama, $meja, $tipe, $metode, $subtotal, $diskon, $total, $bayar, $kembali, $totalHpp, 'selesai', $catat, uid()]);
    $pid = (int)$pdo->lastInsertId();

    $ins = $pdo->prepare('INSERT INTO pesanan_detail (pesanan_id,menu_id,nama_menu,harga,hpp,qty,subtotal) VALUES (?,?,?,?,?,?,?)');
    foreach ($qty as $id => $q) $ins->execute([$pid, $id, $menu[$id]['nama'], $menu[$id]['harga'], $menu[$id]['hpp'], $q, $menu[$id]['harga'] * $q]);

    // Stok otomatis berkurang + catatan mutasi
    $up = $pdo->prepare('UPDATE bahan SET stok = stok - ? WHERE id=?');
    $mut = $pdo->prepare("INSERT INTO mutasi_stok (bahan_id,jenis,jumlah,stok_akhir,referensi,keterangan,user_id) VALUES (?,'keluar',?,?,?,?,?)");
    $menipis = [];
    foreach ($need as $bid => $jml) {
        $up->execute([$jml, $bid]);
        $akhir = $bahan[$bid]['stok'] - $jml;
        $mut->execute([$bid, $jml, $akhir, $kode, 'Pemakaian untuk pesanan', uid()]);
        if ($akhir <= $bahan[$bid]['stok_minimum']) $menipis[] = $bahan[$bid]['nama'] . ' (sisa ' . angka($akhir) . ' ' . $bahan[$bid]['satuan'] . ')';
    }

    // Keuangan otomatis
    $pdo->prepare("INSERT INTO keuangan (tanggal,jenis,kategori,jumlah,keterangan,referensi,user_id) VALUES (CURDATE(),'pemasukan','Penjualan',?,?,?,?)")
        ->execute([$total, 'Penjualan ' . $metode, $kode, uid()]);

    log_aktivitas(uid(), 'Pesanan baru', $kode . ' - ' . rupiah($total));
    $pdo->commit();
    out(true, 'Pesanan tersimpan.', ['id' => $pid, 'kode' => $kode, 'total' => $total, 'kembalian' => $kembali, 'menipis' => $menipis]);
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    out(false, $ex->getMessage());
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    out(false, 'Pesanan gagal disimpan. Coba lagi.' . (APP_DEBUG ? ' ' . $ex->getMessage() : ''));
}
