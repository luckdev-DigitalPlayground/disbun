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

$petugas_id = intval($userInfo['id'] ?? 0);
$petugas_nama = $userInfo['nama_lengkap'] ?: ($userInfo['username'] ?? 'Petugas');

// Statistik
$stats = [];
try { $stats = DatabaseMySQL::getKendalaStatsForPetugas($petugas_id); } catch(Exception $e) {}
$stats = array_merge(['baru' => 0, 'dikerjakan' => 0, 'selesai' => 0, 'tinggi' => 0, 'total' => 0], $stats);

// Laporan penugasan
$laporan_terbaru = [];
try { $laporan_terbaru = DatabaseMySQL::getAllObservasiForPetugas($petugas_id); } catch(Exception $e) {}
$laporan_baru = array_filter($laporan_terbaru, fn($l) => ($l['status'] ?? 'baru') === 'baru');
$laporan_dikerjakan = array_filter($laporan_terbaru, fn($l) => ($l['status'] ?? '') === 'dikerjakan');
$laporan_selesai = array_filter($laporan_terbaru, fn($l) => ($l['status'] ?? '') === 'selesai');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Petugas — Disbun Sulut</title>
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
            padding: 32px 36px 60px;
            position: relative; color: #fff; overflow-y: auto;
        }
        .admin-main::before {
            content: ''; position: fixed; top: 0; left: 240px; right: 0; bottom: 0;
            background: radial-gradient(circle at 80% 5%, rgba(79, 195, 98, 0.06) 0%, transparent 55%);
            pointer-events: none; z-index: 0;
        }
        .admin-main > * { position: relative; z-index: 1; }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, rgba(47,143,70,0.18) 0%, rgba(90,184,108,0.08) 100%);
            border: 1px solid rgba(90,184,108,0.22);
            border-radius: 18px; padding: 28px 32px;
            display: flex; align-items: center; gap: 20px;
            margin-bottom: 28px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.15);
        }
        .welcome-avatar {
            width: 60px; height: 60px; border-radius: 16px;
            background: linear-gradient(135deg, #2f8f46, #5ab86c);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(47,143,70,0.3);
        }
        .welcome-text h1 { font-size: 1.5rem; font-weight: 800; margin: 0 0 4px; }
        .welcome-text p { font-size: 0.88rem; color: rgba(255,255,255,0.55); margin: 0; }

        /* Stat Cards */
        .stats-grid {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.07);
            border-radius: 14px; padding: 20px;
            display: flex; flex-direction: column; gap: 8px;
            transition: transform 0.2s ease, border-color 0.2s;
            cursor: default;
        }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card.red { border-color: rgba(255,82,82,0.25); }
        .stat-card.orange { border-color: rgba(255,152,0,0.25); }
        .stat-card.green { border-color: rgba(140,235,127,0.25); }
        .stat-card.blue { border-color: rgba(100,181,246,0.25); }
        .stat-icon {
            width: 40px; height: 40px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
        }
        .stat-icon.red { background: rgba(255,82,82,0.1); color: #ff5252; }
        .stat-icon.orange { background: rgba(255,152,0,0.1); color: #ff9800; }
        .stat-icon.green { background: rgba(140,235,127,0.12); color: #8ceb7f; }
        .stat-icon.blue { background: rgba(100,181,246,0.1); color: #64b5f6; }
        .stat-value { font-size: 2.2rem; font-weight: 800; line-height: 1; }
        .stat-label { font-size: 0.8rem; color: rgba(255,255,255,0.5); font-weight: 500; }

        /* Section */
        .section-title {
            display: flex; align-items: center; gap: 10px;
            font-size: 1rem; font-weight: 700; margin: 0 0 16px;
        }
        .section-title i { color: #8ceb7f; }

        /* Cards Grid */
        .laporan-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 16px; margin-bottom: 32px;
        }

        .laporan-card {
            background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.07);
            border-radius: 14px; padding: 18px;
            display: flex; flex-direction: column; gap: 10px;
            transition: all 0.25s ease;
        }
        .laporan-card:hover { transform: translateY(-3px); border-color: rgba(140,235,127,0.2); box-shadow: 0 8px 24px rgba(0,0,0,0.15); }
        .laporan-card.baru { border-left: 3px solid #ff5252; }
        .laporan-card.dikerjakan { border-left: 3px solid #ff9800; }
        .laporan-card.selesai { border-left: 3px solid #8ceb7f; }

        .card-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
        .card-title { font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0; }
        .card-meta { font-size: 0.76rem; color: rgba(255,255,255,0.45); margin-top: 3px; }

        .badge-status {
            padding: 3px 10px; border-radius: 99px;
            font-size: 0.72rem; font-weight: 700; white-space: nowrap;
        }
        .badge-baru { background: rgba(255,82,82,0.1); border: 1px solid rgba(255,82,82,0.3); color: #ff5252; }
        .badge-dikerjakan { background: rgba(255,152,0,0.1); border: 1px solid rgba(255,152,0,0.3); color: #ff9800; }
        .badge-selesai { background: rgba(140,235,127,0.1); border: 1px solid rgba(140,235,127,0.3); color: #8ceb7f; }
        .badge-tinggi { background: rgba(255,82,82,0.08); border: 1px solid rgba(255,82,82,0.2); color: #ff5252; }
        .badge-sedang { background: rgba(255,152,0,0.08); border: 1px solid rgba(255,152,0,0.2); color: #ff9800; }
        .badge-rendah { background: rgba(140,235,127,0.08); border: 1px solid rgba(140,235,127,0.2); color: #8ceb7f; }

        .card-desc { font-size: 0.83rem; color: rgba(255,255,255,0.65); line-height: 1.5; }
        .card-actions { display: flex; gap: 8px; margin-top: 4px; }
        .btn-sm {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 7px 14px; border-radius: 8px; font-size: 0.8rem;
            font-weight: 600; cursor: pointer; border: none;
            font-family: inherit; transition: all 0.2s; text-decoration: none; color: #fff;
        }
        .btn-green { background: #2f8f46; }
        .btn-green:hover { background: #3fa658; transform: translateY(-1px); }
        .btn-ghost { background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); }
        .btn-ghost:hover { background: rgba(255,255,255,0.12); }

        .empty-state {
            text-align: center; padding: 40px 20px;
            color: rgba(255,255,255,0.35); grid-column: 1 / -1;
        }
        .empty-state i { font-size: 2rem; margin-bottom: 10px; display: block; }

        /* Quick Links */
        .quick-links { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-bottom: 28px; }
        .quick-link {
            display: flex; align-items: center; gap: 14px;
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.07);
            border-radius: 12px; padding: 16px 20px;
            text-decoration: none; color: #fff;
            transition: all 0.2s ease;
        }
        .quick-link:hover { background: rgba(255,255,255,0.07); border-color: rgba(140,235,127,0.2); transform: translateY(-2px); }
        .quick-link-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
        .quick-link-text strong { display: block; font-size: 0.9rem; font-weight: 700; }
        .quick-link-text span { font-size: 0.77rem; color: rgba(255,255,255,0.45); }

        @media (max-width: 900px) {
            .admin-layout { grid-template-columns: 1fr; }
            .admin-main::before { left: 0; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .quick-links { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

        <div class="admin-main">

            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div class="welcome-avatar">🌿</div>
                <div class="welcome-text">
                    <h1>Selamat Datang, <?php echo htmlspecialchars($petugas_nama, ENT_QUOTES, 'UTF-8'); ?>!</h1>
                    <p><i class="fas fa-calendar-alt"></i> <?php echo date('l, d F Y'); ?> &nbsp;·&nbsp; <i class="fas fa-hard-hat"></i> Petugas Lapangan Disbun Sulut</p>
                </div>
                <?php if ($stats['baru'] > 0 || $stats['dikerjakan'] > 0): ?>
                <div style="margin-left:auto; background: rgba(255,152,0,0.12); border: 1px solid rgba(255,152,0,0.3); border-radius: 12px; padding: 12px 18px; text-align:center; flex-shrink:0;">
                    <div style="font-size:2rem; font-weight:800; color:#ff9800; line-height:1;"><?php echo ($stats['baru'] + $stats['dikerjakan']); ?></div>
                    <div style="font-size:0.75rem; color:rgba(255,152,0,0.85);">Penugasan Aktif!</div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card red">
                    <div class="stat-icon red"><i class="fas fa-inbox"></i></div>
                    <div class="stat-value" style="color:#ff5252;"><?php echo $stats['baru']; ?></div>
                    <div class="stat-label">Penugasan Baru</div>
                </div>
                <div class="stat-card orange">
                    <div class="stat-icon orange"><i class="fas fa-tools"></i></div>
                    <div class="stat-value" style="color:#ff9800;"><?php echo $stats['dikerjakan']; ?></div>
                    <div class="stat-label">Sedang Dikerjakan</div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-value" style="color:#8ceb7f;"><?php echo $stats['selesai']; ?></div>
                    <div class="stat-label">Tugas Selesai</div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-icon blue"><i class="fas fa-exclamation-circle"></i></div>
                    <div class="stat-value" style="color:#64b5f6;"><?php echo $stats['tinggi']; ?></div>
                    <div class="stat-label">Prioritas Tinggi</div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="quick-links">
                <a href="petugas-tugas.php" class="quick-link">
                    <div class="quick-link-icon" style="background:rgba(255,152,0,0.12); color:#ff9800;"><i class="fas fa-tasks"></i></div>
                    <div class="quick-link-text">
                        <strong>Laporan Kendala</strong>
                        <span>Lihat semua laporan yang ditugaskan</span>
                    </div>
                    <i class="fas fa-chevron-right" style="margin-left:auto; opacity:0.3;"></i>
                </a>
                <a href="sig-peta.php" class="quick-link">
                    <div class="quick-link-icon" style="background:rgba(140,235,127,0.1); color:#8ceb7f;"><i class="fas fa-map-marked-alt"></i></div>
                    <div class="quick-link-text">
                        <strong>Peta SIG</strong>
                        <span>Lihat peta lokasi perkebunan</span>
                    </div>
                    <i class="fas fa-chevron-right" style="margin-left:auto; opacity:0.3;"></i>
                </a>
            </div>

            <!-- Laporan Baru Dari Admin -->
            <?php if (!empty($laporan_baru)): ?>
            <div class="section-title"><i class="fas fa-inbox" style="color:#ff5252;"></i> Penugasan Baru dari Admin</div>
            <div class="laporan-grid">
                <?php foreach (array_slice(iterator_to_array(new ArrayIterator(array_values($laporan_baru))), 0, 4) as $l): ?>
                <div class="laporan-card baru">
                    <div class="card-header">
                        <div>
                            <div class="card-title">🌿 <?php echo htmlspecialchars($l['nama_perkebunan'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="card-meta"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($l['daerah'] ?? '—', ENT_QUOTES, 'UTF-8'); ?> &nbsp;·&nbsp; <?php echo htmlspecialchars($l['tanggal_observasi'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <span class="badge-status badge-<?php echo htmlspecialchars($l['tingkat_keparahan'] ?? 'sedang', ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo ucfirst($l['tingkat_keparahan'] ?? 'sedang'); ?>
                        </span>
                    </div>
                    <div class="card-desc"><?php echo htmlspecialchars(mb_strimwidth($l['deskripsi'] ?? '—', 0, 100, '...'), ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="card-actions">
                        <a href="petugas-tugas.php" class="btn-sm btn-green"><i class="fas fa-check"></i> Kerjakan</a>
                        <a href="petugas-tugas.php" class="btn-sm btn-ghost"><i class="fas fa-eye"></i> Detail</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Laporan Dikerjakan (Penugasan Admin) -->
            <?php if (!empty($laporan_dikerjakan)): ?>
            <div class="section-title"><i class="fas fa-tools" style="color:#ff9800;"></i> Sedang Dikerjakan</div>
            <div class="laporan-grid">
                <?php foreach (array_slice(iterator_to_array(new ArrayIterator(array_values($laporan_dikerjakan))), 0, 4) as $l): ?>
                <div class="laporan-card dikerjakan">
                    <div class="card-header">
                        <div>
                            <div class="card-title">🌿 <?php echo htmlspecialchars($l['nama_perkebunan'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="card-meta"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($l['daerah'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <span class="badge-status badge-dikerjakan">Dikerjakan</span>
                    </div>
                    <div class="card-desc"><?php echo htmlspecialchars(mb_strimwidth($l['deskripsi'] ?? '—', 0, 100, '...'), ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="card-actions">
                        <a href="petugas-tugas.php" class="btn-sm btn-green"><i class="fas fa-paper-plane"></i> Selesaikan</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Empty State jika tidak ada penugasan aktif -->
            <?php if (empty($laporan_baru) && empty($laporan_dikerjakan)): ?>
            <div style="text-align:center; padding: 60px 20px; color: rgba(255,255,255,0.35);">
                <i class="fas fa-clipboard-check" style="font-size:3rem; color:rgba(140,235,127,0.3); margin-bottom:16px; display:block;"></i>
                <h3 style="color:#fff; margin-bottom:8px;">Tidak ada penugasan aktif dari Admin</h3>
                <p>Semua penugasan penanganan kebun telah selesai atau sedang diverifikasi oleh Admin. Pantau terus Peta SIG untuk informasi lokasi terbaru.</p>
                <a href="sig-peta.php" class="btn-sm btn-green" style="display:inline-flex; margin-top:16px;"><i class="fas fa-map"></i> Buka Peta SIG</a>
            </div>
            <?php endif; ?>

        </div><!-- end admin-main -->
    </div><!-- end admin-layout -->
</body>
</html>
