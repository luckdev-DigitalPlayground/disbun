-- Migrasi: Menambahkan role dan daerah ke tabel admin_users
-- This migration adds role-based access control and regional assignment

USE disbun_db;

-- Tambahkan kolom role dan daerah ke tabel admin_users jika belum ada
ALTER TABLE admin_users 
ADD COLUMN IF NOT EXISTS role ENUM('super_admin', 'admin_daerah', 'petugas') DEFAULT 'admin_daerah' AFTER password,
ADD COLUMN IF NOT EXISTS daerah VARCHAR(100) NULL AFTER email,
ADD COLUMN IF NOT EXISTS nama_lengkap VARCHAR(255) NULL AFTER daerah,
ADD COLUMN IF NOT EXISTS is_active TINYINT DEFAULT 1 AFTER nama_lengkap;

-- Update admin existing menjadi super_admin
UPDATE admin_users SET role = 'super_admin' WHERE username = 'admin';

-- Insert sample users untuk admin daerah (Minahasa)
INSERT INTO admin_users (username, password, role, email, daerah, nama_lengkap, is_active, created_at) 
VALUES ('admin_minahasa', '$2y$10$Y9.p8V8n.w5QX0oL7k5KOu6w8B0F2X3Z9Y8V7W6Q5P4O3N2M1L0K9J8', 'admin_daerah', 'admin@minahasa.id', 'Minahasa', 'Admin Minahasa', 1, NOW());

-- Insert sample users untuk admin daerah (Manado)
INSERT INTO admin_users (username, password, role, email, daerah, nama_lengkap, is_active, created_at) 
VALUES ('admin_manado', '$2y$10$Y9.p8V8n.w5QX0oL7k5KOu6w8B0F2X3Z9Y8V7W6Q5P4O3N2M1L0K9J8', 'admin_daerah', 'admin@manado.id', 'Manado', 'Admin Manado', 1, NOW());

-- Insert sample users untuk admin daerah (Bitung)
INSERT INTO admin_users (username, password, role, email, daerah, nama_lengkap, is_active, created_at) 
VALUES ('admin_bitung', '$2y$10$Y9.p8V8n.w5QX0oL7k5KOu6w8B0F2X3Z9Y8V7W6Q5P4O3N2M1L0K9J8', 'admin_daerah', 'admin@bitung.id', 'Bitung', 'Admin Bitung', 1, NOW());

-- Insert sample users untuk admin daerah (Minahasa Utara)
INSERT INTO admin_users (username, password, role, email, daerah, nama_lengkap, is_active, created_at) 
VALUES ('admin_minahasa_utara', '$2y$10$Y9.p8V8n.w5QX0oL7k5KOu6w8B0F2X3Z9Y8V7W6Q5P4O3N2M1L0K9J8', 'admin_daerah', 'admin@minahasa_utara.id', 'Minahasa Utara', 'Admin Minahasa Utara', 1, NOW());

-- Create index untuk queries yang lebih cepat
ALTER TABLE admin_users ADD INDEX idx_role (role);
ALTER TABLE admin_users ADD INDEX idx_daerah (daerah);
ALTER TABLE admin_users ADD INDEX idx_is_active (is_active);
