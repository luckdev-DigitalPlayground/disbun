<?php
require __DIR__ . '/../includes/config.php';
requireLogin();
require_once __DIR__ . '/../includes/database-mysql.php';
require_once __DIR__ . '/../includes/notification-api.php';

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
$daerah = $userInfo['daerah'] ?? '';
$isRestricted = ($role === 'admin_daerah') && !empty($daerah);

if ($role === 'petugas') {
    header('Location: petugas-dashboard.php');
    exit();
}

$pageTitle = 'Pendataan Laporan Petugas Lapangan';
$petugas_list = DatabaseMySQL::getPetugasUsers();
$successMsg = '';
$errorMsg = '';

// Handling Admin Reassigning Task to Officer (Mengembalikan Penugasan ke Petugas)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $obs_id = intval($_POST['id'] ?? 0);

    try {
        if ($obs_id <= 0) {
            throw new Exception('ID Laporan tidak valid.');
        }

        $obs = DatabaseMySQL::getObservasiById($obs_id);
        if (!$obs) {
            throw new Exception('Laporan tidak ditemukan.');
        }

        if ($action === 'reassign_laporan') {
            $target_petugas_id = intval($_POST['target_petugas_id'] ?? 0);
            $catatan = trim($_POST['catatan_admin'] ?? '');

            if ($target_petugas_id <= 0) {
                throw new Exception('Silakan pilih petugas yang akan ditugaskan.');
            }

            $targetUser = DatabaseMySQL::getUserById($target_petugas_id);
            $targetNama = $targetUser ? ($targetUser['nama_lengkap'] ?: $targetUser['username']) : 'Petugas';

            // Ubah status ke 'dikerjakan' / 'baru' agar masuk ke menu petugas (petugas-tugas.php)
            $res = DatabaseMySQL::updateLaporanPetugasStatus($obs_id, 'dikerjakan', $catatan, $target_petugas_id, $targetNama);
            if ($res) {
                // Kirim notifikasi WhatsApp ke Petugas yang ditugaskan
                $obs_data_notify = [
                    'nama_perkebunan' => $obs['nama_perkebunan'] ?? 'Perkebunan',
                    'daerah' => $obs['daerah'] ?? 'Sulawesi Utara',
                    'tipe_observasi' => $obs['tipe_observasi'] ?? 'kondisi_tanaman',
                    'deskripsi' => $obs['deskripsi'] ?? '',
                    'rekomendasi' => $catatan ?: 'Harap lakukan penanganan / peninjauan ulang kebun ini.'
                ];
                NotificationAPI::sendNotificationToPetugas($target_petugas_id, $obs_data_notify);

                header('Location: laporan-petugas-manage.php?success=reassign');
                exit();
            } else {
                throw new Exception('Gagal mengembalikan penugasan ke petugas.');
            }
        } elseif ($action === 'delete_laporan') {
            $res = DatabaseMySQL::deleteObservasi($obs_id);
            if ($res) {
                header('Location: laporan-petugas-manage.php?success=delete');
                exit();
            } else {
                throw new Exception('Gagal menghapus laporan.');
            }
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
    }
}

// Flash Message Success
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'reassign') $successMsg = 'Penugasan laporan keadaan perkebunan telah berhasil dikembalikan ke petugas!';
    if ($_GET['success'] === 'delete') $successMsg = 'Laporan berhasil dihapus.';
}

// Fetch All Observations
$allObservasi = DatabaseMySQL::getAllObservasiWithPerkebunan(200);

// Filter Results: KHUSUS HANYA LAPORAN YANG MEMILIKI FOTO REAL-TIME DARI PETUGAS KEPADA ADMIN
// DAN MASIH BERSTATUS 'baru' (Belum dikembalikan penugasannya oleh Admin ke Petugas)
$filteredObservasi = array_filter($allObservasi, function($item) use ($isRestricted, $daerah) {
    if ($isRestricted && strcasecmp($item['daerah'] ?? '', $daerah) !== 0) {
        return false;
    }
    
    // Syarat 1: Harus memiliki Foto Real-Time (dikirimkan oleh Petugas via kamera real-time)
    if (empty($item['foto'])) {
        return false;
    }

    // Syarat 2: Hanya tampilkan status 'baru' (Laporan pending yang belum dikembalikan penugasannya oleh admin)
    if (isset($item['status']) && strcasecmp($item['status'], 'baru') !== 0) {
        return false;
    }

    return true;
});
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> — Disbun Sulut</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        :root {
            --bg-main: #0b1e12;
            --bg-card: rgba(255, 255, 255, 0.04);
            --border-card: rgba(255, 255, 255, 0.08);
            --primary-green: #2f8f46;
            --primary-light: #4caf70;
            --accent-gold: #e8c55a;
            --text-light: #e8f2e9;
            --text-muted: #8eb392;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg-main);
            color: var(--text-light);
            display: flex;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
            padding: 28px 32px;
            overflow-y: auto;
            max-width: 1400px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-card);
        }

        .page-title {
            font-size: 1.6rem;
            font-weight: 800;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-title i { color: var(--primary-light); }

        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success { background: rgba(47, 143, 70, 0.2); border: 1px solid var(--primary-green); color: #8ceb7f; }
        .alert-error { background: rgba(255, 107, 107, 0.2); border: 1px solid #ff6b6b; color: #ff8e8e; }

        .btn {
            padding: 10px 18px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s ease;
            text-decoration: none;
        }
        .btn-primary { background: linear-gradient(135deg, var(--primary-green), #1b5e20); color: #fff; }
        .btn-primary:hover { filter: brightness(1.15); transform: translateY(-1px); }
        .btn-ghost { background: rgba(255,255,255,0.08); color: #fff; border: 1px solid rgba(255,255,255,0.15); }
        .btn-ghost:hover { background: rgba(255,255,255,0.15); }

        /* Report Cards Grid */
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 20px;
        }

        .report-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 16px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            backdrop-filter: blur(12px);
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .report-card:hover {
            transform: translateY(-3px);
            border-color: rgba(140, 235, 127, 0.3);
        }

        .report-card-header {
            padding: 16px 20px;
            background: rgba(255, 255, 255, 0.03);
            border-bottom: 1px solid var(--border-card);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .perkebunan-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #fff;
        }

        .badge-status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background: rgba(47, 143, 70, 0.25);
            color: #8ceb7f;
            border: 1px solid #2f8f46;
        }

        .report-card-body {
            padding: 18px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .photo-thumb {
            width: 100%;
            height: 190px;
            object-fit: cover;
            border-radius: 10px;
            cursor: pointer;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: 0.2s;
        }
        .photo-thumb:hover { opacity: 0.9; transform: scale(1.01); }

        .info-row {
            display: flex;
            font-size: 0.85rem;
            color: var(--text-muted);
            gap: 8px;
        }
        .info-row strong { color: #fff; }

        .desc-box {
            background: rgba(0, 0, 0, 0.25);
            border-radius: 8px;
            padding: 12px;
            font-size: 0.85rem;
            color: #ddd;
            line-height: 1.5;
            border-left: 3px solid var(--primary-light);
        }

        .report-card-footer {
            padding: 14px 20px;
            background: rgba(0, 0, 0, 0.2);
            border-top: 1px solid var(--border-card);
            display: flex;
            gap: 10px;
        }

        .form-control {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 8px;
            padding: 10px 14px;
            color: #fff;
            font-size: 0.9rem;
            font-family: inherit;
            width: 100%;
            outline: none;
        }

        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 20px;
        }
        .modal-content {
            background: #12281a;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            max-width: 520px;
            width: 100%;
            padding: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .modal-header h3 { font-size: 1.15rem; color: #fff; }
        .close-modal { background: none; border: none; color: #aaa; font-size: 1.2rem; cursor: pointer; }
    </style>
</head>
<body>

    <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div class="page-title">
                <i class="fas fa-clipboard-check"></i>
                <div>
                    <div>Pendataan Laporan Petugas Lapangan</div>
                    <div style="font-size: 0.85rem; font-weight: 500; color: var(--text-muted); margin-top: 2px;">
                        Laporan kondisi perkebunan yang dikirim oleh Petugas Lapangan kepada Admin. Admin dapat melihat detail laporan dan mengembalikan penugasan ke Petugas.
                    </div>
                </div>
            </div>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successMsg); ?></div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($errorMsg); ?></div>
        <?php endif; ?>

        <!-- Report Grid -->
        <?php if (empty($filteredObservasi)): ?>
            <div style="text-align: center; padding: 60px 20px; background: var(--bg-card); border-radius: 16px; border: 1px dashed var(--border-card);">
                <i class="fas fa-clipboard-list fa-3x" style="color: #4a6d4e; margin-bottom: 12px;"></i>
                <h3 style="color: #ccc;">Belum ada laporan dari Petugas Lapangan.</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 4px;">Data laporan kondisi perkebunan milik Pemerintah yang dikirim oleh Petugas akan tersimpan dan tampil di sini.</p>
            </div>
        <?php else: ?>
            <div class="report-grid">
                <?php foreach ($filteredObservasi as $obs): ?>
                    <?php 
                        $petugasNama = $obs['petugas_nama'] ?: ($obs['nama_petugas_user'] ?: 'Petugas Lapangan');
                        $fotoPath = !empty($obs['foto']) ? '../assets/observasi/' . $obs['foto'] : '';
                    ?>
                    <div class="report-card">
                        <div class="report-card-header">
                            <div class="perkebunan-title">🌿 <?php echo htmlspecialchars($obs['nama_perkebunan'] ?? 'Perkebunan'); ?></div>
                            <span class="badge-status"><i class="fas fa-paper-plane"></i> Laporan Petugas</span>
                        </div>

                        <div class="report-card-body">
                            <?php if ($fotoPath && file_exists(__DIR__ . '/' . $fotoPath)): ?>
                                <img src="<?php echo htmlspecialchars($fotoPath); ?>" class="photo-thumb" alt="Foto Real-Time Kebun" onclick="zoomPhoto('<?php echo htmlspecialchars($fotoPath); ?>')">
                            <?php endif; ?>

                            <div class="info-row">
                                <span><i class="fas fa-user-gear" style="color: var(--primary-light);"></i> Pelapor: <strong><?php echo htmlspecialchars($petugasNama); ?></strong></span>
                            </div>
                            <div class="info-row">
                                <span><i class="fas fa-map-marker-alt" style="color: #ff9800;"></i> Daerah: <strong><?php echo htmlspecialchars($obs['daerah'] ?? '-'); ?></strong></span>
                                <span>• Tipe: <strong><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $obs['tipe_observasi'] ?? ''))); ?></strong></span>
                            </div>
                            <div class="info-row">
                                <span><i class="fas fa-calendar" style="color: #4fc3f7;"></i> Tanggal Lapor: <strong><?php echo htmlspecialchars($obs['tanggal_observasi'] . ($obs['jam_observasi'] ? ' ' . $obs['jam_observasi'] : '')); ?></strong></span>
                            </div>

                            <div class="desc-box">
                                <strong>Temuan Lapangan:</strong><br>
                                <?php echo nl2br(htmlspecialchars($obs['deskripsi'] ?? '-')); ?>
                                <?php if (!empty($obs['rekomendasi'])): ?>
                                    <div style="margin-top: 8px; border-top: 1px dashed rgba(255,255,255,0.1); padding-top: 6px;">
                                        <strong style="color: var(--accent-gold);">Rekomendasi / Catatan:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($obs['rekomendasi'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="report-card-footer">
                            <button type="button" class="btn btn-primary" style="width: 100%; justify-content: center;" onclick="openReassignModal(<?php echo $obs['id']; ?>, '<?php echo htmlspecialchars($obs['nama_perkebunan'], ENT_QUOTES); ?>', <?php echo intval($obs['petugas_id']); ?>)">
                                <i class="fas fa-reply"></i> Kembalikan Penugasan ke Petugas
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Kembalikan Penugasan ke Petugas -->
    <div id="modalReassign" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-reply" style="color: #8ceb7f;"></i> Kembalikan Penugasan Laporan</h3>
                <button class="close-modal" onclick="closeModal('modalReassign')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reassign_laporan">
                <input type="hidden" name="id" id="reassign_obs_id">
                
                <div style="margin-bottom: 14px; font-size: 0.95rem; color: #8ceb7f; font-weight: 700;" id="reassign_nama_pkb"></div>

                <div style="margin-bottom: 14px;">
                    <label style="display:block; margin-bottom:6px; font-weight:600; font-size:0.85rem;">Pilih Petugas Lapangan:</label>
                    <select name="target_petugas_id" id="target_petugas_id" class="form-control" required>
                        <option value="">-- Pilih Petugas --</option>
                        <?php foreach ($petugas_list as $ptg): ?>
                            <option value="<?php echo $ptg['id']; ?>">
                                <?php echo htmlspecialchars($ptg['nama_lengkap'] . ' (' . $ptg['username'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display:block; margin-bottom:6px; font-weight:600; font-size:0.85rem;">Catatan / Instruksi Penugasan Admin:</label>
                    <textarea name="catatan_admin" class="form-control" rows="3" placeholder="Masukkan instruksi atau catatan perbaikan yang harus dilakukan oleh petugas..." required></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn btn-ghost" onclick="closeModal('modalReassign')">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Kirim Penugasan ke Petugas</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Zoom Foto -->
    <div id="modalZoom" class="modal" onclick="closeModal('modalZoom')">
        <div style="max-width: 90vw; max-height: 90vh;">
            <img id="zoomImg" style="width: 100%; height: auto; max-height: 85vh; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.8); object-fit: contain;">
        </div>
    </div>

    <script>
        function openReassignModal(id, nama, petugasId) {
            document.getElementById('reassign_obs_id').value = id;
            document.getElementById('reassign_nama_pkb').innerHTML = '🌿 Perkebunan: ' + nama;
            if (petugasId && document.getElementById('target_petugas_id')) {
                document.getElementById('target_petugas_id').value = petugasId;
            }
            document.getElementById('modalReassign').style.display = 'flex';
        }

        function zoomPhoto(src) {
            document.getElementById('zoomImg').src = src;
            document.getElementById('modalZoom').style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
    </script>
</body>
</html>
