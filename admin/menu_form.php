<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);
$id = (int)($_GET['id'] ?? 0);
$m = ['id' => 0, 'kode' => '', 'nama' => '', 'kategori_id' => '', 'deskripsi' => '', 'harga' => '', 'hpp' => 0, 'foto' => null, 'tersedia' => 1, 'unggulan' => 0];
$resep = [];
if ($id) {
    $st = db()->prepare('SELECT * FROM menu WHERE id=?'); $st->execute([$id]);
    $m = $st->fetch() ?: redirect('menu.php');
    $st = db()->prepare('SELECT bahan_id, jumlah FROM resep WHERE menu_id=?'); $st->execute([$id]); $resep = $st->fetchAll();
}
$bahan = db()->query('SELECT id,nama,satuan,harga_satuan FROM bahan ORDER BY nama')->fetchAll();
$kats = db()->query('SELECT * FROM kategori_menu ORDER BY urutan,id')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $kode = strtoupper(trim($_POST['kode'] ?? '')); $nama = trim($_POST['nama'] ?? '');
    $harga = max(0, (int)($_POST['harga'] ?? 0));
    if ($kode === '' || $nama === '' || $harga <= 0) { flash('danger', 'Kode, nama, dan harga wajib diisi.'); redirect('menu_form.php' . ($id ? "?id=$id" : '')); }
    $dup = db()->prepare('SELECT id FROM menu WHERE kode=? AND id<>?'); $dup->execute([$kode, $id]);
    if ($dup->fetch()) { flash('danger', 'Kode menu sudah dipakai.'); redirect('menu_form.php' . ($id ? "?id=$id" : '')); }

    // Resep + HPP otomatis dari harga bahan
    $rows = []; $hpp = 0; $hargaBahan = array_column($bahan, 'harga_satuan', 'id');
    foreach (($_POST['bahan_id'] ?? []) as $i => $bid) {
        $bid = (int)$bid; $jml = (float)str_replace(',', '.', $_POST['jumlah'][$i] ?? 0);
        if ($bid && $jml > 0 && isset($hargaBahan[$bid])) { $rows[$bid] = $jml; }
    }
    foreach ($rows as $bid => $jml) $hpp += $jml * $hargaBahan[$bid];
    $hpp = (int)round($hpp);

    $foto = $m['foto'];
    if (!empty($_FILES['foto']['name'])) { $n = upload_gambar($_FILES['foto'], 'menu'); if ($n) { hapus_file($foto); $foto = $n; } }
    $val = [$kode, $nama, (int)$_POST['kategori_id'] ?: null, trim($_POST['deskripsi'] ?? '') ?: null, $harga, $hpp, $foto, isset($_POST['tersedia']) ? 1 : 0, isset($_POST['unggulan']) ? 1 : 0];

    $pdo = db(); $pdo->beginTransaction();
    try {
        if ($id) { $pdo->prepare('UPDATE menu SET kode=?,nama=?,kategori_id=?,deskripsi=?,harga=?,hpp=?,foto=?,tersedia=?,unggulan=? WHERE id=?')->execute([...$val, $id]); }
        else { $pdo->prepare('INSERT INTO menu (kode,nama,kategori_id,deskripsi,harga,hpp,foto,tersedia,unggulan) VALUES (?,?,?,?,?,?,?,?,?)')->execute($val); $id = (int)$pdo->lastInsertId(); }
        $pdo->prepare('DELETE FROM resep WHERE menu_id=?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO resep (menu_id,bahan_id,jumlah) VALUES (?,?,?)');
        foreach ($rows as $bid => $jml) $ins->execute([$id, $bid, $jml]);
        $pdo->commit();
        log_aktivitas(uid(), 'Simpan menu', $nama);
        flash('success', 'Menu "' . $nama . '" disimpan. HPP dihitung otomatis: ' . rupiah($hpp) . '.');
        redirect('menu.php');
    } catch (Throwable $ex) { $pdo->rollBack(); flash('danger', 'Menu gagal disimpan.'); redirect('menu_form.php' . ($id ? "?id=$id" : '')); }
}
$judul = $id ? 'Ubah menu' : 'Tambah menu'; $aktif = 'menu';
$extra_js = '<script>window.BAHAN=' . json_encode($bahan) . ';window.RESEP=' . json_encode($resep) . ';</script><script src="' . BASE_URL . 'assets/js/resep.js"></script>';
require __DIR__ . '/includes/header.php';
?>
<form method="post" enctype="multipart/form-data" class="card form-grid">
  <?= csrf_field() ?>
  <div class="col">
    <h2>Data menu</h2>
    <div class="row2"><label>Kode<input name="kode" value="<?= e($m['kode']) ?>" required maxlength="20" placeholder="M12"></label>
      <label>Kategori<select name="kategori_id"><?php foreach ($kats as $k): ?><option value="<?= $k['id'] ?>"<?= (int)$m['kategori_id'] === (int)$k['id'] ? ' selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?></select></label></div>
    <label>Nama menu<input name="nama" value="<?= e($m['nama']) ?>" required maxlength="120"></label>
    <label>Deskripsi singkat<input name="deskripsi" value="<?= e($m['deskripsi']) ?>" maxlength="255"></label>
    <label>Harga jual (Rp)<input type="number" name="harga" min="0" step="500" value="<?= e($m['harga']) ?>" required></label>
    <label>Foto menu<input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
    <?php if ($m['foto']): ?><img class="preview" src="<?= BASE_URL . e($m['foto']) ?>" alt=""><?php endif; ?>
    <label class="check"><input type="checkbox" name="tersedia" <?= $m['tersedia'] ? 'checked' : '' ?>> Tampilkan di website dan kasir</label>
    <label class="check"><input type="checkbox" name="unggulan" <?= $m['unggulan'] ? 'checked' : '' ?>> Tandai sebagai menu andalan</label>
  </div>
  <div class="col">
    <h2>Resep per porsi</h2>
    <p class="muted">Bahan di bawah akan otomatis berkurang dari stok setiap menu ini terjual. HPP dihitung dari harga bahan.</p>
    <div id="resepRows"></div>
    <button type="button" class="btn" id="addResep">Tambah bahan</button>
    <p class="hpp-box">Perkiraan HPP: <b id="hppView"><?= rupiah($m['hpp']) ?></b></p>
  </div>
  <div class="form-actions"><a class="btn" href="menu.php">Batal</a><button class="btn primary">Simpan menu</button></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
