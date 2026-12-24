KOPI NUSA - Sistem Manajemen Usaha (POS + Inventori + Profil Kedai)
====================================================================
Gabungan dari project "gudang_pegawai_app" (sistem admin, stok, pegawai, absensi,
log, backup) dan "kmj-production" (website profil, galeri, pesan masuk),
dibangun ulang untuk kedai kopi UMKM. Teknologi: PHP 8 + MySQL, tanpa framework.

CARA PASANG (XAMPP / Laragon)
-----------------------------
1. Salin folder "kopi-nusa" ke htdocs (XAMPP) atau www (Laragon).
2. Buka phpMyAdmin, buat database kosong bernama:  kopi_nusa  (utf8mb4_unicode_ci)
3. Import  database/kopi_nusa.sql
   (opsional, untuk mencoba grafik/laporan) import juga  database/data_demo_transaksi.sql
4. Buka config/config.php, sesuaikan DB_USER dan DB_PASS.
   XAMPP biasanya: root dan kosong ('').  Laragon/MAMP: root dan root.
5. Buka  http://localhost/kopi-nusa/            -> website profil + menu
          http://localhost/kopi-nusa/admin/    -> login admin / kasir

AKUN AWAL (password semuanya: nusa123, WAJIB diganti di menu Profil saya)
  superadmin  = pemilik, akses penuh (termasuk Pengguna dan Backup)
  admin       = operasional (menu, stok, keuangan, laporan, website, pegawai)
  kasir       = kasir, riwayat pesanan, absensi

FITUR
-----
Website publik : profil, cerita, visi misi, menu per kategori (cari + filter),
                 menu andalan, status "Habis" otomatis, galeri, form pesan, WhatsApp.
Kasir (POS)    : pilih menu, jumlah, diskon, tunai/QRIS/transfer, kembalian, struk cetak.
Otomatis       : tiap pesanan -> stok bahan berkurang sesuai resep, tercatat di riwayat
                 stok, masuk ke keuangan sebagai pemasukan, dan tersimpan di riwayat pesanan.
Stok bahan     : restock (bisa tercatat jadi pengeluaran + update harga/HPP), stok opname,
                 notifikasi stok menipis (lonceng, dashboard, badge menu, peringatan di kasir).
Menu + resep   : kelola menu, foto, resep per porsi; HPP dihitung otomatis dari harga bahan.
Riwayat pesanan: filter tanggal/status/pembayaran/cari, rincian, struk, pembatalan
                 (stok kembali dan keuangan dikoreksi otomatis).
Keuangan       : pemasukan/pengeluaran, saldo per bulan, unduh CSV.
Laporan        : omzet, HPP, laba kotor/bersih (estimasi), per menu, per hari, cetak/CSV.
Tim & sistem   : data pegawai, absensi (absen sendiri + rekap admin), pengguna dan peran,
                 log aktivitas, backup database (.sql), profil + ganti password, mode gelap.

DATABASE MENU
-------------
11 menu asli Kopi Nusa Pringsewu sesuai poster menu (urutan dan harga sama):
  Coffee    : Americano 8K, Americano Lemon 11K, Kopi Susu Gula Aren 12K, Salted Caramel Coffee 13K,
              Butterscotch Coffee 13K, Coconut Latte 13K, Sakura Cloud Coffee 15K
  Non Coffee: Honey Lemonade 10K, Matcha Latte 12K, Chocolate 12K, Sakura Latte 13K
Foto gelas diambil dari poster menu (folder assets/img/menu/). Ada 17 bahan baku dan resep per
gelas. CATATAN: takaran resep dan harga bahan adalah PERKIRAAN awal untuk contoh, sesuaikan di
Admin > Daftar menu (resep) dan Admin > Stok bahan agar HPP dan laporan laba akurat.

YANG PERLU ANDA LENGKAPI
------------------------
- Admin > Profil kedai: alamat lengkap, jam buka, link Google Maps (jam buka dan peta kosong
  = tidak ditampilkan di website). Nomor WhatsApp, Instagram, TikTok sudah diisi dari poster.
- Takaran resep dan harga bahan (lihat catatan di atas), serta stok awal bahan.
- Teks cerita di bagian Tentang boleh diganti sesuai cerita asli Kopi Nusa.
- Foto menu baru bisa diunggah per menu. Tanpa foto, tampil logo Kopi Nusa pudar.
- Logo: assets/img/ (logo-512.png, logo-nusa.png, logo-wordmark.png, favicon.png).

KEAMANAN (singkat)
------------------
Password di-hash (bcrypt), semua form dilindungi token CSRF, query memakai prepared
statement, upload gambar divalidasi dan folder uploads/ tidak boleh menjalankan PHP,
login dibatasi 5x gagal per 10 menit. Saat hosting: set APP_DEBUG=false (sudah default),
pakai HTTPS, dan ganti semua password awal.

CATATAN HOSTING (mis. InfinityFree)
-----------------------------------
Buat database lewat panel hosting, import SQL lewat phpMyAdmin, lalu isi DB_HOST,
DB_NAME, DB_USER, DB_PASS di config/config.php sesuai data dari hosting.
