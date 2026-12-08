-- ============================================================
-- Database: db_belajar_bindo (Versi 10 PRO — 1 Web Uji Coba)
-- 3 Portal Terintegrasi (Siswa, Guru Terisolasi, Tata Usaha)
-- Fitur: Multi-Mapel, Master Rombel (X-A, X-B, dst.), Identitas Sekolah
-- ============================================================

CREATE DATABASE IF NOT EXISTS db_belajar_bindo
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_belajar_bindo;

DROP TABLE IF EXISTS absensi_siswa;
DROP TABLE IF EXISTS data_siswa;
DROP TABLE IF EXISTS glosarium;

CREATE TABLE IF NOT EXISTS pengaturan_sekolah (
  id TINYINT PRIMARY KEY DEFAULT 1,
  nama_sekolah VARCHAR(150) NOT NULL DEFAULT 'SMA Negeri 1 Unggulan',
  tahun_ajaran VARCHAR(30) NOT NULL DEFAULT '2026/2027'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  mata_pelajaran VARCHAR(100) NOT NULL DEFAULT 'Bahasa Indonesia',
  nip VARCHAR(50) NULL,
  kode_guru VARCHAR(20) NULL UNIQUE,
  role ENUM('admin', 'tu', 'guru') NOT NULL DEFAULT 'guru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kelas (
  id TINYINT AUTO_INCREMENT PRIMARY KEY,
  tingkat ENUM('X', 'XI', 'XII') NOT NULL UNIQUE,
  judul_fase VARCHAR(100) NOT NULL,
  deskripsi TEXT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rombel (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kelas_id TINYINT NOT NULL,
  nama_rombel VARCHAR(30) NOT NULL UNIQUE,
  CONSTRAINT fk_rombel_kelas FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bab_materi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kelas_id TINYINT NOT NULL,
  created_by INT NULL,
  urutan TINYINT NOT NULL DEFAULT 1,
  judul_bab VARCHAR(150) NOT NULL,
  tujuan_pembelajaran TEXT NULL,
  ringkasan_konsep LONGTEXT NULL,
  contoh_teks LONGTEXT NULL,
  url_media VARCHAR(500) NULL,
  gambar_materi VARCHAR(255) NULL,
  file_dokumen VARCHAR(255) NULL,
  tipe_dokumen VARCHAR(20) NULL,
  is_published BOOLEAN NOT NULL DEFAULT TRUE,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_bab_kelas FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
  CONSTRAINT fk_bab_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bank_soal (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bab_id INT NOT NULL,
  pertanyaan TEXT NOT NULL,
  teks_kutipan TEXT NULL,
  opsi_a VARCHAR(255) NOT NULL,
  opsi_b VARCHAR(255) NOT NULL,
  opsi_c VARCHAR(255) NOT NULL,
  opsi_d VARCHAR(255) NOT NULL,
  kunci_jawaban ENUM('A', 'B', 'C', 'D') NOT NULL,
  pembahasan TEXT NOT NULL,
  CONSTRAINT fk_soal_bab FOREIGN KEY (bab_id) REFERENCES bab_materi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hasil_kuis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bab_id INT NOT NULL,
  nama_siswa VARCHAR(100) NOT NULL,
  rombel VARCHAR(30) NOT NULL,
  jumlah_benar TINYINT NOT NULL,
  total_soal TINYINT NOT NULL,
  skor DECIMAL(5,2) NOT NULL,
  dikerjakan_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hasil_bab FOREIGN KEY (bab_id) REFERENCES bab_materi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO pengaturan_sekolah (id, nama_sekolah, tahun_ajaran) VALUES (1, 'SMA Negeri 1 Unggulan', '2026/2027');

INSERT IGNORE INTO users (id, username, password_hash, nama_lengkap, mata_pelajaran, nip, kode_guru, role) VALUES
(1, 'guru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dra. Siti Aminah, M.Pd.', 'Bahasa Indonesia', '198504122010012008', 'GR-BINDO1', 'guru'),
(2, 'tu',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staf Tata Usaha Sekolah', '-', '199001012015021001', NULL, 'tu');

INSERT IGNORE INTO kelas (id, tingkat, judul_fase, deskripsi) VALUES
(1, 'X',   'Fase E — Kelas X',   'Modul pembelajaran, salindia materi, dan evaluasi untuk tingkat Kelas X SMA.'),
(2, 'XI',  'Fase F — Kelas XI',  'Modul pembelajaran, salindia materi, dan evaluasi untuk tingkat Kelas XI SMA.'),
(3, 'XII', 'Fase F — Kelas XII', 'Modul pembelajaran, salindia materi, dan evaluasi untuk tingkat Kelas XII SMA.');

INSERT IGNORE INTO rombel (kelas_id, nama_rombel) VALUES
(1, 'X-A'), (1, 'X-B'), (1, 'X-C'),
(2, 'XI-A'), (2, 'XI-B'), (2, 'XI-C'),
(3, 'XII-A'), (3, 'XII-B'), (3, 'XII-C');
