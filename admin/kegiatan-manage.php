<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
$daerah = $userInfo['daerah'] ?? '';
$isRestricted = ($role === 'admin_daerah' || $role === 'petugas') && !empty($daerah);

$pageTitle = 'Monitoring Kegiatan Lapangan';
$dataFile = __DIR__ . '/../data/kegiatan-lapangan.json';

function loadActivities($path) {
    if (!is_file($path)) {
        return [];
    }

    $data = json_decode(file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function saveActivities($path, $data) {
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

$activities = loadActivities($dataFile);
$allActivities = $activities;
$successMessage = '';
$errorMessage = '';
$editingId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editingData = [];

// Apply regional check to editing ID (prevent URL hacking)
if ($editingId > 0 && $isRestricted) {
    $found = false;
    foreach ($allActivities as $item) {
        if ((int)($item['id'] ?? 0) === $editingId) {
            if (stripos($item['lokasi'] ?? '', $daerah) !== false) {
                $found = true;
            }
            break;
        }
    }
    if (!$found) {
        $editingId = 0;
        $errorMessage = 'Anda tidak memiliki izin untuk mengedit kegiatan di wilayah lain.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
        $deleteId = (int)$_POST['id'];
        $target = null;
        foreach ($allActivities as $item) {
            if ((int)($item['id'] ?? 0) === $deleteId) {
                $target = $item;
                break;
            }
        }
        if ($isRestricted && $target && stripos($target['lokasi'] ?? '', $daerah) === false) {
            $errorMessage = 'Anda tidak memiliki izin untuk menghapus kegiatan di wilayah lain.';
        } else {
            $allActivities = array_values(array_filter($allActivities, function ($item) use ($deleteId) {
                return (int)($item['id'] ?? 0) !== $deleteId;
            }));
            saveActivities($dataFile, $allActivities);
            $successMessage = 'Kegiatan berhasil dihapus.';
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'save') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $judul = trim((string)($_POST['judul'] ?? ''));
        $tanggal = trim((string)($_POST['tanggal'] ?? ''));
        $kategori = trim((string)($_POST['kategori'] ?? ''));
        $lokasi = trim((string)($_POST['lokasi'] ?? ''));
        $petugas = trim((string)($_POST['petugas'] ?? ''));
        $status = trim((string)($_POST['status'] ?? 'terjadwal'));
        $deskripsi = trim((string)($_POST['deskripsi'] ?? ''));

        if ($isRestricted) {
            $lokasi = $daerah; // Force regional admin or petugas to only save in their daerah
        }

        $target = null;
        if ($id > 0) {
            foreach ($allActivities as $item) {
                if ((int)($item['id'] ?? 0) === $id) {
                    $target = $item;
                    break;
                }
            }
        }

        if ($id > 0 && $isRestricted && $target && stripos($target['lokasi'] ?? '', $daerah) === false) {
            $errorMessage = 'Anda tidak memiliki izin untuk mengedit kegiatan di wilayah lain.';
        } elseif ($judul === '' || $tanggal === '' || $kategori === '' || $lokasi === '') {
            $errorMessage = 'Judul, tanggal, kategori, dan lokasi wajib diisi.';
        } else {
            $item = [
                'id' => $id > 0 ? $id : (count($allActivities) > 0 ? max(array_map(fn($row) => (int)($row['id'] ?? 0), $allActivities)) + 1 : 1),
                'tanggal' => $tanggal,
                'judul' => $judul,
                'kategori' => $kategori,
                'lokasi' => $lokasi,
                'petugas' => $petugas,
                'status' => $status,
                'deskripsi' => $deskripsi,
            ];

            if ($id > 0) {
                foreach ($allActivities as &$row) {
                    if ((int)($row['id'] ?? 0) === $id) {
                        $row = $item;
                        break;
                    }
                }
                unset($row);
            } else {
                $allActivities[] = $item;
            }

            saveActivities($dataFile, $allActivities);
            $successMessage = 'Kegiatan berhasil disimpan.';
            $editingId = 0;
            $editingData = [];
        }
    }
    // Reload activities
    $activities = loadActivities($dataFile);
    $allActivities = $activities;
}

if ($isRestricted) {
    $activities = array_values(array_filter($activities, function ($item) use ($daerah) {
        return stripos($item['lokasi'] ?? '', $daerah) !== false;
    }));
    $allActivities = array_values(array_filter($allActivities, function ($item) use ($daerah) {
        return stripos($item['lokasi'] ?? '', $daerah) !== false;
    }));
}

if ($editingId > 0) {
    foreach ($activities as $item) {
        if ((int)($item['id'] ?? 0) === $editingId) {
            $editingData = $item;
            break;
        }
    }
}

$filterStatus = isset($_GET['status']) ? trim($_GET['status']) : '';
if ($filterStatus !== '') {
    $activities = array_values(array_filter($activities, function ($item) use ($filterStatus) {
        return (($item['status'] ?? '') === $filterStatus);
    }));
}

$counts = [
    'total' => count($allActivities),
    'terjadwal' => count(array_filter($allActivities, fn($item) => ($item['status'] ?? '') === 'terjadwal')),
    'sedang berjalan' => count(array_filter($allActivities, fn($item) => ($item['status'] ?? '') === 'sedang berjalan')),
    'selesai' => count(array_filter($allActivities, fn($item) => ($item['status'] ?? '') === 'selesai')),
];

usort($activities, function ($a, $b) {
    return strcmp($b['tanggal'] ?? '', $a['tanggal'] ?? '');
});
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css" />
    <style>
      .admin-layout { display:grid; grid-template-columns:240px 1fr; min-height:100vh; }
      .admin-main {
        background: linear-gradient(135deg, #0d1e13 0%, #15321f 100%);
        background-attachment: fixed; padding: 40px; position: relative; color: #fff;
      }
      .admin-main::before {
        content: ''; position: fixed; top: 0; left: 240px; right: 0; bottom: 0;
        background: radial-gradient(circle at 10% 20%, rgba(79, 195, 98, 0.04) 0%, transparent 60%);
        pointer-events: none; z-index: 1;
      }
      .admin-main > * { position: relative; z-index: 2; }

      .page-header {
        display: flex; justify-content: space-between; align-items: center;
        margin-bottom: 28px; flex-wrap: wrap; gap: 16px;
      }
      .page-header h1 { font-size: 1.8rem; font-weight: 700; margin: 0; letter-spacing: -0.5px; color: #fff; }

      .stats-summary {
        display: flex; gap: 20px; align-items: center;
        margin-bottom: 24px; font-size: 0.88rem; color: rgba(255,255,255,0.6);
        background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);
        padding: 10px 20px; border-radius: 99px; width: fit-content;
      }
      .stats-summary strong { color: #fff; font-weight: 700; margin-left: 4px; }
      .stats-summary .dot { color: rgba(255,255,255,0.2); }

      .content-card {
        background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);
        border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15);
      }
      .toolbar {
        padding: 20px 24px; border-bottom: 1px solid rgba(255,255,255,0.08);
        display: flex; justify-content: space-between; align-items: center;
        gap: 16px; flex-wrap: wrap;
      }
      .toolbar-form { display: flex; gap: 12px; align-items: center; }
      .form-control {
        background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.12);
        color: #fff; border-radius: 8px; padding: 8px 14px;
        font-size: 0.88rem; outline: none; transition: all 0.2s ease; font-family: inherit;
      }
      .form-control:focus { border-color: #5ab86c; background: rgba(255,255,255,0.08); box-shadow: 0 0 0 3px rgba(90,184,108,0.15); }
      .form-control option { background: #15321f; color: #fff; }

      .btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 9px 18px; border-radius: 8px; font-weight: 600;
        font-size: 0.88rem; cursor: pointer; border: none;
        transition: all 0.2s ease; text-decoration: none; font-family: inherit;
      }
      .btn-primary { background: #2f8f46; color: #fff; }
      .btn-primary:hover { background: #3fa658; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(47,143,70,0.25); }
      .btn-outline { background: transparent; border: 1px solid rgba(255,255,255,0.25); color: #fff; }
      .btn-outline:hover { background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.4); }
      .btn-secondary { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.08); }
      .btn-secondary:hover { background: rgba(255,255,255,0.1); }
      .btn-sm { padding: 6px 12px; font-size: 0.78rem; border-radius: 6px; }

      .table-wrap { overflow-x: auto; }
      .table { width: 100%; border-collapse: collapse; text-align: left; }
      .table th {
        padding: 16px 24px; font-size: 0.78rem; font-weight: 600;
        color: rgba(255,255,255,0.5); text-transform: uppercase;
        letter-spacing: 0.5px; border-bottom: 1px solid rgba(255,255,255,0.08);
      }
      .table td {
        padding: 16px 24px; font-size: 0.88rem;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        color: rgba(255,255,255,0.85); vertical-align: middle;
      }
      .table tbody tr { transition: background-color 0.2s ease; }
      .table tbody tr:hover { background-color: rgba(255,255,255,0.02); }

      .status-dot {
        display: inline-flex; align-items: center; gap: 6px; font-size: 0.82rem;
        color: rgba(255,255,255,0.85);
      }
      .status-dot::before {
        content: ''; display: inline-block; width: 6px; height: 6px; border-radius: 50%;
      }
      .status-dot.terjadwal::before { background-color: #64b5f6; box-shadow: 0 0 8px #64b5f6; }
      .status-dot.berjalan::before { background-color: #ffc107; box-shadow: 0 0 8px #ffc107; }
      .status-dot.selesai::before { background-color: #8ceb7f; box-shadow: 0 0 8px #8ceb7f; }

      .actions-cell { display: flex; gap: 4px; align-items: center; }
      .action-icon-btn {
        background: none; border: none; color: rgba(255,255,255,0.4);
        cursor: pointer; padding: 6px; border-radius: 6px;
        transition: all 0.2s ease; font-size: 0.85rem;
        display: inline-flex; align-items: center; justify-content: center;
        text-decoration: none;
      }
      .action-icon-btn:hover { color: #fff; background: rgba(255,255,255,0.08); }
      .action-icon-btn.delete:hover { color: #ff6b6b; background: rgba(255,82,82,0.1); }
      .action-icon-btn.edit:hover { color: #ffc107; background: rgba(255,193,7,0.1); }

      .message {
        padding: 12px 18px; border-radius: 12px; margin-bottom: 20px;
        font-weight: 600; display: flex; align-items: center; gap: 8px; font-size: 0.9rem;
      }
      .message-success { background: rgba(79,195,98,.15); border: 1px solid rgba(79,195,98,.3); color: #4fc362; }
      .message-error { background: rgba(255,82,82,.15); border: 1px solid rgba(255,82,82,.3); color: #ff5252; }

      .empty-row td { text-align: center; padding: 40px 24px; color: rgba(255,255,255,.4); }

      .modal-overlay {
        display: none; position: fixed; inset: 0; background: rgba(13,30,19,0.75);
        z-index: 1000; align-items: center; justify-content: center; padding: 20px;
        backdrop-filter: blur(8px);
      }
      .modal-overlay.open { display: flex; }
      .modal {
        background: #112618; border: 1px solid rgba(255,255,255,0.1);
        border-radius: 16px; padding: 32px; width: 100%; max-width: 640px;
        max-height: 90vh; overflow-y: auto;
        box-shadow: 0 20px 40px rgba(0,0,0,0.4); color: #fff; position: relative;
      }
      .modal h2 { font-size: 1.25rem; font-weight: 600; margin: 0 0 24px; color: #fff; display: flex; align-items: center; gap: 8px; }
      .modal-close { position: absolute; top: 20px; right: 20px; background: none; border: none; color: rgba(255,255,255,0.4); font-size: 1.2rem; cursor: pointer; }
      .modal-close:hover { color: #fff; }

      .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
      .form-grid .full { grid-column: 1 / -1; }
      .field { display: flex; flex-direction: column; gap: 6px; }
      .field label { font-size: 0.8rem; font-weight: 600; color: rgba(255,255,255,0.5); text-transform: uppercase; letter-spacing: 0.5px; }
      .field .form-control { width: 100%; box-sizing: border-box; }
      textarea.form-control { min-height: 90px; resize: vertical; }

      @media (max-width:768px) {
        .admin-layout { grid-template-columns: 1fr; }
        .admin-main::before { left: 0; }
        .form-grid { grid-template-columns: 1fr; }
        .form-grid .full { grid-column: 1; }
        .toolbar { flex-direction: column; align-items: stretch; }
      }
    </style>
  </head>
  <body>
    <div class="admin-layout">
      <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>
      <main class="admin-main">

        <div class="page-header">
          <div>
            <h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
          </div>
          <div style="display:flex; gap:12px;">
            <button class="btn btn-primary" onclick="openModal()">
              <i class="fas fa-plus"></i> Tambah Kegiatan
            </button>
            <a href="kelola.php" class="btn btn-outline">Kembali</a>
          </div>
        </div>

        <?php if ($successMessage !== ''): ?>
          <div class="message message-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($errorMessage !== ''): ?>
          <div class="message message-error"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <!-- Stats Summary -->
        <div class="stats-summary">
          <span>Total: <strong><?php echo $counts['total']; ?></strong></span>
          <span class="dot">·</span>
          <span>Terjadwal: <strong style="color:#64b5f6"><?php echo $counts['terjadwal']; ?></strong></span>
          <span class="dot">·</span>
          <span>Berjalan: <strong style="color:#ffc107"><?php echo $counts['sedang berjalan']; ?></strong></span>
          <span class="dot">·</span>
          <span>Selesai: <strong style="color:#8ceb7f"><?php echo $counts['selesai']; ?></strong></span>
        </div>

        <!-- Table Card -->
        <div class="content-card">
          <div class="toolbar">
            <form method="get" class="toolbar-form">
              <select name="status" class="form-control" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="terjadwal" <?php echo $filterStatus === 'terjadwal' ? 'selected' : ''; ?>>Terjadwal</option>
                <option value="sedang berjalan" <?php echo $filterStatus === 'sedang berjalan' ? 'selected' : ''; ?>>Sedang Berjalan</option>
                <option value="selesai" <?php echo $filterStatus === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
              </select>
              <?php if ($filterStatus !== ''): ?>
                <a href="kegiatan-manage.php" class="btn btn-outline btn-sm">Reset</a>
              <?php endif; ?>
            </form>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead>
                <tr>
                  <th>Tanggal</th>
                  <th>Judul</th>
                  <th>Kategori</th>
                  <th>Lokasi</th>
                  <th>Petugas</th>
                  <th>Status</th>
                  <th style="text-align:right;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($activities)): ?>
                  <?php foreach ($activities as $item): ?>
                    <tr>
                      <td style="white-space:nowrap;color:rgba(255,255,255,.6)"><?php echo htmlspecialchars($item['tanggal'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><strong style="color:#fff"><?php echo htmlspecialchars($item['judul'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></strong></td>
                      <td><?php echo htmlspecialchars($item['kategori'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?php echo htmlspecialchars($item['lokasi'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?php echo htmlspecialchars($item['petugas'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td>
                        <?php
                          $st = strtolower((string)($item['status'] ?? ''));
                          $dotClass = ($st === 'selesai') ? 'selesai' : (($st === 'sedang berjalan') ? 'berjalan' : 'terjadwal');
                        ?>
                        <span class="status-dot <?php echo $dotClass; ?>"><?php echo htmlspecialchars(ucfirst($item['status'] ?? 'Terjadwal'), ENT_QUOTES, 'UTF-8'); ?></span>
                      </td>
                      <td>
                        <div class="actions-cell" style="justify-content:flex-end;">
                          <a href="kegiatan-manage.php?edit=<?php echo (int)($item['id'] ?? 0); ?>" class="action-icon-btn edit" title="Edit">
                            <i class="fas fa-edit"></i>
                          </a>
                          <form method="post" style="margin:0;">
                            <input type="hidden" name="action" value="delete" />
                            <input type="hidden" name="id" value="<?php echo (int)($item['id'] ?? 0); ?>" />
                            <button type="submit" class="action-icon-btn delete" title="Hapus" onclick="return confirm('Hapus kegiatan ini?');">
                              <i class="fas fa-trash"></i>
                            </button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr class="empty-row"><td colspan="7">Belum ada kegiatan yang terdaftar.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </main>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal-overlay" id="kegiatanModal">
      <div class="modal">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <h2><i class="fas fa-calendar-plus"></i> <?php echo $editingId > 0 ? 'Edit Kegiatan' : 'Tambah Kegiatan Baru'; ?></h2>
        <form method="post">
          <input type="hidden" name="action" value="save" />
          <input type="hidden" name="id" value="<?php echo (int)($editingData['id'] ?? 0); ?>" />
          <div class="form-grid">
            <div class="field full">
              <label>Judul Kegiatan</label>
              <input type="text" name="judul" class="form-control" value="<?php echo htmlspecialchars($editingData['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Contoh: Monitoring tanaman kakao" />
            </div>
            <div class="field">
              <label>Tanggal</label>
              <input type="date" name="tanggal" class="form-control" value="<?php echo htmlspecialchars($editingData['tanggal'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />
            </div>
            <div class="field">
              <label>Kategori</label>
              <input type="text" name="kategori" class="form-control" value="<?php echo htmlspecialchars($editingData['kategori'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Monitoring / Koordinasi / Pelatihan" />
            </div>
            <div class="field">
              <label>Lokasi</label>
              <?php if ($isRestricted): ?>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($daerah, ENT_QUOTES, 'UTF-8'); ?>" disabled />
                <input type="hidden" name="lokasi" value="<?php echo htmlspecialchars($daerah, ENT_QUOTES, 'UTF-8'); ?>" />
              <?php else: ?>
                <input type="text" name="lokasi" class="form-control" value="<?php echo htmlspecialchars($editingData['lokasi'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Kabupaten / Kecamatan / Unit kerja" />
              <?php endif; ?>
            </div>
            <div class="field">
              <label>Petugas</label>
              <input type="text" name="petugas" class="form-control" value="<?php echo htmlspecialchars($editingData['petugas'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Nama penanggung jawab" />
            </div>
            <div class="field">
              <label>Status</label>
              <select name="status" class="form-control">
                <option value="terjadwal" <?php echo (($editingData['status'] ?? '') === 'terjadwal') ? 'selected' : ''; ?>>Terjadwal</option>
                <option value="sedang berjalan" <?php echo (($editingData['status'] ?? '') === 'sedang berjalan') ? 'selected' : ''; ?>>Sedang Berjalan</option>
                <option value="selesai" <?php echo (($editingData['status'] ?? '') === 'selesai') ? 'selected' : ''; ?>>Selesai</option>
              </select>
            </div>
            <div class="field full">
              <label>Deskripsi</label>
              <textarea name="deskripsi" class="form-control" placeholder="Tuliskan rincian kegiatan, target, atau hasil yang dicapai."><?php echo htmlspecialchars($editingData['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
          </div>
          <div style="margin-top:24px; display:flex; gap:12px; justify-content:flex-end;">
            <?php if ($editingId > 0): ?>
              <a href="kegiatan-manage.php" class="btn btn-outline">Batal</a>
            <?php else: ?>
              <button type="button" class="btn btn-outline" onclick="closeModal()">Batal</button>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
          </div>
        </form>
      </div>
    </div>

    <script>
      function openModal() {
        document.getElementById('kegiatanModal').classList.add('open');
      }
      function closeModal() {
        document.getElementById('kegiatanModal').classList.remove('open');
      }
      document.getElementById('kegiatanModal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
      });
      <?php if ($editingId > 0): ?>
        document.addEventListener('DOMContentLoaded', openModal);
      <?php endif; ?>
    </script>
  </body>
</html>
