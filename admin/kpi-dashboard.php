<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: sig-peta.php');
    exit();
}

require_once __DIR__ . '/../includes/database-mysql.php';

$pageTitle = 'Dashboard KPI & Rekap Laporan';
$stats = DatabaseMySQL::getStatistikPerkebunan();
$perDaerah = DatabaseMySQL::getStatistikPerDaerah();
$allDaerah = DatabaseMySQL::getAllDaerah();

$komoditasStats = $stats['per_komoditas'] ?? [];
$activityFile = __DIR__ . '/../data/kegiatan-lapangan.json';
$activities = [];
if (file_exists($activityFile)) {
    $raw = json_decode(file_get_contents($activityFile), true);
    if (is_array($raw)) {
        $activities = array_values($raw);
    }
}

$downloadCsv = isset($_GET['download']) && $_GET['download'] === 'csv';
if ($downloadCsv) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="Laporan-Rekap-KPI-Perkebunan-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['DINAS PERKEBUNAN DAERAH PROVINSI SULAWESI UTARA']);
    fputcsv($out, ['Laporan Ringkasan KPI dan Rekapitulasi Data Perkebunan']);
    fputcsv($out, ['Tanggal Ekspor:', date('d F Y H:i')]);
    fputcsv($out, []);
    fputcsv($out, ['[1] RINGKASAN INDIKATOR UTAMA']);
    fputcsv($out, ['Indikator', 'Nilai', 'Satuan']);
    fputcsv($out, ['Total Perkebunan terdaftar', intval($stats['total_perkebunan'] ?? 0), 'Unit Perkebunan']);
    fputcsv($out, ['Total Luas Lahan perkebunan', floatval($stats['total_luas'] ?? 0), 'Hektar (Ha)']);
    fputcsv($out, ['Perkebunan Status Aktif', intval($stats['per_status']['aktif'] ?? 0), 'Unit Perkebunan']);
    fputcsv($out, ['Perkebunan Status Idle / Terlantar', intval($stats['per_status']['idle'] ?? 0), 'Unit Perkebunan']);
    fputcsv($out, ['Perkebunan Status Rehabilitasi', intval($stats['per_status']['rehabilitasi'] ?? 0), 'Unit Perkebunan']);
    fputcsv($out, []);
    fputcsv($out, ['[2] REKAPITULASI DATA PER KOMODITAS']);
    fputcsv($out, ['Komoditas', 'Jumlah Lahan (Unit)', 'Luas Lahan (Ha)', 'Persentase Luas (%)']);
    $totalLuasCsv = floatval($stats['total_luas'] ?? 0);
    foreach ($komoditasStats as $nama => $data) {
        $luas = floatval($data['luas'] ?? 0);
        $persen = $totalLuasCsv > 0 ? round(($luas / $totalLuasCsv) * 100, 2) : 0;
        fputcsv($out, [$nama, intval($data['jumlah'] ?? 0), number_format($luas, 2, '.', ''), $persen . '%']);
    }
    fputcsv($out, []);
    fputcsv($out, ['[3] REKAPITULASI DATA PER KABUPATEN / KOTA']);
    fputcsv($out, ['Kabupaten / Kota', 'Jumlah Lahan (Unit)', 'Total Luas Lahan (Ha)', 'Lahan Aktif', 'Lahan Idle', 'Lahan Rehabilitasi']);
    foreach ($perDaerah as $daerahName => $dStats) {
        fputcsv($out, [
            $daerahName,
            intval($dStats['jumlah'] ?? 0),
            number_format(floatval($dStats['total_luas'] ?? 0), 2, '.', ''),
            intval($dStats['aktif'] ?? 0),
            intval($dStats['idle'] ?? 0),
            intval($dStats['rehabilitasi'] ?? 0)
        ]);
    }
    fclose($out);
    exit;
}

$totalPerkebunan = intval($stats['total_perkebunan'] ?? 0);
$totalLuas = floatval($stats['total_luas'] ?? 0);
$aktif = intval(($stats['per_status']['aktif'] ?? 0));
$idle = intval(($stats['per_status']['idle'] ?? 0));
$rehab = intval(($stats['per_status']['rehabilitasi'] ?? 0));
$persenAktif = $totalPerkebunan > 0 ? round(($aktif / $totalPerkebunan) * 100, 1) : 0;
$persenIdle  = $totalPerkebunan > 0 ? round(($idle  / $totalPerkebunan) * 100, 1) : 0;
$persenRehab = $totalPerkebunan > 0 ? round(($rehab / $totalPerkebunan) * 100, 1) : 0;

$completedActivities  = 0;
$ongoingActivities    = 0;
$scheduledActivities  = 0;
foreach ($activities as $item) {
    $status = strtolower((string)($item['status'] ?? ''));
    if ($status === 'selesai') {
        $completedActivities++;
    } elseif (str_contains($status, 'berjalan')) {
        $ongoingActivities++;
    } else {
        $scheduledActivities++;
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> – Disbunda Sulut</title>
    <meta name="description" content="Dashboard KPI dan rekapitulasi data perkebunan Sulawesi Utara" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css" />
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --sidebar-w:  256px;
            --topbar-h:   64px;
            --bg:         #0b1e12;
            --bg-card:    rgba(255,255,255,0.035);
            --bg-card-h:  rgba(255,255,255,0.06);
            --border:     rgba(255,255,255,0.07);
            --border-g:   rgba(76,175,112,0.22);
            --green-400:  #4caf70;
            --green-500:  #2f8f46;
            --green-600:  #236b35;
            --green-700:  #1a5029;
            --gold:       #e8c55a;
            --red:        #ff6b6b;
            --blue:       #63b3ed;
            --teal:       #4fd1c5;
            --text:       #e8f2e9;
            --text-muted: #7a957c;
            --radius:     14px;
            --radius-sm:  10px;
            --shadow-g:   0 8px 32px rgba(47,143,70,0.25);
        }

        html, body {
            font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ══ LAYOUT ══════════════════════════════════ */
        .admin-layout {
            display: grid;
            grid-template-columns: var(--sidebar-w) 1fr;
            min-height: 100vh;
            align-items: start;
        }

        /* ══ TOPBAR ══════════════════════════════════ */
        .topbar {
            position: fixed;
            top: 0; left: var(--sidebar-w); right: 0;
            height: var(--topbar-h);
            background: rgba(11,30,18,0.88);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            z-index: 100;
            gap: 16px;
        }

        .topbar-left { display: flex; flex-direction: column; gap: 2px; }

        .topbar-eyebrow {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--green-400);
        }

        .topbar-title {
            font-size: 1rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.02em;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .topbar-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 14px;
            border-radius: var(--radius-sm);
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
            white-space: nowrap;
        }

        .topbar-btn--back {
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border);
            color: var(--text);
        }
        .topbar-btn--back:hover {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }

        .topbar-btn--csv {
            background: rgba(76,175,112,0.15);
            border: 1px solid rgba(76,175,112,0.25);
            color: var(--green-400);
        }
        .topbar-btn--csv:hover {
            background: rgba(76,175,112,0.25);
            color: #fff;
        }

        .topbar-btn--pdf {
            background: linear-gradient(135deg, var(--green-500), var(--green-700));
            color: #fff;
            box-shadow: 0 4px 14px rgba(47,143,70,0.3);
        }
        .topbar-btn--pdf:hover {
            filter: brightness(1.1);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(47,143,70,0.4);
        }

        /* ══ MAIN ════════════════════════════════════ */
        .admin-main {
            grid-column: 2;
            padding: calc(var(--topbar-h) + 32px) 32px 48px;
            position: relative;
            min-height: 100vh;
        }

        .admin-main::before {
            content: '';
            position: fixed;
            top: 0; left: var(--sidebar-w); right: 0; bottom: 0;
            background:
                radial-gradient(ellipse 60% 50% at 80% 10%, rgba(47,143,70,0.06) 0%, transparent 70%),
                radial-gradient(ellipse 40% 40% at 10% 80%, rgba(76,175,112,0.04) 0%, transparent 60%);
            pointer-events: none;
            z-index: 0;
        }

        .admin-main > * { position: relative; z-index: 1; }

        /* ══ PAGE HEADER ═════════════════════════════ */
        .page-header {
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 1.65rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.025em;
            line-height: 1.2;
        }

        .page-header p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-top: 4px;
        }

        /* ══ SECTION LABEL ═══════════════════════════ */
        .section-label {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }

        .section-label h2 {
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-muted);
        }

        .section-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        /* ══ KPI STAT CARDS ══════════════════════════ */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 28px;
        }

        .kpi-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
        }

        .kpi-card::after {
            content: '';
            position: absolute;
            top: -20px; right: -20px;
            width: 80px; height: 80px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--kpi-glow, rgba(76,175,112,0.1)), transparent 70%);
            pointer-events: none;
        }

        .kpi-card:hover {
            border-color: var(--border-g);
            background: var(--bg-card-h);
            transform: translateY(-3px);
            box-shadow: var(--shadow-g);
        }

        .kpi-icon {
            width: 50px; height: 50px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .kpi-icon--green { background: rgba(47,143,70,0.18); color: #6ddb84; }
        .kpi-icon--teal  { background: rgba(79,209,197,0.18); color: var(--teal); --kpi-glow: rgba(79,209,197,0.1); }
        .kpi-icon--gold  { background: rgba(232,197,90,0.18); color: var(--gold); --kpi-glow: rgba(232,197,90,0.1); }
        .kpi-icon--blue  { background: rgba(99,179,237,0.18); color: var(--blue); --kpi-glow: rgba(99,179,237,0.1); }

        .kpi-info { flex: 1; min-width: 0; }

        .kpi-label {
            font-size: 0.77rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 4px;
        }

        .kpi-value {
            font-size: 1.9rem;
            font-weight: 800;
            color: #fff;
            line-height: 1;
            margin-bottom: 4px;
            letter-spacing: -0.03em;
        }

        .kpi-sub {
            font-size: 0.78rem;
            color: var(--text-muted);
        }

        /* ══ TWO-COL GRID ════════════════════════════ */
        .two-col { display: grid; grid-template-columns: 1.3fr 0.7fr; gap: 20px; margin-bottom: 20px; }
        .three-col { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px; }

        /* ══ CARD BASE ═══════════════════════════════ */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 22px;
            transition: border-color 0.2s ease;
        }

        .card:hover { border-color: var(--border-g); }

        .card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        .card-icon {
            width: 34px; height: 34px;
            border-radius: 9px;
            background: rgba(47,143,70,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            color: var(--green-400);
            flex-shrink: 0;
        }

        .card-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #fff;
            flex: 1;
        }

        /* ══ STATUS PROGRESS BARS ════════════════════ */
        .status-rows { display: flex; flex-direction: column; gap: 16px; }

        .status-item { display: flex; flex-direction: column; gap: 6px; }

        .status-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .status-name {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text);
        }

        .status-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .status-pct {
            font-size: 0.875rem;
            font-weight: 700;
            color: #fff;
        }

        .progress-track {
            width: 100%;
            height: 8px;
            background: rgba(255,255,255,0.06);
            border-radius: 999px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 1s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .progress-fill--green { background: linear-gradient(90deg, #2f8f46, #6ddb84); }
        .progress-fill--gold  { background: linear-gradient(90deg, #c9a03a, #e8c55a); }
        .progress-fill--blue  { background: linear-gradient(90deg, #2b7bc7, #63b3ed); }

        /* ══ SUMMARY PILLS ═══════════════════════════ */
        .summary-stack { display: flex; flex-direction: column; gap: 10px; }

        .summary-pill {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 16px;
            background: rgba(255,255,255,0.03);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            transition: all 0.2s ease;
        }

        .summary-pill:hover { background: var(--bg-card-h); border-color: var(--border-g); }

        .summary-pill-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .summary-pill-value {
            font-size: 1.25rem;
            font-weight: 800;
            color: #fff;
            white-space: nowrap;
        }

        /* ══ ACTIVITY BADGE PILLS ════════════════════ */
        .activity-pills {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }

        .act-pill {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 16px 10px;
            border-radius: var(--radius-sm);
            text-align: center;
        }

        .act-pill--done  { background: rgba(76,175,112,0.1);  border: 1px solid rgba(76,175,112,0.2);  }
        .act-pill--run   { background: rgba(232,197,90,0.1);   border: 1px solid rgba(232,197,90,0.2);   }
        .act-pill--plan  { background: rgba(99,179,237,0.1);   border: 1px solid rgba(99,179,237,0.2);   }

        .act-pill-num {
            font-size: 1.6rem;
            font-weight: 800;
            line-height: 1;
        }

        .act-pill--done .act-pill-num  { color: #6ddb84; }
        .act-pill--run .act-pill-num   { color: var(--gold); }
        .act-pill--plan .act-pill-num  { color: var(--blue); }

        .act-pill-label {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* ══ DATA TABLE ══════════════════════════════ */
        .table-wrap { overflow-x: auto; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }

        .data-table th {
            padding: 10px 12px;
            text-align: left;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        .data-table td {
            padding: 12px 12px;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            color: var(--text);
            vertical-align: middle;
        }

        .data-table tbody tr:last-child td { border-bottom: none; }

        .data-table tbody tr:hover td { background: rgba(255,255,255,0.025); }

        .data-table td strong { color: #fff; font-weight: 600; }

        /* Inline mini-progress in table */
        .inline-bar {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .inline-bar-track {
            flex: 1;
            height: 5px;
            background: rgba(255,255,255,0.07);
            border-radius: 999px;
            overflow: hidden;
            min-width: 60px;
        }

        .inline-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--green-500), #6ddb84);
            border-radius: 999px;
        }

        .inline-bar-pct {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--green-400);
            white-space: nowrap;
            min-width: 36px;
            text-align: right;
        }

        /* Status badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge--green  { background: rgba(76,175,112,0.12); color: #6ddb84;  border: 1px solid rgba(76,175,112,0.2); }
        .badge--gold   { background: rgba(232,197,90,0.12);  color: var(--gold); border: 1px solid rgba(232,197,90,0.2); }
        .badge--blue   { background: rgba(99,179,237,0.12);  color: var(--blue); border: 1px solid rgba(99,179,237,0.2); }
        .badge--gray   { background: rgba(255,255,255,0.06); color: var(--text-muted); border: 1px solid var(--border); }

        /* Wilayah rank number */
        .rank-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px; height: 22px;
            border-radius: 6px;
            background: rgba(255,255,255,0.06);
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            flex-shrink: 0;
        }

        .wilayah-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ══ ANIMATIONS ══════════════════════════════ */
        .fade-up {
            opacity: 0;
            transform: translateY(18px);
            animation: fadeUp 0.5s ease forwards;
        }

        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }

        .d1 { animation-delay: 0.05s; }
        .d2 { animation-delay: 0.10s; }
        .d3 { animation-delay: 0.15s; }
        .d4 { animation-delay: 0.20s; }
        .d5 { animation-delay: 0.25s; }
        .d6 { animation-delay: 0.30s; }
        .d7 { animation-delay: 0.35s; }

        /* ══ RESPONSIVE ══════════════════════════════ */
        @media (max-width: 1100px) {
            .kpi-grid { grid-template-columns: repeat(2, 1fr); }
            .two-col, .three-col { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            :root { --sidebar-w: 0px; }
            .admin-layout { grid-template-columns: 1fr; }
            .topbar { left: 0; padding: 0 16px; }
            .admin-main { padding: calc(var(--topbar-h) + 20px) 16px 40px; }
            .kpi-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .topbar .btn-label { display: none; }
        }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <!-- ══ TOPBAR ══ -->
    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-eyebrow">Monitoring &amp; Analitik</div>
            <div class="topbar-title">Dashboard KPI</div>
        </div>
        <div class="topbar-right">
            <a href="dashboard.php" class="topbar-btn topbar-btn--back">
                <i class="fas fa-arrow-left"></i>
                <span class="btn-label">Kembali</span>
            </a>
            <a href="kpi-dashboard.php?download=csv" class="topbar-btn topbar-btn--csv">
                <i class="fas fa-file-csv"></i>
                <span class="btn-label">Unduh CSV</span>
            </a>
            <a href="cetak-kpi.php" target="_blank" class="topbar-btn topbar-btn--pdf">
                <i class="fas fa-file-pdf"></i>
                <span class="btn-label">Unduh PDF</span>
            </a>
        </div>
    </div>

    <!-- ══ MAIN ══ -->
    <main class="admin-main">

        <!-- Page Header -->
        <div class="page-header fade-up d1">
            <h1>Dashboard KPI &amp; Rekap Laporan</h1>
            <p>Ringkasan indikator kinerja utama perkebunan Provinsi Sulawesi Utara &mdash; <?php echo date('d M Y'); ?></p>
        </div>

        <!-- ── KPI CARDS ── -->
        <div class="section-label fade-up d1"><h2>Indikator Utama</h2></div>
        <div class="kpi-grid fade-up d2">
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon--green"><i class="fas fa-seedling"></i></div>
                <div class="kpi-info">
                    <div class="kpi-label">Total Perkebunan</div>
                    <div class="kpi-value"><?php echo number_format($totalPerkebunan, 0, ',', '.'); ?></div>
                    <div class="kpi-sub"><?php echo number_format($totalLuas, 2, ',', '.'); ?> Ha total luas</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon--green"><i class="fas fa-circle-check"></i></div>
                <div class="kpi-info">
                    <div class="kpi-label">Aktif</div>
                    <div class="kpi-value"><?php echo number_format($aktif, 0, ',', '.'); ?></div>
                    <div class="kpi-sub"><?php echo $persenAktif; ?>% dari total perkebunan</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon--gold"><i class="fas fa-clock"></i></div>
                <div class="kpi-info">
                    <div class="kpi-label">Idle</div>
                    <div class="kpi-value"><?php echo number_format($idle, 0, ',', '.'); ?></div>
                    <div class="kpi-sub"><?php echo $persenIdle; ?>% dari total perkebunan</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon--blue"><i class="fas fa-screwdriver-wrench"></i></div>
                <div class="kpi-info">
                    <div class="kpi-label">Rehabilitasi</div>
                    <div class="kpi-value"><?php echo number_format($rehab, 0, ',', '.'); ?></div>
                    <div class="kpi-sub"><?php echo $persenRehab; ?>% dari total perkebunan</div>
                </div>
            </div>
        </div>

        <!-- ── STATUS + RINGKASAN ── -->
        <div class="section-label fade-up d3"><h2>Gambaran Umum</h2></div>
        <div class="two-col fade-up d3">
            <!-- Status Kinerja -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-chart-bar"></i></div>
                    <div class="card-title">Distribusi Status Lahan</div>
                </div>
                <div class="status-rows">
                    <div class="status-item">
                        <div class="status-meta">
                            <div class="status-name">
                                <span class="status-dot" style="background:#6ddb84;"></span>
                                Aktif
                            </div>
                            <span class="status-pct"><?php echo $persenAktif; ?>%</span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill progress-fill--green" style="width:<?php echo $persenAktif; ?>%;"></div>
                        </div>
                    </div>
                    <div class="status-item">
                        <div class="status-meta">
                            <div class="status-name">
                                <span class="status-dot" style="background:var(--gold);"></span>
                                Idle / Terlantar
                            </div>
                            <span class="status-pct"><?php echo $persenIdle; ?>%</span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill progress-fill--gold" style="width:<?php echo $persenIdle; ?>%;"></div>
                        </div>
                    </div>
                    <div class="status-item">
                        <div class="status-meta">
                            <div class="status-name">
                                <span class="status-dot" style="background:var(--blue);"></span>
                                Rehabilitasi
                            </div>
                            <span class="status-pct"><?php echo $persenRehab; ?>%</span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill progress-fill--blue" style="width:<?php echo $persenRehab; ?>%;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ringkasan & Kegiatan -->
            <div style="display:flex; flex-direction:column; gap:16px;">
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background:rgba(232,197,90,0.12); color:var(--gold);"><i class="fas fa-layer-group"></i></div>
                        <div class="card-title">Ringkasan</div>
                    </div>
                    <div class="summary-stack">
                        <div class="summary-pill">
                            <div class="summary-pill-label">Total Luas Lahan</div>
                            <div class="summary-pill-value"><?php echo number_format($totalLuas, 2, ',', '.'); ?> Ha</div>
                        </div>
                        <div class="summary-pill">
                            <div class="summary-pill-label">Jumlah Komoditas</div>
                            <div class="summary-pill-value"><?php echo count($komoditasStats); ?></div>
                        </div>
                        <div class="summary-pill">
                            <div class="summary-pill-label">Jumlah Wilayah</div>
                            <div class="summary-pill-value"><?php echo count($allDaerah); ?></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div class="card-icon" style="background:rgba(99,179,237,0.12); color:var(--blue);"><i class="fas fa-clipboard-list"></i></div>
                        <div class="card-title">Status Kegiatan</div>
                    </div>
                    <div class="activity-pills">
                        <div class="act-pill act-pill--done">
                            <div class="act-pill-num"><?php echo $completedActivities; ?></div>
                            <div class="act-pill-label">Selesai</div>
                        </div>
                        <div class="act-pill act-pill--run">
                            <div class="act-pill-num"><?php echo $ongoingActivities; ?></div>
                            <div class="act-pill-label">Berjalan</div>
                        </div>
                        <div class="act-pill act-pill--plan">
                            <div class="act-pill-num"><?php echo $scheduledActivities; ?></div>
                            <div class="act-pill-label">Terjadwal</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── REKAP KOMODITAS + KEGIATAN ── -->
        <div class="section-label fade-up d4"><h2>Rekap Data</h2></div>
        <div class="two-col fade-up d4">

            <!-- Rekap Komoditas -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-leaf"></i></div>
                    <div class="card-title">Rekap Komoditas</div>
                    <span style="font-size:0.72rem; background:rgba(47,143,70,0.12); color:var(--green-400); border:1px solid rgba(47,143,70,0.2); padding:2px 10px; border-radius:99px; font-weight:600;">
                        <?php echo count($komoditasStats); ?> komoditas
                    </span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Komoditas</th>
                                <th>Jumlah</th>
                                <th>Luas (Ha)</th>
                                <th>Porsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($komoditasStats)): ?>
                                <?php foreach ($komoditasStats as $nama => $data): ?>
                                    <?php
                                    $luas   = floatval($data['luas'] ?? 0);
                                    $persen = $totalLuas > 0 ? round(($luas / $totalLuas) * 100, 1) : 0;
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                        <td><?php echo number_format(intval($data['jumlah'] ?? 0), 0, ',', '.'); ?></td>
                                        <td><?php echo number_format($luas, 2, ',', '.'); ?></td>
                                        <td>
                                            <div class="inline-bar">
                                                <div class="inline-bar-track">
                                                    <div class="inline-bar-fill" style="width:<?php echo min(100, $persen); ?>%;"></div>
                                                </div>
                                                <span class="inline-bar-pct"><?php echo $persen; ?>%</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" style="color:var(--text-muted); text-align:center; padding:20px;">Belum ada data komoditas.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Laporan Kegiatan -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon" style="background:rgba(232,197,90,0.12); color:var(--gold);"><i class="fas fa-list-check"></i></div>
                    <div class="card-title">Laporan Kegiatan</div>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kegiatan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($activities)): ?>
                                <?php foreach (array_slice($activities, 0, 8) as $item): ?>
                                    <?php
                                    $st = strtolower($item['status'] ?? '');
                                    if ($st === 'selesai') {
                                        $badgeClass = 'badge--green';
                                    } elseif (str_contains($st, 'berjalan')) {
                                        $badgeClass = 'badge--gold';
                                    } else {
                                        $badgeClass = 'badge--blue';
                                    }
                                    ?>
                                    <tr>
                                        <td style="max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                            <?php echo htmlspecialchars($item['judul'] ?? $item['title'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $badgeClass; ?>">
                                                <?php echo htmlspecialchars($item['status'] ?? 'Belum ada', ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="2" style="color:var(--text-muted); text-align:center; padding:20px;">Belum ada data kegiatan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ── REKAP PER WILAYAH ── -->
        <div class="section-label fade-up d5"><h2>Rekap Per Wilayah</h2></div>
        <div class="card fade-up d5">
            <div class="card-header">
                <div class="card-icon" style="background:rgba(99,179,237,0.12); color:var(--blue);"><i class="fas fa-map-location-dot"></i></div>
                <div class="card-title">Rekap Per Kabupaten / Kota</div>
                <span style="font-size:0.72rem; background:rgba(99,179,237,0.1); color:var(--blue); border:1px solid rgba(99,179,237,0.2); padding:2px 10px; border-radius:99px; font-weight:600;">
                    <?php echo count($allDaerah); ?> wilayah
                </span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kabupaten / Kota</th>
                            <th>Jumlah</th>
                            <th>Total Luas (Ha)</th>
                            <th>Aktif</th>
                            <th>Idle</th>
                            <th>Rehab.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allDaerah as $idx => $daerah): ?>
                            <?php $d = $perDaerah[$daerah] ?? ['jumlah' => 0, 'total_luas' => 0, 'aktif' => 0, 'idle' => 0, 'rehabilitasi' => 0]; ?>
                            <tr>
                                <td><span class="rank-num"><?php echo $idx + 1; ?></span></td>
                                <td>
                                    <div class="wilayah-cell">
                                        <i class="fas fa-map-pin" style="color:var(--green-400); font-size:0.7rem;"></i>
                                        <strong><?php echo htmlspecialchars($daerah, ENT_QUOTES, 'UTF-8'); ?></strong>
                                    </div>
                                </td>
                                <td><?php echo number_format(intval($d['jumlah'] ?? 0), 0, ',', '.'); ?></td>
                                <td><?php echo number_format(floatval($d['total_luas'] ?? 0), 2, ',', '.'); ?></td>
                                <td>
                                    <?php if (intval($d['aktif'] ?? 0) > 0): ?>
                                        <span class="badge badge--green"><?php echo number_format(intval($d['aktif'] ?? 0), 0, ',', '.'); ?></span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (intval($d['idle'] ?? 0) > 0): ?>
                                        <span class="badge badge--gold"><?php echo number_format(intval($d['idle'] ?? 0), 0, ',', '.'); ?></span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (intval($d['rehabilitasi'] ?? 0) > 0): ?>
                                        <span class="badge badge--blue"><?php echo number_format(intval($d['rehabilitasi'] ?? 0), 0, ',', '.'); ?></span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main><!-- /.admin-main -->
</div><!-- /.admin-layout -->
</body>
</html>
