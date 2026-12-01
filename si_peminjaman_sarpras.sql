-- Sistem Informasi Manajemen Peminjaman Sarpras & Lab Komputer
-- Import melalui phpMyAdmin (tab Import). Database dibuat otomatis.
-- PERHATIAN: database lama bernama sama akan dihapus agar struktur selalu sesuai versi ini.
DROP DATABASE IF EXISTS si_peminjaman_sarpras;
CREATE DATABASE si_peminjaman_sarpras CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE si_peminjaman_sarpras;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS pengembalian_verifikasi, detail_peminjaman, peminjaman, barang_sarpras, lab_komputer, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  role ENUM('admin','petugas','guru','siswa') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE lab_komputer (
  id_lab INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_lab VARCHAR(100) NOT NULL,
  kapasitas INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('Tersedia','Dipakai','Perbaikan') NOT NULL DEFAULT 'Tersedia',
  keterangan VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE barang_sarpras (
  id_barang INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_barang VARCHAR(100) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  jumlah_stok INT UNSIGNED NOT NULL DEFAULT 0,
  jumlah_rusak INT UNSIGNED NOT NULL DEFAULT 0,
  kondisi_awal ENUM('baik','rusak','perlu_perbaikan') NOT NULL DEFAULT 'baik',
  keterangan VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
  id_peminjaman INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_user INT UNSIGNED NOT NULL,
  id_lab INT UNSIGNED NULL,
  tgl_pinjam DATE NOT NULL,
  tgl_rencana_kembali DATE NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  alasan_pinjam VARCHAR(255) NOT NULL,
  status_pengajuan ENUM('Pending','Approved','Rejected','Selesai') NOT NULL DEFAULT 'Pending',
  id_petugas_verifikasi INT UNSIGNED NULL,
  alasan_tolak VARCHAR(255) NULL,
  tgl_serah DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status (status_pengajuan), INDEX idx_tgl (tgl_pinjam),
  CONSTRAINT fk_pem_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT,
  CONSTRAINT fk_pem_lab FOREIGN KEY (id_lab) REFERENCES lab_komputer(id_lab) ON DELETE RESTRICT,
  CONSTRAINT fk_pem_ver FOREIGN KEY (id_petugas_verifikasi) REFERENCES users(id_user) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE detail_peminjaman (
  id_detail INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_peminjaman INT UNSIGNED NOT NULL,
  id_barang INT UNSIGNED NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  jumlah_rusak INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_pem_barang (id_peminjaman, id_barang),
  CONSTRAINT fk_det_pem FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman) ON DELETE CASCADE,
  CONSTRAINT fk_det_brg FOREIGN KEY (id_barang) REFERENCES barang_sarpras(id_barang) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE pengembalian_verifikasi (
  id_pengembalian INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_peminjaman INT UNSIGNED NOT NULL UNIQUE,
  id_petugas INT UNSIGNED NOT NULL,
  tgl_kembali DATE NOT NULL,
  kondisi_barang ENUM('Baik','Rusak') NOT NULL,
  catatan_kondisi VARCHAR(255) NULL,
  CONSTRAINT fk_kem_pem FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman) ON DELETE RESTRICT,
  CONSTRAINT fk_kem_pet FOREIGN KEY (id_petugas) REFERENCES users(id_user) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Akun demo: admin/admin123, petugas/petugas123, guru/guru123, siswa/siswa123, siswa2/siswa123
INSERT INTO users (username,password,nama_lengkap,role) VALUES
('admin','$2y$12$URZtcMx4otxphD/WZa7ScOUTSL.to/q0LraDlvsoMbtpSeDWgmT5i','Administrator Sarpras','admin'),
('petugas','$2y$12$U9rvaucggqd3puVpNQAXiOQtc4a6VjoyNehN2eari5iaSdGogptkm','Petugas Toolman Lab','petugas'),
('guru','$2y$12$YtdGFFEoMruU2WlcErwy.u0CQyfYh6xduKoYNQwlEiiFWlqUoSCJq','Bu Sari Wulandari, S.Kom','guru'),
('siswa','$2y$12$yJv9u2oX0wSRibA5l2J82ONn.iwP9vmh.vBAYVCbwpztLNUAvaeT.','Rozzy Brilliansyach','siswa'),
('siswa2','$2y$12$W9BdY5qyupz5bXP4p.KBUenlnZ0/BHHDmHI.a7GcogufBMgpQhZHG','Anindya Putri','siswa');

INSERT INTO lab_komputer (nama_lab,kapasitas,status,keterangan) VALUES
('Lab Komputer 1',36,'Tersedia','PC Core i5, AC, proyektor'),
('Lab Komputer 2',32,'Tersedia','PC Core i3, jaringan LAN'),
('Lab Multimedia',24,'Tersedia','PC desain grafis dan studio mini');

INSERT INTO barang_sarpras (nama_barang,kategori,jumlah_stok,jumlah_rusak,kondisi_awal,keterangan) VALUES
('Proyektor Epson EB-X500','Elektronik',5,0,'baik','Termasuk kabel HDMI'),
('Kamera DSLR Canon 700D','Multimedia',2,0,'baik','Dengan lensa kit 18-55mm'),
('Kabel Roll 10 Meter','Kelistrikan',8,1,'baik','4 lubang stop kontak'),
('Laptop Praktik Acer','Elektronik',10,0,'baik','Windows 11, pengisi daya'),
('Tripod Kamera','Multimedia',4,0,'baik',NULL),
('Toolkit Jaringan','Alat Praktik',6,0,'baik','Crimping tool, LAN tester, kabel UTP');

INSERT INTO peminjaman (id_user,id_lab,tgl_pinjam,tgl_rencana_kembali,jam_mulai,jam_selesai,alasan_pinjam,status_pengajuan,id_petugas_verifikasi,alasan_tolak,tgl_serah) VALUES
(4,1,CURDATE(),CURDATE(),'08:00:00','10:00:00','Latihan praktik pemrograman web','Pending',NULL,NULL,NULL),
(4,NULL,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 1 DAY),'07:00:00','15:00:00','Dokumentasi kegiatan sekolah','Approved',3,NULL,NULL),
(5,NULL,DATE_SUB(CURDATE(),INTERVAL 7 DAY),DATE_SUB(CURDATE(),INTERVAL 6 DAY),'08:00:00','12:00:00','Presentasi kelompok','Rejected',3,'Jadwal bentrok dengan kegiatan upacara',NULL);
INSERT INTO detail_peminjaman (id_peminjaman,id_barang,jumlah) VALUES (2,2,1),(2,5,1),(3,1,1);
