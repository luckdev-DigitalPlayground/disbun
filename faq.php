<?php
require __DIR__ . '/includes/config.php';
$pageTitle = 'Disbunda Sulut - FAQ';
$activePage = 'faq';

$contentFile = __DIR__ . '/data/site-content.json';
$faqs = [];
if (is_file($contentFile)) {
    $content = json_decode(file_get_contents($contentFile), true);
    if (is_array($content) && isset($content['faqs']) && is_array($content['faqs'])) {
        $faqs = $content['faqs'];
    }
}

// Default FAQ content if empty
if (empty($faqs)) {
    $faqs = [
        ['category' => 'umum', 'question' => 'Apa itu Dinas Perkebunan Daerah Provinsi Sulawesi Utara?', 'answer' => 'Dinas Perkebunan Daerah Provinsi Sulawesi Utara (Disbunda Sulut) adalah instansi pemerintah yang bertanggung jawab dalam perencanaan, pelaksanaan, dan pengawasan pembangunan sektor perkebunan di Provinsi Sulawesi Utara. Kami melayani 15 kabupaten/kota dengan fokus pada komoditas unggulan seperti kelapa, cengkeh, pala, vanili, dan kakao.'],
        ['category' => 'umum', 'question' => 'Bagaimana cara mengakses informasi terbaru tentang program dinas?', 'answer' => 'Anda dapat mengakses informasi terbaru melalui: (1) Halaman Berita untuk artikel dan kegiatan terkini, (2) Halaman Agenda untuk jadwal kegiatan mendatang, (3) Ticker berita di bagian atas halaman, atau (4) Media sosial resmi kami yang tertera di footer website.'],
        ['category' => 'umum', 'question' => 'Di mana lokasi kantor Disbunda Sulut?', 'answer' => 'Kantor Dinas Perkebunan Daerah Provinsi Sulawesi Utara berlokasi di Kalasey Dua, Kecamatan Mandolang, Kabupaten Minahasa, Sulawesi Utara. Jam operasional: Senin–Jumat pukul 08.00–17.00 WITA. Untuk kunjungan resmi, disarankan membuat janji terlebih dahulu.'],
        ['category' => 'program', 'question' => 'Apa saja program unggulan Disbunda Sulut untuk petani?', 'answer' => 'Program unggulan kami meliputi: (1) Pembinaan Kelompok Tani — pendampingan teknis budidaya komoditas unggulan, (2) Bantuan Sarana Produksi — bibit unggul, pupuk, dan alat pertanian, (3) Pelatihan Pascapanen — pengolahan hasil perkebunan untuk meningkatkan nilai jual, (4) Sertifikasi Lahan — pengurusan hak atas lahan perkebunan, dan (5) Akses Permodalan — fasilitasi kredit usaha perkebunan.'],
        ['category' => 'program', 'question' => 'Bagaimana cara mendaftar sebagai kelompok tani binaan Disbunda?', 'answer' => 'Untuk mendaftar sebagai kelompok tani binaan, Anda perlu: (1) Membentuk kelompok minimal 10 anggota aktif, (2) Memiliki lahan perkebunan yang jelas kepemilikannya, (3) Mengajukan permohonan tertulis ke Dinas Perkebunan Kabupaten/Kota setempat, (4) Melampirkan daftar anggota, foto lahan, dan dokumen kepemilikan. Tim kami akan melakukan verifikasi lapangan sebelum penetapan sebagai kelompok binaan.'],
        ['category' => 'program', 'question' => 'Apakah ada bantuan bibit gratis dari dinas?', 'answer' => 'Ya, Disbunda Sulut secara rutin menyelenggarakan program distribusi bibit unggul bersertifikat melalui dana APBD dan APBN. Program ini diprioritaskan untuk petani kecil dengan luas lahan di bawah 2 hektar. Informasi jadwal dan cara mendaftar dapat dilihat di halaman Agenda atau menghubungi langsung kantor Disbunda di kabupaten/kota Anda.'],
        ['category' => 'teknis', 'question' => 'Bagaimana cara menggunakan fitur Peta Perkebunan di website ini?', 'answer' => 'Halaman Peta Perkebunan menyediakan visualisasi interaktif sebaran perkebunan di Sulawesi Utara. Cara penggunaan: (1) Klik dan geser peta untuk navigasi, (2) Gunakan scroll mouse untuk zoom in/out, (3) Gunakan panel filter di sebelah kiri untuk menyaring berdasarkan komoditas atau status lahan, (4) Klik marker (titik berwarna) untuk melihat detail perkebunan. Warna marker: Hijau = Aktif, Kuning = Idle, Biru = Rehabilitasi.'],
        ['category' => 'teknis', 'question' => 'Bagaimana cara mengunduh data statistik perkebunan?', 'answer' => 'Data statistik perkebunan tersedia untuk diunduh di halaman Statistik. Tersedia format: (1) PDF — laporan statistik resmi siap cetak, (2) Excel — data tabel komoditas untuk analisis lebih lanjut. Klik tombol "Unduh Laporan PDF" atau "Unduh Excel" yang tersedia di halaman Statistik.'],
        ['category' => 'teknis', 'question' => 'Apakah data di website ini selalu terbaru?', 'answer' => 'Data statistik perkebunan diperbarui secara berkala berdasarkan hasil pendataan lapangan dan laporan dari petugas dinas di kabupaten/kota. Untuk data terbaru yang sangat akurat dan real-time, kami menyarankan menghubungi langsung Seksi Statistik dan Informasi Disbunda Sulut. Tanggal pembaruan data terakhir ditampilkan di setiap halaman statistik.'],
        ['category' => 'pengaduan', 'question' => 'Bagaimana cara menyampaikan pengaduan kepada Disbunda Sulut?', 'answer' => 'Anda dapat menyampaikan pengaduan melalui beberapa cara: (1) Formulir online di halaman Pengaduan website ini, (2) Email ke disbunda@sulutprov.go.id, (3) Telepon ke (0431) 123456 pada jam kerja, (4) Datang langsung ke kantor. Setiap pengaduan akan mendapat nomor tiket dan direspons dalam 1–3 hari kerja.'],
        ['category' => 'pengaduan', 'question' => 'Berapa lama waktu respons untuk pengaduan yang masuk?', 'answer' => 'Tim kami berkomitmen merespons setiap pengaduan dalam 1–3 hari kerja. Untuk pengaduan yang bersifat darurat (seperti serangan hama besar atau bencana alam yang mengancam perkebunan), kami memprioritaskan respons dalam 24 jam. Anda dapat mengecek status pengaduan menggunakan nomor tiket yang diberikan saat pengaduan dikirimkan.'],
        ['category' => 'pengaduan', 'question' => 'Apakah identitas pelapor dijaga kerahasiaannya?', 'answer' => 'Ya, kami menjamin kerahasiaan identitas pelapor. Data pribadi Anda hanya digunakan untuk keperluan komunikasi tindak lanjut pengaduan dan tidak akan dibagikan kepada pihak ketiga tanpa persetujuan Anda. Sistem kami dilindungi oleh protokol keamanan standar untuk menjaga privasi data pengguna.'],
    ];
}

require __DIR__ . '/includes/header.php';
?>

<style>
  /* === FAQ Hero === */
  .faq-hero {
    background: linear-gradient(135deg, #0f2818 0%, #1a3a26 25%, #0d2817 50%, #1f4a33 75%, #0f2818 100%);
    background-attachment: fixed;
    color: #fff;
    padding: 80px 0 60px;
    position: relative;
    overflow: hidden;
  }
  .faq-hero::before {
    content: '';
    position: absolute; inset: 0;
    background:
      radial-gradient(circle at 20% 50%, rgba(79,195,98,.15) 0%, transparent 50%),
      radial-gradient(circle at 80% 80%, rgba(47,143,70,.1) 0%, transparent 50%);
    pointer-events: none; z-index: 1;
  }
  .faq-hero .container { position: relative; z-index: 2; }
  .faq-hero h1 {
    font-size: clamp(2.2rem, 5vw, 3.5rem); font-weight: 800; margin-bottom: 14px;
    background: linear-gradient(135deg, #fff 0%, #d4f5d4 100%);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
  }
  .faq-hero p { color: rgba(255,255,255,.85); font-size: 1.1rem; max-width: 650px; line-height: 1.7; }

  /* === FAQ Section === */
  .faq-section { background: linear-gradient(180deg, #f0f9ed 0%, #f7fbf4 100%); }

  /* === Search Bar === */
  .faq-search-wrap {
    position: relative;
    max-width: 540px;
    margin: 0 0 28px;
  }
  .faq-search-wrap i {
    position: absolute;
    left: 16px; top: 50%; transform: translateY(-50%);
    color: #7a8a7b; font-size: 0.95rem;
    pointer-events: none;
  }
  #faq-search {
    width: 100%;
    padding: 13px 16px 13px 44px;
    border: 1.5px solid #dce9d7;
    border-radius: 12px;
    font-family: inherit;
    font-size: 0.95rem;
    background: #fff;
    color: #142013;
    outline: none;
    box-shadow: 0 2px 10px rgba(31,95,47,.06);
    transition: border-color .25s ease, box-shadow .25s ease;
    box-sizing: border-box;
  }
  #faq-search:focus {
    border-color: #2f8f46;
    box-shadow: 0 0 0 3px rgba(47,143,70,.12);
  }
  #faq-search-clear {
    position: absolute;
    right: 12px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer;
    color: #9fa89d; font-size: 1rem;
    display: none;
    transition: color .2s;
  }
  #faq-search-clear:hover { color: #e53935; }

  /* === Category Tabs === */
  .faq-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 28px;
  }
  .faq-tab {
    padding: 8px 18px;
    border: 1.5px solid #dce9d7;
    border-radius: 99px;
    background: #fff;
    font-family: inherit;
    font-size: 0.88rem;
    font-weight: 600;
    color: #5a7a5c;
    cursor: pointer;
    transition: all .25s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .faq-tab:hover { border-color: #2f8f46; color: #2f8f46; }
  .faq-tab.active {
    background: linear-gradient(135deg, #2f8f46, #1f5f2f);
    border-color: transparent;
    color: #fff;
    box-shadow: 0 4px 14px rgba(47,143,70,.3);
  }
  .faq-count {
    background: rgba(255,255,255,.25);
    border-radius: 99px;
    padding: 1px 7px;
    font-size: 0.78rem;
  }
  .faq-tab:not(.active) .faq-count {
    background: rgba(47,143,70,.1);
    color: #2f8f46;
  }

  /* === FAQ List === */
  .faq-list { display: grid; gap: 10px; }

  .faq-item {
    background: #fff;
    border: 1.5px solid #dce9d7;
    border-radius: 14px;
    overflow: hidden;
    transition: border-color .3s ease, box-shadow .3s ease;
  }
  .faq-item:hover { border-color: #b5d9c0; }
  .faq-item.open {
    border-color: #2f8f46;
    box-shadow: 0 4px 20px rgba(47,143,70,.1);
  }

  .faq-question {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    background: transparent;
    border: none;
    padding: 18px 22px;
    font: inherit;
    font-size: 0.97rem;
    font-weight: 700;
    color: #142013;
    cursor: pointer;
    text-align: left;
    transition: background .2s ease;
  }
  .faq-question:hover { background: rgba(47,143,70,.04); }
  .faq-item.open .faq-question { background: rgba(47,143,70,.05); color: #1f5f2f; }

  .faq-icon {
    width: 28px; height: 28px;
    border-radius: 50%;
    background: rgba(47,143,70,.1);
    display: grid;
    place-items: center;
    flex-shrink: 0;
    transition: transform .35s cubic-bezier(.34,1.56,.64,1), background .25s ease;
  }
  .faq-icon i { color: #2f8f46; font-size: 0.75rem; transition: transform .35s ease; }
  .faq-item.open .faq-icon { background: #2f8f46; transform: scale(1.05); }
  .faq-item.open .faq-icon i { color: #fff; transform: rotate(180deg); }

  .faq-answer-wrap {
    max-height: 0;
    overflow: hidden;
    transition: max-height .4s cubic-bezier(0.4, 0, 0.2, 1);
  }
  .faq-item.open .faq-answer-wrap { max-height: 600px; }

  .faq-answer {
    padding: 0 22px 20px;
    color: #4e604f;
    line-height: 1.85;
    font-size: 0.95rem;
    border-top: 1px solid #f0f0f0;
    padding-top: 16px;
  }

  /* === Category Badge === */
  .faq-cat-badge {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 2px 8px;
    border-radius: 99px;
    flex-shrink: 0;
  }
  .badge-umum { background: #e8f5e4; color: #2f8f46; }
  .badge-program { background: #fff3e0; color: #e65100; }
  .badge-teknis { background: #e3f2fd; color: #1565c0; }
  .badge-pengaduan { background: #fce4ec; color: #c62828; }

  /* === No results === */
  .faq-empty {
    text-align: center;
    padding: 48px 24px;
    color: #7a8a7b;
  }
  .faq-empty i { font-size: 2.5rem; margin-bottom: 12px; display: block; opacity: .4; }

  /* === FAQ Sidebar Stats === */
  .faq-layout {
    display: grid;
    grid-template-columns: 1fr 280px;
    gap: 32px;
    align-items: start;
  }
  .faq-sidebar { display: grid; gap: 16px; }
  .faq-info-card {
    background: #fff;
    border: 1px solid #dce9d7;
    border-radius: 14px;
    padding: 22px;
    box-shadow: 0 2px 10px rgba(31,95,47,.06);
  }
  .faq-info-card h4 {
    font-size: 1rem; font-weight: 700; color: #142013;
    margin-bottom: 12px;
    display: flex; align-items: center; gap: 8px;
  }
  .faq-info-card p { font-size: 0.88rem; color: #5a7a5c; line-height: 1.7; margin: 0; }
  .faq-info-card a { color: #2f8f46; font-weight: 600; }

  .contact-quick-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 10px; }
  .contact-quick-list li {
    display: flex; align-items: flex-start; gap: 10px;
    font-size: 0.88rem; color: #3f5842;
  }
  .contact-quick-list i { color: #2f8f46; margin-top: 2px; flex-shrink: 0; }

  @media (max-width: 900px) {
    .faq-layout { grid-template-columns: 1fr; }
    .faq-sidebar { order: -1; display: grid; grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 600px) {
    .faq-sidebar { grid-template-columns: 1fr; }
  }
</style>

<main>
  <section class="page-hero faq-hero">
    <div class="container">
      <p class="breadcrumb" style="color:rgba(255,255,255,.6)">Beranda / FAQ</p>
      <h1>❓ Pertanyaan yang Sering Diajukan</h1>
      <p>
        Temukan jawaban cepat untuk pertanyaan yang paling sering ditanyakan seputar layanan,
        program, data perkebunan, dan pengaduan masyarakat Disbunda Sulut.
      </p>
    </div>
  </section>

  <section class="section faq-section">
    <div class="container">
      <div class="faq-layout">

        <!-- Main FAQ Content -->
        <div>
          <!-- Search -->
          <div class="faq-search-wrap">
            <i class="fas fa-search"></i>
            <input type="search" id="faq-search" placeholder="Cari pertanyaan..." autocomplete="off" />
            <button id="faq-search-clear" aria-label="Hapus pencarian"><i class="fas fa-times"></i></button>
          </div>

          <!-- Category Tabs -->
          <div class="faq-tabs" id="faq-tabs">
            <button class="faq-tab active" data-cat="semua">
              📋 Semua <span class="faq-count" id="count-semua"><?php echo count($faqs); ?></span>
            </button>
            <button class="faq-tab" data-cat="umum">
              🏛️ Umum <span class="faq-count" id="count-umum"><?php echo count(array_filter($faqs, fn($f) => ($f['category'] ?? '') === 'umum')); ?></span>
            </button>
            <button class="faq-tab" data-cat="program">
              🌿 Program <span class="faq-count" id="count-program"><?php echo count(array_filter($faqs, fn($f) => ($f['category'] ?? '') === 'program')); ?></span>
            </button>
            <button class="faq-tab" data-cat="teknis">
              💻 Teknis <span class="faq-count" id="count-teknis"><?php echo count(array_filter($faqs, fn($f) => ($f['category'] ?? '') === 'teknis')); ?></span>
            </button>
            <button class="faq-tab" data-cat="pengaduan">
              📣 Pengaduan <span class="faq-count" id="count-pengaduan"><?php echo count(array_filter($faqs, fn($f) => ($f['category'] ?? '') === 'pengaduan')); ?></span>
            </button>
          </div>

          <!-- FAQ Accordion List -->
          <div class="faq-list" id="faq-list">
            <?php
            $catLabels = ['umum' => 'Umum', 'program' => 'Program', 'teknis' => 'Teknis', 'pengaduan' => 'Pengaduan'];
            foreach ($faqs as $index => $faq):
              $cat = $faq['category'] ?? 'umum';
              $catLabel = $catLabels[$cat] ?? 'Umum';
            ?>
              <div class="faq-item <?php echo $index === 0 ? 'open' : ''; ?>"
                   data-category="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>"
                   data-question="<?php echo strtolower(htmlspecialchars($faq['question'], ENT_QUOTES, 'UTF-8')); ?>">
                <button class="faq-question" aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>">
                  <span style="display:flex;align-items:center;gap:10px;flex:1;">
                    <span class="faq-cat-badge badge-<?php echo $cat; ?>"><?php echo $catLabel; ?></span>
                    <span><?php echo htmlspecialchars($faq['question'], ENT_QUOTES, 'UTF-8'); ?></span>
                  </span>
                  <span class="faq-icon"><i class="fas fa-chevron-down"></i></span>
                </button>
                <div class="faq-answer-wrap">
                  <div class="faq-answer">
                    <?php echo nl2br(htmlspecialchars($faq['answer'], ENT_QUOTES, 'UTF-8')); ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="faq-empty" id="faq-empty" style="display:none;">
            <i class="fas fa-search-minus"></i>
            <p>Tidak ada pertanyaan yang cocok dengan pencarian Anda.</p>
            <p style="margin-top:8px;font-size:0.88rem;">Coba kata kunci lain atau <a href="pengaduan.php" style="color:#2f8f46;font-weight:700;">sampaikan pertanyaan Anda</a> langsung kepada kami.</p>
          </div>
        </div>

        <!-- Sidebar -->
        <aside class="faq-sidebar">
          <div class="faq-info-card">
            <h4><i class="fas fa-question-circle" style="color:#2f8f46"></i> Tidak menemukan jawaban?</h4>
            <p>Sampaikan pertanyaan atau pengaduan Anda langsung kepada kami melalui formulir pengaduan atau kontak resmi.</p>
            <div style="margin-top:14px;display:grid;gap:8px;">
              <a href="pengaduan.php" class="btn btn-primary" style="font-size:0.85rem;padding:10px 16px;justify-content:center;">
                <i class="fas fa-paper-plane"></i> Kirim Pengaduan
              </a>
              <a href="kontak.php" class="btn btn-soft" style="font-size:0.85rem;padding:10px 16px;justify-content:center;">
                <i class="fas fa-phone-alt"></i> Hubungi Kami
              </a>
            </div>
          </div>

          <div class="faq-info-card">
            <h4><i class="fas fa-headset" style="color:#2f8f46"></i> Kontak Langsung</h4>
            <ul class="contact-quick-list">
              <li><i class="fas fa-phone-alt"></i><span><strong>(0431) 123456</strong><br><small>Senin–Jumat, 08.00–17.00 WITA</small></span></li>
              <li><i class="fas fa-envelope"></i><span><strong>disbunda@sulutprov.go.id</strong></span></li>
              <li><i class="fas fa-map-marker-alt"></i><span>Kalasey Dua, Kec. Mandolang, Kab. Minahasa</span></li>
            </ul>
          </div>

          <div class="faq-info-card">
            <h4><i class="fas fa-link" style="color:#2f8f46"></i> Tautan Cepat</h4>
            <ul class="contact-quick-list">
              <li><i class="fas fa-map-marked-alt"></i><a href="peta-publik.php">Peta Perkebunan Interaktif</a></li>
              <li><i class="fas fa-chart-bar"></i><a href="statistik.php">Statistik Perkebunan</a></li>
              <li><i class="fas fa-newspaper"></i><a href="berita.php">Berita & Informasi</a></li>
              <li><i class="fas fa-calendar-alt"></i><a href="agenda.php">Agenda Kegiatan</a></li>
              <li><i class="fas fa-download"></i><a href="unduhan.php">Unduhan Dokumen</a></li>
            </ul>
          </div>
        </aside>
      </div>
    </div>
  </section>
</main>

<script>
// ============================================================
//  FAQ Interactive Accordion + Search + Filter
// ============================================================
const faqItems   = document.querySelectorAll('.faq-item');
const searchEl   = document.getElementById('faq-search');
const clearBtn   = document.getElementById('faq-search-clear');
const tabs       = document.querySelectorAll('.faq-tab');
const emptyEl    = document.getElementById('faq-empty');
let activeCategory = 'semua';

// Accordion toggle
document.getElementById('faq-list').addEventListener('click', function(e) {
  const btn = e.target.closest('.faq-question');
  if (!btn) return;
  const item = btn.closest('.faq-item');
  const isOpen = item.classList.contains('open');
  // Close all
  faqItems.forEach(i => { i.classList.remove('open'); i.querySelector('.faq-question').setAttribute('aria-expanded','false'); });
  // Open clicked if was closed
  if (!isOpen) {
    item.classList.add('open');
    btn.setAttribute('aria-expanded','true');
  }
});

// Category filter
tabs.forEach(tab => {
  tab.addEventListener('click', function() {
    tabs.forEach(t => t.classList.remove('active'));
    this.classList.add('active');
    activeCategory = this.dataset.cat;
    applyFilters();
  });
});

// Search
searchEl.addEventListener('input', function() {
  clearBtn.style.display = this.value ? 'block' : 'none';
  applyFilters();
});

clearBtn.addEventListener('click', function() {
  searchEl.value = '';
  this.style.display = 'none';
  applyFilters();
  searchEl.focus();
});

function applyFilters() {
  const q = searchEl.value.toLowerCase().trim();
  let visible = 0;
  faqItems.forEach(item => {
    const cat = item.dataset.category;
    const question = item.dataset.question;
    const answer = item.querySelector('.faq-answer').textContent.toLowerCase();
    const matchCat = (activeCategory === 'semua') || (cat === activeCategory);
    const matchQ = !q || question.includes(q) || answer.includes(q);
    const show = matchCat && matchQ;
    item.style.display = show ? '' : 'none';
    if (show) visible++;
  });
  emptyEl.style.display = visible === 0 ? 'block' : 'none';
}

// Highlight search match (optional enhancement)
function highlightText(text, query) {
  if (!query) return text;
  const re = new RegExp(`(${query.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')})`, 'gi');
  return text.replace(re, '<mark style="background:#d4f5d4;border-radius:2px;padding:0 2px;">$1</mark>');
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
