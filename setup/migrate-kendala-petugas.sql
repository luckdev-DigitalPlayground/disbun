-- ===================================================================
-- MIGRASI: Sistem Petugas Lapangan - Kendala Perkebunan
-- Jalankan script ini di phpMyAdmin atau MySQL terminal
-- Tanggal: 2026-07-09
-- ===================================================================

-- 1. Ubah kolom status di observasi_lapangan (tambahkan nilai 'dikerjakan')
-- Jika kolom status sudah ada dengan ENUM yang berbeda, gunakan ini:

ALTER TABLE `observasi_lapangan`
  MODIFY COLUMN `status` ENUM('baru', 'dikerjakan', 'selesai') NOT NULL DEFAULT 'baru';

-- 2. Tambah kolom untuk detail penyelesaian perbaikan
ALTER TABLE `observasi_lapangan`
  ADD COLUMN IF NOT EXISTS `foto_penyelesaian` VARCHAR(255) NULL AFTER `keterangan_selesai`,
  ADD COLUMN IF NOT EXISTS `jenis_tindakan` VARCHAR(150) NULL AFTER `foto_penyelesaian`,
  ADD COLUMN IF NOT EXISTS `kondisi_akhir` ENUM('baik','cukup_baik','perlu_tindak_lanjut') NULL AFTER `jenis_tindakan`,
  ADD COLUMN IF NOT EXISTS `tanggal_diterima` DATE NULL AFTER `kondisi_akhir`;

-- 3. Pastikan kolom petugas_id ada dan ada FK ke users
-- (biasanya sudah ada, hanya memastikan)
ALTER TABLE `observasi_lapangan`
  MODIFY COLUMN `petugas_id` INT(11) NULL;

-- 4. Buat index untuk performa query
ALTER TABLE `observasi_lapangan`
  ADD INDEX IF NOT EXISTS `idx_status` (`status`),
  ADD INDEX IF NOT EXISTS `idx_petugas_id` (`petugas_id`),
  ADD INDEX IF NOT EXISTS `idx_perkebunan_id` (`perkebunan_id`);

-- 5. View: kendala aktif dengan info perkebunan (opsional untuk reporting)
CREATE OR REPLACE VIEW `v_kendala_aktif` AS
SELECT
  ol.id,
  ol.perkebunan_id,
  p.nama_perkebunan,
  p.daerah,
  p.jenis_komoditas,
  ol.tanggal_observasi,
  ol.tipe_observasi,
  ol.deskripsi,
  ol.tingkat_keparahan,
  ol.rekomendasi,
  ol.status,
  ol.petugas_id,
  u.nama_lengkap AS nama_petugas,
  ol.tanggal_diterima,
  ol.tanggal_selesai,
  ol.keterangan_selesai,
  ol.jenis_tindakan,
  ol.kondisi_akhir
FROM `observasi_lapangan` ol
JOIN `perkebunan` p ON ol.perkebunan_id = p.id
LEFT JOIN `users` u ON ol.petugas_id = u.id
ORDER BY
  FIELD(ol.status, 'baru', 'dikerjakan', 'selesai'),
  ol.tanggal_observasi DESC;

-- 6. Periksa hasil migrasi
SELECT
  COUNT(*) AS total_observasi,
  SUM(CASE WHEN status = 'baru' THEN 1 ELSE 0 END) AS baru,
  SUM(CASE WHEN status = 'dikerjakan' THEN 1 ELSE 0 END) AS dikerjakan,
  SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
FROM `observasi_lapangan`;
