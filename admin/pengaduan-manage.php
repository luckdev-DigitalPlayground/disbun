<?php
require __DIR__ . '/../includes/config.php';
requireLogin();
require_once __DIR__ . '/../includes/database-mysql.php';

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
$daerah = $userInfo['daerah'] ?? '';
$isRestricted = ($role === 'admin_daerah') && !empty($daerah);

if ($role === 'petugas') {
    header('Location: petugas-dashboard.php');
    exit();
}

// Handle aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'update_status') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $status  = $_POST['status'] ?? 'baru';
            $balasan = trim($_POST['balasan'] ?? '');
            $oleh    = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Admin';
            
            $comp = null;
            if (USE_MYSQL) {
                DatabaseMySQL::updatePengaduanStatus($id, $status, $balasan ?: null, $oleh);
                $comp = DatabaseMySQL::getPengaduanById($id);
            } else {
                // Fallback JSON update
                $jsonFile = __DIR__ . '/../data/pengaduan.json';
                if (file_exists($jsonFile)) {
                    $existing = json_decode(file_get_contents($jsonFile), true);
                    if (is_array($existing)) {
                        $updated = false;
                        foreach ($existing as &$item) {
                            if (isset($item['id']) && intval($item['id']) === $id) {
                                $item['status'] = $status;
                                if ($balasan !== '') {
                                    $item['balasan'] = $balasan;
                                    $item['dibalas_oleh'] = $oleh;
                                    $item['dibalas_pada'] = date('Y-m-d H:i:s');
                                }
                                $comp = $item;
                                $updated = true;
                                break;
                            }
                        }
                        if ($updated) {
                            file_put_contents($jsonFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                        }
                    }
                }
            }

            // Kirim Notifikasi WA HANYA ke Pelapor (pengadu)
            if ($comp) {
                require_once __DIR__ . '/../includes/notification-api.php';
                NotificationAPI::sendNotifikasiStatusPengaduanKePelapor($comp, $status, $balasan, $oleh);
            }

            header('Location: pengaduan-manage.php?success=1');
            exit();
        }
    }

    if ($action === 'convert_to_task') {
        $pengaduan_id = intval($_POST['pengaduan_id'] ?? 0);
        $perkebunan_id = intval($_POST['perkebunan_id'] ?? 0);
        $petugas_id = intval($_POST['petugas_id'] ?? 0);
        $rekomendasi = trim($_POST['rekomendasi'] ?? '');

        if ($pengaduan_id > 0 && $perkebunan_id > 0 && $petugas_id > 0) {
            $complaint = DatabaseMySQL::getPengaduanById($pengaduan_id);
            if ($complaint) {
                $petugas_nama = 'Petugas';
                $petUser = DatabaseMySQL::getUserById($petugas_id);
                if ($petUser) {
                    $petugas_nama = $petUser['nama_lengkap'] ?: $petUser['username'];
                }

                $obs_data = [
                    'tipe_observasi' => 'kendala',
                    'deskripsi' => 'Pengaduan dari ' . $complaint['nama'] . ': ' . $complaint['pesan'],
                    'tingkat_keparahan' => 'sedang',
                    'rekomendasi' => $rekomendasi ?: 'Lakukan inspeksi lapangan menindaklanjuti pengaduan masyarakat.',
                    'petugas_id' => $petugas_id,
                    'petugas_nama' => $petugas_nama
                ];

                $obs_id = DatabaseMySQL::addKendalaPerkebunan($perkebunan_id, $obs_data);
                if ($obs_id) {
                    // Update status pengaduan (tanpa kirim notifikasi ke pelapor)
                    $balasan_otomatis = "Pengaduan Anda telah ditindaklanjuti dan ditugaskan ke petugas lapangan (" . $petugas_nama . ").";
                    DatabaseMySQL::updatePengaduanStatus($pengaduan_id, 'diproses', $balasan_otomatis, $_SESSION['username'] ?? 'Admin');

                    // Notifikasi WA HANYA ke Petugas Lapangan yang dipilih
                    require_once __DIR__ . '/../includes/notification-api.php';
                    $pkb = DatabaseMySQL::getPerkebunanById($perkebunan_id);
                    $obs_data['nama_perkebunan'] = $pkb['nama_perkebunan'] ?? 'Perkebunan';
                    $obs_data['daerah'] = $pkb['daerah'] ?? 'Sulawesi Utara';
                    NotificationAPI::sendNotificationToPetugas($petugas_id, $obs_data);
                    // Tidak ada notifikasi ke pelapor di sini

                    header('Location: pengaduan-manage.php?success=2');
                    exit();
                }
            }
        }
        header('Location: pengaduan-manage.php?error=1');
        exit();
    }
}

// Filter Status
$filterStatus = $_GET['status'] ?? '';

// Load list
if (USE_MYSQL) {
    if ($isRestricted) {
        $pengaduanList = DatabaseMySQL::getAllPengaduan($filterStatus ?: null, $daerah);
        // Load all data (tanpa filter status) untuk hitung stat
        $allStatsData = DatabaseMySQL::getAllPengaduan(null, $daerah);
    } else {
        $pengaduanList = DatabaseMySQL::getAllPengaduan($filterStatus ?: null);
        $allStatsData = DatabaseMySQL::getAllPengaduan(null);
    }
} else {
    // Fallback JSON
    $jsonFile = __DIR__ . '/../data/pengaduan.json';
    $allStatsData = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
    if ($isRestricted) {
        $allStatsData = array_filter($allStatsData, fn($d) => ($d['daerah'] ?? '') === $daerah);
    }
    $pengaduanList = $allStatsData;
    if ($filterStatus) {
        $pengaduanList = array_filter($pengaduanList, fn($d) => ($d['status'] ?? '') === $filterStatus);
    }
    $pengaduanList = array_reverse(array_values($pengaduanList ?: []));
}

// Hitung statistik berdasarkan data terfilter daerah
$countBaru     = count(array_filter($allStatsData, fn($p) => ($p['status'] ?? '') === 'baru'));
$countDiproses = count(array_filter($allStatsData, fn($p) => ($p['status'] ?? '') === 'diproses'));
$countSelesai  = count(array_filter($allStatsData, fn($p) => ($p['status'] ?? '') === 'selesai'));

$successParam = isset($_GET['success']) ? intval($_GET['success']) : 0;
$successMsg = '';
if ($successParam === 1) $successMsg = 'Status pengaduan berhasil diperbarui.';
if ($successParam === 2) $successMsg = 'Laporan berhasil dikonversi menjadi tugas lapangan petugas!';

$errorMsg = isset($_GET['error']) ? 'Gagal memproses tindakan. Pastikan data yang diisi benar.' : '';

// Dropdown lists untuk form penugasan
$perkebunanListDropdown = [];
$petugasListDropdown = [];
try {
    $perkebunanListDropdown = DatabaseMySQL::getAllPerkebunan();
    if ($isRestricted) {
        $perkebunanListDropdown = array_filter($perkebunanListDropdown, fn($p) => ($p['daerah'] ?? '') === $daerah);
    }
    $petugasListDropdown = DatabaseMySQL::getPetugasUsers();
} catch(Exception $e) {}

$detailId = isset($_GET['detail']) ? intval($_GET['detail']) : 0;
$detailData = null;
if ($detailId) {
    if (USE_MYSQL) {
        $detailData = DatabaseMySQL::getPengaduanById($detailId);
    } else {
        $jsonFile = __DIR__ . '/../data/pengaduan.json';
        $existing = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
        if (is_array($existing)) {
            foreach ($existing as $item) {
                if (isset($item['id']) && intval($item['id']) === $detailId) {
                    $detailData = $item;
                    break;
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kelola Pengaduan — Admin Disbunda</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="../style.css" />
  <style>
    .admin-layout { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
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
    .page-header p { color: rgba(255,255,255,.5); margin: 4px 0 0 0; font-size: 0.9rem; }

    /* Minimal Stats Summary with Links */
    .stats-summary {
      display: flex; gap: 20px; align-items: center;
      margin-bottom: 24px; font-size: 0.88rem; color: rgba(255,255,255,0.6);
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.06);
      padding: 10px 20px; border-radius: 99px; width: fit-content;
    }
    .stats-summary a { color: rgba(255,255,255,0.6); text-decoration: none; transition: color 0.2s ease; }
    .stats-summary a:hover, .stats-summary a.active { color: #fff; }
    .stats-summary a strong { color: rgba(255,255,255,0.9); font-weight: 700; margin-left: 4px; }
    .stats-summary a.active strong { color: #fff; }
    .stats-summary .dot { color: rgba(255,255,255,0.2); }
    
    .active-color { color: #8ceb7f !important; }
    .warning-color { color: #ffc107 !important; }
    .info-color { color: #64b5f6 !important; }

    /* Content Card */
    .content-card {
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 16px; overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    }

    /* Minimal Card Table */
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

    /* Minimal Badges & Status */
    .badge-category {
      font-size: 0.75rem; font-weight: 500;
      padding: 3px 8px; border-radius: 4px;
      background: rgba(255,255,255,0.06);
      border: 1px solid rgba(255,255,255,0.1);
      color: rgba(255,255,255,0.8);
      display: inline-block;
    }
    
    .status-dot {
      display: inline-flex; align-items: center; gap: 6px; font-size: 0.82rem;
      color: rgba(255,255,255,0.85);
    }
    .status-dot::before {
      content: ''; display: inline-block; width: 6px; height: 6px; border-radius: 50%;
    }
    .status-dot.baru::before { background-color: #ffc107; box-shadow: 0 0 8px #ffc107; }
    .status-dot.diproses::before { background-color: #64b5f6; box-shadow: 0 0 8px #64b5f6; }
    .status-dot.selesai::before { background-color: #8ceb7f; box-shadow: 0 0 8px #8ceb7f; }

    /* Buttons */
    .btn {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 9px 18px; border-radius: 8px; font-weight: 600;
      font-size: 0.88rem; cursor: pointer; border: none;
      transition: all 0.2s ease; text-decoration: none;
      font-family: inherit;
    }
    .btn-outline {
      background: transparent; border: 1px solid rgba(255,255,255,0.25); color: #fff;
    }
    .btn-outline:hover {
      background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.4);
    }
    .btn-secondary {
      background: rgba(255, 255, 255, 0.05); color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.08);
    }
    .btn-secondary:hover { background: rgba(255, 255, 255, 0.1); }
    .btn-sm { padding: 6px 12px; font-size: 0.78rem; border-radius: 6px; }

    .message {
      padding: 12px 18px; border-radius: 12px; margin-bottom: 20px;
      font-weight: 600; display: flex; align-items: center; gap: 8px; font-size: 0.9rem;
    }
    .message-success { background: rgba(79,195,98,.15); border: 1px solid rgba(79,195,98,.3); color: #4fc362; }

    .empty-state {
      padding: 40px 20px; text-align: center; color: rgba(255,255,255,.4);
    }
    .empty-state .icon { font-size: 2.5rem; margin-bottom: 12px; }

    /* Modal dialog */
    .modal-overlay {
      display: none; position: fixed; inset: 0; background: rgba(13,30,19,0.7);
      z-index: 1000; align-items: center; justify-content: center; padding: 20px;
      backdrop-filter: blur(8px);
    }
    .modal-overlay.open { display: flex; }
    .modal {
      background: #112618; border: 1px solid rgba(255,255,255,0.1);
      border-radius: 16px; padding: 32px; width: 100%; max-width: 580px;
      max-height: 85vh; overflow-y: auto;
      box-shadow: 0 20px 40px rgba(0,0,0,0.3); color: #fff; position: relative;
    }
    .modal h2 { font-size: 1.25rem; font-weight: 600; margin-bottom: 24px; color: #fff; display: flex; align-items: center; gap: 8px; }
    .modal-close { position: absolute; top: 20px; right: 20px; background: none; border: none; color: rgba(255,255,255,0.4); font-size: 1.2rem; cursor: pointer; }
    .modal-close:hover { color: #fff; }

    .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 20px; }
    .detail-col-full { grid-column: span 2; }
    .detail-row label { font-size: .78rem; font-weight: 600; color: rgba(255,255,255,.4); display: block; margin-bottom: 4px; text-transform: uppercase; letter-spacing: .5px; }
    .detail-row p { color: #fff; font-size: .9rem; line-height: 1.6; margin: 0; }

    .reply-form { margin-top: 16px; }
    .reply-form h3 { color: #fff; font-size: 1rem; margin-bottom: 14px; font-weight: 600; }
    .form-control {
      width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.12);
      color: #fff; border-radius: 8px; padding: 10px 14px; font-family: inherit; font-size: .88rem;
      margin-bottom: 16px; box-sizing: border-box; outline: none; transition: all 0.2s ease;
    }
    .form-control:focus {
      border-color: #5ab86c; background: rgba(255,255,255,0.08); box-shadow: 0 0 0 3px rgba(90, 184, 108, 0.15);
    }
    textarea.form-control { min-height: 100px; resize: vertical; }
    .form-control option { background: #112618; color: #fff; }
    
    .btn-reply {
      background: #2f8f46; color: #fff; border: none; padding: 10px 24px; border-radius: 8px;
      font-weight: 600; cursor: pointer; transition: all .2s ease; font-family: inherit; font-size: 0.88rem;
    }
    .btn-reply:hover { background: #3fa658; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(47, 143, 70, 0.25); }

    @media (max-width: 768px) {
      .admin-layout { grid-template-columns: 1fr; }
      .admin-main::before { left: 0; }
      .detail-grid { grid-template-columns: 1fr; }
      .detail-col-full { grid-column: span 1; }
    }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>
  <main class="admin-main">
    <div class="page-header">
      <div>
        <h1>Kelola Pengaduan Masyarakat</h1>
        <p>Daftar pengaduan, pertanyaan, dan aspirasi yang masuk dari masyarakat.</p>
      </div>
      <a href="dashboard.php" class="btn btn-outline">Kembali</a>
    </div>

    <?php if ($successMsg): ?>
      <div class="message message-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
      <div class="message" style="background:rgba(255,82,82,.15); border: 1px solid rgba(255,82,82,.3); color:#ff5252;"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <!-- Stats Summary Links -->
    <div class="stats-summary">
      <a href="pengaduan-manage.php" class="<?= !$filterStatus ? 'active' : '' ?>">
        Total: <strong><?= count($pengaduanList) ?></strong>
      </a>
      <span class="dot">·</span>
      <a href="pengaduan-manage.php?status=baru" class="<?= $filterStatus === 'baru' ? 'active' : '' ?>">
        Baru: <strong class="warning-color"><?= $countBaru ?></strong>
      </a>
      <span class="dot">·</span>
      <a href="pengaduan-manage.php?status=diproses" class="<?= $filterStatus === 'diproses' ? 'active' : '' ?>">
        Diproses: <strong class="info-color"><?= $countDiproses ?></strong>
      </a>
      <span class="dot">·</span>
      <a href="pengaduan-manage.php?status=selesai" class="<?= $filterStatus === 'selesai' ? 'active' : '' ?>">
        Selesai: <strong class="active-color"><?= $countSelesai ?></strong>
      </a>
    </div>

    <div class="content-card">
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th style="width: 60px;">#</th>
              <th>Pengirim</th>
              <th>Subjek & Pesan</th>
              <th>Kategori</th>
              <th>Status</th>
              <th>Tanggal</th>
              <th style="width: 100px; text-align: right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pengaduanList)): ?>
              <tr><td colspan="7"><div class="empty-state"><div class="icon">📭</div><p>Belum ada pengaduan yang masuk.</p></div></td></tr>
            <?php else: ?>
              <?php foreach ($pengaduanList as $i => $p): ?>
                <tr>
                  <td style="color:rgba(255,255,255,.3)"><?= $i + 1 ?></td>
                  <td>
                    <div style="font-weight:600;color:#fff"><?= htmlspecialchars($p['nama'] ?? '-', ENT_QUOTES) ?></div>
                    <div style="font-size:.78rem;color:rgba(255,255,255,.5)"><?= htmlspecialchars($p['email'] ?? '', ENT_QUOTES) ?></div>
                  </td>
                  <td style="max-width:260px">
                    <div style="font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:240px;color:#fff">
                      <?= htmlspecialchars($p['subjek'] ?? '-', ENT_QUOTES) ?>
                    </div>
                    <div style="font-size:.78rem;color:rgba(255,255,255,.5);margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:240px">
                      <?= htmlspecialchars(mb_substr($p['pesan'] ?? '', 0, 60) . '...', ENT_QUOTES) ?>
                    </div>
                  </td>
                  <td><span class="badge-category"><?= htmlspecialchars(ucfirst($p['kategori'] ?? 'pengaduan')) ?></span></td>
                  <td>
                    <?php 
                      $st = strtolower($p['status'] ?? 'baru'); 
                      $stClass = $st === 'baru' ? 'baru' : ($st === 'diproses' ? 'diproses' : 'selesai');
                    ?>
                    <span class="status-dot <?= $stClass ?>"><?= htmlspecialchars(ucfirst($st)) ?></span>
                  </td>
                  <td style="font-size:.82rem;color:rgba(255,255,255,.6);white-space:nowrap"><?= htmlspecialchars(substr($p['created_at'] ?? '-', 0, 10), ENT_QUOTES) ?></td>
                  <td style="text-align: right; white-space: nowrap;">
                    <button class="btn btn-secondary btn-sm" onclick="openDetail(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)">
                      <i class="fas fa-eye"></i> Detail
                    </button>
                    <?php if (strtolower($p['status'] ?? '') !== 'selesai'): ?>
                      <button class="btn btn-sm" style="background:rgba(255,152,0,0.15); color:#ff9800; border:1px solid rgba(255,152,0,0.3); margin-left:4px; font-weight:600; cursor:pointer;" onclick="openAssignModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)" title="Kirim Laporan ke Petugas Lapangan">
                        <i class="fas fa-paper-plane"></i> Kirim ke PPL
                      </button>
                    <?php else: ?>
                      <form method="post" action="pengaduan-manage.php" style="display:inline-block; margin-left:4px;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus laporan pengaduan yang sudah selesai ini?');">
                        <input type="hidden" name="action" value="delete_pengaduan">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button type="submit" class="btn btn-sm" style="background:rgba(244,67,54,0.15); color:#ff5252; border:1px solid rgba(244,67,54,0.3); border-radius:6px; font-weight:600; cursor:pointer;" title="Hapus Laporan Selesai">
                          <i class="fas fa-trash-alt"></i> Hapus
                        </button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<!-- MODAL 1: Detail & Tanggapan Pengaduan -->
<div class="modal-overlay" id="modalDetailOverlay">
  <div class="modal">
    <button class="modal-close" onclick="closeDetail()">✕</button>
    <h2>📄 Detail Pengaduan Masyarakat</h2>
    <div id="modalContent"></div>
    <div class="reply-form">
      <h3>✉️ Perbarui Status & Tanggapan</h3>
      <form method="post" action="pengaduan-manage.php" id="replyForm">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="id" id="replyId">
        <div style="margin-bottom:12px;">
          <label style="display:block; font-size:0.75rem; color:rgba(255,255,255,0.6); margin-bottom:5px; font-weight:700;">Status Pengaduan</label>
          <select name="status" id="replyStatus" class="form-control" style="margin-bottom:0;">
            <option value="baru">Baru</option>
            <option value="diproses">Diproses</option>
            <option value="selesai">Selesai</option>
          </select>
        </div>
        <div style="margin-bottom:16px;">
          <label style="display:block; font-size:0.75rem; color:rgba(255,255,255,0.6); margin-bottom:5px; font-weight:700;">Balasan / Catatan ke Pelapor (Dikirim via WA)</label>
          <textarea name="balasan" id="replyBalasan" class="form-control" placeholder="Tulis balasan/catatan penanganan pengaduan..."></textarea>
        </div>
        <button type="submit" class="btn-reply"><i class="fas fa-save"></i> Simpan Perubahan & Notifikasi WA</button>
      </form>
    </div>
  </div>
</div>

<!-- MODAL 2: Form Terpisah Kirim Laporan ke Petugas Lapangan (PPL) -->
<div class="modal-overlay" id="modalAssignOverlay">
  <div class="modal" style="border-top: 4px solid #ff9800;">
    <button class="modal-close" onclick="closeAssignModal()">✕</button>
    <h2 style="color:#ff9800;"><i class="fas fa-shipping-fast"></i> Kirim Laporan ke Petugas Lapangan (PPL)</h2>
    
    <div id="assignSummaryBox" style="background:rgba(255,152,0,0.08); border:1px solid rgba(255,152,0,0.2); padding:14px; border-radius:10px; margin-bottom:20px;">
      <div style="font-size:0.75rem; font-weight:700; color:#ffb74d; text-transform:uppercase; margin-bottom:4px;">Laporan yang Akan Ditugaskan:</div>
      <div id="assignSummarySubjek" style="font-weight:700; font-size:0.95rem; color:#fff; margin-bottom:2px;"></div>
      <div id="assignSummaryPelapor" style="font-size:0.8rem; color:rgba(255,255,255,0.7);"></div>
    </div>

    <form method="post" action="pengaduan-manage.php" id="assignTaskForm">
      <input type="hidden" name="action" value="convert_to_task">
      <input type="hidden" name="pengaduan_id" id="assignPengaduanId">
      
      <div style="margin-bottom:16px;">
        <label style="display:block; font-size:0.78rem; color:rgba(255,255,255,0.7); margin-bottom:6px; font-weight:700;">1. Hubungkan ke Perkebunan Sasaran <span style="color:#ff5252;">*</span></label>
        <select name="perkebunan_id" required class="form-control" style="margin-bottom:0;">
          <option value="">-- Pilih Perkebunan --</option>
          <?php foreach ($perkebunanListDropdown as $p): ?>
            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama_perkebunan'] . ' (' . $p['daerah'] . ')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="margin-bottom:16px;">
        <label style="display:block; font-size:0.78rem; color:rgba(255,255,255,0.7); margin-bottom:6px; font-weight:700;">2. Tugaskan Petugas Lapangan (PPL) <span style="color:#ff5252;">*</span></label>
        <select name="petugas_id" required class="form-control" style="margin-bottom:0;">
          <option value="">-- Pilih Petugas Lapangan --</option>
          <?php foreach ($petugasListDropdown as $pet): ?>
            <?php 
              $namaPetugas = $pet['nama_lengkap'] ?: $pet['username'];
              $daerahPetugas = $pet['daerah'] ?? 'Sulut';
              $hpPetugas = !empty($pet['no_hp']) ? $pet['no_hp'] : 'WA System Default';
            ?>
            <option value="<?= $pet['id'] ?>"><?= htmlspecialchars($namaPetugas . ' [' . $daerahPetugas . '] — WA: ' . $hpPetugas) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="margin-bottom:20px;">
        <label style="display:block; font-size:0.78rem; color:rgba(255,255,255,0.7); margin-bottom:6px; font-weight:700;">3. Rekomendasi / Instruksi Tindakan Lapangan</label>
        <textarea name="rekomendasi" class="form-control" placeholder="Tulis instruksi khusus penanganan untuk petugas lapangan..." rows="3"></textarea>
      </div>

      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" class="btn btn-secondary" onclick="closeAssignModal()">Batal</button>
        <button type="submit" class="btn" style="background:#ff9800; color:#fff; font-weight:700; border:none; box-shadow: 0 4px 12px rgba(255, 152, 0, 0.25); cursor:pointer;">
          <i class="fas fa-paper-plane"></i> Kirim Penugasan Lapangan (Notifikasi WA)
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function openDetail(data) {
  const content = document.getElementById('modalContent');
  content.innerHTML = `
    <div class="detail-grid">
      <div class="detail-row"><label>Nama Pelapor</label><p>${data.nama || '-'}</p></div>
      <div class="detail-row"><label>Email</label><p>${data.email || '-'}</p></div>
      <div class="detail-row"><label>No HP / WhatsApp</label><p>${data.no_hp || '-'}</p></div>
      <div class="detail-row"><label>Kategori</label><p>${data.kategori || '-'}</p></div>
      <div class="detail-row"><label>Daerah</label><p>${data.daerah || '-'}</p></div>
      <div class="detail-row detail-col-full"><label>Subjek Pengaduan</label><p>${data.subjek || '-'}</p></div>
      <div class="detail-row detail-col-full"><label>Pesan Laporan</label><p style="white-space:pre-wrap">${data.pesan || '-'}</p></div>
      <div class="detail-row detail-col-full"><label>Tanggal Masuk</label><p>${data.created_at || '-'}</p></div>
      ${data.balasan ? `<div class="detail-row detail-col-full"><label>Balasan Terakhir (${data.dibalas_oleh || 'Admin'})</label><p style="white-space:pre-wrap;color:#8ceb7f;background:rgba(255,255,255,0.03);padding:12px;border-radius:8px;border:1px solid rgba(255,255,255,0.06); margin-top: 4px;">${data.balasan}</p></div>` : ''}
    </div>
    ${(data.status || '').toLowerCase() === 'selesai' ? `
      <div style="margin-bottom:20px; padding:12px; background:rgba(244,67,54,0.1); border:1px solid rgba(244,67,54,0.25); border-radius:8px; display:flex; justify-content:space-between; align-items:center;">
        <span style="font-size:0.85rem; color:#ff8a80;"><i class="fas fa-info-circle"></i> Laporan ini telah selesai dan dapat dihapus dari arsip.</span>
        <form method="post" action="pengaduan-manage.php" style="margin:0;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus laporan yang sudah selesai ini?');">
          <input type="hidden" name="action" value="delete_pengaduan">
          <input type="hidden" name="id" value="${data.id}">
          <button type="submit" class="btn btn-sm" style="background:#f44336; color:#fff; border:none; padding:6px 14px; border-radius:6px; font-weight:600; cursor:pointer;">
            <i class="fas fa-trash-alt"></i> Hapus Laporan Ini
          </button>
        </form>
      </div>
    ` : ''}
  `;
  document.getElementById('replyId').value = data.id || '';
  document.getElementById('replyStatus').value = data.status || 'baru';
  document.getElementById('replyBalasan').value = data.balasan || '';
  
  document.getElementById('modalDetailOverlay').classList.add('open');
}

function closeDetail() {
  document.getElementById('modalDetailOverlay').classList.remove('open');
}

function openAssignModal(data) {
  document.getElementById('assignPengaduanId').value = data.id || '';
  document.getElementById('assignSummarySubjek').innerText = data.subjek || 'Pengaduan Masyarakat';
  document.getElementById('assignSummaryPelapor').innerText = 'Oleh: ' + (data.nama || '-') + ' (' + (data.daerah || 'Sulut') + ')';
  document.getElementById('modalAssignOverlay').classList.add('open');
}

function closeAssignModal() {
  document.getElementById('modalAssignOverlay').classList.remove('open');
}

document.getElementById('modalDetailOverlay').addEventListener('click', function(e) {
  if (e.target === this) closeDetail();
});
document.getElementById('modalAssignOverlay').addEventListener('click', function(e) {
  if (e.target === this) closeAssignModal();
});
</script>
</body>
</html>
