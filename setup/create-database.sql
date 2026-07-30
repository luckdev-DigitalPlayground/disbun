-- Buat Database
CREATE DATABASE IF NOT EXISTS disbun_db;
USE disbun_db;

-- Tabel Berita
CREATE TABLE IF NOT EXISTS berita (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    date DATE NOT NULL,
    content LONGTEXT NOT NULL,
    image VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Admin (untuk multiple admin nantinya)
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Admin Default
INSERT INTO admin_users (username, password, email) 
VALUES ('admin', '$2y$10$Y9.p8V8n.w5QX0oL7k5KOu6w8B0F2X3Z9Y8V7W6Q5P4O3N2M1L0K9J8', 'admin@disbun.id');

-- Index untuk performa
CREATE INDEX idx_category ON berita(category);
CREATE INDEX idx_date ON berita(date DESC);

-- ============================================================
-- TABEL-TABEL UNTUK MODUL SIG (SISTEM INFORMASI GEOGRAFIS)
-- ============================================================

-- Tabel Master Perkebunan
CREATE TABLE IF NOT EXISTS perkebunan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_perkebunan VARCHAR(255) NOT NULL UNIQUE,
    jenis_komoditas VARCHAR(100) NOT NULL,
    luas_area DECIMAL(10, 2) NOT NULL COMMENT 'dalam hektar',
    daerah ENUM('Manado', 'Bitung', 'Tomohon', 'Minahasa', 'Minahasa Utara', 'Minahasa Tenggara', 'Kepulauan Sangihe', 'Kepulauan Talaud') NOT NULL,
    status_lahan ENUM('aktif', 'idle', 'rehabilitasi') DEFAULT 'aktif',
    kepemilikan ENUM('pemerintah', 'swasta', 'petani') NOT NULL,
    tahun_tanam INT NULL,
    varietas VARCHAR(100) NULL,
    pemilik_nama VARCHAR(255) NULL,
    pemilik_kontak VARCHAR(20) NULL,
    pemilik_email VARCHAR(100) NULL,
    deskripsi TEXT NULL,
    foto_perkebunan VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Polygon/Area Perkebunan (untuk digitalisasi area di peta)
CREATE TABLE IF NOT EXISTS perkebunan_polygon (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perkebunan_id INT NOT NULL,
    polygon_geojson LONGTEXT NOT NULL COMMENT 'GeoJSON format untuk polygon',
    koordinat_pusat POINT NOT NULL COMMENT 'Titik pusat koordinat',
    luas_terukur DECIMAL(10, 2) NULL COMMENT 'Luas dari hasil digitalisasi',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (perkebunan_id) REFERENCES perkebunan(id) ON DELETE CASCADE,
    SPATIAL INDEX sp_idx_pusat (koordinat_pusat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Titik Koordinat Perkebunan
CREATE TABLE IF NOT EXISTS perkebunan_koordinat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perkebunan_id INT NOT NULL,
    tipe_titik ENUM('pusat', 'batas', 'landmark', 'akses') DEFAULT 'pusat',
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    koordinat POINT NOT NULL,
    elevasi DECIMAL(8, 2) NULL COMMENT 'ketinggian dalam meter',
    deskripsi VARCHAR(255) NULL,
    foto VARCHAR(255) NULL,
    input_method ENUM('manual', 'gps', 'digitasi') DEFAULT 'manual',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (perkebunan_id) REFERENCES perkebunan(id) ON DELETE CASCADE,
    SPATIAL INDEX sp_idx_koordinat (koordinat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Layer/Lapisan Peta
CREATE TABLE IF NOT EXISTS peta_layer (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_layer VARCHAR(100) NOT NULL UNIQUE,
    tipe_layer ENUM('perkebunan', 'jalan', 'batas_admin', 'cuaca', 'observasi', 'custom') NOT NULL,
    deskripsi TEXT NULL,
    warna_layer VARCHAR(7) DEFAULT '#2F8F46' COMMENT 'Hex color untuk layer',
    icon_layer VARCHAR(100) NULL COMMENT 'nama icon atau URL',
    is_visible TINYINT DEFAULT 1,
    urutan INT DEFAULT 0 COMMENT 'urutan tampil di UI',
    geojson_data LONGTEXT NULL COMMENT 'Data GeoJSON statis jika ada',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Observasi Lapangan (hasil monitoring dari lapang)
CREATE TABLE IF NOT EXISTS observasi_lapangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perkebunan_id INT NOT NULL,
    tanggal_observasi DATE NOT NULL,
    jam_observasi TIME NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    koordinat POINT NOT NULL,
    tipe_observasi ENUM('kondisi_tanaman', 'hama_penyakit', 'cuaca', 'aktivitas', 'maintenance') NOT NULL,
    deskripsi TEXT NOT NULL,
    tingkat_keparahan ENUM('rendah', 'sedang', 'tinggi') NULL,
    rekomendasi TEXT NULL,
    foto VARCHAR(255) NULL,
    petugas_nama VARCHAR(100) NULL,
    petugas_kontak VARCHAR(20) NULL,
    status ENUM('baru', 'proses', 'selesai') DEFAULT 'baru',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (perkebunan_id) REFERENCES perkebunan(id) ON DELETE CASCADE,
    SPATIAL INDEX sp_idx_observasi (koordinat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel History Perubahan Data SIG
CREATE TABLE IF NOT EXISTS sig_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perkebunan_id INT NULL,
    tipe_perubahan VARCHAR(100) NOT NULL,
    deskripsi TEXT NULL,
    data_lama LONGTEXT NULL,
    data_baru LONGTEXT NULL,
    user_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (perkebunan_id) REFERENCES perkebunan(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index untuk optimasi query SIG
CREATE INDEX idx_perkebunan_daerah ON perkebunan(daerah);
CREATE INDEX idx_perkebunan_status ON perkebunan(status_lahan);
CREATE INDEX idx_perkebunan_komoditas ON perkebunan(jenis_komoditas);
CREATE INDEX idx_observasi_tanggal ON observasi_lapangan(tanggal_observasi);
CREATE INDEX idx_layer_visible ON peta_layer(is_visible);

-- Tabel Riwayat Distribusi Bantuan
CREATE TABLE IF NOT EXISTS distribusi_bantuan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perkebunan_id INT NOT NULL,
    jenis_bantuan VARCHAR(100) NOT NULL,
    tanggal_bantuan DATE NOT NULL,
    jumlah_bantuan VARCHAR(100) NULL,
    status_penyaluran ENUM('direncanakan', 'dikirim', 'diterima') DEFAULT 'direncanakan',
    diberikan_oleh VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (perkebunan_id) REFERENCES perkebunan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_bantuan_perkebunan ON distribusi_bantuan(perkebunan_id);

