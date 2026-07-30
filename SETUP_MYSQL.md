# 📚 Setup Guide - MySQL Database untuk Disbun

## 🎯 Quick Setup (10 Menit)

### Step 1: Buat Database di phpMyAdmin

1. **Buka phpMyAdmin**
   - URL: `http://localhost/phpmyadmin`
   - Login dengan default XAMPP (no username/password)

2. **Buat Database Baru**
   - Klik menu "Database" atau scroll ke bawah
   - Isi nama database: `disbun_db`
   - Collation: `utf8mb4_unicode_ci`
   - Klik "Buat"

3. **Import SQL File**
   - Pilih database `disbun_db`
   - Buka tab "SQL"
   - Copy-paste isi file: `setup/create-database.sql`
   - Klik "Execute"

   ✅ Database dan tabel sudah siap!

### Step 2: Migrasi Data JSON ke MySQL

1. **Login Admin**
   - URL: `http://localhost/disbun/login.php`
   - Username: `admin`
   - Password: `admin123`

2. **Akses Migrasi**
   - Klik menu "Migrasi Data"
   - Atau buka: `http://localhost/disbun/admin/migrate-json-to-mysql.php`

3. **Mulai Migrasi**
   - Klik tombol "Mulai Migrasi"
   - Tunggu prosesnya selesai
   - ✅ Data JSON berhasil dipindah ke MySQL!

---

## 📁 File yang Digunakan

| File | Lokasi | Fungsi |
|------|--------|--------|
| `includes/db-config.php` | `/includes/` | Konfigurasi koneksi MySQL |
| `includes/database-mysql.php` | `/includes/` | Class untuk query MySQL |
| `setup/create-database.sql` | `/setup/` | SQL untuk buat database & tabel |
| `admin/migrate-json-to-mysql.php` | `/admin/` | Tools migrasi JSON ke MySQL |

---

## 🔧 Konfigurasi MySQL

Edit file `includes/db-config.php` jika:

- **Host berbeda** (jika tidak localhost):
  ```php
  define('DB_HOST', 'ip.server.anda');
  ```

- **Username berbeda**:
  ```php
  define('DB_USER', 'username_anda');
  ```

- **Password ada**:
  ```php
  define('DB_PASS', 'password_anda');
  ```

---

## 🗄️ Struktur Database

### Tabel: `berita`

```
id (INT) - ID berita
title (VARCHAR 255) - Judul berita
category (VARCHAR 100) - Kategori (Berita/Informasi/Pengumuman)
date (DATE) - Tanggal publikasi
content (LONGTEXT) - Isi berita
image (VARCHAR 255) - Nama file gambar
created_at (TIMESTAMP) - Kapan dibuat
updated_at (TIMESTAMP) - Kapan diupdate
```

### Tabel: `admin_users`

```
id (INT) - ID admin
username (VARCHAR 100) - Username login
password (VARCHAR 255) - Password terenkripsi
email (VARCHAR 100) - Email admin
created_at (TIMESTAMP) - Kapan dibuat
```

---

## ✅ Verifikasi Setup

Buka: `http://localhost/disbun/admin/migrate-json-to-mysql.php`

Jika melihat:
- ✅ "File ditemukan: data/berita.json"
- ✅ "Total berita: X"
- ✅ Tombol "Mulai Migrasi" aktif

**Maka setup sudah benar!**

---

## 🐛 Troubleshooting

### Error: "Database Error: Access denied"
- Periksa username/password di `includes/db-config.php`
- Username default XAMPP: `root`
- Password default XAMPP: kosong

### Error: "Cannot load database"
- Pastikan database `disbun_db` sudah dibuat
- Buka phpMyAdmin dan verify

### Error: "Table 'berita' doesn't exist"
- SQL file belum diimport
- Buka phpMyAdmin → SQL → import `setup/create-database.sql`

### Migrasi gagal
- Pastikan file `data/berita.json` ada
- Periksa format JSON valid
- Lihat console untuk detail error

---

## 💡 Tips

- **Backup sebelum migrasi**: Copy folder `data/` dan `assets/`
- **Cek koneksi MySQL**: Buka phpMyAdmin dulu
- **Setelah migrasi**: Hapus file JSON jika sudah yakin MySQL berfungsi

---

## 🚀 Setelah Setup MySQL

Sistem akan otomatis menggunakan MySQL. Jika ada masalah bisa kembali ke JSON dengan menghapus folder `includes/db-config.php`.

**Selamat! Database MySQL sudah siap digunakan! 🎉**
