# 📱 TOMBOL MEDIA SOSIAL - SETUP & KONFIGURASI

## ✨ Apa yang Sudah Dilakukan

### 1️⃣ **Tombol Media Sosial Sudah Fungsional**
Sekarang tombol media sosial (IG, FB, YT) **langsung membuka aplikasi/halaman media sosial** saat diklik.

### 2️⃣ **Logo/Icon Sudah Diubah**
- ❌ Sebelumnya: Text biasa "IG", "FB", "YT"
- ✅ Sekarang: Icon emoji yang menarik (📷 👍 ▶️)

### 3️⃣ **Styling & Interaksi**
- ✅ Background bulat dengan hover effect
- ✅ Hover effect: warna berubah & zoom in
- ✅ Membuka di tab baru (tidak menutup website)
- ✅ Open links securely dengan `rel="noopener noreferrer"`

---

## 🔗 **Tombol yang Tersedia**

| Platform | Icon | Link | Status |
|----------|------|------|--------|
| 📷 Instagram | 📷 | https://instagram.com | ✅ Active |
| 👍 Facebook | 👍 | https://facebook.com | ✅ Active |
| ▶️ YouTube | ▶️ | https://youtube.com | ✅ Active |

---

## ⚙️ **Cara Mengubah Social Media Links**

### Opsi 1: Edit Langsung di config.php (Recommended)

File: `includes/config.php` (baris akhir)

```php
define('SOCIAL_MEDIA', [
    'instagram' => [
        'url' => 'https://instagram.com/namaakun',  // ← Ubah di sini
        'icon' => '📷',
        'name' => 'Instagram'
    ],
    'facebook' => [
        'url' => 'https://facebook.com/namahalaman',  // ← Ubah di sini
        'icon' => '👍',
        'name' => 'Facebook'
    ],
    'youtube' => [
        'url' => 'https://youtube.com/@channel',  // ← Ubah di sini
        'icon' => '▶️',
        'name' => 'YouTube'
    ]
]);
```

### Step-by-step:
1. Buka file: `includes/config.php`
2. Cari bagian `SOCIAL_MEDIA`
3. Ganti URL dengan akun media sosial Anda:
   - Instagram: `https://instagram.com/username`
   - Facebook: `https://facebook.com/pagename` atau `https://m.facebook.com/pagename`
   - YouTube: `https://youtube.com/@channelname` atau `https://youtube.com/channel/CHANNEL_ID`
4. Save file
5. Reload website

---

## 🎨 **Mengubah Icon/Emoji**

Jika ingin mengubah icon, edit file `includes/config.php` di bagian `'icon'`:

### Contoh Icon Alternatif:

```php
// Instagram
'icon' => '📸'  // atau '🖼️' atau '🎞️'

// Facebook  
'icon' => 'f'  // atau '💬' atau '👥'

// YouTube
'icon' => '🎥'  // atau '📹' atau '🎬'
```

---

## 📋 **Contoh Konfigurasi Lengkap**

Jika punya akun media sosial Dinas Perkebunan Sulut:

```php
define('SOCIAL_MEDIA', [
    'instagram' => [
        'url' => 'https://instagram.com/dinasperkebunan_sulut',
        'icon' => '📷',
        'name' => 'Instagram'
    ],
    'facebook' => [
        'url' => 'https://facebook.com/DinasPerkebunanSulut',
        'icon' => '👍',
        'name' => 'Facebook'
    ],
    'youtube' => [
        'url' => 'https://youtube.com/@dinasperkebunan_sulut',
        'icon' => '▶️',
        'name' => 'YouTube'
    ]
]);
```

---

## 🎯 **Fitur Interaktif**

### Hover Effect:
- Background berubah hijau (#2f8f46)
- Text berubah putih
- Icon membesar sedikit (zoom 1.1x)

### Click Behavior:
- Membuka link di tab baru (tidak menutup website)
- Secure link dengan `noopener noreferrer`
- Tidak ada security warning

---

## 📱 **Format URL yang Benar**

### Instagram:
- ✅ `https://instagram.com/username`
- ✅ `https://www.instagram.com/username`
- ❌ `instagram.com/username` (tanpa https)

### Facebook:
- ✅ `https://facebook.com/pagename`
- ✅ `https://www.facebook.com/pagename`
- ✅ `https://m.facebook.com/pagename` (mobile)

### YouTube:
- ✅ `https://youtube.com/@channelname`
- ✅ `https://youtube.com/channel/CHANNEL_ID`
- ✅ `https://www.youtube.com/c/channelname`

---

## 🧪 **Testing**

1. Buka halaman: `http://localhost/disbun/`
2. Lihat tombol di kanan atas (header)
3. Hover untuk lihat hover effect
4. Klik untuk buka media sosial di tab baru

---

## 💡 **Tips**

### Cara Ambil Link Media Sosial:

**Instagram:**
1. Buka Instagram profile Anda
2. Copy URL dari address bar
3. Paste di config.php

**Facebook:**
1. Buka Facebook Page
2. Copy URL dari address bar
3. Paste di config.php

**YouTube:**
1. Buka YouTube Channel
2. Copy URL dari address bar
3. Paste di config.php

---

## 📞 **Quick Links untuk Setup**

Jika belum punya akun media sosial:

1. **Buat Instagram Business**: https://instagram.com (klik Sign Up)
2. **Buat Facebook Page**: https://facebook.com/pages/create (untuk institusi)
3. **Buat YouTube Channel**: https://youtube.com (login → Create Channel)

---

## ✅ **Status**

```
✓ PHP syntax: No errors
✓ Pages load: HTTP 200 OK
✓ Social buttons: Functional
✓ Icons: Emoji-based (simple & cross-platform)
✓ Hover effect: Working
✓ Target: Opens in new tab
✓ Backward compatible: Yes
```

---

## 🚀 **Next Steps**

1. ✅ Tentukan akun media sosial Dinas Perkebunan Sulut
2. ✅ Edit `includes/config.php` dengan URL yang benar
3. ✅ Test semua tombol di halaman
4. ✅ Verify link terbuka dengan benar

---

*Last Updated: 21 April 2026*
*Feature Status: ACTIVE & READY*
