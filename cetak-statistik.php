<?php
require __DIR__ . '/includes/config.php';

// Ambil data statistik
$statsData = null;
try {
    if (USE_MYSQL) {
        // Panggil via internal function jika tersedia
        $statsData = DatabaseMySQL::getStatistikPerkebunan();
    }
} catch (Exception $e) {
    $statsData = null;
}

$tanggal = date('d F Y');
$tahun   = date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Laporan Statistik Perkebunan — Disbunda Sulut <?php echo $tahun; ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Outfit', sans-serif; color: #142013; background: #f7fbf4; }

    /* Print button (tidak ikut cetak) */
    .print-actions {
      position: fixed; top: 20px; right: 20px;
      display: flex; gap: 10px; z-index: 999;
    }
    .btn-print {
      background: linear-gradient(135deg, #2f8f46, #1f5f2f);
      color: #fff; border: none; padding: 12px 24px;
      border-radius: 10px; font-family: inherit; font-size: 0.95rem;
      font-weight: 700; cursor: pointer;
      box-shadow: 0 4px 14px rgba(47,143,70,.35);
      display: inline-flex; align-items: center; gap: 8px;
      transition: all .3s ease;
    }
    .btn-print:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(47,143,70,.45); }
    .btn-back {
      background: #fff; color: #142013; border: 1.5px solid #dce9d7;
      padding: 12px 20px; border-radius: 10px; font-family: inherit;
      font-size: 0.95rem; font-weight: 600; cursor: pointer;
      display: inline-flex; align-items: center; gap: 8px;
      transition: all .3s ease;
    }
    .btn-back:hover { border-color: #2f8f46; color: #2f8f46; }

    /* Dokumen PDF */
    .pdf-document {
      max-width: 800px; margin: 30px auto; padding: 0;
      background: #fff; box-shadow: 0 4px 40px rgba(0,0,0,.12);
    }

    /* Header Laporan */
    .pdf-header {
      background: linear-gradient(135deg, #0f2818 0%, #1a3a26 100%);
      color: #fff; padding: 32px 40px;
      display: flex; align-items: center; gap: 20px;
    }
    .pdf-header img { width: 72px; height: 72px; flex-shrink: 0; }
    .pdf-header-text h1 { font-size: 1.4rem; font-weight: 800; line-height: 1.2; }
    .pdf-header-text p { color: rgba(255,255,255,.75); font-size: 0.88rem; margin-top: 4px; }

    .pdf-title-bar {
      background: linear-gradient(90deg, #2f8f46, #4fc362);
      color: #fff;
      padding: 14px 40px;
      font-size: 1rem;
      font-weight: 700;
      letter-spacing: 0.5px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .pdf-title-bar span { font-size: 0.85rem; opacity: .85; }

    /* Body */
    .pdf-body { padding: 32px 40px; }

    /* Section heading */
    .pdf-section-title {
      font-size: 1rem; font-weight: 800;
      color: #1f5f2f;
      text-transform: uppercase;
      letter-spacing: 1px;
      padding-bottom: 8px;
      border-bottom: 2px solid #dce9d7;
      margin: 28px 0 18px;
      display: flex; align-items: center; gap: 8px;
    }
    .pdf-section-title:first-child { margin-top: 0; }

    /* Stat boxes */
    .pdf-stat-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 12px;
      margin-bottom: 24px;
    }
    .pdf-stat-box {
      background: #f0f9ed;
      border: 1px solid #dce9d7;
      border-radius: 10px;
      padding: 16px 12px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }
    .pdf-stat-box::before {
      content: ''; position: absolute;
      top: 0; left: 0; right: 0; height: 3px;
      background: linear-gradient(90deg, #2f8f46, #4fc362);
    }
    .pdf-stat-box .icon { font-size: 1.4rem; margin-bottom: 6px; }
    .pdf-stat-box strong { display: block; font-size: 1.8rem; font-weight: 800; color: #2f8f46; line-height: 1; }
    .pdf-stat-box span { font-size: 0.78rem; color: #5a7a5c; font-weight: 500; }

    /* Tabel */
    .pdf-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
    .pdf-table thead th {
      background: #f0f9ed; color: #1f5f2f;
      padding: 11px 14px; font-size: 0.85rem; font-weight: 700;
      text-align: left; border-bottom: 2px solid #dce9d7;
    }
    .pdf-table tbody tr:nth-child(even) { background: #fafffe; }
    .pdf-table tbody td {
      padding: 10px 14px; font-size: 0.88rem; color: #3f5842;
      border-bottom: 1px solid #f0f0f0;
    }
    .pdf-table tbody tr:last-child td { border-bottom: none; }
    .pdf-table tbody td:first-child { font-weight: 600; color: #142013; }

    /* Badge */
    .badge { display: inline-block; padding: 2px 9px; border-radius: 99px; font-size: 0.75rem; font-weight: 700; }
    .badge-aktif { background: #d4edda; color: #155724; }
    .badge-idle { background: #fff3cd; color: #856404; }
    .badge-rehabilitasi { background: #cce5ff; color: #004085; }

    /* Chart */
    .pdf-chart-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px; }
    .pdf-chart-card { background: #f7fbf4; border: 1px solid #dce9d7; border-radius: 10px; padding: 18px; }
    .pdf-chart-card h4 { font-size: 0.88rem; font-weight: 700; color: #142013; margin-bottom: 12px; }
    .pdf-chart-card canvas { max-height: 200px; }

    /* Footer */
    .pdf-footer {
      background: #f7fbf4;
      border-top: 1px solid #dce9d7;
      padding: 18px 40px;
      display: flex; justify-content: space-between; align-items: center;
      font-size: 0.78rem; color: #7a8a7b;
    }
    .pdf-footer strong { color: #2f8f46; }

    /* Disclaimer */
    .pdf-disclaimer {
      background: #fff8e1;
      border: 1px solid #ffe082;
      border-radius: 8px;
      padding: 12px 16px;
      font-size: 0.82rem;
      color: #856404;
      margin-top: 16px;
    }

    /* ============================================================
       PRINT STYLES
    ============================================================ */
    @media print {
      body { background: #fff; }
      .print-actions { display: none !important; }
      .pdf-document { max-width: 100%; margin: 0; box-shadow: none; }
      .pdf-body { padding: 24px 32px; }
      .pdf-stat-grid { break-inside: avoid; }
      .pdf-table { break-inside: auto; }
      .pdf-table tr { break-inside: avoid; }
      .pdf-chart-grid { break-inside: avoid; }
      @page {
        size: A4 portrait;
        margin: 1.5cm 1.5cm 2cm 1.5cm;
      }
    }
  </style>
</head>
<body>

<!-- Tombol aksi (tidak cetak) -->
<div class="print-actions">
  <button class="btn-back" onclick="window.history.back()">
    ← Kembali
  </button>
  <button class="btn-print" onclick="window.print()">
    🖨️ Cetak / Simpan PDF
  </button>
</div>

<!-- Dokumen Laporan -->
<div class="pdf-document">

  <!-- Header -->
  <div class="pdf-header">
    <img src="../get-logo.php" alt="Logo Disbunda" onerror="this.style.display='none'">
    <div class="pdf-header-text">
      <h1>DINAS PERKEBUNAN DAERAH<br>PROVINSI SULAWESI UTARA</h1>
      <p>Kalasey Dua, Kec. Mandolang, Kab. Minahasa, Sulawesi Utara</p>
      <p>Telp: (0431) 123456 | disbunda@sulutprov.go.id</p>
    </div>
  </div>

  <!-- Title Bar -->
  <div class="pdf-title-bar">
    <span>📊 LAPORAN STATISTIK PERKEBUNAN SULAWESI UTARA</span>
    <span>Dicetak: <?php echo $tanggal; ?></span>
  </div>

  <!-- Body -->
  <div class="pdf-body">

    <!-- Ringkasan Statistik -->
    <div class="pdf-section-title">📈 Ringkasan Data Perkebunan</div>
    <div class="pdf-stat-grid">
      <div class="pdf-stat-box">
        <div class="icon">🌿</div>
        <strong id="pdf-total">—</strong>
        <span>Total Perkebunan</span>
      </div>
      <div class="pdf-stat-box">
        <div class="icon">📐</div>
        <strong id="pdf-luas">—</strong>
        <span>Total Luas (ha)</span>
      </div>
      <div class="pdf-stat-box">
        <div class="icon">✅</div>
        <strong id="pdf-aktif">—</strong>
        <span>Lahan Aktif</span>
      </div>
      <div class="pdf-stat-box">
        <div class="icon">🏷️</div>
        <strong id="pdf-komoditas">—</strong>
        <span>Jenis Komoditas</span>
      </div>
    </div>

    <!-- Charts -->
    <div class="pdf-section-title">📊 Visualisasi Data</div>
    <div class="pdf-chart-grid">
      <div class="pdf-chart-card">
        <h4>Distribusi Status Lahan</h4>
        <canvas id="pdfChartStatus"></canvas>
      </div>
      <div class="pdf-chart-card">
        <h4>Luas per Komoditas (ha)</h4>
        <canvas id="pdfChartKomoditas"></canvas>
      </div>
    </div>

    <!-- Tabel Detail Komoditas -->
    <div class="pdf-section-title">📋 Rincian Data per Komoditas</div>
    <table class="pdf-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Komoditas</th>
          <th>Jumlah Perkebunan</th>
          <th>Total Luas (ha)</th>
          <th>Rata-rata Luas (ha)</th>
        </tr>
      </thead>
      <tbody id="pdf-tbody">
        <tr><td colspan="5" style="text-align:center;color:#888;padding:20px">Memuat data...</td></tr>
      </tbody>
    </table>

    <!-- Tabel Status Lahan -->
    <div class="pdf-section-title">🟢 Data Status Lahan</div>
    <table class="pdf-table">
      <thead>
        <tr>
          <th>Status</th>
          <th>Jumlah Perkebunan</th>
          <th>Total Luas (ha)</th>
          <th>Persentase</th>
        </tr>
      </thead>
      <tbody id="pdf-tbody-status">
        <tr><td colspan="4" style="text-align:center;color:#888;padding:20px">Memuat data...</td></tr>
      </tbody>
    </table>

    <!-- Disclaimer -->
    <div class="pdf-disclaimer">
      ⚠️ <strong>Catatan:</strong> Data yang tersaji merupakan data simulasi representatif untuk keperluan sistem informasi. Data aktual dapat diperoleh langsung dari Seksi Statistik dan Informasi Dinas Perkebunan Daerah Provinsi Sulawesi Utara.
    </div>

    <!-- Tanda Tangan -->
    <div style="margin-top: 40px; display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
      <div style="font-size:0.88rem;color:#5a7a5c;">
        <p style="margin-bottom: 4px;"><strong>Mengetahui,</strong></p>
        <p>Kepala Dinas Perkebunan Daerah</p>
        <p>Provinsi Sulawesi Utara</p>
        <div style="height: 60px; border-bottom: 1px solid #dce9d7; margin: 16px 0;"></div>
        <p><strong>(_________________________)</strong></p>
        <p>NIP. ___________________________</p>
      </div>
      <div style="font-size:0.88rem;color:#5a7a5c;text-align:right;">
        <p>Manado, <?php echo $tanggal; ?></p>
        <p style="margin-top: 4px;"><strong>Diperiksa oleh,</strong></p>
        <p>Seksi Statistik dan Informasi</p>
        <div style="height: 60px; border-bottom: 1px solid #dce9d7; margin: 16px 0;"></div>
        <p><strong>(_________________________)</strong></p>
        <p>NIP. ___________________________</p>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <div class="pdf-footer">
    <span>© <?php echo $tahun; ?> <strong>Dinas Perkebunan Daerah Provinsi Sulawesi Utara</strong> — Portal Disbunda Sulut</span>
    <span>Halaman 1 dari 1</span>
  </div>
</div>

<script>
const greenPalette = ['#2f8f46','#4fc362','#1a5e2e','#8ed47e','#1f4a33','#b5e8a8','#3a7a50','#6fcf97'];

async function loadData() {
  try {
    const [statRes, geoRes] = await Promise.all([
      fetch('../admin/sig-handler.php?action=get_statistics&json=1'),
      fetch('../admin/sig-handler.php?action=get_statistics&json=1')
    ]);
    const statData = await statRes.json();
    if (!statData.success) throw new Error('No data');

    const s = statData.data;

    // Fill overview
    document.getElementById('pdf-total').textContent = s.total_perkebunan ?? 0;
    document.getElementById('pdf-luas').textContent = s.total_luas
      ? Number(s.total_luas).toLocaleString('id', {maximumFractionDigits:0}) : 0;
    document.getElementById('pdf-aktif').textContent = s.per_status?.aktif?.jumlah ?? 0;
    document.getElementById('pdf-komoditas').textContent = Object.keys(s.per_komoditas || {}).length;

    // Chart 1: Status Pie
    const statusLabels = Object.keys(s.per_status || {});
    const statusData   = statusLabels.map(k => s.per_status[k].jumlah || 0);
    new Chart(document.getElementById('pdfChartStatus'), {
      type: 'pie',
      data: {
        labels: statusLabels.map(l => l.charAt(0).toUpperCase() + l.slice(1)),
        datasets: [{ data: statusData, backgroundColor: ['#2f8f46','#f0a300','#2196f3'], borderWidth: 2, borderColor: '#fff' }]
      },
      options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { family:'Outfit', size:11 } } } } }
    });

    // Chart 2: Komoditas bar
    const sorted = Object.entries(s.per_komoditas || {}).sort((a,b) => (b[1].luas||0)-(a[1].luas||0));
    new Chart(document.getElementById('pdfChartKomoditas'), {
      type: 'bar',
      data: {
        labels: sorted.map(([k]) => k),
        datasets: [{ label: 'Luas (ha)', data: sorted.map(([,v]) => v.luas||0), backgroundColor: greenPalette, borderRadius: 4, borderSkipped: false }]
      },
      options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, grid: { color: '#f0f0f0' } }, y: { grid: { display: false } } } }
    });

    // Tabel komoditas
    const tbody = document.getElementById('pdf-tbody');
    if (sorted.length > 0) {
      tbody.innerHTML = sorted.map(([k,v], i) => `
        <tr>
          <td>${i+1}</td>
          <td>${k}</td>
          <td>${v.jumlah || 0}</td>
          <td>${v.luas ? Number(v.luas).toLocaleString('id',{maximumFractionDigits:2}) : 0}</td>
          <td>${v.jumlah && v.luas ? Number(v.luas/v.jumlah).toLocaleString('id',{maximumFractionDigits:2}) : '—'}</td>
        </tr>
      `).join('');
    } else {
      tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:#888;padding:20px">Belum ada data perkebunan.</td></tr>';
    }

    // Tabel status
    const tbodyStatus = document.getElementById('pdf-tbody-status');
    const totalPerk = s.total_perkebunan || 1;
    if (statusLabels.length > 0) {
      tbodyStatus.innerHTML = statusLabels.map((k,i) => {
        const v = s.per_status[k];
        const pct = ((v.jumlah||0) / totalPerk * 100).toFixed(1);
        const badgeClass = k === 'aktif' ? 'badge-aktif' : k === 'idle' ? 'badge-idle' : 'badge-rehabilitasi';
        return `
          <tr>
            <td><span class="badge ${badgeClass}">${k.charAt(0).toUpperCase()+k.slice(1)}</span></td>
            <td>${v.jumlah || 0}</td>
            <td>${v.luas ? Number(v.luas).toLocaleString('id',{maximumFractionDigits:2}) : 0}</td>
            <td>${pct}%</td>
          </tr>`;
      }).join('');
    } else {
      tbodyStatus.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#888;padding:20px">Belum ada data.</td></tr>';
    }

  } catch(e) {
    // Tampilkan fallback data dummy untuk demo
    document.getElementById('pdf-total').textContent = '147';
    document.getElementById('pdf-luas').textContent = '12.480';
    document.getElementById('pdf-aktif').textContent = '98';
    document.getElementById('pdf-komoditas').textContent = '7';

    const dummySorted = [['Kelapa',{jumlah:48,luas:5200}],['Cengkeh',{jumlah:32,luas:2800}],['Pala',{jumlah:25,luas:1600}],['Kakao',{jumlah:20,luas:1400}],['Vanili',{jumlah:12,luas:800}],['Kelapa Sawit',{jumlah:7,luas:540}],['Kopi',{jumlah:3,luas:140}]];

    new Chart(document.getElementById('pdfChartStatus'), {
      type: 'pie',
      data: { labels: ['Aktif','Idle','Rehabilitasi'], datasets: [{ data: [98,30,19], backgroundColor: ['#2f8f46','#f0a300','#2196f3'], borderWidth: 2, borderColor: '#fff' }] },
      options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { family:'Outfit', size:11 } } } } }
    });
    new Chart(document.getElementById('pdfChartKomoditas'), {
      type: 'bar',
      data: { labels: dummySorted.map(([k])=>k), datasets: [{ label: 'Luas (ha)', data: dummySorted.map(([,v])=>v.luas), backgroundColor: greenPalette, borderRadius: 4 }] },
      options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, grid: { color: '#f0f0f0' } }, y: { grid: { display: false } } } }
    });

    document.getElementById('pdf-tbody').innerHTML = dummySorted.map(([k,v],i) =>
      `<tr><td>${i+1}</td><td>${k}</td><td>${v.jumlah}</td><td>${v.luas.toLocaleString('id')}</td><td>${(v.luas/v.jumlah).toFixed(1)}</td></tr>`
    ).join('');
    document.getElementById('pdf-tbody-status').innerHTML = `
      <tr><td><span class="badge badge-aktif">Aktif</span></td><td>98</td><td>8.960</td><td>66.7%</td></tr>
      <tr><td><span class="badge badge-idle">Idle</span></td><td>30</td><td>2.100</td><td>20.4%</td></tr>
      <tr><td><span class="badge badge-rehabilitasi">Rehabilitasi</span></td><td>19</td><td>1.420</td><td>12.9%</td></tr>`;
  }
}

loadData();
</script>
</body>
</html>
