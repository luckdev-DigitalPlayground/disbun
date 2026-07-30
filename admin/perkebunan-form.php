<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

require_once __DIR__ . '/../includes/database-mysql.php';

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: petugas-dashboard.php');
    exit();
}
$daerah = $userInfo['daerah'] ?? '';
$isRestricted = ($role === 'admin_daerah') && !empty($daerah);

// Load daftar petugas untuk assignment
$petugas_list = [];
try { $petugas_list = DatabaseMySQL::getPetugasUsers(); } catch(Exception $e) { $petugas_list = []; }

$pageTitle = 'Tambah/Edit Perkebunan';
$perkebunan_id = isset($_GET['id']) ? intval($_GET['id']) : null;
$perkebunan = null;
$koordinat_list = [];
$polygon = null;

if ($perkebunan_id) {
    $perkebunan = DatabaseMySQL::getPerkebunanById($perkebunan_id);
    if (!$perkebunan) {
        die('Perkebunan tidak ditemukan');
    }
    if ($isRestricted && ($perkebunan['daerah'] ?? '') !== $daerah) {
        die('Anda tidak memiliki izin untuk mengedit perkebunan di daerah lain.');
    }
    $koordinat_list = DatabaseMySQL::getKoordinatPerkebunan($perkebunan_id);
    $polygon = DatabaseMySQL::getPolygonByPerkebunan($perkebunan_id);
    $pageTitle = 'Edit Perkebunan: ' . $perkebunan['nama_perkebunan'];
}

$message = '';
$message_type = '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> — Disbun Sulut</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet-draw/1.0.4/leaflet.draw.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css" />

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: 'Outfit', sans-serif; background: #0d1e13; color: #fff; }

        /* ─── Layout ─── */
        .page-layout { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }

        /* ─── Main area ─── */
        .page-main {
            background: linear-gradient(135deg, #0d1e13 0%, #15321f 100%);
            background-attachment: fixed;
            padding: 32px 40px 120px;
            position: relative; overflow-y: auto;
        }
        .page-main::before {
            content: ''; position: fixed; top: 0; left: 240px; right: 0; bottom: 0;
            background: radial-gradient(circle at 80% 10%, rgba(79,195,98,0.04) 0%, transparent 55%);
            pointer-events: none; z-index: 0;
        }
        .page-main > * { position: relative; z-index: 1; }

        /* ─── Breadcrumb ─── */
        .breadcrumb {
            display: flex; align-items: center; gap: 8px;
            font-size: 0.82rem; color: rgba(255,255,255,0.4);
            margin-bottom: 20px;
        }
        .breadcrumb a { color: rgba(255,255,255,0.5); text-decoration: none; transition: color 0.2s; }
        .breadcrumb a:hover { color: #8ceb7f; }
        .breadcrumb i { font-size: 0.7rem; }

        /* ─── Page Title ─── */
        .page-title-row {
            display: flex; align-items: center; gap: 16px;
            margin-bottom: 32px; flex-wrap: wrap;
        }
        .page-title-icon {
            width: 48px; height: 48px; border-radius: 12px;
            background: rgba(90,184,108,0.15); border: 1px solid rgba(90,184,108,0.25);
            display: flex; align-items: center; justify-content: center;
            color: #8ceb7f; font-size: 1.2rem; flex-shrink: 0;
        }
        .page-title h1 { font-size: 1.6rem; font-weight: 700; margin: 0 0 4px; letter-spacing: -0.5px; }
        .page-title p { font-size: 0.85rem; color: rgba(255,255,255,0.45); margin: 0; }

        /* ─── Step Progress ─── */
        .step-progress {
            display: flex; align-items: center; gap: 0;
            margin-bottom: 32px; background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07); border-radius: 14px;
            padding: 6px; overflow: hidden;
        }
        .step-item {
            flex: 1; display: flex; align-items: center; gap: 10px;
            padding: 12px 16px; border-radius: 10px; cursor: pointer;
            transition: all 0.25s ease; position: relative;
        }
        .step-item.active { background: rgba(90,184,108,0.12); }
        .step-item.done { background: rgba(90,184,108,0.06); cursor: pointer; }
        .step-item:not(.active):not(.done) { opacity: 0.45; cursor: default; }
        .step-num {
            width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
            border: 1px solid rgba(255,255,255,0.15);
            display: flex; align-items: center; justify-content: center;
            font-size: 0.78rem; font-weight: 700; transition: all 0.25s;
        }
        .step-item.active .step-num { background: #2f8f46; border-color: #2f8f46; color: #fff; }
        .step-item.done .step-num { background: rgba(140,235,127,0.15); border-color: #8ceb7f; color: #8ceb7f; }
        .step-label { font-size: 0.85rem; font-weight: 600; }
        .step-sub { font-size: 0.72rem; color: rgba(255,255,255,0.4); display: block; }
        .step-divider { width: 1px; height: 36px; background: rgba(255,255,255,0.08); flex-shrink: 0; }

        /* ─── Form Card ─── */
        .form-card {
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .form-card-header {
            padding: 20px 28px; border-bottom: 1px solid rgba(255,255,255,0.07);
            display: flex; align-items: center; gap: 10px;
        }
        .form-card-header i { color: #8ceb7f; }
        .form-card-header h2 { font-size: 1rem; font-weight: 600; margin: 0; }
        .form-card-body { padding: 28px; }

        /* ─── Field styles ─── */
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-grid .span2 { grid-column: 1 / -1; }
        .field { display: flex; flex-direction: column; gap: 6px; }
        .field label {
            font-size: 0.75rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.6px; color: rgba(255,255,255,0.45);
        }
        .field label .req { color: #ff6b6b; margin-left: 2px; }
        .field input, .field select, .field textarea {
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
            color: #fff; border-radius: 10px; padding: 11px 14px;
            font-size: 0.9rem; font-family: inherit; outline: none;
            transition: all 0.2s ease; width: 100%;
        }
        .field input::placeholder { color: rgba(255,255,255,0.25); }
        .field input:focus, .field select:focus, .field textarea:focus {
            border-color: #5ab86c; background: rgba(255,255,255,0.08);
            box-shadow: 0 0 0 3px rgba(90,184,108,0.12);
        }
        .field select option { background: #112618; color: #fff; }
        .field textarea { resize: vertical; min-height: 100px; }
        .field .hint { font-size: 0.75rem; color: rgba(255,255,255,0.3); margin-top: 2px; }

        /* ─── Section separator ─── */
        .section-divider {
            display: flex; align-items: center; gap: 12px;
            margin: 28px 0 20px;
        }
        .section-divider span {
            font-size: 0.7rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; color: rgba(255,255,255,0.3); white-space: nowrap;
        }
        .section-divider::before, .section-divider::after {
            content: ''; flex: 1; height: 1px; background: rgba(255,255,255,0.07);
        }

        /* ─── Map Section ─── */
        .map-wrapper {
            border-radius: 12px; overflow: hidden;
            border: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        #mapDigitalis {
            height: 500px; width: 100%;
            background: #1a2e1e;
        }

        /* ─── Map Tool Bar ─── */
        .map-toolbar {
            display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
            padding: 16px 20px; background: rgba(255,255,255,0.03);
            border-top: 1px solid rgba(255,255,255,0.07);
        }
        .map-search-wrap {
            flex: 1; min-width: 220px; position: relative;
        }
        .map-search-wrap input {
            width: 100%; padding: 9px 14px 9px 36px;
            background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12);
            color: #fff; border-radius: 8px; font-size: 0.88rem; font-family: inherit;
            outline: none; transition: all 0.2s;
        }
        .map-search-wrap input::placeholder { color: rgba(255,255,255,0.3); }
        .map-search-wrap input:focus { border-color: #5ab86c; background: rgba(255,255,255,0.09); }
        .map-search-wrap .search-icon {
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
            color: rgba(255,255,255,0.35); font-size: 0.85rem; pointer-events: none;
        }
        .suggestions-box {
            position: absolute; top: calc(100% + 6px); left: 0; right: 0;
            background: #112618; border: 1px solid rgba(255,255,255,0.12);
            border-radius: 10px; max-height: 260px; overflow-y: auto;
            z-index: 1002; box-shadow: 0 8px 24px rgba(0,0,0,0.4);
            display: none;
        }
        .suggestion-item {
            padding: 12px 14px; cursor: pointer; border-bottom: 1px solid rgba(255,255,255,0.05);
            transition: background 0.15s;
        }
        .suggestion-item:last-child { border-bottom: none; }
        .suggestion-item:hover { background: rgba(255,255,255,0.05); }
        .suggestion-name { font-size: 0.88rem; font-weight: 600; color: #fff; margin-bottom: 2px; }
        .suggestion-addr { font-size: 0.76rem; color: rgba(255,255,255,0.4); }

        .tool-btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 9px 16px; border-radius: 8px; font-size: 0.85rem;
            font-weight: 600; cursor: pointer; border: none;
            font-family: inherit; transition: all 0.2s ease; white-space: nowrap;
        }
        .tool-btn-primary { background: #2f8f46; color: #fff; }
        .tool-btn-primary:hover { background: #3fa658; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(47,143,70,0.3); }
        .tool-btn-ghost {
            background: rgba(255,255,255,0.06); color: rgba(255,255,255,0.8);
            border: 1px solid rgba(255,255,255,0.12);
        }
        .tool-btn-ghost:hover { background: rgba(255,255,255,0.1); color: #fff; }
        .tool-btn-danger {
            background: rgba(255,82,82,0.12); color: #ff6b6b;
            border: 1px solid rgba(255,82,82,0.2);
        }
        .tool-btn-danger:hover { background: rgba(255,82,82,0.2); }

        /* ─── Coordinate Display ─── */
        .coord-info-bar {
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            padding: 14px 20px; background: rgba(255,255,255,0.03);
            border-top: 1px solid rgba(255,255,255,0.06);
        }
        .coord-pill {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 14px; border-radius: 99px;
            background: rgba(140,235,127,0.08); border: 1px solid rgba(140,235,127,0.2);
            font-size: 0.82rem; font-family: 'Courier New', monospace;
            color: #8ceb7f; transition: all 0.3s ease;
        }
        .coord-pill.empty { background: rgba(255,255,255,0.04); border-color: rgba(255,255,255,0.1); color: rgba(255,255,255,0.3); font-family: inherit; }
        .coord-pill i { font-size: 0.75rem; }
        .coord-addr {
            font-size: 0.8rem; color: rgba(255,255,255,0.45);
            flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }

        /* ─── Manual placement panel ─── */
        .placement-panel {
            background: rgba(90,184,108,0.06); border: 1px solid rgba(90,184,108,0.2);
            border-radius: 10px; padding: 16px 20px; margin-top: 16px;
            display: none; animation: fadeIn 0.2s ease;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }
        .placement-panel-header {
            font-size: 0.75rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.6px; color: #8ceb7f; margin-bottom: 14px;
            display: flex; align-items: center; gap: 6px;
        }
        .placement-coords {
            display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;
        }
        .placement-coord-item { background: rgba(255,255,255,0.04); border-radius: 8px; padding: 10px 12px; }
        .placement-coord-item .pcl { font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: rgba(255,255,255,0.35); margin-bottom: 4px; }
        .placement-coord-item .pcv { font-family: 'Courier New', monospace; font-size: 0.9rem; font-weight: 600; color: #8ceb7f; }
        .placement-addr-box {
            background: rgba(255,255,255,0.04); border-radius: 8px; padding: 10px 12px;
            font-size: 0.8rem; color: rgba(255,255,255,0.55); margin-bottom: 14px;
            min-height: 38px; line-height: 1.5;
        }
        .placement-actions { display: flex; gap: 8px; }

        /* ─── Nav Buttons ─── */
        .step-nav {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 28px; padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.07);
        }

        /* ─── Sticky Bottom Bar ─── */
        .sticky-bar {
            position: fixed; bottom: 0; left: 240px; right: 0;
            background: rgba(13,30,19,0.92); backdrop-filter: blur(12px);
            border-top: 1px solid rgba(255,255,255,0.08);
            padding: 14px 40px; display: flex;
            justify-content: space-between; align-items: center;
            z-index: 100;
        }
        .sticky-bar-info { font-size: 0.82rem; color: rgba(255,255,255,0.35); }
        .sticky-bar-info strong { color: rgba(255,255,255,0.7); }
        .sticky-bar-actions { display: flex; gap: 12px; align-items: center; }

        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 22px; border-radius: 10px; font-size: 0.9rem;
            font-weight: 600; cursor: pointer; border: none; font-family: inherit;
            transition: all 0.2s ease; text-decoration: none;
        }
        .btn-primary { background: #2f8f46; color: #fff; }
        .btn-primary:hover { background: #3fa658; transform: translateY(-1px); box-shadow: 0 6px 18px rgba(47,143,70,0.3); }
        .btn-outline { background: transparent; border: 1px solid rgba(255,255,255,0.2); color: rgba(255,255,255,0.7); }
        .btn-outline:hover { background: rgba(255,255,255,0.07); color: #fff; }

        /* ─── Mode Indicator Toast ─── */
        #modeIndicator {
            position: fixed; top: 20px; right: 20px;
            background: rgba(13,30,19,0.9); border: 1px solid rgba(90,184,108,0.4);
            backdrop-filter: blur(10px);
            color: #8ceb7f; padding: 12px 18px; border-radius: 10px;
            font-size: 0.85rem; font-weight: 600; display: none; z-index: 1001;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn { from { transform: translateX(400px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(400px); opacity: 0; } }
        #modeIndicator.hide { animation: slideOut 0.3s ease forwards; }

        /* ─── Notification Toast ─── */
        .notification-toast {
            position: fixed; bottom: 80px; left: 50%; transform: translateX(-50%);
            background: rgba(13,30,19,0.95); border: 1px solid rgba(140,235,127,0.25);
            backdrop-filter: blur(12px);
            color: #fff; padding: 12px 20px; border-radius: 10px;
            font-size: 0.88rem; z-index: 1002;
            box-shadow: 0 6px 24px rgba(0,0,0,0.4);
            animation: toastIn 0.3s ease; white-space: nowrap;
        }
        @keyframes toastIn { from { opacity: 0; transform: translateX(-50%) translateY(10px); } to { opacity: 1; transform: translateX(-50%) translateY(0); } }

        /* ─── Message ─── */
        .message {
            padding: 12px 18px; border-radius: 10px; margin-bottom: 20px;
            font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px;
        }
        .message.success { background: rgba(79,195,98,0.12); border: 1px solid rgba(79,195,98,0.3); color: #4fc362; }
        .message.error { background: rgba(255,82,82,0.12); border: 1px solid rgba(255,82,82,0.25); color: #ff6b6b; }

        /* ─── Step panels ─── */
        .step-panel { display: none !important; }
        .step-panel.active { display: block !important; animation: fadeIn 0.2s ease; }

        /* ─── Responsive ─── */
        @media (max-width: 900px) {
            .page-layout { grid-template-columns: 1fr; }
            .page-main { padding: 20px 20px 120px; }
            .page-main::before { left: 0; }
            .sticky-bar { left: 0; padding: 14px 20px; }
            .form-grid { grid-template-columns: 1fr; }
            .form-grid .span2 { grid-column: 1; }
            .placement-coords { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .step-progress { flex-direction: column; align-items: stretch; }
            .step-divider { display: none; }
            #mapDigitalis { height: 340px; }
        }
    </style>
</head>
<body>
    <div class="page-layout">
        <!-- Sidebar -->
        <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

        <!-- Main -->
        <div class="page-main">
            <!-- Mode Indicator -->
            <div id="modeIndicator">
                <i class="fas fa-crosshairs"></i> Mode pemilihan aktif — klik peta untuk menempatkan pin
            </div>

            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="dashboard.php"><i class="fas fa-home"></i></a>
                <i class="fas fa-chevron-right"></i>
                <a href="perkebunan-manage.php">Data Perkebunan</a>
                <i class="fas fa-chevron-right"></i>
                <span><?php echo $perkebunan_id ? 'Edit' : 'Tambah'; ?> Perkebunan</span>
            </div>

            <!-- Page Title -->
            <div class="page-title-row">
                <div class="page-title-icon"><i class="fas fa-seedling"></i></div>
                <div class="page-title">
                    <h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p><?php echo $perkebunan_id ? 'Perbarui data dan lokasi perkebunan' : 'Isi data perkebunan baru untuk didaftarkan ke sistem'; ?></p>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <!-- Step Progress -->
            <div class="step-progress" id="stepProgress">
                <div class="step-item active" id="step-tab-1" onclick="goToStep(1)">
                    <div class="step-num">1</div>
                    <div>
                        <div class="step-label">Informasi Dasar</div>
                        <span class="step-sub">Nama, komoditas, status</span>
                    </div>
                </div>
                <div class="step-divider"></div>
                <div class="step-item" id="step-tab-2" onclick="goToStep(2)">
                    <div class="step-num">2</div>
                    <div>
                        <div class="step-label">Pemilik / Pengelola</div>
                        <span class="step-sub">Nama, kontak, email</span>
                    </div>
                </div>
                <div class="step-divider"></div>
                <div class="step-item" id="step-tab-3" onclick="goToStep(3)">
                    <div class="step-num">3</div>
                    <div>
                        <div class="step-label">Lokasi &amp; Peta</div>
                        <span class="step-sub">Titik koordinat SIG</span>
                    </div>
                </div>
                <div class="step-divider"></div>
                <div class="step-item" id="step-tab-4" onclick="goToStep(4)">
                    <div class="step-num">4</div>
                    <div>
                        <div class="step-label">Kendala &amp; Petugas</div>
                        <span class="step-sub">Laporan &amp; penugasan</span>
                    </div>
                </div>
            </div>

            <!-- ====== FORM ====== -->
            <!-- Error alert box (shown on submit failure) -->
            <div id="formErrorBox" style="display:none;margin-bottom:16px;" class="message error">
                <i class="fas fa-exclamation-triangle"></i>
                <span id="formErrorText"></span>
            </div>

            <form id="mainForm" enctype="multipart/form-data" novalidate>
                <?php if ($perkebunan_id): ?>
                <input type="hidden" name="id" value="<?php echo $perkebunan_id; ?>" />
                <?php endif; ?>
                <input type="hidden" id="coordinatesJSON" name="coordinates_json" />
                <input type="hidden" id="polygonJSON" name="polygon_json" />

                <!-- ══════ STEP 1: Informasi Dasar ══════ -->
                <div class="step-panel active" id="panel-1">
                    <div class="form-card">
                        <div class="form-card-header">
                            <i class="fas fa-info-circle"></i>
                            <h2>Informasi Dasar Perkebunan</h2>
                        </div>
                        <div class="form-card-body">
                            <div class="form-grid">
                                <div class="field span2">
                                    <label>Nama Perkebunan <span class="req">*</span></label>
                                    <input type="text" name="nama_perkebunan" required
                                           placeholder="Contoh: Perkebunan Kakao Maju Bersama"
                                           value="<?php echo $perkebunan ? htmlspecialchars($perkebunan['nama_perkebunan']) : ''; ?>" />
                                </div>

                                <div class="field">
                                    <label>Daerah <span class="req">*</span></label>
                                    <?php if ($isRestricted): ?>
                                        <select name="daerah_disabled" disabled required>
                                            <option value="<?php echo htmlspecialchars($daerah); ?>" selected><?php echo htmlspecialchars($daerah); ?></option>
                                        </select>
                                        <input type="hidden" name="daerah" value="<?php echo htmlspecialchars($daerah); ?>" />
                                    <?php else: ?>
                                        <select name="daerah" required>
                                            <option value="">— Pilih Daerah —</option>
                                            <?php
                                            $daerahOptions = ['Manado','Bitung','Tomohon','Minahasa','Minahasa Utara','Minahasa Tenggara','Minahasa Selatan','Kepulauan Sangihe','Kepulauan Talaud','Bolaang Mongondow','Bolaang Mongondow Selatan','Bolaang Mongondow Timur'];
                                            foreach ($daerahOptions as $opt):
                                                $sel = ($perkebunan && $perkebunan['daerah'] === $opt) ? 'selected' : '';
                                            ?>
                                            <option value="<?php echo $opt; ?>" <?php echo $sel; ?>><?php echo $opt; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                </div>

                                <div class="field">
                                    <label>Jenis Komoditas <span class="req">*</span></label>
                                    <select name="jenis_komoditas" required>
                                        <option value="">— Pilih Komoditas —</option>
                                        <?php
                                        $komoditasOptions = ['Kelapa Sawit','Karet','Kakao','Kelapa Dalam','Cengkeh','Pala','Lainnya'];
                                        foreach ($komoditasOptions as $opt):
                                            $sel = ($perkebunan && $perkebunan['jenis_komoditas'] === $opt) ? 'selected' : '';
                                        ?>
                                        <option value="<?php echo $opt; ?>" <?php echo $sel; ?>><?php echo $opt; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field">
                                    <label>Luas Area (Hektar) <span class="req">*</span></label>
                                    <input type="number" name="luas_area" required step="0.01" min="0"
                                           placeholder="0.00"
                                           value="<?php echo $perkebunan ? htmlspecialchars($perkebunan['luas_area']) : ''; ?>" />
                                    <span class="hint">Gunakan titik (.) sebagai pemisah desimal</span>
                                </div>

                                <div class="field">
                                    <label>Status Lahan <span class="req">*</span></label>
                                    <select name="status_lahan" required>
                                        <option value="aktif" <?php echo ($perkebunan && $perkebunan['status_lahan'] === 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                                        <option value="idle" <?php echo ($perkebunan && $perkebunan['status_lahan'] === 'idle') ? 'selected' : ''; ?>>Idle</option>
                                        <option value="rehabilitasi" <?php echo ($perkebunan && $perkebunan['status_lahan'] === 'rehabilitasi') ? 'selected' : ''; ?>>Rehabilitasi</option>
                                    </select>
                                </div>

                                <div class="field">
                                    <label>Kepemilikan <span class="req">*</span></label>
                                    <select name="kepemilikan" required>
                                        <option value="pemerintah" <?php echo ($perkebunan && $perkebunan['kepemilikan'] === 'pemerintah') ? 'selected' : ''; ?>>Pemerintah</option>
                                        <option value="swasta" <?php echo ($perkebunan && $perkebunan['kepemilikan'] === 'swasta') ? 'selected' : ''; ?>>Swasta</option>
                                        <option value="petani" <?php echo ($perkebunan && $perkebunan['kepemilikan'] === 'petani') ? 'selected' : ''; ?>>Petani</option>
                                    </select>
                                </div>

                                <div class="field">
                                    <label>Tahun Tanam</label>
                                    <input type="number" name="tahun_tanam" min="1900" max="2100"
                                           placeholder="Contoh: 2015"
                                           value="<?php echo $perkebunan ? htmlspecialchars($perkebunan['tahun_tanam']) : ''; ?>" />
                                </div>

                                <div class="field">
                                    <label>Varietas Tanaman</label>
                                    <input type="text" name="varietas"
                                           placeholder="Contoh: Lindak, Bulk, Hibrida"
                                           value="<?php echo $perkebunan ? htmlspecialchars($perkebunan['varietas']) : ''; ?>" />
                                </div>

                                <div class="field span2">
                                    <label>Deskripsi</label>
                                    <textarea name="deskripsi" placeholder="Keterangan tambahan mengenai perkebunan ini..."><?php echo $perkebunan ? htmlspecialchars($perkebunan['deskripsi']) : ''; ?></textarea>
                                </div>
                            </div>

                            <div class="step-nav">
                                <a href="perkebunan-manage.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Kembali</a>
                                <button type="button" class="btn btn-primary" onclick="goToStep(2)">Selanjutnya <i class="fas fa-arrow-right"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ══════ STEP 2: Informasi Pemilik ══════ -->
                <div class="step-panel" id="panel-2">
                    <div class="form-card">
                        <div class="form-card-header">
                            <i class="fas fa-user-circle"></i>
                            <h2>Informasi Pemilik / Pengelola</h2>
                        </div>
                        <div class="form-card-body">
                            <div class="form-grid">
                                <div class="field">
                                    <label>Nama Pemilik</label>
                                    <input type="text" name="pemilik_nama"
                                           placeholder="Nama lengkap pemilik atau pengelola"
                                           value="<?php echo $perkebunan ? htmlspecialchars($perkebunan['pemilik_nama']) : ''; ?>" />
                                </div>

                                <div class="field">
                                    <label>Nomor Kontak</label>
                                    <input type="tel" name="pemilik_kontak"
                                           placeholder="+62812345678"
                                           value="<?php echo $perkebunan ? htmlspecialchars($perkebunan['pemilik_kontak']) : ''; ?>" />
                                    <span class="hint">Format: +62xxxxxxxxxx</span>
                                </div>

                                <div class="field span2">
                                    <label>Alamat Email</label>
                                    <input type="email" name="pemilik_email"
                                           placeholder="contoh@email.com"
                                           value="<?php echo $perkebunan ? htmlspecialchars($perkebunan['pemilik_email']) : ''; ?>" />
                                </div>
                            </div>

                            <div class="step-nav">
                                <button type="button" class="btn btn-outline" onclick="goToStep(1)"><i class="fas fa-arrow-left"></i> Kembali</button>
                                <button type="button" class="btn btn-primary" onclick="goToStep(3)">Selanjutnya: Lokasi <i class="fas fa-arrow-right"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ══════ STEP 3: Koordinat & Peta ══════ -->
                <div class="step-panel" id="panel-3">
                    <div class="form-card">
                        <div class="form-card-header">
                            <i class="fas fa-map-location-dot"></i>
                            <h2>Lokasi &amp; Koordinat Geografis (SIG)</h2>
                        </div>
                        <div class="form-card-body">

                            <!-- Map -->
                            <div class="map-wrapper">
                                <div id="mapDigitalis"></div>

                                <!-- Tool Bar -->
                                <div class="map-toolbar">
                                    <div class="map-search-wrap">
                                        <i class="fas fa-search search-icon"></i>
                                        <input type="text" id="addressSearch" placeholder="Cari nama tempat atau alamat..." />
                                        <div class="suggestions-box" id="addressSuggestions"></div>
                                    </div>
                                    <button type="button" class="tool-btn tool-btn-primary" onclick="startManualPlacement()">
                                        <i class="fas fa-map-marker-alt"></i> Pilih di Peta
                                    </button>
                                    <button type="button" class="tool-btn tool-btn-ghost" onclick="getGPSCoordinates()">
                                        <i class="fas fa-location-crosshairs"></i> Gunakan GPS
                                    </button>
                                    <button type="button" class="tool-btn tool-btn-danger" onclick="clearCoordinate()">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </div>

                                <!-- Coordinate Display Bar -->
                                <div class="coord-info-bar">
                                    <div id="coordPill" class="coord-pill empty">
                                        <i class="fas fa-map-pin"></i>
                                        <span id="coordPillText">Belum ada lokasi dipilih</span>
                                    </div>
                                    <div id="coordAddr" class="coord-addr">
                                        <?php if (!empty($koordinat_list)): ?>
                                            <?php echo htmlspecialchars($koordinat_list[0]['address'] ?? ''); ?>
                                        <?php else: ?>
                                            Pilih titik koordinat menggunakan alat di atas
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Manual placement panel -->
                            <div class="placement-panel" id="manualPlacementMode">
                                <div class="placement-panel-header">
                                    <i class="fas fa-crosshairs"></i>
                                    Mode Pemilihan Aktif — Geser peta atau klik untuk menempatkan pin
                                </div>
                                <div class="placement-coords">
                                    <div class="placement-coord-item">
                                        <div class="pcl">Latitude</div>
                                        <div class="pcv" id="liveLatDisplay">—</div>
                                    </div>
                                    <div class="placement-coord-item">
                                        <div class="pcl">Longitude</div>
                                        <div class="pcv" id="liveLonDisplay">—</div>
                                    </div>
                                </div>
                                <div class="placement-addr-box" id="liveAddressDisplay">Menunggu lokasi...</div>
                                <div class="placement-actions">
                                    <button type="button" class="tool-btn tool-btn-primary" onclick="confirmManualPlacement()">
                                        <i class="fas fa-check"></i> Konfirmasi Lokasi
                                    </button>
                                    <button type="button" class="tool-btn tool-btn-ghost" onclick="cancelManualPlacement()">
                                        <i class="fas fa-times"></i> Batal
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="step-nav">
                        <button type="button" class="btn btn-outline" onclick="goToStep(2)"><i class="fas fa-arrow-left"></i> Kembali</button>
                        <button type="button" class="btn btn-primary" onclick="goToStep(4)">Kendala &amp; Petugas <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

            </form><!-- end form -->

            <!-- ══════ STEP 4: Kendala & Penugasan Petugas (di luar form utama) ══════ -->
            <div class="step-panel" id="panel-4">
                <div class="form-card" style="border-color: rgba(255,152,0,0.2);">
                    <div class="form-card-header" style="background: rgba(255,152,0,0.06); border-bottom-color: rgba(255,152,0,0.15);">
                        <i class="fas fa-exclamation-triangle" style="color:#ff9800;"></i>
                        <h2>Laporan Kendala &amp; Penugasan Petugas <span style="font-size:0.75rem; font-weight:400; color:rgba(255,255,255,0.4); margin-left:8px;">(Opsional — isi jika ada masalah di perkebunan ini)</span></h2>
                    </div>
                    <div class="form-card-body">
                        <!-- Info box -->
                        <div style="background: rgba(255,152,0,0.07); border: 1px solid rgba(255,152,0,0.2); border-radius: 10px; padding: 14px 16px; margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-start;">
                            <i class="fas fa-info-circle" style="color:#ff9800; margin-top:2px;"></i>
                            <div style="font-size:0.85rem; color:rgba(255,255,255,0.7); line-height:1.6;">
                                Gunakan form ini untuk <strong style="color:#fff;">melaporkan kendala</strong> yang ditemukan di perkebunan ini dan menugaskan petugas lapangan untuk menanganinya. Laporan akan langsung muncul di dashboard petugas yang dipilih.
                            </div>
                        </div>

                        <div id="kendalaSuccessMsg" style="display:none; background:rgba(79,195,98,0.12); border:1px solid rgba(79,195,98,0.3); color:#4fc362; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-weight:600;"></div>
                        <div id="kendalaErrorMsg" style="display:none; background:rgba(255,82,82,0.12); border:1px solid rgba(255,82,82,0.25); color:#ff6b6b; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-weight:600;"></div>

                        <form id="kendalaForm" onsubmit="submitKendala(event)">
                            <input type="hidden" name="action" value="add_kendala_perkebunan">
                            <input type="hidden" name="perkebunan_id" id="kendala_perkebunan_id" value="<?php echo intval($perkebunan_id ?? 0); ?>">

                            <div class="form-grid">
                                <div class="field">
                                    <label>Jenis Kendala <span class="req">*</span></label>
                                    <select name="tipe_observasi" required>
                                        <option value="hama">🐛 Serangan Hama</option>
                                        <option value="penyakit">🦠 Penyakit Tanaman</option>
                                        <option value="banjir">🌊 Banjir / Genangan</option>
                                        <option value="kekeringan">🌵 Kekeringan</option>
                                        <option value="erosi">⛰️ Erosi / Longsor</option>
                                        <option value="infrastruktur">🔧 Kerusakan Infrastruktur</option>
                                        <option value="sosial">👥 Masalah Sosial</option>
                                        <option value="kendala" selected>📋 Lainnya</option>
                                    </select>
                                </div>

                                <div class="field">
                                    <label>Tingkat Keparahan <span class="req">*</span></label>
                                    <select name="tingkat_keparahan" required>
                                        <option value="rendah">🟢 Rendah</option>
                                        <option value="sedang" selected>🟡 Sedang</option>
                                        <option value="tinggi">🔴 Tinggi / Kritis</option>
                                    </select>
                                </div>

                                <div class="field span2">
                                    <label>Deskripsi Kendala <span class="req">*</span></label>
                                    <textarea name="deskripsi" rows="4" required placeholder="Jelaskan masalah yang ditemukan secara detail. Misal: Ditemukan serangan hama ulat grayak pada areal seluas 2 ha di blok B-3..."></textarea>
                                </div>

                                <div class="field span2">
                                    <label>Rekomendasi Tindakan untuk Petugas</label>
                                    <textarea name="rekomendasi" rows="3" placeholder="Tuliskan tindakan yang disarankan. Misal: Semprot pestisida berbahan aktif lambda-sihalotrin dengan dosis 2 ml/L air..."></textarea>
                                </div>

                                <div class="field span2">
                                    <label>Tugaskan ke Petugas Lapangan</label>
                                    <select name="petugas_id" id="kendala_petugas_id">
                                        <option value="">— Tidak ditugaskan (laporan umum) —</option>
                                        <?php foreach ($petugas_list as $pet): ?>
                                        <option value="<?php echo intval($pet['id']); ?>"><?php echo htmlspecialchars($pet['nama_lengkap'] ?: $pet['username'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($pet['username'], ENT_QUOTES, 'UTF-8'); ?>)</option>
                                        <?php endforeach; ?>
                                        <?php if (empty($petugas_list)): ?>
                                        <option disabled>— Belum ada akun petugas terdaftar —</option>
                                        <?php endif; ?>
                                    </select>
                                    <span class="hint">Petugas yang dipilih akan mendapatkan laporan ini di dashboard mereka.</span>
                                </div>
                            </div>

                            <div class="step-nav">
                                <button type="button" class="btn btn-outline" onclick="goToStep(3)"><i class="fas fa-arrow-left"></i> Kembali ke Peta</button>
                                <div style="display:flex; gap:12px;">
                                    <?php if ($perkebunan_id): ?>
                                    <button type="submit" class="btn btn-primary" id="kendalaSubmitBtn">
                                        <i class="fas fa-paper-plane"></i> Kirim Laporan Kendala
                                    </button>
                                    <?php else: ?>
                                    <span style="font-size:0.8rem; color:rgba(255,255,255,0.35); align-self:center;">Simpan data perkebunan dulu, lalu isi kendala saat edit.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Riwayat Kendala (jika edit) -->
                <?php if ($perkebunan_id): ?>
                <?php
                $riwayat_kendala = [];
                try { $riwayat_kendala = DatabaseMySQL::getObservasiLapangan($perkebunan_id, 10); } catch(Exception $e) {}
                ?>
                <?php if (!empty($riwayat_kendala)): ?>
                <div class="form-card" style="margin-top:20px; border-color:rgba(255,255,255,0.06);">
                    <div class="form-card-header">
                        <i class="fas fa-history" style="color:#8ceb7f;"></i>
                        <h2>Riwayat Laporan Kendala</h2>
                    </div>
                    <div class="form-card-body" style="padding: 0;">
                        <?php foreach ($riwayat_kendala as $k): ?>
                        <div style="padding: 16px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); display:flex; gap:16px; align-items:flex-start;">
                            <div style="width:8px; height:8px; border-radius:50%; margin-top:6px; flex-shrink:0;
                                background: <?php
                                    $s = $k['status'] ?? 'baru';
                                    echo $s==='selesai' ? '#8ceb7f' : ($s==='dikerjakan' ? '#ff9800' : '#ff5252');
                                ?>;">
                            </div>
                            <div style="flex:1;">
                                <div style="font-size:0.88rem; font-weight:600; color:#fff; margin-bottom:4px;">
                                    <?php echo htmlspecialchars($k['tipe_observasi'] ?? 'kendala', ENT_QUOTES, 'UTF-8'); ?>
                                    &nbsp;<span style="font-size:0.72rem; background:rgba(255,255,255,0.07); border-radius:99px; padding:2px 8px; color:rgba(255,255,255,0.5);">
                                        <?php echo ucfirst($k['status'] ?? 'baru'); ?>
                                    </span>
                                </div>
                                <div style="font-size:0.81rem; color:rgba(255,255,255,0.6); margin-bottom:4px;"><?php echo htmlspecialchars($k['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                                <div style="font-size:0.75rem; color:rgba(255,255,255,0.35);"><?php echo htmlspecialchars($k['tanggal_observasi'] ?? '', ENT_QUOTES, 'UTF-8'); ?> · Petugas: <?php echo htmlspecialchars($k['petugas_nama'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <span style="font-size:0.75rem; font-weight:600; padding:3px 10px; border-radius:99px;
                                color:<?php $kp=$k['tingkat_keparahan']??''; echo $kp==='tinggi'?'#ff5252':($kp==='sedang'?'#ff9800':'#8ceb7f'); ?>;
                                background:<?php echo $kp==='tinggi'?'rgba(255,82,82,0.1)':($kp==='sedang'?'rgba(255,152,0,0.1)':'rgba(140,235,127,0.1)'); ?>;
                                border:1px solid <?php echo $kp==='tinggi'?'rgba(255,82,82,0.25)':($kp==='sedang'?'rgba(255,152,0,0.25)':'rgba(140,235,127,0.25)'); ?>;">
                                <?php echo ucfirst($kp ?: 'sedang'); ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div><!-- end panel-4 -->

        </div><!-- end page-main -->
    </div><!-- end page-layout -->

    <!-- Sticky Bottom Bar -->
    <div class="sticky-bar">
        <div class="sticky-bar-info">
            <strong><?php echo htmlspecialchars($perkebunan ? $perkebunan['nama_perkebunan'] : 'Perkebunan Baru', ENT_QUOTES, 'UTF-8'); ?></strong>
            &nbsp;—&nbsp; <?php echo $perkebunan_id ? 'Mode Edit' : 'Mode Tambah'; ?>
        </div>
        <div class="sticky-bar-actions">
            <a href="perkebunan-manage.php" class="btn btn-outline"><i class="fas fa-times"></i> Batal</a>
            <button type="button" id="submitBtn" onclick="submitForm()" class="btn btn-primary">
                <i class="fas fa-save" id="submitIcon"></i>
                <span id="submitLabel"><?php echo $perkebunan_id ? 'Simpan Perubahan' : 'Tambah Perkebunan'; ?></span>
            </button>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-draw/1.0.4/leaflet.draw.js"></script>

    <script>
    // ════════════════════════════════════════════
    //  STEP WIZARD
    // ════════════════════════════════════════════
    let currentStep = 1;
    const totalSteps = 4;

    function goToStep(n) {
        if (n < 1 || n > totalSteps) return;

        // Hide all panels using both class and inline style to be safe
        document.querySelectorAll('.step-panel').forEach(p => {
            p.classList.remove('active');
            p.style.display = 'none';
        });
        document.querySelectorAll('.step-item').forEach((tab, i) => {
            tab.classList.remove('active', 'done');
            if (i + 1 < n) tab.classList.add('done');
            if (i + 1 === n) tab.classList.add('active');
        });

        const panel = document.getElementById('panel-' + n);
        panel.classList.add('active');
        panel.style.display = 'block';
        currentStep = n;

        // Init/invalidate map when entering step 3
        if (n === 3) {
            setTimeout(() => {
                if (typeof map !== 'undefined') map.invalidateSize();
            }, 200);
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // ════════════════════════════════════════════
    //  SUBMIT KENDALA AJAX
    // ════════════════════════════════════════════
    function submitKendala(event) {
        event.preventDefault();
        const form = document.getElementById('kendalaForm');
        const btn = document.getElementById('kendalaSubmitBtn');
        const successMsg = document.getElementById('kendalaSuccessMsg');
        const errorMsg = document.getElementById('kendalaErrorMsg');

        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...'; }
        successMsg.style.display = 'none';
        errorMsg.style.display = 'none';

        fetch('sig-handler.php', {
            method: 'POST',
            body: new FormData(form)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                successMsg.style.display = 'block';
                successMsg.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
                form.reset();
                setTimeout(() => { successMsg.style.display = 'none'; }, 5000);
            } else {
                errorMsg.style.display = 'block';
                errorMsg.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + (data.message || 'Gagal mengirim laporan');
            }
        })
        .catch(() => {
            errorMsg.style.display = 'block';
            errorMsg.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Terjadi kesalahan koneksi.';
        })
        .finally(() => {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Laporan Kendala'; }
        });
    }

    // ════════════════════════════════════════════
    //  NOTIFICATION HELPERS
    // ════════════════════════════════════════════
    function showNotification(msg, duration = 3000) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.textContent = msg;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.animation = 'none';
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    function showModeIndicator(show = true) {
        const el = document.getElementById('modeIndicator');
        if (show) {
            el.style.display = 'block';
            el.classList.remove('hide');
        } else {
            el.classList.add('hide');
            setTimeout(() => { el.style.display = 'none'; }, 300);
        }
    }

    // ════════════════════════════════════════════
    //  MAP INIT
    // ════════════════════════════════════════════
    const map = L.map('mapDigitalis').setView([-1.5, 124.7], 9);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap', maxZoom: 19
    }).addTo(map);

    const markersLayer = new L.FeatureGroup();
    map.addLayer(markersLayer);

    let coordinates = [];
    let singleMarker = null;

    let inManualPlacementMode = false;
    let tempMarker = null;
    let tempMarkerLatLng = null;
    let tempMarkerAddress = '';

    // Create custom icon
    function createMarkerIcon(color = '#2f8f46', isTemp = false) {
        return L.divIcon({
            html: `<div style="
                width: 36px; height: 36px; border-radius: 50% 50% 50% 0;
                transform: rotate(-45deg);
                background: ${color}; border: 3px solid rgba(255,255,255,0.9);
                box-shadow: 0 4px 14px rgba(0,0,0,0.35);
                ${isTemp ? 'opacity: 0.85;' : ''}
            "></div>`,
            iconSize: [36, 36],
            iconAnchor: [18, 36],
            popupAnchor: [0, -40],
            className: ''
        });
    }

    // ─── Load existing coordinate (edit mode)
    <?php if (!empty($koordinat_list)): ?>
    <?php $coord = $koordinat_list[0]; ?>
    coordinates = [{
        lat: <?php echo $coord['latitude']; ?>,
        lng: <?php echo $coord['longitude']; ?>,
        address: '<?php echo htmlspecialchars($coord['address'] ?? '', ENT_QUOTES); ?>'
    }];
    addSingleMarker(<?php echo $coord['latitude']; ?>, <?php echo $coord['longitude']; ?>);
    updateCoordDisplay();
    <?php endif; ?>

    // ════════════════════════════════════════════
    //  ADDRESS SEARCH
    // ════════════════════════════════════════════
    const addressSearchInput = document.getElementById('addressSearch');
    const suggestionsDiv = document.getElementById('addressSuggestions');
    let searchTimeout;
    let lastSearchQuery = '';

    addressSearchInput.addEventListener('input', function(e) {
        clearTimeout(searchTimeout);
        const query = e.target.value.trim();
        if (query.length < 2) { suggestionsDiv.style.display = 'none'; return; }

        suggestionsDiv.innerHTML = '<div class="suggestion-item"><div class="suggestion-name" style="color:rgba(255,255,255,0.4)">Mencari...</div></div>';
        suggestionsDiv.style.display = 'block';

        searchTimeout = setTimeout(() => searchAddress(query), 300);
    });

    addressSearchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            clearTimeout(searchTimeout);
            const query = e.target.value.trim();
            if (query.length >= 2) searchAddress(query);
        }
    });

    document.addEventListener('click', function(e) {
        if (!addressSearchInput.contains(e.target) && !suggestionsDiv.contains(e.target)) {
            suggestionsDiv.style.display = 'none';
        }
    });

    function searchAddress(query) {
        if (lastSearchQuery === query) return;
        lastSearchQuery = query;
        const q = encodeURIComponent(query + ', Sulawesi Utara, Indonesia');
        fetch(`https://nominatim.openstreetmap.org/search?q=${q}&format=json&limit=8`)
            .then(r => r.json())
            .then(data => displaySuggestions(data, query))
            .catch(() => {
                suggestionsDiv.innerHTML = '<div class="suggestion-item"><div class="suggestion-name" style="color:#ff6b6b">Gagal terhubung ke layanan pencarian</div></div>';
            });
    }

    function displaySuggestions(results, query) {
        if (!results.length) {
            suggestionsDiv.innerHTML = `<div class="suggestion-item"><div class="suggestion-name" style="color:rgba(255,255,255,0.4)">Tidak ditemukan: ${query}</div></div>`;
            return;
        }
        suggestionsDiv.innerHTML = '';
        results.forEach(r => {
            const item = document.createElement('div');
            item.className = 'suggestion-item';
            item.innerHTML = `<div class="suggestion-name">${r.name || r.display_name.split(',')[0]}</div><div class="suggestion-addr">${r.display_name}</div>`;
            item.onclick = () => selectResult(r);
            suggestionsDiv.appendChild(item);
        });
        suggestionsDiv.style.display = 'block';
    }

    function selectResult(result) {
        const lat = parseFloat(result.lat);
        const lon = parseFloat(result.lon);
        addressSearchInput.value = result.name || result.display_name.split(',')[0];
        suggestionsDiv.style.display = 'none';
        lastSearchQuery = '';

        map.setView([lat, lon], 16);
        enterManualMode();
        showTempMarker(lat, lon);
        tempMarkerAddress = result.display_name;
        updateLiveDisplay(lat, lon, result.display_name);
        showNotification('Lokasi ditemukan — geser atau klik untuk sesuaikan posisi');
    }

    // ════════════════════════════════════════════
    //  MANUAL PLACEMENT
    // ════════════════════════════════════════════
    function enterManualMode() {
        inManualPlacementMode = true;
        document.getElementById('manualPlacementMode').style.display = 'block';
        showModeIndicator(true);
        map._container.style.cursor = 'crosshair';
    }

    function startManualPlacement() {
        enterManualMode();
        const center = map.getCenter();
        showTempMarker(center.lat, center.lng);
        updateLiveDisplay(center.lat, center.lng, '');
        reverseGeocode(center.lat, center.lng);
        showNotification('Klik di peta untuk memindah pin ke lokasi perkebunan');
    }

    function cancelManualPlacement() {
        inManualPlacementMode = false;
        document.getElementById('manualPlacementMode').style.display = 'none';
        showModeIndicator(false);
        map._container.style.cursor = '';
        if (tempMarker) { markersLayer.removeLayer(tempMarker); tempMarker = null; }
        addressSearchInput.value = '';
        lastSearchQuery = '';
    }

    function confirmManualPlacement() {
        if (!tempMarkerLatLng) { showNotification('Pilih lokasi terlebih dahulu'); return; }
        coordinates = [{ lat: tempMarkerLatLng.lat, lng: tempMarkerLatLng.lng, address: tempMarkerAddress || '' }];
        addSingleMarker(tempMarkerLatLng.lat, tempMarkerLatLng.lng);
        updateCoordDisplay();
        cancelManualPlacement();
        showNotification('✓ Lokasi berhasil dikonfirmasi');
    }

    function showTempMarker(lat, lng) {
        if (tempMarker) markersLayer.removeLayer(tempMarker);
        tempMarkerLatLng = L.latLng(lat, lng);

        tempMarker = L.marker([lat, lng], {
            icon: createMarkerIcon('#ffc107', true),
            draggable: true
        }).addTo(markersLayer);

        tempMarker.on('drag dragend', function(e) {
            const ll = e.target.getLatLng();
            tempMarkerLatLng = ll;
            updateLiveDisplay(ll.lat, ll.lng, '');
            if (e.type === 'dragend') reverseGeocode(ll.lat, ll.lng);
        });
    }

    function updateLiveDisplay(lat, lng, address) {
        document.getElementById('liveLatDisplay').textContent = lat.toFixed(6);
        document.getElementById('liveLonDisplay').textContent = lng.toFixed(6);
        const addr = document.getElementById('liveAddressDisplay');
        addr.textContent = address || 'Menunggu alamat...';
    }

    function reverseGeocode(lat, lng) {
        fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json&zoom=18&addressdetails=1`)
            .then(r => r.json())
            .then(data => {
                if (data.display_name) {
                    document.getElementById('liveAddressDisplay').textContent = data.display_name;
                    tempMarkerAddress = data.display_name;
                }
            })
            .catch(() => {});
    }

    map.on('click', function(e) {
        if (inManualPlacementMode) {
            showTempMarker(e.latlng.lat, e.latlng.lng);
            updateLiveDisplay(e.latlng.lat, e.latlng.lng, '');
            reverseGeocode(e.latlng.lat, e.latlng.lng);
        }
    });

    // ════════════════════════════════════════════
    //  SINGLE MARKER
    // ════════════════════════════════════════════
    function addSingleMarker(lat, lng) {
        if (singleMarker) markersLayer.removeLayer(singleMarker);
        singleMarker = L.marker([lat, lng], { icon: createMarkerIcon('#2f8f46') })
            .addTo(markersLayer)
            .bindPopup(`<div style="font-family:'Outfit',sans-serif;padding:4px;">
                <strong style="font-size:0.9rem;">📍 Lokasi Perkebunan</strong><br>
                <code style="font-size:0.78rem;color:#2f8f46;">${lat.toFixed(6)}, ${lng.toFixed(6)}</code>
            </div>`);
        map.setView([lat, lng], map.getZoom() < 13 ? 14 : map.getZoom());
    }

    function updateCoordDisplay() {
        const pill = document.getElementById('coordPill');
        const pillText = document.getElementById('coordPillText');
        const addrEl = document.getElementById('coordAddr');

        if (coordinates.length > 0) {
            const c = coordinates[0];
            const lat = (c.lat || c.latitude || 0);
            const lng = (c.lng || c.longitude || 0);
            pill.classList.remove('empty');
            pillText.textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            addrEl.textContent = c.address || '';
        } else {
            pill.classList.add('empty');
            pillText.textContent = 'Belum ada lokasi dipilih';
            addrEl.textContent = 'Pilih titik koordinat menggunakan alat di atas';
        }

        document.getElementById('coordinatesJSON').value = JSON.stringify(coordinates.map(c => ({
            lat: c.lat || c.latitude,
            lng: c.lng || c.longitude,
            address: c.address || ''
        })));
    }

    function getGPSCoordinates() {
        if (!navigator.geolocation) { showNotification('Browser tidak mendukung Geolocation'); return; }
        showNotification('Menghubungkan ke GPS...');
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                const { latitude, longitude } = pos.coords;
                coordinates = [{ lat: latitude, lng: longitude, address: '' }];
                addSingleMarker(latitude, longitude);
                map.setView([latitude, longitude], 15);
                updateCoordDisplay();
                reverseGeocode(latitude, longitude);
                showNotification(`✓ GPS berhasil: ${latitude.toFixed(4)}, ${longitude.toFixed(4)}`);
            },
            function(err) { showNotification('GPS gagal: ' + err.message); }
        );
    }

    function clearCoordinate() {
        if (!confirm('Hapus lokasi yang sudah dipilih?')) return;
        if (singleMarker) { markersLayer.removeLayer(singleMarker); singleMarker = null; }
        if (tempMarker) { markersLayer.removeLayer(tempMarker); tempMarker = null; }
        coordinates = [];
        inManualPlacementMode = false;
        document.getElementById('manualPlacementMode').style.display = 'none';
        showModeIndicator(false);
        map._container.style.cursor = '';
        addressSearchInput.value = '';
        lastSearchQuery = '';
        updateCoordDisplay();
        showNotification('Lokasi dihapus');
    }

    // ════════════════════════════════════════════
    //  AJAX SUBMIT
    // ════════════════════════════════════════════
    function showFormError(msg) {
        const box = document.getElementById('formErrorBox');
        document.getElementById('formErrorText').textContent = msg;
        box.style.display = 'flex';
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    function hideFormError() {
        document.getElementById('formErrorBox').style.display = 'none';
    }

    function submitForm() {
        hideFormError();

        // ── Validate required fields across all steps
        const nama = document.querySelector('[name="nama_perkebunan"]').value.trim();
        const daerahEl = document.querySelector('[name="daerah"]') || document.querySelector('[name="daerah_disabled"]');
        const daerahVal = (document.querySelector('input[name="daerah"]') || {value:''}).value.trim()
                        || (daerahEl ? daerahEl.value.trim() : '');
        const komoditas = document.querySelector('[name="jenis_komoditas"]').value.trim();
        
        let luasInput = document.querySelector('[name="luas_area"]');
        if (luasInput && luasInput.value) {
            luasInput.value = luasInput.value.replace(',', '.');
        }
        const luas = luasInput ? luasInput.value.trim() : '';

        if (!nama) {
            goToStep(1);
            setTimeout(() => {
                document.querySelector('[name="nama_perkebunan"]').focus();
                showFormError('Nama perkebunan wajib diisi.');
            }, 300);
            return;
        }
        if (!daerahVal) {
            goToStep(1);
            setTimeout(() => {
                document.querySelector('[name="daerah"]')?.focus();
                showFormError('Daerah wajib dipilih.');
            }, 300);
            return;
        }
        if (!komoditas) {
            goToStep(1);
            setTimeout(() => {
                document.querySelector('[name="jenis_komoditas"]').focus();
                showFormError('Jenis komoditas wajib dipilih.');
            }, 300);
            return;
        }
        if (!luas || isNaN(parseFloat(luas)) || parseFloat(luas) <= 0) {
            goToStep(1);
            setTimeout(() => {
                document.querySelector('[name="luas_area"]').focus();
                showFormError('Luas area wajib diisi dengan angka yang valid.');
            }, 300);
            return;
        }

        // ── Serialize coordinates
        document.getElementById('coordinatesJSON').value = JSON.stringify(coordinates.map(c => ({
            lat: c.lat || c.latitude,
            lng: c.lng || c.longitude,
            address: c.address || ''
        })));

        // ── UI: loading state
        const btn = document.getElementById('submitBtn');
        const icon = document.getElementById('submitIcon');
        const label = document.getElementById('submitLabel');
        btn.disabled = true;
        icon.className = 'fas fa-spinner fa-spin';
        label.textContent = 'Menyimpan...';

        // ── Build form data
        const formData = new FormData(document.getElementById('mainForm'));

        // ── AJAX POST
        const action = <?php echo $perkebunan_id ? "'update_perkebunan'" : "'add_perkebunan'"; ?>;
        fetch('sig-handler.php?action=' + action + '&json=1', {
            method: 'POST',
            body: formData
        })
        .then(r => r.text())           // read as text first to catch PHP notices
        .then(rawText => {
            // Strip any PHP warnings/notices before the JSON object
            const jsonStart = rawText.indexOf('{');
            if (jsonStart === -1) {
                throw new Error('Server tidak mengembalikan JSON. Response: ' + rawText.substring(0, 300));
            }
            let data;
            try {
                data = JSON.parse(rawText.substring(jsonStart));
            } catch(e) {
                throw new Error('JSON tidak valid. Response: ' + rawText.substring(0, 300));
            }

            if (data.success) {
                showNotification('\u2713 ' + (data.message || 'Berhasil disimpan'));
                setTimeout(() => {
                    window.location.href = data.redirect || 'perkebunan-manage.php';
                }, 800);
            } else {
                // Reset button
                btn.disabled = false;
                icon.className = 'fas fa-save';
                label.textContent = <?php echo $perkebunan_id ? "'Simpan Perubahan'" : "'Tambah Perkebunan'"; ?>;
                showFormError(data.message || 'Terjadi kesalahan. Silakan coba lagi.');
            }
        })
        .catch(err => {
            btn.disabled = false;
            icon.className = 'fas fa-save';
            label.textContent = <?php echo $perkebunan_id ? "'Simpan Perubahan'" : "'Tambah Perkebunan'"; ?>;
            showFormError('Error: ' + err.message);
            console.error('Submit error:', err);
        });
    }

    // ─── Ensure step 1 is shown on DOM load
    document.addEventListener('DOMContentLoaded', function() {
        // Force all panels hidden first, then show step 1
        document.querySelectorAll('.step-panel').forEach(p => {
            p.style.display = 'none';
            p.classList.remove('active');
        });
        const p1 = document.getElementById('panel-1');
        p1.style.display = 'block';
        p1.classList.add('active');
        document.getElementById('step-tab-1').classList.add('active');

        <?php if ($perkebunan_id): ?>
        document.getElementById('step-tab-1').classList.add('done');
        document.getElementById('step-tab-2').classList.add('done');
        <?php endif; ?>
    });

    // ─── Fit bounds on load if editing
    if (coordinates.length > 0) {
        const c = coordinates[0];
        map.setView([c.lat || c.latitude, c.lng || c.longitude], 14);
    }

    // ─── If editing, mark step 1 and 2 as done initially
    <?php if ($perkebunan_id): ?>
    document.getElementById('step-tab-1').classList.add('done');
    document.getElementById('step-tab-2').classList.add('done');
    <?php endif; ?>
    </script>
</body>
</html>
