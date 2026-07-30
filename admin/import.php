<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
requireLogin();

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Import Data Berita';
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['backup_file'];
        
        // Validasi file
        if (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'zip') {
            $message = 'File harus berformat ZIP!';
            $messageType = 'error';
        } else {
            $tempDir = sys_get_temp_dir() . '/disbun_backup_' . time();
            mkdir($tempDir, 0755, true);
            
            $zip = new ZipArchive();
            if ($zip->open($file['tmp_name']) === TRUE) {
                $zip->extractTo($tempDir);
                $zip->close();
                
                // Restore data files
                $dataDir = __DIR__ . '/../data';
                if (!is_dir($dataDir)) {
                    mkdir($dataDir, 0755, true);
                }
                
                $tempDataDir = $tempDir . '/data';
                if (is_dir($tempDataDir)) {
                    $files = scandir($tempDataDir);
                    foreach ($files as $file) {
                        if ($file !== '.' && $file !== '..') {
                            copy($tempDataDir . '/' . $file, $dataDir . '/' . $file);
                        }
                    }
                }
                
                // Restore image files
                $imageDir = __DIR__ . '/../assets/berita';
                if (!is_dir($imageDir)) {
                    mkdir($imageDir, 0755, true);
                }
                
                $tempImageDir = $tempDir . '/assets/berita';
                if (is_dir($tempImageDir)) {
                    $files = scandir($tempImageDir);
                    foreach ($files as $file) {
                        if ($file !== '.' && $file !== '..') {
                            copy($tempImageDir . '/' . $file, $imageDir . '/' . $file);
                        }
                    }
                }
                
                // Cleanup
                array_map('unlink', glob($tempDir . '/*'));
                rmdir($tempDir);
                
                $message = 'Backup berhasil direstore! Data telah dikembalikan.';
                $messageType = 'success';
            } else {
                $message = 'Gagal membuka file ZIP!';
                $messageType = 'error';
            }
        }
    } else {
        $message = 'Silakan pilih file terlebih dahulu!';
        $messageType = 'error';
    }
}

$allNews = Database::getAllNews();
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

      .success-message {
        background: #d4edda;
        color: #155724;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        border: 1px solid #c3e6cb;
      }

      .error-message {
        background: #f8d7da;
        color: #721c24;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        border: 1px solid #f5c6cb;
      }

      .form-group {
        margin-bottom: 20px;
      }

      .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #1f5f2f;
      }

      .form-group input[type="file"] {
        padding: 10px 12px;
        border: 2px dashed #2f8f46;
        border-radius: 8px;
        cursor: pointer;
      }

      .form-group input[type="file"]:hover {
        border-color: #236f35;
      }

      .btn-import {
        background: #ff9800;
        color: #fff;
        padding: 10px 20px;
        border-radius: 8px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.2s ease;
      }

      .btn-import:hover {
        background: #f57c00;
      }

      .warning-box {
        background: #fff3e0;
        border-left: 4px solid #ff9800;
        padding: 16px;
        border-radius: 4px;
        margin-bottom: 20px;
      }

      .warning-box p {
        margin: 0;
        color: #e65100;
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
            <h1>Import Data Berita</h1>
          </div>
          <form method="post" action="logout.php" style="margin: 0;">
            <button type="submit" class="btn-logout">Logout</button>
          </form>
        </div>

        <?php if (!empty($message)): ?>
          <div class="<?php echo $messageType === 'success' ? 'success-message' : 'error-message'; ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php endif; ?>

        <div class="admin-card">
          <h2>Restore dari Backup</h2>
          
          <div class="warning-box">
            <p>⚠️ <strong>Perhatian:</strong> Import akan menimpa data berita yang ada saat ini. Pastikan Anda sudah membuat backup terlebih dahulu!</p>
          </div>

          <form method="post" enctype="multipart/form-data">
            <div class="form-group">
              <label for="backup_file">Pilih File Backup (ZIP):</label>
              <input type="file" id="backup_file" name="backup_file" accept=".zip" required />
              <p style="font-size: 0.85rem; color: #666; margin-top: 6px;">File backup harus dalam format ZIP yang dihasilkan dari Export Data</p>
            </div>

            <button type="submit" class="btn-import">🔄 Restore Backup</button>
          </form>
        </div>

        <div class="admin-card">
          <h2>Informasi Data Saat Ini</h2>
          <table style="width: 100%; border-collapse: collapse;">
            <tr>
              <td style="padding: 10px; border-bottom: 1px solid #ddd;">📝 Total Berita</td>
              <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right; font-weight: 600;"><?php echo count($allNews); ?> berita</td>
            </tr>
            <tr>
              <td style="padding: 10px; border-bottom: 1px solid #ddd;">📊 Berita dengan Gambar</td>
              <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right; font-weight: 600;">
                <?php 
                  $withImage = count(array_filter($allNews, function($item) { return !empty($item['image']); }));
                  echo $withImage;
                ?> berita
              </td>
            </tr>
            <tr>
              <td style="padding: 10px;">📁 Ukuran Data File</td>
              <td style="padding: 10px; text-align: right; font-weight: 600;">
                <?php 
                  $dataFile = __DIR__ . '/../data/berita.json';
                  if (file_exists($dataFile)) {
                    echo round(filesize($dataFile) / 1024, 2) . ' KB';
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
