# 🧪 TESTING GUIDE - Disbun Website

Panduan lengkap untuk mentest semua fitur website Disbun.

---

## ✅ Pre-Testing Checklist

Sebelum mulai testing, pastikan:

- [ ] XAMPP running (Apache + MySQL)
- [ ] Folder `/xampp/htdocs/disbun/` sudah ada
- [ ] Semua file sudah ter-copy ke folder
- [ ] Browser sudah di-clear cache (Ctrl+F5)
- [ ] Data folder `/data/` exists dan writable
- [ ] Assets folder `/assets/berita/` exists

---

## 🚀 Test 1: Akses Halaman Utama

**URL:** `http://localhost/disbun/`

### Expected Result:
- ✅ Homepage muncul dengan logo
- ✅ Menu navigasi tampil (Beranda, Berita, Profil, Galeri, Kontak)
- ✅ Responsive di mobile/tablet
- ✅ Tidak ada error di console (F12)

### Jika Error:
```
❌ Blank page → Buka F12, lihat error
❌ Logo tidak muncul → Check assets/logo.png ada
❌ CSS tidak terbaca → Check browser cache
```

---

## 🔐 Test 2: Login Admin

**URL:** `http://localhost/disbun/login.php`

### Step-by-step:
1. Buka login page
2. Masuk username: `admin`
3. Masuk password: `admin123`
4. Klik tombol "Masuk"

### Expected Result:
- ✅ Redirect ke dashboard
- ✅ Session created
- ✅ Dashboard menampilkan menu admin
- ✅ Logout button visible

### Test Wrong Password:
1. Coba password: `salah`
2. Expected: Error message muncul
3. ✅ Tidak re-direct, tetap di login page

---

## 📝 Test 3: Tambah Berita

**URL:** `http://localhost/disbun/admin/berita-manage.php`

### Cara Test:
1. Login admin terlebih dahulu
2. Klik menu "Kelola Berita"
3. Klik tombol "+ TAMBAH BERITA"

### Fill Form:
```
Judul: "Test Berita Pertama"
Kategori: "Berita"
Tanggal: (sesuai hari ini)
Konten: "Ini adalah berita test untuk testing sistem."
Gambar: (pilih image dari komputer)
```

### Expected Result:
- ✅ Form submit tanpa error
- ✅ Redirect ke berita-manage.php
- ✅ Success message: "Berita berhasil disimpan!"
- ✅ Berita muncul di table list

### Image Test:
- ✅ Upload JPG: Should work ✓
- ✅ Upload PNG: Should work ✓
- ✅ Upload GIF: Should work ✓
- ✅ Upload WebP: Should work ✓
- ❌ Upload PDF: Should fail ✗
- ❌ Upload > 5MB: Should fail ✗

---

## ✏️ Test 4: Edit Berita

### Cara Test:
1. Di berita-manage.php, klik "EDIT" pada berita yang baru dibuat
2. Ubah title menjadi: "Test Berita Pertama - EDITED"
3. Klik tombol "Simpan"

### Expected Result:
- ✅ Form pre-populated dengan data lama
- ✅ Image preview tampil
- ✅ Changes saved
- ✅ Redirect ke berita-manage.php
- ✅ Success message

---

## 🗑️ Test 5: Hapus Berita

### Cara Test:
1. Di berita-manage.php, klik "HAPUS" pada berita
2. Confirm dialog muncul
3. Klik OK untuk confirm

### Expected Result:
- ✅ Berita dihapus dari list
- ✅ Success message: "Berita berhasil dihapus!"
- ✅ Tidak ada berita di table

---

## 📰 Test 6: Lihat Berita di Public Page

**URL:** `http://localhost/disbun/berita.php`

### Expected Result (harus ada minimal 3 berita):
1. **List View:**
   - ✅ Thumbnail gambar tampil
   - ✅ Judul berita
   - ✅ Tanggal publikasi
   - ✅ Kategori
   - ✅ Pagination jika > 6 berita

2. **Detail View:**
   - ✅ Klik berita → halaman detail terbuka
   - ✅ URL: `berita-detail.php?id=1`
   - ✅ Gambar penuh tampil
   - ✅ Isi berita lengkap
   - ✅ Meta info (tanggal, kategori)
   - ✅ Sidebar related articles

---

## 📊 Test 7: Export Data

**URL:** `http://localhost/disbun/admin/export.php`

### Test Export CSV:
1. Klik "Export CSV"
2. File `berita_YYYY-MM-DD_HH-MM-SS.csv` download
3. Buka dengan Excel/Spreadsheet
4. ✅ Data lengkap, UTF-8 readable

### Test Export JSON:
1. Klik "Export JSON"
2. File `berita_YYYY-MM-DD_HH-MM-SS.json` download
3. Buka dengan text editor
4. ✅ JSON valid, bisa di-parse

### Test Export ZIP (Backup):
1. Klik "Backup Data"
2. File `backup_YYYY-MM-DD_HH-MM-SS.zip` download
3. Extract ZIP
4. ✅ Folder `berita.json` ada
5. ✅ Folder `images/` berisi gambar
6. ✅ Size < 50MB

---

## 📥 Test 8: Import Data

**URL:** `http://localhost/disbun/admin/import.php`

### Cara Test:
1. Export data dulu (buat backup)
2. Delete beberapa berita
3. Go to import page
4. Upload file ZIP dari export
5. Klik tombol "Restore"

### Expected Result:
- ✅ Success message
- ✅ Berita kembali
- ✅ Gambar ter-restore
- ✅ Data utuh seperti semula

---

## 🔄 Test 9: Migration JSON to MySQL

**OPTIONAL - Hanya jika ingin pakai MySQL**

### Prerequisite:
1. MySQL sudah running
2. Database `disbun_db` sudah dibuat
3. SQL file `setup/create-database.sql` sudah diimport

### Cara Test:
1. **URL:** `http://localhost/disbun/admin/migrate-json-to-mysql.php`
2. Baca informasi di halaman
3. Klik tombol "Mulai Migrasi"
4. Confirm dialog

### Expected Result:
- ✅ Success message: "✅ Migrasi selesai! Berhasil: X"
- ✅ Berita muncul di public page (sama seperti JSON)
- ✅ Dashboard dropdown USE_MYSQL = true
- ✅ Edit/Delete berita masih berfungsi
- ✅ Export masih works

### Verification:
```bash
# Buka phpMyAdmin
http://localhost/phpmyadmin

# Database: disbun_db
# Table: berita
# ✅ Hitung rows, harus sama dengan JSON
```

---

## 🖼️ Test 10: Responsiveness

### Desktop Test (1200px+):
```
http://localhost/disbun/
✅ Full layout
✅ Sidebar + content
✅ Multi-column grid
```

### Tablet Test (768px-1199px):
```
Browser resize ke width 1000px
✅ Layout menyesuaikan
✅ Menu masih accessible
✅ Content readable
```

### Mobile Test (<768px):
```
Browser resize ke width 375px
✅ Layout stacked
✅ Menu jadi hamburger (jika ada)
✅ Touch-friendly buttons
✅ Images scaled properly
```

**Tools:** F12 DevTools → Device Emulation

---

## 🐛 Test 11: Error Handling

### Test 1: Invalid Login
```
Username: admin
Password: wrongpassword
Expected: Error message
```

### Test 2: Delete Non-existent News
```
URL: admin/delete-news.php?id=99999
Expected: Redirect to list (no crash)
```

### Test 3: Upload Invalid File
```
File type: .txt or .pdf
Expected: Error message, file not uploaded
```

### Test 4: Session Expiry
```
1. Login
2. Wait 30 minutes
3. Refresh page
Expected: Redirect to login
```

---

## 📝 Test 12: Data Integrity

### JSON Database:
```bash
# Open data/berita.json
✅ Valid JSON format
✅ All fields present
✅ UTF-8 encoded
✅ Readable structure
```

### MySQL Database:
```bash
# phpMyAdmin → disbun_db → berita
✅ All rows present
✅ Foreign keys valid
✅ Timestamps correct
✅ Images linked correctly
```

---

## 🎯 Final Checklist

### Core Features:
- [ ] Berita dapat ditambah
- [ ] Berita dapat diedit
- [ ] Berita dapat dihapus
- [ ] Berita muncul di public page
- [ ] Gambar terupload dan tampil
- [ ] Pagination bekerja

### Admin Panel:
- [ ] Login works
- [ ] Logout works
- [ ] Dashboard loads
- [ ] Menu navigation works
- [ ] Session persistent

### Database:
- [ ] JSON database works
- [ ] MySQL option available
- [ ] Dual-mode switching works
- [ ] Migration successful

### Export/Import:
- [ ] CSV export works
- [ ] JSON export works
- [ ] ZIP backup works
- [ ] Import/restore works

### UI/UX:
- [ ] Responsive design
- [ ] Buttons clickable
- [ ] Forms submittable
- [ ] Messages visible
- [ ] No console errors

### Documentation:
- [ ] README.md exists
- [ ] QUICK_START.txt exists
- [ ] SETUP_MYSQL.md exists
- [ ] TROUBLESHOOTING.md exists
- [ ] STRUKTUR_FOLDER.txt exists

---

## 🚀 Success Criteria

Website dinyatakan **READY FOR PRODUCTION** jika:

```
✅ Semua 12 test group passed
✅ Tidak ada console errors
✅ Database persisten
✅ Responsif di semua device
✅ Documentation lengkap
✅ Performance acceptable
✅ Security checks passed
```

---

## 📊 Testing Report Template

```markdown
# Testing Report - [DATE]

## Results Summary
- Total Tests: 12
- Passed: ___
- Failed: ___
- Skipped: ___

## Issues Found
(List any bugs or issues)

## Performance
- Page Load: ___ ms
- Database Query: ___ ms
- Upload: ___ MB/s

## Browser Compatibility
- Chrome: ✅/❌
- Firefox: ✅/❌
- Safari: ✅/❌
- Edge: ✅/❌

## Conclusion
(Approved / Needs Fixes)

## Tester Name: ___________
## Date: ___________
```

---

**Testing Guide - Disbun Website**  
**Version 1.0 - April 2026**
