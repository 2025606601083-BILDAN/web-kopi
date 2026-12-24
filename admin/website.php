<?php
require_once __DIR__ . '/../config/auth.php';
cek_login(); cek_role(['superadmin', 'admin']);
$fields = [
 'nama' => ['Nama kedai', 'text'], 'tagline' => ['Tagline', 'text'], 'slogan' => ['Slogan (tampil di bagian Tentang)', 'text'], 'deskripsi' => ['Deskripsi singkat (bagian atas website)', 'area'],
 'cerita' => ['Cerita Kopi Nusa', 'area'], 'visi' => ['Visi (opsional, kosongkan jika tidak dipakai)', 'area'], 'misi' => ['Misi (opsional, satu poin per baris)', 'area'],
 'alamat' => ['Alamat', 'text'], 'jam_buka' => ['Jam buka (kosongkan jika tidak ingin ditampilkan)', 'text'], 'telepon' => ['Telepon', 'text'],
 'whatsapp' => ['WhatsApp (format 628xxx, tanpa tanda +)', 'text'], 'instagram' => ['Instagram (tanpa @)', 'text'], 'tiktok' => ['TikTok (tanpa @)', 'text'], 'delivery' => ['Aplikasi antar (pisahkan dengan tanda |)', 'text'], 'hashtag' => ['Hashtag', 'text'], 'maps_url' => ['Link Google Maps', 'text'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $st = db()->prepare('INSERT INTO profil (kunci,nilai) VALUES (?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)');
    foreach ($fields as $k => $f) {
        $v = trim($_POST[$k] ?? '');
        if ($k === 'delivery') $v = implode('|', array_filter(array_map('trim', explode('|', $v))));
        if ($k === 'misi') $v = implode('|', array_filter(array_map('trim', preg_split('/\R/', $v))));
        if ($k === 'instagram' || $k === 'tiktok') $v = ltrim($v, '@');
        if ($k === 'whatsapp') $v = preg_replace('/\D/', '', $v);
        if ($k === 'maps_url' && $v !== '' && !preg_match('#^https?://#i', $v)) $v = '';
        $st->execute([$k, mb_substr($v, 0, 2000)]);
    }
    log_aktivitas(uid(), 'Ubah profil kedai'); flash('success', 'Profil kedai disimpan dan sudah tampil di website.');
    redirect('website.php');
}
$judul = 'Profil kedai'; $aktif = 'website';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="card pad stack wide"><?= csrf_field() ?>
  <p class="muted">Isi di sini yang tampil di halaman depan website. <a href="<?= BASE_URL ?>" target="_blank" rel="noopener">Buka website</a> untuk melihat hasilnya.</p>
  <?php foreach ($fields as $k => [$label, $type]): $val = setting($k); if ($k === 'misi') $val = str_replace('|', "\n", $val); ?>
    <label><?= e($label) ?><?php if ($type === 'area'): ?><textarea name="<?= $k ?>" rows="<?= $k === 'cerita' ? 5 : 3 ?>"><?= e($val) ?></textarea><?php else: ?><input name="<?= $k ?>" value="<?= e($val) ?>"><?php endif; ?></label>
  <?php endforeach; ?>
  <div class="form-actions"><button class="btn primary">Simpan perubahan</button></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
