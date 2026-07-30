<?php
require __DIR__ . '/../includes/config.php';
requireLogin();
require_once __DIR__ . '/../includes/database-mysql.php';

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role !== 'petugas') {
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Laporan Kendala';
$petugas_id = intval($userInfo['id'] ?? 0);

// Ambil semua laporan penugasan
$all_laporan = [];
try { $all_laporan = DatabaseMySQL::getAllObservasiForPetugas($petugas_id); } catch(Exception $e) {}

$laporan_baru      = array_values(array_filter($all_laporan, fn($t) => ($t['status'] ?? 'baru') === 'baru'));
$laporan_dikerjakan = array_values(array_filter($all_laporan, fn($t) => ($t['status'] ?? '') === 'dikerjakan'));
$laporan_selesai   = array_values(array_filter($all_laporan, fn($t) => ($t['status'] ?? '') === 'selesai'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> — Disbun Sulut</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css" />
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: 'Outfit', sans-serif; background: #0d1e13; color: #fff; }

        .admin-layout { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
        .admin-main {
            background: linear-gradient(135deg, #0d1e13 0%, #15321f 100%);
            background-attachment: fixed;
            padding: 30px 36px;
            position: relative; color: #fff; overflow-y: auto;
        }
        .admin-main::before {
            content: ''; position: fixed; top: 0; left: 240px; right: 0; bottom: 0;
            background: radial-gradient(circle at 10% 20%, rgba(79, 195, 98, 0.04) 0%, transparent 60%);
            pointer-events: none; z-index: 0;
        }
        .admin-main > * { position: relative; z-index: 1; }

        .page-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px; flex-wrap: wrap; gap: 12px;
        }
        .page-header h1 { font-size: 1.7rem; font-weight: 800; margin: 0; }

        /* Stats Summary */
        .stats-bar {
            display: flex; gap: 16px; margin-bottom: 24px; flex-wrap: wrap;
        }
        .stat-chip {
            display: flex; align-items: center; gap: 8px;
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.07);
            border-radius: 99px; padding: 8px 16px;
            font-size: 0.85rem; color: rgba(255,255,255,0.7);
        }
        .stat-chip strong { color: #fff; font-weight: 700; }
        .stat-chip.red { border-color: rgba(255,82,82,0.25); }
        .stat-chip.red strong { color: #ff5252; }
        .stat-chip.orange { border-color: rgba(255,152,0,0.25); }
        .stat-chip.orange strong { color: #ff9800; }
        .stat-chip.green { border-color: rgba(140,235,127,0.25); }
        .stat-chip.green strong { color: #8ceb7f; }

        /* Tabs */
        .tabs-container {
            display: flex; gap: 4px; margin-bottom: 24px;
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.07);
            border-radius: 12px; padding: 4px; width: fit-content;
        }
        .tab-btn {
            background: transparent; border: none; color: rgba(255,255,255,0.5);
            padding: 9px 20px; font-size: 0.88rem; font-weight: 600; cursor: pointer;
            border-radius: 9px; transition: all 0.2s; font-family: inherit;
            display: flex; align-items: center; gap: 6px;
        }
        .tab-btn:hover { color: #fff; background: rgba(255,255,255,0.06); }
        .tab-btn.active { background: rgba(47,143,70,0.25); color: #8ceb7f; border: 1px solid rgba(140,235,127,0.2); }
        .tab-btn .tab-badge {
            background: #ff5252; color: #fff; border-radius: 99px;
            font-size: 0.65rem; font-weight: 800; min-width: 16px; height: 16px;
            display: inline-flex; align-items: center; justify-content: center; padding: 0 4px;
        }
        .tab-btn.active .tab-badge { background: rgba(255,82,82,0.6); }

        /* Cards Grid */
        .cards-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 18px;
        }

        /* Task Card */
        .task-card {
            background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.07);
            border-radius: 14px; padding: 20px;
            display: flex; flex-direction: column; gap: 12px;
            transition: all 0.25s ease; position: relative;
        }
        .task-card:hover { transform: translateY(-3px); border-color: rgba(140,235,127,0.2); box-shadow: 0 10px 28px rgba(0,0,0,0.2); }
        .task-card.status-baru { border-left: 3px solid #ff5252; }
        .task-card.status-dikerjakan { border-left: 3px solid #ff9800; }
        .task-card.status-selesai { border-left: 3px solid #8ceb7f; opacity: 0.85; }

        .task-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
        .task-title { font-size: 1rem; font-weight: 700; color: #fff; margin: 0 0 4px; }
        .task-meta { font-size: 0.76rem; color: rgba(255,255,255,0.45); display: flex; flex-direction: column; gap: 2px; }
        .task-meta span { display: flex; align-items: center; gap: 5px; }

        .badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 10px; border-radius: 99px; font-size: 0.72rem; font-weight: 700;
        }
        .badge-tinggi { background: rgba(255,82,82,0.1); border: 1px solid rgba(255,82,82,0.3); color: #ff5252; }
        .badge-sedang { background: rgba(255,152,0,0.1); border: 1px solid rgba(255,152,0,0.3); color: #ff9800; }
        .badge-rendah { background: rgba(140,235,127,0.1); border: 1px solid rgba(140,235,127,0.3); color: #8ceb7f; }

        .task-desc { font-size: 0.84rem; color: rgba(255,255,255,0.7); line-height: 1.55; }
        .task-recommendation {
            background: rgba(100,181,246,0.06); border-left: 3px solid #64b5f6;
            padding: 10px 12px; border-radius: 0 8px 8px 0;
            font-size: 0.8rem; color: rgba(255,255,255,0.7);
        }
        .task-selesai-info {
            background: rgba(140,235,127,0.05); border-left: 3px solid #8ceb7f;
            padding: 10px 12px; border-radius: 0 8px 8px 0;
            font-size: 0.8rem; color: rgba(255,255,255,0.7);
        }

        .task-actions { display: flex; gap: 8px; margin-top: 4px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 9px 16px; border-radius: 8px; font-weight: 600;
            font-size: 0.83rem; cursor: pointer; border: none;
            transition: all 0.2s; font-family: inherit; text-decoration: none;
        }
        .btn-primary { background: #2f8f46; color: #fff; flex: 1; }
        .btn-primary:hover { background: #3fa658; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(47,143,70,0.25); }
        .btn-warning { background: rgba(255,152,0,0.15); color: #ff9800; border: 1px solid rgba(255,152,0,0.3); flex: 1; }
        .btn-warning:hover { background: rgba(255,152,0,0.25); }
        .btn-ghost { background: rgba(255,255,255,0.05); color: rgba(255,255,255,0.7); border: 1px solid rgba(255,255,255,0.1); }
        .btn-ghost:hover { background: rgba(255,255,255,0.1); color: #fff; }

        /* Empty State */
        .empty-state {
            padding: 60px 20px; text-align: center; color: rgba(255,255,255,0.4);
            grid-column: 1 / -1;
        }
        .empty-state i { font-size: 2.5rem; color: rgba(255,255,255,0.15); margin-bottom: 12px; display: block; }
        .empty-state h3 { font-size: 1.05rem; font-weight: 600; color: rgba(255,255,255,0.7); margin-bottom: 6px; }

        /* ── MODAL ── */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(2, 10, 6, 0.85); z-index: 9999;
            align-items: center; justify-content: center; padding: 20px;
            backdrop-filter: blur(10px);
        }
        .modal-overlay.open { display: flex; animation: fadeInModal 0.2s ease; }
        @keyframes fadeInModal { from { opacity: 0; } to { opacity: 1; } }

        .modal {
            background: #152a1e;
            border: 1px solid rgba(140, 235, 127, 0.18);
            border-radius: 20px; padding: 30px 32px;
            width: 100%; max-width: 540px;
            box-shadow: 0 32px 80px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,255,255,0.04);
            position: relative;
            animation: slideUpModal 0.25s ease;
            max-height: 92vh; overflow-y: auto;
        }
        @keyframes slideUpModal { from { transform: translateY(24px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .modal-close {
            position: absolute; top: 16px; right: 16px;
            background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.6); border-radius: 8px; width: 34px; height: 34px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; font-size: 1rem; transition: all 0.2s;
        }
        .modal-close:hover { background: rgba(255,82,82,0.2); color: #ff5252; border-color: rgba(255,82,82,0.4); }

        .modal-title {
            font-size: 1.2rem; font-weight: 800; margin: 0 0 5px;
            display: flex; align-items: center; gap: 9px; color: #fff;
            padding-right: 36px;
        }
        .modal-subtitle {
            font-size: 0.84rem; color: rgba(255,255,255,0.55);
            margin-bottom: 22px; padding-bottom: 18px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .modal-section-label {
            font-size: 0.72rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: 0.8px; color: #8ceb7f;
            margin: 20px 0 10px;
            display: flex; align-items: center; gap: 6px;
        }
        .modal-section-label::after {
            content: ''; flex: 1; height: 1px;
            background: rgba(140,235,127,0.15);
        }

        .form-group { display: flex; flex-direction: column; gap: 7px; margin-bottom: 16px; }
        .form-group label {
            font-size: 0.83rem; font-weight: 700;
            color: rgba(255,255,255,0.85);
            display: flex; align-items: center; gap: 6px;
        }
        .form-group label i { color: #8ceb7f; opacity: 0.8; }
        .form-control {
            background: rgba(255,255,255,0.07);
            border: 1.5px solid rgba(255,255,255,0.15);
            color: #fff; border-radius: 10px;
            padding: 11px 15px;
            font-size: 0.9rem; outline: none; font-family: inherit;
            transition: all 0.2s; width: 100%;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.2);
        }
        .form-control::placeholder { color: rgba(255,255,255,0.25); }
        .form-control:focus {
            border-color: #8ceb7f;
            background: rgba(255,255,255,0.1);
            box-shadow: 0 0 0 3px rgba(140,235,127,0.12), inset 0 1px 3px rgba(0,0,0,0.15);
        }
        select.form-control {
            background-color: #1a3526;
            cursor: pointer;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%238ceb7f' stroke-width='1.8' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            padding-right: 38px;
        }
        select.form-control option { background: #152a1e; color: #fff; }
        input[type="date"].form-control {
            color-scheme: dark;
            cursor: pointer;
        }
        textarea.form-control {
            resize: vertical; min-height: 110px; line-height: 1.6;
        }

        .kondisi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 6px; }
        .kondisi-option { position: relative; }
        .kondisi-option input { position: absolute; opacity: 0; width: 0; height: 0; }
        .kondisi-option label {
            display: flex; flex-direction: column; align-items: center; gap: 6px;
            padding: 14px 10px; border-radius: 12px; cursor: pointer;
            border: 2px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.04);
            text-align: center;
            font-size: 0.79rem; font-weight: 600; color: rgba(255,255,255,0.65);
            transition: all 0.2s;
            user-select: none;
        }
        .kondisi-option label i { font-size: 1.4rem; margin-bottom: 2px; }
        .kondisi-option label:hover {
            border-color: rgba(255,255,255,0.25);
            background: rgba(255,255,255,0.08);
            color: #fff;
            transform: translateY(-2px);
        }
        .kondisi-option input:checked + label {
            border-color: #8ceb7f;
            background: rgba(140,235,127,0.1);
            color: #8ceb7f;
            box-shadow: 0 0 0 3px rgba(140,235,127,0.1);
        }
        .kondisi-option input[value="perlu_tindak_lanjut"]:checked + label {
            border-color: #ff9800;
            background: rgba(255,152,0,0.1);
            color: #ff9800;
            box-shadow: 0 0 0 3px rgba(255,152,0,0.1);
        }
        .modal-actions {
            display: flex; gap: 10px; justify-content: flex-end;
            margin-top: 24px; padding-top: 18px;
            border-top: 1px solid rgba(255,255,255,0.08);
        }
        .modal-actions .btn { flex: none; padding: 11px 22px; font-size: 0.88rem; }

        @media (max-width: 900px) {
            .admin-layout { grid-template-columns: 1fr; }
            .admin-main::before { left: 0; }
            .admin-main { padding: 20px; }
        }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <div class="admin-main">
        <div class="page-header">
            <div>
                <h1><i class="fas fa-tasks" style="color:#8ceb7f; font-size:1.4rem;"></i> <?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
            </div>
            <a href="petugas-dashboard.php" class="btn btn-ghost"><i class="fas fa-home"></i> Dashboard</a>
        </div>

        <!-- Stats Bar -->
        <div class="stats-bar">
            <div class="stat-chip red"><i class="fas fa-inbox" style="color:#ff5252;"></i> Penugasan Admin (Baru): <strong><?php echo count($laporan_baru); ?></strong></div>
            <div class="stat-chip orange"><i class="fas fa-tools" style="color:#ff9800;"></i> Dikerjakan: <strong><?php echo count($laporan_dikerjakan); ?></strong></div>
            <div class="stat-chip green"><i class="fas fa-check-circle" style="color:#8ceb7f;"></i> Selesai: <strong><?php echo count($laporan_selesai); ?></strong></div>
        </div>

        <!-- Tabs -->
        <div class="tabs-container">
            <button class="tab-btn active" onclick="switchTab('baru', this)" id="tab-baru">
                <i class="fas fa-inbox"></i> Penugasan Baru
                <?php if (count($laporan_baru) > 0): ?><span class="tab-badge" style="background:rgba(255,82,82,0.8);"><?php echo count($laporan_baru); ?></span><?php endif; ?>
            </button>
            <button class="tab-btn" onclick="switchTab('dikerjakan', this)" id="tab-dikerjakan">
                <i class="fas fa-tools"></i> Sedang Dikerjakan
                <?php if (count($laporan_dikerjakan) > 0): ?><span class="tab-badge" style="background:rgba(255,152,0,0.8);"><?php echo count($laporan_dikerjakan); ?></span><?php endif; ?>
            </button>
            <button class="tab-btn" onclick="switchTab('selesai', this)" id="tab-selesai">
                <i class="fas fa-check-circle"></i> Tugas Selesai
            </button>
        </div>

        <!-- ═══ TAB: BARU (PENUGASAN LANGSUNG DARI ADMIN) ═══ -->
        <div id="content-baru" class="tab-content" style="display:block;">
            <div class="cards-grid">
                <?php if (empty($laporan_baru)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-double"></i>
                    <h3>Tidak ada penugasan baru</h3>
                    <p>Semua penugasan langsung dari Admin sudah ditindaklanjuti.</p>
                </div>
                <?php else: ?>
                    <?php foreach ($laporan_baru as $t): ?>
                    <div class="task-card status-baru">
                        <div class="task-header">
                            <div>
                                <div class="task-title">🌿 <?php echo htmlspecialchars($t['nama_perkebunan'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="task-meta">
                                    <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($t['daerah'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span><i class="fas fa-calendar-alt"></i> Tgl Lapor: <?php echo htmlspecialchars($t['tanggal_observasi'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars(ucfirst($t['tipe_observasi'] ?? 'kendala'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </div>
                            <?php if (!empty($t['tingkat_keparahan'])): ?>
                            <span class="badge badge-<?php echo htmlspecialchars($t['tingkat_keparahan'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo ucfirst($t['tingkat_keparahan']); ?>
                            </span>
                            <?php endif; ?>
                        </div>

                        <div class="task-desc">
                            <strong>Deskripsi Penugasan:</strong><br>
                            <?php echo nl2br(htmlspecialchars($t['deskripsi'] ?? '—', ENT_QUOTES, 'UTF-8')); ?>
                        </div>

                        <?php if (!empty($t['rekomendasi'])): ?>
                        <div class="task-recommendation" style="background: rgba(47,143,70,0.15); border: 1px solid rgba(140,235,127,0.3); border-radius: 10px; padding: 12px; margin-top: 10px;">
                            <strong style="font-size:0.78rem; color:#8ceb7f; display:flex; align-items:center; gap:6px; margin-bottom:4px;">
                                <i class="fas fa-info-circle"></i> Rekomendasi / Catatan Admin:
                            </strong>
                            <span style="font-size:0.85rem; color:#e8f2e9;">
                                <?php echo htmlspecialchars($t['rekomendasi'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                        <?php endif; ?>

                        <div class="task-actions">
                            <button class="btn btn-warning" onclick="acceptLaporan(<?php echo intval($t['id']); ?>, '<?php echo htmlspecialchars($t['nama_perkebunan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>')">
                                <i class="fas fa-hand-paper"></i> Terima & Kerjakan
                            </button>
                            <button class="btn btn-primary" onclick="openCompleteModal(<?php echo intval($t['id']); ?>, '<?php echo htmlspecialchars($t['nama_perkebunan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>')">
                                <i class="fas fa-check"></i> Selesaikan
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ═══ TAB: DIKERJAKAN ═══ -->
        <div id="content-dikerjakan" class="tab-content" style="display:none;">
            <div class="cards-grid">
                <?php if (empty($laporan_dikerjakan)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-check"></i>
                    <h3>Belum Ada Penugasan dari Admin</h3>
                    <p>Laporan kendala/observasi yang sudah diperiksa dan dikembalikan oleh Admin ke Anda akan tampil di sini.</p>
                </div>
                <?php else: ?>
                    <?php foreach ($laporan_dikerjakan as $t): ?>
                    <div class="task-card status-dikerjakan">
                        <div class="task-header">
                            <div>
                                <div class="task-title">🌿 <?php echo htmlspecialchars($t['nama_perkebunan'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="task-meta">
                                    <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($t['daerah'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span><i class="fas fa-calendar-alt"></i> Tgl Lapor: <?php echo htmlspecialchars($t['tanggal_observasi'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php if (!empty($t['kepemilikan'])): ?>
                                    <span><i class="fas fa-building"></i> Kepemilikan: <?php echo htmlspecialchars(ucfirst($t['kepemilikan']), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!empty($t['tingkat_keparahan'])): ?>
                            <span class="badge badge-<?php echo htmlspecialchars($t['tingkat_keparahan'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo ucfirst($t['tingkat_keparahan']); ?>
                            </span>
                            <?php endif; ?>
                        </div>

                        <div class="task-desc">
                            <strong>Temuan Lapangan:</strong><br>
                            <?php echo nl2br(htmlspecialchars($t['deskripsi'] ?? '—', ENT_QUOTES, 'UTF-8')); ?>
                        </div>

                        <?php if (!empty($t['foto'])): ?>
                        <div style="margin-top: 10px;">
                            <strong style="font-size:0.75rem; color:rgba(255,255,255,0.6); display:block; margin-bottom:4px;"><i class="fas fa-camera"></i> Foto Temuan Kebun:</strong>
                            <img src="../assets/observasi/<?php echo htmlspecialchars($t['foto']); ?>" style="max-height: 160px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.15); object-fit: cover;" alt="Foto Kebun">
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($t['keterangan_selesai']) || !empty($t['rekomendasi'])): ?>
                        <div class="task-recommendation" style="background: rgba(47,143,70,0.15); border: 1px solid rgba(140,235,127,0.3); border-radius: 10px; padding: 12px; margin-top: 10px;">
                            <strong style="font-size:0.78rem; color:#8ceb7f; display:flex; align-items:center; gap:6px; margin-bottom:4px;">
                                <i class="fas fa-user-shield"></i> Catatan / Instruksi Penugasan Admin:
                            </strong>
                            <span style="font-size:0.85rem; color:#e8f2e9;">
                                <?php echo htmlspecialchars($t['keterangan_selesai'] ?: $t['rekomendasi'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                        <?php endif; ?>

                        <div class="task-actions">
                            <button class="btn btn-primary" onclick="openCompleteModal(<?php echo intval($t['id']); ?>, '<?php echo htmlspecialchars($t['nama_perkebunan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>')">
                                <i class="fas fa-paper-plane"></i> Laporkan Penyelesaian Perbaikan
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ═══ TAB: SELESAI ═══ -->
        <div id="content-selesai" class="tab-content" style="display:none;">
            <div class="cards-grid">
                <?php if (empty($laporan_selesai)): ?>
                <div class="empty-state">
                    <i class="fas fa-hourglass-start"></i>
                    <h3>Belum ada laporan selesai</h3>
                    <p>Laporan yang telah Anda selesaikan akan muncul di sini.</p>
                </div>
                <?php else: ?>
                    <?php foreach ($laporan_selesai as $t): ?>
                    <div class="task-card status-selesai">
                        <div class="task-header">
                            <div>
                                <div class="task-title" style="color:rgba(255,255,255,0.75);">🌿 <?php echo htmlspecialchars($t['nama_perkebunan'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="task-meta">
                                    <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($t['daerah'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span><i class="fas fa-calendar-check"></i> Selesai: <?php echo htmlspecialchars($t['tanggal_selesai'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </div>
                            <span class="badge" style="background:rgba(140,235,127,0.12); border:1px solid rgba(140,235,127,0.3); color:#8ceb7f;">✓ Selesai</span>
                        </div>

                        <div class="task-desc" style="color:rgba(255,255,255,0.5);"><?php echo nl2br(htmlspecialchars($t['deskripsi'] ?? '—', ENT_QUOTES, 'UTF-8')); ?></div>

                        <div class="task-selesai-info">
                            <strong style="font-size:0.73rem; color:#8ceb7f; display:block; margin-bottom:4px;"><i class="fas fa-check-double"></i> Laporan Penyelesaian:</strong>
                            <?php if (!empty($t['keterangan_selesai'])): ?>
                            <div style="margin-bottom:4px;"><?php echo nl2br(htmlspecialchars($t['keterangan_selesai'], ENT_QUOTES, 'UTF-8')); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($t['jenis_tindakan'])): ?>
                            <div style="font-size:0.78rem; color:rgba(255,255,255,0.5); margin-bottom:2px;"><i class="fas fa-tools"></i> Tindakan: <?php echo htmlspecialchars($t['jenis_tindakan'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($t['kondisi_akhir'])): ?>
                            <?php
                            $kond = $t['kondisi_akhir'];
                            $kondLabel = ['baik' => '✅ Baik', 'cukup_baik' => '🟡 Cukup Baik', 'perlu_tindak_lanjut' => '⚠️ Perlu Tindak Lanjut'];
                            ?>
                            <div style="font-size:0.78rem; color:rgba(255,255,255,0.5);"><i class="fas fa-clipboard-check"></i> Kondisi Akhir: <?php echo $kondLabel[$kond] ?? $kond; ?></div>
                            <?php endif; ?>
                        </div>

                        <div style="margin-top: 14px; display: flex; justify-content: flex-end;">
                            <button class="btn btn-sm btn-ghost" style="color: #ff5252; border: 1px solid rgba(255, 82, 82, 0.25); background: rgba(255, 82, 82, 0.05); padding: 7px 14px; font-size: 0.76rem; border-radius: 6px; cursor: pointer; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onclick="deleteLaporan(<?php echo $t['id']; ?>, '<?php echo htmlspecialchars($t['nama_perkebunan'] ?? 'Kebun', ENT_QUOTES, 'UTF-8'); ?>')" onmouseover="this.style.background='rgba(255, 82, 82, 0.15)'" onmouseout="this.style.background='rgba(255, 82, 82, 0.05)'">
                                <i class="fas fa-trash-can"></i> Hapus Laporan
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div><!-- end admin-main -->
</div><!-- end admin-layout -->

<!-- ═══ MODAL: TERIMA LAPORAN ═══ -->
<div id="acceptModal" class="modal-overlay">
    <div class="modal" style="max-width:420px;">
        <button class="modal-close" onclick="closeModal('acceptModal')"><i class="fas fa-times"></i></button>
        <div class="modal-title"><i class="fas fa-hand-paper" style="color:#ff9800;"></i> Terima Laporan</div>
        <div class="modal-subtitle">Kebun: <strong id="accept-kebun-name" style="color:#fff;"></strong></div>
        <p style="font-size:0.84rem; color:rgba(255,255,255,0.6); margin-bottom:20px;">
            Dengan menerima laporan ini, status akan berubah menjadi <strong style="color:#ff9800;">"Dikerjakan"</strong> dan laporan akan muncul di tab Dikerjakan.
        </p>
        <div class="modal-actions">
            <button class="btn btn-ghost" onclick="closeModal('acceptModal')"><i class="fas fa-times"></i> Batal</button>
            <button class="btn btn-warning" onclick="confirmAccept()" id="acceptBtn">
                <i class="fas fa-hand-paper"></i> Ya, Terima Laporan
            </button>
        </div>
    </div>
</div>

<!-- ═══ MODAL: FORM PENYELESAIAN DETAIL ═══ -->
<div id="completeModal" class="modal-overlay">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('completeModal')"><i class="fas fa-times"></i></button>
        <div class="modal-title"><i class="fas fa-clipboard-check" style="color:#8ceb7f;"></i> Laporkan Penyelesaian Perbaikan</div>
        <div class="modal-subtitle">Kebun: <strong id="modal-kebun-name" style="color:#fff;"></strong></div>

        <form id="completeForm" onsubmit="submitCompletion(event)">
            <input type="hidden" name="action" value="complete_observasi_detail">
            <input type="hidden" id="complete_id" name="id">

            <div class="form-group">
                <label for="tanggal_selesai"><i class="fas fa-calendar-check"></i> Tanggal Selesai Perbaikan</label>
                <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
            </div>

            <div class="form-group">
                <label><i class="fas fa-camera"></i> Foto Bukti Penyelesaian (Real-time) <span style="color:#ff6b6b;">*</span></label>
                <div style="margin-top: 6px; display: flex; flex-direction: column; gap: 10px;">
                    <!-- Tombol untuk membuka kamera -->
                    <button type="button" class="btn btn-ghost" id="btn_buka_kamera" style="border: 1px dashed rgba(140,235,127,0.5); color: #8ceb7f; padding: 14px; background: rgba(140,235,127,0.05);" onclick="startCamera()">
                        <i class="fas fa-camera-retro" style="font-size: 1.5rem; display: block; margin-bottom: 6px;"></i>
                        Buka Kamera Saat Ini
                    </button>
                    
                    <!-- Live Camera Feed -->
                    <div id="camera_container" style="display:none; position:relative; border-radius:8px; overflow:hidden; border:2px solid #8ceb7f; background:#000;">
                        <video id="camera_feed" autoplay playsinline style="width: 100%; max-height: 400px; display: block; object-fit: cover;"></video>
                        <button type="button" id="btn_snap_foto" onclick="snapPhoto()" style="position:absolute; bottom:15px; left:50%; transform:translateX(-50%); background:#8ceb7f; color:#0d1e13; border:none; border-radius:30px; padding:10px 20px; font-weight:700; cursor:pointer; box-shadow:0 4px 10px rgba(0,0,0,0.3); font-size:1rem; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-camera"></i> Jepret Foto
                        </button>
                        <button type="button" onclick="stopCamera()" style="position:absolute; top:10px; right:10px; background:rgba(0,0,0,0.65); color:#fff; border:none; border-radius:50%; width:34px; height:34px; cursor:pointer; display:flex; align-items:center; justify-content:center;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <!-- Hidden input untuk menampung base64 foto (akan disubmit ke PHP) -->
                    <input type="hidden" name="foto_penyelesaian" id="foto_penyelesaian" required>
                    
                    <!-- Container Preview Hasil Foto -->
                    <div id="foto_preview_container" style="display:none; position:relative; border-radius:8px; overflow:hidden; border:2px solid #8ceb7f; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
                        <img id="foto_preview" style="width: 100%; display: block;" alt="Preview Foto">
                        <button type="button" onclick="retakePhoto()" title="Ulangi Foto" style="position:absolute; top:10px; right:10px; background:rgba(0,0,0,0.65); color:#fff; border:none; border-radius:50%; width:34px; height:34px; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:0.2s;">
                            <i class="fas fa-trash-can"></i>
                        </button>
                    </div>
                    <!-- Canvas tersembunyi untuk proses watermark timestamp -->
                    <canvas id="foto_canvas" style="display:none;"></canvas>
                </div>
            </div>


            <div class="form-group">
                <label for="jenis_tindakan"><i class="fas fa-tools"></i> Jenis Tindakan yang Dilakukan</label>
                <select name="jenis_tindakan" id="jenis_tindakan" class="form-control">
                    <option value="">— Pilih Jenis Tindakan —</option>
                    <option value="Penyemprotan pestisida">Penyemprotan pestisida</option>
                    <option value="Pemangkasan tanaman">Pemangkasan tanaman</option>
                    <option value="Pemberian pupuk">Pemberian pupuk</option>
                    <option value="Penanaman ulang">Penanaman ulang</option>
                    <option value="Rehabilitasi lahan">Rehabilitasi lahan</option>
                    <option value="Drainase / pengelolaan air">Drainase / pengelolaan air</option>
                    <option value="Perbaikan infrastruktur">Perbaikan infrastruktur</option>
                    <option value="Konsultasi teknis">Konsultasi teknis</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>

            <div class="form-group">
                <label for="keterangan_selesai"><i class="fas fa-file-alt"></i> Laporan Perbaikan Lengkap <span style="color:#ff6b6b;">*</span></label>
                <textarea name="keterangan_selesai" id="keterangan_selesai" class="form-control" rows="5"
                    placeholder="Tuliskan detail tindakan yang telah dilakukan, material yang digunakan, perkiraan dampak, dan catatan penting lainnya..." required></textarea>
            </div>

            <div class="modal-section-label"><i class="fas fa-clipboard-check"></i> Kondisi Akhir Perkebunan</div>
            <div class="kondisi-grid" style="margin-bottom:16px;">
                <div class="kondisi-option">
                    <input type="radio" name="kondisi_akhir" id="kondisi_baik" value="baik" checked>
                    <label for="kondisi_baik"><i class="fas fa-check-circle" style="color:#8ceb7f;"></i> Baik</label>
                </div>
                <div class="kondisi-option">
                    <input type="radio" name="kondisi_akhir" id="kondisi_cukup" value="cukup_baik">
                    <label for="kondisi_cukup"><i class="fas fa-minus-circle" style="color:#ff9800;"></i> Cukup Baik</label>
                </div>
                <div class="kondisi-option">
                    <input type="radio" name="kondisi_akhir" id="kondisi_lanjut" value="perlu_tindak_lanjut">
                    <label for="kondisi_lanjut"><i class="fas fa-exclamation-circle" style="color:#ff5252;"></i> Perlu Tindak Lanjut</label>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('completeModal')"><i class="fas fa-times"></i> Batal</button>
                <button type="submit" class="btn btn-primary" id="completeBtn">
                    <i class="fas fa-paper-plane"></i> Kirim Laporan Penyelesaian
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// ─── Tab Switcher ───────────────────────────────────
function switchTab(tab, btn) {
    document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('content-' + tab).style.display = 'block';
    btn.classList.add('active');
}

// ─── Modal Helpers ─────────────────────────────────
function closeModal(id) {
    document.getElementById(id).classList.remove('open');
}

// ─── Terima Laporan ────────────────────────────────
let pendingAcceptId = null;

function acceptLaporan(id, kebunName) {
    pendingAcceptId = id;
    document.getElementById('accept-kebun-name').textContent = kebunName;
    document.getElementById('acceptModal').classList.add('open');
}

function confirmAccept() {
    if (!pendingAcceptId) return;
    const btn = document.getElementById('acceptBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';

    const fd = new FormData();
    fd.append('action', 'accept_observasi');
    fd.append('id', pendingAcceptId);

    fetch('sig-handler.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeModal('acceptModal');
                showToast('✅ ' + data.message, 'success');
                setTimeout(() => location.reload(), 1200);
            } else {
                showToast('❌ ' + (data.message || 'Gagal menerima laporan'), 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-hand-paper"></i> Ya, Terima Laporan';
            }
        })
        .catch(() => {
            showToast('❌ Terjadi kesalahan koneksi.', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-hand-paper"></i> Ya, Terima Laporan';
        });
}

// ─── Selesaikan Laporan ────────────────────────────
function openCompleteModal(id, kebunName) {
    document.getElementById('complete_id').value = id;
    document.getElementById('modal-kebun-name').textContent = kebunName;
    document.getElementById('keterangan_selesai').value = '';
    document.getElementById('jenis_tindakan').selectedIndex = 0;
    document.getElementById('kondisi_baik').checked = true;
    document.getElementById('completeModal').classList.add('open');
}

function submitCompletion(event) {
    event.preventDefault();
    const form = document.getElementById('completeForm');
    const btn = document.getElementById('completeBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';

    fetch('sig-handler.php', { method: 'POST', body: new FormData(form) })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeModal('completeModal');
                showToast('✅ ' + data.message, 'success');
                setTimeout(() => location.reload(), 1200);
            } else {
                showToast('❌ ' + (data.message || 'Gagal mengirim laporan'), 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Laporan Penyelesaian';
            }
        })
        .catch(() => {
            showToast('❌ Terjadi kesalahan koneksi.', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Laporan Penyelesaian';
        });
}

// ─── Proses Kamera WebRTC & Foto Timestamp Real-Time ─────────────────────
let cameraStream = null;

async function startCamera() {
    const btnBuka = document.getElementById('btn_buka_kamera');
    const container = document.getElementById('camera_container');
    const video = document.getElementById('camera_feed');
    
    try {
        btnBuka.innerHTML = '<i class="fas fa-spinner fa-spin" style="font-size: 1.5rem; display: block; margin-bottom: 6px;"></i> Membuka Kamera...';
        btnBuka.disabled = true;

        // Minta akses kamera (prioritas kamera belakang)
        cameraStream = await navigator.mediaDevices.getUserMedia({ 
            video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } },
            audio: false 
        });
        
        video.srcObject = cameraStream;
        await video.play();
        
        btnBuka.style.display = 'none';
        container.style.display = 'block';
    } catch (err) {
        console.error("Akses kamera gagal: ", err);
        showToast('❌ Gagal mengakses kamera. Pastikan izin kamera diberikan.', 'error');
        btnBuka.innerHTML = '<i class="fas fa-camera-retro" style="font-size: 1.5rem; display: block; margin-bottom: 6px;"></i> Coba Buka Kamera Lagi';
        btnBuka.disabled = false;
    }
}

function stopCamera() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
    }
    document.getElementById('camera_container').style.display = 'none';
    
    // Jika foto belum diambil, kembalikan tombol Buka Kamera
    if (!document.getElementById('foto_penyelesaian').value) {
        const btnBuka = document.getElementById('btn_buka_kamera');
        btnBuka.style.display = 'block';
        btnBuka.innerHTML = '<i class="fas fa-camera-retro" style="font-size: 1.5rem; display: block; margin-bottom: 6px;"></i> Buka Kamera Saat Ini';
        btnBuka.disabled = false;
    }
}

function snapPhoto() {
    const video = document.getElementById('camera_feed');
    const canvas = document.getElementById('foto_canvas');
    const ctx = canvas.getContext('2d');
    
    if (!video.videoWidth) return;

    // Set ukuran canvas sama dengan dimensi asli video
    const width = video.videoWidth;
    const height = video.videoHeight;
    canvas.width = width;
    canvas.height = height;

    // Gambar frame saat ini dari video ke canvas
    ctx.drawImage(video, 0, 0, width, height);

    // Buat Timestamp (waktu saat ini)
    const now = new Date();
    const optionsDate = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const dateStr = now.toLocaleDateString('id-ID', optionsDate);
    const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    const timestamp = `${dateStr} - ${timeStr} WITA`;

    // Kalkulasi ukuran teks proporsional dengan resolusi kamera
    const scale = Math.max(1, width / 800); 
    const barHeight = 80 * scale;
    
    // Tambahkan watermark blok semi-transparan di bagian bawah
    ctx.fillStyle = 'rgba(0, 0, 0, 0.55)';
    ctx.fillRect(0, height - barHeight, width, barHeight);

    // Tambahkan teks watermark
    ctx.fillStyle = '#ffffff';
    ctx.textAlign = 'left';
    ctx.shadowColor = "rgba(0,0,0,0.8)";
    ctx.shadowBlur = 4 * scale;
    
    // Baris 1: Judul
    ctx.font = `bold ${24 * scale}px "Segoe UI", Arial, sans-serif`;
    ctx.fillText('📷 Bukti Penyelesaian Perbaikan', 20 * scale, height - (44 * scale));
    
    // Baris 2: Waktu
    ctx.font = `${18 * scale}px "Segoe UI", Arial, sans-serif`;
    ctx.fillStyle = '#8ceb7f';
    ctx.fillText('🕒 ' + timestamp, 20 * scale, height - (15 * scale));
    
    ctx.shadowBlur = 0; // reset shadow

    // Konversi canvas ke string Base64 (JPEG)
    const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
    
    // Set nilai ke input hidden dan tampilkan preview
    document.getElementById('foto_penyelesaian').value = dataUrl;
    document.getElementById('foto_preview').src = dataUrl;
    
    // Matikan kamera dan tampilkan hasil
    stopCamera();
    document.getElementById('foto_preview_container').style.display = 'block';
}

function retakePhoto() {
    document.getElementById('foto_penyelesaian').value = '';
    document.getElementById('foto_preview_container').style.display = 'none';
    startCamera(); // Langsung buka kamera lagi
}


// ─── Hapus Laporan ─────────────────────────────────
function deleteLaporan(id, kebunName) {
    if (!confirm(`Apakah Anda yakin ingin menghapus laporan kendala/observasi untuk "${kebunName}" ini secara permanen?\nTindakan ini akan menghapus data laporan dari sistem.`)) {
        return;
    }
    
    const fd = new FormData();
    fd.append('action', 'delete_observasi');
    fd.append('id', id);
    
    fetch('sig-handler.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('✅ ' + data.message, 'success');
                setTimeout(() => location.reload(), 1200);
            } else {
                showToast('❌ ' + (data.message || 'Gagal menghapus laporan'), 'error');
            }
        })
        .catch(() => {
            showToast('❌ Terjadi kesalahan koneksi.', 'error');
        });
}

// ─── Toast Notification ────────────────────────────
function showToast(msg, type = 'success') {
    const el = document.createElement('div');
    el.textContent = msg;
    Object.assign(el.style, {
        position: 'fixed', bottom: '28px', left: '50%',
        transform: 'translateX(-50%)',
        background: type === 'success' ? 'rgba(13,45,20,0.97)' : 'rgba(45,13,13,0.97)',
        border: '1px solid ' + (type === 'success' ? 'rgba(140,235,127,0.3)' : 'rgba(255,82,82,0.3)'),
        color: type === 'success' ? '#8ceb7f' : '#ff6b6b',
        padding: '12px 22px', borderRadius: '10px', fontWeight: '600',
        fontSize: '0.88rem', zIndex: '99999',
        boxShadow: '0 8px 24px rgba(0,0,0,0.4)',
        transition: 'opacity 0.3s', whiteSpace: 'nowrap'
    });
    document.body.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }, 3000);
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
        if (e.target === overlay) overlay.classList.remove('open');
    });
});
</script>
</body>
</html>
