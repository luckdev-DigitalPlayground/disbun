<?php
require __DIR__ . '/includes/config.php';
$pageTitle = 'Disbunda Sulut - Unduhan';
$activePage = 'unduhan';

$contentFile = __DIR__ . '/data/site-content.json';
$downloads = [];
if (is_file($contentFile)) {
    $content = json_decode(file_get_contents($contentFile), true);
    if (is_array($content) && isset($content['downloads']) && is_array($content['downloads'])) {
        $downloads = $content['downloads'];
    }
}

if (empty($downloads)) {
    $downloads = [
        [
            'title' => 'Panduan Layanan Publik Dinas Perkebunan',
            'type' => 'PDF / Dokumen',
            'size' => '1.4 MB',
            'file' => 'panduan-pelayanan.txt'
        ],
        [
            'title' => 'Formulir Permohonan Bantuan Bibit Gratis',
            'type' => 'PDF / Formulir',
            'size' => '320 KB',
            'file' => 'formulir-bantuan-bibit.txt'
        ],
        [
            'title' => 'Pedoman Teknis Budidaya Kelapa Unggul Sulut',
            'type' => 'PDF / Buku Panduan',
            'size' => '4.2 MB',
            'file' => 'panduan-budidaya-kelapa.txt'
        ],
        [
            'title' => 'Pedoman Pengendalian Hama & Penyakit Cengkeh',
            'type' => 'PDF / Panduan Teknis',
            'size' => '2.8 MB',
            'file' => 'panduan-hama-cengkeh.txt'
        ],
        [
            'title' => 'Rencana Strategis (Renstra) Disbunda Sulut 2021-2026',
            'type' => 'PDF / Laporan Resmi',
            'size' => '5.6 MB',
            'file' => 'renstra-disbunda-2021-2026.txt'
        ],
        [
            'title' => 'Laporan Kinerja Instansi Pemerintah (LKjIP) 2025',
            'type' => 'PDF / Laporan Kinerja',
            'size' => '3.1 MB',
            'file' => 'lkjip-disbunda-2025.txt'
        ]
    ];
}

require __DIR__ . '/includes/header.php';
?>

<style>
  .download-hero {
    background: linear-gradient(135deg, #0f2818 0%, #1a3a26 25%, #0d2817 50%, #1f4a33 75%, #0f2818 100%);
    color: #fff;
    padding: 80px 0 60px;
  }

  .download-section {
    background: linear-gradient(180deg, #f0f9ed 0%, #f7fbf4 100%);
  }

  .download-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
  }

  .download-card {
    background: #fff;
    border: 1px solid #dce9d7;
    border-radius: 16px;
    padding: 24px;
  }

  .download-card a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #2f8f46, #1f5f2f);
    color: #fff;
    padding: 10px 16px;
    border-radius: 10px;
    font-weight: 700;
    margin-top: 16px;
  }

  @media (max-width: 768px) {
    .download-grid {
      grid-template-columns: 1fr;
    }
  }
</style>

<main>
  <section class="page-hero download-hero">
    <div class="container">
      <p class="breadcrumb">Beranda / Unduhan</p>
      <h1>📥 Pusat Unduhan</h1>
      <p>
        Akses dokumen resmi, pedoman, formulir, dan materi pendukung untuk kebutuhan layanan publik.
      </p>
    </div>
  </section>

  <section class="section download-section">
    <div class="container">
      <div class="section-head">
        <h2>Dokumen Tersedia</h2>
      </div>

      <div class="download-grid">
        <?php foreach ($downloads as $item): ?>
          <article class="download-card">
            <p class="eyebrow"><?php echo htmlspecialchars($item['type'], ENT_QUOTES, 'UTF-8'); ?></p>
            <h3><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p style="color: #4a5e4c; margin-top: 8px;">Ukuran: <?php echo htmlspecialchars($item['size'], ENT_QUOTES, 'UTF-8'); ?></p>
            <a href="download.php?file=<?php echo rawurlencode($item['file']); ?>">
              <i class="fas fa-download"></i>
              Unduh
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
