<?php
require_once __DIR__ . '/includes/config.php';

$newsId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$db = USE_MYSQL ? 'DatabaseMySQL' : 'Database';
$news = $db::getNewsById($newsId);

if (!$news) {
    header('Location: berita.php');
    exit;
}

$pageTitle = 'Disbunda Sulut - ' . $news['title'];
$activePage = 'berita';

require __DIR__ . '/includes/header.php';
?>

<main>
  <section class="page-hero">
    <div class="container">
      <p class="breadcrumb">
        <a href="index.php">Beranda</a> / 
        <a href="berita.php">Berita</a> / 
        <span><?php echo htmlspecialchars(substr($news['title'], 0, 40) . (strlen($news['title']) > 40 ? '...' : ''), ENT_QUOTES, 'UTF-8'); ?></span>
      </p>
      <h1><?php echo htmlspecialchars($news['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div style="display: grid; grid-template-columns: 1fr 300px; gap: 30px;">
        <article class="berita-detail">
          <?php 
            // Tampilkan multiple images jika ada, atau fallback ke single image
            $imagesToDisplay = [];
            if (!empty($news['images']) && is_array($news['images'])) {
              $imagesToDisplay = $news['images'];
            } elseif (!empty($news['image'])) {
              $imagesToDisplay = [$news['image']];
            }
          ?>
          
          <?php if (!empty($imagesToDisplay)): ?>
            <figure style="margin-bottom: 20px;">
              <?php if (count($imagesToDisplay) === 1): ?>
                <!-- Single image display -->
                <img src="assets/berita/<?php echo htmlspecialchars($imagesToDisplay[0], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($news['title'], ENT_QUOTES, 'UTF-8'); ?>" style="width: 100%; border-radius: 12px;" />
              <?php else: ?>
                <!-- Multiple images carousel -->
                <div id="carouselContainer" style="position: relative; background: #f0f0f0; border-radius: 12px; overflow: hidden; touch-action: pan-y; user-select: none;">
                  <div id="newsCarousel" style="position: relative; width: 100%;">
                    <?php foreach ($imagesToDisplay as $index => $image): ?>
                      <img 
                        src="assets/berita/<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>" 
                        alt="<?php echo htmlspecialchars($news['title'], ENT_QUOTES, 'UTF-8'); ?> - Foto <?php echo $index + 1; ?>" 
                        class="carousel-image"
                        style="width: 100%; display: <?php echo $index === 0 ? 'block' : 'none'; ?>; border-radius: 12px; cursor: grab;" 
                        data-index="<?php echo $index; ?>"
                        draggable="false"
                      />
                    <?php endforeach; ?>
                  </div>
                  
                  <!-- Carousel Navigation -->
                  <div style="position: absolute; top: 50%; left: 0; right: 0; display: flex; justify-content: space-between; align-items: center; padding: 0 16px; pointer-events: none;">
                    <button onclick="previousImage()" style="pointer-events: auto; background: rgba(0,0,0,0.5); color: white; border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; font-size: 20px; display: flex; align-items: center; justify-content: center;">❮</button>
                    <button onclick="nextImage()" style="pointer-events: auto; background: rgba(0,0,0,0.5); color: white; border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; font-size: 20px; display: flex; align-items: center; justify-content: center;">❯</button>
                  </div>
                  
                  <!-- Carousel Indicators -->
                  <div style="position: absolute; bottom: 12px; left: 50%; transform: translateX(-50%); display: flex; gap: 8px;">
                    <?php foreach ($imagesToDisplay as $index => $image): ?>
                      <button 
                        onclick="goToImage(<?php echo $index; ?>)"
                        style="width: 10px; height: 10px; border-radius: 50%; border: none; cursor: pointer; background: <?php echo $index === 0 ? 'white' : 'rgba(255,255,255,0.5)'; ?>; transition: all 0.3s ease;"
                        class="carousel-indicator"
                        data-index="<?php echo $index; ?>"
                      ></button>
                    <?php endforeach; ?>
                  </div>
                </div>
                
                <p style="margin: 12px 0 0 0; font-size: 0.85rem; color: #999; text-align: center;">
                  Foto <span id="currentImageNum">1</span> dari <?php echo count($imagesToDisplay); ?>
                </p>
              <?php endif; ?>
            </figure>
          <?php endif; ?>

          <div class="berita-meta" style="display: flex; gap: 20px; margin-bottom: 20px; padding: 16px; background: #f5f5f5; border-radius: 8px;">
            <div>
              <p style="font-size: 0.85rem; color: #666; margin: 0;">📅 Tanggal Publikasi</p>
              <p style="margin: 0; font-weight: 600;">
                <?php 
                  // Check if date exists and is valid
                  if (isset($news['date']) && !empty(trim($news['date'])) && $news['date'] !== '0000-00-00' && $news['date'] !== '0000-00') {
                    echo htmlspecialchars(trim($news['date']), ENT_QUOTES, 'UTF-8');
                  } else {
                    echo htmlspecialchars(date('d M Y'), ENT_QUOTES, 'UTF-8');
                  }
                ?>
              </p>
            </div>
            <div>
              <p style="font-size: 0.85rem; color: #666; margin: 0;">🏷️ Kategori</p>
              <p style="margin: 0; font-weight: 600;">
                <span style="display: inline-block; padding: 4px 12px; background: #2f8f46; color: white; border-radius: 20px; font-size: 0.85rem;">
                  <?php echo htmlspecialchars($news['category'], ENT_QUOTES, 'UTF-8'); ?>
                </span>
              </p>
            </div>
            <?php if (!empty($imagesToDisplay)): ?>
              <div>
                <p style="font-size: 0.85rem; color: #666; margin: 0;">📷 Foto</p>
                <p style="margin: 0; font-weight: 600;">
                  <?php echo count($imagesToDisplay); ?> foto
                </p>
              </div>
            <?php endif; ?>
          </div>

          <div style="line-height: 1.8; color: #333; font-size: 1.05rem;">
            <?php 
              // Display content - allow HTML from Summernote but sanitize
              $content = $news['content'] ?? '';
              
              // Remove dangerous tags while keeping formatting
              $allowedTags = '<p><br><strong><b><em><i><u><h1><h2><h3><h4><h5><h6><ul><ol><li><span><div><a>';
              $sanitized = strip_tags($content, $allowedTags);
              
              // Remove onclick, onerror, and script attributes
              $sanitized = preg_replace('/ on\w+\s*=\s*["\']?[^"\']*["\']?/i', '', $sanitized);
              
              echo $sanitized;
            ?>
          </div>

          <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
              <a href="berita.php" class="berita-link" style="display: inline-block; color: #2f8f46; text-decoration: none; font-weight: 600;">← Kembali ke Daftar Berita</a>
              
              <!-- Admin Edit/Hapus Buttons -->
              <?php if (isLoggedIn()): ?>
                <div style="margin-left: auto; display: flex; gap: 10px; flex-wrap: wrap;">
                  <a href="admin/berita-form.php?edit=<?php echo intval($news['id']); ?>" 
                     style="padding: 8px 16px; background: #2f8f46; color: white; border-radius: 6px; text-decoration: none; font-size: 0.9rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                    ✎ Edit Berita
                  </a>
                  <a href="admin/delete-news.php?id=<?php echo intval($news['id']); ?>" 
                     style="padding: 8px 16px; background: #d32f2f; color: white; border-radius: 6px; text-decoration: none; font-size: 0.9rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;"
                     onclick="return confirm('Apakah Anda yakin ingin menghapus berita ini?\n\nJudul: <?php echo htmlspecialchars($news['title'], ENT_QUOTES, 'UTF-8'); ?>');">
                    🗑 Hapus
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </article>

        <aside style="display: flex; flex-direction: column; gap: 20px;">
          <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; border-left: 4px solid #2f8f46;">
            <h3 style="margin-top: 0; color: #2f8f46;">📰 Berita Terkait</h3>
            <?php 
              $relatedNews = $db::getNewsByCategory($news['category']);
              $relatedNews = array_filter($relatedNews, function($item) use ($newsId) {
                return $item['id'] != $newsId;
              });
              $relatedNews = array_slice($relatedNews, 0, 5);
            ?>
            <?php if (!empty($relatedNews)): ?>
              <?php foreach ($relatedNews as $related): ?>
                <div style="margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid #eee;">
                  <p style="margin: 0 0 4px 0; font-size: 0.75rem; color: #999;">
                    <?php 
                      $relatedDate = !empty($related['date']) && $related['date'] !== '0000-00-00' ? $related['date'] : 'Tanggal tidak ditentukan';
                      echo htmlspecialchars($relatedDate, ENT_QUOTES, 'UTF-8');
                    ?>
                  </p>
                  <a href="berita-detail.php?id=<?php echo intval($related['id']); ?>" style="color: #2f8f46; text-decoration: none; font-weight: 600; font-size: 0.95rem; line-height: 1.3;">
                    <?php echo htmlspecialchars(substr($related['title'], 0, 60) . (strlen($related['title']) > 60 ? '...' : ''), ENT_QUOTES, 'UTF-8'); ?>
                  </a>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <p style="color: #999; margin: 0;">Belum ada berita terkait di kategori <?php echo htmlspecialchars($news['category'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
          </div>
        </aside>
      </div>
    </div>
  </section>
</main>

<script>
  let currentImageIndex = 0;
  const totalImages = document.querySelectorAll('.carousel-image').length;
  let touchStartX = 0;
  let touchEndX = 0;
  let isDragging = false;

  function showImage(index) {
    if (totalImages === 0) return;
    
    // Loop carousel
    if (index >= totalImages) {
      currentImageIndex = 0;
    } else if (index < 0) {
      currentImageIndex = totalImages - 1;
    } else {
      currentImageIndex = index;
    }
    
    // Update image display dengan smooth transition
    document.querySelectorAll('.carousel-image').forEach((img, i) => {
      img.style.opacity = i === currentImageIndex ? '1' : '0';
      img.style.transition = 'opacity 0.3s ease-in-out';
      img.style.position = i === currentImageIndex ? 'relative' : 'absolute';
      img.style.display = 'block';
      img.style.top = i === currentImageIndex ? '0' : '0';
      img.style.left = '0';
      img.style.width = '100%';
    });
    
    // Update indicators
    document.querySelectorAll('.carousel-indicator').forEach((indicator, i) => {
      indicator.style.background = i === currentImageIndex ? 'white' : 'rgba(255,255,255,0.5)';
    });
    
    // Update counter
    const counter = document.getElementById('currentImageNum');
    if (counter) {
      counter.textContent = currentImageIndex + 1;
    }
  }

  function nextImage() {
    showImage(currentImageIndex + 1);
  }

  function previousImage() {
    showImage(currentImageIndex - 1);
  }

  function goToImage(index) {
    showImage(index);
  }

  // Touch/Swipe support
  const carouselContainer = document.getElementById('carouselContainer');
  if (carouselContainer && totalImages > 1) {
    // Touch start
    carouselContainer.addEventListener('touchstart', (e) => {
      touchStartX = e.changedTouches[0].screenX;
      isDragging = true;
      carouselContainer.style.cursor = 'grabbing';
    }, false);

    // Touch end
    carouselContainer.addEventListener('touchend', (e) => {
      touchEndX = e.changedTouches[0].screenX;
      isDragging = false;
      carouselContainer.style.cursor = 'grab';
      handleSwipe();
    }, false);

    // Mouse down for desktop drag
    carouselContainer.addEventListener('mousedown', (e) => {
      touchStartX = e.screenX;
      isDragging = true;
      carouselContainer.style.cursor = 'grabbing';
    }, false);

    // Mouse up
    document.addEventListener('mouseup', () => {
      isDragging = false;
      if (carouselContainer) {
        carouselContainer.style.cursor = 'grab';
      }
    }, false);

    // Mouse move for desktop drag
    carouselContainer.addEventListener('mousemove', (e) => {
      if (!isDragging) return;
      touchEndX = e.screenX;
    }, false);

    // Mouse leave
    carouselContainer.addEventListener('mouseleave', () => {
      if (isDragging) {
        isDragging = false;
        carouselContainer.style.cursor = 'grab';
        handleSwipe();
      }
    }, false);
  }

  function handleSwipe() {
    const diff = touchStartX - touchEndX;
    const threshold = 50; // Minimum swipe distance

    if (Math.abs(diff) > threshold) {
      if (diff > 0) {
        // Swipe left = next image
        nextImage();
      } else {
        // Swipe right = previous image
        previousImage();
      }
    }
  }

  // Keyboard navigation
  document.addEventListener('keydown', (e) => {
    if (totalImages > 1) {
      if (e.key === 'ArrowRight') nextImage();
      if (e.key === 'ArrowLeft') previousImage();
    }
  });

  // Initialize carousel display
  if (totalImages > 1) {
    showImage(0);
  }
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
