-- ============================================================================
-- Database: db_spmb_taliabu
-- Proyek  : Sistem Informasi Penerimaan Murid Baru (SPMB) Berbasis Web
-- Sekolah : SMK Negeri 2 Pulau Taliabu
-- Engine  : MySQL 8.0 (InnoDB / utf8mb4)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `db_spmb_taliabu`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_spmb_taliabu`;

-- ----------------------------------------------------------------------------
-- 1. Tabel users (Akun Login Admin/Panitia & Calon Siswa)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'siswa') NOT NULL DEFAULT 'siswa',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel jurusan (Master Jurusan & Kuota)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jurusan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_jurusan` VARCHAR(20) NOT NULL,
  `nama_jurusan` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `kuota` INT UNSIGNED NOT NULL DEFAULT 35,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jurusan_kode` (`kode_jurusan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel pendaftaran (Biodata, Pilihan Jurusan, Status Berkas & Seleksi)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pendaftaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `jurusan_id` INT UNSIGNED NOT NULL,
  `no_pendaftaran` VARCHAR(30) NOT NULL,
  `nisn` VARCHAR(20) NOT NULL,
  `nik` VARCHAR(20) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `jenis_kelamin` ENUM('L', 'P') NOT NULL,
  `tempat_lahir` VARCHAR(100) NOT NULL,
  `tanggal_lahir` DATE NOT NULL,
  `agama` VARCHAR(30) NOT NULL,
  `alamat` TEXT NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `nama_ayah` VARCHAR(100) NOT NULL,
  `pekerjaan_ayah` VARCHAR(100) NOT NULL,
  `nama_ibu` VARCHAR(100) NOT NULL,
  `pekerjaan_ibu` VARCHAR(100) NOT NULL,
  `no_hp_ortu` VARCHAR(20) NOT NULL,
  `asal_sekolah` VARCHAR(120) NOT NULL,
  `tahun_lulus` YEAR NOT NULL,
  `nilai_rata_rapor` DECIMAL(5,2) NULL DEFAULT NULL,
  `status_pendaftaran` ENUM('draft', 'menunggu_verifikasi', 'perlu_perbaikan', 'terverifikasi') NOT NULL DEFAULT 'draft',
  `catatan_verifikasi` TEXT NULL,
  `diverifikasi_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `tanggal_verifikasi` DATETIME NULL DEFAULT NULL,
  `status_seleksi` ENUM('belum_diseleksi', 'diterima', 'tidak_diterima') NOT NULL DEFAULT 'belum_diseleksi',
  `catatan_seleksi` TEXT NULL,
  `diseleksi_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `tanggal_seleksi` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pendaftaran_user` (`user_id`),
  UNIQUE KEY `uq_pendaftaran_nomor` (`no_pendaftaran`),
  UNIQUE KEY `uq_pendaftaran_nisn` (`nisn`),
  KEY `idx_pendaftaran_jurusan` (`jurusan_id`),
  KEY `idx_pendaftaran_status` (`status_pendaftaran`, `status_seleksi`),
  CONSTRAINT `fk_pendaftaran_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pendaftaran_jurusan`
    FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pendaftaran_verifikator`
    FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pendaftaran_penyeleksi`
    FOREIGN KEY (`diseleksi_oleh`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel dokumen_pendaftaran (5 Dokumen Wajib Calon Siswa)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `dokumen_pendaftaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pendaftaran_id` INT UNSIGNED NOT NULL,
  `jenis_dokumen` ENUM('pas_foto', 'kk', 'akta_kelahiran', 'ijazah_skl', 'rapor_smp') NOT NULL,
  `nama_file` VARCHAR(255) NOT NULL,
  `ukuran_file` INT UNSIGNED NOT NULL DEFAULT 0,
  `status_verifikasi` ENUM('menunggu', 'valid', 'ditolak') NOT NULL DEFAULT 'menunggu',
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pendaftaran_jenis_dokumen` (`pendaftaran_id`, `jenis_dokumen`),
  CONSTRAINT `fk_dokumen_pendaftaran`
    FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabel pertanyaan_seleksi (Pertanyaan Tanya Jawab Tertulis - Opsi B)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pertanyaan_seleksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `urutan` INT UNSIGNED NOT NULL DEFAULT 1,
  `pertanyaan` TEXT NOT NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabel jawaban_seleksi (Jawaban Calon Siswa atas Pertanyaan Tertulis)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jawaban_seleksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pendaftaran_id` INT UNSIGNED NOT NULL,
  `pertanyaan_id` INT UNSIGNED NOT NULL,
  `jawaban` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pendaftaran_pertanyaan` (`pendaftaran_id`, `pertanyaan_id`),
  CONSTRAINT `fk_jawaban_pendaftaran`
    FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_jawaban_pertanyaan`
    FOREIGN KEY (`pertanyaan_id`) REFERENCES `pertanyaan_seleksi` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Tabel pengaturan_spmb (Pengaturan Global Sekolah)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengaturan_spmb` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_sekolah` VARCHAR(150) NOT NULL DEFAULT 'SMK Negeri 2 Pulau Taliabu',
  `tahun_ajaran` VARCHAR(20) NOT NULL DEFAULT '2026/2027',
  `status_pendaftaran` ENUM('buka', 'tutup') NOT NULL DEFAULT 'buka',
  `status_pengumuman` ENUM('sembunyi', 'tampil') NOT NULL DEFAULT 'sembunyi',
  `pesan_pengumuman` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Tabel galeri (Struktur Galeri Sekolah yang Mudah Diisi Panitia)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `galeri` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(120) NOT NULL,
  `kategori` ENUM('lingkungan_sekolah', 'kegiatan_jurusan', 'fasilitas', 'prestasi', 'lainnya') NOT NULL DEFAULT 'lingkungan_sekolah',
  `keterangan` TEXT NULL,
  `nama_file` VARCHAR(255) NOT NULL,
  `is_ilustrasi` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `diunggah_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_galeri_kategori_status` (`kategori`, `status`),
  CONSTRAINT `fk_galeri_user`
    FOREIGN KEY (`diunggah_oleh`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL (SEED DATA)
-- ============================================================================

-- Akun Admin Default (Password awal: admin123 — segera ubah setelah login!)
INSERT IGNORE INTO `users` (`id`, `nama_lengkap`, `email`, `no_hp`, `password`, `role`) VALUES
(1, 'Panitia SPMB SMKN 2 Pulau Taliabu', 'admin@smkn2taliabu.sch.id', '081234567890', '$2y$10$6AepItC2sLXVFCpBiKN9OObQK/ACYrhytok0z0KKt0sw8mNiac2jS', 'admin');

-- 3 Jurusan Resmi SMK Negeri 2 Pulau Taliabu (Kuota awal masing-masing 35)
INSERT IGNORE INTO `jurusan` (`id`, `kode_jurusan`, `nama_jurusan`, `deskripsi`, `kuota`, `status`) VALUES
(1, 'ATPH', 'Agribisnis Tanaman Pangan dan Hortikultura', 'Jurusan pertanian yang fokus pada cara menanam, merawat, hingga memanen tanaman pangan (padi, jagung, dll.) dan tanaman hortikultura (sayur, buah, dan bunga).', 35, 'aktif'),
(2, 'APHP', 'Agribisnis Pengolahan Hasil Pertanian', 'Jurusan pertanian yang fokus pada pengolahan pascapanen menjadi produk bernilai jual (seperti keripik, yoghurt, selai), teknik pengemasan, hingga pemasarannya.', 35, 'aktif'),
(3, 'OTKP', 'Otomatisasi dan Tata Kelola Perkantoran', 'Jurusan perkantoran modern yang fokus pada surat-menyurat, manajemen arsip, komputer perkantoran, layanan tamu, serta tata kelola administrasi berbasis digital.', 35, 'aktif');

-- Contoh Pertanyaan Seleksi Tanya Jawab Tertulis (Opsi B)
INSERT IGNORE INTO `pertanyaan_seleksi` (`id`, `urutan`, `pertanyaan`, `status`) VALUES
(1, 1, 'Apa alasan Anda memilih bersekolah di SMK Negeri 2 Pulau Taliabu?', 'aktif'),
(2, 2, 'Mengapa Anda memilih jurusan tersebut, dan apa minat atau pengalaman Anda di bidang itu?', 'aktif'),
(3, 3, 'Apakah Anda bersedia mematuhi seluruh tata tertib sekolah serta mengikuti kegiatan praktik kejuruan dengan sungguh-sungguh?', 'aktif'),
(4, 4, 'Apa rencana atau cita-cita Anda setelah lulus dari SMK Negeri 2 Pulau Taliabu?', 'aktif');

-- Pengaturan Awal SPMB
INSERT IGNORE INTO `pengaturan_spmb` (`id`, `nama_sekolah`, `tahun_ajaran`, `status_pendaftaran`, `status_pengumuman`, `pesan_pengumuman`) VALUES
(1, 'SMK Negeri 2 Pulau Taliabu', '2026/2027', 'buka', 'sembunyi', 'Selamat kepada calon murid baru yang dinyatakan DITERIMA. Silakan melakukan daftar ulang ke sekretariat Panitia SPMB SMK Negeri 2 Pulau Taliabu dengan membawa Bukti Kelulusan dan dokumen asli.');
