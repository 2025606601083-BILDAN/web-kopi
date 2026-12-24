# KOPI NUSA — Sistem Manajemen Kedai Kopi

Sistem manajemen usaha kedai kopi berbasis web yang menggabungkan website
profil kedai, kasir (POS), inventori bahan, keuangan, dan laporan dalam
satu aplikasi PHP dan MySQL tanpa framework.

## Fitur

- Website publik: profil kedai, menu per kategori dengan pencarian dan
  filter, status menu habis, galeri, formulir pesan, dan tautan WhatsApp
- Kasir (POS): pemilihan menu, diskon, pembayaran tunai/QRIS/transfer,
  perhitungan kembalian, dan cetak struk
- Stok bahan berkurang otomatis sesuai resep setiap pesanan, tercatat di
  riwayat stok, dan masuk ke keuangan sebagai pemasukan
- Pengelolaan stok bahan: restock, stok opname, dan notifikasi stok menipis
- Pengelolaan menu dan resep per porsi dengan perhitungan HPP otomatis
- Riwayat pesanan dengan filter, rincian, struk, dan pembatalan yang
  mengembalikan stok serta mengoreksi keuangan
- Keuangan: pemasukan, pengeluaran, saldo per bulan, dan unduh CSV
- Laporan omzet, HPP, dan laba per menu maupun per hari
- Data pegawai, absensi, pengguna dan peran, log aktivitas, backup
  database, dan mode gelap

## Teknologi

- PHP native (PHP 8 atau lebih baru)
- MySQL
- HTML, CSS, dan JavaScript
- Chart.js untuk grafik

## Cara Menjalankan Lokal

1. Pasang XAMPP atau Laragon, lalu salin folder proyek ini ke folder web
   server lokal (`htdocs` untuk XAMPP atau `www` untuk Laragon).
2. Buka phpMyAdmin, buat database kosong, lalu impor file
   `database/kopi_nusa.sql`. File `database/data_demo_transaksi.sql` dapat
   diimpor secara opsional untuk mencoba grafik dan laporan.
3. Sesuaikan konfigurasi koneksi database pada `config/config.php` dengan
   pengaturan MySQL di komputer Anda.
4. Pastikan folder `uploads/` dapat ditulis oleh web server.
5. Buka `http://localhost/<nama-folder-proyek>/` untuk website publik dan
   `http://localhost/<nama-folder-proyek>/admin/` untuk panel pengelola.

## Struktur Folder

```text
.
├── admin/              # Panel pengelola: kasir, menu, stok, keuangan, laporan
├── assets/
│   ├── css/            # Stylesheet website publik dan panel admin
│   ├── js/             # JavaScript publik, admin, kasir, dan resep
│   ├── fonts/          # Berkas font
│   └── img/            # Gambar logo, menu, dan galeri
├── config/             # Konfigurasi aplikasi dan autentikasi
├── database/           # Skema database dan data demo transaksi
├── uploads/            # Folder unggahan
├── index.php           # Website publik
└── kirim_pesan.php     # Pemrosesan formulir pesan
```

## Catatan Data

Seluruh data di dalam repositori ini adalah data dummy untuk keperluan
pembelajaran dan demonstrasi, termasuk akun pengguna contoh pada berkas
SQL. Takaran resep dan harga bahan merupakan perkiraan awal untuk contoh.
Sebelum aplikasi dipakai secara online, ganti seluruh kata sandi bawaan
dan sesuaikan konfigurasi pada `config/config.php`.

## Lisensi

Kode dalam repositori ini dilindungi hak cipta dan disediakan hanya untuk
dilihat sebagai portofolio dan bahan pembelajaran. Lihat berkas
[LICENSE](LICENSE) untuk keterangan lengkapnya.
