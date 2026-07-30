<?php
require __DIR__ . '/includes/config.php';
$pageTitle = 'Disbunda Sulut - Galeri';
$activePage = 'galeri';

$galleryItems = [];
if (USE_MYSQL) {
    $galleryItems = DatabaseMySQL::getAllGallery();
}

require __DIR__ . '/includes/header.php';
?>

<style>
  .galeri-section { background: linear-gradient(180deg, #f0f9ed 0%, #f7fbf4 100%); }

  /* Masonry Gallery Grid */
  .gallery-masonry {
    columns: 3;
    column-gap: 20px;
    margin-bottom: 48px;
  }

  @media (max-width: 1024px) { .gallery-masonry { columns: 2; } }
  @media (max-width: 640px)  { .gallery-masonry { columns: 1; } }

  .gallery-masonry .gallery-card {
    break-inside: avoid;
    margin-bottom: 20px;
    display: block;
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid var(--line);
    box-shadow: var(--shadow-sm);
    transition: var(--transition-bounce);
    cursor: pointer;
    background: #fff;
  }

  .gallery-masonry .gallery-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 40px rgba(31,95,47,0.18);
    border-color: var(--primary);
  }

  .gallery-masonry .gallery-thumb {
    position: relative;
    overflow: hidden;
    width: 100%;
    height: 200px;
    background: linear-gradient(145deg, #7dcf66, #2f8f46);
  }

  .gallery-masonry .gallery-thumb img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
    display: block;
  }

  .gallery-masonry .gallery-card:hover .gallery-thumb img { transform: scale(1.08); }

  .gallery-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, transparent 30%, rgba(15,40,24,0.88) 100%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 18px;
    opacity: 0;
    transition: opacity 0.4s ease;
  }

  .gallery-masonry .gallery-card:hover .gallery-overlay { opacity: 1; }

  .gallery-overlay h3 { color: #fff; font-size: 0.95rem; margin-bottom: 3px; font-weight: 600; line-height: 1.3; }
  .gallery-overlay p  { color: rgba(255,255,255,0.75); font-size: 0.78rem; }

  .gallery-expand-btn {
    position: absolute;
    top: 12px; right: 12px;
    width: 34px; height: 34px;
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 50%;
    display: grid;
    place-items: center;
    color: #fff;
    font-size: 0.85rem;
    transition: var(--transition-bounce);
    cursor: pointer;
  }

  .gallery-expand-btn:hover { background: rgba(255,255,255,0.35); transform: scale(1.12); }

  .gallery-card .gallery-body { padding: 16px; }
  .gallery-card .gallery-body h3 { color: var(--ink); font-size: 0.95rem; margin-bottom: 4px; line-height: 1.3; }
  .gallery-card .gallery-body p  { color: var(--muted); font-size: 0.83rem; line-height: 1.5; }
  .gallery-card .gallery-body .meta { font-size: 0.78rem; color: var(--muted-light); margin-bottom: 4px; }

  /* Category filter row */
  .gallery-cats {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 28px;
  }

  /* Empty state */
  .empty-state { text-align: center; padding: 60px 20px; background: #fff; border-radius: 16px; border: 1px solid var(--line); }
  .empty-state .empty-icon { font-size: 3.5rem; margin-bottom: 16px; }
  .empty-state h3 { margin-bottom: 8px; }
  .empty-state p  { color: var(--muted); font-size: 0.93rem; }

  /* Gradient placeholders */
  .gthumb-1 { background: linear-gradient(145deg, #7dcf66, #2f8f46) !important; }
  .gthumb-2 { background: linear-gradient(145deg, #95c46a, #568f2f) !important; }
  .gthumb-3 { background: linear-gradient(145deg, #7ea56b, #347154) !important; }
  .gthumb-4 { background: linear-gradient(145deg, #f0bf4e, #d9871f) !important; }
  .gthumb-5 { background: linear-gradient(145deg, #7fbe90, #2b8a61) !important; }
  .gthumb-6 { background: linear-gradient(145deg, #d4b26e, #9f7332) !important; }
</style>

<main>
  <section class="page-hero" style="background: linear-gradient(135deg, #0f2818 0%, #1a3a26 25%, #0d2817 50%, #1f4a33 75%, #0f2818 100%); background-attachment:fixed; padding: 80px 0 60px; position:relative; overflow:hidden;">
    <div class="container" style="position:relative;z-index:2;">
      <p class="breadcrumb" style="color:rgba(255,255,255,0.6);">
        <a href="index.php" style="color:rgba(255,255,255,0.6);">Beranda</a>
        <i class="fas fa-chevron-right" style="font-size:0.65rem;"></i> Galeri
      </p>
      <h1 style="background:linear-gradient(135deg,#fff,#d4f5d4);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
        <i class="fas fa-images" style="margin-right:12px;"></i>Galeri Kegiatan &amp; Dokumentasi
      </h1>
      <p style="color:rgba(255,255,255,0.85);">
        Dokumentasi kegiatan Disbunda Sulut pada pembinaan teknis, pendampingan lapangan,
        hingga forum koordinasi lintas sektor perkebunan Sulawesi Utara.
      </p>
    </div>
  </section>

  <section class="section galeri-section">
    <div class="container">
      <div class="section-head" style="margin-bottom:18px;">
        <div>
          <p class="eyebrow"><i class="fas fa-photo-video"></i> Dokumentasi</p>
          <h2>Galeri Foto</h2>
        </div>
        <?php if (!empty($galleryItems)): ?>
          <span style="color:var(--muted);font-size:0.9rem;font-weight:600;">
            <?php echo count($galleryItems); ?> foto tersedia
          </span>
        <?php endif; ?>
      </div>

      <?php if (empty($galleryItems)): ?>
        <div class="empty-state">
          <div class="empty-icon">🖼️</div>
          <h3>Belum ada foto di galeri</h3>
          <p>Foto kegiatan akan ditampilkan di sini setelah diunggah oleh admin.</p>
        </div>
      <?php else: ?>
        <!-- Gallery Masonry Grid -->
        <div class="gallery-masonry" id="gallery-grid">
          <?php
            $colors = ['gthumb-1','gthumb-2','gthumb-3','gthumb-4','gthumb-5','gthumb-6'];
            foreach ($galleryItems as $idx => $item):
              $colorClass = $colors[$idx % count($colors)];
              $hasFoto = !empty($item['foto']);
              $judul = htmlspecialchars($item['judul'] ?? '', ENT_QUOTES, 'UTF-8');
              $deskripsi = htmlspecialchars($item['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8');
              $tanggal = isset($item['tanggal']) ? date('d M Y', strtotime($item['tanggal'])) : '';
              $imgSrc = $hasFoto ? './assets/berita/' . htmlspecialchars($item['foto'], ENT_QUOTES, 'UTF-8') : '';
          ?>
            <article
              class="gallery-card"
              data-src="<?php echo $imgSrc; ?>"
              data-caption="<?php echo $judul; ?> — <?php echo $tanggal; ?>"
              onclick="openLightbox(this)"
              tabindex="0"
              role="button"
              aria-label="Lihat foto <?php echo $judul; ?>"
            >
              <div class="gallery-thumb <?php echo $colorClass; ?>">
                <?php if ($hasFoto): ?>
                  <img
                    src="<?php echo $imgSrc; ?>"
                    alt="<?php echo $judul; ?>"
                    loading="lazy"
                  />
                <?php endif; ?>
                <div class="gallery-overlay">
                  <span class="gallery-expand-btn" aria-hidden="true"><i class="fas fa-expand-alt"></i></span>
                  <h3><?php echo $judul; ?></h3>
                  <p><?php echo $tanggal; ?></p>
                </div>
              </div>
              <div class="gallery-body">
                <?php if ($tanggal): ?>
                  <p class="meta"><i class="fas fa-calendar-alt" style="margin-right:4px;"></i><?php echo $tanggal; ?></p>
                <?php endif; ?>
                <h3><?php echo $judul; ?></h3>
                <?php if ($deskripsi): ?>
                  <p><?php echo $deskripsi; ?></p>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<script>
// Gallery lightbox integration
const galleryItems = document.querySelectorAll('#gallery-grid .gallery-card[data-src]');
const galleryImages = [];

galleryItems.forEach((card, i) => {
  const src = card.dataset.src;
  const cap = card.dataset.caption;
  if (src) galleryImages.push({ src, caption: cap, index: i });
  card.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openLightbox(card); }
  });
});

function openLightbox(card) {
  const src = card.dataset.src;
  if (!src) return;
  const idx = galleryImages.findIndex(g => g.src === src);
  window._lbImages = galleryImages;
  window._lbIdx = idx >= 0 ? idx : 0;
  const lb = document.getElementById('lightbox');
  document.getElementById('lb-img').src = galleryImages[window._lbIdx]?.src || src;
  document.getElementById('lb-caption').textContent = card.dataset.caption || '';
  lb.classList.add('open');
  document.body.style.overflow = 'hidden';
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
