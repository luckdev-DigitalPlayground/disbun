<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
requireLogin();

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit();
}

$action = $_GET['action'] ?? 'list';
$exportType = $_GET['type'] ?? 'csv';

// Get all news
$allNews = Database::getAllNews();

// Export to CSV
if ($action === 'export' && $exportType === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="berita_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // BOM untuk Excel agar UTF-8 terbaca dengan benar
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Header
    fputcsv($output, ['ID', 'Judul', 'Kategori', 'Tanggal', 'Isi Berita', 'Gambar'], ';');
    
    // Data
    foreach ($allNews as $news) {
        fputcsv($output, [
            $news['id'],
            $news['title'],
            $news['category'],
            $news['date'],
            substr($news['content'], 0, 100) . (strlen($news['content']) > 100 ? '...' : ''),
            $news['image'] ?? ''
        ], ';');
    }
    
    fclose($output);
    exit;
}

// Export to JSON
if ($action === 'export' && $exportType === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="berita_' . date('Y-m-d_H-i-s') . '.json"');
    
    echo json_encode($allNews, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Backup semua file
if ($action === 'backup') {
    $backupDir = __DIR__ . '/../backups';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }
    
    $backupFile = $backupDir . '/backup_' . date('Y-m-d_H-i-s') . '.zip';
    $zip = new ZipArchive();
    
    if ($zip->open($backupFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        // Add data files
        $dataDir = __DIR__ . '/../data';
        if (is_dir($dataDir)) {
            $files = scandir($dataDir);
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..') {
                    $zip->addFile($dataDir . '/' . $file, 'data/' . $file);
                }
            }
        }
        
        // Add image files
        $imageDir = __DIR__ . '/../assets/berita';
        if (is_dir($imageDir)) {
            $files = scandir($imageDir);
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..') {
                    $zip->addFile($imageDir . '/' . $file, 'assets/berita/' . $file);
                }
            }
        }
        
        $zip->close();
        
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="backup_' . date('Y-m-d_H-i-s') . '.zip"');
        readfile($backupFile);
        exit;
    }
}

$pageTitle = 'Export Data Berita';
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="../style.css" />
    <style>
      .admin-layout {
        display: grid;
        grid-template-columns: 240px 1fr;
        min-height: 100vh;
      }

      .admin-sidebar {
        background: #16311d;
        color: #e7f2e6;
        padding: 20px;
        position: sticky;
        top: 0;
        max-height: 100vh;
        overflow-y: auto;
      }

      .admin-sidebar h2 {
        font-size: 1.2rem;
        margin-bottom: 16px;
        border-bottom: 1px solid rgba(231, 242, 230, 0.2);
        padding-bottom: 12px;
      }

      .admin-sidebar nav a {
        display: block;
        padding: 10px 12px;
        border-radius: 10px;
        color: #cce0ce;
        margin-bottom: 6px;
        transition: background 0.2s ease;
        text-decoration: none;
      }

      .admin-sidebar nav a:hover,
      .admin-sidebar nav a.active {
        background: rgba(47, 143, 70, 0.3);
        color: #fff;
      }

      .admin-main {
        background: #f7fbf4;
        padding: 24px;
      }

      .admin-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
      }

      .admin-header h1 {
        font-size: 2rem;
      }

      .btn-logout {
        background: #d32f2f;
        color: #fff;
        padding: 9px 16px;
        border-radius: 10px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
      }

      .btn-logout:hover {
        background: #b71c1c;
      }

      .admin-card {
        background: #fff;
        border: 1px solid #dce9d7;
        border-radius: 14px;
        padding: 20px;
        margin-bottom: 20px;
      }

      .admin-card h2 {
        font-size: 1.4rem;
        margin-bottom: 16px;
        color: #1f5f2f;
      }

      .export-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
      }

      .export-item {
        background: #f9f9f9;
        border: 1px solid #dce9d7;
        border-radius: 10px;
        padding: 20px;
        text-align: center;
      }

      .export-item h3 {
        margin-top: 0;
        color: #1f5f2f;
        font-size: 1.1rem;
      }

      .export-item p {
        color: #666;
        font-size: 0.9rem;
        margin: 10px 0;
      }

      .btn-export {
        background: #2f8f46;
        color: #fff;
        padding: 10px 20px;
        border-radius: 8px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        margin-top: 10px;
        transition: background 0.2s ease;
      }

      .btn-export:hover {
        background: #236f35;
      }

      .btn-backup {
        background: #ff9800;
        color: #fff;
        padding: 10px 20px;
        border-radius: 8px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        margin-top: 10px;
        transition: background 0.2s ease;
      }

      .btn-backup:hover {
        background: #f57c00;
      }

      .info-box {
        background: #e8f5e9;
        border-left: 4px solid #2f8f46;
        padding: 16px;
        border-radius: 4px;
        margin-bottom: 20px;
      }

      .info-box p {
        margin: 0;
        color: #1b5e20;
      }

      @media (max-width: 768px) {
        .admin-layout {
          grid-template-columns: 1fr;
        }

        .admin-sidebar {
          position: relative;
          max-height: none;
        }

        .admin-header {
          flex-direction: column;
          gap: 12px;
        }
      }
    </style>
  </head>
  <body>
    <div class="admin-layout">
      <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

      <main class="admin-main">
        <div class="admin-header">
          <div>
            <h1>Export Data Berita</h1>
          </div>
          <form method="post" action="logout.php" style="margin: 0;">
            <button type="submit" class="btn-logout">Logout</button>
          </form>
        </div>

        <div class="admin-card">
          <div class="info-box">
            <p>📊 Total berita yang tersimpan: <strong><?php echo count($allNews); ?></strong></p>
          </div>

          <h2>Pilih Format Export</h2>
          <div class="export-grid">
            <div class="export-item">
              <h3>📋 CSV (Excel)</h3>
              <p>Export data berita dalam format CSV yang dapat dibuka di Excel atau Google Sheets</p>
              <a href="export.php?action=export&type=csv" class="btn-export">Download CSV</a>
            </div>

            <div class="export-item">
              <h3>📄 JSON</h3>
              <p>Export data berita dalam format JSON untuk integrasi dengan aplikasi lain</p>
              <a href="export.php?action=export&type=json" class="btn-export">Download JSON</a>
            </div>

            <div class="export-item">
              <h3>💾 Backup Lengkap</h3>
              <p>Backup semua data berita dan gambar dalam format ZIP</p>
              <a href="export.php?action=backup" class="btn-backup">Download Backup</a>
            </div>
          </div>
        </div>

        <div class="admin-card">
          <h2>Informasi File</h2>
          <table style="width: 100%; border-collapse: collapse;">
            <tr>
              <td style="padding: 10px; border-bottom: 1px solid #ddd;">📁 Data Berita</td>
              <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right;">
                <?php 
                  $dataFile = __DIR__ . '/../data/berita.json';
                  if (file_exists($dataFile)) {
                    echo round(filesize($dataFile) / 1024, 2) . ' KB';
                  }
                ?>
              </td>
            </tr>
            <tr>
              <td style="padding: 10px; border-bottom: 1px solid #ddd;">🖼️ Gambar Berita</td>
              <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right;">
                <?php 
                  $totalSize = 0;
                  $imageDir = __DIR__ . '/../assets/berita';
                  if (is_dir($imageDir)) {
                    $files = scandir($imageDir);
                    foreach ($files as $file) {
                      if ($file !== '.' && $file !== '..') {
                        $totalSize += filesize($imageDir . '/' . $file);
                      }
                    }
                    echo round($totalSize / (1024 * 1024), 2) . ' MB';
                  }
                ?>
              </td>
            </tr>
          </table>
        </div>
      </main>
    </div>
  </body>
</html>
