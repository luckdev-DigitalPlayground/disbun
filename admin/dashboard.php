<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: sig-peta.php');
    exit();
}
$isAdminDaerah = isAdminDaerah();
$daerah = $userInfo['daerah'] ?? '';

// Batasi data untuk Admin Daerah
$isRestricted = $isAdminDaerah;

$pageTitle = $isAdminDaerah ? 'Dashboard Admin Daerah ' . $daerah : 'Dashboard Admin';

$regionStats = [];
$regionKomoditas = [];
$recentObservasi = [];
if ($isRestricted && USE_MYSQL && $daerah) {
    $regionStats = DatabaseMySQL::getStatistikPerkebunanByDaerah($daerah);
    $regionKomoditas = DatabaseMySQL::getKomoditasByDaerah($daerah);
    $recentObservasi = DatabaseMySQL::getObservasiByDaerah($daerah, 5);
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> – Disbunda Sulut</title>
    <meta name="description" content="Dashboard admin Dinas Perkebunan Sulawesi Utara" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css" />
    <style>
      *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

      :root {
        --sidebar-w: 256px;
        --topbar-h: 64px;
        --bg:        #0b1e12;
        --bg-2:      #101f16;
        --bg-card:   rgba(255,255,255,0.035);
        --bg-card-h: rgba(255,255,255,0.06);
        --border:    rgba(255,255,255,0.07);
        --border-g:  rgba(76,175,112,0.2);
        --green-400: #4caf70;
        --green-500: #2f8f46;
        --green-600: #236b35;
        --green-700: #1a5029;
        --gold:      #e8c55a;
        --text:      #e8f2e9;
        --text-muted:#7a957c;
        --red:       #ff6b6b;
        --radius:    14px;
        --radius-sm: 10px;
        --shadow:    0 4px 24px rgba(0,0,0,0.35);
        --shadow-g:  0 8px 32px rgba(47,143,70,0.25);
      }

      html, body { height: 100%; font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif; }

      body {
        background: var(--bg);
        color: var(--text);
        min-height: 100vh;
      }

      /* ═══════════════════════════════════════
         TOP NAVIGATION BAR
      ═══════════════════════════════════════ */
      .topbar {
        position: fixed;
        top: 0; left: var(--sidebar-w); right: 0;
        height: var(--topbar-h);
        background: rgba(11,30,18,0.85);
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

      .topbar-left {
        display: flex;
        flex-direction: column;
        gap: 2px;
      }

      .topbar-title {
        font-size: 1rem;
        font-weight: 700;
        color: #fff;
        letter-spacing: -0.02em;
      }

      .topbar-subtitle {
        font-size: 0.75rem;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 6px;
      }

      .topbar-subtitle .dot {
        width: 6px; height: 6px;
        border-radius: 50%;
        background: var(--green-400);
        box-shadow: 0 0 6px var(--green-400);
        flex-shrink: 0;
        animation: pulseDot 2s ease-in-out infinite;
      }

      @keyframes pulseDot {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.6; transform: scale(0.8); }
      }

      .topbar-right {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
      }

      .topbar-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 16px;
        border-radius: var(--radius-sm);
        font-size: 0.83rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        font-family: inherit;
        white-space: nowrap;
      }

      .topbar-btn--primary {
        background: linear-gradient(135deg, var(--green-500), var(--green-700));
        color: #fff;
        box-shadow: 0 4px 14px rgba(47,143,70,0.3);
      }

      .topbar-btn--primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(47,143,70,0.4);
        filter: brightness(1.1);
      }

      .topbar-btn--ghost {
        background: transparent;
        color: var(--red);
        border: 1px solid rgba(255,107,107,0.25);
      }

      .topbar-btn--ghost:hover {
        background: rgba(255,107,107,0.1);
        border-color: var(--red);
      }

      .topbar-avatar {
        width: 36px; height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--green-500), var(--green-700));
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        font-weight: 700;
        color: #fff;
        flex-shrink: 0;
        border: 2px solid rgba(255,255,255,0.1);
      }

      /* ═══════════════════════════════════════
         LAYOUT
      ═══════════════════════════════════════ */
      .admin-layout {
        display: grid;
        grid-template-columns: var(--sidebar-w) 1fr;
        min-height: 100vh;
        align-items: start;
      }

      .admin-main {
        margin-left: 0;
        padding-top: calc(var(--topbar-h) + 32px);
        padding-bottom: 48px;
        padding-left: 32px;
        padding-right: 32px;
        grid-column: 2;
        position: relative;
        min-height: 100vh;
      }

      /* Subtle mesh background */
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

      /* Page header */
      .page-header {
        margin-bottom: 28px;
      }

      .page-header h1 {
        font-size: 1.6rem;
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

      .restricted-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(232,197,90,0.12);
        border: 1px solid rgba(232,197,90,0.25);
        color: var(--gold);
        border-radius: 99px;
        padding: 3px 12px;
        font-size: 0.75rem;
        font-weight: 600;
        margin-top: 8px;
      }

      /* ═══════════════════════════════════════
         STAT CARDS
      ═══════════════════════════════════════ */
      .stat-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 28px;
      }

      .stat-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 20px 22px;
        display: flex;
        align-items: flex-start;
        gap: 14px;
        transition: all 0.25s ease;
        position: relative;
        overflow: hidden;
      }

      .stat-card::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, var(--card-accent-a, transparent), var(--card-accent-b, transparent));
        opacity: 0;
        transition: opacity 0.3s ease;
        pointer-events: none;
      }

      .stat-card:hover {
        border-color: var(--border-g);
        background: var(--bg-card-h);
        transform: translateY(-3px);
        box-shadow: var(--shadow-g);
      }

      .stat-card:hover::before { opacity: 1; }

      .stat-card--green  { --card-accent-a: rgba(47,143,70,0.08); --card-accent-b: transparent; }
      .stat-card--teal   { --card-accent-a: rgba(32,178,170,0.08); --card-accent-b: transparent; }
      .stat-card--gold   { --card-accent-a: rgba(232,197,90,0.08); --card-accent-b: transparent; }
      .stat-card--blue   { --card-accent-a: rgba(99,179,237,0.08); --card-accent-b: transparent; }

      .stat-icon {
        width: 48px; height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
      }

      .stat-icon--green { background: rgba(47,143,70,0.18); color: #6ddb84; }
      .stat-icon--teal  { background: rgba(32,178,170,0.18); color: #5dd5cf; }
      .stat-icon--gold  { background: rgba(232,197,90,0.18); color: var(--gold); }
      .stat-icon--blue  { background: rgba(99,179,237,0.18); color: #8dc8f5; }

      .stat-info { flex: 1; min-width: 0; }

      .stat-value {
        font-size: 2rem;
        font-weight: 800;
        color: #fff;
        line-height: 1;
        margin-bottom: 4px;
        letter-spacing: -0.03em;
      }

      .stat-label {
        font-size: 0.78rem;
        color: var(--text-muted);
        font-weight: 500;
        line-height: 1.3;
      }

      .stat-trend {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 0.7rem;
        font-weight: 600;
        margin-top: 6px;
        padding: 2px 7px;
        border-radius: 99px;
      }

      .stat-trend--up   { background: rgba(76,175,112,0.12); color: #6ddb84; }
      .stat-trend--down { background: rgba(255,107,107,0.12); color: var(--red); }
      .stat-trend--flat { background: rgba(255,255,255,0.06); color: var(--text-muted); }

      /* ═══════════════════════════════════════
         CONTENT GRID
      ═══════════════════════════════════════ */
      .content-grid {
        display: grid;
        grid-template-columns: 1fr 320px;
        gap: 20px;
        margin-bottom: 20px;
      }

      /* ═══════════════════════════════════════
         CARDS
      ═══════════════════════════════════════ */
      .card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 24px;
        transition: border-color 0.2s ease;
      }

      .card:hover { border-color: var(--border-g); }

      .card-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
      }

      .card-icon {
        width: 36px; height: 36px;
        border-radius: 10px;
        background: rgba(47,143,70,0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        color: var(--green-400);
        flex-shrink: 0;
      }

      .card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #fff;
        flex: 1;
      }

      .card-badge {
        font-size: 0.7rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 99px;
        background: rgba(47,143,70,0.15);
        color: var(--green-400);
        border: 1px solid rgba(47,143,70,0.2);
      }

      /* ═══════════════════════════════════════
         ABOUT / INTRO CARD
      ═══════════════════════════════════════ */
      .intro-card {
        background: linear-gradient(135deg, rgba(47,143,70,0.1) 0%, rgba(26,80,41,0.08) 100%);
        border: 1px solid rgba(47,143,70,0.18);
      }

      .intro-card p {
        color: rgba(255,255,255,0.75);
        font-size: 0.9rem;
        line-height: 1.7;
        margin-bottom: 10px;
      }

      .feature-list {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin: 14px 0 20px;
      }

      .feature-list li {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.875rem;
        color: rgba(255,255,255,0.75);
      }

      .feature-list li::before {
        content: '';
        width: 20px; height: 20px;
        border-radius: 6px;
        background: rgba(76,175,112,0.15);
        border: 1px solid rgba(76,175,112,0.25);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%234caf70' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='20 6 9 17 4 12'/%3E%3C/svg%3E");
        background-size: 13px;
        background-repeat: no-repeat;
        background-position: center;
      }

      /* ═══════════════════════════════════════
         QUICK ACTIONS
      ═══════════════════════════════════════ */
      .quick-actions {
        display: flex;
        flex-direction: column;
        gap: 8px;
      }

      .qa-btn {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 13px 15px;
        border-radius: var(--radius-sm);
        background: rgba(255,255,255,0.03);
        border: 1px solid var(--border);
        color: var(--text);
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 500;
        transition: all 0.2s ease;
        cursor: pointer;
      }

      .qa-btn:hover {
        background: rgba(47,143,70,0.12);
        border-color: rgba(47,143,70,0.3);
        color: #fff;
        transform: translateX(3px);
      }

      .qa-btn i {
        width: 34px; height: 34px;
        border-radius: 9px;
        background: rgba(255,255,255,0.05);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        flex-shrink: 0;
        transition: background 0.2s ease;
      }

      .qa-btn:hover i { background: rgba(47,143,70,0.2); color: var(--green-400); }

      .qa-btn span { flex: 1; }

      .qa-btn .qa-arrow {
        font-size: 0.75rem;
        color: var(--text-muted);
        transition: transform 0.2s ease;
        width: auto; height: auto;
        background: none;
      }

      .qa-btn:hover .qa-arrow { transform: translateX(3px); color: var(--green-400); }

      /* ═══════════════════════════════════════
         SYSTEM INFO CARD
      ═══════════════════════════════════════ */
      .sysinfo-list {
        display: flex;
        flex-direction: column;
        gap: 0;
      }

      .sysinfo-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 11px 0;
        border-bottom: 1px solid var(--border);
        font-size: 0.85rem;
        gap: 12px;
      }

      .sysinfo-row:last-child { border-bottom: none; }

      .sysinfo-key {
        color: var(--text-muted);
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
      }

      .sysinfo-key i { width: 16px; text-align: center; }

      .sysinfo-val {
        font-weight: 600;
        color: #fff;
        text-align: right;
      }

      .status-online {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: #6ddb84;
        font-weight: 600;
      }

      .status-online::before {
        content: '';
        width: 7px; height: 7px;
        border-radius: 50%;
        background: #6ddb84;
        box-shadow: 0 0 6px #6ddb84;
        animation: pulseDot 2s ease-in-out infinite;
      }

      /* ═══════════════════════════════════════
         KOMODITAS / OBSERVASI LIST
      ═══════════════════════════════════════ */
      .data-list {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 0;
      }

      .data-list li {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid var(--border);
        font-size: 0.875rem;
      }

      .data-list li:last-child { border-bottom: none; }

      .data-list-dot {
        width: 8px; height: 8px;
        border-radius: 50%;
        background: var(--green-400);
        flex-shrink: 0;
        margin-top: 5px;
      }

      .data-list-body { flex: 1; min-width: 0; }

      .data-list-title {
        font-weight: 600;
        color: #fff;
        margin-bottom: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }

      .data-list-sub {
        color: var(--text-muted);
        font-size: 0.78rem;
      }

      /* ═══════════════════════════════════════
         CALL-TO-ACTION BUTTON IN CARD
      ═══════════════════════════════════════ */
      .btn-cta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: linear-gradient(135deg, var(--green-500), var(--green-700));
        color: #fff;
        border-radius: var(--radius-sm);
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 700;
        transition: all 0.25s ease;
        box-shadow: 0 4px 14px rgba(47,143,70,0.3);
      }

      .btn-cta:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(47,143,70,0.45);
        filter: brightness(1.1);
      }

      /* ═══════════════════════════════════════
         REGION PROFILE CARD
      ═══════════════════════════════════════ */
      .region-card {
        background: linear-gradient(135deg, rgba(232,197,90,0.08) 0%, rgba(47,143,70,0.06) 100%);
        border: 1px solid rgba(232,197,90,0.15);
      }

      .region-card p {
        color: rgba(255,255,255,0.72);
        font-size: 0.9rem;
        line-height: 1.7;
      }

      /* ═══════════════════════════════════════
         RESPONSIVE
      ═══════════════════════════════════════ */
      @media (max-width: 1100px) {
        .content-grid { grid-template-columns: 1fr; }
        .stat-grid { grid-template-columns: repeat(2, 1fr); }
      }

      @media (max-width: 768px) {
        :root { --sidebar-w: 0px; }
        .admin-layout { grid-template-columns: 1fr; }
        .topbar { left: 0; }
        .admin-main { padding: calc(var(--topbar-h) + 20px) 16px 40px; }
        .stat-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .stat-value { font-size: 1.6rem; }
        .topbar-btn .btn-label { display: none; }
      }

      /* ═══════════════════════════════════════
         ENTRY ANIMATIONS
      ═══════════════════════════════════════ */
      .fade-up {
        opacity: 0;
        transform: translateY(18px);
        animation: fadeUp 0.5s ease forwards;
      }

      @keyframes fadeUp {
        to { opacity: 1; transform: translateY(0); }
      }

      .d1 { animation-delay: 0.05s; }
      .d2 { animation-delay: 0.1s; }
      .d3 { animation-delay: 0.15s; }
      .d4 { animation-delay: 0.2s; }
      .d5 { animation-delay: 0.25s; }
      .d6 { animation-delay: 0.3s; }
      .d7 { animation-delay: 0.35s; }
      .d8 { animation-delay: 0.4s; }
    </style>
  </head>
  <body>

    <!-- ═══════════════════ LAYOUT ═══════════════════ -->
    <div class="admin-layout">

      <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

      <!-- TOP BAR -->
      <div class="topbar">
        <div class="topbar-left">
          <div class="topbar-title"><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="topbar-subtitle">
            <span class="dot"></span>
            Selamat datang, <strong style="color:#aed9b1; margin-left:3px;"><?php echo htmlspecialchars($userInfo['nama_lengkap'] ?? $userInfo['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></strong>
          </div>
        </div>
        <div class="topbar-right">
          <?php
          $initials = strtoupper(substr($userInfo['nama_lengkap'] ?? $userInfo['username'] ?? 'A', 0, 1));
          ?>
          <div class="topbar-avatar" title="<?php echo htmlspecialchars($userInfo['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo $initials; ?></div>
          <a href="kpi-dashboard.php" class="topbar-btn topbar-btn--primary">
            <i class="fas fa-chart-line"></i>
            <span class="btn-label">Dashboard KPI</span>
          </a>
          <form method="post" action="logout.php" style="margin:0;">
            <button type="submit" class="topbar-btn topbar-btn--ghost">
              <i class="fas fa-arrow-right-from-bracket"></i>
              <span class="btn-label">Logout</span>
            </button>
          </form>
        </div>
      </div>

      <!-- MAIN CONTENT -->
      <main class="admin-main">

        <!-- Page Header -->
        <div class="page-header fade-up d1">
          <h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
          <p>Ringkasan data dan akses cepat menuju pengelolaan sistem</p>
          <?php if ($isRestricted): ?>
            <div class="restricted-badge">
              <i class="fas fa-map-pin"></i>
              Akses terbatas: <?php echo htmlspecialchars($daerah !== '' ? $daerah : '-', ENT_QUOTES, 'UTF-8'); ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- ─── STAT CARDS ─── -->
        <div class="stat-grid">
          <?php if ($isRestricted): ?>
            <!-- Admin Daerah stats -->
            <div class="stat-card stat-card--green fade-up d2">
              <div class="stat-icon stat-icon--green"><i class="fas fa-seedling"></i></div>
              <div class="stat-info">
                <div class="stat-value"><?php echo htmlspecialchars($regionStats['jumlah'] ?? 0, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="stat-label">Total Perkebunan<br><?php echo htmlspecialchars($daerah, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="stat-trend stat-trend--flat"><i class="fas fa-minus"></i> Data Wilayah</div>
              </div>
            </div>
            <div class="stat-card stat-card--teal fade-up d3">
              <div class="stat-icon stat-icon--teal"><i class="fas fa-ruler-combined"></i></div>
              <div class="stat-info">
                <div class="stat-value"><?php echo htmlspecialchars(number_format($regionStats['total_luas'] ?? 0, 0, ',', '.'), ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="stat-label">Luas Area (ha)</div>
                <div class="stat-trend stat-trend--up"><i class="fas fa-arrow-up"></i> Hektar</div>
              </div>
            </div>
            <div class="stat-card stat-card--green fade-up d4">
              <div class="stat-icon stat-icon--green"><i class="fas fa-circle-check"></i></div>
              <div class="stat-info">
                <div class="stat-value"><?php echo htmlspecialchars($regionStats['aktif'] ?? 0, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="stat-label">Lahan Aktif</div>
                <div class="stat-trend stat-trend--up"><i class="fas fa-arrow-up"></i> Produktif</div>
              </div>
            </div>
            <div class="stat-card stat-card--gold fade-up d5">
              <div class="stat-icon stat-icon--gold"><i class="fas fa-clock"></i></div>
              <div class="stat-info">
                <div class="stat-value"><?php echo htmlspecialchars($regionStats['idle'] ?? 0, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="stat-label">Lahan Idle</div>
                <div class="stat-trend stat-trend--flat"><i class="fas fa-minus"></i> Perlu Perhatian</div>
              </div>
            </div>
          <?php else: ?>
            <!-- Super Admin stats -->
            <div class="stat-card stat-card--green fade-up d2">
              <div class="stat-icon stat-icon--green"><i class="fas fa-newspaper"></i></div>
              <div class="stat-info">
                <div class="stat-value">6</div>
                <div class="stat-label">Total Berita</div>
                <div class="stat-trend stat-trend--up"><i class="fas fa-arrow-up"></i> Dipublikasi</div>
              </div>
            </div>
            <div class="stat-card stat-card--teal fade-up d3">
              <div class="stat-icon stat-icon--teal"><i class="fas fa-images"></i></div>
              <div class="stat-info">
                <div class="stat-value">6</div>
                <div class="stat-label">Galeri Foto</div>
                <div class="stat-trend stat-trend--flat"><i class="fas fa-minus"></i> Aktif</div>
              </div>
            </div>
            <div class="stat-card stat-card--gold fade-up d4">
              <div class="stat-icon stat-icon--gold"><i class="fas fa-users"></i></div>
              <div class="stat-info">
                <div class="stat-value">37</div>
                <div class="stat-label">Kelompok Tani</div>
                <div class="stat-trend stat-trend--up"><i class="fas fa-arrow-up"></i> Terdaftar</div>
              </div>
            </div>
            <div class="stat-card stat-card--blue fade-up d5">
              <div class="stat-icon stat-icon--blue"><i class="fas fa-clipboard-list"></i></div>
              <div class="stat-info">
                <div class="stat-value">12</div>
                <div class="stat-label">Program Aktif</div>
                <div class="stat-trend stat-trend--up"><i class="fas fa-arrow-up"></i> Berjalan</div>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <!-- ─── CONTENT GRID ─── -->
        <?php if ($isRestricted): ?>
          <!-- Admin Daerah: komoditas + observasi + profil -->
          <div class="content-grid fade-up d6">
            <!-- left: komoditas -->
            <div style="display:flex; flex-direction:column; gap:20px;">
              <div class="card">
                <div class="card-header">
                  <div class="card-icon"><i class="fas fa-leaf"></i></div>
                  <div class="card-title">Top Komoditas</div>
                  <div class="card-badge"><?php echo count($regionKomoditas); ?> item</div>
                </div>
                <?php if (count($regionKomoditas) > 0): ?>
                  <ul class="data-list">
                    <?php foreach ($regionKomoditas as $komoditas => $data): ?>
                      <li>
                        <div class="data-list-dot"></div>
                        <div class="data-list-body">
                          <div class="data-list-title"><?php echo htmlspecialchars($komoditas, ENT_QUOTES, 'UTF-8'); ?></div>
                          <div class="data-list-sub">
                            <?php echo htmlspecialchars($data['jumlah'] ?? 0, ENT_QUOTES, 'UTF-8'); ?> lokasi
                            &nbsp;·&nbsp;
                            <?php echo htmlspecialchars(number_format($data['luas'] ?? 0, 0, ',', '.'), ENT_QUOTES, 'UTF-8'); ?> ha
                          </div>
                        </div>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php else: ?>
                  <p style="color:var(--text-muted); font-size:0.875rem;">Tidak ada data komoditas untuk daerah ini.</p>
                <?php endif; ?>
              </div>

              <div class="card">
                <div class="card-header">
                  <div class="card-icon"><i class="fas fa-binoculars"></i></div>
                  <div class="card-title">Observasi Terbaru</div>
                </div>
                <?php if (count($recentObservasi) > 0): ?>
                  <ul class="data-list">
                    <?php foreach ($recentObservasi as $obs): ?>
                      <li>
                        <div class="data-list-dot" style="background:var(--gold);"></div>
                        <div class="data-list-body">
                          <div class="data-list-title"><?php echo htmlspecialchars($obs['nama_perkebunan'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></div>
                          <div class="data-list-sub">
                            <?php echo htmlspecialchars($obs['jenis_komoditas'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                            &nbsp;·&nbsp;
                            <?php echo htmlspecialchars($obs['tanggal_observasi'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                          </div>
                        </div>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php else: ?>
                  <p style="color:var(--text-muted); font-size:0.875rem;">Tidak ada observasi terbaru.</p>
                <?php endif; ?>
              </div>
            </div>

            <!-- right: profil daerah + aksi cepat -->
            <div style="display:flex; flex-direction:column; gap:20px;">
              <div class="card region-card">
                <div class="card-header">
                  <div class="card-icon" style="background:rgba(232,197,90,0.12); color:var(--gold);"><i class="fas fa-map-location-dot"></i></div>
                  <div class="card-title">Profil Daerah</div>
                </div>
                <p style="color:rgba(255,255,255,0.72); font-size:0.875rem; line-height:1.7;">
                  Dashboard ini menampilkan ringkasan khusus untuk wilayah
                  <strong style="color:var(--gold);"><?php echo htmlspecialchars($daerah, ENT_QUOTES, 'UTF-8'); ?></strong>.
                  Gunakan menu di sebelah kiri untuk mengelola data perkebunan dan melihat peta wilayah Anda.
                </p>
              </div>

              <div class="card">
                <div class="card-header">
                  <div class="card-icon"><i class="fas fa-bolt"></i></div>
                  <div class="card-title">Aksi Cepat</div>
                </div>
                <div class="quick-actions">
                  <a href="kelola.php" class="qa-btn">
                    <i class="fas fa-seedling"></i>
                    <span>Kelola Data Perkebunan</span>
                    <i class="fas fa-chevron-right qa-arrow"></i>
                  </a>
                  <a href="sig-peta.php" class="qa-btn">
                    <i class="fas fa-map-marked-alt"></i>
                    <span>Lihat Peta SIG</span>
                    <i class="fas fa-chevron-right qa-arrow"></i>
                  </a>
                  <a href="kpi-dashboard.php" class="qa-btn">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard KPI</span>
                    <i class="fas fa-chevron-right qa-arrow"></i>
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php else: ?>
          <!-- Super Admin layout -->
          <div class="content-grid fade-up d6">
            <!-- left: tentang dashboard -->
            <div class="card intro-card">
              <div class="card-header">
                <div class="card-icon"><i class="fas fa-circle-info"></i></div>
                <div class="card-title">Tentang Dashboard</div>
              </div>
              <p>Halaman ini adalah kontrol pusat untuk mengelola konten website <strong style="color:#aed9b1;">Disbunda Sulut</strong>. Semua fitur pengelolaan data tersedia dari panel navigasi di sebelah kiri.</p>
              <p style="margin-top:10px;">Gunakan halaman <strong style="color:#aed9b1;">Kelola Data</strong> untuk:</p>
              <ul class="feature-list">
                <li>Mengelola berita, galeri, dan konten website</li>
                <li>Memantau kegiatan lapangan dan progres kerja</li>
                <li>Import/export data dan pengaturan administrasi</li>
              </ul>
              <a href="kelola.php" class="btn-cta">
                <i class="fas fa-seedling"></i>
                Kelola Data Sekarang
              </a>
            </div>

            <!-- right: aksi cepat + sistem -->
            <div style="display:flex; flex-direction:column; gap:20px;">
              <div class="card">
                <div class="card-header">
                  <div class="card-icon"><i class="fas fa-bolt"></i></div>
                  <div class="card-title">Aksi Cepat</div>
                </div>
                <div class="quick-actions">
                  <a href="kelola.php" class="qa-btn">
                    <i class="fas fa-seedling"></i>
                    <span>Kelola Data</span>
                    <i class="fas fa-chevron-right qa-arrow"></i>
                  </a>
                  <a href="kpi-dashboard.php" class="qa-btn">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard KPI</span>
                    <i class="fas fa-chevron-right qa-arrow"></i>
                  </a>
                  <a href="sig-peta.php" class="qa-btn">
                    <i class="fas fa-map-marked-alt"></i>
                    <span>Peta SIG</span>
                    <i class="fas fa-chevron-right qa-arrow"></i>
                  </a>
                  <a href="pengaduan-manage.php" class="qa-btn">
                    <i class="fas fa-comments"></i>
                    <span>Aspirasi &amp; Pengaduan</span>
                    <i class="fas fa-chevron-right qa-arrow"></i>
                  </a>
                  <a href="../index.php" class="qa-btn">
                    <i class="fas fa-globe"></i>
                    <span>Lihat Website Publik</span>
                    <i class="fas fa-chevron-right qa-arrow"></i>
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <!-- ─── SYSTEM INFO CARD ─── -->
        <div class="card fade-up d7" style="margin-top:0;">
          <div class="card-header">
            <div class="card-icon" style="background:rgba(99,179,237,0.12); color:#8dc8f5;"><i class="fas fa-server"></i></div>
            <div class="card-title">Informasi Sistem</div>
          </div>
          <div class="sysinfo-list">
            <div class="sysinfo-row">
              <span class="sysinfo-key"><i class="fas fa-circle-dot"></i> Status Server</span>
              <span class="sysinfo-val"><span class="status-online">Online</span></span>
            </div>
            <div class="sysinfo-row">
              <span class="sysinfo-key"><i class="fab fa-php"></i> PHP Version</span>
              <span class="sysinfo-val"><?php echo htmlspecialchars(phpversion(), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="sysinfo-row">
              <span class="sysinfo-key"><i class="fas fa-clock"></i> Waktu Login</span>
              <span class="sysinfo-val"><?php echo date('d M Y, H:i:s'); ?></span>
            </div>
            <div class="sysinfo-row">
              <span class="sysinfo-key"><i class="fas fa-user-shield"></i> Role Aktif</span>
              <span class="sysinfo-val" style="color:var(--green-400);"><?php echo htmlspecialchars($role ?: 'super_admin', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
          </div>
        </div>

      </main><!-- /.admin-main -->
    </div><!-- /.admin-layout -->

  </body>
</html>
