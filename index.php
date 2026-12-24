<?php
require_once __DIR__ . '/config/config.php';
catat_pengunjung('index');

$menu = db()->query('SELECT m.*, k.nama AS kategori, k.id AS kid, ' . SQL_BISA_DIBUAT . ' AS bisa FROM menu m JOIN kategori_menu k ON k.id=m.kategori_id WHERE m.tersedia=1 ORDER BY k.urutan, k.id, m.id')->fetchAll();
$grup = [];
foreach ($menu as $m) { $grup[$m['kid']]['nama'] = $m['kategori']; $grup[$m['kid']]['items'][] = $m; }
$galeri = db()->query('SELECT * FROM galeri WHERE aktif=1 ORDER BY urutan, id LIMIT 12')->fetchAll();

$nama = setting('nama', 'Kopi Nusa'); $tagline = setting('tagline'); $wa = setting('whatsapp');
$ig = setting('instagram'); $tt = setting('tiktok'); $maps = setting('maps_url');
$alamat = setting('alamat'); $jam = setting('jam_buka'); $telp = setting('telepon');
$delivery = array_values(array_filter(explode('|', setting('delivery'))));
$misi = array_values(array_filter(explode('|', setting('misi')))); $visi = setting('visi');
$paragraf = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', setting('cerita')))));
$termurah = $menu ? (int)min(array_column($menu, 'harga')) : 0;
$waLink = $wa ? 'https://wa.me/' . $wa . '?text=' . rawurlencode('Halo ' . $nama . ', saya mau pesan.') : '';
$bubble = fn($h) => (int)$h % 1000 === 0 ? ((int)$h / 1000) . 'K' : number_format($h / 1000, 1, ',', '') . 'K';
$flash = flash_pull();
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($nama) ?> - <?= e($tagline) ?></title>
<meta name="description" content="<?= e(setting('deskripsi')) ?>">
<meta property="og:title" content="<?= e($nama) ?> - <?= e($tagline) ?>">
<meta property="og:description" content="<?= e(setting('deskripsi')) ?>">
<meta property="og:image" content="<?= BASE_URL ?>assets/img/booth-kopi-nusa.jpg">
<meta name="theme-color" content="#0287ee">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/img/apple-touch-icon.png">
<link rel="preload" href="<?= BASE_URL ?>assets/fonts/outfit-latin-700-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/public.css">
</head>
<body>
<header class="nav" id="nav">
  <div class="wrap nav-in">
    <a class="logo" href="#atas"><img src="<?= BASE_URL ?>assets/img/logo-512.png" alt="" width="42" height="42"><span><?= e($nama) ?></span></a>
    <button class="burger" id="burger" aria-label="Buka menu" aria-expanded="false"><i></i><i></i><i></i></button>
    <nav class="links" id="links" aria-label="Navigasi utama">
      <a href="#menu">Menu</a><a href="#tentang">Tentang</a><a href="#galeri">Galeri</a><a href="#kontak">Kontak</a>
      <?php if ($waLink): ?><a class="nav-cta" href="<?= e($waLink) ?>" target="_blank" rel="noopener">Pesan sekarang</a><?php endif; ?>
    </nav>
  </div>
</header>

<main id="atas">
<section class="hero">
  <div class="sign" role="img" aria-label="Papan nama <?= e($nama) ?>: <?= e($tagline) ?>">
    <span class="sign-l">Seduhan Lokal</span>
    <div class="sign-mark"><img src="<?= BASE_URL ?>assets/img/logo-wordmark.png" alt="" width="488" height="197"></div>
    <span class="sign-r">Rasa Istimewa</span>
  </div>
  <div class="roof" aria-hidden="true"></div>
  <div class="wrap hero-body">
    <div class="hero-text anim">
      <h1>Kopi enak,<br>harga bersahabat.</h1>
      <p class="hero-desc"><?= e(setting('deskripsi')) ?></p>
      <div class="cta">
        <a class="btn solid" href="#menu">Lihat menu</a>
        <?php if ($waLink): ?><a class="btn ghost" href="<?= e($waLink) ?>" target="_blank" rel="noopener">Pesan lewat WhatsApp</a><?php endif; ?>
      </div>
      <ul class="points">
        <?php if ($termurah): ?><li><b>Mulai <?= rupiah($termurah) ?></b><span>per gelas</span></li><?php endif; ?>
        <?php if ($delivery): ?><li><b><?= e(implode(', ', $delivery)) ?></b><span>pesan antar</span></li><?php endif; ?>
        <?php if ($jam): ?><li><b><?= e($jam) ?></b><span>jam buka</span></li><?php endif; ?>
      </ul>
    </div>
    <figure class="hero-photo anim anim-d2"><img src="<?= BASE_URL ?>assets/img/booth-kopi-nusa.jpg" alt="Booth <?= e($nama) ?> dengan papan nama biru" width="1400" height="544"></figure>
  </div>
</section>

<section class="section menu" id="menu">
  <img class="deco-leaf" src="<?= BASE_URL ?>assets/img/deco-daun.png" alt="" aria-hidden="true" width="212" height="152">
  <div class="wrap">
    <div class="sec-head anim"><h2>Daftar menu</h2><p>Harga ditulis dalam ribuan rupiah, jadi 8K berarti Rp8.000.</p></div>
    <?php foreach ($grup as $g): ?>
      <div class="cat-head anim"><span class="cat-tab"><?= e($g['nama']) ?></span><i></i></div>
      <ul class="cards">
        <?php foreach ($g['items'] as $m): $foto = $m['foto'] && is_file(ROOT_PATH . $m['foto']); ?>
          <li class="card anim<?= $m['bisa'] ? '' : ' habis' ?>">
            <div class="pic">
              <img src="<?= BASE_URL . ($foto ? e($m['foto']) : 'assets/img/logo-512.png') ?>" alt="<?= $foto ? e($m['nama']) : '' ?>" loading="lazy" width="440" height="440"<?= $foto ? '' : ' class="ph"' ?>>
              <span class="bubble" aria-hidden="true"><?= $bubble($m['harga']) ?></span>
              <?php if (!$m['bisa']): ?><span class="sold">Habis</span><?php endif; ?>
            </div>
            <h3><?= e($m['nama']) ?></h3>
            <p class="rp"><?= rupiah($m['harga']) ?></p>
            <?php if ($m['deskripsi']): ?><p class="desc"><?= e($m['deskripsi']) ?></p><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endforeach; ?>
    <?php if (!$grup): ?><p class="muted">Menu sedang diperbarui.</p><?php endif; ?>
  </div>
</section>

<section class="section tentang" id="tentang">
  <div class="wrap two">
    <div class="about-text anim anim-left">
      <h2>Tentang <?= e($nama) ?></h2>
      <?php foreach ($paragraf as $p): ?><p><?= nl2br(e($p)) ?></p><?php endforeach; ?>
      <dl class="stats anim">
        <div><dt><?= count($menu) ?></dt><dd>pilihan minuman</dd></div>
        <?php if ($termurah): ?><div><dt><?= $bubble($termurah) ?></dt><dd>harga mulai dari</dd></div><?php endif; ?>
        <?php if ($delivery): ?><div><dt><?= count($delivery) ?></dt><dd>aplikasi pesan antar</dd></div><?php endif; ?>
      </dl>
      <?php if ($visi || $misi): ?>
        <div class="vm">
          <?php if ($visi): ?><h3>Visi</h3><p><?= e($visi) ?></p><?php endif; ?>
          <?php if ($misi): ?><h3>Misi</h3><ul><?php foreach ($misi as $mi): ?><li><?= e($mi) ?></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
    <figure class="about-art anim anim-right anim-d2">
      <?php if (setting('slogan')): ?><blockquote><?= e(setting('slogan')) ?></blockquote><?php endif; ?>
      <img src="<?= BASE_URL ?>assets/img/deco-barista.png" alt="Ilustrasi barista Kopi Nusa sedang meracik kopi" width="570" height="397" loading="lazy">
    </figure>
  </div>
</section>

<?php if ($galeri): ?>
<section class="section galeri" id="galeri">
  <div class="wrap">
    <div class="sec-head anim"><h2>Galeri</h2><p>Menu, booth, dan tim Kopi Nusa. Klik foto untuk memperbesar.</p></div>
    <div class="gal anim">
      <?php foreach ($galeri as $g): ?>
        <figure><button type="button" class="gal-btn" data-src="<?= BASE_URL . e($g['gambar']) ?>" data-cap="<?= e($g['judul']) ?>" aria-label="Perbesar foto: <?= e($g['judul']) ?>"><img src="<?= BASE_URL . e($g['gambar']) ?>" alt="<?= e($g['judul']) ?>" loading="lazy"></button></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section kontak" id="kontak">
  <img class="deco-beans" src="<?= BASE_URL ?>assets/img/deco-biji.png" alt="" aria-hidden="true" width="230" height="200">
  <div class="wrap two">
    <div>
      <h2>Mampir atau hubungi kami</h2>
      <p class="lead-p">Datang langsung ke booth, kirim pesan lewat WhatsApp, atau pesan lewat aplikasi antar<?= $delivery ? ' (' . e(implode(', ', $delivery)) . ')' : '' ?>.</p>
      <dl class="info">
        <?php if ($alamat): ?><dt>Alamat</dt><dd><?= e($alamat) ?><?php if ($maps): ?> <a href="<?= e($maps) ?>" target="_blank" rel="noopener">Buka peta</a><?php endif; ?></dd><?php endif; ?>
        <?php if ($jam): ?><dt>Jam buka</dt><dd><?= e($jam) ?></dd><?php endif; ?>
        <?php if ($telp): ?><dt>WhatsApp</dt><dd><?php if ($wa): ?><a href="<?= e($waLink) ?>" target="_blank" rel="noopener"><?= e($telp) ?></a><?php else: echo e($telp); endif; ?></dd><?php endif; ?>
        <?php if ($ig): ?><dt>Instagram</dt><dd><a href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener">@<?= e($ig) ?></a></dd><?php endif; ?>
        <?php if ($tt): ?><dt>TikTok</dt><dd><a href="https://www.tiktok.com/@<?= e($tt) ?>" target="_blank" rel="noopener">@<?= e($tt) ?></a></dd><?php endif; ?>
      </dl>
    </div>
    <form class="form anim anim-d1" method="post" action="<?= BASE_URL ?>kirim_pesan.php">
      <h3>Kirim pesan</h3>
      <?php foreach ($flash as [$t, $msg]): ?><div class="note <?= e($t) ?>" role="status"><?= e($msg) ?></div><?php endforeach; ?>
      <?= csrf_field() ?>
      <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      <label>Nama<input name="nama" required maxlength="100" autocomplete="name"></label>
      <label>Nomor WhatsApp atau email<input name="kontak" required maxlength="100"></label>
      <label>Pesan<textarea name="pesan" rows="4" required maxlength="1000"></textarea></label>
      <button class="btn solid">Kirim pesan</button>
    </form>
  </div>
</section>
</main>

<footer class="foot">
  <div class="wrap foot-in">
    <div class="foot-brand"><img src="<?= BASE_URL ?>assets/img/logo-512.png" alt="" width="44" height="44"><div><b><?= e($nama) ?></b><span><?= e(setting('hashtag') ?: $tagline) ?></span></div></div>
    <p>&copy; <?= date('Y') ?> <?= e($nama) ?>. <a href="<?= BASE_URL ?>admin/login.php">Masuk admin</a></p>
  </div>
</footer>

<?php if ($waLink): ?><a class="fab" href="<?= e($waLink) ?>" target="_blank" rel="noopener">Pesan via WhatsApp</a><?php endif; ?>
<dialog id="lb" aria-label="Foto galeri"><button class="lb-x" id="lbX" aria-label="Tutup">&times;</button><img id="lbImg" alt=""><p id="lbCap"></p></dialog>
<script src="<?= BASE_URL ?>assets/js/public.js"></script>
</body>
</html>
