# DOKUMENTASI MODUL SIG (SISTEM INFORMASI GEOGRAFIS)
## Aplikasi Pendataan dan Monitoring Perkebunan

---

## 📋 DAFTAR ISI
1. [Overview](#overview)
2. [Fitur Utama](#fitur-utama)
3. [Instalasi & Setup](#instalasi--setup)
4. [Struktur Database](#struktur-database)
5. [Panduan Penggunaan](#panduan-penggunaan)
6. [API Endpoints](#api-endpoints)
7. [Troubleshooting](#troubleshooting)

---

## 🎯 OVERVIEW

Modul SIG adalah sistem terintegrasi untuk mengelola data perkebunan secara geografis dengan visualisasi peta interaktif menggunakan Leaflet.js. Modul ini memungkinkan:

- **Pemetaan Lokasi Perkebunan** - Visualisasi lokasi perkebunan di peta interaktif
- **Digitalisasi Area** - Menggambar dan menyimpan area perkebunan dalam format polygon
- **Manajemen Koordinat GPS** - Input koordinat manual atau otomatis dari GPS device
- **Layer Management** - Kontrol visibilitas berbagai layer peta (perkebunan, observasi, jalan, batas admin)
- **Query Spasial** - Pencarian perkebunan berdasarkan area geografis dan jarak
- **Field Observations** - Pencatatan observasi lapangan dengan lokasi geografis
- **Statistik & Reporting** - Dashboard dengan statistik perkebunan berdasarkan status dan komoditas

---

## ✨ FITUR UTAMA

### 1. PETA INTERAKTIF
- **Teknologi**: Leaflet.js + OpenStreetMap
- **Zoom Level**: Zoom hingga 19 untuk detail tinggi
- **Base Maps**: OpenStreetMap (dapat ditambah Google Maps, Satellite, dll)
- **Responsive**: Cocok untuk desktop, tablet, dan mobile

### 2. DIGITALISASI AREA (POLYGON DRAWING)
- Gambar area perkebunan langsung di peta
- Konversi ke format GeoJSON
- Hitung luas area otomatis (bisa diimplementasikan dengan library)
- Edit polygon yang sudah ada

### 3. MANAJEMEN KOORDINAT GPS
- **Input Manual**: Masukkan latitude/longitude secara manual
- **Input Otomatis**: Ambil koordinat dari GPS device browser
- **Multiple Points**: Simpan beberapa titik per perkebunan (pusat, batas, landmark, akses)
- **Visualisasi**: Tampilkan sebagai marker di peta

### 4. LAYER MANAGEMENT
- Toggle visibility layer perkebunan, observasi, jalan, batas administratif
- Warna layer dapat dikustomisasi
- Sistem urutan layer yang dapat diatur
- Filtering berdasarkan layer type

### 5. OBSERVASI LAPANGAN
- Pencatatan kondisi tanaman dari lapangan
- Deteksi hama/penyakit dengan tingkat keparahan
- Lokasi observasi dengan koordinat GPS
- Rekomendasi penanganan otomatis
- Foto/dokumentasi

### 6. QUERY SPASIAL
- Pencarian perkebunan dalam bounding box
- Pencarian perkebunan dalam radius tertentu (distance query)
- Filter berdasarkan status dan komoditas
- Hasil realtime

### 7. STATISTIK DASHBOARD
- Total perkebunan dan total luas
- Breakdown per status (aktif, idle, rehabilitasi)
- Breakdown per komoditas
- Visualisasi data

---

## 🛠️ INSTALASI & SETUP

### 1. DATABASE SETUP

Jalankan query SQL di `setup/create-database.sql`:

```bash
mysql -u root -p disbun_db < setup/create-database.sql
```

Atau import melalui phpMyAdmin.

**Tabel-tabel yang dibuat:**
- `perkebunan` - Master data perkebunan
- `perkebunan_polygon` - Area/polygon perkebunan
- `perkebunan_koordinat` - Titik koordinat GPS
- `observasi_lapangan` - Data observasi lapangan
- `peta_layer` - Konfigurasi layer peta
- `sig_history` - Riwayat perubahan data SIG

### 2. FILE-FILE YANG DIPERLUKAN

```
admin/
├── sig-peta.php              # Halaman peta utama
├── perkebunan-form.php       # Form tambah/edit perkebunan
├── perkebunan-manage.php     # List & manage perkebunan
└── sig-handler.php           # AJAX & form handler

includes/
├── database-mysql.php        # Sudah diupdate dengan fungsi SIG
```

### 3. LIBRARY EKSTERNAL (CDN)

Sudah included di file HTML:
- **Leaflet.js** v1.9.4 (untuk peta interaktif)
- **Leaflet Draw** v1.0.4 (untuk drawing tools)
- **OpenStreetMap** tiles (basemap gratis)

Tidak perlu install apapun, semua dari CDN!

### 4. KONFIGURASI DATABASE

File `includes/db-config.php` sudah diatur:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'disbun_db');
```

Sesuaikan dengan konfigurasi XAMPP Anda.

---

## 📊 STRUKTUR DATABASE

### Tabel: `perkebunan`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- nama_perkebunan (VARCHAR 255, UNIQUE)
- jenis_komoditas (VARCHAR 100)
- luas_area (DECIMAL 10,2) - dalam hektar
- status_lahan (ENUM: aktif, idle, rehabilitasi)
- kepemilikan (ENUM: pemerintah, swasta, petani)
- tahun_tanam (INT)
- varietas (VARCHAR 100)
- pemilik_nama (VARCHAR 255)
- pemilik_kontak (VARCHAR 20)
- pemilik_email (VARCHAR 100)
- deskripsi (TEXT)
- foto_perkebunan (VARCHAR 255)
- created_at, updated_at (TIMESTAMP)
```

### Tabel: `perkebunan_polygon`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- perkebunan_id (INT, FOREIGN KEY)
- polygon_geojson (LONGTEXT) - format GeoJSON
- koordinat_pusat (POINT) - spatial data
- luas_terukur (DECIMAL 10,2)
- created_at, updated_at (TIMESTAMP)
```

### Tabel: `perkebunan_koordinat`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- perkebunan_id (INT, FOREIGN KEY)
- tipe_titik (ENUM: pusat, batas, landmark, akses)
- latitude (DECIMAL 10,8)
- longitude (DECIMAL 11,8)
- koordinat (POINT) - spatial data
- elevasi (DECIMAL 8,2) - ketinggian
- deskripsi (VARCHAR 255)
- foto (VARCHAR 255)
- input_method (ENUM: manual, gps, digitasi)
- created_at, updated_at (TIMESTAMP)
```

### Tabel: `observasi_lapangan`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- perkebunan_id (INT, FOREIGN KEY)
- tanggal_observasi (DATE)
- jam_observasi (TIME)
- latitude, longitude (DECIMAL)
- koordinat (POINT)
- tipe_observasi (ENUM: kondisi_tanaman, hama_penyakit, cuaca, aktivitas, maintenance)
- deskripsi (TEXT)
- tingkat_keparahan (ENUM: rendah, sedang, tinggi)
- rekomendasi (TEXT)
- foto (VARCHAR 255)
- petugas_nama (VARCHAR 100)
- petugas_kontak (VARCHAR 20)
- status (ENUM: baru, proses, selesai)
- created_at, updated_at (TIMESTAMP)
```

### Tabel: `peta_layer`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- nama_layer (VARCHAR 100, UNIQUE)
- tipe_layer (ENUM: perkebunan, jalan, batas_admin, cuaca, observasi, custom)
- deskripsi (TEXT)
- warna_layer (VARCHAR 7) - hex color
- icon_layer (VARCHAR 100)
- is_visible (TINYINT 0/1)
- urutan (INT)
- geojson_data (LONGTEXT)
- created_at, updated_at (TIMESTAMP)
```

---

## 📖 PANDUAN PENGGUNAAN

### A. HALAMAN PETA UTAMA (`sig-peta.php`)

**URL**: `http://localhost/disbun/admin/sig-peta.php`

**Fitur:**
1. **Peta Interaktif di tengah** - Menampilkan semua perkebunan
2. **Panel Statistik (kiri)** - Menampilkan total perkebunan, luas, per status, per komoditas
3. **Layer Management (kiri bawah)** - Checkbox untuk show/hide layer
4. **Filter (kiri bawah)** - Filter berdasarkan komoditas dan status

**Cara Penggunaan:**
1. Buka halaman peta
2. Lihat marker perkebunan (titik hijau) dan polygon (area hijau transparan)
3. Lihat marker observasi (warna berbeda sesuai tipe)
4. Klik marker untuk lihat detail popup
5. Toggle layer di panel kiri untuk tampilkan/sembunyikan
6. Gunakan filter untuk mencari perkebunan spesifik
7. Zoom in/out dengan scroll mouse atau tombol +/-
8. Klik "Tambah Perkebunan" untuk tambah data baru

---

### B. FORM TAMBAH PERKEBUNAN (`perkebunan-form.php`)

**URL**: 
- Tambah: `http://localhost/disbun/admin/perkebunan-form.php`
- Edit: `http://localhost/disbun/admin/perkebunan-form.php?id=1`

**Section 1: Informasi Dasar**
- Nama Perkebunan (required)
- Jenis Komoditas (required) - Pilih dari dropdown
- Luas Area (required) - Dalam hektar
- Status Lahan (required) - Aktif, Idle, atau Rehabilitasi
- Kepemilikan (required) - Pemerintah, Swasta, atau Petani
- Tahun Tanam
- Varietas Tanaman
- Deskripsi

**Section 2: Informasi Pemilik**
- Nama Pemilik
- Kontak Pemilik (format: +62812345678)
- Email Pemilik

**Section 3: Koordinat & Lokasi (SIG)**
- **Peta Interaktif**: Untuk digitalisasi area
- **Alat Pemetaan**:
  - 📍 **Ambil GPS**: Klik untuk mengambil koordinat otomatis dari browser GPS
  - 🗑️ **Hapus Semua**: Hapus semua koordinat dan polygon
- **Cara Menambah Koordinat**:
  1. Klik tombol "📍 Ambil GPS" untuk ambil lokasi otomatis, ATAU
  2. Klik langsung di peta untuk tambah marker manual
  3. Drag polygon tool untuk menggambar area perkebunan
  4. Edit polygon dengan memindahkan vertex
  5. Lihat daftar koordinat di panel kanan

**Submit**:
- Klik "➕ Tambah Perkebunan" atau "💾 Simpan Perubahan" untuk submit
- Data akan disimpan ke database beserta koordinat dan polygon

---

### C. HALAMAN KELOLA PERKEBUNAN (`perkebunan-manage.php`)

**URL**: `http://localhost/disbun/admin/perkebunan-manage.php`

**Fitur:**
1. **Search Box** - Cari perkebunan berdasarkan nama atau komoditas
2. **Statistik Cards** - Total perkebunan, luas, aktif, komoditas
3. **Tabel Data** - List perkebunan dengan kolom:
   - Nama Perkebunan
   - Komoditas
   - Luas (ha)
   - Status (dengan badge warna)
   - Kepemilikan
   - Pemilik
   - Aksi (Lihat, Edit, Hapus)

**Aksi:**
- **👁️ Lihat**: Redirect ke peta SIG untuk melihat detail perkebunan
- **✏️ Edit**: Buka form edit untuk ubah data
- **🗑️ Hapus**: Hapus perkebunan dan semua data terkaitnya (koordinat, polygon, observasi)

---

### D. FUNCTION-FUNCTION YANG TERSEDIA

File `includes/database-mysql.php` sudah dilengkapi dengan fungsi SIG berikut:

#### Perkebunan Management
```php
DatabaseMySQL::getAllPerkebunan()                    // Ambil semua perkebunan
DatabaseMySQL::getPerkebunanById($id)                // Ambil perkebunan by ID
DatabaseMySQL::getPerkebunanByStatus($status)        // Ambil perkebunan by status
DatabaseMySQL::getPerkebunanByKomoditas($komoditas)  // Ambil perkebunan by komoditas
DatabaseMySQL::addPerkebunan($data)                  // Tambah perkebunan
DatabaseMySQL::updatePerkebunan($id, $data)          // Update perkebunan
DatabaseMySQL::deletePerkebunan($id)                 // Hapus perkebunan
```

#### Koordinat & Polygon
```php
DatabaseMySQL::addPolygonPerkebunan($perkebunan_id, $geojson, $luas)
DatabaseMySQL::getPolygonByPerkebunan($perkebunan_id)
DatabaseMySQL::addKoordinatPerkebunan($perkebunan_id, $lat, $lng, $tipe, $data)
DatabaseMySQL::getKoordinatPerkebunan($perkebunan_id)
DatabaseMySQL::getAllKoordinatGeoJSON()              // Return GeoJSON format
DatabaseMySQL::getAllPolygonGeoJSON()                // Return GeoJSON format
```

#### Observasi Lapangan
```php
DatabaseMySQL::addObservasiLapangan($perkebunan_id, $data)
DatabaseMySQL::getObservasiLapangan($perkebunan_id, $limit)
DatabaseMySQL::getObservasiGeoJSON($tipe)            // Return GeoJSON format
```

#### Layer Management
```php
DatabaseMySQL::getAllLayers()                        // Ambil semua layer
DatabaseMySQL::getVisibleLayers()                    // Ambil layer yang visible
DatabaseMySQL::addLayer($nama, $tipe, $deskripsi, $warna, $icon)
DatabaseMySQL::toggleLayerVisibility($layer_id)
```

#### Spatial Query
```php
DatabaseMySQL::getPerkebunanInBoundingBox($minLat, $minLng, $maxLat, $maxLng)
DatabaseMySQL::searchPerkebunanByDistance($lat, $lng, $radiusKm)
DatabaseMySQL::getStatistikPerkebunan()
```

---

## 🔌 API ENDPOINTS

### GET Endpoints (via `sig-handler.php`)

#### 1. Get All Data as GeoJSON
```
GET /admin/sig-handler.php?action=get_all_geojson&json=1
Response:
{
  "success": true,
  "data": {
    "koordinat": {...},        // FeatureCollection
    "polygon": {...},           // FeatureCollection
    "observasi": {...}          // FeatureCollection
  }
}
```

#### 2. Get Perkebunan Detail
```
GET /admin/sig-handler.php?action=get_perkebunan_json&id=1&json=1
Response:
{
  "success": true,
  "data": {
    "perkebunan": {...},
    "koordinat": [...],
    "polygon": {...},
    "observasi": [...]
  }
}
```

#### 3. Get Statistics
```
GET /admin/sig-handler.php?action=get_statistics&json=1
Response:
{
  "success": true,
  "data": {
    "total_perkebunan": 10,
    "total_luas": 500.50,
    "per_status": {...},
    "per_komoditas": {...}
  }
}
```

#### 4. Search Perkebunan
```
GET /admin/sig-handler.php?action=search_perkebunan&q=Kelapa&komoditas=Kelapa%20Sawit&status=aktif&json=1
Parameters:
  - q: query search
  - komoditas: filter komoditas
  - status: filter status (aktif, idle, rehabilitasi)
```

#### 5. Search by Bounding Box
```
GET /admin/sig-handler.php?action=get_bounding_box&minLat=-1&minLng=123&maxLat=1&maxLng=125&json=1
Response: List perkebunan dalam area
```

#### 6. Search by Distance
```
GET /admin/sig-handler.php?action=search_by_distance&lat=-0.5&lng=123.5&radius=5&json=1
Response: Perkebunan dalam radius 5 km dari koordinat (-0.5, 123.5)
```

### POST Endpoints (via `sig-handler.php`)

#### 1. Tambah Perkebunan
```
POST /admin/sig-handler.php
action=add_perkebunan
nama_perkebunan=Perkebunan ABC
jenis_komoditas=Kelapa Sawit
luas_area=100.50
status_lahan=aktif
kepemilikan=swasta
tahun_tanam=2010
varietas=Dura
pemilik_nama=John Doe
pemilik_kontak=+628123456789
pemilik_email=john@example.com
deskripsi=Deskripsi perkebunan
coordinates_json=[{"lat":-0.5,"lng":123.5},...]
polygon_json={"type":"Polygon","coordinates":[[[123.5,-0.5],...]]}
```

#### 2. Update Perkebunan
```
POST /admin/sig-handler.php
action=update_perkebunan
id=1
[same fields as add]
```

#### 3. Delete Perkebunan
```
POST /admin/sig-handler.php
action=delete_perkebunan
id=1
```

#### 4. Tambah Observasi
```
POST /admin/sig-handler.php
action=add_observasi
perkebunan_id=1
latitude=-0.5
longitude=123.5
tanggal_observasi=2024-04-17
jam_observasi=14:30
tipe_observasi=hama_penyakit
deskripsi=Ditemukan hama ulat pemakan daun
tingkat_keparahan=tinggi
rekomendasi=Semprot insektisida
foto=path/to/foto.jpg
petugas_nama=Ahmad
petugas_kontak=+628123456789
```

---

## 🐛 TROUBLESHOOTING

### 1. Peta tidak muncul
**Masalah**: Halaman kosong atau peta tidak muncul
**Solusi**:
- Periksa browser console (F12) untuk error
- Cek koneksi internet (Leaflet dan CDN harus accessible)
- Cek file `id="map"` atau `id="mapDigitalis"` ada di HTML

### 2. GPS tidak bekerja
**Masalah**: Tombol "Ambil GPS" tidak bekerja
**Solusi**:
- Browser harus support Geolocation API (Chrome, Firefox, Edge OK)
- HTTPS direkomendasikan untuk production (localhost OK)
- User harus klik "Allow" saat browser minta permission
- Cek setting privacy browser

### 3. Marker tidak muncul di peta
**Masalah**: Data sudah di database tapi marker tidak muncul
**Solusi**:
- Cek GeoJSON format valid: `coordinates: [longitude, latitude]` (PERHATIAN: longitude dulu!)
- Cek koordinat valid: latitude -90 to 90, longitude -180 to 180
- Periksa query di database: `SELECT * FROM perkebunan_koordinat`
- Cek layer visibility di panel kiri

### 4. Polygon tidak tersimpan
**Masalah**: Gambar polygon di peta tapi tidak tersimpan
**Solusi**:
- GeoJSON harus valid JSON format
- Field `polygon_json` di form harus terisi sebelum submit
- Browser console cek apakah JSON valid

### 5. Data tidak disimpan ke database
**Masalah**: Form submit tapi data tidak ada
**Solusi**:
- Periksa error di `sig-handler.php` (buka view source)
- Cek MySQL error: buka database langsung
- Cek required field: nama_perkebunan dan jenis_komoditas harus ada
- Cek koneksi database di `db-config.php`

### 6. Layer toggle tidak bekerja
**Masalah**: Checkbox layer bergerak tapi peta tidak berubah
**Solusi**:
- Cek layer type di database `peta_layer.tipe_layer`
- Layer harus ada di layerGroups object di JavaScript
- Periksa GeoJSON data ada untuk layer tersebut

### 7. Search/Filter tidak bekerja
**Masalah**: Filter tidak menampilkan hasil
**Solusi**:
- Cek query parameter lengkap
- Database harus punya data dengan filter tersebut
- Periksa spelling komoditas atau status

---

## 📝 NEXT STEPS & IMPROVEMENTS

Fitur yang bisa ditambahkan di fase berikutnya:

1. **Mobile App** - Flutter/React Native untuk field officers
2. **Weather Integration** - API BMKG untuk data cuaca real-time
3. **IoT Sensors** - Integrasi sensor untuk monitoring otomatis
4. **Analytics Dashboard** - Grafik dan reporting yang lebih advanced
5. **Multi-user Roles** - Role-based access control
6. **Data Export** - Export ke Excel, PDF, GeoJSON
7. **Satellite Imagery** - Integrasi Google Earth Engine
8. **Alert System** - Push notification untuk kondisi kritis
9. **Mobile Offline** - Sinkronisasi data offline
10. **3D Visualization** - Tampilan 3D perkebunan

---

## 📞 SUPPORT

Untuk pertanyaan atau masalah:
1. Cek troubleshooting di atas
2. Periksa browser console (F12) untuk error messages
3. Cek database langsung di phpMyAdmin
4. Lihat file error log di server

---

**Version**: 1.0.0  
**Last Updated**: April 17, 2024  
**Author**: SIG Development Team
