<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$contentFile = __DIR__ . '/../data/site-content.json';

// Default FAQs yang relevan dengan Disbunda Sulut
$defaultFaqs = [
    ['id'=>1,'question'=>'Bagaimana cara mendaftar program bantuan bibit perkebunan dari Disbunda Sulut?','answer'=>'Untuk mendaftar program bantuan bibit, petani dapat menghubungi kantor Dinas Perkebunan terdekat di kabupaten/kota masing-masing, atau datang langsung ke kantor pusat Disbunda Sulut di Kalasey Dua, Mandolang, Minahasa. Syarat umum: merupakan petani aktif, memiliki lahan perkebunan minimal 0,5 ha, dan tergabung dalam kelompok tani yang terdaftar.','kategori'=>'Program'],
    ['id'=>2,'question'=>'Apa saja komoditas unggulan yang dikembangkan oleh Dinas Perkebunan Sulawesi Utara?','answer'=>'Komoditas unggulan utama yang menjadi fokus Disbunda Sulut meliputi: (1) Kelapa — komoditas terluas di Sulut, (2) Cengkeh — komoditas rempah bernilai tinggi, (3) Pala — terutama dari Kepulauan Sangihe dan Talaud, (4) Vanili — komoditas ekspor premium, (5) Kelapa Sawit — di beberapa wilayah tertentu, dan (6) Kakao. Program pembinaan dilakukan secara terpadu di semua 15 kabupaten/kota.','kategori'=>'Informasi'],
    ['id'=>3,'question'=>'Bagaimana cara melaporkan serangan hama atau penyakit pada perkebunan saya?','answer'=>'Laporan hama dan penyakit dapat dilakukan melalui beberapa cara: (1) Langsung ke kantor UPT Pembinaan Komoditas di kecamatan terdekat, (2) Menghubungi hotline Disbunda Sulut di (0431) 123456, (3) Mengisi formulir Pengaduan di website ini dengan kategori "Pengaduan", atau (4) Melalui kelompok tani yang akan meneruskan ke petugas lapangan. Petugas akan melakukan kunjungan lapangan dalam 1-3 hari kerja.','kategori'=>'Layanan'],
    ['id'=>4,'question'=>'Apakah ada pelatihan atau penyuluhan yang diselenggarakan untuk petani?','answer'=>'Ya, Disbunda Sulut secara rutin menyelenggarakan kegiatan: (1) Pelatihan teknis budidaya komoditas unggulan, (2) Sekolah Lapang Petani (SLP), (3) Bimbingan teknis (Bimtek) pengolahan hasil perkebunan, (4) Pelatihan manajemen kelompok tani. Jadwal kegiatan dapat dilihat di halaman Agenda pada website ini. Petani yang berminat dapat mendaftar melalui kelompok tani masing-masing.','kategori'=>'Program'],
    ['id'=>5,'question'=>'Bagaimana cara mengakses data statistik perkebunan Sulawesi Utara?','answer'=>'Data statistik perkebunan tersedia di halaman Statistik pada website ini. Data mencakup total luas perkebunan, sebaran komoditas, status lahan, dan visualisasi peta sebaran. Untuk data lebih detail atau kebutuhan akademis/penelitian, dapat mengajukan permohonan data resmi melalui form Pengaduan dengan kategori "Informasi".','kategori'=>'Data'],
    ['id'=>6,'question'=>'Bagaimana prosedur pengajuan izin usaha perkebunan di Sulawesi Utara?','answer'=>'Izin usaha perkebunan mengikuti regulasi Permentan dan Peraturan Daerah yang berlaku. Secara umum: (1) Ajukan permohonan ke DPMPTSP (Dinas Penanaman Modal dan PTSP) setempat, (2) Lampirkan dokumen: KTP, NPWP, rencana usaha, bukti kepemilikan/penguasaan lahan, (3) Dinas Perkebunan akan memberikan rekomendasi teknis, (4) Proses perizinan selesai dalam 14-30 hari kerja. Untuk informasi detail, hubungi bidang Pengolahan & Pemasaran Disbunda Sulut.','kategori'=>'Perizinan'],
    ['id'=>7,'question'=>'Apakah ada bantuan modal atau kredit untuk petani perkebunan?','answer'=>'Disbunda Sulut bermitra dengan berbagai lembaga untuk akses permodalan petani, antara lain: (1) KUR (Kredit Usaha Rakyat) melalui bank mitra seperti BRI, Mandiri, BNI — petani dapat mengakses kredit hingga Rp 500 juta dengan bunga rendah, (2) BPDPKS (Badan Pengelola Dana Perkebunan Kelapa Sawit) untuk petani kelapa sawit, (3) Dana APBD Provinsi untuk program hibah bibit dan sarana produksi. Informasi lebih lanjut dapat diperoleh di kantor Disbunda atau melalui kelompok tani.','kategori'=>'Pembiayaan'],
    ['id'=>8,'question'=>'Bagaimana cara bergabung dengan kelompok tani di Sulawesi Utara?','answer'=>'Untuk bergabung dengan kelompok tani: (1) Hubungi kepala desa/lurah setempat untuk informasi kelompok tani yang aktif di wilayah Anda, (2) Atau hubungi PPL (Penyuluh Pertanian Lapangan) di kecamatan, (3) Jika belum ada kelompok tani, Anda dapat membentuk kelompok baru dengan minimal 20 anggota dan mendaftarkan ke Dinas Pertanian/Perkebunan setempat. Keuntungan bergabung: akses program bantuan, pelatihan, dan pendampingan teknis dari dinas.','kategori'=>'Kelompok Tani'],
];

// Load existing content
$siteContent = [];
if (file_exists($contentFile)) {
    $siteContent = json_decode(file_get_contents($contentFile), true) ?? [];
}
if (empty($siteContent['faqs'])) {
    $siteContent['faqs'] = $defaultFaqs;
}

// Handle actions
$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $q = trim($_POST['question'] ?? '');
        $a = trim($_POST['answer'] ?? '');
        $k = trim($_POST['kategori'] ?? 'Umum');
        if ($q && $a) {
            $maxId = 0;
            foreach ($siteContent['faqs'] as $f) { if (($f['id'] ?? 0) > $maxId) $maxId = $f['id']; }
            $siteContent['faqs'][] = ['id' => $maxId + 1, 'question' => $q, 'answer' => $a, 'kategori' => $k];
            file_put_contents($contentFile, json_encode($siteContent, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $successMsg = 'FAQ berhasil ditambahkan.';
        } else { $errorMsg = 'Pertanyaan dan jawaban wajib diisi.'; }
    }

    if ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $q  = trim($_POST['question'] ?? '');
        $a  = trim($_POST['answer'] ?? '');
        $k  = trim($_POST['kategori'] ?? 'Umum');
        foreach ($siteContent['faqs'] as &$f) {
            if (($f['id'] ?? 0) === $id) { $f['question'] = $q; $f['answer'] = $a; $f['kategori'] = $k; break; }
        }
        file_put_contents($contentFile, json_encode($siteContent, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $successMsg = 'FAQ berhasil diperbarui.';
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $siteContent['faqs'] = array_values(array_filter($siteContent['faqs'], fn($f) => ($f['id'] ?? 0) !== $id));
        file_put_contents($contentFile, json_encode($siteContent, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $successMsg = 'FAQ berhasil dihapus.';
    }

    if ($action === 'reset') {
        $siteContent['faqs'] = $defaultFaqs;
        file_put_contents($contentFile, json_encode($siteContent, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $successMsg = 'FAQ berhasil direset ke data default.';
    }

    // Reload
    if (file_exists($contentFile)) {
        $siteContent = json_decode(file_get_contents($contentFile), true) ?? [];
    }
}

$faqs = $siteContent['faqs'] ?? [];
$kategoriList = array_unique(array_map(fn($f) => $f['kategori'] ?? 'Umum', $faqs));
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kelola FAQ — Admin Disbunda</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="../style.css" />
  <style>
    .admin-layout { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
    .admin-main {
      background: linear-gradient(135deg, #0f2818 0%, #1a3a26 25%, #0d2817 50%, #1f4a33 75%, #0f2818 100%);
      background-attachment: fixed; padding: 28px; overflow: hidden; position: relative;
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

    .main-grid { display: grid; grid-template-columns: 1fr 380px; gap: 24px; align-items: start; }

    .faq-list-card {
      background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12);
      border-radius: 16px; overflow: hidden;
    }
    .faq-list-header {
      padding: 18px 22px; background: rgba(0,0,0,.15); border-bottom: 1px solid rgba(255,255,255,.1);
      display: flex; justify-content: space-between; align-items: center;
    }
    .faq-list-header h2 { font-size: 1.1rem; color: #fff; margin: 0; font-weight: 700; }

    .faq-item-row {
      padding: 16px 22px; border-bottom: 1px solid rgba(255,255,255,.06);
      transition: background .15s; display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: start;
    }
    .faq-item-row:last-child { border-bottom: none; }
    .faq-item-row:hover { background: rgba(255,255,255,.04); }
    .faq-item-row h4 { font-size: .9rem; font-weight: 600; color: #fff; margin: 0 0 4px; line-height: 1.4; }
    .faq-item-row p { font-size: .8rem; color: rgba(255,255,255,.5); margin: 0; line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .faq-actions { display: flex; gap: 6px; flex-shrink: 0; }
    .btn-sm {
      padding: 5px 12px; border-radius: 8px; font-size: .78rem; font-weight: 600; cursor: pointer; border: none;
      transition: all .2s ease; display: inline-flex; align-items: center; gap: 4px;
    }
    .btn-edit { background: rgba(33,150,243,.2); color: #64b5f6; border: 1px solid rgba(33,150,243,.3); }
    .btn-edit:hover { background: rgba(33,150,243,.35); }
    .btn-del { background: rgba(255,82,82,.2); color: #ff8a80; border: 1px solid rgba(255,82,82,.3); }
    .btn-del:hover { background: rgba(255,82,82,.35); }
    .badge-kat { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: .7rem; font-weight: 700; background: rgba(79,195,98,.15); color: #4fc362; margin-bottom: 5px; }

    .form-card {
      background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12);
      border-radius: 16px; padding: 24px;
    }
    .form-card h3 { font-size: 1.1rem; color: #fff; font-weight: 700; margin-bottom: 18px; }
    .form-group { margin-bottom: 16px; }
    .form-group label { display: block; font-size: .85rem; font-weight: 600; color: rgba(255,255,255,.7); margin-bottom: 6px; }
    .form-group input, .form-group select, .form-group textarea {
      width: 100%; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.2);
      color: #fff; border-radius: 10px; padding: 10px 14px; font-family: inherit; font-size: .9rem; box-sizing: border-box;
    }
    .form-group textarea { min-height: 110px; resize: vertical; }
    .form-group input::placeholder, .form-group textarea::placeholder { color: rgba(255,255,255,.35); }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
      outline: none; border-color: #4fc362; box-shadow: 0 0 0 3px rgba(79,195,98,.15);
    }
    .form-group select option { background: #1a3a26; }
    .btn-submit { background: linear-gradient(135deg, #2f8f46, #4fc362); color: #fff; border: none; padding: 11px 20px; border-radius: 10px; font-weight: 700; cursor: pointer; width: 100%; font-size: .95rem; transition: all .3s ease; }
    .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(47,143,70,.4); }
    .btn-reset { background: rgba(255,255,255,.08); color: rgba(255,255,255,.7); border: 1px solid rgba(255,255,255,.2); padding: 9px 18px; border-radius: 10px; font-weight: 600; cursor: pointer; width: 100%; margin-top: 10px; font-size: .88rem; transition: all .2s ease; }
    .btn-reset:hover { background: rgba(255,255,255,.13); }
    .btn-cancel { display: none; }

    .alert-success { background: rgba(79,195,98,.15); border: 1px solid rgba(79,195,98,.4); color: #4fc362; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .alert-error { background: rgba(255,82,82,.15); border: 1px solid rgba(255,82,82,.4); color: #ff8a80; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; }

    @media (max-width: 900px) { .main-grid { grid-template-columns: 1fr; } }
    @media (max-width: 768px) { .admin-layout { grid-template-columns: 1fr; } .admin-main::before { left: 0; } }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>
  <main class="admin-main">
    <div class="page-header">
      <div>
        <h1>❓ Kelola FAQ</h1>
        <p>Tambah, edit, atau hapus pertanyaan yang sering diajukan (FAQ) oleh masyarakat.</p>
      </div>
      <a href="dashboard.php" style="background:rgba(255,255,255,.1);color:#fff;padding:9px 16px;border-radius:10px;text-decoration:none;font-size:.9rem;border:1px solid rgba(255,255,255,.15);">← Dashboard</a>
    </div>

    <?php if ($successMsg): ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
    <?php if ($errorMsg): ?><div class="alert-error"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

    <div class="main-grid">
      <!-- Daftar FAQ -->
      <div class="faq-list-card">
        <div class="faq-list-header">
          <h2>Daftar FAQ (<?= count($faqs) ?>)</h2>
          <a href="../faq.php" target="_blank" style="font-size:.8rem;color:rgba(255,255,255,.6);text-decoration:none;">Lihat Publik →</a>
        </div>
        <?php if (empty($faqs)): ?>
          <div style="padding:40px;text-align:center;color:rgba(255,255,255,.4)">Belum ada FAQ. Tambahkan FAQ pertama di form samping.</div>
        <?php else: ?>
          <?php foreach ($faqs as $faq): ?>
            <div class="faq-item-row">
              <div>
                <span class="badge-kat"><?= htmlspecialchars($faq['kategori'] ?? 'Umum') ?></span>
                <h4><?= htmlspecialchars($faq['question'] ?? '', ENT_QUOTES) ?></h4>
                <p><?= htmlspecialchars($faq['answer'] ?? '', ENT_QUOTES) ?></p>
              </div>
              <div class="faq-actions">
                <button class="btn-sm btn-edit" onclick="editFaq(<?= htmlspecialchars(json_encode($faq), ENT_QUOTES) ?>)"><i class="fas fa-edit"></i></button>
                <form method="post" style="display:inline" onsubmit="return confirm('Hapus FAQ ini?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= intval($faq['id'] ?? 0) ?>">
                  <button type="submit" class="btn-sm btn-del"><i class="fas fa-trash"></i></button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Form -->
      <div>
        <div class="form-card">
          <h3 id="formTitle">➕ Tambah FAQ Baru</h3>
          <form method="post" id="faqForm">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="formId" value="">
            <div class="form-group">
              <label>Kategori</label>
              <select name="kategori" id="fieldKategori">
                <option value="Umum">Umum</option>
                <option value="Program">Program</option>
                <option value="Informasi">Informasi</option>
                <option value="Layanan">Layanan</option>
                <option value="Data">Data</option>
                <option value="Perizinan">Perizinan</option>
                <option value="Pembiayaan">Pembiayaan</option>
                <option value="Kelompok Tani">Kelompok Tani</option>
              </select>
            </div>
            <div class="form-group">
              <label>Pertanyaan *</label>
              <input type="text" name="question" id="fieldQuestion" placeholder="Tulis pertanyaan..." required>
            </div>
            <div class="form-group">
              <label>Jawaban *</label>
              <textarea name="answer" id="fieldAnswer" placeholder="Tulis jawaban lengkap..." required></textarea>
            </div>
            <button type="submit" class="btn-submit" id="btnSubmit"><i class="fas fa-plus"></i> Tambah FAQ</button>
            <button type="button" class="btn-reset btn-cancel" id="btnCancel" onclick="cancelEdit()">Batal Edit</button>
          </form>
        </div>

        <!-- Reset ke default -->
        <div class="form-card" style="margin-top:16px">
          <h3>🔄 Reset FAQ</h3>
          <p style="color:rgba(255,255,255,.6);font-size:.85rem;margin-bottom:14px">Reset semua FAQ ke data default yang sudah disiapkan (8 pertanyaan relevan tentang Disbunda Sulut).</p>
          <form method="post" onsubmit="return confirm('Reset semua FAQ ke default? Data yang ada akan diganti.')">
            <input type="hidden" name="action" value="reset">
            <button type="submit" class="btn-reset" style="display:block">🔄 Reset ke Default</button>
          </form>
        </div>
      </div>
    </div>
  </main>
</div>
<script>
function editFaq(data) {
  document.getElementById('formTitle').textContent = '✏️ Edit FAQ';
  document.getElementById('formAction').value = 'edit';
  document.getElementById('formId').value = data.id || '';
  document.getElementById('fieldKategori').value = data.kategori || 'Umum';
  document.getElementById('fieldQuestion').value = data.question || '';
  document.getElementById('fieldAnswer').value = data.answer || '';
  document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Simpan Perubahan';
  document.getElementById('btnCancel').style.display = 'block';
  document.getElementById('faqForm').scrollIntoView({ behavior: 'smooth' });
}
function cancelEdit() {
  document.getElementById('formTitle').textContent = '➕ Tambah FAQ Baru';
  document.getElementById('formAction').value = 'add';
  document.getElementById('formId').value = '';
  document.getElementById('fieldKategori').value = 'Umum';
  document.getElementById('fieldQuestion').value = '';
  document.getElementById('fieldAnswer').value = '';
  document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-plus"></i> Tambah FAQ';
  document.getElementById('btnCancel').style.display = 'none';
}
</script>
</body>
</html>
