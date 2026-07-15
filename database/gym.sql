-- =====================================================
-- Gym Management System Database
-- =====================================================
CREATE DATABASE IF NOT EXISTS db_gym CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_gym;

-- ---------- USERS ----------
CREATE TABLE users (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) UNIQUE NOT NULL,
  email VARCHAR(255),
  password VARCHAR(255) NOT NULL,
  foto VARCHAR(255),
  role ENUM('admin','kasir','trainer','owner','user') NOT NULL DEFAULT 'admin',
  status ENUM('aktif','nonaktif','pending') DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  google_id VARCHAR(255) NULL UNIQUE
) ENGINE=InnoDB;

-- default password = admin123
INSERT INTO users (nama, username, password, role) VALUES
('Administrator','admin','$2y$10$e0NRZ0G6N3PqI8aMfJ3hxeKjZqV3jY7aJ8sB7nC6lO2pXkM9.x1Pq','admin'),
('Kasir Satu','kasir','$2y$10$e0NRZ0G6N3PqI8aMfJ3hxeKjZqV3jY7aJ8sB7nC6lO2pXkM9.x1Pq','kasir'),
('Owner Gym','owner','$2y$10$e0NRZ0G6N3PqI8aMfJ3hxeKjZqV3jY7aJ8sB7nC6lO2pXkM9.x1Pq','owner');

-- ---------- MEMBERSHIP (paket durasi) ----------
CREATE TABLE membership (
  id_membership INT AUTO_INCREMENT PRIMARY KEY,
  nama_paket VARCHAR(100) NOT NULL,
  durasi INT NOT NULL COMMENT 'durasi dalam hari',
  harga DECIMAL(12,2) NOT NULL,
  deskripsi TEXT,
  status ENUM('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB;

INSERT INTO membership (nama_paket, durasi, harga, deskripsi) VALUES
('Harian',1,25000,'Akses 1 hari'),
('Mingguan',7,120000,'Akses 1 minggu'),
('Bulanan',30,300000,'Akses 1 bulan'),
('3 Bulan',90,800000,'Akses 3 bulan'),
('6 Bulan',180,1500000,'Akses 6 bulan'),
('Tahunan',365,2800000,'Akses 1 tahun');

-- ---------- PAKET GYM (kelas/fasilitas) ----------
CREATE TABLE paket (
  id_paket INT AUTO_INCREMENT PRIMARY KEY,
  nama_paket VARCHAR(100) NOT NULL,
  harga DECIMAL(12,2) NOT NULL,
  fasilitas TEXT,
  deskripsi TEXT,
  status ENUM('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB;

INSERT INTO paket (nama_paket, harga, fasilitas, deskripsi) VALUES
('Basic',150000,'Gym, Loker','Paket gym dasar'),
('Premium',350000,'Gym, Loker, Kelas Yoga, Sauna','Paket gym lengkap'),
('Platinum',600000,'Semua fasilitas + Personal Trainer','Paket eksklusif');

-- ---------- TRAINER ----------
CREATE TABLE trainer (
  id_trainer INT AUTO_INCREMENT PRIMARY KEY,
  nama_trainer VARCHAR(100) NOT NULL,
  spesialisasi VARCHAR(100),
  nomor_hp VARCHAR(20),
  email VARCHAR(100),
  alamat TEXT,
  foto VARCHAR(255),
  status ENUM('aktif','nonaktif') DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO trainer (nama_trainer, spesialisasi, nomor_hp, email, alamat) VALUES
('Budi Santoso','Body Building','081234567890','budi@gym.com','Jakarta'),
('Siti Aminah','Yoga','081298765432','siti@gym.com','Bandung'),
('Andi Pratama','Cardio','085612345678','andi@gym.com','Surabaya');

-- ---------- MEMBER ----------
CREATE TABLE member (
  id_member INT AUTO_INCREMENT PRIMARY KEY,
  kode_member VARCHAR(20) UNIQUE NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  jenis_kelamin ENUM('L','P') NOT NULL,
  tanggal_lahir DATE,
  alamat TEXT,
  nomor_hp VARCHAR(20),
  email VARCHAR(100),
  foto VARCHAR(255),
  tanggal_daftar DATE NOT NULL,
  tanggal_berakhir DATE,
  membership_id INT,
  status ENUM('aktif','nonaktif') DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (membership_id) REFERENCES membership(id_membership) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO member (kode_member, nama_lengkap, jenis_kelamin, tanggal_lahir, alamat, nomor_hp, email, tanggal_daftar, tanggal_berakhir, membership_id, status) VALUES
('MBR001','Rian Hidayat','L','1995-04-12','Jl. Mawar No.1','081111111111','rian@mail.com','2025-05-01','2025-06-01',3,'aktif'),
('MBR002','Dewi Lestari','P','1998-09-20','Jl. Melati No.2','082222222222','dewi@mail.com','2025-05-10','2025-08-10',4,'aktif'),
('MBR003','Agus Wijaya','L','1990-01-15','Jl. Kenanga No.3','083333333333','agus@mail.com','2025-04-01','2025-05-01',3,'nonaktif');

-- ---------- PEMBAYARAN ----------
CREATE TABLE pembayaran (
  id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
  member_id INT NOT NULL,
  paket_id INT,
  membership_id INT,
  tanggal_bayar DATE NOT NULL,
  jumlah_bayar DECIMAL(12,2) NOT NULL,
  metode_pembayaran ENUM('cash','transfer','qris') NOT NULL,
  keterangan TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (member_id) REFERENCES member(id_member) ON DELETE CASCADE,
  FOREIGN KEY (paket_id) REFERENCES paket(id_paket) ON DELETE SET NULL,
  FOREIGN KEY (membership_id) REFERENCES membership(id_membership) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO pembayaran (member_id, membership_id, tanggal_bayar, jumlah_bayar, metode_pembayaran, keterangan) VALUES
(1,3,'2025-05-01',300000,'cash','Pembayaran bulanan'),
(2,4,'2025-05-10',800000,'transfer','Pembayaran 3 bulan'),
(3,3,'2025-04-01',300000,'qris','Pembayaran bulanan');

-- ---------- ABSENSI MEMBER ----------
CREATE TABLE absensi (
  id_absensi INT AUTO_INCREMENT PRIMARY KEY,
  member_id INT NOT NULL,
  tanggal DATE NOT NULL,
  jam_masuk TIME,
  jam_keluar TIME,
  status ENUM('hadir','selesai') DEFAULT 'hadir',
  FOREIGN KEY (member_id) REFERENCES member(id_member) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- ABSENSI TRAINER ----------
CREATE TABLE absensi_trainer (
  id_absensi_trainer INT AUTO_INCREMENT PRIMARY KEY,
  trainer_id INT NOT NULL,
  tanggal DATE NOT NULL,
  jam_masuk TIME,
  jam_keluar TIME,
  FOREIGN KEY (trainer_id) REFERENCES trainer(id_trainer) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- JADWAL LATIHAN ----------
CREATE TABLE jadwal (
  id_jadwal INT AUTO_INCREMENT PRIMARY KEY,
  trainer_id INT NOT NULL,
  nama_kelas VARCHAR(100) NOT NULL,
  hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  kapasitas INT DEFAULT 20,
  FOREIGN KEY (trainer_id) REFERENCES trainer(id_trainer) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO jadwal (trainer_id, nama_kelas, hari, jam_mulai, jam_selesai, kapasitas) VALUES
(1,'Body Building','Senin','08:00:00','10:00:00',15),
(2,'Yoga','Selasa','07:00:00','08:30:00',20),
(3,'Cardio','Rabu','17:00:00','18:30:00',25),
(2,'Zumba','Jumat','18:00:00','19:30:00',30),
(1,'Crossfit','Sabtu','09:00:00','11:00:00',15);
