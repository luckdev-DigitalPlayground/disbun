<?php
require_once __DIR__ . '/includes/config.php';

$pageTitle = 'Disbunda Sulut - Berita';
$activePage = 'berita';

$db = USE_MYSQL ? 'DatabaseMySQL' : 'Database';
$allNewsItems = $db::getAllNews();
$allNewsItems = is_array($allNewsItems) ? $allNewsItems : [];

$searchQuery = trim((string)($_GET['q'] ?? ''));
$selectedCategory = trim((string)($_GET['category'] ?? ''));

usort($allNewsItems, function($a, $b) {
    $dateA = strtotime((string)($a['date'] ?? '')) ?: 0;
    $dateB = strtotime((string)($b['date'] ?? '')) ?: 0;
    return $dateB <=> $dateA;
});

// Get all categories before filtering
$allCategories = [];
$db2 = USE_MYSQL ? 'DatabaseMySQL' : 'Database';
$allForCats = $db2::getAllNews();
$allForCats = is_array($allForCats) ? $allForCats : [];
foreach ($allForCats as $item) {
    $cat = trim((string)($item['category'] ?? ''));
    if ($cat !== '' && !in_array($cat, $allCategories, true)) {
        $allCategories[] = $cat;
    }
}

if ($searchQuery !== '') {
    $searchQueryLower = strtolower($searchQuery);
    $allNewsItems = array_values(array_filter($allNewsItems, function($item) use ($searchQueryLower) {
        return strpos(strtolower((string)($item['title'] ?? '')), $searchQueryLower) !== false
            || strpos(strtolower((string)($item['content'] ?? '')), $searchQueryLower) !== false
            || strpos(strtolower((string)($item['category'] ?? '')), $searchQueryLower) !== false;
    }));
}

if ($selectedCategory !== '') {
    $allNewsItems = array_values(array_filter($allNewsItems, function($item) use ($selectedCategory) {
        return (string)($item['category'] ?? '') === $selectedCategory;
    }));
}

$itemsPerPage = 9;
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$totalItems = count($allNewsItems);
$totalPages = $totalItems > 0 ? (int)ceil($totalItems / $itemsPerPage) : 1;
$offset = ($currentPage - 1) * $itemsPerPage;
$newsItems = array_slice($allNewsItems, $offset, $itemsPerPage);

require __DIR__ . '/includes/header.php';
?>

<style>
  .berita-hero::before {
    content: '';
    position: absolute; inset: 0;
    background:
      radial-gradient(circle at 20% 50%, rgba(79,195,98,0.15) 0%, transparent 50%),
      radial-gradient(circle at 80% 80%, rgba(47,143,70,0.1) 0%, transparent 50%);
    pointer-events: none; z-index: 1;
  }

  .berita-section { background: linear-gradient(180deg, #f0f9ed 0%, #f7fbf4 100%); }

  /* Search bar styling */
  .search-bar-form {
    display: flex;
    gap: 10px;
    margin-bottom: 18px;
    flex-wrap: wrap;
  }

  .search-bar-form input[type="search"] {
    flex: 1;
    min-width: 240px;
    padding: 12px 18px;
    border: 1.5px solid var(--line);
    border-radius: 10px;
    font: inherit;
    font-size: 0.95rem;
    background: #fff;
    transition: var(--transition);
  }

  .search-bar-form input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(47,143,70,0.1);
  }

  .search-bar-form button {
    padding: 12px 20px;
    background: linear-gradient(135deg, #2f8f46, #1f5f2f);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-weight: 700;
    cursor: pointer;
    transition: var(--transition-bounce);
    display: flex; align-items: center; gap: 6px;
    font-family: inherit;
  }

  .search-bar-form button:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(31,95,47,0.3); }

  .search-bar-form a {
    padding: 12px 16px;
    background: #fff;
    border: 1.5px solid var(--line);
    border-radius: 10px;
    color: var(--muted);
    font-weight: 600;
    display: flex; align-items: center; gap: 6px;
    transition: var(--transition);
  }

  .search-bar-form a:hover { border-color: var(--primary); color: var(--primary); }

  /* Berita Grid */
  .berita-grid-layout {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
    margin-bottom: 48px;
  }

  @media (max-width: 1024px) { .berita-grid-layout { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 640px)  { .berita-grid-layout { grid-template-columns: 1fr; gap: 16px; } }

  .berita-card {
    background: rgba(255,255,255,0.95);
    border: 1px solid #dce9d7;
    transition: var(--transition-bounce);
  }

  .berita-card:hover {
    box-shadow: 0 16px 40px rgba(31,95,47,0.15);
    transform: translateY(-6px);
    border-color: #2f8f46;
  }

  /* Featured card */
  .berita-card.featured {
    grid-column: 1 / -1;
    display: grid;
    grid-template-columns: 1fr 1fr;
    grid-template-rows: auto;
    align-items: stretch;
  }

  .berita-card.featured .berita-thumb {
    height: 100%;
    min-height: 280px;
  }

  .berita-card.featured h3 { font-size: 1.6rem; }

  @media (max-width: 768px) {
    .berita-card.featured { grid-template-columns: 1fr; grid-column: 1; }
    .berita-card.featured .berita-thumb { height: 240px; min-height: unset; }
  }

  .read-time { font-size: 0.78rem; color: var(--muted-light); display: flex; align-items: center; gap: 4px; }

  /* Empty state */
  .empty-state {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 16px;
    border: 1px solid var(--line);
  }

  .empty-state .empty-icon { font-size: 3rem; margin-bottom: 16px; }
  .empty-state h3 { color: var(--ink); margin-bottom: 8px; }
  .empty-state p { color: var(--muted); font-size: 0.93rem; }
</style>

<main>
  <section class="page-hero berita-hero" style="background: linear-gradient(135deg, #0f2818 0%, #1a3a26 25%, #0d2817 50%, #1f4a33 75%, #0f2818 100%); background-attachment: fixed; color: #fff; padding: 80px 0 60px; position: relative; overflow: hidden;">
    <div class="container" style="position:relative;z-index:2;">
      <p class="breadcrumb" style="color:rgba(255,255,255,0.6);">
        <a href="index.php" style="color:rgba(255,255,255,0.6);">Beranda</a>
        <i class="fas fa-chevron-right" style="font-size:0.65rem;"></i> Berita
      </p>
      <h1>
        <i class="fas fa-newspaper" style="margin-right:12px;"></i>Berita dan Informasi Terkini
      </h1>
      <p>
        Informasi kegiatan terbaru Dinas Perkebunan Daerah Provinsi Sulawesi Utara untuk
        masyarakat, kelompok tani, dan mitra kerja kami.
      </p>
    </div>
  </section>

  <section class="section berita-section">
    <div class="container">
      <div class="section-head">
        <div>
          <p class="eyebrow"><i class="fas fa-filter"></i> Filter &amp; Cari</p>
          <h2>Berita Terbaru</h2>
        </div>
        <?php if ($totalItems > 0): ?>
          <span style="color:var(--muted);font-size:0.9rem;font-weight:600;">
            <?php echo $totalItems; ?> artikel ditemukan
          </span>
        <?php endif; ?>
      </div>

      <!-- Search Form -->
      <form class="search-bar-form" method="get" action="berita.php">
        <input type="search" name="q"
          value="<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>"
          placeholder="🔍 Cari berita atau topik..."
        />
        <button type="submit"><i class="fas fa-search"></i> Cari</button>
        <?php if ($searchQuery !== '' || $selectedCategory !== ''): ?>
          <a href="berita.php"><i class="fas fa-times"></i> Reset</a>
        <?php endif; ?>
      </form>

      <!-- Category Filter Pills -->
      <?php if (!empty($allCategories)): ?>
        <div class="filter-pills" style="margin-bottom:28px;">
          <a href="berita.php<?php echo $searchQuery ? '?q=' . urlencode($searchQuery) : ''; ?>"
             class="filter-pill <?php echo $selectedCategory === '' ? 'active' : ''; ?>">
            Semua
          </a>
          <?php foreach ($allCategories as $cat): ?>
            <a href="berita.php?category=<?php echo urlencode($cat); ?><?php echo $searchQuery ? '&q=' . urlencode($searchQuery) : ''; ?>"
               class="filter-pill <?php echo $selectedCategory === $cat ? 'active' : ''; ?>">
              <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($totalItems === 0): ?>
        <div class="empty-state">
          <div class="empty-icon">🗞️</div>
          <h3>Tidak ada berita ditemukan</h3>
          <p>Coba kata kunci lain atau <a href="berita.php" style="color:var(--primary);font-weight:700;">hapus filter</a></p>
        </div>
      <?php else: ?>

        <div class="berita-grid-layout">
          <?php foreach ($newsItems as $index => $item): ?>
            <?php
              $thumbImage = null;
              if (!empty($item['images']) && is_array($item['images']) && count($item['images']) > 0) {
                $thumbImage = $item['images'][0];
              } elseif (!empty($item['image'])) {
                $thumbImage = $item['image'];
              }

              $thumbColors = ['thumb-1','thumb-2','thumb-3','thumb-4','thumb-5','thumb-6'];
              $thumbClass = $thumbColors[$index % count($thumbColors)];

              $excerpt = strip_tags($item['content'] ?? '');
              $wordCount = str_word_count($excerpt);
              $readMin = max(1, round($wordCount / 200));
              $excerpt = mb_substr($excerpt, 0, 130) . (mb_strlen($excerpt) > 130 ? '...' : '');

              $isFeatured = ($index === 0 && $offset === 0 && $searchQuery === '' && $selectedCategory === '');
            ?>
            <article class="berita-card<?php echo $isFeatured ? ' featured' : ''; ?> reveal">
              <div class="berita-thumb <?php echo $thumbClass; ?>"
                   <?php if (!empty($thumbImage)): ?>style="background-image: url('assets/berita/<?php echo htmlspecialchars($thumbImage, ENT_QUOTES, 'UTF-8'); ?>'); background-size:cover; background-position:center;"<?php endif; ?>>
                <span class="berita-badge badge-<?php echo strtolower(htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8')); ?>">
                  <?php echo htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'); ?>
                </span>
              </div>
              <div class="berita-content">
                <p class="berita-date">
                  <i class="fas fa-calendar-alt"></i>
                  <?php
                    if (isset($item['date']) && !empty(trim($item['date'])) && $item['date'] !== '0000-00-00') {
                      echo htmlspecialchars(trim($item['date']), ENT_QUOTES, 'UTF-8');
                    } else {
                      echo 'Tanggal tidak ditentukan';
                    }
                  ?>
                </p>
                <h3><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="berita-desc"><?php echo htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8'); ?></p>
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                  <a href="berita-detail.php?id=<?php echo intval($item['id']); ?>" class="berita-link">
                    Baca selengkapnya <i class="fas fa-arrow-right"></i>
                  </a>
                  <span class="read-time">
                    <i class="fas fa-clock"></i> <?php echo $readMin; ?> menit baca
                  </span>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
          <div class="pagination">
            <?php if ($currentPage > 1): ?>
              <a href="berita.php?page=1<?php echo $searchQuery ? '&q='.urlencode($searchQuery) : ''; ?><?php echo $selectedCategory ? '&category='.urlencode($selectedCategory) : ''; ?>" class="pag-btn">« Awal</a>
              <a href="berita.php?page=<?php echo $currentPage - 1; ?><?php echo $searchQuery ? '&q='.urlencode($searchQuery) : ''; ?><?php echo $selectedCategory ? '&category='.urlencode($selectedCategory) : ''; ?>" class="pag-btn">‹</a>
            <?php endif; ?>

            <?php
              $startPage = max(1, $currentPage - 2);
              $endPage = min($totalPages, $currentPage + 2);
              for ($page = $startPage; $page <= $endPage; $page++):
            ?>
              <a href="berita.php?page=<?php echo $page; ?><?php echo $searchQuery ? '&q='.urlencode($searchQuery) : ''; ?><?php echo $selectedCategory ? '&category='.urlencode($selectedCategory) : ''; ?>"
                 class="pag-btn <?php echo $page === $currentPage ? 'active' : ''; ?>">
                <?php echo $page; ?>
              </a>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
              <a href="berita.php?page=<?php echo $currentPage + 1; ?><?php echo $searchQuery ? '&q='.urlencode($searchQuery) : ''; ?><?php echo $selectedCategory ? '&category='.urlencode($selectedCategory) : ''; ?>" class="pag-btn">›</a>
              <a href="berita.php?page=<?php echo $totalPages; ?><?php echo $searchQuery ? '&q='.urlencode($searchQuery) : ''; ?><?php echo $selectedCategory ? '&category='.urlencode($selectedCategory) : ''; ?>" class="pag-btn">Akhir »</a>
            <?php endif; ?>
          </div>
          <p class="pag-info">
            Menampilkan <?php echo $offset + 1; ?>–<?php echo min($offset + $itemsPerPage, $totalItems); ?> dari <?php echo $totalItems; ?> berita
          </p>
        <?php endif; ?>

      <?php endif; ?>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
