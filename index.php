<?php
require __DIR__ . '/includes/config.php';
$pageTitle = 'Disbunda Sulut - Beranda';
$activePage = 'home';

$db = USE_MYSQL ? 'DatabaseMySQL' : 'Database';
$latestNews = $db::getLatestNews(6);

require __DIR__ . '/includes/header.php';
?>

<style>
  /* === News Card Hover (beranda-specific) === */
  .news-card:hover {
    box-shadow: 0 16px 40px rgba(31, 95, 47, 0.15);
    transform: translateY(-6px);
  }

  /* === Beranda Publikasi Section === */
  #publikasi {
    background: linear-gradient(180deg, #f0f9ed 0%, #f7fbf4 100%);
  }

  /* === Hero Home Redesign Overrides === */
  .hero-home {
    padding-top: 140px;
    padding-bottom: 120px;
    background-image: url('assets/plantation_hero_bg.png');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    color: #fff;
    min-height: 85vh;
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
  }
  .hero-home::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg,
      rgba(10, 28, 14, 0.96) 0%,
      rgba(10, 28, 14, 0.82) 45%,
      rgba(10, 28, 14, 0.35) 75%,
      rgba(10, 28, 14, 0.15) 100%
    );
    z-index: 1;
  }
  .hero-home::after {
    content: '';
    position: absolute;
    inset: 0;
    background: 
      radial-gradient(circle at 15% 30%, rgba(140, 235, 127, 0.15) 0%, transparent 50%),
      radial-gradient(circle at 85% 70%, rgba(47, 143, 70, 0.15) 0%, transparent 60%);
    pointer-events: none;
    opacity: 0.8;
    z-index: 2;
  }
  .hero-home .container {
    z-index: 3;
    position: relative;
  }

  /* Leader Image styling on right column */
  .hero-image-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    z-index: 5;
  }
  .hero-leader-img {
    width: 100%;
    max-width: 320px;
    height: auto;
    border-radius: 20px;
    border: 2px solid rgba(255, 255, 255, 0.15);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4), 0 0 0 4px rgba(47, 143, 70, 0.25);
    object-fit: cover;
    display: block;
    margin: 0 auto 24px;
    transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
  }
  .hero-leader-img:hover {
    transform: scale(1.02) translateY(-2px);
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5), 0 0 0 6px rgba(140, 235, 127, 0.3);
    border-color: rgba(255, 255, 255, 0.35);
  }

  /* Pimpinan Caption Pill */
  .hero-pimpinan-caption {
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 18px;
    padding: 18px 22px;
    width: 100%;
    max-width: 320px;
    margin: 0 auto;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    position: relative;
    z-index: 10;
    animation: riseIn 0.8s 0.3s ease both;
  }
  .hero-pimpinan-caption::before {
    content: '';
    position: absolute;
    top: 0; left: 0;
    width: 3px;
    height: 100%;
    background: linear-gradient(to bottom, #8beb7f, #2f8f46);
    border-radius: 3px 0 0 3px;
  }
  .hpc-title {
    font-size: 0.65rem;
    font-weight: 800;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: rgba(255, 255, 255, 0.45);
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .hpc-title i {
    color: #f0a300;
  }
  .hpc-leader {
    margin-bottom: 10px;
  }
  .hpc-leader:last-child {
    margin-bottom: 0;
  }
  .hpc-name {
    font-size: 0.88rem;
    font-weight: 700;
    color: #fff;
    margin: 0;
    line-height: 1.3;
  }
  .hpc-role {
    font-size: 0.65rem;
    color: rgba(255, 255, 255, 0.50);
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 0.05em;
  }
  .hero-pimpinan-caption .hpc-leader.is-gov .hpc-role {
    color: rgba(240, 163, 0, 0.8);
  }

  @media (max-width: 991px) {
    .hero-grid {
      grid-template-columns: 1fr;
      text-align: center;
    }
    .hero-home {
      padding-top: 110px;
      padding-bottom: 70px;
      background-attachment: scroll;
    }
    .hero-home::before {
      background: linear-gradient(180deg,
        rgba(10, 28, 14, 0.95) 0%,
        rgba(10, 28, 14, 0.75) 100%
      );
    }
    .hero-leader-img {
      max-width: 280px;
    }
  }

  /* === NEW Visi Misi Section Styles === */
  .visi-misi-section {
    background: #fff;
    position: relative;
    padding: 80px 0;
  }
  .visi-misi-grid {
    display: grid;
    grid-template-columns: 1fr 1.1fr;
    gap: 50px;
    align-items: center;
  }
  .visi-card-new {
    background: linear-gradient(135deg, #f0f9ed 0%, #e3f2df 100%);
    border: 1px solid rgba(47, 143, 70, 0.1);
    border-radius: 24px;
    padding: 40px;
    box-shadow: 0 10px 30px rgba(31, 95, 47, 0.05);
  }
  .visi-quote {
    font-family: 'Cormorant Garamond', serif;
    font-size: 1.55rem;
    font-style: italic;
    color: #1a3a26;
    line-height: 1.5;
    margin: 15px 0 0;
    position: relative;
    padding-left: 20px;
    border-left: 4px solid #2f8f46;
  }
  .misi-card-new h2 {
    color: #111;
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 25px;
  }
  .misi-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: grid;
    gap: 20px;
  }
  .misi-list li {
    display: flex;
    gap: 18px;
    align-items: flex-start;
  }
  .misi-num {
    font-size: 0.9rem;
    font-weight: 800;
    color: #2f8f46;
    background: rgba(47, 143, 70, 0.1);
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .misi-text strong {
    font-size: 0.98rem;
    color: #1a3a26;
    display: block;
    margin-bottom: 2px;
  }
  .misi-text p {
    font-size: 0.88rem;
    color: #555;
    margin: 0;
    line-height: 1.4;
  }

  @media (max-width: 768px) {
    .visi-misi-grid {
      grid-template-columns: 1fr;
      gap: 30px;
    }
    .visi-card-new {
      padding: 30px 20px;
    }
  }
</style>

<!-- Ticker Bar -->
<div class="ticker-wrapper">
  <div class="ticker-bar">
    <div class="ticker-track" id="ticker-track">
      <?php if (!empty($latestNews)): ?>
        <?php foreach ($latestNews as $item): ?>
          <a href="berita-detail.php?id=<?php echo intval($item['id']); ?>" class="ticker-item" style="color:#fff;text-decoration:none;">
            <?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>
          </a>
        <?php endforeach; ?>
        <?php foreach ($latestNews as $item): ?>
          <a href="berita-detail.php?id=<?php echo intval($item['id']); ?>" class="ticker-item" style="color:#fff;text-decoration:none;">
            <?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <span class="ticker-item">Selamat datang di portal resmi Dinas Perkebunan Daerah Provinsi Sulawesi Utara</span>
        <span class="ticker-item">Layanan informasi terbuka untuk masyarakat Sulawesi Utara</span>
        <span class="ticker-item">Selamat datang di portal resmi Dinas Perkebunan Daerah Provinsi Sulawesi Utara</span>
        <span class="ticker-item">Layanan informasi terbuka untuk masyarakat Sulawesi Utara</span>
      <?php endif; ?>
    </div>
  </div>
</div>

<main>
  <!-- Hero Section -->
  <section class="hero hero-home">
    <div class="container hero-grid">
      <div class="hero-copy reveal">
        <p class="eyebrow"><i class="fas fa-shield-halved"></i> Pemerintah Provinsi Sulawesi Utara</p>
        <h1>Dinas Perkebunan Daerah</h1>
        <p>
          Selamat datang di portal resmi Dinas Perkebunan Daerah Provinsi Sulawesi Utara — mengawal program strategis, memperkuat sektor perkebunan, dan memaksimalkan potensi komoditas di <strong>Bumi Nyiur Melambai</strong>.
        </p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="profil.php">
            <i class="fas fa-building"></i> Lihat Profil
          </a>
          <a class="btn btn-soft" href="statistik.php" style="background: rgba(255, 255, 255, 0.08); border-color: rgba(255, 255, 255, 0.4); color: #fff;">
            <i class="fas fa-chart-bar"></i> Statistik
          </a>
          <a class="btn btn-soft" href="kontak.php" style="background: rgba(255, 255, 255, 0.08); border-color: rgba(255, 255, 255, 0.4); color: #fff;">
            <i class="fas fa-phone-alt"></i> Hubungi Kami
          </a>
        </div>
      </div>

      <div class="hero-image-wrapper reveal reveal-delay-2">
        <img src="assets/pimpinan.png" alt="Mayjen TNI (Purn.) Yulius Selvanus, S.E." class="hero-leader-img">
        <div class="hero-pimpinan-caption">
          <div class="hpc-title">
            <i class="fas fa-star"></i> Pimpinan Daerah
          </div>
          <div class="hpc-leader is-gov">
            <p class="hpc-name">Mayjen TNI (Purn.) Yulius Selvanus, S.E.</p>
            <span class="hpc-role">Gubernur Sulawesi Utara</span>
          </div>
          <div class="hpc-leader">
            <p class="hpc-name">Dr. J. Victor Mailangkay, S.H., M.H.</p>
            <span class="hpc-role">Wakil Gubernur Sulawesi Utara</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Home Stats -->
  <section class="home-stats">
    <div class="container">
      <div class="stat-grid">
        <div class="stat-box reveal">
          <span class="stat-icon">👨‍🌾</span>
          <strong class="counter" data-target="37">0</strong>
          <span>Kelompok Tani Binaan</span>
        </div>
        <div class="stat-box reveal reveal-delay-1">
          <span class="stat-icon">🌿</span>
          <strong class="counter" data-target="9">0</strong>
          <span>Komoditas Unggulan</span>
        </div>
        <div class="stat-box reveal reveal-delay-2">
          <span class="stat-icon">🗺️</span>
          <strong class="counter" data-target="9">0</strong>
          <span>Kab/Kota Jangkauan</span>
        </div>
        <div class="stat-box reveal reveal-delay-3">
          <span class="stat-icon">📋</span>
          <strong class="counter" data-target="24">0</strong>
          <span>Program Kolaborasi</span>
        </div>
      </div>
    </div>
  </section>

  <!-- Visi & Misi Section -->
  <section class="section visi-misi-section" id="visi-misi">
    <div class="container">
      <div class="visi-misi-grid">
        <div class="visi-card-new reveal">
          <p class="eyebrow"><i class="fas fa-eye"></i> Visi Kami</p>
          <h2 style="color: #111; font-weight: 700; margin-bottom: 15px;">Visi Instansi</h2>
          <blockquote class="visi-quote">
            "Menuju Sulawesi Utara maju, sejahtera, dan berkelanjutan melalui sektor perkebunan yang kompetitif dan ramah lingkungan."
          </blockquote>
        </div>
        
        <div class="misi-card-new reveal reveal-delay-1">
          <p class="eyebrow"><i class="fas fa-bullseye"></i> Fokus Layanan</p>
          <h2>Arah Kebijakan & Misi</h2>
          <ul class="misi-list">
            <li>
              <div class="misi-num">01</div>
              <div class="misi-text">
                <strong>Pembinaan Komoditas Rakyat</strong>
                <p>Pembinaan komoditas unggulan perkebunan rakyat se-Sulawesi Utara.</p>
              </div>
            </li>
            <li>
              <div class="misi-num">02</div>
              <div class="misi-text">
                <strong>Peningkatan Nilai Tambah</strong>
                <p>Peningkatan nilai tambah dan daya saing hasil olahan perkebunan daerah.</p>
              </div>
            </li>
            <li>
              <div class="misi-num">03</div>
              <div class="misi-text">
                <strong>Sistem Informasi Geografis (SIG)</strong>
                <p>Penguatan data, informasi spasial sebaran lahan, dan tata kelola modern.</p>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <!-- Fitur Utama -->
  <section class="section" id="ringkasan">
    <div class="container">
      <div class="section-head">
        <div>
          <p class="eyebrow"><i class="fas fa-th-large"></i> Layanan</p>
          <h2>Fitur Utama Disbunda</h2>
        </div>
      </div>
      <p class="section-intro">
        Akses semua layanan dan informasi Dinas Perkebunan Sulawesi Utara dengan mudah dan cepat.
      </p>
      <div class="quick-grid">
        <article class="quick-card reveal">
          <div class="card-icon">🏛️</div>
          <h3>Profil Instansi</h3>
          <p>Visi, misi, struktur organisasi, dan arah kebijakan pembangunan perkebunan daerah.</p>
          <a href="profil.php">Buka halaman <i class="fas fa-arrow-right"></i></a>
        </article>
        <article class="quick-card reveal reveal-delay-1">
          <div class="card-icon">📰</div>
          <h3>Berita Terkini</h3>
          <p>Publikasi kegiatan, agenda lapangan, dan update program prioritas perkebunan Sulut.</p>
          <a href="berita.php">Buka halaman <i class="fas fa-arrow-right"></i></a>
        </article>
        <article class="quick-card reveal reveal-delay-2">
          <div class="card-icon">📊</div>
          <h3>Statistik Perkebunan</h3>
          <p>Data visualisasi produksi, luas lahan, dan komoditas perkebunan se-Sulawesi Utara.</p>
          <a href="statistik.php">Buka halaman <i class="fas fa-arrow-right"></i></a>
        </article>
        <article class="quick-card reveal reveal-delay-3">
          <div class="card-icon">🗺️</div>
          <h3>Peta Perkebunan</h3>
          <p>Sistem informasi geografis (SIG) sebaran lahan perkebunan di seluruh Sulawesi Utara.</p>
          <a href="peta-publik.php">Buka halaman <i class="fas fa-arrow-right"></i></a>
        </article>
        <article class="quick-card reveal">
          <div class="card-icon">🖼️</div>
          <h3>Galeri Kegiatan</h3>
          <p>Dokumentasi visual kegiatan dinas dan kolaborasi bersama masyarakat petani.</p>
          <a href="galeri.php">Buka halaman <i class="fas fa-arrow-right"></i></a>
        </article>
        <article class="quick-card reveal reveal-delay-1">
          <div class="card-icon">📅</div>
          <h3>Agenda Kegiatan</h3>
          <p>Jadwal sosialisasi, pelatihan, dan kunjungan lapangan yang akan dilaksanakan.</p>
          <a href="agenda.php">Buka halaman <i class="fas fa-arrow-right"></i></a>
        </article>
        <article class="quick-card reveal reveal-delay-2">
          <div class="card-icon">📣</div>
          <h3>Layanan Pengaduan</h3>
          <p>Sampaikan pertanyaan, keluhan, atau saran kepada tim Dinas Perkebunan Sulut.</p>
          <a href="pengaduan.php">Buka halaman <i class="fas fa-arrow-right"></i></a>
        </article>
        <article class="quick-card reveal reveal-delay-3">
          <div class="card-icon">📞</div>
          <h3>Kanal Kontak</h3>
          <p>Informasi kontak, lokasi kantor, dan formulir pesan langsung kepada dinas.</p>
          <a href="kontak.php">Buka halaman <i class="fas fa-arrow-right"></i></a>
        </article>
      </div>
    </div>
  </section>

  <!-- Berita Terkini -->
  <section class="section section-alt" id="publikasi">
    <div class="container">
      <div class="section-head">
        <div>
          <p class="eyebrow"><i class="fas fa-newspaper"></i> Publikasi</p>
          <h2>Berita dan Informasi Pilihan</h2>
        </div>
        <a class="more-link" href="berita.php">Selengkapnya <i class="fas fa-arrow-right"></i></a>
      </div>
      <p class="section-intro">
        Kunjungi informasi terbaru seputar kegiatan Disbunda Sulut, mulai dari pembinaan
        petani hingga penguatan komoditas unggulan daerah.
      </p>

      <div class="carousel" data-carousel="berita">
        <button class="carousel-control prev" aria-label="Geser ke kiri">&#10094;</button>
        <div class="carousel-track">
          <?php if (!empty($latestNews)): ?>
            <?php foreach ($latestNews as $item): ?>
              <article class="news-card">
                <?php
                  $thumbImage = null;
                  if (!empty($item['images']) && is_array($item['images']) && count($item['images']) > 0) {
                    $thumbImage = $item['images'][0];
                  } elseif (!empty($item['image'])) {
                    $thumbImage = $item['image'];
                  }
                ?>
                <?php if (!empty($thumbImage)): ?>
                  <div class="news-thumb" style="background: url('assets/berita/<?php echo htmlspecialchars($thumbImage, ENT_QUOTES, 'UTF-8'); ?>') center/cover no-repeat;"></div>
                <?php else: ?>
                  <div class="news-thumb thumb-a"></div>
                <?php endif; ?>
                <div class="news-body">
                  <p class="meta">
                    <i class="fas fa-calendar-alt" style="margin-right:4px;"></i>
                    <?php
                      if (isset($item['date']) && !empty(trim($item['date'])) && $item['date'] !== '0000-00-00') {
                        echo htmlspecialchars(trim($item['date']), ENT_QUOTES, 'UTF-8');
                      } else {
                        echo date('d M Y');
                      }
                    ?> · <?php echo htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'); ?>
                  </p>
                  <h3><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                  <a href="berita-detail.php?id=<?php echo intval($item['id']); ?>">
                    Baca detail <i class="fas fa-arrow-right"></i>
                  </a>
                </div>
              </article>
            <?php endforeach; ?>
          <?php else: ?>
            <article class="news-card">
              <div class="news-thumb thumb-a"></div>
              <div class="news-body">
                <p class="meta">Informasi</p>
                <h3>Berita akan tampil di sini</h3>
                <a href="berita.php">Lihat semua berita <i class="fas fa-arrow-right"></i></a>
              </div>
            </article>
          <?php endif; ?>
        </div>
        <button class="carousel-control next" aria-label="Geser ke kanan">&#10095;</button>
      </div>
    </div>
  </section>

  <!-- CTA Section -->
  <section class="cta-section">
    <div class="container">
      <p class="eyebrow" style="color:rgba(255,255,255,0.6);justify-content:center;">
        <i class="fas fa-leaf"></i> Bersama Kita Membangun
      </p>
      <h2>Layanan Perkebunan untuk Masyarakat Sulawesi Utara</h2>
      <p>
        Dinas Perkebunan Provinsi Sulawesi Utara hadir untuk melayani petani, pengusaha perkebunan,
        dan masyarakat luas dalam pengembangan sektor perkebunan yang berkelanjutan.
      </p>
      <div class="cta-actions">
        <a class="btn btn-primary" href="pengaduan.php" style="font-size:1rem;padding:14px 32px;">
          <i class="fas fa-bullhorn"></i> Sampaikan Pengaduan
        </a>
        <a class="btn btn-soft" href="kontak.php" style="background: rgba(255, 255, 255, 0.08); border-color: rgba(255, 255, 255, 0.3); color: #fff; font-size: 1rem; padding: 14px 32px;">
          <i class="fas fa-phone-alt"></i> Hubungi Kami
        </a>
        <a class="btn btn-soft" href="statistik.php" style="background: rgba(255, 255, 255, 0.08); border-color: rgba(255, 255, 255, 0.3); color: #fff; font-size: 1rem; padding: 14px 32px;">
          <i class="fas fa-chart-bar"></i> Lihat Statistik
        </a>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
