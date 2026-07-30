<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: dashboard.php');
    exit();
}

$id = intval($_GET['id'] ?? 0);
$gallery = null;
$message = '';
$isEdit = $id > 0;

// Ambil data galeri jika edit
if ($isEdit && USE_MYSQL) {
    $gallery = DatabaseMySQL::getGalleryById($id);
    if (!$gallery) {
        header('Location: galeri-manage.php');
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = $_POST['judul'] ?? '';
    $tanggal = $_POST['tanggal'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $foto = null;
    
    if (!$judul || !$tanggal) {
        $message = 'Judul dan tanggal harus diisi!';
    } else {
        // Handle file upload
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../assets/berita/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $filename = 'galeri_' . time() . '_' . basename($_FILES['foto']['name']);
            $uploadPath = $uploadDir . $filename;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadPath)) {
                $foto = $filename;
            } else {
                $message = 'Gagal upload foto.';
            }
        }
        
        if (!$message) {
            if (USE_MYSQL) {
                if ($isEdit) {
                    // Jika edit dan tidak ada upload foto baru, jangan kirim $foto (null) supaya updateGallery tidak overwrite
                    if (DatabaseMySQL::updateGallery($id, $judul, $tanggal, $deskripsi, $foto !== null ? $foto : false)) {
                        $message = 'Galeri berhasil diperbarui!';
                        header('refresh:2; url=galeri-manage.php');
                    } else {
                        $message = 'Gagal memperbarui galeri.';
                    }
                } else {
                    if (DatabaseMySQL::addGallery($judul, $tanggal, $deskripsi, $foto)) {
                        $message = 'Galeri berhasil ditambahkan!';
                        header('refresh:2; url=galeri-manage.php');
                    } else {
                        $message = 'Gagal menambahkan galeri.';
                    }
                }
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit Galeri' : 'Tambah Galeri';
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css" />
    <style>
        body {
            background: #f7fbf4;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 24px;
        }

        .page-header {
            background: linear-gradient(135deg, #0f2818 0%, #1a3a26 100%);
            color: #fff;
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            box-shadow: 0 4px 12px rgba(31, 95, 47, 0.15);
        }

        .page-header h1 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 800;
        }

        .message {
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .message-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-card {
            background: #fff;
            border: 1px solid #dce9d7;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .form-group {
            display: grid;
            gap: 6px;
            margin-bottom: 16px;
        }

        .form-group label {
            font-weight: 600;
            color: #304a33;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group textarea {
            padding: 10px 12px;
            border: 1px solid #dce9d7;
            border-radius: 8px;
            font: inherit;
            color: #142013;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2f8f46;
            box-shadow: 0 0 0 3px rgba(47, 143, 70, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .btn {
            padding: 10px 24px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
            flex: 1;
            text-align: center;
        }

        .btn-primary {
            background: #2f8f46;
            color: #fff;
        }

        .btn-primary:hover {
            background: #1f6230;
        }

        .btn-secondary {
            background: #dce9d7;
            color: #0f2818;
        }

        .btn-secondary:hover {
            background: #c8d9c5;
        }

        .preview-container {
            margin-top: 12px;
            padding: 12px;
            background: #f9f9f9;
            border-radius: 8px;
            display: none;
        }

        .preview-container.show {
            display: block;
        }

        .preview-container img {
            max-width: 100%;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'berhasil') !== false ? 'message-success' : 'message-error'; ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <form method="post" enctype="multipart/form-data" action="">
                <div class="form-group">
                    <label for="judul">Judul Galeri</label>
                    <input type="text" id="judul" name="judul" required value="<?php echo htmlspecialchars($gallery['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="form-group">
                    <label for="tanggal">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" required value="<?php echo htmlspecialchars($gallery['tanggal'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" placeholder="Deskripsi kegiatan galeri..."><?php echo htmlspecialchars($gallery['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="foto">Foto</label>
                    <input type="file" id="foto" name="foto" accept="image/*" onchange="previewImage(this)">
                    <?php if (isset($gallery['foto']) && $gallery['foto']): ?>
                        <p style="font-size: 0.85rem; color: #5e6b5d; margin-top: 6px;">Foto saat ini: <?php echo htmlspecialchars($gallery['foto'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                    <div class="preview-container" id="preview"></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo $isEdit ? 'Perbarui' : 'Tambah'; ?>
                    </button>
                    <a href="galeri-manage.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
                    preview.classList.add('show');
                };
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.innerHTML = '';
                preview.classList.remove('show');
            }
        }
    </script>
</body>
</html>
