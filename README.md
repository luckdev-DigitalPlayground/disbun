# Dokumentasi Sistem Manajemen Berita Disbunda Sulut

## 📋 Daftar Isi
- [Instalasi](#instalasi)
- [Struktur File](#struktur-file)
- [Fitur Utama](#fitur-utama)
- [Panduan Penggunaan](#panduan-penggunaan)
- [Export & Backup](#export--backup)
- [Troubleshooting](#troubleshooting)

---

## 🚀 Instalasi

### Persyaratan
- XAMPP (Apache + PHP 7.4+)
- Browser modern (Chrome, Firefox, Safari, Edge)

### Langkah Instalasi

1. **Copy folder ke XAMPP**
   ```
   C:\xampp\htdocs\disbun\
   ```

2. **Start XAMPP**
   - Buka XAMPP Control Panel
   - Klik "Start" untuk Apache
   - Akses http://localhost/disbun

3. **Login Admin**
   - URL: http://localhost/disbun/login.php
   - Username: `admin`
   - Password: `admin123`

---

## 📁 Struktur File

```
disbun/
├── admin/
│   ├── berita-manage.php      (Kelola berita)
│   ├── berita-form.php        (Form tambah/edit berita)
│   ├── delete-news.php        (Hapus berita)
│   ├── export.php             (Export data)
│   ├── import.php             (Import/restore backup)
│   ├── dashboard.php          (Dashboard admin)
│   ├── logout.php             (Logout)
│   └── galeri-manage.php      (Kelola galeri)
├── assets/
│   ├── berita/                (Gambar berita)
│   ├── logo.png               (Logo website)
│   └── ...
├── data/
│   └── berita.json            (Database berita)
├── includes/
│   ├── config.php             (Konfigurasi)
│   ├── database.php           (Class database)
│   ├── header.php             (Header halaman)
│   ├── footer.php             (Footer halaman)
│   ├── logo.php               (Handler logo)
│   └── ...
├── berita.php                 (Halaman daftar berita)
├── berita-detail.php          (Halaman detail berita)
├── index.php                  (Halaman utama)
├── login.php                  (Halaman login)
├── style.css                  (CSS utama)
└── script.js                  (JavaScript)
```

---

## ✨ Fitur Utama

### 1. **Manajemen Berita**
- ✅ Tambah berita baru
- ✅ Edit berita yang ada
- ✅ Hapus berita
- ✅ Upload gambar untuk setiap berita
- ✅ Kategorisasi berita

### 2. **Tampilan Publik**
- ✅ Daftar berita dengan pagination
- ✅ Detail berita lengkap
- ✅ Berita terkait berdasarkan kategori
- ✅ Sorting otomatis (terbaru dulu)

### 3. **Export & Import**
- ✅ Export ke CSV (Excel)
- ✅ Export ke JSON
- ✅ Backup lengkap (ZIP)
- ✅ Restore dari backup

### 4. **Keamanan**
- ✅ Login admin
- ✅ Session management
- ✅ Input sanitasi
- ✅ File upload validation

---

## 📖 Panduan Penggunaan

### Login Admin
1. Buka http://localhost/disbun/login.php
2. Masukkan username: `admin` dan password: `admin123`
3. Klik "Login"

### Tambah Berita Baru
1. Klik menu "Kelola Berita"
2. Klik tombol "+ Tambah Berita"
3. Isi form:
   - **Judul Berita** (wajib)
   - **Kategori** (wajib): Berita, Informasi, atau Pengumuman
   - **Tanggal** (opsional, default hari ini)
   - **Gambar** (opsional): Format JPG, PNG, GIF, WebP (max 5MB)
   - **Isi Berita**: Konten lengkap berita
4. Klik "Tambah Berita"

### Edit Berita
1. Klik menu "Kelola Berita"
2. Cari berita yang ingin diedit
3. Klik tombol "Edit"
4. Ubah data yang diperlukan
5. Upload gambar baru jika perlu (akan menimpa gambar lama)
6. Klik "Perbarui Berita"

### Hapus Berita
1. Klik menu "Kelola Berita"
2. Cari berita yang ingin dihapus
3. Klik tombol "Hapus"
4. Konfirmasi penghapusan
5. Gambar berita akan otomatis terhapus

### Lihat Berita Publik
1. Buka http://localhost/disbun/berita.php
2. Lihat daftar berita dengan pagination
3. Klik berita untuk melihat detail lengkap

---

## 💾 Export & Backup

### Export ke CSV
1. Login admin
2. Klik "Export Data"
3. Klik tombol "Download CSV"
4. File akan diunduh dengan nama `berita_YYYY-MM-DD_HH-MM-SS.csv`
5. Buka di Excel atau Google Sheets

### Export ke JSON
1. Login admin
2. Klik "Export Data"
3. Klik tombol "Download JSON"
4. File akan diunduh dengan nama `berita_YYYY-MM-DD_HH-MM-SS.json`
5. Gunakan untuk integrasi dengan aplikasi lain

### Backup Lengkap
1. Login admin
2. Klik "Export Data"
3. Klik tombol "Download Backup"
4. File ZIP akan diunduh berisi:
   - Semua data berita (JSON)
   - Semua gambar berita

### Restore Backup
1. Login admin
2. Klik "Import Data"
3. Upload file ZIP dari backup
4. Klik "Restore Backup"
5. Data akan dikembalikan ke kondisi saat backup

---

## 🗄️ Database

### Struktur File JSON (berita.json)

```json
[
    {
        "id": 1,
        "title": "Judul Berita",
        "category": "Berita",
        "date": "16 Apr 2026",
        "content": "Isi lengkap berita...",
        "image": "berita_1_1776345640.jpeg"
    }
]
```

### Cara Akses Database
- File disimpan di: `data/berita.json`
- Edit manual via text editor (jangan lupa JSON syntax)
- Atau gunakan admin panel untuk edit

---

## 🐛 Troubleshooting

### Berita Tidak Muncul
1. Pastikan XAMPP sudah running
2. Periksa file `data/berita.json` sudah ada
3. Cek console browser untuk error
4. Restart XAMPP Apache

### Gambar Tidak Muncul
1. Periksa folder `/assets/berita/` sudah ada
2. Cek permission folder (min 755)
3. Pastikan file gambar sudah terupload
4. Browser cache (Ctrl+F5 untuk refresh)

### Login Gagal
1. Pastikan cookies browser aktif
2. Clear browser cache
3. Coba incognito mode
4. Username: `admin`, Password: `admin123`

### Error: "Fatal error: Cannot redeclare"
- Solusi: Sudah diperbaiki, gunakan file terbaru
- Pastikan semua file require menggunakan `require_once`

### Backup Gagal (ZIP error)
1. Pastikan extension `php_zip` sudah aktif di XAMPP
2. Edit `php.ini`:
   - Lokasi: `C:\xampp\php\php.ini`
   - Uncomment: `;extension=php_zip`
   - Restart Apache

---

## 🔐 Keamanan

### Ubah Password Admin
Edit file `includes/config.php`:

```php
define('ADMIN_PASS', password_hash('password_baru', PASSWORD_DEFAULT));
```

### File Permissions
```
data/              - 755
assets/berita/     - 755
includes/          - 755
```

---

## 📞 Support

Untuk bantuan lebih lanjut:
1. Periksa dokumentasi ini terlebih dahulu
2. Lihat console browser untuk error messages
3. Check file logs jika ada

---

**Dibuat untuk Dinas Perkebunan Sulawesi Utara**
**Terakhir diupdate: 16 April 2026**
