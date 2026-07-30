/**
 * Disbunda Sulut — Enhanced JavaScript v2.0
 * Features:
 *  - Scroll progress bar
 *  - Back-to-top button
 *  - Header scroll-shrink
 *  - Mobile menu toggle
 *  - Header search toggle
 *  - Carousel drag + buttons
 *  - Scroll reveal (Intersection Observer)
 *  - Counter animation (counting up)
 *  - Lightbox modal
 *  - FAQ accordion
 *  - Contact form character counter (basic)
 *  - Smooth focus management
 */

/* ============================================================
   SCROLL PROGRESS BAR
   ============================================================ */
const progressBar = document.getElementById('scroll-progress');

function updateScrollProgress() {
  if (!progressBar) return;
  const scrollTop  = window.scrollY;
  const docHeight  = document.documentElement.scrollHeight - window.innerHeight;
  const pct = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
  progressBar.style.width = pct + '%';
}

/* ============================================================
   BACK-TO-TOP BUTTON
   ============================================================ */
const backToTop = document.getElementById('back-to-top');

function updateBackToTop() {
  if (!backToTop) return;
  if (window.scrollY > 420) {
    backToTop.classList.add('visible');
  } else {
    backToTop.classList.remove('visible');
  }
}

if (backToTop) {
  backToTop.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
}

/* ============================================================
   HEADER SCROLL SHRINK
   ============================================================ */
const siteHeader = document.getElementById('site-header');

function updateHeader() {
  if (!siteHeader) return;
  if (window.scrollY > 80) {
    siteHeader.classList.add('scrolled');
  } else {
    siteHeader.classList.remove('scrolled');
  }
}

/* ============================================================
   COMBINED SCROLL HANDLER
   ============================================================ */
window.addEventListener('scroll', () => {
  updateScrollProgress();
  updateBackToTop();
  updateHeader();
}, { passive: true });

// Init on load
updateScrollProgress();
updateBackToTop();
updateHeader();

/* ============================================================
   MOBILE MENU TOGGLE
   ============================================================ */
const menuToggle = document.getElementById('menu-toggle');
const mainNav    = document.getElementById('main-nav');

if (menuToggle && mainNav) {
  menuToggle.addEventListener('click', () => {
    const isOpen = mainNav.classList.toggle('open');
    menuToggle.setAttribute('aria-expanded', String(isOpen));
    menuToggle.innerHTML = isOpen
      ? '<i class="fas fa-times"></i> Tutup'
      : '<i class="fas fa-bars"></i> Menu';
  });

  mainNav.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', () => {
      mainNav.classList.remove('open');
      menuToggle.setAttribute('aria-expanded', 'false');
      menuToggle.innerHTML = '<i class="fas fa-bars"></i> Menu';
    });
  });
}

/* ============================================================
   HEADER SEARCH TOGGLE
   ============================================================ */
const searchToggle = document.getElementById('search-toggle');
const headerSearch = document.getElementById('header-search');
const searchInput  = document.getElementById('header-search-input');

if (searchToggle && headerSearch) {
  searchToggle.addEventListener('click', () => {
    const isOpen = headerSearch.classList.toggle('open');
    searchToggle.setAttribute('aria-label', isOpen ? 'Tutup pencarian' : 'Buka pencarian');
    searchToggle.innerHTML = isOpen
      ? '<i class="fas fa-times"></i>'
      : '<i class="fas fa-search"></i>';
    if (isOpen && searchInput) {
      setTimeout(() => searchInput.focus(), 100);
    }
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && headerSearch.classList.contains('open')) {
      headerSearch.classList.remove('open');
      searchToggle.innerHTML = '<i class="fas fa-search"></i>';
      searchToggle.focus();
    }
  });
}

/* ============================================================
   CAROUSEL (drag + button controls)
   ============================================================ */
document.querySelectorAll('.carousel').forEach(carousel => {
  const track  = carousel.querySelector('.carousel-track');
  const prev   = carousel.querySelector('.carousel-control.prev');
  const next   = carousel.querySelector('.carousel-control.next');

  if (!track) return;

  const getScrollStep = () => {
    const card = track.querySelector(':scope > *');
    return card ? card.getBoundingClientRect().width + 16 : 300;
  };

  if (prev) prev.addEventListener('click', () => track.scrollBy({ left: -getScrollStep(), behavior: 'smooth' }));
  if (next) next.addEventListener('click', () => track.scrollBy({ left:  getScrollStep(), behavior: 'smooth' }));

  // Drag to scroll
  let isDown = false, startX = 0, startScrollLeft = 0;

  track.addEventListener('pointerdown', e => {
    isDown = true;
    track.setPointerCapture(e.pointerId);
    track.classList.add('dragging');
    startX = e.pageX - track.offsetLeft;
    startScrollLeft = track.scrollLeft;
  });

  track.addEventListener('pointermove', e => {
    if (!isDown) return;
    e.preventDefault();
    const x = e.pageX - track.offsetLeft;
    track.scrollLeft = startScrollLeft - (x - startX) * 1.2;
  });

  const endDrag = () => { isDown = false; track.classList.remove('dragging'); };
  track.addEventListener('pointerup',     endDrag);
  track.addEventListener('pointerleave',  endDrag);
  track.addEventListener('pointercancel', endDrag);
});

/* ============================================================
   SCROLL REVEAL (Intersection Observer)
   ============================================================ */
const revealObserver = new IntersectionObserver(
  entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('revealed');
        revealObserver.unobserve(entry.target);
      }
    });
  },
  { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
);

document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

/* ============================================================
   COUNTER ANIMATION (counting up on reveal)
   ============================================================ */
function animateCounter(el) {
  const target = parseInt(el.dataset.target, 10);
  if (isNaN(target)) return;

  const duration = 1800;
  const start = performance.now();

  function step(now) {
    const progress = Math.min((now - start) / duration, 1);
    // Ease-out cubic
    const eased = 1 - Math.pow(1 - progress, 3);
    el.textContent = Math.floor(eased * target);
    if (progress < 1) requestAnimationFrame(step);
    else el.textContent = target;
  }

  requestAnimationFrame(step);
}

const counterObserver = new IntersectionObserver(
  entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animateCounter(entry.target);
        counterObserver.unobserve(entry.target);
      }
    });
  },
  { threshold: 0.5 }
);

document.querySelectorAll('.counter[data-target]').forEach(el => counterObserver.observe(el));

/* ============================================================
   LIGHTBOX MODAL
   ============================================================ */
const lightbox  = document.getElementById('lightbox');
const lbImg     = document.getElementById('lb-img');
const lbCaption = document.getElementById('lb-caption');
const lbClose   = document.getElementById('lb-close');
const lbPrev    = document.getElementById('lb-prev');
const lbNext    = document.getElementById('lb-next');

window._lbImages = window._lbImages || [];
window._lbIdx    = 0;

function openLightboxById(idx) {
  const imgs = window._lbImages;
  if (!imgs || !imgs.length || !lightbox) return;
  window._lbIdx = Math.max(0, Math.min(idx, imgs.length - 1));
  const item = imgs[window._lbIdx];
  if (!item) return;
  lbImg.src = item.src;
  lbImg.alt = item.caption || '';
  lbCaption.textContent = item.caption || '';
  lightbox.classList.add('open');
  document.body.style.overflow = 'hidden';
  lbClose && lbClose.focus();
}

function closeLightbox() {
  if (!lightbox) return;
  lightbox.classList.remove('open');
  document.body.style.overflow = '';
  lbImg.src = '';
}

if (lbClose)   lbClose.addEventListener('click', closeLightbox);
if (lbPrev)    lbPrev.addEventListener('click', () => openLightboxById(window._lbIdx - 1));
if (lbNext)    lbNext.addEventListener('click', () => openLightboxById(window._lbIdx + 1));

if (lightbox) {
  lightbox.addEventListener('click', e => { if (e.target === lightbox) closeLightbox(); });
}

document.addEventListener('keydown', e => {
  if (!lightbox || !lightbox.classList.contains('open')) return;
  if (e.key === 'Escape')      closeLightbox();
  if (e.key === 'ArrowLeft')   openLightboxById(window._lbIdx - 1);
  if (e.key === 'ArrowRight')  openLightboxById(window._lbIdx + 1);
});

/* ============================================================
   FAQ ACCORDION
   ============================================================ */
document.querySelectorAll('.faq-question').forEach(button => {
  button.addEventListener('click', () => {
    const item     = button.parentElement;
    const isExpanded = button.getAttribute('aria-expanded') === 'true';

    // Close all
    document.querySelectorAll('.faq-question').forEach(b => {
      b.setAttribute('aria-expanded', 'false');
      b.parentElement.classList.remove('open');
    });

    // Open clicked
    if (!isExpanded) {
      button.setAttribute('aria-expanded', 'true');
      item.classList.add('open');
    }
  });
});

/* ============================================================
   CONTACT FORM (legacy demo support)
   ============================================================ */
const contactForm = document.querySelector('#contactForm');
const formStatus  = document.querySelector('#formStatus');

if (contactForm && formStatus) {
  const isDemo = contactForm.getAttribute('data-demo') === 'true';
  if (isDemo) {
    contactForm.addEventListener('submit', e => {
      e.preventDefault();
      if (!contactForm.checkValidity()) {
        formStatus.textContent = 'Mohon lengkapi semua field yang wajib diisi.';
        return;
      }
      formStatus.textContent = '✅ Pesan berhasil dikirim (demo). Tim kami akan segera menindaklanjuti.';
      contactForm.reset();
    });
  }
}

/* ============================================================
   SMOOTH ANCHOR SCROLL for in-page links
   ============================================================ */
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', e => {
    const id = anchor.getAttribute('href').slice(1);
    const target = document.getElementById(id);
    if (target) {
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
});

/* ============================================================
   FOOTER REVEAL
   ============================================================ */
// Footer items use .reveal class — already handled by revealObserver above

/* ============================================================
   GALLERY: ensure keyboard accessibility
   ============================================================ */
document.querySelectorAll('.gallery-card[data-src]').forEach(card => {
  card.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      if (typeof openLightbox === 'function') openLightbox(card);
    }
  });
});

/* ============================================================
   PROFIL TABS (fallback — also in profil.php inline)
   ============================================================ */
// Handled inline in profil.php to avoid conflicts with dynamic content loading

/* ============================================================
   TOOLTIP INIT (for elements with data-tooltip)
   ============================================================ */
document.querySelectorAll('[data-tooltip]').forEach(el => {
  el.style.position = 'relative';
  el.style.cursor   = 'help';
});
