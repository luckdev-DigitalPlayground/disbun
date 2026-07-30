# 📑 FILE INDEX & QUICK REFERENCE

**Complete file listing with descriptions and purposes**

---

## 🏠 ROOT FOLDER FILES

### Page Files
| File | Size | Purpose |
|------|------|---------|
| `index.php` | 4.5 KB | Homepage/landing page |
| `login.php` | 3.2 KB | Admin login page |
| `berita.php` | 4.2 KB | Public news listing page |
| `berita-detail.php` | 5.8 KB | Public news detail page |
| `profil.php` | 2.8 KB | Dinas profile page |
| `galeri.php` | 2.5 KB | Gallery page |
| `kontak.php` | 2.3 KB | Contact page |

### System Files
| File | Purpose |
|------|---------|
| `get-logo.php` | PHP endpoint for serving logo image |
| `style.css` | Main CSS stylesheet |
| `script.js` | Main JavaScript file |

---

## 👨‍💼 /ADMIN/ FOLDER - ADMIN PANEL

### Main Admin Files
| File | Purpose | Used For |
|------|---------|----------|
| `dashboard.php` | Admin dashboard | Home page after login |
| `logout.php` | Logout handler | Session termination |

### News Management
| File | Purpose | Action |
|------|---------|--------|
| `berita-manage.php` | News list/management | View all news, Edit, Delete |
| `berita-form.php` | News form | Add new news or Edit existing |
| `delete-news.php` | Delete handler | Process news deletion |
| `news-handler.php` | Helper functions | Wrapper for database operations |

### Gallery Management
| File | Purpose |
|------|---------|
| `galeri-manage.php` | Gallery management |

### Data Tools
| File | Purpose | Action |
|------|---------|--------|
| `export.php` | Export data | CSV, JSON, ZIP formats |
| `import.php` | Import/restore data | Restore from ZIP backup |

### Database Migration
| File | Purpose | **NEW** |
|------|---------|--------|
| `migrate-json-to-mysql.php` | JSON to MySQL migration | ✅ ADDED |

---

## 📚 /INCLUDES/ FOLDER - SHARED CODE

### Core Configuration
| File | Purpose | **STATUS** |
|------|---------|-----------|
| `config.php` | Main configuration & session setup | ✅ UPDATED with dual-mode |
| `database.php` | JSON database class | ✅ RESTORED |
| `database-mysql.php` | MySQL database class | ✅ CREATED |
| `db-config.php` | MySQL connection config | ✅ CREATED |

### Templates
| File | Purpose |
|------|---------|
| `header.php` | Template for page header |
| `footer.php` | Template for page footer |

### Utilities
| File | Purpose |
|------|---------|
| `logo.php` | Logo handling functions |

---

## 🖼️ /ASSETS/ FOLDER - MEDIA FILES

```
assets/
├── logo.png              (Logo image file)
├── logo.svg              (Logo SVG version)
└── /berita/              (News images folder)
    ├── berita_1_xxx.jpg
    ├── berita_2_xxx.png
    └── ... (auto-created when uploading)
```

---

## 💾 /DATA/ FOLDER - DATABASE FILES

```
data/
└── berita.json           (JSON database file)
    Contains: Array of news items
    Format: JSON
    Encoding: UTF-8
```

---

## 🛠️ /SETUP/ FOLDER - SETUP FILES

```
setup/
└── create-database.sql   (MySQL database schema)
    Tables:
    - berita (news)
    - admin_users (users)
```

---

## 📦 /BACKUPS/ FOLDER - AUTO-GENERATED

```
backups/
└── backup_2026-04-16_10-30-45.zip
    └── Contains:
        - berita.json
        - images/ (folder with all uploaded images)
```

*Auto-created when exporting backup*

---

## 📖 DOCUMENTATION FILES

### Getting Started
| File | Size | Contains |
|------|------|----------|
| `QUICK_START.txt` | 3 KB | 5-minute setup guide |
| `README.md` | 8 KB | Full documentation |

### Setup & Configuration
| File | Size | Contains | **NEW** |
|------|------|----------|--------|
| `SETUP_MYSQL.md` | 6 KB | MySQL database setup | ✅ ADDED |
| `STRUKTUR_FOLDER.txt` | 5 KB | Folder structure info | ✅ ADDED |

### Troubleshooting & Testing
| File | Size | Contains | **NEW** |
|------|------|----------|--------|
| `TROUBLESHOOTING.md` | 12 KB | Error solutions | ✅ ADDED |
| `TESTING_GUIDE.md` | 15 KB | Feature testing guide | ✅ ADDED |

### Reports & Verification
| File | Size | Contains | **NEW** |
|------|------|----------|--------|
| `COMPLETION_REPORT.md` | 10 KB | What's completed | ✅ ADDED |
| `FILE_VERIFICATION.md` | 8 KB | File checklist | ✅ ADDED |
| `FILE_INDEX.md` | This file | File reference | ✅ ADDED |

---

## 🔑 FILE PURPOSE QUICK REFERENCE

### Must Edit Files (if needed)
1. `includes/config.php` - Admin credentials, database mode
2. `includes/db-config.php` - MySQL connection settings
3. `includes/header.php` - Site branding
4. `includes/footer.php` - Footer content

### Must NOT Edit (core logic)
1. `includes/database.php` - Database operations
2. `admin/berita-manage.php` - Admin panel
3. `berita.php` - Public news page

### Should Copy AS-IS (ready to use)
1. `admin/migrate-json-to-mysql.php` - Migration tool
2. `admin/export.php` - Export feature
3. `admin/import.php` - Restore feature

---

## 🎯 FILE DEPENDENCIES

```
Flow Chart:

┌─────────────────┐
│   index.php     │ (User enters site)
└────────┬────────┘
         │
    includes/
    ├── config.php (session, auth)
    ├── header.php (template)
    └── footer.php (template)
         │
    ┌────┴──────┬──────────┐
    ▼           ▼          ▼
login.php  berita.php  other pages
    │           │
    ├─► admin/   │
    │   └─ config.php
    │   └─ database.php
    │
    └─► includes/
        ├── database.php (JSON)
        └── database-mysql.php (MySQL)
```

---

## 📊 DATABASE FILE STRUCTURE

### berita.json Format
```json
[
  {
    "id": 1,
    "title": "Judul Berita",
    "category": "Berita",
    "date": "16 Apr 2026",
    "content": "Isi berita yang panjang...",
    "image": "berita_1_abc123.jpg"
  },
  {
    "id": 2,
    ...
  }
]
```

### MySQL Table Structure
```sql
TABLE: berita
├── id (PRIMARY KEY, AUTO_INCREMENT)
├── title (VARCHAR 255)
├── category (VARCHAR 100)
├── date (DATE)
├── content (LONGTEXT)
├── image (VARCHAR 255)
├── created_at (TIMESTAMP)
└── updated_at (TIMESTAMP)
```

---

## 🚀 FILE OPERATION FLOW

### Adding News
```
User fills form
    ↓
berita-form.php (POST)
    ↓
news-handler.php (addNews)
    ↓
includes/database.php (Database::addNews)
    ↓
data/berita.json (writes)
    ↓
Success! Berita saved
```

### Viewing News
```
User visits berita.php
    ↓
Database::getAllNews()
    ↓
data/berita.json (reads)
    ↓
Display news list
```

### Editing News
```
User clicks Edit
    ↓
berita-form.php?edit=ID
    ↓
Database::getNewsById(ID)
    ↓
Form pre-filled
    ↓
User submits
    ↓
Database::updateNews(ID)
    ↓
data/berita.json (updates)
```

### Exporting Data
```
User clicks Export CSV
    ↓
admin/export.php?action=export&type=csv
    ↓
Database::getAllNews()
    ↓
Generate CSV
    ↓
Download file
```

---

## 🔄 Dual-Mode Database Flow

```
APP STARTS
    ↓
includes/config.php loads
    ↓
Check: Does db-config.php exist?
    ├─ YES → Try MySQL connection
    │   ├─ Success → USE_MYSQL = true
    │   │   ↓ Use DatabaseMySQL class
    │   └─ Fail → USE_MYSQL = false
    │       ↓ Use Database class (JSON)
    └─ NO → USE_MYSQL = false
        ↓ Use Database class (JSON)
```

---

## 📝 Common File Locations

| What | Where | Edit? |
|------|-------|-------|
| Admin logo | `assets/logo.png` | ✅ Replace file |
| Site name | `includes/header.php` | ✅ Edit line 15 |
| Contact info | `includes/footer.php` | ✅ Edit line 20 |
| Admin pass | `includes/config.php` | ✅ Edit line 5 |
| MySQL config | `includes/db-config.php` | ✅ Edit if needed |
| News list | `data/berita.json` | ❌ Auto-managed |
| News images | `assets/berita/` | ❌ Auto-managed |

---

## 🧩 File Dependencies Matrix

| File | Requires | Why |
|------|----------|-----|
| All `.php` files | `config.php` | Session & auth |
| Admin files | `database.php` | Database access |
| Public pages | `database.php` | Read news |
| `berita.php` | `database.php` | Get all news |
| `berita-detail.php` | `database.php` | Get single news |
| `export.php` | `database.php` | Get data |
| `import.php` | `database.php` | Save data |

---

## ⚙️ Configuration Files

| File | Contains | Must Exist? |
|------|----------|------------|
| `config.php` | Session, auth, DB mode | ✅ YES |
| `database.php` | Database class (JSON) | ✅ YES |
| `database-mysql.php` | Database class (MySQL) | ⭕ Optional |
| `db-config.php` | MySQL settings | ⭕ Optional |
| `header.php` | Header template | ✅ YES |
| `footer.php` | Footer template | ✅ YES |

---

## 📋 Complete File List (Alphabetical)

### Code Files (32 files)
1. admin/berita-form.php
2. admin/berita-manage.php
3. admin/dashboard.php
4. admin/delete-news.php
5. admin/export.php
6. admin/galeri-manage.php
7. admin/import.php
8. admin/logout.php
9. admin/migrate-json-to-mysql.php ✨
10. admin/news-handler.php
11. berita-detail.php
12. berita.php
13. get-logo.php
14. includes/config.php ✨
15. includes/database-mysql.php ✨
16. includes/database.php ✨
17. includes/db-config.php ✨
18. includes/footer.php
19. includes/header.php
20. includes/logo.php
21. index.php
22. kontak.php
23. login.php
24. profil.php
25. script.js
26. style.css
27. galeri.php
28. setup/create-database.sql ✨
29. README.md
30. QUICK_START.txt
31. SETUP_MYSQL.md ✨
32. TROUBLESHOOTING.md ✨
33. STRUKTUR_FOLDER.txt ✨
34. COMPLETION_REPORT.md ✨
35. TESTING_GUIDE.md ✨
36. FILE_VERIFICATION.md ✨
37. FILE_INDEX.md ✨

**✨ = New/Updated/Fixed files in this session**

---

**File Index Last Updated:** 16 April 2026  
**Total Files Documented:** 37  
**Status:** ✅ COMPLETE
