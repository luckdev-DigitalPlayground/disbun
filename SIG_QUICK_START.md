# 🚀 MODUL SIG - QUICK START GUIDE

**Sistem Informasi Geografis (SIG) untuk Pendataan dan Monitoring Perkebunan**

---

## ⚡ SETUP CEPAT (5 MENIT)

### Step 1: Update Database (Database Setup)

1. Buka **phpMyAdmin** di browser:
   ```
   http://localhost/phpmyadmin
   ```

2. Klik **"SQL"** dan paste **seluruh isi file**:
   ```
   c:\xampp\htdocs\disbun\setup\create-database.sql
   ```

3. Klik **"Go"** untuk eksekusi

4. Untuk menambah sample data, paste isi file:
   ```
   c:\xampp\htdocs\disbun\setup\initialize-sample-data.sql
   ```

5. Klik **"Go"** lagi

✅ Database sudah ready!

---

### Step 2: Akses Aplikasi

Buka browser dan pergi ke:

```
http://localhost/disbun/admin/dashboard.php
```

Login dengan:
- **Username**: admin  
- **Password**: admin (atau sesuai database Anda)

---

### Step 3: Akses Modul SIG

Di menu admin, Anda akan melihat:
- **Peta SIG** - Halaman peta interaktif
- **Data Perkebunan** - Manage data perkebunan

#### 3a. Lihat Peta Interaktif
Klik **"Peta SIG"** untuk melihat peta dengan:
- ✓ Marker perkebunan (titik hijau)
- ✓ Polygon area (hijau transparan)
- ✓ Marker observasi (warna berbeda)
- ✓ Panel statistik di kiri
- ✓ Layer management & filter

#### 3b. Kelola Data Perkebunan
Klik **"Data Perkebunan"** untuk:
- 📊 Lihat statistik
- 🔍 Cari perkebunan
- ➕ Tambah perkebunan baru
- ✏️ Edit perkebunan
- 🗑️ Hapus perkebunan

---

## 📍 FITUR UTAMA

### 1️⃣ TAMBAH PERKEBUNAN (dengan Koordinat GPS)

**Klik**: Tombol **"+ Tambah Perkebunan"** di halaman Data Perkebunan atau Peta

**Isi Form**:
1. **Bagian 1: Informasi Dasar**
   - Nama perkebunan ⭐
   - Jenis komoditas ⭐ (Kelapa Sawit, Karet, Kakao, dll)
   - Luas area (ha) ⭐
   - Status lahan ⭐ (Aktif/Idle/Rehabilitasi)
   - Kepemilikan ⭐ (Pemerintah/Swasta/Petani)
   - Tahun tanam (opsional)
   - Varietas (opsional)
   - Deskripsi (opsional)

2. **Bagian 2: Info Pemilik**
   - Nama pemilik
   - Kontak pemilik
   - Email pemilik

3. **Bagian 3: Koordinat & Lokasi SIG** ⭐⭐
   - **Opsi A - Ambil GPS Otomatis**:
     1. Klik tombol 📍 **"Ambil GPS"**
     2. Izinkan browser untuk akses lokasi
     3. Koordinat otomatis terinput
     4. Peta auto-zoom ke lokasi

   - **Opsi B - Input Manual**:
     1. Klik langsung di peta untuk tambah marker
     2. Drag marker jika salah posisi
     3. Lihat koordinat di panel kanan

   - **Opsi C - Gambar Area Polygon**:
     1. Di toolbar peta, pilih **"Draw Polygon"** atau **"Draw Rectangle"**
     2. Klik di peta untuk mulai menggambar
     3. Klik lagi untuk setiap vertex
     4. Double-click untuk selesai

4. **Klik "Tombol Hijau"** untuk simpan

✅ Perkebunan + Koordinat + Polygon tersimpan!

---

### 2️⃣ LIHAT PETA PERKEBUNAN

**Klik**: Menu **"Peta SIG"** atau tombol **"Lihat Peta"** di halaman Data

**Di Halaman Peta Anda Bisa**:

- 🔍 **Zoom & Pan**: Gunakan scroll mouse atau tombol +/-
- 🎯 **Klik Marker**: Lihat detail pop-up perkebunan/observasi
- 👁️ **Toggle Layer**: Centang/uncentang di panel kiri untuk tampilkan/sembunyikan layer
- 📊 **Lihat Statistik**: Panel kiri menampilkan total perkebunan, luas, per status, per komoditas
- 🔎 **Filter**: Gunakan dropdown "Filter Perkebunan" untuk filter berdasarkan komoditas atau status
- ➕ **Tambah Data**: Tombol "Tambah Perkebunan" di header

**Warna Marker**:
- 🟢 **Hijau**: Perkebunan aktif & normal
- 🟠 **Orange**: Observasi kondisi ada hama/penyakit sedang
- 🔴 **Merah**: Observasi kondisi ada hama/penyakit tinggi
- 🟣 **Ungu**: Observasi lainnya

---

### 3️⃣ KELOLA DATA PERKEBUNAN

**Klik**: Menu **"Data Perkebunan"**

**Halaman Menampilkan**:
- 📊 Statistik: Total perkebunan, luas, status aktif, jumlah komoditas
- 🔍 Search box untuk cari perkebunan
- 📋 Tabel data dengan kolom:
  - Nama perkebunan
  - Komoditas
  - Luas (ha)
  - Status (badge warna)
  - Kepemilikan
  - Pemilik
  - Aksi (Lihat/Edit/Hapus)

**Aksi Tombol**:
- 👁️ **Lihat**: Buka peta dan fokus ke perkebunan ini
- ✏️ **Edit**: Buka form untuk ubah data
- 🗑️ **Hapus**: Hapus perkebunan & semua data terkaitnya

---

### 4️⃣ FILTER PERKEBUNAN (DI PETA)

1. Pilih komoditas di dropdown (atau biarkan kosong untuk tampilkan semua)
2. Pilih status (aktif/idle/rehabilitasi) atau biarkan kosong
3. Klik **"Terapkan Filter"**
4. Peta akan update menampilkan hanya perkebunan sesuai filter

Klik **"Reset"** untuk tampilkan semua perkebunan lagi

---

## 🔌 FITUR LANJUTAN

### Observasi Lapangan (Field Monitoring)

Fitur untuk mencatat observasi lapangan seperti:
- Kondisi tanaman (sehat/sakit)
- Hama & penyakit yang ditemukan
- Tingkat keparahan (rendah/sedang/tinggi)
- Rekomendasi penanganan
- Foto dokumentasi
- Nama petugas & kontak

**Akses Via**: API endpoint `/admin/sig-handler.php?action=add_observasi`

(Akan ditambahkan form UI di fitur berikutnya)

---

### Query Spasial (Spatial Search)

Fitur pencarian advanced:

**Via API**:
1. **Search by Distance** (Cari perkebunan dalam radius X km)
   ```
   GET /admin/sig-handler.php?action=search_by_distance&lat=-0.5&lng=123.5&radius=5
   ```

2. **Search by Bounding Box** (Cari perkebunan dalam area)
   ```
   GET /admin/sig-handler.php?action=get_bounding_box&minLat=-1&minLng=123&maxLat=1&maxLng=125
   ```

3. **Search Perkebunan** (Dengan filter)
   ```
   GET /admin/sig-handler.php?action=search_perkebunan&q=Kelapa&komoditas=Kelapa%20Sawit&status=aktif
   ```

---

## 📱 TEKNOLOGI YANG DIGUNAKAN

| Komponen | Technology | Versi | Status |
|----------|-----------|-------|--------|
| **Peta** | Leaflet.js | 1.9.4 | ✅ |
| **Drawing Tools** | Leaflet Draw | 1.0.4 | ✅ |
| **Base Map** | OpenStreetMap | Free | ✅ |
| **Backend** | PHP + MySQLi | 7.4+ | ✅ |
| **Database** | MySQL/MariaDB | 5.7+ | ✅ |
| **Data Format** | GeoJSON | Standard | ✅ |

---

## 🔧 KONFIGURASI

### Database Connection
File: `includes/db-config.php`

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // sesuaikan
define('DB_PASS', '');             // sesuaikan
define('DB_NAME', 'disbun_db');
```

### Map Center & Zoom
File: `admin/sig-peta.php` (baris ~270)

```javascript
const map = L.map('map').setView([-0.5, 123.5], 7);
//                          latitude, longitude, zoom_level
```

Untuk Sulawesi Utara:
- Latitude: -0.5 hingga -3.0
- Longitude: 123.5 hingga 128.0
- Default Zoom: 7-9

---

## ⚠️ COMMON ISSUES & SOLUTIONS

### ❌ Peta tidak muncul
✅ **Solusi**: 
- Periksa internet connection
- Buka browser console (F12) untuk melihat error
- Pastikan `<div id="map"></div>` atau `<div id="mapDigitalis"></div>` ada

### ❌ GPS tidak bekerja
✅ **Solusi**:
- Browser harus support Geolocation (Chrome, Firefox OK)
- Klik "Allow" saat browser minta permission
- Cek setting privacy browser
- HTTPS direkomendasikan (localhost OK)

### ❌ Marker tidak muncul
✅ **Solusi**:
- Cek koordinat valid: latitude -90 to 90, longitude -180 to 180
- Format GeoJSON harus: `[longitude, latitude]` (longitude dulu!)
- Periksa layer visibility di panel kiri

### ❌ Data tidak tersimpan
✅ **Solusi**:
- Isi semua field yang marked dengan ⭐
- Periksa browser console untuk error
- Cek database connection di `db-config.php`
- Periksa MySQL error log

### ❌ Polygon tidak tersimpan
✅ **Solusi**:
- Pastikan polygon valid sebelum submit
- Minimal 3 vertex untuk valid polygon
- GeoJSON format harus benar

---

## 📚 DOKUMENTASI LENGKAP

Untuk dokumentasi detail, baca: `SIG_MODULE_DOCUMENTATION.md`

Topics:
- Database Schema Details
- Function Reference
- API Endpoints
- Advanced Features
- Development Guide

---

## 🎓 CONTOH PENGGUNAAN

### Contoh 1: Tambah Perkebunan Kelapa Sawit
1. Klik **"+ Tambah Perkebunan"**
2. Isi nama: "Perkebunan Sawit Sentral"
3. Pilih komoditas: "Kelapa Sawit"
4. Luas: 500
5. Status: "Aktif"
6. Kepemilikan: "Swasta"
7. Pemilik: "PT Sawit Jaya"
8. Klik 📍 **"Ambil GPS"** atau klik di peta untuk tambah koordinat
9. Gambar polygon untuk area perkebunan
10. Klik **"Tambah Perkebunan"**

✅ Perkebunan + Koordinat + Area polygon tersimpan di peta!

### Contoh 2: Cari Perkebunan Karet di Area
1. Klik **"Peta SIG"**
2. Di panel kiri, dropdown "Filter Perkebunan"
3. Pilih komoditas: "Karet"
4. Status: (biarkan kosong atau pilih "Aktif")
5. Klik **"Terapkan Filter"**
6. Peta update menampilkan hanya perkebunan karet

✅ Terlihat perkebunan karet di map!

---

## 🚀 NEXT STEPS

Setelah setup berhasil, fitur yang bisa dikembangkan:

- [ ] Form input Observasi di UI (sekarang via API)
- [ ] Dashboard analytics dengan grafik
- [ ] Export data ke Excel/PDF
- [ ] Mobile app untuk field officers
- [ ] Weather integration (BMKG API)
- [ ] Notification system untuk alert
- [ ] Multi-user dengan role management
- [ ] Real-time sync dengan mobile app

---

## 📞 SUPPORT

**Error atau pertanyaan?**
1. Baca dokumentasi lengkap: `SIG_MODULE_DOCUMENTATION.md`
2. Cek browser console (F12) untuk error messages
3. Cek database di phpMyAdmin
4. Verifikasi `db-config.php` settings

---

**Selamat menggunakan Modul SIG! 🎉**

Jika ada pertanyaan atau saran fitur, silakan hubungi tim development.

---

**Version**: 1.0.0  
**Last Updated**: April 17, 2024
