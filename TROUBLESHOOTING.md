# 🔧 TROUBLESHOOTING GUIDE - Disbun Website

## 🚨 Error List & Solusi

### 1. ❌ Fatal error: Cannot redeclare function

**Penyebab:** File diload dua kali
**Solusi:**
```php
// Ubah dari:
require 'file.php';

// Menjadi:
require_once 'file.php';
```

Pastikan semua file `require` menggunakan `require_once`.

---

### 2. ❌ Blank White Page

**Penyebab:** Error tapi tidak ditampilkan
**Solusi:**
1. Edit `php.ini` di `C:\xampp\php\php.ini`
2. Cari: `display_errors = Off`
3. Ubah menjadi: `display_errors = On`
4. Restart Apache
5. Refresh halaman, lihat error message

---

### 3. ❌ Database Error: Access denied

**Penyebab:** Username/password MySQL salah
**Solusi:**
1. Edit `includes/db-config.php`
2. Pastikan:
   ```php
   define('DB_USER', 'root');        // Username
   define('DB_PASS', '');             // Kosong untuk XAMPP
   define('DB_NAME', 'disbun_db');   // Nama database
   ```
3. Buka phpMyAdmin test koneksi

---

### 4. ❌ Table 'berita' doesn't exist

**Penyebab:** Database tapi tabelnya belum dibuat
**Solusi:**
1. Buka phpMyAdmin: `http://localhost/phpmyadmin`
2. Pilih database `disbun_db`
3. Buka tab "SQL"
4. Copy-paste isi `setup/create-database.sql`
5. Klik "Execute"

---

### 5. ❌ Cannot load database

**Penyebab:** Database `disbun_db` belum dibuat
**Solusi:**
1. Buka phpMyAdmin
2. Buat database baru:
   - Nama: `disbun_db`
   - Collation: `utf8mb4_unicode_ci`
3. Klik "Buat"

---

### 6. ❌ Berita tidak muncul

**Penyebab:** Berita belum ditambah atau file config salah
**Solusi:**

**Jika pakai JSON:**
1. Cek `data/berita.json` ada?
2. Cek format JSON valid di: `https://jsonlint.com/`
3. Cek folder permission 755

**Jika pakai MySQL:**
1. Cek database sudah ter-migrasi
2. Buka phpMyAdmin → berita → cek isi table

---

### 7. ❌ Gambar berita tidak muncul

**Penyebab:** Folder atau permission bermasalah
**Solusi:**
1. Cek folder `/assets/berita/` ada?
2. Jika tidak ada, buat:
   - `C:\xampp\htdocs\disbun\assets\berita\`
3. Cek gambar sudah terupload ke folder
4. Refresh browser (Ctrl+F5)

---

### 8. ❌ Login gagal

**Penyebab:** Session atau cookie bermasalah
**Solusi:**
1. Clear browser cache (Ctrl+Shift+Delete)
2. Coba di Incognito Mode
3. Cek cookies diaktifkan di browser
4. Username: `admin`
5. Password: `admin123`

---

### 9. ❌ Error 404 - File not found

**Penyebab:** File tidak ada di folder
**Solusi:**
1. Cek nama file benar (case-sensitive di Linux)
2. Cek folder struktur benar
3. Buat file yang missing

---

### 10. ❌ Upload file gagal

**Penyebab:** Permission, size, atau format salah
**Solusi:**
1. **File terlalu besar**: Max 5MB
   - Compress gambar dulu
2. **Format tidak mendukung**: Hanya JPG, PNG, GIF, WebP
3. **Folder permission**: Set 755 untuk `/assets/berita/`
4. **PHP upload limit**: Edit `php.ini`:
   ```
   upload_max_filesize = 10M
   post_max_size = 10M
   ```

---

### 11. ❌ Export file tidak download

**Penyebab:** Header atau format salah
**Solusi:**
1. Cek file format: CSV, JSON, ZIP?
2. Refresh halaman
3. Clear cache browser
4. Coba di browser berbeda

---

### 12. ❌ Import/Restore gagal

**Penyebab:** File ZIP corrupt atau format salah
**Solusi:**
1. Gunakan file ZIP dari export
2. Jangan edit ZIP file
3. Cek file ZIP valid:
   - Windows: klik kanan → cek
   - Online: `https://fileinspect.com/`

---

### 13. ❌ ZIP extension tidak tersedia

**Penyebab:** PHP zip extension belum aktif
**Solusi:**
1. Edit `C:\xampp\php\php.ini`
2. Cari: `;extension=php_zip`
3. Hapus titik koma: `extension=php_zip`
4. Restart Apache

---

### 14. ❌ Koneksi database timeout

**Penyebab:** MySQL server tidak berjalan
**Solusi:**
1. Buka XAMPP Control Panel
2. Klik "Start" untuk MySQL
3. Tunggu sampai hijau
4. Refresh halaman

---

## 🔍 Debugging Tips

### 1. Cek Error Log
```bash
# Buka file log
C:\xampp\apache\logs\error.log
C:\xampp\php\logs\php_error.log
```

### 2. Cek Console Browser
```
F12 → Console → Lihat error message
```

### 3. Test PHP
Buat file `test.php`:
```php
<?php
echo "PHP bekerja!";
phpinfo();
?>
```
Akses: `http://localhost/disbun/test.php`

### 4. Test Database
Buat file `test-db.php`:
```php
<?php
$mysqli = new mysqli("localhost", "root", "", "disbun_db");
if ($mysqli->connect_error) {
    die("Error: " . $mysqli->connect_error);
}
echo "Database OK!";
?>
```

---

## 📞 Checklist Sebelum Report Error

- [ ] Apache running (XAMPP)
- [ ] MySQL running (jika pakai MySQL)
- [ ] Folder struktur benar
- [ ] File tidak corrupt
- [ ] Permission folder 755
- [ ] Browser cache di-clear
- [ ] Coba incognito mode
- [ ] Cek error log
- [ ] Cek console browser (F12)

---

## 🆘 Emergency Solutions

### Reset ke Default JSON
```bash
# Hapus file MySQL config
del C:\xampp\htdocs\disbun\includes\db-config.php
```
Website kembali ke JSON database.

### Reset Password Admin
Edit `includes/config.php`:
```php
define('ADMIN_PASS', password_hash('password_baru', PASSWORD_DEFAULT));
```

### Clean Cache
```bash
# Hapus folder backups
rmdir /s C:\xampp\htdocs\disbun\backups
mkdir C:\xampp\htdocs\disbun\backups
```

---

## 📝 Info Penting

- **XAMPP Default:** Username: `root`, Password: kosong
- **Admin Default:** Username: `admin`, Password: `admin123`
- **Database Default:** Nama: `disbun_db`
- **PHP Version:** Minimal 7.4
- **MySQL Version:** 5.7 atau lebih baru

---

**Jika masalah belum teratasi:**
1. Baca log error lengkap
2. Google search error message
3. Cek di Stack Overflow
4. Hubungi developer

---

**Terakhir update: 16 April 2026**
