<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: dashboard.php');
    exit();
}

$newsItems = USE_MYSQL ? DatabaseMySQL::getAllNews() : Database::getAllNews();
$pageTitle = 'Kelola Berita';
$successMessage = '';
$deletedMessage = '';

if (isset($_GET['success'])) {
    $successMessage = 'Berita berhasil disimpan!';
}
if (isset($_GET['deleted'])) {
    $deletedMessage = 'Berita berhasil dihapus!';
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

      .data-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 12px;
        overflow: hidden;
      }

      .data-table th,
      .data-table td {
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid #e8efe4;
      }

      .data-table th {
        background: linear-gradient(180deg, #f3f9f1, #e8f3e6);
        font-weight: 700;
        color: #1f5f2f;
        font-size: 0.82rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
      }

      .data-table tr:hover {
        background: #f9fdf8;
      }

      .image-thumbnail {
        width: 56px;
        height: 56px;
        object-fit: cover;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(31, 95, 47, 0.12);
      }

      .no-image {
        width: 56px;
        height: 56px;
        background: linear-gradient(135deg, #e7f3e7, #d6e9d5);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        color: #5b725f;
      }

      .btn-edit,
      .btn-delete {
        padding: 8px 10px;
        border-radius: 999px;
        border: none;
        font-size: 0.85rem;
        font-weight: 700;
        cursor: pointer;
        margin-right: 4px;
        text-decoration: none;
        display: inline-block;
        text-align: center;
      }

      .btn-edit {
        background: linear-gradient(135deg, #2f8f46, #1f5f2f);
        color: #fff;
      }

      .btn-edit:hover {
        background: linear-gradient(135deg, #236f35, #1a4d28);
      }

      .btn-delete {
        background: linear-gradient(135deg, #ef5350, #c62828);
        color: #fff;
      }

      .btn-delete:hover {
        background: linear-gradient(135deg, #c62828, #a61b1b);
      }

      .btn-add {
        background: linear-gradient(135deg, #2f8f46, #1f5f2f);
        color: #fff;
        padding: 10px 16px;
        border-radius: 999px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        margin-bottom: 12px;
        display: inline-block;
        box-shadow: 0 10px 18px rgba(47, 143, 70, 0.24);
      }

      .btn-add:hover {
        background: linear-gradient(135deg, #236f35, #1a4d28);
        transform: translateY(-1px);
      }

      .success-message,
      .deleted-message {
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-weight: 600;
      }

      .success-message {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
      }

      .deleted-message {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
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

        .data-table {
          font-size: 0.9rem;
        }

        .data-table th,
        .data-table td {
          padding: 8px;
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
            <h1>Kelola Berita</h1>
          </div>
          <div class="admin-header-actions">
            <a href="kelola.php" class="back-btn">← Kembali</a>
            <form method="post" action="logout.php" style="margin: 0;">
              <button type="submit" class="btn-logout">Logout</button>
            </form>
          </div>
        </div>

        <div class="admin-card">
          <?php if (!empty($successMessage)): ?>
            <div class="success-message">✓ <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></div>
          <?php endif; ?>
          <?php if (!empty($deletedMessage)): ?>
            <div class="deleted-message">✓ <?php echo htmlspecialchars($deletedMessage, ENT_QUOTES, 'UTF-8'); ?></div>
          <?php endif; ?>
          <a href="berita-form.php" class="btn-add">+ Tambah Berita Baru</a>
          <table class="data-table">
            <thead>
              <tr>
                <th style="width: 80px;">Gambar</th>
                <th style="width: 100px;">Tanggal</th>
                <th style="flex: 1;">Judul</th>
                <th style="width: 100px;">Kategori</th>
                <th style="width: 150px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($newsItems)): ?>
                <?php foreach ($newsItems as $item): ?>
                  <tr>
                    <td>
                      <?php if (!empty($item['image'])): ?>
                        <img src="../assets/berita/<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>" class="image-thumbnail" />
                      <?php else: ?>
                        <div class="no-image">Tanpa gambar</div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span style="font-size: 0.9rem;">
                        <?php echo htmlspecialchars($item['date'], ENT_QUOTES, 'UTF-8'); ?>
                      </span>
                    </td>
                    <td>
                      <strong>
                        <?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>
                      </strong>
                    </td>
                    <td>
                      <span style="background: #e8f5e9; padding: 4px 8px; border-radius: 4px; font-size: 0.85rem;">
                        <?php echo htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'); ?>
                      </span>
                    </td>
                    <td>
                      <a href="berita-form.php?edit=<?php echo intval($item['id']); ?>" class="btn-edit" title="Edit berita">Edit</a>
                      <a href="delete-news.php?id=<?php echo intval($item['id']); ?>" class="btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus berita ini?\n\nJudul: <?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>');" title="Hapus berita">Hapus</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5" style="text-align: center; padding: 40px 20px;">
                    <p style="font-size: 1rem; color: #666;">Belum ada berita. <a href="berita-form.php" style="color: #2f8f46; font-weight: 600;">Buat berita pertama Anda</a></p>
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </main>
    </div>
  </body>
</html>
