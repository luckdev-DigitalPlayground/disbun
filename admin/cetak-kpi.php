<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../includes/database-mysql.php';

$stats           = DatabaseMySQL::getStatistikPerkebunan();
$perDaerah       = DatabaseMySQL::getStatistikPerDaerah();
$komoditasStats  = $stats['per_komoditas'] ?? [];

$totalPerkebunan = intval($stats['total_perkebunan'] ?? 0);
$totalLuas       = floatval($stats['total_luas'] ?? 0);
$aktif           = intval($stats['per_status']['aktif'] ?? 0);
$idle            = intval($stats['per_status']['idle'] ?? 0);
$rehab           = intval($stats['per_status']['rehabilitasi'] ?? 0);

$persenAktif = $totalPerkebunan > 0 ? round(($aktif / $totalPerkebunan) * 100, 1) : 0;
$persenIdle  = $totalPerkebunan > 0 ? round(($idle  / $totalPerkebunan) * 100, 1) : 0;
$persenRehab = $totalPerkebunan > 0 ? round(($rehab / $totalPerkebunan) * 100, 1) : 0;

$tanggal = date('d F Y');
$tahun   = date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Laporan KPI Perkebunan — Dinas Perkebunan Sulut</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --green-dark:  #0f2818;
      --green-mid:   #1a3a26;
      --green-main:  #2f8f46;
      --green-light: #4fc362;
      --green-pale:  #f0f9ed;
      --green-50:    #f7fbf4;
      --border:      #dce9d7;
      --text:        #142013;
      --text-muted:  #5a7a5c;
      --gold:        #e8c55a;
      --red:         #e53e3e;
      --blue:        #3182ce;
    }

    body {
      font-family: 'Inter', system-ui, sans-serif;
      color: var(--text);
      background: #e8ede9;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }

    /* ─── FLOATING ACTION BAR ───────────────────────── */
    .action-bar {
      position: fixed;
      top: 0; left: 0; right: 0;
      height: 56px;
      background: var(--green-dark);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 24px;
      z-index: 999;
      box-shadow: 0 2px 16px rgba(0,0,0,0.25);
      gap: 12px;
    }

    .action-bar-left {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .action-bar-logo {
      display: flex;
      align-items: center;
      gap: 8px;
      color: #fff;
      font-weight: 700;
      font-size: 0.9rem;
    }

    .action-bar-logo img {
      width: 28px; height: 28px;
      border-radius: 50%;
      object-fit: contain;
      background: white;
      padding: 2px;
    }

    .action-bar-title {
      font-size: 0.8rem;
      font-weight: 600;
      color: rgba(255,255,255,0.7);
      border-left: 1px solid rgba(255,255,255,0.15);
      padding-left: 12px;
    }

    .action-bar-right {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .ab-btn {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 7px 14px;
      border-radius: 8px;
      font-family: inherit;
      font-size: 0.8rem;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: all 0.2s ease;
      border: none;
      white-space: nowrap;
    }

    .ab-btn--back {
      background: rgba(255,255,255,0.08);
      border: 1px solid rgba(255,255,255,0.15);
      color: rgba(255,255,255,0.85);
    }
    .ab-btn--back:hover { background: rgba(255,255,255,0.15); color: #fff; }

    .ab-btn--csv {
      background: rgba(76,195,98,0.15);
      border: 1px solid rgba(76,195,98,0.3);
      color: #6ddb84;
    }
    .ab-btn--csv:hover { background: rgba(76,195,98,0.25); color: #fff; }

    .ab-btn--print {
      background: linear-gradient(135deg, var(--green-main), #1a5029);
      color: #fff;
      box-shadow: 0 4px 12px rgba(47,143,70,0.35);
    }
    .ab-btn--print:hover {
      filter: brightness(1.1);
      transform: translateY(-1px);
      box-shadow: 0 8px 20px rgba(47,143,70,0.45);
    }

    /* ─── PAGE WRAPPER ──────────────────────────────── */
    .page-wrapper {
      max-width: 860px;
      margin: 80px auto 48px;
      padding: 0 16px;
    }

    /* ─── DOCUMENT ──────────────────────────────────── */
    .pdf-document {
      background: #fff;
      box-shadow: 0 8px 48px rgba(0,0,0,0.14);
      border-radius: 4px;
      overflow: hidden;
    }

    /* ─── KOP SURAT ─────────────────────────────────── */
    .kop {
      background: linear-gradient(135deg, var(--green-dark) 0%, var(--green-mid) 100%);
      padding: 28px 36px;
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .kop-logo {
      width: 72px; height: 72px;
      background: white;
      border-radius: 50%;
      padding: 6px;
      flex-shrink: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 16px rgba(0,0,0,0.3);
    }

    .kop-logo img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      border-radius: 50%;
    }

    .kop-divider {
      width: 1px;
      height: 60px;
      background: rgba(255,255,255,0.2);
      flex-shrink: 0;
    }

    .kop-text h1 {
      font-size: 1.05rem;
      font-weight: 800;
      color: #fff;
      line-height: 1.3;
      letter-spacing: 0.02em;
      text-transform: uppercase;
    }

    .kop-text p {
      font-size: 0.78rem;
      color: rgba(255,255,255,0.65);
      margin-top: 4px;
      line-height: 1.5;
    }

    /* Gold accent bar */
    .kop-accent {
      height: 4px;
      background: linear-gradient(90deg, var(--gold), #c9a03a, var(--gold));
    }

    /* ─── TITLE BAND ────────────────────────────────── */
    .title-band {
      background: linear-gradient(90deg, var(--green-main), var(--green-light));
      padding: 12px 36px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .title-band-text {
      font-size: 0.9rem;
      font-weight: 800;
      color: #fff;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .title-band-date {
      font-size: 0.78rem;
      color: rgba(255,255,255,0.8);
      display: flex;
      align-items: center;
      gap: 6px;
    }

    /* ─── BODY ──────────────────────────────────────── */
    .pdf-body {
      padding: 32px 36px;
    }

    /* ─── SECTION HEADING ───────────────────────────── */
    .section-heading {
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 28px 0 16px;
      padding-bottom: 10px;
      border-bottom: 2px solid var(--green-pale);
    }

    .section-heading:first-child { margin-top: 0; }

    .section-heading-icon {
      width: 28px; height: 28px;
      border-radius: 7px;
      background: rgba(47,143,70,0.12);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.8rem;
      color: var(--green-main);
      flex-shrink: 0;
    }

    .section-heading h2 {
      font-size: 0.78rem;
      font-weight: 800;
      color: var(--green-mid);
      text-transform: uppercase;
      letter-spacing: 0.1em;
    }

    /* ─── STAT BOXES ─────────────────────────────────── */
    .stat-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 14px;
      margin-bottom: 8px;
    }

    .stat-box {
      background: var(--green-50);
      border: 1.5px solid var(--border);
      border-radius: 12px;
      padding: 16px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .stat-box::before {
      content: '';
      position: absolute;
      top: -10px; right: -10px;
      width: 50px; height: 50px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(47,143,70,0.1), transparent 70%);
    }

    .stat-box-icon {
      width: 36px; height: 36px;
      border-radius: 9px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.95rem;
      margin: 0 auto 8px;
    }

    .stat-box-icon--green { background: rgba(47,143,70,0.14); color: var(--green-main); }
    .stat-box-icon--gold  { background: rgba(232,197,90,0.14); color: #a07010; }
    .stat-box-icon--blue  { background: rgba(49,130,206,0.12); color: var(--blue); }
    .stat-box-icon--red   { background: rgba(229,62,62,0.1);   color: var(--red); }

    .stat-box-value {
      font-size: 1.8rem;
      font-weight: 800;
      color: var(--text);
      line-height: 1;
      margin-bottom: 4px;
      letter-spacing: -0.02em;
    }

    .stat-box-label {
      font-size: 0.72rem;
      color: var(--text-muted);
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }

    .stat-box-sub {
      font-size: 0.68rem;
      color: var(--green-main);
      font-weight: 600;
      margin-top: 4px;
    }

    /* ─── STATUS BARS ────────────────────────────────── */
    .status-bars {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 12px;
      margin-bottom: 8px;
    }

    .status-bar-item {
      background: var(--green-50);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 14px;
    }

    .status-bar-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 8px;
    }

    .status-bar-name {
      font-size: 0.78rem;
      font-weight: 700;
      color: var(--text);
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .status-dot {
      width: 7px; height: 7px;
      border-radius: 50%;
      flex-shrink: 0;
    }

    .status-bar-pct {
      font-size: 0.9rem;
      font-weight: 800;
      color: var(--text);
    }

    .status-bar-track {
      width: 100%;
      height: 7px;
      background: rgba(0,0,0,0.06);
      border-radius: 999px;
      overflow: hidden;
    }

    .status-bar-fill {
      height: 100%;
      border-radius: 999px;
    }

    .status-bar-fill--green { background: linear-gradient(90deg, #2f8f46, #6ddb84); }
    .status-bar-fill--gold  { background: linear-gradient(90deg, #c9a03a, #e8c55a); }
    .status-bar-fill--blue  { background: linear-gradient(90deg, #2b7bc7, #63b3ed); }

    /* ─── CHARTS ─────────────────────────────────────── */
    .chart-row {
      display: grid;
      grid-template-columns: 0.9fr 1.1fr;
      gap: 16px;
      margin-bottom: 8px;
    }

    .chart-card {
      background: var(--green-50);
      border: 1.5px solid var(--border);
      border-radius: 12px;
      padding: 18px;
    }

    .chart-card h4 {
      font-size: 0.75rem;
      font-weight: 700;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.07em;
      margin-bottom: 14px;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .chart-card canvas { max-height: 200px; }

    /* ─── TABLES ─────────────────────────────────────── */
    .pdf-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.84rem;
      margin-bottom: 8px;
    }

    .pdf-table thead th {
      background: var(--green-pale);
      border-bottom: 2px solid var(--border);
      padding: 9px 12px;
      font-weight: 700;
      color: var(--green-mid);
      text-align: left;
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.07em;
      white-space: nowrap;
    }

    .pdf-table tbody td {
      border-bottom: 1px solid #f0f6ef;
      padding: 10px 12px;
      color: #3f5842;
    }

    .pdf-table tbody tr:nth-child(even) td { background: #fafffe; }
    .pdf-table tbody tr:last-child td { border-bottom: none; }
    .pdf-table tbody td:first-child { color: var(--text-muted); font-weight: 600; }
    .pdf-table tbody td strong { color: var(--text); }

    /* mini progress in table */
    .tbl-bar {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .tbl-bar-track {
      flex: 1;
      height: 5px;
      background: rgba(0,0,0,0.06);
      border-radius: 999px;
      overflow: hidden;
    }

    .tbl-bar-fill {
      height: 100%;
      background: linear-gradient(90deg, #2f8f46, #6ddb84);
      border-radius: 999px;
    }

    .tbl-bar-pct {
      font-size: 0.72rem;
      font-weight: 700;
      color: var(--green-main);
      min-width: 34px;
      text-align: right;
    }

    /* Status badges */
    .badge {
      display: inline-flex;
      align-items: center;
      padding: 2px 9px;
      border-radius: 999px;
      font-size: 0.72rem;
      font-weight: 700;
    }

    .badge--green { background: rgba(47,143,70,0.12); color: #1f6330; border: 1px solid rgba(47,143,70,0.2); }
    .badge--gold  { background: rgba(232,197,90,0.14); color: #7a5c00; border: 1px solid rgba(232,197,90,0.25); }
    .badge--blue  { background: rgba(49,130,206,0.12); color: #1a4a8a; border: 1px solid rgba(49,130,206,0.2); }
    .badge--gray  { background: rgba(0,0,0,0.05); color: #666; border: 1px solid rgba(0,0,0,0.08); }

    /* ─── SIGNATURE ──────────────────────────────────── */
    .signature-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
      margin-top: 36px;
      padding-top: 24px;
      border-top: 1.5px dashed var(--border);
      page-break-inside: avoid;
    }

    .signature-block { font-size: 0.82rem; color: var(--text-muted); }
    .signature-block p { margin-bottom: 3px; line-height: 1.5; }
    .signature-block.right { text-align: right; }
    .signature-line { height: 50px; border-bottom: 1px solid var(--border); margin: 14px 0 8px; }

    /* ─── FOOTER ─────────────────────────────────────── */
    .pdf-footer {
      background: var(--green-dark);
      padding: 16px 36px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.73rem;
      color: rgba(255,255,255,0.5);
    }

    .pdf-footer strong { color: #8ceb7f; }

    /* ─── PRINT STYLES ───────────────────────────────── */
    @media print {
      body { background: #fff; }
      .action-bar { display: none !important; }
      .page-wrapper { max-width: 100%; margin: 0; padding: 0; }
      .pdf-document { box-shadow: none; border-radius: 0; }
      .pdf-body { padding: 24px 32px; }
      .stat-grid, .status-bars { break-inside: avoid; }
      .chart-row { break-inside: avoid; }
      .pdf-table tr { break-inside: avoid; }
      .signature-grid { break-inside: avoid; }
    }
  </style>
</head>
<body>

<!-- ══ ACTION BAR ══════════════════════════════════ -->
<div class="action-bar">
  <div class="action-bar-left">
    <div class="action-bar-logo">
      <img src="../assets/logo.png" alt="Logo" onerror="this.style.display='none'" />
      Disbun Sulut
    </div>
    <div class="action-bar-title">Pratinjau Laporan KPI</div>
  </div>
  <div class="action-bar-right">
    <a href="kpi-dashboard.php" class="ab-btn ab-btn--back">
      <i class="fas fa-arrow-left"></i> Kembali
    </a>
    <a href="kpi-dashboard.php?download=csv" class="ab-btn ab-btn--csv">
      <i class="fas fa-file-csv"></i> Unduh CSV
    </a>
    <button class="ab-btn ab-btn--print" onclick="window.print()">
      <i class="fas fa-print"></i> Cetak / Simpan PDF
    </button>
  </div>
</div>

<!-- ══ DOCUMENT ════════════════════════════════════ -->
<div class="page-wrapper">
<div class="pdf-document">

  <!-- KOP SURAT -->
  <div class="kop">
    <div class="kop-logo">
      <img src="../assets/logo.png" alt="Logo Disbunda" onerror="this.src=''; this.style.display='none'" />
    </div>
    <div class="kop-divider"></div>
    <div class="kop-text">
      <h1>Dinas Perkebunan Daerah<br>Provinsi Sulawesi Utara</h1>
      <p>Kalasey Dua, Kec. Mandolang, Kab. Minahasa, Sulawesi Utara</p>
      <p>Telp: (0431) 123456 &nbsp;|&nbsp; disbunda@sulutprov.go.id</p>
    </div>
  </div>
  <div class="kop-accent"></div>

  <!-- TITLE BAND -->
  <div class="title-band">
    <div class="title-band-text">
      <i class="fas fa-chart-line" style="margin-right:8px; opacity:0.85;"></i>
      Laporan Ringkasan KPI Perkebunan
    </div>
    <div class="title-band-date">
      <i class="fas fa-calendar-days"></i>
      Dicetak: <?php echo $tanggal; ?>
    </div>
  </div>

  <!-- BODY -->
  <div class="pdf-body">

    <!-- 1. Ringkasan Indikator -->
    <div class="section-heading">
      <div class="section-heading-icon"><i class="fas fa-chart-bar"></i></div>
      <h2>Ringkasan Indikator Utama</h2>
    </div>

    <div class="stat-grid">
      <div class="stat-box">
        <div class="stat-box-icon stat-box-icon--green"><i class="fas fa-seedling"></i></div>
        <div class="stat-box-value"><?php echo number_format($totalPerkebunan, 0, ',', '.'); ?></div>
        <div class="stat-box-label">Total Perkebunan</div>
        <div class="stat-box-sub">Unit Terdaftar</div>
      </div>
      <div class="stat-box">
        <div class="stat-box-icon stat-box-icon--blue"><i class="fas fa-ruler-combined"></i></div>
        <div class="stat-box-value"><?php echo number_format($totalLuas, 0, ',', '.'); ?></div>
        <div class="stat-box-label">Total Luas (Ha)</div>
        <div class="stat-box-sub"><?php echo number_format($totalLuas, 2, ',', '.'); ?> Ha</div>
      </div>
      <div class="stat-box">
        <div class="stat-box-icon stat-box-icon--green"><i class="fas fa-circle-check"></i></div>
        <div class="stat-box-value"><?php echo number_format($aktif, 0, ',', '.'); ?></div>
        <div class="stat-box-label">Lahan Aktif</div>
        <div class="stat-box-sub"><?php echo $persenAktif; ?>% dari total</div>
      </div>
      <div class="stat-box">
        <div class="stat-box-icon stat-box-icon--gold"><i class="fas fa-leaf"></i></div>
        <div class="stat-box-value"><?php echo count($komoditasStats); ?></div>
        <div class="stat-box-label">Jenis Komoditas</div>
        <div class="stat-box-sub">Komoditas Aktif</div>
      </div>
    </div>

    <!-- 2. Distribusi Status -->
    <div class="section-heading">
      <div class="section-heading-icon"><i class="fas fa-chart-pie"></i></div>
      <h2>Distribusi Status Lahan</h2>
    </div>

    <div class="status-bars">
      <div class="status-bar-item">
        <div class="status-bar-top">
          <div class="status-bar-name">
            <span class="status-dot" style="background:#2f8f46;"></span> Aktif
          </div>
          <span class="status-bar-pct"><?php echo $persenAktif; ?>%</span>
        </div>
        <div class="status-bar-track">
          <div class="status-bar-fill status-bar-fill--green" style="width:<?php echo $persenAktif; ?>%;"></div>
        </div>
        <p style="font-size:0.7rem; color:#5a7a5c; margin-top:5px;"><?php echo $aktif; ?> unit perkebunan</p>
      </div>
      <div class="status-bar-item">
        <div class="status-bar-top">
          <div class="status-bar-name">
            <span class="status-dot" style="background:#e8c55a;"></span> Idle / Terlantar
          </div>
          <span class="status-bar-pct"><?php echo $persenIdle; ?>%</span>
        </div>
        <div class="status-bar-track">
          <div class="status-bar-fill status-bar-fill--gold" style="width:<?php echo $persenIdle; ?>%;"></div>
        </div>
        <p style="font-size:0.7rem; color:#5a7a5c; margin-top:5px;"><?php echo $idle; ?> unit perkebunan</p>
      </div>
      <div class="status-bar-item">
        <div class="status-bar-top">
          <div class="status-bar-name">
            <span class="status-dot" style="background:#3182ce;"></span> Rehabilitasi
          </div>
          <span class="status-bar-pct"><?php echo $persenRehab; ?>%</span>
        </div>
        <div class="status-bar-track">
          <div class="status-bar-fill status-bar-fill--blue" style="width:<?php echo $persenRehab; ?>%;"></div>
        </div>
        <p style="font-size:0.7rem; color:#5a7a5c; margin-top:5px;"><?php echo $rehab; ?> unit perkebunan</p>
      </div>
    </div>

    <!-- 3. Charts -->
    <div class="section-heading">
      <div class="section-heading-icon"><i class="fas fa-chart-column"></i></div>
      <h2>Visualisasi Data</h2>
    </div>

    <div class="chart-row">
      <div class="chart-card">
        <h4><i class="fas fa-circle-half-stroke"></i> Status Lahan</h4>
        <canvas id="chartStatus"></canvas>
      </div>
      <div class="chart-card">
        <h4><i class="fas fa-bars"></i> Luas per Komoditas (Ha)</h4>
        <canvas id="chartKomoditas"></canvas>
      </div>
    </div>

    <!-- 4. Tabel Komoditas -->
    <div class="section-heading">
      <div class="section-heading-icon"><i class="fas fa-table-list"></i></div>
      <h2>Rincian Data per Komoditas</h2>
    </div>

    <table class="pdf-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Komoditas</th>
          <th>Jumlah Lahan</th>
          <th>Total Luas (Ha)</th>
          <th>Porsi Area</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($komoditasStats)): ?>
          <tr><td colspan="5" style="text-align:center; color:#888; padding:16px;">Belum ada data komoditas.</td></tr>
        <?php else: ?>
          <?php $idx = 1; foreach ($komoditasStats as $nama => $data): ?>
            <?php
              $luas   = floatval($data['luas'] ?? 0);
              $persen = $totalLuas > 0 ? round(($luas / $totalLuas) * 100, 1) : 0;
            ?>
            <tr>
              <td><?php echo $idx++; ?></td>
              <td><strong><?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></strong></td>
              <td><?php echo number_format(intval($data['jumlah'] ?? 0), 0, ',', '.'); ?> unit</td>
              <td><?php echo number_format($luas, 2, ',', '.'); ?> Ha</td>
              <td>
                <div class="tbl-bar">
                  <div class="tbl-bar-track">
                    <div class="tbl-bar-fill" style="width:<?php echo min(100, $persen); ?>%;"></div>
                  </div>
                  <span class="tbl-bar-pct"><?php echo $persen; ?>%</span>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- 5. Tabel Wilayah -->
    <div class="section-heading">
      <div class="section-heading-icon"><i class="fas fa-map-location-dot"></i></div>
      <h2>Rekapitulasi per Kabupaten / Kota</h2>
    </div>

    <table class="pdf-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Kabupaten / Kota</th>
          <th>Jumlah Lahan</th>
          <th>Total Luas (Ha)</th>
          <th>Aktif</th>
          <th>Idle</th>
          <th>Rehab.</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($perDaerah)): ?>
          <tr><td colspan="7" style="text-align:center; color:#888; padding:16px;">Belum ada data daerah.</td></tr>
        <?php else: ?>
          <?php $idx = 1; foreach ($perDaerah as $daerahName => $dStats): ?>
            <tr>
              <td><?php echo $idx++; ?></td>
              <td><strong><?php echo htmlspecialchars($daerahName, ENT_QUOTES, 'UTF-8'); ?></strong></td>
              <td><?php echo number_format(intval($dStats['jumlah'] ?? 0), 0, ',', '.'); ?></td>
              <td><?php echo number_format(floatval($dStats['total_luas'] ?? 0), 2, ',', '.'); ?> Ha</td>
              <td>
                <?php $a = intval($dStats['aktif'] ?? 0); ?>
                <?php if ($a > 0): ?>
                  <span class="badge badge--green"><?php echo $a; ?></span>
                <?php else: ?>
                  <span style="color:#ccc;">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?php $id = intval($dStats['idle'] ?? 0); ?>
                <?php if ($id > 0): ?>
                  <span class="badge badge--gold"><?php echo $id; ?></span>
                <?php else: ?>
                  <span style="color:#ccc;">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?php $rb = intval($dStats['rehabilitasi'] ?? 0); ?>
                <?php if ($rb > 0): ?>
                  <span class="badge badge--blue"><?php echo $rb; ?></span>
                <?php else: ?>
                  <span style="color:#ccc;">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- 6. Tanda Tangan -->
    <div class="signature-grid">
      <div class="signature-block">
        <p><strong>Mengetahui,</strong></p>
        <p>Kepala Dinas Perkebunan Daerah</p>
        <p>Provinsi Sulawesi Utara</p>
        <div class="signature-line"></div>
        <p><strong>( ________________________________ )</strong></p>
        <p>NIP. ____________________________</p>
      </div>
      <div class="signature-block right">
        <p>Manado, <?php echo $tanggal; ?></p>
        <p><strong>Diperiksa oleh,</strong></p>
        <p>Seksi Statistik dan Informasi</p>
        <div class="signature-line"></div>
        <p><strong>( ________________________________ )</strong></p>
        <p>NIP. ____________________________</p>
      </div>
    </div>

  </div><!-- /.pdf-body -->

  <!-- FOOTER -->
  <div class="pdf-footer">
    <span>© <?php echo $tahun; ?> <strong>Dinas Perkebunan Daerah Provinsi Sulawesi Utara</strong> — Portal Disbunda Sulut</span>
    <span>Dicetak pada <?php echo date('d M Y, H:i'); ?> WIB</span>
  </div>

</div><!-- /.pdf-document -->
</div><!-- /.page-wrapper -->

<script>
// ── CHART 1: Status Donut ───────────────────────────
new Chart(document.getElementById('chartStatus'), {
  type: 'doughnut',
  data: {
    labels: ['Aktif', 'Idle', 'Rehabilitasi'],
    datasets: [{
      data: [<?php echo $aktif; ?>, <?php echo $idle; ?>, <?php echo $rehab; ?>],
      backgroundColor: ['#2f8f46', '#e8c55a', '#3182ce'],
      borderWidth: 3,
      borderColor: '#f7fbf4',
      hoverOffset: 6
    }]
  },
  options: {
    responsive: true,
    cutout: '62%',
    plugins: {
      legend: {
        position: 'bottom',
        labels: {
          font: { family: 'Inter', size: 11, weight: '600' },
          padding: 14,
          usePointStyle: true,
          pointStyleWidth: 8
        }
      }
    }
  }
});

// ── CHART 2: Komoditas Horizontal Bar ──────────────
<?php
$chartLabels = [];
$chartData   = [];
foreach ($komoditasStats as $nama => $data) {
    $chartLabels[] = $nama;
    $chartData[]   = floatval($data['luas'] ?? 0);
}
?>
new Chart(document.getElementById('chartKomoditas'), {
  type: 'bar',
  data: {
    labels: <?php echo json_encode($chartLabels); ?>,
    datasets: [{
      label: 'Luas (Ha)',
      data: <?php echo json_encode($chartData); ?>,
      backgroundColor: [
        '#2f8f46','#4fc362','#1a5e2e','#8ed47e',
        '#3a7a50','#6fcf97','#276749','#9ae6b4'
      ],
      borderRadius: 5,
      borderWidth: 0
    }]
  },
  options: {
    indexAxis: 'y',
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      x: {
        beginAtZero: true,
        grid: { color: 'rgba(0,0,0,0.05)' },
        ticks: { font: { family: 'Inter', size: 10 }, color: '#5a7a5c' }
      },
      y: {
        grid: { display: false },
        ticks: { font: { family: 'Inter', size: 11, weight: '600' }, color: '#142013' }
      }
    }
  }
});
</script>

</body>
</html>
