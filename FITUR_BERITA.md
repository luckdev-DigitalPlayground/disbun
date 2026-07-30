# Fitur Manajemen Berita

## Deskripsi
Sistem manajemen berita lengkap dengan kemampuan menambah, mengedit, menghapus berita, dan upload foto.

## Fitur Utama

### 1. **Menambah Berita Baru**
- **Akses**: Admin Panel → Kelola Berita → Tombol "Tambah Berita Baru"
- **File**: `/admin/berita-form.php`
- **Isi Form**:
  - Judul Berita (wajib)
  - Kategori: Berita, Informasi, atau Pengumuman (wajib)
  - Tanggal (auto-fill dengan tanggal hari ini)
  - Gambar Berita (opsional)
  - Isi Berita dengan Rich Text Editor (wajib)
- **Fitur Editor**: Summernote - editor WYSIWYG untuk format teks, list, table, link, dan gambar

### 2. **Mengedit Berita**
- **Akses**: Admin Panel → Kelola Berita → Tombol "Edit" pada berita yang ingin diedit
- **File**: `/admin/berita-form.php?edit=ID`
- **Fungsi**:
  - Menampilkan data berita yang akan diedit
  - Preview gambar saat ini
  - Opsi untuk mengganti gambar
  - Validasi form yang sama dengan penambahan

### 3. **Menghapus Berita**
- **Akses**: Admin Panel → Kelola Berita → Tombol "Hapus" pada berita
- **File**: `/admin/delete-news.php`
- **Fungsi**: 
  - Konfirmasi sebelum menghapus
  - Menampilkan judul berita di konfirmasi untuk keamanan
  - Otomatis menghapus file gambar terkait

### 4. **Upload Foto Berita**
- **Lokasi Upload**: `/assets/berita/`
- **Format Gambar Didukung**: JPG, JPEG, PNG, GIF, WebP
- **Ukuran Maksimal**: 5MB
- **Fitur**:
  - Real-time preview sebelum upload
  - Validasi tipe file (MIME type check)
  - Validasi ukuran file
  - Nama file otomatis di-generate untuk keamanan
  - Bisa replace foto saat edit berita

### 5. **Validasi Form**
- Judul berita harus diisi
- Kategori harus dipilih
- Isi berita harus diisi
- Gambar harus format yang valid dan ukuran sesuai
- Tanggal otomatis terisi dengan format: DD MMM YYYY

### 6. **Penyimpanan Data**
Sistem mendukung dua mode penyimpanan:
- **JSON Storage**: `/data/berita.json` (default)
- **MySQL Database**: Jika `db-config.php` tersedia

## Panduan Penggunaan

### Menambah Berita
1. Login ke Admin Panel
2. Klik "Kelola Berita"
3. Klik tombol "Tambah Berita Baru"
4. Isi form:
   - Judul: "Panen Raya Sawit 2026"
   - Kategori: Pilih "Berita"
   - Tanggal: Biarkan default atau ubah manual
   - Gambar: Klik "Pilih Gambar" untuk upload (opsional)
   - Isi: Tulis konten berita menggunakan editor
5. Klik "Tambah Berita"

### Mengedit Berita
1. Login ke Admin Panel
2. Klik "Kelola Berita"
3. Cari berita yang ingin diedit
4. Klik tombol "Edit"
5. Ubah data yang diperlukan
6. Upload gambar baru jika diperlukan
7. Klik "Perbarui Berita"

### Menghapus Berita
1. Login ke Admin Panel
2. Klik "Kelola Berita"
3. Klik tombol "Hapus" pada berita yang ingin dihapus
4. Konfirmasi penghapusan

## Struktur File

```
admin/
├── berita-manage.php      # Halaman daftar berita
├── berita-form.php        # Form tambah/edit berita
├── delete-news.php        # Handler hapus berita
└── news-handler.php       # Function upload & handler berita

assets/
└── berita/                # Folder menyimpan gambar berita
    └── .htaccess          # Security file

includes/
├── database.php           # JSON-based database
├── database-mysql.php     # MySQL database (optional)
└── db-config.php          # MySQL config (optional)
```

## Keamanan

### Validasi Upload Gambar
- Cek MIME type file
- Cek ukuran file (max 5MB)
- Validasi extension file
- Generate nama file unik (timestamp + random)

### Folder Security
- `.htaccess` di folder `/assets/berita/` hanya memperbolehkan akses gambar
- Mencegah akses direktori dan eksekusi PHP

### Input Validation
- Sanitasi input menggunakan `htmlspecialchars()`
- Validasi tipe dan panjang input
- Escape special characters untuk database

## Error Handling

- Pesan error yang jelas jika upload gambar gagal
- Validasi form pada client-side dan server-side
- Konfirmasi dialog sebelum menghapus data

## Browser Support

- Chrome/Chromium (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Responsive pada mobile devices

## Tips & Trik

1. **Ukuran Gambar Optimal**: Kompres gambar sebelum upload untuk performa lebih baik
2. **Format Gambar**: WebP memberikan kualitas terbaik dengan ukuran terkecil
3. **Konten Berita**: Gunakan editor untuk format teks yang menarik
4. **Kategori**: Pilih kategori yang tepat agar berita mudah dicari pengunjung

## Troubleshooting

### Gambar tidak ter-upload
- Pastikan format gambar sesuai (JPG, PNG, GIF, WebP)
- Pastikan ukuran gambar tidak melebihi 5MB
- Pastikan folder `/assets/berita/` exist dan writable

### Berita tidak tersimpan
- Pastikan semua field wajib sudah diisi
- Cek koneksi database jika menggunakan MySQL
- Cek permission folder `/data/` untuk JSON storage

### Rich text editor tidak berfungsi
- Pastikan koneksi internet lancar (menggunakan CDN)
- Cek console browser untuk error JavaScript
- Clear browser cache dan refresh halaman

## Kontak & Support

Untuk bantuan atau laporan bug, silakan hubungi administrator sistem.
