-- ============================================================
-- TABEL PENGADUAN MASYARAKAT
-- Jalankan query ini di phpMyAdmin atau MySQL CLI
-- ============================================================

USE disbun_db;

CREATE TABLE IF NOT EXISTS pengaduan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  no_hp VARCHAR(20),
  kategori ENUM('informasi','layanan','pengaduan','saran') DEFAULT 'pengaduan',
  subjek VARCHAR(500) NOT NULL,
  pesan TEXT NOT NULL,
  status ENUM('baru','diproses','selesai') DEFAULT 'baru',
  balasan TEXT,
  dibalas_oleh VARCHAR(100),
  dibalas_pada DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data
INSERT INTO pengaduan (nama, email, no_hp, kategori, subjek, pesan, status) VALUES
('Ahmad Syahri', 'ahmad@email.com', '081234567890', 'informasi', 'Informasi Program Bantuan Bibit', 'Saya ingin mengetahui lebih lanjut tentang program bantuan bibit kelapa untuk petani kecil di Minahasa Selatan. Apa saja syarat untuk mendaftar?', 'baru'),
('Maria Wulandari', 'maria@email.com', '082345678901', 'saran', 'Saran Peningkatan Website', 'Sebaiknya website dilengkapi dengan fitur pelacakan status pengajuan bantuan agar petani bisa memantau perkembangan pengajuannya.', 'diproses'),
('Robert Sondakh', 'robert@email.com', '083456789012', 'pengaduan', 'Laporan Hama Cengkeh di Desa Walintang', 'Terdapat serangan hama serius pada kebun cengkeh di Desa Walintang. Mohon agar petugas lapangan segera melakukan pemeriksaan.', 'selesai');
