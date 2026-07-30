<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

require_once __DIR__ . '/../includes/database-mysql.php';

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: sig-peta.php');
    exit();
}
$daerah = $userInfo['daerah'] ?? '';

$isRestricted = ($role === 'admin_daerah') && !empty($daerah);

$pageTitle = 'Kelola Data Perkebunan';
$perkebunan_list = DatabaseMySQL::getAllPerkebunan();
$stats = DatabaseMySQL::getStatistikPerkebunan();

if ($isRestricted) {
    // Filter list
    $perkebunan_list = array_filter($perkebunan_list, function($p) use ($daerah) {
        return ($p['daerah'] ?? '') === $daerah;
    });
    $perkebunan_list = array_values($perkebunan_list);
    
    // Filter stats
    $totalLuas = 0;
    $aktifCount = 0;
    $komoditasList = [];
    foreach ($perkebunan_list as $p) {
        $totalLuas += floatval($p['luas_area']);
        if (($p['status_lahan'] ?? '') === 'aktif') {
            $aktifCount++;
        }
        if (!empty($p['jenis_komoditas'])) {
            $komoditasList[$p['jenis_komoditas']] = true;
        }
    }
    
    $stats = [
        'total_perkebunan' => count($perkebunan_list),
        'total_luas' => $totalLuas,
        'per_status' => ['aktif' => $aktifCount],
        'per_komoditas' => $komoditasList
    ];
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$selected_daerah = isset($_GET['daerah']) ? trim($_GET['daerah']) : '';

if ($search) {
    $perkebunan_list = array_filter($perkebunan_list, function($p) use ($search) {
        return stripos($p['nama_perkebunan'], $search) !== false || 
               stripos($p['jenis_komoditas'], $search) !== false;
    });
}

if ($selected_daerah && !$isRestricted) {
    $perkebunan_list = array_filter($perkebunan_list, function($p) use ($selected_daerah) {
        return ($p['daerah'] ?? '') === $selected_daerah;
    });
}

$perkebunan_list = array_values($perkebunan_list);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css" />
    
    <style>
        .admin-layout { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
        .admin-main {
            background: linear-gradient(135deg, #0d1e13 0%, #15321f 100%);
            background-attachment: fixed;
            padding: 30px;
            position: relative;
            color: #fff;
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
        .page-header h1 {
            font-size: 1.8rem; font-weight: 700; margin: 0;
            letter-spacing: -0.5px; color: #fff;
        }
        
        /* Minimal Stats Summary */
        .stats-summary {
            display: flex; gap: 20px; align-items: center;
            margin-bottom: 24px; font-size: 0.88rem; color: rgba(255,255,255,0.6);
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.06);
            padding: 10px 20px; border-radius: 99px; width: fit-content;
        }
        .stats-summary strong { color: #fff; font-weight: 700; margin-left: 4px; }
        .stats-summary .dot { color: rgba(255,255,255,0.2); }

        /* Minimal Card Table */
        .content-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        /* Search & Filter Toolbar */
        .toolbar {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex; justify-content: space-between; align-items: center;
            gap: 16px; flex-wrap: wrap;
        }
        .toolbar-form { display: flex; gap: 12px; align-items: center; flex: 1; }
        
        /* Search Wrapper and Inputs */
        .search-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            flex: 1;
            max-width: 400px;
        }
        .search-wrapper .search-icon {
            position: absolute;
            left: 16px;
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.88rem;
            pointer-events: none;
            transition: color 0.2s ease;
            z-index: 3;
        }
        
        /* High specificity to override style.css global inputs */
        input[type="text"].form-control,
        select.form-control {
            background: rgba(255, 255, 255, 0.06) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: #fff !important; 
            border-radius: 30px !important; 
            padding: 10px 16px !important;
            font-size: 0.88rem; 
            outline: none; 
            transition: all 0.3s ease;
            font-family: inherit;
        }
        .search-wrapper input[type="text"].search-input {
            padding-left: 42px !important;
            width: 100%;
        }
        input[type="text"].form-control:focus,
        select.form-control:focus {
            border-color: #8ceb7f !important;
            background: rgba(255, 255, 255, 0.1) !important;
            box-shadow: 0 0 0 3px rgba(140, 235, 127, 0.2), inset 0 1px 2px rgba(0,0,0,0.2) !important;
        }
        .search-wrapper input[type="text"].search-input:focus ~ .search-icon {
            color: #8ceb7f;
        }
        input[type="text"].form-control::placeholder { 
            color: rgba(255, 255, 255, 0.45) !important; 
        }
        
        /* Adjusting buttons in toolbar to be rounded & match the input height */
        .toolbar-form .btn {
            border-radius: 30px !important;
            padding: 9px 20px;
            font-weight: 600;
        }

        /* Buttons */
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 18px; border-radius: 8px; font-weight: 600;
            font-size: 0.88rem; cursor: pointer; border: none;
            transition: all 0.2s ease; text-decoration: none;
            font-family: inherit;
        }
        .btn-primary { background: #2f8f46; color: #fff; }
        .btn-primary:hover {
            background: #3fa658; transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(47, 143, 70, 0.25);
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

        /* Table styles */
        .table-wrap { overflow-x: auto; }
        .table-wrap::-webkit-scrollbar {
            height: 6px;
        }
        .table-wrap::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.02);
            border-radius: 3px;
        }
        .table-wrap::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 3px;
        }
        .table-wrap::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        .table { 
            width: 100%; 
            border-collapse: separate; 
            border-spacing: 0 10px; 
            text-align: left; 
        }
        .table th {
            padding: 12px 14px; font-size: 0.78rem; font-weight: 600;
            color: rgba(255,255,255,0.5); text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: none;
        }
        .table td {
            padding: 14px 14px; font-size: 0.88rem;
            color: rgba(255,255,255,0.85); vertical-align: middle;
            background: rgba(255, 255, 255, 0.02);
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            transition: all 0.2s ease;
        }
        .table td:first-child {
            border-left: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 12px 0 0 12px;
        }
        .table td:last-child {
            border-right: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 0 12px 12px 0;
        }
        .table tbody tr { transition: all 0.2s ease; }
        .table tbody tr:hover td { 
            background: rgba(255, 255, 255, 0.05); 
            border-color: rgba(140, 235, 127, 0.25);
        }

        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 0.78rem;
            font-weight: 600;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .status-badge::before {
            content: '';
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }
        .status-badge.aktif {
            background: rgba(140, 235, 127, 0.08);
            border-color: rgba(140, 235, 127, 0.3);
            color: #8ceb7f;
        }
        .status-badge.aktif::before {
            background-color: #8ceb7f;
            box-shadow: 0 0 6px #8ceb7f;
        }
        .status-badge.idle {
            background: rgba(255, 193, 7, 0.08);
            border-color: rgba(255, 193, 7, 0.3);
            color: #ffc107;
        }
        .status-badge.idle::before {
            background-color: #ffc107;
            box-shadow: 0 0 6px #ffc107;
        }
        .status-badge.rehabilitasi {
            background: rgba(255, 107, 107, 0.08);
            border-color: rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
        }
        .status-badge.rehabilitasi::before {
            background-color: #ff6b6b;
            box-shadow: 0 0 6px #ff6b6b;
        }

        /* Kepemilikan Badge */
        .kepemilikan-badge {
            display: inline-flex;
            padding: 3px 10px;
            border-radius: 6px;
            font-size: 0.76rem;
            font-weight: 600;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .kepemilikan-badge.pemerintah {
            background: rgba(100, 181, 246, 0.08);
            border-color: rgba(100, 181, 246, 0.2);
            color: #64b5f6;
        }
        .kepemilikan-badge.swasta {
            background: rgba(186, 104, 200, 0.08);
            border-color: rgba(186, 104, 200, 0.2);
            color: #ba68c8;
        }
        .kepemilikan-badge.petani {
            background: rgba(255, 167, 38, 0.08);
            border-color: rgba(255, 167, 38, 0.2);
            color: #ffa726;
        }
        .kepemilikan-badge.lainnya {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.7);
        }

        /* Actions cell & buttons */
        .actions-cell {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .action-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.03);
            color: rgba(255, 255, 255, 0.6);
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 0.82rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .action-icon-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.25);
            color: #fff;
        }
        .action-icon-btn.view:hover {
            background: rgba(140, 235, 127, 0.15);
            border-color: rgba(140, 235, 127, 0.4);
            color: #8ceb7f;
        }
        .action-icon-btn.print:hover {
            background: rgba(100, 181, 246, 0.15);
            border-color: rgba(100, 181, 246, 0.4);
            color: #64b5f6;
        }
        .action-icon-btn.edit:hover {
            background: rgba(255, 193, 7, 0.15);
            border-color: rgba(255, 193, 7, 0.4);
            color: #ffc107;
        }
        .action-icon-btn.delete:hover {
            background: rgba(255, 82, 82, 0.15);
            border-color: rgba(255, 82, 82, 0.4);
            color: #ff5252;
        }

        /* Modals style overrides */
        .modal-overlay {
            display: none; position: fixed; inset: 0; background: rgba(13,30,19,0.7);
            z-index: 10000; align-items: center; justify-content: center; padding: 20px;
            backdrop-filter: blur(8px);
        }
        .modal-overlay.open { display: flex; }
        .modal {
            background: #112618; border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px; padding: 32px; width: 100%; max-width: 440px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3); color: #fff; position: relative;
        }
        .modal h2 { font-size: 1.25rem; font-weight: 600; margin-bottom: 16px; color: #fff; display: flex; align-items: center; gap: 8px; }
        .modal-close { position: absolute; top: 20px; right: 20px; background: none; border: none; color: rgba(255,255,255,0.4); font-size: 1.2rem; cursor: pointer; }
        .modal-close:hover { color: #fff; }
        .modal-body { color: rgba(255,255,255,0.75); font-size: 0.9rem; line-height: 1.5; margin-bottom: 24px; }
        .modal-actions { display: flex; gap: 12px; justify-content: flex-end; }

        .empty-state {
            padding: 40px 20px; text-align: center; color: rgba(255,255,255,.4);
        }
        .empty-state h3 { font-size: 1.1rem; font-weight: 600; color: #fff; margin-bottom: 8px; }
        .empty-state p { font-size: 0.9rem; color: rgba(255,255,255,0.5); margin: 0 0 16px 0; }

        @media (max-width: 768px) {
            .admin-layout { grid-template-columns: 1fr; }
            .admin-main::before { left: 0; }
            .toolbar { flex-direction: column; align-items: stretch; }
            .toolbar-form { flex-direction: column; align-items: stretch; }
            .search-input { min-width: 0; }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

        <!-- Main Content -->
        <div class="admin-main">
            <div class="page-header">
                <div>
                    <h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                </div>
                <div style="display: flex; gap: 12px;">
                    <a href="perkebunan-form.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Perkebunan
                    </a>
                    <a href="sig-peta.php" class="btn btn-secondary">Lihat Peta</a>
                    <a href="kelola.php" class="btn btn-outline">Kembali</a>
                </div>
            </div>

            <!-- Stats Summary -->
            <div class="stats-summary">
                <span>Total Perkebunan: <strong><?php echo $stats['total_perkebunan']; ?></strong></span>
                <span class="dot">·</span>
                <span>Total Luas: <strong><?php echo number_format($stats['total_luas'], 0); ?> Hektar</strong></span>
                <span class="dot">·</span>
                <span>Status Aktif: <strong><?php echo $stats['per_status']['aktif'] ?? 0; ?></strong></span>
                <span class="dot">·</span>
                <span>Komoditas: <strong><?php echo count($stats['per_komoditas']); ?></strong></span>
            </div>

            <!-- Data Table Card -->
            <div class="content-card">
                <!-- Toolbar -->
                <div class="toolbar">
                    <form method="GET" class="toolbar-form">
                        <div class="search-wrapper">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" class="form-control search-input" placeholder="Cari perkebunan..." value="<?php echo htmlspecialchars($search); ?>" />
                        </div>
                        <?php if (!$isRestricted): ?>
                        <select name="daerah" class="form-control" style="cursor: pointer; min-width: 180px;">
                            <option value="" style="background: #112618; color: #fff;">Semua Daerah</option>
                            <?php
                            $daerah_options = [
                                'Manado', 'Bitung', 'Tomohon', 'Minahasa', 'Minahasa Utara', 'Minahasa Tenggara', 'Minahasa Selatan',
                                'Kepulauan Sangihe', 'Kepulauan Talaud', 'Bolaang Mongondow', 'Bolaang Mongondow Selatan', 'Bolaang Mongondow Timur'
                            ];
                            foreach ($daerah_options as $opt) {
                                $selected = ($opt === $selected_daerah) ? 'selected' : '';
                                echo "<option value=\"" . htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') . "\" $selected style=\"background: #112618; color: #fff;\">" . htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') . "</option>";
                            }
                            ?>
                        </select>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-magnifying-glass"></i> Cari</button>
                        <?php if ($search || $selected_daerah): ?>
                        <a href="perkebunan-manage.php" class="btn btn-outline btn-sm"><i class="fas fa-rotate-left"></i> Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Table Wrap -->
                <div class="table-wrap">
                    <?php if (empty($perkebunan_list)): ?>
                        <div class="empty-state">
                            <h3>Belum ada data perkebunan</h3>
                            <p>Mulai tambahkan data perkebunan untuk memulai monitoring.</p>
                            <a href="perkebunan-form.php" class="btn btn-primary">+ Tambah Perkebunan</a>
                        </div>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nama Perkebunan</th>
                                    <th>Daerah</th>
                                    <th>Komoditas</th>
                                    <th style="text-align: right;">Luas</th>
                                    <th>Status</th>
                                    <th>Kepemilikan</th>
                                    <th>Pemilik</th>
                                    <th style="text-align: right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($perkebunan_list as $p): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <i class="fas fa-seedling" style="color: #8ceb7f; font-size: 0.88rem; flex-shrink: 0;"></i>
                                            <strong style="color: #fff;"><?php echo htmlspecialchars($p['nama_perkebunan']); ?></strong>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($p['daerah'] ?? '-'); ?></td>
                                    <td>
                                        <span style="display: inline-flex; align-items: center; gap: 6px; color: rgba(255,255,255,0.9);">
                                            <i class="fas fa-leaf" style="color: rgba(140,235,127,0.4); font-size: 0.75rem;"></i>
                                            <?php echo htmlspecialchars($p['jenis_komoditas']); ?>
                                        </span>
                                    </td>
                                    <td style="text-align: right; font-weight: 600; color: #fff;">
                                        <?php echo number_format($p['luas_area'], 2); ?> <span style="font-size: 0.72rem; color: rgba(255,255,255,0.45); font-weight: 500;">ha</span>
                                    </td>
                                    <td>
                                        <?php 
                                            $st = strtolower($p['status_lahan'] ?? 'aktif');
                                            $stClass = $st === 'aktif' ? 'aktif' : ($st === 'idle' ? 'idle' : 'rehabilitasi');
                                        ?>
                                        <span class="status-badge <?php echo $stClass; ?>">
                                            <?php echo ucfirst($p['status_lahan']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                            $kp = strtolower($p['kepemilikan'] ?? 'swasta');
                                            $kpClass = in_array($kp, ['pemerintah', 'swasta', 'petani']) ? $kp : 'lainnya';
                                        ?>
                                        <span class="kepemilikan-badge <?php echo $kpClass; ?>">
                                            <?php echo ucfirst($p['kepemilikan']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="opacity: 0.95; display: inline-flex; align-items: center; gap: 6px;">
                                            <i class="fas fa-user" style="font-size: 0.72rem; color: rgba(255,255,255,0.3);"></i>
                                            <?php echo htmlspecialchars($p['pemilik_nama'] ?? '-'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="actions-cell" style="justify-content: flex-end;">
                                            <button class="action-icon-btn view" onclick="viewDetail(<?php echo $p['id']; ?>)" title="Lihat Peta">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <a href="../cetak-profil.php?id=<?php echo $p['id']; ?>" target="_blank" class="action-icon-btn print" title="Cetak Profil">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <a href="perkebunan-form.php?id=<?php echo $p['id']; ?>" class="action-icon-btn edit" title="Edit Data">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button class="action-icon-btn delete" onclick="deleteConfirm(<?php echo $p['id']; ?>)" title="Hapus Data">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal-overlay">
        <div class="modal">
            <button class="modal-close" onclick="deleteCancel()">✕</button>
            <h2>Hapus Perkebunan?</h2>
            <div class="modal-body">
                Apakah Anda yakin ingin menghapus data perkebunan ini? Tindakan ini tidak dapat dibatalkan.
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="deleteCancel()">Batal</button>
                <button class="btn btn-primary" style="background:#ff6b6b; color:#fff;" onclick="deleteConfirmed()">Hapus</button>
            </div>
        </div>
    </div>

    <script>
        let deleteId = null;

        function viewDetail(id) {
            window.location.href = 'sig-peta.php?perkebunan_id=' + id;
        }

        function deleteConfirm(id) {
            deleteId = id;
            document.getElementById('deleteModal').classList.add('open');
        }

        function deleteCancel() {
            deleteId = null;
            document.getElementById('deleteModal').classList.remove('open');
        }

        function deleteConfirmed() {
            if (deleteId) {
                fetch('sig-handler.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'action=delete_perkebunan&id=' + deleteId
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        alert('Data berhasil dihapus');
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Gagal menghapus data'));
                    }
                });
            }
        }
    </script>
</body>
</html>
