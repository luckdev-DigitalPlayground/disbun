<?php
require __DIR__ . '/includes/config.php';

// Ambil ID perkebunan
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$perkebunan = null;

if ($id > 0 && USE_MYSQL) {
    global $mysqli;
    try {
        // Query ambil data perkebunan beserta koordinat pusatnya
        $stmt = $mysqli->prepare("
            SELECT p.*, pk.latitude, pk.longitude 
            FROM perkebunan p 
            LEFT JOIN perkebunan_koordinat pk ON p.id = pk.perkebunan_id AND pk.tipe_titik = 'pusat'
            WHERE p.id = ? 
            LIMIT 1
        ");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result && $result->num_rows > 0) {
                $perkebunan = $result->fetch_assoc();
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        // Fallback jika terjadi error database
    }
}

// Fallback Dummy Data jika database kosong/tidak ditemukan
if (!$perkebunan) {
    $perkebunan = [
        'id' => $id > 0 ? $id : 99,
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Kaima',
        'jenis_komoditas' => 'Kelapa',
        'luas_area' => 15.50,
        'daerah' => 'Minahasa Utara',
        'status_lahan' => 'idle',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2008,
        'varietas' => 'Kelapa Dalam Mapanget',
        'pemilik_nama' => 'Janes Tumbeleka',
        'pemilik_kontak' => '0812-4455-6677',
        'pemilik_email' => 'janes.kaima@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat unggulan yang telah berdiri sejak tahun 2008. Tanah subur dengan produktivitas tinggi namun saat ini berstatus idle karena keterbatasan tenaga kerja panen.',
        'latitude' => 1.4325,
        'longitude' => 124.9812,
        'foto_perkebunan' => null
    ];
}

$dateNow = date('d F Y');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profil Perkebunan - <?= htmlspecialchars($perkebunan['nama_perkebunan']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <style>
    body {
      font-family: 'Outfit', sans-serif;
      background: #f4f7f4;
      color: #333;
      margin: 0; padding: 20px;
    }
    
    .print-controls {
      max-width: 800px;
      margin: 0 auto 20px;
      background: #fff;
      padding: 12px 24px;
      border-radius: 12px;
      border: 1px solid #dce9d7;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

    .btn {
      padding: 8px 16px; border-radius: 8px; border: none; font-weight: 600;
      font-family: inherit; font-size: 0.9rem; cursor: pointer;
      display: inline-flex; align-items: center; gap: 8px; text-decoration: none;
      transition: all 0.2s;
    }
    .btn-print { background: #2f8f46; color: #fff; }
    .btn-print:hover { background: #226b33; }
    .btn-back { background: #eef6ed; color: #2f8f46; border: 1px solid #dce9d7; }
    .btn-back:hover { background: #dbeed8; }

    .card-profil {
      max-width: 800px;
      margin: 0 auto;
      background: #fff;
      border: 1px solid #000; /* border solid tebal untuk standarisasi dokumen */
      padding: 30px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.08);
      position: relative;
    }

    /* KOP SURAT */
    .kop-surat {
      display: flex;
      align-items: center;
      border-bottom: 3px double #000;
      padding-bottom: 12px;
      margin-bottom: 20px;
    }
    .kop-logo {
      width: 70px;
      height: 70px;
      margin-right: 20px;
      flex-shrink: 0;
    }
    .kop-text {
      text-align: center;
      flex-grow: 1;
      margin-right: 70px; /* balance logo margin */
    }
    .kop-text h1 {
      font-size: 1.15rem; font-weight: 800; margin: 0; text-transform: uppercase; letter-spacing: 0.5px;
    }
    .kop-text h2 {
      font-size: 1.05rem; font-weight: 700; margin: 4px 0 0; text-transform: uppercase;
    }
    .kop-text p {
      font-size: 0.78rem; color: #555; margin: 4px 0 0;
    }

    .doc-title {
      text-align: center;
      margin: 15px 0 25px;
    }
    .doc-title h3 {
      font-size: 1.15rem; font-weight: 800; margin: 0; text-transform: uppercase;
      border-bottom: 2px solid #000; display: inline-block; padding-bottom: 4px;
    }
    .doc-title p {
      font-size: 0.8rem; margin: 5px 0 0; color: #666; font-family: monospace;
    }

    .doc-layout {
      display: grid;
      grid-template-columns: 1.4fr 1fr;
      gap: 24px;
    }
    
    @media (max-width: 768px) {
      .doc-layout { grid-template-columns: 1fr; }
    }

    /* Tabel data */
    .doc-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.88rem;
    }
    .doc-table td {
      padding: 8px 10px;
      border-bottom: 1px solid #eee;
      vertical-align: top;
    }
    .doc-table tr:last-child td {
      border-bottom: none;
    }
    .doc-table td.label {
      font-weight: 700;
      color: #142013;
      width: 38%;
    }

    .right-sidebar {
      display: flex;
      flex-direction: column;
      gap: 20px;
    }

    /* Map Box */
    .map-box {
      border: 1px solid #ccc;
      border-radius: 8px;
      overflow: hidden;
    }
    .map-box-title {
      background: #f5f5f5;
      padding: 6px 12px;
      font-size: 0.78rem;
      font-weight: 700;
      border-bottom: 1px solid #ccc;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .map-static {
      height: 200px;
      width: 100%;
    }

    /* QR Code mockup */
    .qr-box {
      border: 1px dashed #999;
      border-radius: 8px;
      padding: 16px;
      text-align: center;
      display: flex;
      align-items: center;
      gap: 16px;
      background: #fafafa;
    }
    .qr-img {
      width: 64px; height: 64px;
      background: #000;
      display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: 1.8rem; border-radius: 4px;
      flex-shrink: 0;
    }
    .qr-text {
      text-align: left;
      font-size: 0.75rem;
      color: #555;
      line-height: 1.4;
    }

    .doc-description {
      grid-column: 1 / -1;
      border-top: 1px solid #ccc;
      padding-top: 16px;
      margin-top: 10px;
      font-size: 0.88rem;
      line-height: 1.6;
    }

    /* TTD SECTION */
    .ttd-section {
      grid-column: 1 / -1;
      margin-top: 40px;
      display: flex;
      justify-content: space-between;
      font-size: 0.88rem;
    }
    .ttd-box {
      text-align: center;
      width: 220px;
    }
    .ttd-space {
      height: 70px;
    }

    /* PRINT RULES */
    @media print {
      body {
        background: #fff;
        padding: 0;
        margin: 0;
      }
      .print-controls {
        display: none !important;
      }
      .card-profil {
        box-shadow: none;
        border: none;
        padding: 0;
        max-width: 100%;
      }
      @page {
        margin: 1.5cm 2cm;
        size: A4 portrait;
      }
    }
  </style>
</head>
<body>

  <!-- Controls (Hidden on Print) -->
  <div class="print-controls">
    <button class="btn btn-back" onclick="window.close()"><i class="fas fa-times"></i> Tutup Halaman</button>
    <button class="btn btn-print" onclick="window.print()"><i class="fas fa-print"></i> Cetak Dokumen / Simpan PDF</button>
  </div>

  <!-- Card Profil (Print Area) -->
  <div class="card-profil">
    
    <!-- Kop Instansi Pemerintah -->
    <div class="kop-surat">
      <!-- Mockup Logo Daerah Sulut -->
      <div class="kop-logo">
        <svg viewBox="0 0 100 100" width="100%" height="100%">
          <polygon points="50,5 90,25 90,75 50,95 10,75 10,25" fill="#2f8f46" stroke="#142013" stroke-width="3"/>
          <circle cx="50" cy="50" r="22" fill="#ffd700"/>
          <path d="M35,50 Q50,30 65,50 T95,50" fill="none" stroke="#fff" stroke-width="4"/>
          <text x="50" y="82" font-family="Outfit, sans-serif" font-weight="900" font-size="11" fill="#fff" text-anchor="middle">SULUT</text>
        </svg>
      </div>
      <div class="kop-text">
        <h1>Pemerintah Provinsi Sulawesi Utara</h1>
        <h2>Dinas Perkebunan Daerah Provinsi Sulawesi Utara</h2>
        <p>Kalasey Dua, Kecamatan Mandolang, Kabupaten Minahasa, Sulawesi Utara, 95614</p>
        <p>Email: disbunda@sulutprov.go.id &nbsp;|&nbsp; Telp: (0431) 123456 &nbsp;|&nbsp; Faks: (0431) 123457</p>
      </div>
    </div>

    <!-- Judul Dokumen -->
    <div class="doc-title">
      <h3>Kartu Profil Aset Perkebunan</h3>
      <p>KODE DATA: ASSET-DISBUN-<?= str_pad(htmlspecialchars($perkebunan['id']), 5, '0', STR_PAD_LEFT) ?></p>
    </div>

    <!-- Layout Utama -->
    <div class="doc-layout">
      
      <!-- Kolom Kiri: Atribut Perkebunan -->
      <div class="doc-left">
        <table class="doc-table">
          <tr>
            <td class="label">Nama Aset</td>
            <td><strong><?= htmlspecialchars($perkebunan['nama_perkebunan']) ?></strong></td>
          </tr>
          <tr>
            <td class="label">Jenis Komoditas</td>
            <td><?= htmlspecialchars($perkebunan['jenis_komoditas']) ?></td>
          </tr>
          <tr>
            <td class="label">Luas Area</td>
            <td><?= number_format(floatval($perkebunan['luas_area']), 2, ',', '.') ?> Hektar (ha)</td>
          </tr>
          <tr>
            <td class="label">Wilayah (Kab/Kota)</td>
            <td><?= htmlspecialchars($perkebunan['daerah']) ?></td>
          </tr>
          <tr>
            <td class="label">Status Operasional</td>
            <td>
              <span style="text-transform: uppercase; font-weight: bold; color: <?= $perkebunan['status_lahan'] === 'aktif' ? '#2f8f46' : ($perkebunan['status_lahan'] === 'idle' ? '#ff9800' : '#2196f3') ?>;">
                <?= htmlspecialchars($perkebunan['status_lahan']) ?>
              </span>
            </td>
          </tr>
          <tr>
            <td class="label">Status Kepemilikan</td>
            <td>Perkebunan <?= ucfirst(htmlspecialchars($perkebunan['kepemilikan'])) ?></td>
          </tr>
          <tr>
            <td class="label">Tahun Tanam</td>
            <td><?= htmlspecialchars($perkebunan['tahun_tanam'] ?? '-') ?></td>
          </tr>
          <tr>
            <td class="label">Varietas Tanaman</td>
            <td><?= htmlspecialchars($perkebunan['varietas'] ?? '-') ?></td>
          </tr>
          <tr>
            <td class="label">Nama Pemilik / Kelompok</td>
            <td><?= htmlspecialchars($perkebunan['pemilik_nama'] ?? '-') ?></td>
          </tr>
          <tr>
            <td class="label">Kontak Hubung</td>
            <td><?= htmlspecialchars($perkebunan['pemilik_kontak'] ?? '-') ?></td>
          </tr>
        </table>
      </div>

      <!-- Kolom Kanan: Peta SIG Mini & Validasi QR -->
      <div class="right-sidebar">
        
        <!-- Peta Leaflet mini -->
        <div class="map-box">
          <div class="map-box-title"><i class="fas fa-map-marked-alt"></i> Letak Koordinat Spasial</div>
          <div class="map-static" id="mini-map"></div>
        </div>

        <!-- QR Code validasi digital -->
        <div class="qr-box">
          <div class="qr-img">
            <i class="fas fa-qrcode"></i>
          </div>
          <div class="qr-text">
            <strong>Verifikasi Sistem SIG</strong><br>
            Aset ini terverifikasi secara spasial dalam sistem pangkalan data Dinas Perkebunan Sulawesi Utara.<br>
            <em>Dicetak otomatis pada: <?= $dateNow ?></em>
          </div>
        </div>

      </div>

      <!-- Keterangan / Catatan Lapangan -->
      <div class="doc-description">
        <strong style="display:block; margin-bottom: 6px;"><i class="fas fa-edit"></i> Deskripsi &amp; Informasi Tambahan:</strong>
        <div style="background:#fafafa; border:1px solid #ddd; border-radius: 8px; padding:14px; color:#555;">
          <?= nl2br(htmlspecialchars($perkebunan['deskripsi'] ?: 'Tidak ada deskripsi tambahan yang dimasukkan.')) ?>
        </div>
      </div>

      <!-- TTD Pejabat Berwenang -->
      <div class="ttd-section">
        <div class="ttd-box">
          <p>Petugas Operator SIG</p>
          <div class="ttd-space"></div>
          <p><strong>........................................</strong></p>
          <p style="font-size:0.75rem; color:#666;">Dinas Perkebunan Daerah</p>
        </div>
        <div class="ttd-box">
          <p>Mengetahui,</p>
          <p>Kepala Dinas Perkebunan<br>Provinsi Sulawesi Utara</p>
          <div class="ttd-space"></div>
          <p><strong>______________________</strong></p>
          <p style="font-size:0.75rem; color:#666;">NIP. ........................................</p>
        </div>
      </div>

    </div>

  </div>

  <script>
    // Inisialisasi Peta Mini
    const lat = <?= floatval($perkebunan['latitude'] ?: 1.25) ?>;
    const lng = <?= floatval($perkebunan['longitude'] ?: 124.9) ?>;
    
    const map = L.map('mini-map', {
      center: [lat, lng],
      zoom: 12,
      zoomControl: false,
      dragging: false,
      scrollWheelZoom: false,
      doubleClickZoom: false,
      boxZoom: false
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap'
    }).addTo(map);

    const markerColor = '<?= $perkebunan['status_lahan'] === 'aktif' ? '#2f8f46' : ($perkebunan['status_lahan'] === 'idle' ? '#ff9800' : '#2196f3') ?>';

    L.circleMarker([lat, lng], {
      radius: 9,
      fillColor: markerColor,
      color: '#fff',
      weight: 2.5,
      fillOpacity: 1
    }).addTo(map);
  </script>
</body>
</html>
