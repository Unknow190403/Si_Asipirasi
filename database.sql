-- ============================================================
-- Sistem Informasi Arsiparis - Database
-- Import file ini lewat phpMyAdmin (pilih database kosong dulu)
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS log_aktivitas, peminjaman, disposisi, surat_keluar, surat_masuk,
  arsip, klasifikasi_arsip, users, unit_kerja, role_permissions, permissions, roles;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_role VARCHAR(50) NOT NULL UNIQUE,
  deskripsi VARCHAR(150) NULL
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_permission VARCHAR(60) NOT NULL UNIQUE,
  deskripsi VARCHAR(150) NULL
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id INT NOT NULL,
  permission_id INT NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE unit_kerja (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_unit VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role_id INT NOT NULL,
  unit_kerja_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id),
  FOREIGN KEY (unit_kerja_id) REFERENCES unit_kerja(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE klasifikasi_arsip (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  masa_retensi_tahun INT NOT NULL DEFAULT 5
) ENGINE=InnoDB;

CREATE TABLE arsip (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_arsip VARCHAR(30) NOT NULL UNIQUE,
  judul VARCHAR(200) NOT NULL,
  klasifikasi_id INT NOT NULL,
  tanggal_arsip DATE NOT NULL,
  lokasi_fisik VARCHAR(100) NULL,
  file_path VARCHAR(255) NULL,
  status ENUM('Aktif','Inaktif','Dipinjam','Musnah') NOT NULL DEFAULT 'Aktif',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (klasifikasi_id) REFERENCES klasifikasi_arsip(id),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE surat_masuk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  no_surat VARCHAR(60) NOT NULL,
  pengirim VARCHAR(120) NOT NULL,
  perihal VARCHAR(200) NOT NULL,
  tanggal_terima DATE NOT NULL,
  file_path VARCHAR(255) NULL,
  created_by INT NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE surat_keluar (
  id INT AUTO_INCREMENT PRIMARY KEY,
  no_surat VARCHAR(60) NOT NULL,
  tujuan VARCHAR(120) NOT NULL,
  perihal VARCHAR(200) NOT NULL,
  tanggal_kirim DATE NOT NULL,
  file_path VARCHAR(255) NULL,
  created_by INT NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE disposisi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  surat_masuk_id INT NOT NULL,
  dari_user INT NOT NULL,
  ke_user INT NOT NULL,
  instruksi TEXT NOT NULL,
  status ENUM('Baru','Selesai') NOT NULL DEFAULT 'Baru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (surat_masuk_id) REFERENCES surat_masuk(id) ON DELETE CASCADE,
  FOREIGN KEY (dari_user) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (ke_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  arsip_id INT NOT NULL,
  user_id INT NOT NULL,
  keperluan VARCHAR(200) NULL,
  tgl_pinjam DATE NOT NULL,
  tgl_kembali DATE NULL,
  status ENUM('Diajukan','Disetujui','Ditolak','Dikembalikan') NOT NULL DEFAULT 'Diajukan',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (arsip_id) REFERENCES arsip(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE log_aktivitas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  aktivitas VARCHAR(255) NOT NULL,
  waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------- DATA AWAL ----------------
INSERT INTO roles (id, nama_role, deskripsi) VALUES
(1,'Admin','Mengelola pengguna, role, hak akses, dan data master'),
(2,'Arsiparis','Mengelola arsip, surat, dan memproses peminjaman'),
(3,'Pimpinan','Melihat arsip dan laporan, memberi disposisi'),
(4,'Pegawai','Mencari arsip dan mengajukan peminjaman');

INSERT INTO permissions (nama_permission, deskripsi) VALUES
('user.view','Lihat pengguna'),('user.create','Tambah pengguna'),('user.update','Ubah pengguna'),('user.delete','Hapus pengguna'),
('role.view','Lihat role'),('role.create','Tambah role'),('role.update','Ubah role'),('role.delete','Hapus role'),
('rbac.manage','Atur hak akses role'),
('unit.view','Lihat unit kerja'),('unit.create','Tambah unit kerja'),('unit.update','Ubah unit kerja'),('unit.delete','Hapus unit kerja'),
('klasifikasi.view','Lihat klasifikasi'),('klasifikasi.create','Tambah klasifikasi'),('klasifikasi.update','Ubah klasifikasi'),('klasifikasi.delete','Hapus klasifikasi'),
('arsip.view','Lihat arsip'),('arsip.create','Tambah arsip'),('arsip.update','Ubah arsip'),('arsip.delete','Hapus arsip'),('arsip.download','Unduh file arsip'),
('surat_masuk.view','Lihat surat masuk'),('surat_masuk.create','Tambah surat masuk'),('surat_masuk.update','Ubah surat masuk'),('surat_masuk.delete','Hapus surat masuk'),
('surat_keluar.view','Lihat surat keluar'),('surat_keluar.create','Tambah surat keluar'),('surat_keluar.update','Ubah surat keluar'),('surat_keluar.delete','Hapus surat keluar'),
('disposisi.view','Lihat disposisi'),('disposisi.create','Buat disposisi'),('disposisi.viewall','Lihat semua disposisi'),
('peminjaman.view','Lihat peminjaman'),('peminjaman.create','Ajukan peminjaman'),('peminjaman.update','Proses peminjaman'),('peminjaman.viewall','Lihat semua peminjaman'),
('laporan.view','Lihat laporan'),
('log.view','Lihat log aktivitas');

-- Admin
INSERT INTO role_permissions SELECT 1, id FROM permissions WHERE
  nama_permission LIKE 'user.%' OR nama_permission LIKE 'role.%' OR nama_permission LIKE 'unit.%' OR nama_permission LIKE 'klasifikasi.%'
  OR nama_permission IN ('rbac.manage','arsip.view','arsip.download','surat_masuk.view','surat_keluar.view','disposisi.view','disposisi.viewall',
                         'peminjaman.view','peminjaman.viewall','laporan.view','log.view');
-- Arsiparis
INSERT INTO role_permissions SELECT 2, id FROM permissions WHERE
  nama_permission LIKE 'klasifikasi.%' OR nama_permission LIKE 'arsip.%' OR nama_permission LIKE 'surat_masuk.%' OR nama_permission LIKE 'surat_keluar.%'
  OR nama_permission IN ('unit.view','disposisi.view','peminjaman.view','peminjaman.update','peminjaman.viewall','laporan.view');
-- Pimpinan
INSERT INTO role_permissions SELECT 3, id FROM permissions WHERE
  nama_permission IN ('klasifikasi.view','arsip.view','arsip.download','surat_masuk.view','surat_keluar.view',
                      'disposisi.view','disposisi.create','disposisi.viewall','peminjaman.view','peminjaman.viewall','laporan.view');
-- Pegawai
INSERT INTO role_permissions SELECT 4, id FROM permissions WHERE
  nama_permission IN ('klasifikasi.view','arsip.view','peminjaman.view','peminjaman.create');

INSERT INTO unit_kerja (id, nama_unit) VALUES
(1,'Sekretariat'),(2,'Bagian Keuangan'),(3,'Bagian Kepegawaian'),(4,'Bagian Umum');

-- Semua akun demo memakai password: password
INSERT INTO users (id, nama, email, password, role_id, unit_kerja_id) VALUES
(1,'Administrator','admin@arsip.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',1,1),
(2,'Siti Arsiparis','arsiparis@arsip.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',2,1),
(3,'Drs. Budi Pimpinan','pimpinan@arsip.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',3,1),
(4,'Andi Pegawai','pegawai@arsip.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',4,2);

INSERT INTO klasifikasi_arsip (id, kode, nama, masa_retensi_tahun) VALUES
(1,'KU','Keuangan',10),(2,'KP','Kepegawaian',15),(3,'HK','Hukum dan Peraturan',10),(4,'UM','Umum dan Perlengkapan',5);

INSERT INTO arsip (kode_arsip, judul, klasifikasi_id, tanggal_arsip, lokasi_fisik, status, created_by) VALUES
('KU/2016/001','Laporan Keuangan Tahunan 2016',1,'2016-12-31','Rak A-01 Box 3','Aktif',2),
('KP/2020/014','SK Pengangkatan Pegawai Tetap 2020',2,'2020-03-15','Rak B-02 Box 1','Aktif',2),
('HK/2019/003','Peraturan Internal Instansi 2019',3,'2019-07-01','Rak C-01 Box 2','Aktif',2),
('UM/2018/021','Inventaris Perlengkapan Kantor 2018',4,'2018-01-20','Rak D-03 Box 5','Aktif',2),
('UM/2015/007','Berita Acara Serah Terima Gedung',4,'2015-05-10','Rak D-01 Box 1','Inaktif',2);

INSERT INTO surat_masuk (no_surat, pengirim, perihal, tanggal_terima, created_by) VALUES
('123/DIKNAS/XI/2026','Dinas Pendidikan','Undangan rapat koordinasi kearsipan','2026-11-20',2),
('045/BKD/XI/2026','Badan Kepegawaian Daerah','Permintaan data pegawai','2026-11-25',2);

INSERT INTO surat_keluar (no_surat, tujuan, perihal, tanggal_kirim, created_by) VALUES
('001/SEKR/XI/2026','Dinas Pendidikan','Konfirmasi kehadiran rapat','2026-11-22',2);

INSERT INTO disposisi (surat_masuk_id, dari_user, ke_user, instruksi, status) VALUES
(1,3,2,'Mohon siapkan bahan paparan kearsipan.','Baru');

INSERT INTO peminjaman (arsip_id, user_id, keperluan, tgl_pinjam, status) VALUES
(2,4,'Verifikasi data kepegawaian','2026-12-01','Diajukan');
