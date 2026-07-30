<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/news-handler.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Kelola Berita';
$editId = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$db = USE_MYSQL ? 'DatabaseMySQL' : 'Database';
$newsItem = $editId > 0 ? $db::getNewsById($editId) : null;
$isEdit = $newsItem !== null;
$formTitle = $isEdit ? 'Edit Berita' : 'Tambah Berita Baru';
$errorMessage = '';
$successMessage = '';

// Tangani form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    // Jika date kosong, gunakan tanggal hari ini
    if (empty($date)) {
        $date = date('d M Y');
    }
    
    // Validasi input
    if (empty($title)) {
        $errorMessage = 'Judul berita tidak boleh kosong!';
    } elseif (empty($category)) {
        $errorMessage = 'Kategori tidak boleh kosong!';
    } elseif (empty($content)) {
        $errorMessage = 'Isi berita tidak boleh kosong!';
    } else {
        // Proses tambah atau update berita
        try {
            if ($isEdit) {
                $result = updateNews($editId, $title, $category, $date, $content);
                if ($result) {
                    header('Location: berita-manage.php?success=1');
                    exit;
                } else {
                    $errorMessage = 'Gagal memperbarui berita. Silakan coba lagi.';
                }
            } else {
                $result = addNews($title, $category, $date, $content);
                if ($result) {
                    header('Location: berita-manage.php?success=1');
                    exit;
                } else {
                    $errorMessage = 'Gagal menambah berita. Silakan coba lagi.';
                }
            }
        } catch (Exception $e) {
            $errorMessage = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($formTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="../style.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" />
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
        max-width: 900px;
      }

      .admin-card h2 {
        font-size: 1.4rem;
        margin-bottom: 20px;
      }

      .form-group {
        margin-bottom: 16px;
      }

      .form-group label {
        display: block;
        margin-bottom: 6px;
        font-weight: 600;
        color: #1f5f2f;
      }

      .form-group input,
      .form-group select,
      .form-group textarea {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #dce9d7;
        border-radius: 6px;
        font-family: inherit;
        font-size: 1rem;
        box-sizing: border-box;
      }

      .form-group input:focus,
      .form-group select:focus,
      .form-group textarea:focus {
        outline: none;
        border-color: #2f8f46;
        box-shadow: 0 0 0 3px rgba(47, 143, 70, 0.1);
      }

      .form-group textarea {
        resize: vertical;
        min-height: 200px;
      }

      .form-buttons {
        display: flex;
        gap: 10px;
        margin-top: 24px;
      }

      .btn-submit,
      .btn-cancel {
        padding: 10px 20px;
        border-radius: 8px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        font-size: 1rem;
        text-decoration: none;
        display: inline-block;
        text-align: center;
      }

      .btn-submit {
        background: #2f8f46;
        color: #fff;
      }

      .btn-submit:hover {
        background: #236f35;
      }

      .btn-cancel {
        background: #ccc;
        color: #333;
      }

      .btn-cancel:hover {
        background: #aaa;
      }

      .alert {
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-weight: 600;
      }

      .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
      }

      .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
      }

      .image-preview-container {
        margin-bottom: 12px;
      }

      .image-preview {
        max-width: 300px;
        border-radius: 6px;
        display: block;
      }

      .image-preview-text {
        font-size: 0.85rem;
        color: #666;
        margin-top: 6px;
      }

      .file-input-wrapper {
        position: relative;
        display: inline-block;
        width: 100%;
      }

      .file-input-label {
        display: inline-block;
        padding: 10px 12px;
        background: #2f8f46;
        color: #fff;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        margin-bottom: 8px;
      }

      .file-input-label:hover {
        background: #236f35;
      }

      .file-input-hidden {
        display: none;
      }

      .image-name {
        font-size: 0.9rem;
        color: #666;
        margin-top: 6px;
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

        .form-buttons {
          flex-direction: column;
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
            <h1><?php echo htmlspecialchars($formTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
          </div>
          <form method="post" action="logout.php" style="margin: 0;">
            <button type="submit" class="btn-logout">Logout</button>
          </form>
        </div>

        <div class="admin-card">
          <h2><?php echo htmlspecialchars($formTitle, ENT_QUOTES, 'UTF-8'); ?></h2>
          
          <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-error">
              <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
            </div>
          <?php endif; ?>

          <form method="post" enctype="multipart/form-data" id="beritaForm">
            <div class="form-group">
              <label for="title">Judul Berita <span style="color: #d32f2f;">*</span></label>
              <input 
                type="text" 
                id="title" 
                name="title" 
                value="<?php echo $newsItem ? htmlspecialchars($newsItem['title'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                required
                placeholder="Masukkan judul berita"
              />
            </div>

            <div class="form-group">
              <label for="category">Kategori <span style="color: #d32f2f;">*</span></label>
              <select id="category" name="category" required>
                <option value="">Pilih Kategori</option>
                <option value="Berita" <?php echo ($newsItem && $newsItem['category'] === 'Berita') ? 'selected' : ''; ?>>Berita</option>
                <option value="Informasi" <?php echo ($newsItem && $newsItem['category'] === 'Informasi') ? 'selected' : ''; ?>>Informasi</option>
                <option value="Pengumuman" <?php echo ($newsItem && $newsItem['category'] === 'Pengumuman') ? 'selected' : ''; ?>>Pengumuman</option>
              </select>
            </div>

            <div class="form-group">
              <label for="date">Tanggal <span style="color: #d32f2f;">*</span></label>
              <input 
                type="text" 
                id="date" 
                name="date" 
                value="<?php 
                  $dateValue = '';
                  if ($newsItem && !empty($newsItem['date']) && $newsItem['date'] !== '0000-00-00') {
                    $dateValue = htmlspecialchars($newsItem['date'], ENT_QUOTES, 'UTF-8');
                  } else {
                    $dateValue = date('d M Y');
                  }
                  echo $dateValue;
                ?>"
                placeholder="Contoh: 15 Apr 2026"
                title="Format: DD MMM YYYY (contoh: 15 Apr 2026)"
              />
              <p style="font-size: 0.85rem; color: #666; margin-top: 6px;">Format: Tanggal bulan tahun (contoh: 15 Apr 2026)</p>
            </div>

            <div class="form-group">
              <label for="image">Gambar Berita (Foto Utama)</label>
              <?php if ($newsItem && !empty($newsItem['image'])): ?>
                <div class="image-preview-container">
                  <img src="../assets/berita/<?php echo htmlspecialchars($newsItem['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Gambar berita" class="image-preview" />
                  <p class="image-preview-text">Gambar utama saat ini: <?php echo htmlspecialchars($newsItem['image'], ENT_QUOTES, 'UTF-8'); ?></p>
                  <p class="image-preview-text">Upload gambar baru untuk mengganti</p>
                </div>
              <?php endif; ?>
              <div class="file-input-wrapper">
                <label class="file-input-label" for="image">Pilih Gambar Utama</label>
                <input 
                  type="file" 
                  id="image" 
                  name="image" 
                  accept="image/jpeg,image/png,image/gif,image/webp"
                  onchange="previewImage(event)"
                  class="file-input-hidden"
                />
              </div>
              <div id="imagePreview"></div>
              <p style="font-size: 0.85rem; color: #666; margin-top: 6px;">Format: JPG, PNG, GIF, WebP. Maksimal 5MB</p>
            </div>

            <div class="form-group">
              <label for="images">Foto Tambahan <span style="color: #999;">(Opsional - Max 10 foto)</span></label>
              <div class="file-input-wrapper">
                <label class="file-input-label" for="images">Pilih Foto Tambahan</label>
                <input 
                  type="file" 
                  id="images" 
                  name="images[]" 
                  accept="image/jpeg,image/png,image/gif,image/webp"
                  onchange="previewMultipleImages(event)"
                  class="file-input-hidden"
                  multiple
                />
              </div>
              <div id="multipleImagesPreview"></div>
              <p style="font-size: 0.85rem; color: #666; margin-top: 6px;">Anda dapat memilih hingga 10 foto sekaligus. Format: JPG, PNG, GIF, WebP. Maksimal 5MB per foto</p>
              
              <?php if ($newsItem && !empty($newsItem['images']) && is_array($newsItem['images'])): ?>
                <div style="margin-top: 16px; padding: 12px; background: #f0f8f5; border-radius: 6px; border-left: 4px solid #2f8f46;">
                  <p style="margin: 0 0 8px 0; font-weight: 600; color: #1f5f2f;">Foto yang sudah ada (<?php echo count($newsItem['images']); ?> foto):</p>
                  <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px;">
                    <?php foreach ($newsItem['images'] as $img): ?>
                      <img 
                        src="../assets/berita/<?php echo htmlspecialchars($img, ENT_QUOTES, 'UTF-8'); ?>" 
                        alt="Foto berita" 
                        style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px; border: 1px solid #dce9d7;" 
                      />
                    <?php endforeach; ?>
                  </div>
                  <p style="margin: 8px 0 0 0; font-size: 0.85rem; color: #666;">Upload foto baru untuk menambahkan. Foto lama akan otomatis diganti.</p>
                </div>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="content">Isi Berita <span style="color: #d32f2f;">*</span></label>
              <textarea 
                id="content" 
                name="content"
                required
                placeholder="Masukkan isi berita di sini..."
              ><?php echo $newsItem ? htmlspecialchars($newsItem['content'], ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
            </div>

            <div class="form-buttons">
              <button type="submit" class="btn-submit">
                <?php echo $isEdit ? 'Perbarui Berita' : 'Tambah Berita'; ?>
              </button>
              <a href="berita-manage.php" class="btn-cancel">Batal</a>
            </div>
          </form>
        </div>
      </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    <script>
      // Initialize Summernote editor
      $(document).ready(function() {
        $('#content').summernote({
          placeholder: 'Masukkan isi berita di sini...',
          height: 300,
          toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture']],
            ['view', ['fullscreen', 'codeview', 'help']]
          ]
        });
      });

      // Preview image before upload
      function previewImage(event) {
        const file = event.target.files[0];
        const previewDiv = document.getElementById('imagePreview');
        
        if (file) {
          // Validasi tipe file
          const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
          if (!allowedTypes.includes(file.type)) {
            alert('Tipe file tidak didukung! Gunakan JPG, PNG, GIF, atau WebP.');
            event.target.value = '';
            previewDiv.innerHTML = '';
            return;
          }
          
          // Validasi ukuran file (max 5MB)
          const maxSize = 5 * 1024 * 1024;
          if (file.size > maxSize) {
            alert('Ukuran file terlalu besar! Maksimal 5MB.');
            event.target.value = '';
            previewDiv.innerHTML = '';
            return;
          }
          
          // Preview gambar
          const reader = new FileReader();
          reader.onload = function(e) {
            previewDiv.innerHTML = `
              <div style="margin-top: 12px;">
                <img src="${e.target.result}" alt="Preview" class="image-preview" />
                <p class="image-preview-text" style="margin-top: 6px;">File yang dipilih: ${file.name}</p>
              </div>
            `;
          };
          reader.readAsDataURL(file);
        }
      }

      // Preview multiple images before upload
      function previewMultipleImages(event) {
        const files = event.target.files;
        const previewDiv = document.getElementById('multipleImagesPreview');
        
        // Batasi maksimal 10 file
        if (files.length > 10) {
          alert('Maksimal 10 foto yang bisa dipilih!');
          event.target.value = '';
          previewDiv.innerHTML = '';
          return;
        }
        
        if (files.length > 0) {
          let validFiles = 0;
          let previewHTML = '<div style="margin-top: 12px;"><p style="margin: 0 0 12px 0; font-weight: 600;">Preview foto yang dipilih:</p><div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px;">';
          
          for (let i = 0; i < files.length; i++) {
            const file = files[i];
            
            // Validasi tipe file
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
              alert(`File ${file.name} tidak didukung! Gunakan JPG, PNG, GIF, atau WebP.`);
              continue;
            }
            
            // Validasi ukuran file (max 5MB)
            const maxSize = 5 * 1024 * 1024;
            if (file.size > maxSize) {
              alert(`File ${file.name} terlalu besar! Maksimal 5MB.`);
              continue;
            }
            
            validFiles++;
            
            // Preview gambar
            const reader = new FileReader();
            reader.onload = function(e) {
              const previewImg = document.createElement('img');
              previewImg.src = e.target.result;
              previewImg.style.cssText = 'width: 100%; height: 100px; object-fit: cover; border-radius: 4px; border: 1px solid #dce9d7;';
              
              const previewContainer = document.getElementById('multipleImagesPreview').querySelector('div:last-child');
              if (previewContainer) {
                previewContainer.appendChild(previewImg);
              }
            };
            reader.readAsDataURL(file);
          }
          
          previewHTML += '</div></div>';
          previewDiv.innerHTML = previewHTML;
          
          if (validFiles < files.length) {
            const inputElement = document.getElementById('images');
            inputElement.value = '';
          }
        }
      }
    </script>
  </body>
</html>
