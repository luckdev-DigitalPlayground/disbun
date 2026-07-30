-- ============================================================
-- INITIALIZE LAYER DATA UNTUK MODUL SIG
-- Jalankan script ini setelah create-database.sql
-- ============================================================

-- Clear existing data (jika ada)
TRUNCATE TABLE peta_layer;

-- Insert Layer Default
INSERT INTO peta_layer (nama_layer, tipe_layer, deskripsi, warna_layer, icon_layer, is_visible, urutan) VALUES
('Perkebunan', 'perkebunan', 'Layer titik perkebunan dan area', '#2F8F46', '🌿', 1, 1),
('Observasi Lapangan', 'observasi', 'Layer observasi dan monitoring lapangan', '#ff9800', '📍', 1, 2),
('Jalan/Akses', 'jalan', 'Jaringan jalan akses perkebunan', '#666666', '🛣️', 0, 3),
('Batas Administratif', 'batas_admin', 'Batas desa, kecamatan, kabupaten', '#0066cc', '📍', 0, 4),
('Area Kritis', 'custom', 'Area dengan masalah/hama tinggi', '#d32f2f', '⚠️', 1, 5),
('Area Produktif', 'custom', 'Area dengan produktivitas tinggi', '#00aa00', '✓', 0, 6);

-- Insert Sample Perkebunan Data (Sulawesi Utara - nearby Manado area)
-- Koordinat referensi: Manado -1.4748, 124.7144

INSERT INTO perkebunan (nama_perkebunan, jenis_komoditas, luas_area, daerah, status_lahan, kepemilikan, tahun_tanam, varietas, pemilik_nama, pemilik_kontak, pemilik_email, deskripsi) VALUES
('Perkebunan Kelapa Sawit Timur', 'Kelapa Sawit', 500.50, 'Manado', 'aktif', 'swasta', 2005, 'Dura', 'PT Sinar Mas', '08123456789', 'pt.sinarmas@example.com', 'Perkebunan kelapa sawit terbesar di Sulawesi Utara'),
('Perkebunan Karet Bulungan', 'Karet', 250.00, 'Minahasa Utara', 'aktif', 'petani', 2008, 'PB 260', 'Kelompok Tani Satu', '08234567890', 'keltan1@example.com', 'Perkebunan karet rakyat dengan sistem agroforestri'),
('Perkebunan Kakao Minahasa', 'Kakao', 150.75, 'Minahasa', 'aktif', 'pemerintah', 2010, 'Ferrero', 'Dinas Perkebunan', '08345678901', 'perkebunan@manado.go.id', 'Perkebunan kakao organik milik dinas'),
('Perkebunan Kelapa Dalam Talaud', 'Kelapa Dalam', 180.25, 'Kepulauan Talaud', 'rehabilitasi', 'petani', 2002, 'Lokal', 'Budi Santoso', '08456789012', 'budi@example.com', 'Perkebunan kelapa dalam sedang dalam rehabilitasi'),
('Perkebunan Cengkeh Ternate', 'Cengkeh', 120.00, 'Kepulauan Sangihe', 'idle', 'swasta', 1998, 'Lokal', 'PT Spice Trade', '08567890123', 'pt.spice@example.com', 'Perkebunan cengkeh sedang mengalami penyakit'),
('Perkebunan Pala Ambon Utara', 'Pala', 95.50, 'Kepulauan Sangihe', 'aktif', 'petani', 2012, 'Banda', 'Kelompok Tani Pala Ambon', '08678901234', 'keltan.pala@example.com', 'Perkebunan pala dengan hasil berkualitas tinggi'),
('Perkebunan Kelapa Sawit Barat', 'Kelapa Sawit', 420.00, 'Bitung', 'aktif', 'swasta', 2006, 'Tenera', 'PT Wilmar', '08789012345', 'pt.wilmar@example.com', 'Perkebunan kelapa sawit dengan teknologi modern'),
('Perkebunan Kakao Premium Seuseupan', 'Kakao', 200.00, 'Tomohon', 'aktif', 'swasta', 2009, 'Criollo', 'Coklat Gourmet Sulut', '08890123456', 'premium.cocoa@example.com', 'Perkebunan kakao premium untuk ekspor'),
('Perkebunan Karet Kawasan Usaha', 'Karet', 300.75, 'Minahasa Tenggara', 'aktif', 'pemerintah', 2007, 'GT1', 'Kawasan Usaha Manado', '08901234567', 'kawasan.usaha@manado.go.id', 'Perkebunan karet dalam kawasan usaha'),
('Perkebunan Kelapa Dalam Sangihe', 'Kelapa Dalam', 160.00, 'Kepulauan Sangihe', 'aktif', 'petani', 2011, 'Lokal', 'Kelompok Tani Sangihe', '09012345678', 'keltan.sangihe@example.com', 'Perkebunan kelapa dalam dengan hasil konsisten');

-- Manado area
INSERT INTO perkebunan_koordinat (perkebunan_id, tipe_titik, latitude, longitude, koordinat, deskripsi, input_method) VALUES
(1, 'pusat', 1.4800, 124.8500, POINT(124.8500, 1.4800), 'Titik pusat perkebunan', 'manual'),
(1, 'batas', 1.4750, 124.8450, POINT(124.8450, 1.4750), 'Batas Utara', 'manual'),
(1, 'batas', 1.4850, 124.8550, POINT(124.8550, 1.4850), 'Batas Selatan', 'manual'),
(1, 'akses', 1.4775, 124.8475, POINT(124.8475, 1.4775), 'Akses jalan utama', 'manual'),

(2, 'pusat', 1.4288, 124.9812, POINT(124.9812, 1.4288), 'Titik pusat perkebunan', 'manual'),
(2, 'batas', 1.4238, 124.9762, POINT(124.9762, 1.4238), 'Batas Utara', 'manual'),
(2, 'akses', 1.4338, 124.9862, POINT(124.9862, 1.4338), 'Akses jalan utama', 'manual'),

(3, 'pusat', 1.3023, 124.9123, POINT(124.9123, 1.3023), 'Titik pusat perkebunan', 'manual'),
(3, 'batas', 1.2973, 124.9073, POINT(124.9073, 1.2973), 'Batas Utara', 'manual'),

(4, 'pusat', 4.0150, 126.7550, POINT(126.7550, 4.0150), 'Titik pusat perkebunan', 'manual'),

(5, 'pusat', 3.6212, 125.4891, POINT(125.4891, 3.6212), 'Titik pusat perkebunan', 'manual'),

(6, 'pusat', 3.6894, 125.5342, POINT(125.5342, 3.6894), 'Titik pusat perkebunan', 'manual'),

(7, 'pusat', 1.4421, 125.1232, POINT(125.1232, 1.4421), 'Titik pusat perkebunan', 'manual'),
(7, 'batas', 1.4371, 125.1182, POINT(125.1182, 1.4371), 'Batas Utara', 'manual'),

(8, 'pusat', 1.3580, 124.8320, POINT(124.8320, 1.3580), 'Titik pusat perkebunan', 'manual'),

(9, 'pusat', 1.0323, 124.8112, POINT(124.8112, 1.0323), 'Titik pusat perkebunan', 'manual'),

(10, 'pusat', 3.5712, 125.4912, POINT(125.4912, 3.5712), 'Titik pusat perkebunan', 'manual');

-- Insert Sample Observasi (Pengamatan Lapangan)
INSERT INTO observasi_lapangan (perkebunan_id, tanggal_observasi, jam_observasi, latitude, longitude, koordinat, tipe_observasi, deskripsi, tingkat_keparahan, rekomendasi, petugas_nama, status) VALUES
(1, '2024-04-15', '09:30', 1.4800, 124.8500, POINT(124.8500, 1.4800), 'hama_penyakit', 'Ditemukan gejala penyakit busuk pangkal pohon pada blok 3', 'sedang', 'Lakukan sanitasi lahan dan aplikasi fungisida', 'Ahmad Wijaya', 'proses'),
(1, '2024-04-14', '14:00', 1.4750, 124.8450, POINT(124.8450, 1.4750), 'kondisi_tanaman', 'Tanaman terlihat sehat, pemupukan teratur', 'rendah', 'Lanjutkan program pemeliharaan', 'Siti Nurhaliza', 'selesai'),
(2, '2024-04-16', '10:15', 1.4288, 124.9812, POINT(124.9812, 1.4288), 'hama_penyakit', 'Serangan kutu daun pada tanaman muda', 'tinggi', 'Segera lakukan penyemprotan insektisida organik', 'Hendra Kusuma', 'baru'),
(3, '2024-04-13', '11:00', 1.3023, 124.9123, POINT(124.9123, 1.3023), 'aktivitas', 'Pemangkasan dan perawatan pohon sedang berlangsung', 'rendah', 'Lanjutkan program pemeliharaan reguler', 'Budi Santoso', 'selesai'),
(5, '2024-04-12', '08:00', 3.6212, 125.4891, POINT(125.4891, 3.6212), 'hama_penyakit', 'Terdeteksi penyakit vascular streak dieback pada cabang', 'tinggi', 'Potong cabang yang terinfeksi dan musnahkan', 'Rina Wijaya', 'proses');

-- ============================================================
-- VERIFIKASI DATA
-- ============================================================

-- Tampilkan ringkasan data yang sudah diinput
SELECT COUNT(*) as total_perkebunan FROM perkebunan;
SELECT COUNT(*) as total_koordinat FROM perkebunan_koordinat;
SELECT COUNT(*) as total_observasi FROM observasi_lapangan;
SELECT COUNT(*) as total_layer FROM peta_layer WHERE is_visible = 1;

-- Tampilkan sample perkebunan
SELECT id, nama_perkebunan, jenis_komoditas, luas_area, status_lahan FROM perkebunan LIMIT 5;

-- Hapus DATA SAMPLE (uncomment jika ingin reset ke kosong):
-- DELETE FROM observasi_lapangan WHERE perkebunan_id > 0;
-- DELETE FROM perkebunan_koordinat WHERE perkebunan_id > 0;
-- DELETE FROM perkebunan_polygon WHERE perkebunan_id > 0;
-- DELETE FROM perkebunan WHERE id > 0;
