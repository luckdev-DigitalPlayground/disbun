<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$perkebunanList = USE_MYSQL ? DatabaseMySQL::getAllPerkebunan() : [];
$statData = [];
if (USE_MYSQL) {
    try { $statData = DatabaseMySQL::getStatistikPerkebunan(); } catch(Exception $e) {}
}
$totalPerkebunan = count($perkebunanList);
$totalLuas = array_sum(array_column($perkebunanList, 'luas_area'));
$dateNow = date('d F Y');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ekspor PDF Laporan — Admin Disbunda</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="../style.css" />
  <style>
    /* Screen layout */
    .admin-layout { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
    .admin-main {
      background: linear-gradient(135deg, #0f2818 0%, #1a3a26 25%, #0d2817 50%, #1f4a33 75%, #0f2818 100%);
      background-attachment: fixed; padding: 28px; position: relative; overflow: hidden;
    }
    .admin-main::before {
      content: ''; position: fixed; top: 0; left: 240px; right: 0; bottom: 0;
      background: radial-gradient(circle at 20% 50%, rgba(79,195,98,.1) 0%, transparent 50%);
      pointer-events: none; z-index: 1;
    }
    .admin-main > * { position: relative; z-index: 2; }
    .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; color: #fff; flex-wrap: wrap; gap: 16px; }
    .page-header h1 { font-size: 2rem; font-weight: 800; background: linear-gradient(135deg, #fff, #e0f2e0); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .page-header p { color: rgba(255,255,255,.65); margin-top: 4px; }

    .export-options {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 18px; margin-bottom: 32px;
    }
    .export-card {
      background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.15);
      border-radius: 16px; padding: 24px; color: #fff; cursor: pointer;
      transition: all .3s cubic-bezier(.34,1.56,.64,1); text-align: center;
    }
    .export-card:hover { background: rgba(47,143,70,.2); border-color: rgba(47,143,70,.5); transform: translateY(-4px); }
    .export-card .icon { font-size: 2.5rem; margin-bottom: 12px; }
    .export-card h3 { font-size: 1.1rem; font-weight: 700; margin-bottom: 8px; }
    .export-card p { font-size: .85rem; color: rgba(255,255,255,.6); line-height: 1.5; margin-bottom: 16px; }
    .btn-export {
      background: linear-gradient(135deg, #2f8f46, #4fc362); color: #fff;
      border: none; padding: 10px 20px; border-radius: 10px; font-weight: 700;
      cursor: pointer; font-size: .9rem; transition: all .3s ease; width: 100%;
    }
    .btn-export:hover { box-shadow: 0 8px 20px rgba(47,143,70,.4); }

    /* ======================================
       AREA PRINT - Hanya muncul saat print
       ====================================== */
    #print-area { display: none; }

    @media print {
      body > * { display: none !important; }
      #print-area {
        display: block !important;
        font-family: 'Times New Roman', serif;
        font-size: 11pt; color: #000;
        margin: 0; padding: 0;
      }
      .pr-page { page-break-after: always; padding: 1.5cm 2cm; }
      .pr-page:last-child { page-break-after: auto; }

      /* Header surat */
      .pr-kop { text-align: center; border-bottom: 3px solid #000; padding-bottom: 14px; margin-bottom: 20px; }
      .pr-kop h1 { font-size: 16pt; font-weight: bold; margin: 0 0 4px; text-transform: uppercase; }
      .pr-kop h2 { font-size: 13pt; font-weight: bold; margin: 0 0 6px; }
      .pr-kop p { font-size: 9pt; margin: 0; }

      /* Judul laporan */
      .pr-title { text-align: center; margin: 20px 0; }
      .pr-title h2 { font-size: 14pt; font-weight: bold; text-transform: uppercase; border-bottom: 1px solid #000; padding-bottom: 6px; display: inline-block; }

      /* Info laporan */
      .pr-meta { display: flex; justify-content: space-between; margin-bottom: 18px; font-size: 10pt; }
      .pr-meta-item { }
      .pr-meta-item strong { display: block; }

      /* Tabel */
      .pr-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 10pt; }
      .pr-table th { background: #d9e8d9; border: 1px solid #333; padding: 7px 10px; font-weight: bold; text-align: left; }
      .pr-table td { border: 1px solid #666; padding: 6px 10px; vertical-align: top; }
      .pr-table tbody tr:nth-child(even) { background: #f5f5f5; }

      /* Statistik boxes */
      .pr-stat-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 24px; }
      .pr-stat-box { border: 2px solid #2f8f46; border-radius: 8px; padding: 12px; text-align: center; }
      .pr-stat-box strong { display: block; font-size: 20pt; font-weight: bold; color: #1a5e2e; }
      .pr-stat-box span { font-size: 9pt; color: #444; }

      /* TTD Section */
      .pr-ttd { margin-top: 40px; display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
      .pr-ttd-box { text-align: center; }
      .pr-ttd-box p { margin: 0; font-size: 10pt; }
      .pr-ttd-space { height: 70px; }

      /* Komoditas grid */
      .pr-komoditas-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 20px; }
      .pr-komoditas-item { border: 1px solid #ccc; padding: 10px 14px; border-radius: 6px; }
      .pr-komoditas-item strong { font-size: 12pt; color: #1a5e2e; display: block; margin-bottom: 4px; }
      .pr-komoditas-item span { font-size: 9pt; color: #555; }

      @page { margin: 1cm; size: A4 portrait; }
    }

    @media (max-width: 768px) { .admin-layout { grid-template-columns: 1fr; } .admin-main::before { left: 0; } }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>
  <main class="admin-main">
    <div class="page-header">
      <div>
        <h1>📄 Ekspor Laporan PDF</h1>
        <p>Cetak laporan data perkebunan dalam format dokumen resmi siap ekspor.</p>
      </div>
      <a href="dashboard.php" style="background:rgba(255,255,255,.1);color:#fff;padding:9px 16px;border-radius:10px;text-decoration:none;font-size:.9rem;border:1px solid rgba(255,255,255,.15);">← Dashboard</a>
    </div>

    <!-- Pilihan Ekspor -->
    <div class="export-options">
      <div class="export-card" onclick="printLaporan('ringkasan')">
        <div class="icon">📊</div>
        <h3>Laporan Ringkasan</h3>
        <p>Laporan statistik agregat: total perkebunan, luas, distribusi komoditas dan status lahan.</p>
        <button class="btn-export"><i class="fas fa-print"></i> Cetak / Ekspor PDF</button>
      </div>
      <div class="export-card" onclick="printLaporan('daftar')">
        <div class="icon">📋</div>
        <h3>Daftar Perkebunan</h3>
        <p>Daftar lengkap semua perkebunan terdaftar beserta informasi pemilik dan komoditas.</p>
        <button class="btn-export"><i class="fas fa-print"></i> Cetak / Ekspor PDF</button>
      </div>
      <div class="export-card" onclick="printLaporan('komoditas')">
        <div class="icon">🌿</div>
        <h3>Laporan Per Komoditas</h3>
        <p>Rincian luas dan jumlah perkebunan yang dikelompokkan berdasarkan jenis komoditas.</p>
        <button class="btn-export"><i class="fas fa-print"></i> Cetak / Ekspor PDF</button>
      </div>
    </div>

    <div style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:14px;padding:20px;color:rgba(255,255,255,.7);font-size:.9rem;">
      <i class="fas fa-info-circle" style="color:#4fc362;margin-right:8px"></i>
      <strong style="color:#fff">Cara penggunaan:</strong> Klik tombol "Cetak / Ekspor PDF" di atas. Browser akan membuka dialog cetak. Pilih <strong>"Save as PDF"</strong> atau <strong>"Microsoft Print to PDF"</strong> sebagai printer untuk menyimpan sebagai file PDF.
    </div>
  </main>
</div>

<!-- AREA PRINT -->
<div id="print-area">

  <!-- HALAMAN 1: Ringkasan -->
  <div class="pr-page" id="print-ringkasan" style="display:none">
    <div class="pr-kop">
      <h1>Pemerintah Provinsi Sulawesi Utara</h1>
      <h2>Dinas Perkebunan Daerah Provinsi Sulawesi Utara</h2>
      <p>Kalasey Dua, Kecamatan Mandolang, Kabupaten Minahasa, Sulawesi Utara</p>
      <p>Email: disbunda@sulutprov.go.id &nbsp;|&nbsp; Telp: (0431) 123456</p>
    </div>

    <div class="pr-title">
      <h2>Laporan Ringkasan Data Perkebunan</h2>
    </div>

    <div class="pr-meta">
      <div class="pr-meta-item"><strong>Tanggal Laporan</strong><?= $dateNow ?></div>
      <div class="pr-meta-item"><strong>Dicetak Oleh</strong><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Admin') ?></div>
      <div class="pr-meta-item"><strong>Status</strong>Data Resmi</div>
    </div>

    <div class="pr-stat-row">
      <div class="pr-stat-box"><strong><?= $totalPerkebunan ?></strong><span>Total Perkebunan</span></div>
      <div class="pr-stat-box"><strong><?= number_format($totalLuas, 0, ',', '.') ?></strong><span>Total Luas (ha)</span></div>
      <div class="pr-stat-box"><strong><?= count(array_unique(array_column($perkebunanList, 'jenis_komoditas'))) ?></strong><span>Jenis Komoditas</span></div>
      <div class="pr-stat-box"><strong><?= count(array_unique(array_column($perkebunanList, 'daerah'))) ?></strong><span>Kabupaten/Kota</span></div>
    </div>

    <h3 style="margin:0 0 12px;font-size:12pt;">A. Distribusi Status Lahan</h3>
    <?php
    $statusGroups = [];
    foreach ($perkebunanList as $p) {
        $s = $p['status_lahan'] ?? 'aktif';
        if (!isset($statusGroups[$s])) $statusGroups[$s] = ['jumlah'=>0,'luas'=>0];
        $statusGroups[$s]['jumlah']++;
        $statusGroups[$s]['luas'] += $p['luas_area'] ?? 0;
    }
    ?>
    <table class="pr-table">
      <thead><tr><th>Status Lahan</th><th>Jumlah Perkebunan</th><th>Total Luas (ha)</th><th>%</th></tr></thead>
      <tbody>
        <?php foreach ($statusGroups as $s => $d): ?>
          <tr>
            <td><?= ucfirst($s) ?></td>
            <td><?= $d['jumlah'] ?></td>
            <td><?= number_format($d['luas'], 2, ',', '.') ?></td>
            <td><?= $totalPerkebunan > 0 ? round($d['jumlah']/$totalPerkebunan*100, 1) : 0 ?>%</td>
          </tr>
        <?php endforeach; ?>
        <tr style="font-weight:bold;background:#d9e8d9">
          <td>TOTAL</td><td><?= $totalPerkebunan ?></td>
          <td><?= number_format($totalLuas, 2, ',', '.') ?></td><td>100%</td>
        </tr>
      </tbody>
    </table>

    <h3 style="margin:16px 0 12px;font-size:12pt;">B. Distribusi per Komoditas</h3>
    <?php
    $komGroups = [];
    foreach ($perkebunanList as $p) {
        $k = $p['jenis_komoditas'] ?? 'Lainnya';
        if (!isset($komGroups[$k])) $komGroups[$k] = ['jumlah'=>0,'luas'=>0];
        $komGroups[$k]['jumlah']++;
        $komGroups[$k]['luas'] += $p['luas_area'] ?? 0;
    }
    arsort($komGroups);
    ?>
    <table class="pr-table">
      <thead><tr><th>No</th><th>Komoditas</th><th>Jumlah</th><th>Luas (ha)</th><th>Rata-rata (ha)</th></tr></thead>
      <tbody>
        <?php $i=1; foreach ($komGroups as $k => $d): ?>
          <tr>
            <td><?= $i++ ?></td><td><?= htmlspecialchars($k) ?></td>
            <td><?= $d['jumlah'] ?></td><td><?= number_format($d['luas'], 2, ',', '.') ?></td>
            <td><?= $d['jumlah'] > 0 ? number_format($d['luas']/$d['jumlah'], 2, ',', '.') : '-' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="pr-ttd">
      <div class="pr-ttd-box"><p>Mengetahui,</p><p>Kepala Dinas Perkebunan</p><p>Provinsi Sulawesi Utara</p><div class="pr-ttd-space"></div><p><strong>__________________________</strong></p><p>NIP. ...</p></div>
      <div class="pr-ttd-box"><p>Manado, <?= $dateNow ?></p><p>Penyusun Laporan</p><div class="pr-ttd-space"></div><p><strong><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator') ?></strong></p><p>NIP. ...</p></div>
    </div>
  </div>

  <!-- HALAMAN 2: Daftar Perkebunan -->
  <div class="pr-page" id="print-daftar" style="display:none">
    <div class="pr-kop">
      <h1>Pemerintah Provinsi Sulawesi Utara</h1>
      <h2>Dinas Perkebunan Daerah Provinsi Sulawesi Utara</h2>
      <p>Kalasey Dua, Kecamatan Mandolang, Kabupaten Minahasa, Sulawesi Utara</p>
    </div>
    <div class="pr-title"><h2>Daftar Perkebunan Terdaftar</h2></div>
    <div class="pr-meta">
      <div class="pr-meta-item"><strong>Tanggal</strong><?= $dateNow ?></div>
      <div class="pr-meta-item"><strong>Total Data</strong><?= $totalPerkebunan ?> perkebunan</div>
    </div>
    <table class="pr-table">
      <thead>
        <tr>
          <th>No</th><th>Nama Perkebunan</th><th>Komoditas</th>
          <th>Luas (ha)</th><th>Status</th><th>Daerah</th><th>Pemilik</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($perkebunanList)): ?>
          <tr><td colspan="7" style="text-align:center;color:#888;padding:20px">Belum ada data perkebunan</td></tr>
        <?php else: foreach ($perkebunanList as $i => $p): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= htmlspecialchars($p['nama_perkebunan'] ?? '-') ?></td>
            <td><?= htmlspecialchars($p['jenis_komoditas'] ?? '-') ?></td>
            <td><?= number_format($p['luas_area'] ?? 0, 2, ',', '.') ?></td>
            <td><?= ucfirst($p['status_lahan'] ?? '-') ?></td>
            <td><?= htmlspecialchars($p['daerah'] ?? '-') ?></td>
            <td><?= htmlspecialchars($p['pemilik_nama'] ?? '-') ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
    <div class="pr-ttd">
      <div class="pr-ttd-box"><p>Kepala Dinas Perkebunan<br>Provinsi Sulawesi Utara</p><div class="pr-ttd-space"></div><p><strong>__________________________</strong></p></div>
      <div class="pr-ttd-box"><p>Manado, <?= $dateNow ?></p><p>Penyusun</p><div class="pr-ttd-space"></div><p><strong><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator') ?></strong></p></div>
    </div>
  </div>

  <!-- HALAMAN 3: Per Komoditas -->
  <div class="pr-page" id="print-komoditas" style="display:none">
    <div class="pr-kop">
      <h1>Pemerintah Provinsi Sulawesi Utara</h1>
      <h2>Dinas Perkebunan Daerah Provinsi Sulawesi Utara</h2>
      <p>Kalasey Dua, Kecamatan Mandolang, Kabupaten Minahasa, Sulawesi Utara</p>
    </div>
    <div class="pr-title"><h2>Laporan Perkebunan Per Komoditas</h2></div>
    <div class="pr-meta">
      <div class="pr-meta-item"><strong>Tanggal</strong><?= $dateNow ?></div>
      <div class="pr-meta-item"><strong>Jumlah Komoditas</strong><?= count($komGroups) ?> jenis</div>
    </div>

    <div class="pr-komoditas-grid">
      <?php foreach ($komGroups as $k => $d): ?>
        <div class="pr-komoditas-item">
          <strong><?= htmlspecialchars($k) ?></strong>
          <span><?= $d['jumlah'] ?> perkebunan &nbsp;|&nbsp; <?= number_format($d['luas'], 2, ',', '.') ?> ha</span>
        </div>
      <?php endforeach; ?>
    </div>

    <?php foreach ($komGroups as $k => $d):
      $subList = array_filter($perkebunanList, fn($p) => ($p['jenis_komoditas'] ?? '') === $k);
      if (empty($subList)) continue;
    ?>
      <h3 style="margin:18px 0 8px;font-size:11pt;border-bottom:1px solid #ccc;padding-bottom:4px">Komoditas: <?= htmlspecialchars($k) ?></h3>
      <table class="pr-table" style="font-size:9pt">
        <thead><tr><th>No</th><th>Nama Perkebunan</th><th>Luas (ha)</th><th>Status</th><th>Daerah</th></tr></thead>
        <tbody>
          <?php $j=1; foreach ($subList as $p): ?>
            <tr><td><?= $j++ ?></td><td><?= htmlspecialchars($p['nama_perkebunan'] ?? '-') ?></td><td><?= number_format($p['luas_area'] ?? 0, 2, ',', '.') ?></td><td><?= ucfirst($p['status_lahan'] ?? '-') ?></td><td><?= htmlspecialchars($p['daerah'] ?? '-') ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endforeach; ?>

    <div class="pr-ttd">
      <div class="pr-ttd-box"><p>Kepala Dinas Perkebunan<br>Provinsi Sulawesi Utara</p><div class="pr-ttd-space"></div><p><strong>__________________________</strong></p></div>
      <div class="pr-ttd-box"><p>Manado, <?= $dateNow ?></p><p>Penyusun</p><div class="pr-ttd-space"></div><p><strong><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator') ?></strong></p></div>
    </div>
  </div>

</div><!-- end print-area -->

<script>
function printLaporan(type) {
  // Show/hide sections
  ['ringkasan','daftar','komoditas'].forEach(t => {
    document.getElementById('print-' + t).style.display = (t === type) ? 'block' : 'none';
  });
  document.getElementById('print-area').style.display = 'block';
  setTimeout(() => { window.print(); }, 200);
}
window.addEventListener('afterprint', () => {
  document.getElementById('print-area').style.display = 'none';
  ['ringkasan','daftar','komoditas'].forEach(t => {
    document.getElementById('print-' + t).style.display = 'none';
  });
});
</script>
</body>
</html>
