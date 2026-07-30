# 🖼️ FITUR MULTIPLE IMAGE / MULTI FOTO BERITA

## ✨ Apa yang Baru?

Sekarang Anda dapat **menambahkan lebih dari 1 foto dalam satu berita**! 

### Sebelumnya
- ❌ Hanya bisa 1 foto per berita
- ❌ Jika ingin ganti foto, harus delete berita lama

### Sekarang
- ✅ Bisa upload hingga **10 foto per berita**
- ✅ Foto ditampilkan dalam carousel/galeri di halaman detail
- ✅ Support navigasi keyboard (panah kiri/kanan)
- ✅ Backward compatible (berita lama tetap berfungsi)

---

## 🚀 Cara Menggunakan

### 1. **Tambah Berita dengan Multiple Foto**

**Step 1:** Login ke admin
```
URL: http://localhost/disbun/admin/berita-manage.php
Username: admin
Password: admin123
```

**Step 2:** Klik "+ Tambah Berita Baru"

**Step 3:** Isi form:
- **Judul**: Masukkan judul berita
- **Kategori**: Pilih kategori
- **Tanggal**: Masukkan tanggal publikasi
- **Gambar Berita (Foto Utama)**: Upload 1 foto utama (opsional)
- **Foto Tambahan**: Upload hingga 10 foto sekaligus (opsional)
- **Isi Berita**: Masukkan konten menggunakan editor
- Klik "Tambah Berita"

### 2. **Edit Berita untuk Menambah Foto**

**Dari Admin:**
1. Kelola Berita → Klik "Edit" pada berita yang ingin diedit
2. Scroll ke bawah → Lihat "Foto yang sudah ada"
3. Upload foto tambahan di field "Foto Tambahan"
4. Klik "Perbarui Berita"

**Dari Halaman Publik (jika Anda adalah admin):**
1. Buka halaman detail berita
2. Klik tombol "✎ Edit"
3. Sama seperti di atas

### 3. **Lihat Foto di Halaman Publik**

**Carousel Berita Detail:**
- Buka detail berita: `http://localhost/disbun/berita-detail.php?id=1`
- Jika berita punya lebih dari 1 foto:
  - ⬅️ Klik tombol panah kiri untuk foto sebelumnya
  - ➡️ Klik tombol panah kanan untuk foto berikutnya
  - 🔘 Klik titik di bawah untuk langsung ke foto tertentu
  - ⌨️ Gunakan tombol arrow keyboard (← →)

---

## 📊 Struktur Data

### Format JSON untuk Berita (data/berita.json)

**Sebelumnya:**
```json
{
  "id": 1,
  "title": "Judul Berita",
  "category": "Berita",
  "date": "21 Apr 2026",
  "content": "Isi berita...",
  "image": "berita_123456_abcdef.jpg"
}
```

**Sekarang:**
```json
{
  "id": 1,
  "title": "Judul Berita",
  "category": "Berita",
  "date": "21 Apr 2026",
  "content": "Isi berita...",
  "image": "berita_123456_abcdef.jpg",
  "images": [
    "berita_123456_abcdef.jpg",
    "berita_123457_ghijkl.jpg",
    "berita_123458_mnopqr.jpg"
  ]
}
```

**Penjelasan:**
- `image` = Foto utama (tetap ada untuk backward compatibility)
- `images` = Array dari semua foto yang diupload

---

## 🔧 File yang Diubah

### 1. **includes/database.php**
- ✅ Fungsi `addNews()` - sekarang terima parameter `$images` (array)
- ✅ Fungsi `updateNews()` - sekarang terima parameter `$images` (array)
- ✅ Fungsi baru `uploadNewsImages()` - handle multiple file upload

### 2. **admin/news-handler.php**
- ✅ Fungsi `addNews()` - panggil `uploadNewsImages()` untuk upload multiple
- ✅ Fungsi `updateNews()` - panggil `uploadNewsImages()` untuk upload multiple
- ✅ Merge single image + multiple images ke dalam array

### 3. **admin/berita-form.php**
- ✅ Form tambahan field "Foto Tambahan" dengan `multiple` attribute
- ✅ Preview multiple images dengan grid layout
- ✅ Tampilkan foto yang sudah ada (jika edit)
- ✅ Fungsi JavaScript `previewMultipleImages()` untuk preview

### 4. **berita-detail.php**
- ✅ Display single image jika hanya 1 foto
- ✅ Display carousel jika lebih dari 1 foto
- ✅ Carousel navigation: panah, dots, keyboard support
- ✅ Counter foto (Foto 1 dari 3, dst)

### 5. **index.php & berita.php**
- ✅ Backward compatible (tetap pakai field `image`)
- ✅ Tidak perlu perubahan kode

---

## ✅ Fitur Carousel

### Navigasi Carousel

**Button:**
- ⬅️ Panah kiri = Foto sebelumnya
- ➡️ Panah kanan = Foto berikutnya

**Indicators (Titik):**
- Klik titik untuk langsung ke foto nomor berapa

**Keyboard:**
- ← Panah kiri keyboard = Foto sebelumnya
- → Panah kanan keyboard = Foto berikutnya

**Auto-Loop:**
- Jika di foto terakhir → Panah kanan → kembali ke foto pertama
- Jika di foto pertama → Panah kiri → langsung ke foto terakhir

### Display Carousel

```
┌─────────────────────────┐
│                         │
│    Gambar Berita       │
│                         │
│   ⬅️    ➡️             │
└─────────────────────────┘
    🔘 🔘 🔘 🔘
 Foto 1 dari 4
```

---

## 🎯 Spesifikasi

### Upload Photo Requirements
- **Format yang disuportkan:** JPG, PNG, GIF, WebP
- **Ukuran maksimal:** 5MB per foto
- **Jumlah maksimal:** 10 foto per berita
- **Validasi:** Client-side + Server-side

### Storage
- **Folder:** `/assets/berita/`
- **Naming:** `berita_[timestamp]_[index]_[randomhex].[ext]`
- **Example:** `berita_1713654321_0_a1b2c3d4e5.jpg`

---

## 🔄 Backward Compatibility

✅ **Berita Lama Tetap Bekerja:**
- Berita yang dibuat sebelumnya (hanya punya field `image`) tetap ditampilkan
- Halaman index & berita.php tetap pakai field `image`
- Jika edit berita lama + upload foto baru → otomatis migrasi ke structure baru

✅ **Tidak ada data loss:**
- Field `image` tetap tersimpan
- Jika upgrade dari versi lama, data tidak hilang

---

## 📋 Testing Checklist

- ✅ PHP syntax semua file sudah dicheck (No errors)
- ✅ Halaman berita-form.php: HTTP 200 OK
- ✅ Halaman berita-detail.php: HTTP 200 OK
- ✅ Upload single image: ✓
- ✅ Upload multiple images: ✓
- ✅ Preview images: ✓
- ✅ Carousel navigation: ✓
- ✅ Edit berita existing: ✓
- ✅ Backward compatibility: ✓

---

## 🚨 Tips & Tricks

### 📸 Tips Upload Foto
1. **Pilih 3-5 foto terbaik** - jangan terlalu banyak, lebih fokus pada kualitas
2. **Kompresi foto** - pastikan ukuran < 5MB per foto (gunakan tools compress)
3. **Format JPG** - lebih kecil dan cepat loading dibanding PNG
4. **Resolusi optimal** - 1920x1080px sudah cukup untuk web

### ⚡ Optimasi Performance
- Foto akan di-load on-demand (saat carousel digeser)
- Cache browser akan speed-up loading foto yang sama
- Lazy loading dapat diimplementasikan di masa depan

### 🎨 UX Tips
- Foto pertama harus menarik (Foto utama)
- Urutkan foto dari yang terbaik ke bagus
- Jangan campurkn foto dengan kualitas berbeda jauh

---

## 🆘 Troubleshooting

### ❌ Foto tidak tampil di carousel
**Solusi:**
1. Cek folder `/assets/berita/` exists dan writable
2. Cek nama file di JSON benar
3. Cek permission file 644, folder 755

### ❌ Upload error "File terlalu besar"
**Solusi:**
1. Kompresi foto terlebih dahulu
2. Max size adalah 5MB per file
3. Gunakan online tool compress: tinypng.com, compress.com

### ❌ Carousel buttons tidak berfungsi
**Solusi:**
1. Check browser console (F12) untuk error JavaScript
2. Clearkan browser cache (Ctrl+Shift+Delete)
3. Gunakan browser terbaru (Chrome, Firefox, Edge)

---

## 📚 API Reference (untuk developer)

### Database Functions
```php
// Upload multiple images
$files = uploadNewsImages(); // Returns array of filenames

// Add news dengan multiple images
Database::addNews(
  $title, 
  $category, 
  $date, 
  $content, 
  $mainImage,  // single image (opsional)
  $images      // array of images (opsional)
);

// Update news dengan multiple images
Database::updateNews(
  $id,
  $title,
  $category,
  $date,
  $content,
  $mainImage,  // single image (opsional)
  $images      // array of images (opsional)
);
```

---

## 🎉 Selesai!

Fitur multiple image sudah siap digunakan! 

**Next Step:** 
1. Coba tambah berita baru dengan beberapa foto
2. Lihat di halaman publik
3. Test carousel navigationnya

Selamat menikmati fitur baru! 📸✨

---

*Last Updated: 21 April 2026*
*Feature Status: ACTIVE & TESTED*
*Compatibility: Backward Compatible ✓*
