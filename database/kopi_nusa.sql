-- ============================================================
-- KOPI NUSA - Sistem Manajemen Usaha (POS + Inventori + Profil)
-- Buat database kosong bernama `kopi_nusa`, lalu import file ini.
-- Aman diimpor ulang: tabel lama akan dihapus lalu dibuat baru.
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS pesanan_detail, pesanan, keuangan, mutasi_stok, resep, bahan, menu, kategori_menu,
  absensi, pegawai, log_aktivitas, pengunjung, pesan, galeri, profil, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  email VARCHAR(100) DEFAULT NULL,
  role ENUM('superadmin','admin','kasir') NOT NULL DEFAULT 'kasir',
  foto_profil VARCHAR(255) DEFAULT NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pegawai (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nip VARCHAR(30) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  jabatan VARCHAR(100) DEFAULT NULL,
  no_telp VARCHAR(20) DEFAULT NULL,
  email VARCHAR(100) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  tanggal_masuk DATE DEFAULT NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  user_id INT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_peg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE absensi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id INT NOT NULL,
  tanggal DATE NOT NULL,
  jam_masuk TIME DEFAULT NULL,
  jam_pulang TIME DEFAULT NULL,
  status ENUM('hadir','izin','sakit','alfa') NOT NULL DEFAULT 'hadir',
  keterangan VARCHAR(255) DEFAULT NULL,
  UNIQUE KEY uq_absen (pegawai_id, tanggal),
  CONSTRAINT fk_abs_peg FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kategori_menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  kategori_id INT DEFAULT NULL,
  deskripsi VARCHAR(255) DEFAULT NULL,
  harga DECIMAL(12,0) NOT NULL DEFAULT 0,
  hpp DECIMAL(12,0) NOT NULL DEFAULT 0,
  foto VARCHAR(255) DEFAULT NULL,
  tersedia TINYINT(1) NOT NULL DEFAULT 1,
  unggulan TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_menu_kat FOREIGN KEY (kategori_id) REFERENCES kategori_menu(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bahan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  satuan VARCHAR(20) NOT NULL DEFAULT 'pcs',
  stok DECIMAL(12,2) NOT NULL DEFAULT 0,
  stok_minimum DECIMAL(12,2) NOT NULL DEFAULT 0,
  harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE resep (
  id INT AUTO_INCREMENT PRIMARY KEY,
  menu_id INT NOT NULL,
  bahan_id INT NOT NULL,
  jumlah DECIMAL(12,3) NOT NULL,
  UNIQUE KEY uq_resep (menu_id, bahan_id),
  CONSTRAINT fk_resep_menu FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE CASCADE,
  CONSTRAINT fk_resep_bahan FOREIGN KEY (bahan_id) REFERENCES bahan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mutasi_stok (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bahan_id INT NOT NULL,
  jenis ENUM('masuk','keluar','penyesuaian','batal') NOT NULL,
  jumlah DECIMAL(12,2) NOT NULL,
  stok_akhir DECIMAL(12,2) NOT NULL,
  referensi VARCHAR(50) DEFAULT NULL,
  keterangan VARCHAR(255) DEFAULT NULL,
  user_id INT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mut_bahan (bahan_id, created_at),
  CONSTRAINT fk_mut_bahan FOREIGN KEY (bahan_id) REFERENCES bahan(id) ON DELETE CASCADE,
  CONSTRAINT fk_mut_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE,
  nama_pelanggan VARCHAR(100) DEFAULT NULL,
  meja VARCHAR(20) DEFAULT NULL,
  tipe ENUM('dine_in','bawa_pulang') NOT NULL DEFAULT 'dine_in',
  metode_bayar ENUM('tunai','qris','transfer') NOT NULL DEFAULT 'tunai',
  subtotal DECIMAL(12,0) NOT NULL DEFAULT 0,
  diskon DECIMAL(12,0) NOT NULL DEFAULT 0,
  total DECIMAL(12,0) NOT NULL DEFAULT 0,
  bayar DECIMAL(12,0) NOT NULL DEFAULT 0,
  kembalian DECIMAL(12,0) NOT NULL DEFAULT 0,
  total_hpp DECIMAL(12,0) NOT NULL DEFAULT 0,
  status ENUM('selesai','batal') NOT NULL DEFAULT 'selesai',
  catatan VARCHAR(255) DEFAULT NULL,
  user_id INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pes_tgl (created_at),
  CONSTRAINT fk_pes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pesanan_detail (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  menu_id INT DEFAULT NULL,
  nama_menu VARCHAR(120) NOT NULL,
  harga DECIMAL(12,0) NOT NULL,
  hpp DECIMAL(12,0) NOT NULL DEFAULT 0,
  qty INT NOT NULL,
  subtotal DECIMAL(12,0) NOT NULL,
  CONSTRAINT fk_det_pes FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
  CONSTRAINT fk_det_menu FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE keuangan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tanggal DATE NOT NULL,
  jenis ENUM('pemasukan','pengeluaran') NOT NULL,
  kategori VARCHAR(60) NOT NULL,
  jumlah DECIMAL(14,0) NOT NULL,
  keterangan VARCHAR(255) DEFAULT NULL,
  referensi VARCHAR(50) DEFAULT NULL,
  user_id INT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_keu_tgl (tanggal),
  CONSTRAINT fk_keu_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pesan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  kontak VARCHAR(100) NOT NULL,
  pesan TEXT NOT NULL,
  status ENUM('baru','dibaca','dibalas') NOT NULL DEFAULT 'baru',
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE profil (
  kunci VARCHAR(60) PRIMARY KEY,
  nilai TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE galeri (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  gambar VARCHAR(255) NOT NULL,
  urutan INT NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengunjung (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip_address VARCHAR(45) NOT NULL,
  halaman VARCHAR(255) DEFAULT NULL,
  tanggal DATE NOT NULL,
  KEY idx_pj (ip_address, tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE log_aktivitas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  aksi VARCHAR(100) NOT NULL,
  detail TEXT DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun awal (password semuanya: nusa123 -> WAJIB diganti setelah login pertama)
INSERT INTO users (id,username,password,nama_lengkap,role) VALUES
(1,'superadmin','$2y$10$pXeWBwT7IXkn2Mpedh.3cuAyRRIgLfERcLKPIamfgznbT8qRHRStW','Pemilik Kopi Nusa','superadmin'),
(2,'admin','$2y$10$mzsjn1M8d0DeILkqTFvxcu0zYom9f.wrgHSQY/eY.aoz13U9bJGc6','Admin Kopi Nusa','admin'),
(3,'kasir','$2y$10$hMH.bUL4OYX05Dwba0dEM.XzfyXGyaY7qSygodvbeM50WewFev3HS','Kasir Kopi Nusa','kasir');
INSERT INTO pegawai (id,nip,nama,jabatan,no_telp,tanggal_masuk,status,user_id) VALUES
(1,'NSA-001','Pemilik Kopi Nusa','Owner',NULL,CURDATE(),'aktif',1),
(2,'NSA-002','Admin Kopi Nusa','Admin Operasional',NULL,CURDATE(),'aktif',2),
(3,'NSA-003','Kasir Kopi Nusa','Kasir & Barista',NULL,CURDATE(),'aktif',3);
INSERT INTO kategori_menu (id,nama,urutan) VALUES
(1,'Coffee',1),
(2,'Non Coffee',2);
INSERT INTO bahan (id,kode,nama,satuan,stok,stok_minimum,harga_satuan) VALUES
(1,'B01','Biji Kopi','gram',5000,1000,180),
(2,'B02','Susu UHT Full Cream','ml',12000,3000,18),
(3,'B03','Gula Aren Cair','ml',3000,800,30),
(4,'B04','Gula Cair (Simple Syrup)','ml',3000,800,15),
(5,'B05','Es Batu','gram',20000,5000,4),
(6,'B06','Cup Plastik','pcs',60,80,600),
(7,'B07','Tutup Cup','pcs',250,80,250),
(8,'B08','Sedotan','pcs',400,100,100),
(9,'B09','Lemon','pcs',9,10,3000),
(10,'B10','Sirup Salted Caramel','ml',800,300,60),
(11,'B11','Sirup Butterscotch','ml',700,300,60),
(12,'B12','Sirup Kelapa','ml',600,300,55),
(13,'B13','Sirup Sakura','ml',150,300,70),
(14,'B14','Madu','ml',900,300,90),
(15,'B15','Bubuk Matcha','gram',400,150,400),
(16,'B16','Bubuk Cokelat','gram',2000,500,90),
(17,'B17','Krimer Foam (Whipping Cream)','ml',1500,500,70);
INSERT INTO menu (id,kode,nama,kategori_id,deskripsi,harga,hpp,foto,unggulan) VALUES
(1,'M01','Americano',1,NULL,8000,4200,'assets/img/menu/americano.jpg',0),
(2,'M02','Americano Lemon',1,NULL,11000,6000,'assets/img/menu/americano-lemon.jpg',0),
(3,'M03','Kopi Susu Gula Aren',1,NULL,12000,6500,'assets/img/menu/kopi-susu-gula-aren.jpg',0),
(4,'M04','Salted Caramel Coffee',1,NULL,13000,8500,'assets/img/menu/salted-caramel-coffee.jpg',0),
(5,'M05','Butterscotch Coffee',1,NULL,13000,7100,'assets/img/menu/butterscotch-coffee.jpg',0),
(6,'M06','Coconut Latte',1,NULL,13000,7000,'assets/img/menu/coconut-latte.jpg',0),
(7,'M07','Sakura Cloud Coffee',1,NULL,15000,9100,'assets/img/menu/sakura-cloud-coffee.jpg',0),
(8,'M08','Honey Lemonade',2,NULL,10000,5000,'assets/img/menu/honey-lemonade.jpg',0),
(9,'M09','Matcha Latte',2,NULL,12000,6900,'assets/img/menu/matcha-latte.jpg',0),
(10,'M10','Chocolate',2,NULL,12000,5800,'assets/img/menu/chocolate.jpg',0),
(11,'M11','Sakura Latte',2,NULL,13000,5000,'assets/img/menu/sakura-latte.jpg',0);
INSERT INTO resep (menu_id,bahan_id,jumlah) VALUES
(1,6,1),
(1,7,1),
(1,8,1),
(1,1,15),
(1,5,150),
(2,6,1),
(2,7,1),
(2,8,1),
(2,1,15),
(2,9,0.5),
(2,4,15),
(2,5,150),
(3,6,1),
(3,7,1),
(3,8,1),
(3,1,15),
(3,2,100),
(3,3,20),
(3,5,120),
(4,6,1),
(4,7,1),
(4,8,1),
(4,1,15),
(4,2,80),
(4,10,20),
(4,17,25),
(4,5,120),
(5,6,1),
(5,7,1),
(5,8,1),
(5,1,15),
(5,2,100),
(5,11,20),
(5,5,120),
(6,6,1),
(6,7,1),
(6,8,1),
(6,1,15),
(6,2,100),
(6,12,20),
(6,5,120),
(7,6,1),
(7,7,1),
(7,8,1),
(7,1,15),
(7,2,80),
(7,13,20),
(7,17,30),
(7,5,120),
(8,6,1),
(8,7,1),
(8,8,1),
(8,14,20),
(8,9,0.5),
(8,4,10),
(8,5,150),
(9,6,1),
(9,7,1),
(9,8,1),
(9,15,8),
(9,2,120),
(9,4,10),
(9,5,120),
(10,6,1),
(10,7,1),
(10,8,1),
(10,16,25),
(10,2,120),
(10,5,120),
(11,6,1),
(11,7,1),
(11,8,1),
(11,13,20),
(11,2,120),
(11,5,120);
INSERT INTO profil (kunci,nilai) VALUES
('nama','Kopi Nusa Pringsewu'),
('tagline','Seduhan Lokal, Rasa Istimewa'),
('slogan','Start your day with a smile... and a cup of coffee.'),
('deskripsi','Kedai kopi di Pringsewu dengan pilihan kopi dan minuman segar yang enak, harganya bersahabat. Mampir ke booth kami atau pesan lewat WhatsApp dan aplikasi antar.'),
('cerita','Kopi Nusa Pringsewu hadir dengan satu niat sederhana: kopi yang enak tidak harus mahal. Dari Americano seharga delapan ribu rupiah sampai varian kekinian seperti Sakura Cloud Coffee dan Salted Caramel Coffee, semuanya kami racik untuk menemani hari kamu.

Kami percaya secangkir kopi bisa memulai hari dengan senyum. Karena itu setiap gelas kami siapkan dengan bahan pilihan dan pelayanan yang ramah.'),
('visi',''),
('misi',''),
('alamat','Pringsewu, Lampung'),
('jam_buka',''),
('telepon','0895-3928-97819'),
('whatsapp','62895392897819'),
('instagram','kopinusapringsewu'),
('tiktok','kopinusapringsewu'),
('maps_url',''),
('delivery','GoFood|GrabFood|ShopeeFood'),
('hashtag','#SeduhanLokalRasaIstimewa');
INSERT INTO galeri (judul,gambar,urutan) VALUES
('Menu Kopi Nusa Pringsewu','assets/img/menu-poster.jpg',1),
('Booth Kopi Nusa','assets/img/booth-kopi-nusa.jpg',2),
('Tim Kopi Nusa di depan booth','assets/img/tim-1.jpg',3),
('Kami siap melayani','assets/img/tim-2.jpg',4);
