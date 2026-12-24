<?php
require_once __DIR__ . '/../config/auth.php';
cek_login();
$judul = 'Kasir'; $aktif = 'pos';
$kats = db()->query('SELECT * FROM kategori_menu ORDER BY urutan,id')->fetchAll();
$menus = db()->query('SELECT m.*, k.nama AS kategori, ' . SQL_BISA_DIBUAT . ' AS bisa FROM menu m LEFT JOIN kategori_menu k ON k.id=m.kategori_id WHERE m.tersedia=1 ORDER BY k.urutan, m.nama')->fetchAll();
$extra_js = '<script src="' . BASE_URL . 'assets/js/pos.js"></script>';
require __DIR__ . '/includes/header.php';
?>
<div class="pos-layout">
  <section class="pos-menu">
    <div class="pos-tools">
      <input type="search" id="posCari" placeholder="Cari menu..." aria-label="Cari menu">
      <div class="chips" id="posKat">
        <button class="chip active" data-kat="0">Semua</button>
        <?php foreach ($kats as $k): ?><button class="chip" data-kat="<?= $k['id'] ?>"><?= e($k['nama']) ?></button><?php endforeach; ?>
      </div>
    </div>
    <div class="pos-grid" id="posGrid">
      <?php foreach ($menus as $m): $habis = !$m['bisa']; ?>
        <button class="pos-item<?= $habis ? ' habis' : '' ?>" data-id="<?= $m['id'] ?>" data-nama="<?= e($m['nama']) ?>" data-harga="<?= (int)$m['harga'] ?>" data-kat="<?= (int)$m['kategori_id'] ?>" <?= $habis ? 'disabled' : '' ?>>
          <span class="pos-thumb"><?php if ($m['foto'] && is_file(ROOT_PATH . $m['foto'])): ?><img src="<?= BASE_URL . e($m['foto']) ?>" alt=""><?php else: echo svg_cup(ikon_kategori((string)$m['kategori'])); endif; ?></span>
          <b><?= e($m['nama']) ?></b>
          <span><?= $habis ? 'Bahan habis' : rupiah($m['harga']) ?></span>
        </button>
      <?php endforeach; ?>
      <p class="muted" id="posKosong" hidden>Menu tidak ditemukan.</p>
    </div>
  </section>

  <aside class="pos-cart">
    <div class="cart-head"><h2>Pesanan</h2><button class="link-btn" id="btnKosongkan">Kosongkan</button></div>
    <div class="cart-items" id="cartItems"><p class="muted pad">Pilih menu di sebelah kiri untuk memulai pesanan.</p></div>
    <div class="cart-form">
      <div class="row2">
        <label>Nama pelanggan<input id="fNama" maxlength="100" placeholder="Opsional"></label>
        <label>Meja<input id="fMeja" maxlength="20" placeholder="Opsional"></label>
      </div>
      <div class="seg" id="segTipe"><button class="active" data-v="dine_in">Makan di tempat</button><button data-v="bawa_pulang">Bawa pulang</button></div>
      <label>Diskon (Rp)<input id="fDiskon" type="number" min="0" step="500" value="0" inputmode="numeric"></label>
      <div class="seg" id="segBayar"><button class="active" data-v="tunai">Tunai</button><button data-v="qris">QRIS</button><button data-v="transfer">Transfer</button></div>
      <div id="boxTunai">
        <label>Uang diterima (Rp)<input id="fBayar" type="number" min="0" step="1000" inputmode="numeric"></label>
        <div class="quick" id="quickBayar"></div>
      </div>
      <label>Catatan<input id="fCatatan" maxlength="255" placeholder="Misal: kurang manis"></label>
    </div>
    <div class="cart-total">
      <div><span>Subtotal</span><b id="tSub">Rp 0</b></div>
      <div><span>Diskon</span><b id="tDisk">Rp 0</b></div>
      <div class="grand"><span>Total</span><b id="tTotal">Rp 0</b></div>
      <div id="rowKembali"><span>Kembalian</span><b id="tKembali">Rp 0</b></div>
    </div>
    <button class="btn primary block lg" id="btnSimpan" disabled>Simpan pesanan</button>
  </aside>
</div>

<div class="modal" id="modalSukses" hidden>
  <div class="modal-box small center">
    <h2>Pesanan tersimpan</h2>
    <p class="big" id="sKode"></p>
    <p>Total <b id="sTotal"></b><span id="sKembaliWrap"> &middot; Kembalian <b id="sKembali"></b></span></p>
    <div class="modal-actions"><a class="btn" id="sStruk" target="_blank" rel="noopener">Cetak struk</a><button class="btn primary" id="sBaru">Pesanan baru</button></div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
