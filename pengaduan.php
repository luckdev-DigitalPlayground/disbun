<?php
require __DIR__ . '/includes/config.php';
$pageTitle = 'Disbunda Sulut - Pengaduan Masyarakat';
$activePage = 'pengaduan';

$errors = [];
$successMsg = '';
$formData = [
    'nama' => '', 'email' => '', 'no_hp' => '', 'daerah' => '',
    'kategori' => 'pengaduan', 'subjek' => '', 'pesan' => '',
    'tipe_pelapor' => '', 'nama_kebun' => '', 'luas_kebun' => '',
    'jenis_tanaman' => '', 'kondisi_tanaman' => '', 'perkebunan_id_sig' => '',
];

// Load data perkebunan dari SIG database untuk filter di form
$allPerkebunanSIG = [];
try {
    if (USE_MYSQL && class_exists('DatabaseMySQL')) {
        $allPerkebunanSIG = DatabaseMySQL::getAllPerkebunan();
    }
} catch(Exception $e) {}
$perkebunanSIGJson = json_encode($allPerkebunanSIG, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['nama']           = trim($_POST['nama'] ?? '');
    $formData['email']          = trim($_POST['email'] ?? '');
    $formData['no_hp']          = trim($_POST['no_hp'] ?? '');
    $formData['daerah']         = trim($_POST['daerah'] ?? '');
    $formData['kategori']       = trim($_POST['kategori'] ?? 'pengaduan');
    $formData['subjek']         = trim($_POST['subjek'] ?? '');
    $formData['pesan']          = trim($_POST['pesan'] ?? '');
    $formData['tipe_pelapor']   = trim($_POST['tipe_pelapor'] ?? '');
    $formData['nama_kebun']     = trim($_POST['nama_kebun'] ?? '');
    $formData['luas_kebun']     = trim($_POST['luas_kebun'] ?? '');
    $formData['jenis_tanaman']  = trim($_POST['jenis_tanaman'] ?? '');
    $formData['kondisi_tanaman'] = trim($_POST['kondisi_tanaman'] ?? '');

    if (!$formData['nama'])     $errors[] = 'Nama wajib diisi.';
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (!$formData['no_hp'])    $errors[] = 'No. HP / WhatsApp wajib diisi (untuk menerima info tindak lanjut).';
    if (!$formData['daerah'])   $errors[] = 'Wilayah/Daerah wajib dipilih.';
    if (!$formData['tipe_pelapor']) $errors[] = 'Tipe pelaporan wajib dipilih.';
    if (!$formData['subjek'])   $errors[] = 'Subjek wajib diisi.';
    if (!$formData['pesan'])    $errors[] = 'Uraian laporan wajib diisi.';

    // Jika pemilik kebun, wajib isi info kebun
    if ($formData['tipe_pelapor'] === 'pemilik_kebun') {
        if (!$formData['jenis_tanaman'])  $errors[] = 'Jenis tanaman wajib diisi untuk laporan kondisi kebun.';
        if (!$formData['kondisi_tanaman']) $errors[] = 'Kondisi tanaman wajib dipilih.';
    }

    if (empty($errors)) {
        // Susun pesan lengkap
        $pesanFull = $formData['pesan'];
        if ($formData['tipe_pelapor'] === 'pemilik_kebun') {
            $pesanFull  = "📍 [LAPORAN KONDISI KEBUN]\n";
            if ($formData['nama_kebun'])    $pesanFull .= "Nama Kebun: " . $formData['nama_kebun'] . "\n";
            if ($formData['luas_kebun'])    $pesanFull .= "Luas Kebun: " . $formData['luas_kebun'] . " Ha\n";
            $pesanFull .= "Jenis Tanaman: " . $formData['jenis_tanaman'] . "\n";
            $pesanFull .= "Kondisi Tanaman: " . $formData['kondisi_tanaman'] . "\n\n";
            $pesanFull .= "Keterangan Tambahan:\n" . $formData['pesan'];
        }

        $saveData = $formData;
        $saveData['pesan'] = $pesanFull;

        $saved = false;
        if (USE_MYSQL) {
            $saved = DatabaseMySQL::addPengaduan($saveData);
        } else {
            $jsonFile = __DIR__ . '/data/pengaduan.json';
            $existing = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
            if (!is_array($existing)) $existing = [];
            $newId = count($existing) + 1;
            $saveData['id'] = $newId;
            $saveData['status'] = 'baru';
            $saveData['created_at'] = date('Y-m-d H:i:s');
            $existing[] = $saveData;
            if (file_put_contents($jsonFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                $saved = $newId;
            }
        }

        if ($saved) {
            $ticketCode = sprintf("TKT-%05d", $saved);
            $successMsg = "Laporan Anda berhasil dikirim! Nomor Tiket: <strong>$ticketCode</strong>. Kami akan menindaklanjuti dan mengirimkan info perkembangan laporan ke WhatsApp Anda.";

            // Notifikasi WA tidak dikirim saat laporan dibuat.
            // Pelapor hanya akan menerima WA saat laporan selesai ditangani oleh admin.

            $formData = ['nama'=>'','email'=>'','no_hp'=>'','daerah'=>'','kategori'=>'pengaduan','subjek'=>'','pesan'=>'','tipe_pelapor'=>'','nama_kebun'=>'','luas_kebun'=>'','jenis_tanaman'=>'','kondisi_tanaman'=>''];
        } else {
            $errors[] = 'Gagal menyimpan laporan. Silakan coba lagi.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<style>
  .pengaduan-hero {
    background: linear-gradient(135deg, #0f2818 0%, #1a3a26 25%, #0d2817 50%, #1f4a33 75%, #0f2818 100%);
    background-attachment: fixed;
    color: #fff; padding: 80px 0 60px; position: relative; overflow: hidden;
  }
  .pengaduan-hero::before {
    content: ''; position: absolute; inset: 0;
    background: radial-gradient(circle at 20% 50%, rgba(79,195,98,.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(47,143,70,.1) 0%, transparent 50%);
    pointer-events: none; z-index: 1;
  }
  .pengaduan-hero .container { position: relative; z-index: 2; }
  .pengaduan-hero h1 {
    font-size: clamp(2.2rem, 5vw, 3.5rem); font-weight: 800; margin-bottom: 14px;
    background: linear-gradient(135deg, #fff 0%, #d4f5d4 100%);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
  }
  .pengaduan-hero p { color: rgba(255,255,255,.85); font-size: 1.1rem; max-width: 650px; line-height: 1.7; }

  .pengaduan-section { background: linear-gradient(180deg, #f0f9ed 0%, #fff 100%); }
  .pengaduan-grid { display: grid; grid-template-columns: 300px 1fr; gap: 32px; align-items: start; }

  /* Sidebar */
  .info-cards { display: flex; flex-direction: column; gap: 16px; }
  .info-card-item {
    background: #fff; border: 1px solid #dce9d7; border-radius: 14px; padding: 22px;
    box-shadow: 0 4px 12px rgba(31,95,47,.07);
    position: relative; overflow: hidden; transition: all .3s ease;
  }
  .info-card-item::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, #2f8f46, #4fc362); opacity: 0; transition: opacity .3s;
  }
  .info-card-item:hover { border-color: #2f8f46; transform: translateY(-3px); box-shadow: 0 10px 28px rgba(31,95,47,.12); }
  .info-card-item:hover::before { opacity: 1; }
  .info-card-item .ic-icon { font-size: 1.8rem; margin-bottom: 8px; }
  .info-card-item h4 { font-size: .97rem; font-weight: 700; color: #142013; margin-bottom: 6px; }
  .info-card-item p { font-size: 0.85rem; color: #5a7a5c; line-height: 1.6; margin: 0; }

  /* WA Badge */
  .wa-badge {
    background: linear-gradient(135deg, #25D366, #128C7E);
    color: #fff; border-radius: 14px; padding: 20px 22px;
    display: flex; gap: 14px; align-items: center;
    box-shadow: 0 6px 20px rgba(37,211,102,.25);
  }
  .wa-badge .wa-icon { font-size: 2.4rem; flex-shrink: 0; }
  .wa-badge h4 { margin: 0 0 4px; font-size: .95rem; font-weight: 700; }
  .wa-badge p { margin: 0; font-size: .82rem; opacity: .9; line-height: 1.5; }

  /* Form Card */
  .pengaduan-form-card {
    background: #fff; border: 1px solid #dce9d7; border-radius: 16px; padding: 36px;
    box-shadow: 0 4px 16px rgba(31,95,47,.07);
  }
  .pengaduan-form-card h2 { font-size: 1.6rem; font-weight: 800; color: #142013; margin-bottom: 6px; }
  .pengaduan-form-card > p { color: #5a7a5c; margin-bottom: 24px; }

  .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .form-group { margin-bottom: 18px; }
  .form-group label { display: block; font-size: .9rem; font-weight: 600; color: #304a33; margin-bottom: 7px; }
  .form-group label .req { color: #e53935; margin-left: 3px; }
  .form-group input,
  .form-group select,
  .form-group textarea {
    width: 100%; padding: 11px 14px; border: 1.5px solid #dce9d7; border-radius: 10px;
    font-family: inherit; font-size: .95rem; color: #142013;
    transition: all .25s ease; background: #fafffe; box-sizing: border-box;
  }
  .form-group input:focus,
  .form-group select:focus,
  .form-group textarea:focus { outline: none; border-color: #2f8f46; box-shadow: 0 0 0 3px rgba(47,143,70,.12); background: #fff; }
  .form-group textarea { resize: vertical; min-height: 130px; }

  /* Tipe Pelapor Cards */
  .tipe-pelapor-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; }
  .tipe-card input[type="radio"] { display: none; }
  .tipe-card label {
    display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center;
    padding: 20px 16px; border: 2px solid #dce9d7; border-radius: 14px;
    cursor: pointer; background: #f7fbf4; transition: all .25s ease;
    font-size: .85rem; font-weight: 600; color: #5a7a5c;
  }
  .tipe-card label .tc-icon { font-size: 2.2rem; }
  .tipe-card label .tc-title { font-size: .95rem; font-weight: 700; color: #142013; }
  .tipe-card label .tc-desc { font-size: .78rem; color: #7a9a7c; font-weight: 500; line-height: 1.4; }
  .tipe-card input[type="radio"]:checked + label {
    border-color: #2f8f46; background: linear-gradient(135deg, #f0faee, #e8f5e4);
    box-shadow: 0 4px 16px rgba(47,143,70,.2);
    color: #1f5f2f;
  }
  .tipe-card label:hover { border-color: #4fc362; background: #f0faee; }

  /* Kondisi Tanaman Pills */
  .kondisi-pills { display: flex; flex-wrap: wrap; gap: 8px; }
  .kondisi-pill input[type="radio"] { display: none; }
  .kondisi-pill label {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 6px 14px; border: 1.5px solid #dce9d7; border-radius: 99px;
    cursor: pointer; font-size: .85rem; font-weight: 600; color: #5a7a5c;
    transition: all .2s ease; background: #f7fbf4;
  }
  .kondisi-pill input[type="radio"]:checked + label { background: linear-gradient(135deg, #2f8f46, #4fc362); color: #fff; border-color: transparent; box-shadow: 0 3px 10px rgba(47,143,70,.25); }

  /* Kategori Pills */
  .kategori-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
  .kategori-pill input[type="radio"] { display: none; }
  .kategori-pill label {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 16px; border: 1.5px solid #dce9d7; border-radius: 99px;
    cursor: pointer; font-size: .88rem; font-weight: 600; color: #5a7a5c;
    transition: all .25s ease; background: #f7fbf4; margin: 0;
  }
  .kategori-pill input[type="radio"]:checked + label {
    background: linear-gradient(135deg, #2f8f46, #4fc362); color: #fff;
    border-color: transparent; box-shadow: 0 4px 12px rgba(47,143,70,.3);
  }

  /* Section divider */
  .form-section-title {
    font-size: .8rem; font-weight: 800; color: #2f8f46; text-transform: uppercase;
    letter-spacing: .08em; margin: 22px 0 14px; display: flex; align-items: center; gap: 8px;
  }
  .form-section-title::after { content: ''; flex: 1; height: 1px; background: #dce9d7; }

  /* Dynamic kebun fields */
  #fieldsKebun { display: none; }
  #fieldsKebun.show { display: block; }

  .btn-submit-pengaduan {
    background: linear-gradient(135deg, #2f8f46, #1f5f2f); color: #fff;
    border: none; padding: 14px 32px; border-radius: 10px;
    font-weight: 700; font-size: 1rem; cursor: pointer; width: 100%;
    display: flex; align-items: center; justify-content: center; gap: 10px;
    transition: all .3s cubic-bezier(.34,1.56,.64,1);
    box-shadow: 0 4px 12px rgba(31,95,47,.2);
  }
  .btn-submit-pengaduan:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(31,95,47,.35); }

  .alert-success {
    background: linear-gradient(135deg, rgba(76,175,80,.12), rgba(56,142,60,.06));
    border: 1.5px solid #4caf50; color: #1b5e20;
    padding: 16px 20px; border-radius: 12px; margin-bottom: 22px;
    display: flex; align-items: flex-start; gap: 12px; font-weight: 500;
  }
  .alert-error {
    background: linear-gradient(135deg, rgba(244,67,54,.1), rgba(211,47,47,.05));
    border: 1.5px solid #f44336; color: #b71c1c;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 22px;
  }
  .alert-error ul { margin: 6px 0 0 18px; padding: 0; }
  .alert-error li { margin-bottom: 4px; font-size: .9rem; }

  @media (max-width: 900px) {
    .pengaduan-grid { grid-template-columns: 1fr; }
    .tipe-pelapor-grid { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 600px) {
    .form-row { grid-template-columns: 1fr; }
    .pengaduan-form-card { padding: 20px; }
    .tipe-pelapor-grid { grid-template-columns: 1fr; }
  }
</style>

<main>
  <section class="pengaduan-hero">
    <div class="container">
      <p class="breadcrumb" style="color:rgba(255,255,255,.6)">Beranda / Pengaduan</p>
      <h1>📣 Laporan & Pengaduan Masyarakat</h1>
      <p>Sampaikan laporan kondisi kebun, masalah layanan, atau aspirasi Anda terkait sektor perkebunan di Sulawesi Utara. Kami akan merespons dan mengirimkan info tindak lanjut langsung ke WhatsApp Anda.</p>
    </div>
  </section>

  <section class="section pengaduan-section">
    <div class="container">
      <div class="pengaduan-grid">

        <!-- Info Sidebar -->
        <aside class="info-cards">

          <!-- WA Notification Info -->
          <div class="wa-badge">
            <div class="wa-icon">📱</div>
            <div>
              <h4>Notifikasi via WhatsApp</h4>
              <p>Setelah laporan selesai ditindaklanjuti, informasi lengkap & hasil penanganan akan dikirim otomatis ke WhatsApp Anda.</p>
            </div>
          </div>

          <div class="info-card-item">
            <div class="ic-icon">⏱️</div>
            <h4>Waktu Respons</h4>
            <p>Setiap pengaduan direspons dalam <strong>1–3 hari kerja</strong> oleh petugas yang berwenang.</p>
          </div>

          <div class="info-card-item">
            <div class="ic-icon">🔐</div>
            <h4>Kerahasiaan Data</h4>
            <p>Data pribadi Anda dijaga kerahasiaannya dan hanya digunakan untuk keperluan komunikasi tindak lanjut laporan.</p>
          </div>

          <div class="info-card-item">
            <div class="ic-icon">📋</div>
            <h4>Jenis Laporan</h4>
            <p>
              <strong>🌱 Pemilik Kebun:</strong> Laporan kondisi tanaman, hama, penyakit, atau kendala kebun Anda.<br><br>
              <strong>👥 Masyarakat Umum:</strong> Pengaduan layanan, saran, informasi, atau laporan lapangan lainnya.
            </p>
          </div>

          <div class="info-card-item">
            <div class="ic-icon">📞</div>
            <h4>Kontak Langsung</h4>
            <p>Urusan mendesak: <strong>(0431) 123456</strong><br>Email: <strong>disbunda@sulutprov.go.id</strong></p>
          </div>
        </aside>

        <!-- Form Area -->
        <div>
          <div class="pengaduan-form-card">
            <h2>📝 Formulir Laporan</h2>
            <p>Isi formulir berikut dengan lengkap dan jelas. Pastikan nomor WhatsApp Anda aktif untuk menerima informasi tindak lanjut.</p>

            <?php if ($successMsg): ?>
              <div class="alert-success" role="status">
                <span style="font-size:1.6rem">✅</span>
                <div>
                  <strong>Laporan Berhasil Dikirim!</strong><br>
                  <?= $successMsg ?>
                  <div style="margin-top:10px; font-size:.85rem; background:rgba(37,211,102,.12); padding:10px 14px; border-radius:8px; border:1px solid rgba(37,211,102,.2); display:flex; align-items:center; gap:8px;">
                    <span>📱</span> Info tindak lanjut akan dikirim ke WhatsApp Anda ketika laporan selesai diproses oleh petugas.
                  </div>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($errors): ?>
              <div class="alert-error" role="alert">
                <strong>⚠️ Terdapat kesalahan:</strong>
                <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
              </div>
            <?php endif; ?>

            <form id="formPengaduan" method="post" action="pengaduan.php" novalidate>

              <!-- Tipe Pelapor -->
              <div class="form-section-title">🧑‍🌾 Tipe Pelaporan</div>
              <div class="tipe-pelapor-grid">
                <div class="tipe-card">
                  <input type="radio" name="tipe_pelapor" id="tipe_pemilik" value="pemilik_kebun"
                    <?= $formData['tipe_pelapor'] === 'pemilik_kebun' ? 'checked' : '' ?>>
                  <label for="tipe_pemilik">
                    <span class="tc-icon">🌱</span>
                    <span class="tc-title">Pemilik / Petani Kebun</span>
                    <span class="tc-desc">Laporan kondisi tanaman, hama, penyakit, atau kendala perkebunan milik Anda</span>
                  </label>
                </div>
                <div class="tipe-card">
                  <input type="radio" name="tipe_pelapor" id="tipe_umum" value="masyarakat_umum"
                    <?= $formData['tipe_pelapor'] === 'masyarakat_umum' ? 'checked' : '' ?>>
                  <label for="tipe_umum">
                    <span class="tc-icon">👥</span>
                    <span class="tc-title">Masyarakat Umum</span>
                    <span class="tc-desc">Pengaduan layanan dinas, saran, informasi, atau laporan kondisi perkebunan di sekitar Anda</span>
                  </label>
                </div>
              </div>

              <!-- Field Khusus Pemilik Kebun (muncul dinamis) -->
              <div id="fieldsKebun" class="<?= $formData['tipe_pelapor'] === 'pemilik_kebun' ? 'show' : '' ?>">
                <div class="form-section-title">🌾 Informasi Kebun</div>

                <!-- Dropdown Pilih Perkebunan dari SIG -->
                <div class="form-group">
                  <label for="perkebunan_sig_select">
                    🗺️ Cari & Pilih Perkebunan dari Data SIG
                    <span style="font-weight:400; color:#2f8f46; font-size:.8rem;">&nbsp;— data terfilter sesuai daerah yang dipilih</span>
                  </label>
                  <select id="perkebunan_sig_select" style="border-color:#2f8f46; background:#f7fbf4; font-size:.9rem;">
                    <option value="">— Pilih perkebunan dari database SIG —</option>
                  </select>
                  <div id="sigNoData" style="display:none; margin-top:6px; font-size:.8rem; color:#e57c00; background:#fff8e1; padding:8px 12px; border-radius:8px; border:1px solid #ffe082;">
                    ⚠️ Belum ada perkebunan terdaftar di daerah yang dipilih. Isi data kebun secara manual.
                  </div>
                </div>

                <!-- Preview Card Perkebunan Terpilih -->
                <div id="previewKebunCard" style="display:none; margin-bottom:18px; background:linear-gradient(135deg, #f0faee, #e8f5e4); border:1.5px solid #a5d6a7; border-radius:12px; padding:16px; position:relative;">
                  <div style="position:absolute; top:-10px; left:16px; background:#2f8f46; color:#fff; font-size:.72rem; font-weight:700; padding:2px 10px; border-radius:99px; text-transform:uppercase; letter-spacing:.05em;">Data dari SIG — Terisi Otomatis</div>
                  <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:8px;">
                    <div><span style="font-size:.75rem;color:#5a7a5c;font-weight:600;">NAMA PERKEBUNAN</span><br><span id="previewNama" style="font-weight:700;color:#142013;"></span></div>
                    <div><span style="font-size:.75rem;color:#5a7a5c;font-weight:600;">KOMODITAS</span><br><span id="previewKomoditas" style="font-weight:700;color:#2f8f46;"></span></div>
                    <div><span style="font-size:.75rem;color:#5a7a5c;font-weight:600;">LUAS AREA</span><br><span id="previewLuas" style="font-weight:700;color:#142013;"></span></div>
                    <div><span style="font-size:.75rem;color:#5a7a5c;font-weight:600;">DAERAH</span><br><span id="previewDaerah" style="font-weight:700;color:#142013;"></span></div>
                    <div><span style="font-size:.75rem;color:#5a7a5c;font-weight:600;">KEPEMILIKAN</span><br><span id="previewKepemilikan" style="font-weight:700;color:#142013;"></span></div>
                    <div><span style="font-size:.75rem;color:#5a7a5c;font-weight:600;">STATUS</span><br><span id="previewStatus" style="font-weight:700;"></span></div>
                  </div>
                  <button type="button" onclick="resetSIGSelection()" style="margin-top:10px; font-size:.78rem; color:#d32f2f; background:none; border:none; cursor:pointer; display:flex; align-items:center; gap:4px;"><span>✕</span> Pilih ulang / isi manual</button>
                </div>

                <input type="hidden" name="perkebunan_id_sig" id="perkebunan_id_sig" value="<?= htmlspecialchars($formData['perkebunan_id_sig'] ?? '', ENT_QUOTES) ?>">

                <div class="form-row">
                  <div class="form-group">
                    <label for="nama_kebun">Nama / Lokasi Kebun</label>
                    <input id="nama_kebun" name="nama_kebun" type="text" placeholder="cth: Kebun Kelapa Desa Airmadidi"
                      value="<?= htmlspecialchars($formData['nama_kebun'], ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label for="luas_kebun">Luas Kebun (Ha)</label>
                    <input id="luas_kebun" name="luas_kebun" type="number" step="0.1" min="0" placeholder="cth: 2.5"
                      value="<?= htmlspecialchars($formData['luas_kebun'], ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>
                <div class="form-group">
                  <label for="jenis_tanaman">Jenis Tanaman <span class="req">*</span></label>
                  <select id="jenis_tanaman" name="jenis_tanaman">
                    <option value="">-- Pilih Jenis Tanaman --</option>
                    <?php
                    $tanamanList = ['Kelapa' => '🥥 Kelapa', 'Cengkeh' => '🌿 Cengkeh', 'Pala' => '🫘 Pala', 'Kakao' => '🍫 Kakao', 'Kopi' => '☕ Kopi', 'Lada' => '🌶️ Lada', 'Vanili' => '🌸 Vanili', 'Aren' => '🌴 Aren', 'Kayu Manis' => '🪵 Kayu Manis', 'Lainnya' => '🌱 Lainnya'];
                    foreach ($tanamanList as $val => $label):
                    ?>
                      <option value="<?= $val ?>" <?= $formData['jenis_tanaman'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label>Kondisi Tanaman Saat Ini <span class="req">*</span></label>
                  <div class="kondisi-pills">
                    <?php
                    $kondisiList = ['baik' => '✅ Baik', 'kurang_baik' => '⚠️ Kurang Baik', 'terserang_hama' => '🐛 Terserang Hama', 'terserang_penyakit' => '🦠 Terserang Penyakit', 'kekeringan' => '🌵 Kekeringan', 'banjir' => '🌊 Banjir/Genangan', 'panen_gagal' => '❌ Panen Gagal', 'lainnya' => '📋 Lainnya'];
                    foreach ($kondisiList as $val => $label):
                    ?>
                      <div class="kondisi-pill">
                        <input type="radio" name="kondisi_tanaman" id="kond_<?= $val ?>" value="<?= $val ?>"
                          <?= $formData['kondisi_tanaman'] === $val ? 'checked' : '' ?>>
                        <label for="kond_<?= $val ?>"><?= $label ?></label>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>

              <!-- Data Diri -->
              <div class="form-section-title">👤 Data Pelapor</div>
              <div class="form-row">
                <div class="form-group">
                  <label for="nama">Nama Lengkap <span class="req">*</span></label>
                  <input id="nama" name="nama" type="text" placeholder="Nama Anda" required
                    value="<?= htmlspecialchars($formData['nama'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                  <label for="email">Alamat Email <span class="req">*</span></label>
                  <input id="email" name="email" type="email" placeholder="email@example.com" required
                    value="<?= htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="no_hp">No. HP / WhatsApp <span class="req">*</span>
                    <span style="font-weight:400; color:#25D366; font-size:.8rem;">&nbsp;📱 Untuk notifikasi tindak lanjut</span>
                  </label>
                  <input id="no_hp" name="no_hp" type="tel" placeholder="+62812xxxxxxxx" required
                    value="<?= htmlspecialchars($formData['no_hp'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                  <label for="daerah">Wilayah / Daerah <span class="req">*</span></label>
                  <select id="daerah" name="daerah" required>
                    <option value="">-- Pilih Daerah --</option>
                    <?php
                    $daerahList = ['Manado','Bitung','Tomohon','Minahasa','Minahasa Utara','Minahasa Tenggara','Minahasa Selatan','Kepulauan Sangihe','Kepulauan Talaud','Bolaang Mongondow','Bolaang Mongondow Selatan','Bolaang Mongondow Timur'];
                    foreach ($daerahList as $d):
                    ?>
                      <option value="<?= $d ?>" <?= $formData['daerah'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <!-- Detail Laporan -->
              <div class="form-section-title">📄 Detail Laporan</div>

              <div style="margin-bottom:18px">
                <label style="display:block;font-size:.9rem;font-weight:600;color:#304a33;margin-bottom:10px">Kategori Pengaduan</label>
                <div class="kategori-pills">
                  <?php $kats = ['informasi'=>'ℹ️ Informasi','layanan'=>'🛎️ Layanan','pengaduan'=>'📢 Pengaduan','saran'=>'💡 Saran']; ?>
                  <?php foreach ($kats as $val => $label): ?>
                    <div class="kategori-pill">
                      <input type="radio" name="kategori" id="kat_<?= $val ?>" value="<?= $val ?>"
                        <?= $formData['kategori'] === $val ? 'checked' : '' ?>>
                      <label for="kat_<?= $val ?>"><?= $label ?></label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="form-group">
                <label for="subjek">Subjek Laporan <span class="req">*</span></label>
                <input id="subjek" name="subjek" type="text" placeholder="Topik singkat laporan Anda" required
                  value="<?= htmlspecialchars($formData['subjek'], ENT_QUOTES, 'UTF-8') ?>">
              </div>

              <div class="form-group">
                <label for="pesan" id="labelPesan">Uraian Laporan <span class="req">*</span></label>
                <textarea id="pesan" name="pesan" placeholder="Jelaskan laporan/pengaduan Anda secara lengkap dan rinci. Sertakan lokasi, waktu, dan detail lain yang relevan..." required><?= htmlspecialchars($formData['pesan'], ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>

              <button type="submit" class="btn-submit-pengaduan" id="btnSubmit">
                <i class="fas fa-paper-plane"></i>
                Kirim Laporan
              </button>

              <p style="text-align:center; margin-top:14px; font-size:.8rem; color:#7a9a7c; line-height:1.5;">
                🔒 Data Anda aman dan terlindungi &nbsp;·&nbsp; 📱 Hasil tindak lanjut dikirim via WhatsApp
              </p>
            </form>
          </div>
        </div>

      </div>
    </div>
  </section>
</main>

<script>
// =============================================================
// DATA PERKEBUNAN SIG - Dari server PHP
// =============================================================
const perkebunanSIG = <?= $perkebunanSIGJson ?>;

// Map komoditas DB -> value dropdown jenis_tanaman
const komoditasMap = {
  'kelapa': 'Kelapa', 'cengkeh': 'Cengkeh', 'pala': 'Pala', 'kakao': 'Kakao',
  'kopi': 'Kopi', 'lada': 'Lada', 'vanili': 'Vanili', 'aren': 'Aren',
  'kayu manis': 'Kayu Manis', 'kayu_manis': 'Kayu Manis',
};

const statusLabel = { 'aktif': '🟢 Aktif', 'idle': '🟡 Idle', 'rehabilitasi': '🔵 Rehabilitasi' };
const kepemilikanLabel = { 'pemerintah': '🏦 Pemerintah', 'swasta': '🏢 Swasta', 'petani': '👨‍🌾 Petani' };

// Toggle field khusus pemilik kebun
const tipers = document.querySelectorAll('input[name="tipe_pelapor"]');
const fieldsKebun = document.getElementById('fieldsKebun');
const labelPesan = document.getElementById('labelPesan');

function updateDynamicFields() {
  const val = document.querySelector('input[name="tipe_pelapor"]:checked')?.value;
  if (val === 'pemilik_kebun') {
    fieldsKebun.classList.add('show');
    labelPesan.innerHTML = 'Keterangan Tambahan Kondisi Kebun <span class="req">*</span>';
    document.getElementById('pesan').placeholder = 'Ceritakan kondisi kebun Anda lebih detail: gejala yang terlihat, sejak kapan, sudah tindakan apa saja, dll...';
    // Populate SIG berdasarkan daerah yang sudah dipilih
    populateSIG(document.getElementById('daerah').value);
  } else {
    fieldsKebun.classList.remove('show');
    labelPesan.innerHTML = 'Uraian Laporan <span class="req">*</span>';
    document.getElementById('pesan').placeholder = 'Jelaskan laporan/pengaduan Anda secara lengkap dan rinci. Sertakan lokasi, waktu, dan detail lain yang relevan...';
  }
}

// Populate dropdown perkebunan SIG — filter by daerah (jika ada)
function populateSIG(filterDaerah) {
  const select = document.getElementById('perkebunan_sig_select');
  const noData = document.getElementById('sigNoData');

  noData.style.display = 'none';

  const list = filterDaerah
    ? perkebunanSIG.filter(p => (p.daerah || '').toLowerCase() === filterDaerah.toLowerCase())
    : perkebunanSIG;

  select.innerHTML = '';

  if (list.length === 0) {
    select.innerHTML = '<option value="">— Tidak ada perkebunan terdaftar di daerah ini —</option>';
    noData.style.display = 'block';
    return;
  }

  const label = filterDaerah
    ? `🗺️ Pilih perkebunan di ${filterDaerah} (${list.length} data)...`
    : `🗺️ Pilih perkebunan dari semua daerah (${list.length} data)...`;

  select.innerHTML = `<option value="">${label}</option>`;

  list.forEach(p => {
    const opt = document.createElement('option');
    opt.value = p.id;
    // Simpan semua data sebagai dataset
    opt.dataset.nama       = p.nama_perkebunan  || '';
    opt.dataset.luas       = p.luas_area        || '';
    opt.dataset.komoditas  = p.jenis_komoditas  || '';
    opt.dataset.daerah     = p.daerah           || '';
    opt.dataset.kepemilikan= p.kepemilikan      || '';
    opt.dataset.status     = p.status_lahan     || '';
    opt.dataset.varietas   = p.varietas         || '';
    opt.dataset.deskripsi  = p.deskripsi        || '';

    const daerahInfo = filterDaerah ? '' : ` — ${p.daerah || ''}`;
    opt.textContent = `${p.nama_perkebunan || 'Perkebunan'}${daerahInfo} — ${p.jenis_komoditas || '-'} (${p.luas_area || '?'} Ha)`;
    select.appendChild(opt);
  });
}

// Auto-fill semua field saat perkebunan dipilih
document.getElementById('perkebunan_sig_select').addEventListener('change', function() {
  const opt = this.options[this.selectedIndex];
  const pid = this.value;

  document.getElementById('perkebunan_id_sig').value = pid || '';
  const card = document.getElementById('previewKebunCard');

  if (!pid) {
    card.style.display = 'none';
    resetKebunFields();
    return;
  }

  const d = opt.dataset;

  // === Auto-fill field form ===
  document.getElementById('nama_kebun').value = d.nama || '';
  document.getElementById('luas_kebun').value = d.luas || '';

  // Cocokkan jenis tanaman ke dropdown
  const komoditas = (d.komoditas || '').toLowerCase().trim();
  const mappedVal = komoditasMap[komoditas] || '';
  const jenisSel = document.getElementById('jenis_tanaman');
  jenisSel.value = '';
  if (mappedVal) {
    for (let i = 0; i < jenisSel.options.length; i++) {
      if (jenisSel.options[i].value === mappedVal) {
        jenisSel.selectedIndex = i;
        break;
      }
    }
  }

  // === Tampilkan preview card ===
  document.getElementById('previewNama').textContent       = d.nama || '-';
  document.getElementById('previewKomoditas').textContent  = d.komoditas || '-';
  document.getElementById('previewLuas').textContent       = (d.luas ? d.luas + ' Ha' : '-');
  document.getElementById('previewDaerah').textContent     = d.daerah || '-';
  document.getElementById('previewKepemilikan').textContent= kepemilikanLabel[d.kepemilikan] || d.kepemilikan || '-';
  const stEl = document.getElementById('previewStatus');
  stEl.textContent = statusLabel[d.status] || d.status || '-';
  stEl.style.color = d.status === 'aktif' ? '#2f8f46' : (d.status === 'rehabilitasi' ? '#1565c0' : '#b87a00');
  card.style.display = 'block';

  // Flash fields
  ['nama_kebun','luas_kebun','jenis_tanaman'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.style.transition = 'background .4s, border-color .4s';
      el.style.background = '#d4f5d4';
      el.style.borderColor = '#2f8f46';
      setTimeout(() => { el.style.background = ''; el.style.borderColor = ''; }, 1500);
    }
  });
});

// Reset pilihan SIG
function resetSIGSelection() {
  document.getElementById('perkebunan_sig_select').value = '';
  document.getElementById('perkebunan_id_sig').value = '';
  document.getElementById('previewKebunCard').style.display = 'none';
  resetKebunFields();
}

function resetKebunFields() {
  document.getElementById('nama_kebun').value = '';
  document.getElementById('luas_kebun').value = '';
  document.getElementById('jenis_tanaman').value = '';
}

// Saat daerah berubah -> refresh SIG dropdown
document.getElementById('daerah').addEventListener('change', function() {
  resetSIGSelection();
  const isPemilik = document.querySelector('input[name="tipe_pelapor"]:checked')?.value === 'pemilik_kebun';
  if (isPemilik) populateSIG(this.value);
});

tipers.forEach(r => r.addEventListener('change', updateDynamicFields));
updateDynamicFields();

// Submit loading
document.getElementById('formPengaduan').addEventListener('submit', function() {
  const btn = document.getElementById('btnSubmit');
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
  btn.disabled = true;
  setTimeout(() => { btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Laporan'; btn.disabled = false; }, 5000);
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
