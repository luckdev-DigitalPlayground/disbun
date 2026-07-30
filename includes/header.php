<?php
if (!session_id()) {
    require __DIR__ . '/config.php';
}

if (!isset($pageTitle)) {
    $pageTitle = 'Disbunda Sulut';
}

if (!isset($activePage)) {
    $activePage = '';
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="Portal resmi Dinas Perkebunan Daerah Provinsi Sulawesi Utara — informasi layanan, statistik komoditas, berita, dan program prioritas perkebunan." />
    <meta name="keywords" content="Disbunda Sulut, Dinas Perkebunan Sulawesi Utara, komoditas perkebunan, kelapa, cengkeh, kakao, Sulut" />
    <meta name="author" content="Dinas Perkebunan Daerah Provinsi Sulawesi Utara" />
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?>" />
    <meta property="og:description" content="Portal resmi Dinas Perkebunan Daerah Provinsi Sulawesi Utara" />
    <meta property="og:type" content="website" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="style.css" />
  </head>
  <body>
    <!-- Scroll Progress Bar -->
    <div id="scroll-progress"></div>

    <!-- Back to Top -->
    <button id="back-to-top" aria-label="Kembali ke atas">
      <i class="fas fa-chevron-up"></i>
    </button>

    <!-- Lightbox Modal -->
    <div id="lightbox" role="dialog" aria-modal="true" aria-label="Pratinjau gambar">
      <button class="lightbox-nav lightbox-prev" id="lb-prev" aria-label="Gambar sebelumnya">&#10094;</button>
      <div class="lightbox-inner">
        <button class="lightbox-close" id="lb-close" aria-label="Tutup lightbox">&times;</button>
        <img id="lb-img" src="" alt="" />
        <p class="lightbox-caption" id="lb-caption"></p>
      </div>
      <button class="lightbox-nav lightbox-next" id="lb-next" aria-label="Gambar berikutnya">&#10095;</button>
    </div>

    <div class="ambient ambient-left" aria-hidden="true"></div>
    <div class="ambient ambient-right" aria-hidden="true"></div>

    <header class="site-header" id="site-header">
      <div class="container nav-wrap">
        <a class="brand" href="index.php" aria-label="Beranda Disbunda Sulut">
          <img class="brand-logo" src="get-logo.php" alt="Logo Disbunda" />
          <div class="brand-copy">
            <strong>DINAS PERKEBUNAN SULUT</strong>
            <span>Provinsi Sulawesi Utara</span>
          </div>
        </a>

        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" id="menu-toggle">
          <i class="fas fa-bars"></i> Menu
        </button>

        <nav class="main-nav" id="main-nav">
          <a class="<?php echo $activePage === 'home'      ? 'active' : ''; ?>" href="index.php"><i class="fas fa-home"></i> Beranda</a>
          <a class="<?php echo $activePage === 'profil'    ? 'active' : ''; ?>" href="profil.php"><i class="fas fa-building"></i> Profil</a>
          <a class="<?php echo $activePage === 'berita'    ? 'active' : ''; ?>" href="berita.php"><i class="fas fa-newspaper"></i> Berita</a>
          <a class="<?php echo $activePage === 'peta'      ? 'active' : ''; ?>" href="peta-publik.php"><i class="fas fa-map-marked-alt"></i> Peta</a>
          <a class="<?php echo $activePage === 'statistik' ? 'active' : ''; ?>" href="statistik.php"><i class="fas fa-chart-bar"></i> Statistik</a>

          <a class="<?php echo $activePage === 'agenda'    ? 'active' : ''; ?>" href="agenda.php"><i class="fas fa-calendar-alt"></i> Agenda</a>
          <a class="<?php echo $activePage === 'galeri'    ? 'active' : ''; ?>" href="galeri.php"><i class="fas fa-images"></i> Galeri</a>
          <a class="<?php echo $activePage === 'pengaduan' ? 'active' : ''; ?>" href="pengaduan.php"><i class="fas fa-bullhorn"></i> Pengaduan</a>
          <a class="<?php echo $activePage === 'kontak'    ? 'active' : ''; ?>" href="kontak.php"><i class="fas fa-phone-alt"></i> Kontak</a>
        </nav>

        <div class="social-mini" aria-label="Aksi header">
          <!-- Search Toggle -->
          <button class="search-toggle-btn" id="search-toggle" aria-label="Buka pencarian" title="Cari">
            <i class="fas fa-search"></i>
          </button>
          <?php if (isLoggedIn()): ?>
            <?php
              $newComplaints = 0;
              if (class_exists('DatabaseMySQL')) {
                  try {
                      $newComplaints = DatabaseMySQL::countPengaduanBaru();
                  } catch (Exception $e) {
                      $newComplaints = 0;
                  }
              }
            ?>
            <a
              href="admin/dashboard.php"
              class="btn btn-primary"
              style="padding: 8px 16px; font-size: 0.88rem; position: relative;"
              title="Panel Admin"
            >
              <i class="fas fa-gauge"></i>
              <span>Admin</span>
              <?php if ($newComplaints > 0): ?>
                <span style="position: absolute; top: -5px; right: -5px; background: #e53935; color: #fff; font-size: 0.7rem; font-weight: 800; border-radius: 50%; width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
                  <?php echo $newComplaints; ?>
                </span>
              <?php endif; ?>
            </a>
          <?php else: ?>
            <a
              href="login.php"
              class="btn btn-primary"
              style="padding: 8px 16px; font-size: 0.88rem;"
              title="Login Admin"
            >
              <i class="fas fa-sign-in-alt"></i>
              <span>Login</span>
            </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Header Search Bar (collapsible) -->
      <div class="header-search" id="header-search">
        <div class="container">
          <form method="get" action="berita.php" role="search">
            <input
              type="search"
              name="q"
              id="header-search-input"
              placeholder="Cari berita, informasi, atau program..."
              aria-label="Kata kunci pencarian"
              autocomplete="off"
            />
            <button type="submit"><i class="fas fa-search"></i> Cari</button>
          </form>
        </div>
      </div>
    </header>
