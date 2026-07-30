<?php
require __DIR__ . '/includes/config.php';
$pageTitle = 'Disbunda Sulut - Profil';
$activePage = 'profil';
require __DIR__ . '/includes/header.php';
?>

<style>
  .page-hero .breadcrumb { color: rgba(255,255,255,0.6); }

  /* Tab System */
  .profil-tabs {
    background: #fff;
    border-bottom: 1px solid var(--line);
    position: sticky;
    top: 66px;
    z-index: 10;
    box-shadow: 0 4px 16px rgba(31,95,47,0.06);
  }

  .profil-tab-inner {
    display: flex;
    gap: 0;
    overflow-x: auto;
    scrollbar-width: none;
  }

  .profil-tab-inner::-webkit-scrollbar { display: none; }

  .profil-tab-btn {
    padding: 16px 22px;
    border: none;
    background: transparent;
    color: var(--muted);
    font-weight: 600;
    font-size: 0.92rem;
    cursor: pointer;
    transition: var(--transition);
    white-space: nowrap;
    position: relative;
    font-family: "Outfit", sans-serif;
    display: flex;
    align-items: center;
    gap: 7px;
  }

  .profil-tab-btn::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 3px;
    background: var(--primary);
    transform: scaleX(0);
    transition: transform 0.3s ease;
    border-radius: 3px 3px 0 0;
  }

  .profil-tab-btn:hover { color: var(--primary); background: rgba(47,143,70,0.04); }
  .profil-tab-btn.active { color: var(--primary); }
  .profil-tab-btn.active::after { transform: scaleX(1); }

  /* Section styling */
  .section { padding: 64px 0; }
  .section-alt {
    background: linear-gradient(180deg, #f0f9ed 0%, #f7fbf4 100%);
    border-top: none;
    border-bottom: none;
  }

  /* Stat boxes for profil (dark bg) */
  .profil-stats-section {
    background: linear-gradient(135deg, #0f2818 0%, #1a3a26 50%, #0d2817 100%);
    padding: 56px 0;
    position: relative;
    overflow: hidden;
  }

  .profil-stats-section::before {
    content: '';
    position: absolute; inset: 0;
    background:
      radial-gradient(circle at 20% 50%, rgba(79,195,98,0.12) 0%, transparent 50%),
      radial-gradient(circle at 80% 50%, rgba(240,163,0,0.08) 0%, transparent 50%);
    pointer-events: none;
  }

  .profil-stats-section .container { position: relative; z-index: 1; }

  .profil-stat-box {
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 16px;
    padding: 28px 20px;
    text-align: center;
    color: #fff;
    transition: var(--transition-bounce);
  }

  .profil-stat-box:hover {
    border-color: rgba(79,195,98,0.5);
    transform: translateY(-6px);
    box-shadow: 0 16px 40px rgba(79,195,98,0.2);
    background: rgba(255,255,255,0.12);
  }

  .profil-stat-box .emoji { font-size: 1.8rem; margin-bottom: 10px; display: block; }

  .profil-stat-box strong {
    display: block;
    font-size: 2.8rem;
    font-weight: 800;
    margin-bottom: 8px;
    background: linear-gradient(135deg, #fff, #d4f5d4);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-family: "Outfit", sans-serif;
  }

  .profil-stat-box span { font-size: 0.9rem; color: rgba(255,255,255,0.75); font-weight: 500; }

  /* Org Chart */
  .org-chart {
    text-align: center;
  }

  .org-level { margin-bottom: 0; }
  .org-level-title { font-size: 0.78rem; font-weight: 700; color: var(--primary); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px; }
  .org-box {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: linear-gradient(135deg, #2f8f46, #1f5f2f);
    color: #fff;
    padding: 14px 24px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.95rem;
    box-shadow: 0 8px 24px rgba(31,95,47,0.25);
    margin-bottom: 8px;
  }

  .org-connector {
    display: flex;
    flex-direction: column;
    align-items: center;
    height: 36px;
  }

  .org-connector::before {
    content: '';
    width: 2px;
    height: 100%;
    background: linear-gradient(180deg, #2f8f46, rgba(47,143,70,0.3));
  }

  .org-row {
    display: flex;
    justify-content: center;
    gap: 16px;
    flex-wrap: wrap;
  }

  .org-sub-box {
    background: rgba(47,143,70,0.08);
    border: 1.5px solid var(--line);
    color: var(--ink);
    padding: 12px 20px;
    border-radius: 10px;
    font-size: 0.88rem;
    font-weight: 600;
    text-align: center;
    transition: var(--transition);
    min-width: 160px;
  }

  .org-sub-box:hover {
    border-color: var(--primary);
    background: rgba(47,143,70,0.12);
    transform: translateY(-3px);
  }

  /* Timeline */
  .timeline { position: relative; padding-left: 40px; }
  .timeline::before {
    content: '';
    position: absolute;
    left: 14px; top: 0; bottom: 0;
    width: 2px;
    background: linear-gradient(180deg, var(--primary), rgba(47,143,70,0.15));
  }

  .timeline-item {
    position: relative;
    margin-bottom: 28px;
  }

  .timeline-item::before {
    content: '';
    position: absolute;
    left: -26px; top: 8px;
    width: 14px; height: 14px;
    background: var(--primary);
    border: 3px solid #fff;
    border-radius: 50%;
    box-shadow: 0 0 0 4px rgba(47,143,70,0.15);
  }

  .timeline-year { font-size: 0.78rem; font-weight: 800; color: var(--primary); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
  .timeline-item h4 { font-family: "Outfit", sans-serif; font-size: 1.02rem; font-weight: 700; color: var(--ink); margin-bottom: 4px; }
  .timeline-item p  { font-size: 0.88rem; color: var(--muted); line-height: 1.6; }
</style>

<main>
  <!-- Page Hero -->
  <section class="page-hero">
    <div class="container">
      <p class="breadcrumb">
        <a href="index.php" style="color:rgba(255,255,255,0.6);">Beranda</a>
        <i class="fas fa-chevron-right" style="font-size:0.65rem;"></i> Profil
      </p>
      <h1><i class="fas fa-building" style="margin-right:12px;"></i>Profil Instansi Dinas Perkebunan</h1>
      <p>
        Dinas Perkebunan Daerah Provinsi Sulawesi Utara berkomitmen memperkuat sektor
        perkebunan melalui pembinaan profesional, inovasi berkelanjutan, dan kolaborasi lintas
        pemangku kepentingan untuk kesejahteraan petani dan pertumbuhan ekonomi daerah.
      </p>
    </div>
  </section>

  <!-- Tab Navigation -->
  <div class="profil-tabs" id="profil-tabs">
    <div class="container">
      <div class="profil-tab-inner">
        <button class="profil-tab-btn active" data-tab="visi-misi">
          <i class="fas fa-eye"></i> Visi & Misi
        </button>
        <button class="profil-tab-btn" data-tab="struktur">
          <i class="fas fa-sitemap"></i> Struktur Organisasi
        </button>
        <button class="profil-tab-btn" data-tab="program">
          <i class="fas fa-chart-line"></i> Program Prioritas
        </button>
        <button class="profil-tab-btn" data-tab="pencapaian">
          <i class="fas fa-history"></i> Pencapaian
        </button>
      </div>
    </div>
  </div>

  <!-- TAB: Visi & Misi -->
  <div id="tab-visi-misi">
    <section class="section">
      <div class="container grid-2">
        <article class="page-card reveal" style="border-left: 4px solid #2f8f46;">
          <p class="eyebrow"><i class="fas fa-eye"></i> Visi</p>
          <h3>Sulawesi Utara Maju, Sejahtera, Berkelanjutan</h3>
          <p>
            Menjadi perangkat daerah yang mendorong pertumbuhan ekonomi perkebunan berbasis
            potensi lokal, berdaya saing global, dan ramah lingkungan untuk kesejahteraan
            masyarakat petani Sulawesi Utara.
          </p>
        </article>

        <article class="page-card reveal reveal-delay-1" style="border-left: 4px solid #f0a300;">
          <p class="eyebrow"><i class="fas fa-tasks"></i> Misi</p>
          <ol style="margin: 0; padding-left: 20px; display:grid; gap:10px;">
            <li><strong>Meningkatkan SDM</strong> — Kualitas dan kompetensi pelaku usaha perkebunan</li>
            <li><strong>Pengembangan Komoditas</strong> — Produktif, berkualitas, dan berkelanjutan</li>
            <li><strong>Akses Pasar</strong> — Hilirisasi dan pemasaran hasil perkebunan</li>
            <li><strong>Tata Kelola Baik</strong> — Pemerintahan yang akuntabel dan transparan</li>
            <li><strong>Inovasi Teknologi</strong> — Penerapan teknologi modern di sektor perkebunan</li>
          </ol>
        </article>
      </div>

      <div class="container" style="margin-top:24px;">
        <div class="grid-3">
          <article class="page-card reveal">
            <p class="eyebrow"><i class="fas fa-seedling"></i> Komoditas Andalan</p>
            <h3>Produk Unggulan</h3>
            <ul style="padding-left:20px; display:grid; gap:8px;">
              <li>🌴 Kelapa (Coco nucifera)</li>
              <li>🌿 Cengkeh (Syzygium aromaticum)</li>
              <li>🍫 Kakao (Theobroma cacao)</li>
              <li>🌲 Pala (Myristica fragrans)</li>
              <li>☕ Kopi Arabika & Robusta</li>
            </ul>
          </article>
          <article class="page-card reveal reveal-delay-1">
            <p class="eyebrow"><i class="fas fa-balance-scale"></i> Nilai Utama</p>
            <h3>Prinsip Kerja</h3>
            <ul style="padding-left:20px; display:grid; gap:8px;">
              <li>✅ Integritas & Transparansi</li>
              <li>✅ Inovasi Berkelanjutan</li>
              <li>✅ Pelayanan Prima</li>
              <li>✅ Kolaborasi Lintas Sektor</li>
              <li>✅ Berorientasi Hasil Nyata</li>
            </ul>
          </article>
          <article class="page-card reveal reveal-delay-2">
            <p class="eyebrow"><i class="fas fa-map-marker-alt"></i> Wilayah Kerja</p>
            <h3>Jangkauan Layanan</h3>
            <p style="margin-bottom:10px;">Melayani seluruh wilayah Provinsi Sulawesi Utara:</p>
            <ul style="padding-left:20px; display:grid; gap:6px; font-size:0.9rem;">
              <li>Kota Manado & Bitung</li>
              <li>Kabupaten Minahasa & sekitarnya</li>
              <li>Kepulauan Sangihe & Talaud</li>
              <li>Kabupaten Bolaang Mongondow</li>
            </ul>
          </article>
        </div>
      </div>
    </section>
  </div>

  <!-- TAB: Struktur Organisasi -->
  <div id="tab-struktur" style="display:none;">
    <section class="section section-alt">
      <div class="container">
        <div class="section-head">
          <div>
            <p class="eyebrow"><i class="fas fa-sitemap"></i> Organisasi</p>
            <h2>Struktur Organisasi</h2>
            <p style="color:#5a6b5b; margin-top:8px; font-size:0.95rem;">
              Tim profesional yang berdedikasi melayani sektor perkebunan Sulawesi Utara
            </p>
          </div>
        </div>

        <!-- Org Chart Visual -->
        <div class="org-chart reveal">
          <div class="org-level">
            <div class="org-box">
              <i class="fas fa-crown"></i> Kepala Dinas Perkebunan
            </div>
          </div>
          <div class="org-connector"></div>
          <div class="org-level">
            <div class="org-box" style="background:linear-gradient(135deg, #1a4a25, #0f2818);">
              <i class="fas fa-user-tie"></i> Sekretaris Dinas
            </div>
          </div>
          <div class="org-connector"></div>

          <div class="org-row reveal">
            <div>
              <div class="org-sub-box">
                <i class="fas fa-file-alt" style="color:#2f8f46;margin-bottom:6px;display:block;"></i>
                <strong>Sub Bagian Umum</strong><br>
                <span style="font-size:0.8rem;color:#666;">& Kepegawaian</span>
              </div>
            </div>
            <div>
              <div class="org-sub-box">
                <i class="fas fa-calculator" style="color:#2f8f46;margin-bottom:6px;display:block;"></i>
                <strong>Sub Bagian Keuangan</strong><br>
                <span style="font-size:0.8rem;color:#666;">& Aset</span>
              </div>
            </div>
            <div>
              <div class="org-sub-box">
                <i class="fas fa-chart-line" style="color:#2f8f46;margin-bottom:6px;display:block;"></i>
                <strong>Sub Bagian Program</strong><br>
                <span style="font-size:0.8rem;color:#666;">& Pelaporan</span>
              </div>
            </div>
          </div>

          <div class="org-connector" style="height:24px;"></div>

          <div class="org-row reveal">
            <div>
              <div class="org-sub-box" style="background:rgba(47,143,70,0.1);border-color:#2f8f46;min-width:200px;">
                <i class="fas fa-seedling" style="color:#2f8f46;margin-bottom:6px;display:block;font-size:1.2rem;"></i>
                <strong>Bidang Perbenihan</strong><br>
                <small style="color:#666;">& Produksi Perkebunan</small>
              </div>
            </div>
            <div>
              <div class="org-sub-box" style="background:rgba(47,143,70,0.1);border-color:#2f8f46;min-width:200px;">
                <i class="fas fa-shield-alt" style="color:#2f8f46;margin-bottom:6px;display:block;font-size:1.2rem;"></i>
                <strong>Bidang Perlindungan</strong><br>
                <small style="color:#666;">Perkebunan</small>
              </div>
            </div>
            <div>
              <div class="org-sub-box" style="background:rgba(47,143,70,0.1);border-color:#2f8f46;min-width:200px;">
                <i class="fas fa-industry" style="color:#2f8f46;margin-bottom:6px;display:block;font-size:1.2rem;"></i>
                <strong>Bidang Pengolahan</strong><br>
                <small style="color:#666;">& Pemasaran</small>
              </div>
            </div>
            <div>
              <div class="org-sub-box" style="background:rgba(47,143,70,0.1);border-color:#2f8f46;min-width:200px;">
                <i class="fas fa-users" style="color:#2f8f46;margin-bottom:6px;display:block;font-size:1.2rem;"></i>
                <strong>Bidang Penyuluhan</strong><br>
                <small style="color:#666;">& Pemberdayaan</small>
              </div>
            </div>
          </div>
        </div>

        <div class="grid-3" style="margin-top:40px;">
          <article class="page-card reveal">
            <p class="eyebrow"><i class="fas fa-crown" style="color:#d4a574;"></i> Pimpinan</p>
            <h3>Kepemimpinan Strategis</h3>
            <ul style="padding-left:20px;">
              <li><strong>Kepala Dinas</strong> — Pengarah kebijakan &amp; strategi</li>
              <li><strong>Sekretaris Dinas</strong> — Koordinator operasional</li>
              <li><strong>Kepala Bidang (4)</strong> — Pemimpin teknis bidang</li>
            </ul>
          </article>
          <article class="page-card reveal reveal-delay-1">
            <p class="eyebrow"><i class="fas fa-hammer" style="color:#2f8f46;"></i> Bidang Teknis</p>
            <h3>Divisi Operasional</h3>
            <ul style="padding-left:20px;">
              <li><strong>Perbenihan &amp; Produksi</strong></li>
              <li><strong>Perlindungan Perkebunan</strong></li>
              <li><strong>Pengolahan &amp; Pemasaran</strong></li>
              <li><strong>Penyuluhan &amp; Pemberdayaan</strong></li>
            </ul>
          </article>
          <article class="page-card reveal reveal-delay-2">
            <p class="eyebrow"><i class="fas fa-building" style="color:#4da062;"></i> UPT &amp; Pendukung</p>
            <h3>Unit Pelaksana Teknis</h3>
            <ul style="padding-left:20px;">
              <li><strong>UPT Pembinaan Komoditas</strong></li>
              <li><strong>UPT Pengawasan Benih</strong></li>
              <li><strong>Kelompok Jabatan Fungsional</strong></li>
            </ul>
          </article>
        </div>
      </div>
    </section>
  </div>

  <!-- TAB: Program Prioritas -->
  <div id="tab-program" style="display:none;">
    <section class="profil-stats-section">
      <div class="container">
        <div class="section-head" style="margin-bottom:32px;">
          <div>
            <p class="eyebrow" style="color:rgba(255,255,255,0.6);"><i class="fas fa-chart-line"></i> Program</p>
            <h2 style="color:#fff;background:linear-gradient(135deg,#fff,#d4f5d4);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">Capaian Program Prioritas</h2>
          </div>
        </div>
        <div class="stat-grid">
          <div class="profil-stat-box reveal">
            <span class="emoji">👨‍🌾</span>
            <strong class="counter" data-target="37">0</strong>
            <span>Kelompok Tani Binaan Aktif</span>
          </div>
          <div class="profil-stat-box reveal reveal-delay-1">
            <span class="emoji">📚</span>
            <strong class="counter" data-target="12">0</strong>
            <span>Kegiatan Pelatihan Lapangan</span>
          </div>
          <div class="profil-stat-box reveal reveal-delay-2">
            <span class="emoji">🗺️</span>
            <strong class="counter" data-target="9">0</strong>
            <span>Kabupaten/Kota Jangkauan</span>
          </div>
          <div class="profil-stat-box reveal reveal-delay-3">
            <span class="emoji">🤝</span>
            <strong class="counter" data-target="24">0</strong>
            <span>Agenda Kolaborasi Lintas Instansi</span>
          </div>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container grid-2">
        <article class="page-card reveal">
          <p class="eyebrow"><i class="fas fa-leaf"></i> Komoditas</p>
          <h3>Program Pengembangan Komoditas</h3>
          <ul style="padding-left:20px;display:grid;gap:10px;">
            <li>🌴 Revitalisasi kebun kelapa rakyat seluas 5.000 ha</li>
            <li>🌿 Intensifikasi budidaya cengkeh di 7 kabupaten</li>
            <li>🍫 Penguatan koperasi petani kakao berkelanjutan</li>
            <li>🌲 Pengembangan pala organik bersertifikat ekspor</li>
          </ul>
        </article>
        <article class="page-card reveal reveal-delay-1">
          <p class="eyebrow"><i class="fas fa-graduation-cap"></i> Pemberdayaan</p>
          <h3>Program Pemberdayaan Petani</h3>
          <ul style="padding-left:20px;display:grid;gap:10px;">
            <li>📖 Pelatihan GAP (Good Agricultural Practices)</li>
            <li>💰 Fasilitasi akses pembiayaan usaha perkebunan</li>
            <li>🤝 Penguatan kelembagaan kelompok tani</li>
            <li>📱 Digitalisasi pencatatan produksi petani</li>
          </ul>
        </article>
      </div>
    </section>
  </div>

  <!-- TAB: Pencapaian / Timeline -->
  <div id="tab-pencapaian" style="display:none;">
    <section class="section section-alt">
      <div class="container">
        <div class="section-head">
          <div>
            <p class="eyebrow"><i class="fas fa-history"></i> Timeline</p>
            <h2>Pencapaian Dinas Perkebunan</h2>
          </div>
        </div>

        <div class="grid-2">
          <div class="timeline reveal">
            <div class="timeline-item">
              <div class="timeline-year">2020</div>
              <h4>Digitalisasi Sistem Informasi</h4>
              <p>Peluncuran portal digital pertama untuk publikasi data perkebunan Sulawesi Utara.</p>
            </div>
            <div class="timeline-item">
              <div class="timeline-year">2021</div>
              <h4>Program Revitalisasi Kelapa</h4>
              <p>Berhasil merevitalisasi 3.200 ha kebun kelapa rakyat dengan bibit unggul bersertifikat.</p>
            </div>
            <div class="timeline-item">
              <div class="timeline-year">2022</div>
              <h4>Sertifikasi Organik Kakao</h4>
              <p>Mendampingi 12 kelompok tani memperoleh sertifikat organik kakao untuk pasar ekspor.</p>
            </div>
          </div>
          <div class="timeline reveal reveal-delay-1">
            <div class="timeline-item">
              <div class="timeline-year">2023</div>
              <h4>Sistem Informasi Geografis (SIG)</h4>
              <p>Peluncuran aplikasi pemetaan digital perkebunan mencakup seluruh 9 kabupaten/kota.</p>
            </div>
            <div class="timeline-item">
              <div class="timeline-year">2024</div>
              <h4>Kemitraan Lintas Instansi</h4>
              <p>Menjalin 24 kemitraan strategis dengan perusahaan, BUMN, dan lembaga penelitian.</p>
            </div>
            <div class="timeline-item">
              <div class="timeline-year">2025–2026</div>
              <h4>Target Digitalisasi Penuh</h4>
              <p>Integrasi data real-time seluruh perkebunan ke dalam sistem nasional Kementerian Pertanian.</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>

</main>

<script>
// Profil Tab System
const tabBtns = document.querySelectorAll('.profil-tab-btn');
const tabPanels = {
  'visi-misi':  document.getElementById('tab-visi-misi'),
  'struktur':   document.getElementById('tab-struktur'),
  'program':    document.getElementById('tab-program'),
  'pencapaian': document.getElementById('tab-pencapaian'),
};

tabBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    const target = btn.dataset.tab;
    tabBtns.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    Object.values(tabPanels).forEach(p => p.style.display = 'none');
    if (tabPanels[target]) {
      tabPanels[target].style.display = 'block';
      // Trigger reveal for newly shown elements
      setTimeout(() => {
        tabPanels[target].querySelectorAll('.reveal:not(.revealed)').forEach(el => {
          el.classList.add('revealed');
        });
      }, 50);
    }
  });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
