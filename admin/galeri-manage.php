<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$galleryItems = [];

// Ambil data dari database
if (USE_MYSQL) {
    $galleryItems = DatabaseMySQL::getAllGallery();
} else {
    // Fallback ke data hardcoded jika MySQL tidak tersedia
    $galleryItems = [
        ['id' => 1, 'tanggal' => '2026-04-14', 'judul' => 'Pelatihan budidaya kelapa di wilayah pesisir', 'foto' => null],
        ['id' => 2, 'tanggal' => '2026-04-10', 'judul' => 'Monitoring kebun benih komoditas prioritas', 'foto' => null],
        ['id' => 3, 'tanggal' => '2026-04-08', 'judul' => 'Forum koordinasi data perkebunan provinsi', 'foto' => null],
        ['id' => 4, 'tanggal' => '2026-04-03', 'judul' => 'Demonstrasi pascapanen cengkeh', 'foto' => null],
        ['id' => 5, 'tanggal' => '2026-03-29', 'judul' => 'Kolaborasi instansi dukung hilirisasi komoditas', 'foto' => null],
        ['id' => 6, 'tanggal' => '2026-03-24', 'judul' => 'Rapat evaluasi program semester berjalan', 'foto' => null],
    ];
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (USE_MYSQL) {
        $id = intval($_POST['id']);
        if ($id > 0) {
            if (DatabaseMySQL::deleteGallery($id)) {
                $message = 'Galeri berhasil dihapus!';
                $galleryItems = DatabaseMySQL::getAllGallery();
            } else {
                $message = 'Gagal menghapus galeri.';
            }
        }
    }
}

$pageTitle = 'Kelola Galeri';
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
      }

      .admin-sidebar nav a:hover,
      .admin-sidebar nav a.active {
        background: rgba(47, 143, 70, 0.3);
        color: #fff;
      }

      .admin-main {
        background:
          radial-gradient(circle at top, rgba(79, 195, 98, 0.08), transparent 18%),
          linear-gradient(135deg, #f5fbf5 0%, #eef7ee 100%);
        padding: 24px;
      }

      .admin-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        padding: 18px 22px;
        background: linear-gradient(90deg, #16311d, #1f5f2f);
        color: #fff;
        border-radius: 18px;
        box-shadow: 0 14px 32px rgba(22, 49, 29, 0.18);
      }

      .admin-header h1 {
        font-size: 2rem;
        color: #fff;
      }

      .btn-logout {
        background: linear-gradient(135deg, #ef5350, #c62828);
        color: #fff;
        padding: 10px 18px;
        border-radius: 999px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        box-shadow: 0 8px 18px rgba(198, 40, 40, 0.24);
      }

      .btn-logout:hover {
        background: linear-gradient(135deg, #c62828, #b71c1c);
        transform: translateY(-1px);
      }

      .admin-card {
        background: #fff;
        border: 1px solid #e3eddc;
        border-radius: 18px;
        padding: 22px;
        margin-bottom: 20px;
        box-shadow: 0 12px 32px rgba(20, 32, 19, 0.06);
      }

      .admin-card h2 {
        font-size: 1.4rem;
        margin-bottom: 12px;
      }

      .gallery-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
        margin-top: 12px;
      }

      .gallery-item {
        border: 1px solid #dce9d7;
        border-radius: 10px;
        overflow: hidden;
      }

      .gallery-thumb {
        width: 100%;
        height: 140px;
        background: linear-gradient(145deg, #7dcf66, #2f8f46);
      }

      .gallery-info {
        padding: 10px;
      }

      .gallery-info p {
        margin: 0 0 8px 0;
        font-size: 0.85rem;
        color: #5e6b5d;
      }

      .gallery-info h4 {
        margin: 0 0 8px 0;
        font-size: 0.95rem;
      }

      .gallery-actions {
        display: flex;
        gap: 6px;
      }

      .btn-edit,
      .btn-delete {
        flex: 1;
        padding: 6px 8px;
        border-radius: 6px;
        border: none;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
      }

      .btn-edit {
        background: #2f8f46;
        color: #fff;
      }

      .btn-delete {
        background: #d32f2f;
        color: #fff;
      }

      .btn-add {
        background: #2f8f46;
        color: #fff;
        padding: 9px 16px;
        border-radius: 10px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        margin-bottom: 12px;
      }

      @media (max-width: 1024px) {
        .gallery-grid {
          grid-template-columns: repeat(2, 1fr);
        }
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

        .gallery-grid {
          grid-template-columns: 1fr;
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
            <h1>Kelola Galeri</h1>
          </div>
          <div class="admin-header-actions">
            <a href="kelola.php" class="back-btn">← Kembali</a>
            <form method="post" action="logout.php" style="margin: 0;">
              <button type="submit" class="btn-logout">Logout</button>
            </form>
          </div>
        </div>

        <?php if ($message): ?>
          <div style="padding: 12px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 8px; margin-bottom: 20px;">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php endif; ?>

        <div class="admin-card">
          <a href="galeri-form.php" class="btn-add">+ Unggah Galeri</a>
          <div class="gallery-grid">
            <?php foreach ($galleryItems as $item): ?>
              <div class="gallery-item">
                <div class="gallery-thumb" <?php if (isset($item['foto']) && $item['foto']): ?>style="background-image: url('../assets/berita/<?php echo htmlspecialchars($item['foto'], ENT_QUOTES, 'UTF-8'); ?>'); background-size: cover; background-position: center;"<?php endif; ?>></div>
                <div class="gallery-info">
                  <p><?php echo htmlspecialchars(isset($item['tanggal']) ? date('d M Y', strtotime($item['tanggal'])) : $item['date'], ENT_QUOTES, 'UTF-8'); ?></p>
                  <h4><?php echo htmlspecialchars(isset($item['judul']) ? $item['judul'] : $item['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                  <div class="gallery-actions">
                    <a href="galeri-form.php?id=<?php echo htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8'); ?>" class="btn-edit">Edit</a>
                    <form method="post" action="" style="margin: 0; flex: 1;">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8'); ?>">
                      <button type="submit" class="btn-delete" onclick="return confirm('Hapus galeri ini?');">Hapus</button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </main>
    </div>
  </body>
</html>
