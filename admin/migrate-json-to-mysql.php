<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$pageTitle = 'Migrasi JSON ke MySQL';
$migrationResult = '';
$migrationStatus = '';
$canMigrate = false;

// Check if MySQL is available
try {
    $test = new mysqli('localhost', 'root', '', 'disbun_db');
    if (!$test->connect_error) {
        $canMigrate = true;
        $test->close();
    }
} catch (Exception $e) {
    $canMigrate = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['migrate'])) {
    // Load database-mysql
    require_once __DIR__ . '/../includes/database-mysql.php';
    
    // Baca data dari JSON
    $jsonFile = __DIR__ . '/../data/berita.json';
    
    if (!file_exists($jsonFile)) {
        $migrationStatus = 'error';
        $migrationResult = 'File JSON tidak ditemukan!';
    } else {
        $jsonData = file_get_contents($jsonFile);
        $newsItems = json_decode($jsonData, true);
        
        if (!is_array($newsItems)) {
            $migrationStatus = 'error';
            $migrationResult = 'Format JSON tidak valid!';
        } else {
            $migrated = 0;
            $failed = 0;
            
            foreach ($newsItems as $item) {
                $result = DatabaseMySQL::addNews(
                    $item['title'] ?? '',
                    $item['category'] ?? 'Berita',
                    $item['date'] ?? date('Y-m-d'),
                    $item['content'] ?? '',
                    $item['image'] ?? null
                );
                
                if ($result) {
                    $migrated++;
                } else {
                    $failed++;
                }
            }
            
            $migrationStatus = 'success';
            $migrationResult = "✅ Migrasi selesai! Berhasil: <strong>$migrated</strong>, Gagal: <strong>$failed</strong>";
        }
    }
}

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
      .admin-layout { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
      .admin-sidebar { background: #16311d; color: #e7f2e6; padding: 20px; position: sticky; top: 0; max-height: 100vh; overflow-y: auto; }
      .admin-sidebar h2 { font-size: 1.2rem; margin-bottom: 16px; border-bottom: 1px solid rgba(231, 242, 230, 0.2); padding-bottom: 12px; }
      .admin-sidebar nav a { display: block; padding: 10px 12px; border-radius: 10px; color: #cce0ce; margin-bottom: 6px; text-decoration: none; transition: background 0.2s; }
      .admin-sidebar nav a:hover, .admin-sidebar nav a.active { background: rgba(47, 143, 70, 0.3); color: #fff; }
      .admin-main { background: #f7fbf4; padding: 24px; }
      .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
      .admin-header h1 { font-size: 2rem; }
      .btn-logout { background: #d32f2f; color: #fff; padding: 9px 16px; border-radius: 10px; border: none; font-weight: 700; cursor: pointer; }
      .btn-logout:hover { background: #b71c1c; }
      .admin-card { background: #fff; border: 1px solid #dce9d7; border-radius: 14px; padding: 20px; margin-bottom: 20px; }
      .admin-card h2 { font-size: 1.4rem; margin-bottom: 16px; color: #1f5f2f; }
      .warning-box { background: #fff3e0; border-left: 4px solid #ff9800; padding: 16px; border-radius: 4px; margin-bottom: 20px; }
      .success-box { background: #d4edda; border-left: 4px solid #2f8f46; padding: 16px; border-radius: 4px; margin-bottom: 20px; color: #155724; }
      .error-box { background: #f8d7da; border-left: 4px solid #d32f2f; padding: 16px; border-radius: 4px; margin-bottom: 20px; color: #721c24; }
      .btn-migrate { background: #ff9800; color: #fff; padding: 10px 20px; border-radius: 8px; border: none; font-weight: 700; cursor: pointer; margin-top: 10px; }
      .btn-migrate:hover { background: #f57c00; }
      ol { margin: 15px 0; padding-left: 20px; }
      ol li { margin: 8px 0; }
      code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
      @media (max-width: 768px) {
        .admin-layout { grid-template-columns: 1fr; }
        .admin-sidebar { position: relative; max-height: none; }
        .admin-header { flex-direction: column; gap: 12px; }
      }
    </style>
  </head>
  <body>
    <div class="admin-layout">
      <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

      <main class="admin-main">
        <div class="admin-header">
          <h1>Migrasi JSON ke MySQL</h1>
          <form method="post" action="logout.php" style="margin: 0;">
            <button type="submit" class="btn-logout">Logout</button>
          </form>
        </div>

        <?php if (!empty($migrationResult)): ?>
          <div class="admin-card">
            <div class="<?php echo $migrationStatus === 'success' ? 'success-box' : 'error-box'; ?>">
              <?php echo $migrationResult; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="admin-card">
          <h2>📊 Migrasi Data JSON ke MySQL</h2>
          
          <div class="warning-box">
            <p><strong>⚠️ Perhatian:</strong></p>
            <p>Proses ini akan menyalin semua data dari file JSON ke database MySQL.</p>
            <p>Pastikan database MySQL sudah dibuat terlebih dahulu!</p>
          </div>

          <?php if (!$canMigrate): ?>
            <div class="error-box">
              <strong>❌ Error:</strong> Database MySQL belum terhubung. Ikuti langkah setup terlebih dahulu.
            </div>
          <?php endif; ?>

          <h3>📋 Langkah Setup:</h3>
          <ol>
            <li>Buka <strong>phpMyAdmin</strong> (http://localhost/phpmyadmin)</li>
            <li>Buat database baru bernama <code>disbun_db</code></li>
            <li>Pilih database <code>disbun_db</code></li>
            <li>Buka tab <strong>SQL</strong></li>
            <li>Copy-paste isi file <code>setup/create-database.sql</code></li>
            <li>Klik <strong>Execute</strong></li>
            <li>Kembali ke halaman ini dan klik tombol <strong>Migrasi</strong></li>
          </ol>

          <?php if ($canMigrate): ?>
            <form method="post">
              <button type="submit" name="migrate" class="btn-migrate" onclick="return confirm('Lanjutkan migrasi data dari JSON ke MySQL?')">
                🔄 Mulai Migrasi
              </button>
            </form>
          <?php endif; ?>
        </div>

        <div class="admin-card">
          <h2>📁 Informasi File JSON</h2>
          <?php
            $jsonFile = __DIR__ . '/../data/berita.json';
            if (file_exists($jsonFile)) {
              $jsonData = file_get_contents($jsonFile);
              $newsItems = json_decode($jsonData, true);
              $count = is_array($newsItems) ? count($newsItems) : 0;
              echo "<p>✅ <strong>File ditemukan:</strong> <code>data/berita.json</code></p>";
              echo "<p>📝 <strong>Total berita:</strong> <strong style='color: #2f8f46;'>$count</strong></p>";
              echo "<p>📊 <strong>Ukuran file:</strong> " . round(filesize($jsonFile) / 1024, 2) . " KB</p>";
            } else {
              echo "<p style='color: #d32f2f;'>❌ File JSON tidak ditemukan!</p>";
            }
          ?>
        </div>
      </main>
    </div>
  </body>
</html>
