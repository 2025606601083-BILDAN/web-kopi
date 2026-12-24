# Checklist Deploy Production — KOPI NUSA

## Wajib sebelum online
1. Edit `config/config.php`:
   - DB_HOST, DB_NAME, DB_USER, DB_PASS sesuai hosting
   - APP_DEBUG harus `false`
2. Import `database/kopi_nusa.sql` (utf8mb4)
3. Login admin → ganti semua password default (`nusa123`)
4. Folder `uploads/` permission writable (755/775)
5. Aktifkan HTTPS (SSL)

## Keamanan yang sudah aktif
- Password bcrypt + session regenerate saat login
- CSRF di form admin & form pesan publik
- Rate limit login gagal (5x / 10 menit)
- PDO prepared statements
- Cookie session: httponly + samesite (+ secure jika HTTPS)
- Upload gambar divalidasi tipe & ukuran
- Folder config, database, uploads dilindungi
- Header keamanan dasar (nosniff, frame-options, dll)
- Directory listing dimatikan

## Setelah deploy
- Uji: buka website, login admin, 1 transaksi POS, cek stok & keuangan
- Hapus `database/data_demo_transaksi.sql` dari server jika tidak perlu
- Backup berkala lewat menu Backup (superadmin)
