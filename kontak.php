<?php
require __DIR__ . '/includes/config.php';
$pageTitle = 'Disbunda Sulut - Kontak';
$activePage = 'kontak';

$errors = [];
$successMessage = '';
$formData = ['nama' => '', 'email' => '', 'telepon' => '', 'subjek' => '', 'pesan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['nama']    = trim((string)($_POST['nama']    ?? ''));
    $formData['email']   = trim((string)($_POST['email']   ?? ''));
    $formData['telepon'] = trim((string)($_POST['telepon'] ?? ''));
    $formData['subjek']  = trim((string)($_POST['subjek']  ?? ''));
    $formData['pesan']   = trim((string)($_POST['pesan']   ?? ''));

    if ($formData['nama']  === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if ($formData['subjek'] === '') $errors[] = 'Subjek pesan wajib diisi.';
    if ($formData['pesan']  === '') $errors[] = 'Isi pesan wajib diisi.';
    if (mb_strlen($formData['pesan']) > 2000) $errors[] = 'Pesan maksimal 2000 karakter.';

    if (count($errors) === 0) {
        $logLine = sprintf(
            "[%s] Nama: %s | Email: %s | Telepon: %s | Subjek: %s | Pesan: %s%s",
            date('Y-m-d H:i:s'),
            str_replace(["\r","\n"], ' ', $formData['nama']),
            str_replace(["\r","\n"], ' ', $formData['email']),
            str_replace(["\r","\n"], ' ', $formData['telepon']),
            str_replace(["\r","\n"], ' ', $formData['subjek']),
            str_replace(["\r","\n"], ' ', $formData['pesan']),
            PHP_EOL
        );
        $logPath = __DIR__ . '/data/pesan_kontak.log';
        @file_put_contents($logPath, $logLine, FILE_APPEND | LOCK_EX);

        $successMessage = 'Pesan berhasil dikirim. Terima kasih telah menghubungi kami. Tim kami akan segera merespons dalam 1–2 hari kerja.';
        $formData = ['nama' => '', 'email' => '', 'telepon' => '', 'subjek' => '', 'pesan' => ''];
    }
}

require __DIR__ . '/includes/header.php';
?>

<style>
  .kontak-section {
    background: linear-gradient(180deg, #f0f9ed 0%, #ffffff 100%);
    padding: 60px 0;
  }

  .contact-info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
    margin-bottom: 48px;
  }

  @media (max-width: 768px) {
    .contact-info-grid {
      grid-template-columns: 1fr;
    }
  }

  .contact-card {
    background: #fff;
    border: 1px solid #dce9d7;
    border-radius: 16px;
    padding: 32px;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(31,95,47,.04);
    display: flex;
    flex-direction: column;
    align-items: flex-start;
  }

  .contact-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, #2f8f46, #4fc362, #2f8f46);
    opacity: 0;
    transition: opacity 0.4s ease;
  }

  .contact-card:hover {
    border-color: #2f8f46;
    box-shadow: 0 16px 40px rgba(31,95,47,.12);
    transform: translateY(-6px);
  }

  .contact-card:hover::before {
    opacity: 1;
  }

  .cc-icon {
    width: 56px;
    height: 56px;
    background: rgba(47, 143, 70, 0.08);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.48rem;
    color: #2f8f46;
    margin-bottom: 20px;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  .contact-card:hover .cc-icon {
    background: #2f8f46;
    color: #fff;
    transform: scale(1.1) rotate(-8deg);
    box-shadow: 0 6px 14px rgba(47, 143, 70, 0.2);
  }

  .contact-card h3 {
    font-size: 1.25rem;
    font-weight: 700;
    color: #142013;
    margin-bottom: 12px;
  }

  .contact-card p {
    color: #5a7a5c;
    line-height: 1.7;
    font-size: 0.92rem;
    margin: 0 0 6px 0;
  }

  .contact-card p:last-child {
    margin-bottom: 0;
  }

  .contact-card strong {
    color: #142013;
    font-weight: 600;
  }

  /* Form container */
  .form-container {
    background: #fff;
    border: 1px solid #dce9d7;
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 6px 20px rgba(31,95,47,.05);
    position: relative;
    overflow: hidden;
  }

  .form-container::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 5px;
    background: linear-gradient(90deg, #2f8f46, #4fc362, #f0a300);
  }

  .form-container h2 {
    color: #142013;
    font-weight: 800;
    margin-bottom: 8px;
    font-size: 1.8rem;
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .form-container .form-subtitle {
    color: #5a7a5c;
    font-size: 0.95rem;
    margin-bottom: 32px;
  }

  .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
  }

  @media (max-width: 640px) {
    .form-row {
      grid-template-columns: 1fr;
    }
  }

  .full {
    grid-column: 1 / -1;
  }

  .field-group {
    display: flex;
    flex-direction: column;
    margin-bottom: 16px;
  }

  .field-group label {
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 0.9rem;
    color: #304a33;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .field-group input,
  .field-group textarea,
  .field-group select {
    padding: 12px 16px;
    border: 1.5px solid #dce9d7;
    border-radius: 10px;
    font-family: inherit;
    font-size: 0.95rem;
    color: #142013;
    background: #fafffe;
    transition: all 0.25s ease;
    box-sizing: border-box;
    width: 100%;
  }

  .field-group input:focus,
  .field-group textarea:focus,
  .field-group select:focus {
    outline: none;
    border-color: #2f8f46;
    box-shadow: 0 0 0 3px rgba(47, 143, 70, 0.12);
    background: #fff;
  }

  .field-group.valid input,
  .field-group.valid textarea {
    border-color: #4caf50;
    background: #f8fff8;
  }

  .field-group.error input,
  .field-group.error textarea {
    border-color: #f44336;
    background: #fff8f8;
  }

  .field-error {
    font-size: 0.8rem;
    color: #f44336;
    margin-top: 5px;
    min-height: 18px;
    display: block;
  }

  .textarea-wrap {
    position: relative;
  }

  .field-group textarea {
    min-height: 160px;
    resize: vertical;
    padding-bottom: 36px;
  }

  .char-count {
    position: absolute;
    right: 14px;
    bottom: 10px;
    font-size: 0.77rem;
    color: #88a68b;
  }

  .char-count.warn {
    color: #f0a300;
  }

  .char-count.limit {
    color: #f44336;
    font-weight: bold;
  }

  .submit-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 14px 32px;
    background: linear-gradient(135deg, #2f8f46, #1f5f2f);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.98rem;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 6px 18px rgba(31, 95, 47, 0.2);
    font-family: inherit;
    margin-top: 8px;
  }

  .submit-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(31, 95, 47, 0.3);
  }

  .submit-btn:disabled {
    opacity: 0.7;
    pointer-events: none;
  }

  .submit-btn .spin {
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, 0.4);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
    display: none;
  }

  @keyframes spin {
    to { transform: rotate(360deg); }
  }

  .submit-btn.loading .spin {
    display: block;
  }

  /* Map */
  .map-section {
    background: linear-gradient(180deg, #ffffff 0%, #f0f9ed 100%);
    padding: 60px 0;
  }

  .map-container {
    background: #fff;
    border: 1px solid #dce9d7;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(31,95,47,.06);
  }

  .map-content {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
  }

  @media (max-width: 768px) {
    .map-content {
      grid-template-columns: 1fr;
    }
  }

  .map-iframe-wrapper {
    position: relative;
    width: 100%;
    height: 0;
    padding-bottom: 60%;
    min-height: 380px;
  }

  .map-iframe-wrapper iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border: none;
  }

  .map-info {
    padding: 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }

  @media (max-width: 768px) {
    .map-info {
      padding: 32px 24px;
    }
  }

  .map-info h2 {
    color: #142013;
    font-size: 1.6rem;
    margin-bottom: 12px;
    font-weight: 800;
  }

  .map-info p {
    color: #5a7a5c;
    line-height: 1.7;
    margin-bottom: 12px;
    font-size: 0.92rem;
  }

  .map-addr {
    background: rgba(47, 143, 70, 0.05);
    border-left: 4px solid #2f8f46;
    padding: 16px;
    border-radius: 12px;
    margin: 20px 0;
  }

  .map-addr strong {
    color: #142013;
    display: block;
    margin-bottom: 6px;
    font-size: 0.95rem;
  }

  .map-addr p {
    margin: 0;
    font-size: 0.9rem;
    color: #3f5842;
  }

  .map-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(47, 143, 70, 0.1);
    color: #2f8f46;
    padding: 6px 14px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.82rem;
    width: fit-content;
    margin: 8px 0;
  }
</style>

<main>
  <!-- Hero -->
  <section class="page-hero" style="background:linear-gradient(135deg,#0f2818 0%,#1a3a26 25%,#0d2817 50%,#1f4a33 75%,#0f2818 100%);background-attachment:fixed;padding:80px 0 60px;position:relative;overflow:hidden;">
    <div class="container" style="position:relative;z-index:2;">
      <p class="breadcrumb" style="color:rgba(255,255,255,0.6); font-size: 0.9rem; margin-bottom: 12px;">
        <a href="index.php" style="color:rgba(255,255,255,0.6); text-decoration: none;">Beranda</a>
        <i class="fas fa-chevron-right" style="font-size:0.65rem; margin: 0 6px;"></i> Kontak
      </p>
      <h1 style="background:linear-gradient(135deg,#fff,#d4f5d4);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text; font-size: clamp(2rem, 5vw, 3rem); font-weight: 800; margin-bottom: 12px;">
        <i class="fas fa-phone-alt" style="margin-right:12px; font-size: 0.9em; vertical-align: middle;"></i>Kontak &amp; Layanan
      </h1>
      <p style="color:rgba(255,255,255,0.85); font-size: 1.05rem; max-width: 700px; line-height: 1.6;">
        Silakan hubungi kami untuk informasi layanan, publikasi, atau koordinasi kegiatan
        terkait sektor perkebunan Dinas Perkebunan Sulawesi Utara.
      </p>
    </div>
  </section>

  <!-- Contact Cards -->
  <section class="section kontak-section">
    <div class="container">
      <div class="contact-info-grid">
        <article class="contact-card reveal">
          <div class="cc-icon"><i class="fas fa-map-marker-alt"></i></div>
          <h3>Lokasi Kantor</h3>
          <p><strong>Dinas Perkebunan Provinsi Sulawesi Utara</strong></p>
          <p>Kalasey Dua, Kecamatan Mandolang,<br>Kabupaten Minahasa,<br>Sulawesi Utara</p>
        </article>

        <article class="contact-card reveal reveal-delay-1">
          <div class="cc-icon"><i class="fas fa-envelope-open-text"></i></div>
          <h3>Email &amp; Telepon</h3>
          <p>Email resmi instansi:<br><strong>disbunda@sulutprov.go.id</strong></p>
          <p>Telepon: <strong>(0431) 123456</strong></p>
          <p>Fax: (0431) 123457</p>
        </article>

        <article class="contact-card reveal reveal-delay-2">
          <div class="cc-icon"><i class="fas fa-clock"></i></div>
          <h3>Jam Layanan</h3>
          <p><strong>Senin – Kamis</strong></p>
          <p>08.00 – 16.00 WITA</p>
          <p><strong>Jumat</strong></p>
          <p>08.00 – 16.30 WITA</p>
          <p style="color:#ff9800; font-weight:600; font-size:0.85rem; margin-top: 4px;"><i class="fas fa-calendar-times"></i> Sabtu, Minggu &amp; Libur: Tutup</p>
        </article>
      </div>

      <!-- Contact Form -->
      <div class="form-container reveal">
        <h2><i class="fas fa-paper-plane" style="margin-right:10px;color:#2f8f46;"></i>Kirim Pesan kepada Kami</h2>
        <p class="form-subtitle">Isi formulir di bawah dan kami akan merespons dalam 1–2 hari kerja.</p>

        <?php if (count($errors) > 0): ?>
          <div class="error-list" role="alert">
            <strong><i class="fas fa-exclamation-triangle" style="margin-right:6px;"></i>Mohon perbaiki:</strong>
            <ul style="margin:8px 0 0;padding-left:20px;">
              <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if ($successMessage !== ''): ?>
          <div class="success-message" role="status">
            <i class="fas fa-check-circle" style="font-size:1.2rem;color:#2e7d32;"></i>
            <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php endif; ?>

        <form id="contactForm" method="post" action="kontak.php" novalidate>
          <div class="form-row">
            <div class="field-group" id="fg-nama">
              <label for="nama"><i class="fas fa-user" style="margin-right:5px;"></i>Nama Lengkap *</label>
              <input id="nama" name="nama" type="text" placeholder="Nama Anda" required
                value="<?php echo htmlspecialchars($formData['nama'], ENT_QUOTES, 'UTF-8'); ?>" />
              <span class="field-error" id="err-nama"></span>
            </div>
            <div class="field-group" id="fg-email">
              <label for="email"><i class="fas fa-envelope" style="margin-right:5px;"></i>Email *</label>
              <input id="email" name="email" type="email" placeholder="email@example.com" required
                value="<?php echo htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8'); ?>" />
              <span class="field-error" id="err-email"></span>
            </div>
            <div class="field-group" id="fg-telepon">
              <label for="telepon"><i class="fas fa-phone-alt" style="margin-right:5px;"></i>No. Telepon (Opsional)</label>
              <input id="telepon" name="telepon" type="tel" placeholder="0812-xxxx-xxxx"
                value="<?php echo htmlspecialchars($formData['telepon'], ENT_QUOTES, 'UTF-8'); ?>" />
              <span class="field-error" id="err-telepon"></span>
            </div>
            <div class="field-group full" id="fg-subjek">
              <label for="subjek"><i class="fas fa-tag" style="margin-right:5px;"></i>Subjek Pesan *</label>
              <input id="subjek" name="subjek" type="text" placeholder="Topik pertanyaan Anda" required
                value="<?php echo htmlspecialchars($formData['subjek'], ENT_QUOTES, 'UTF-8'); ?>" />
              <span class="field-error" id="err-subjek"></span>
            </div>
            <div class="field-group full textarea-wrap" id="fg-pesan">
              <label for="pesan"><i class="fas fa-comment-alt" style="margin-right:5px;"></i>Pesan *</label>
              <textarea id="pesan" name="pesan" placeholder="Tulis pesan, pertanyaan, atau masukan Anda di sini..." required maxlength="2000"><?php echo htmlspecialchars($formData['pesan'], ENT_QUOTES, 'UTF-8'); ?></textarea>
              <span class="char-count" id="char-count">0 / 2000</span>
              <span class="field-error" id="err-pesan"></span>
            </div>
          </div>

          <p class="form-note" style="margin-top:12px;">
            <i class="fas fa-lock" style="margin-right:5px;color:#2f8f46;"></i>
            Data Anda aman dan tidak akan disebarluaskan kepada pihak ketiga. Tanda (*) wajib diisi.
          </p>

          <button type="submit" class="submit-btn" id="submitBtn">
            <span class="spin"></span>
            <i class="fas fa-paper-plane" id="btnIcon"></i>
            <span id="btnText">Kirim Pesan</span>
          </button>
        </form>
      </div>
    </div>
  </section>

  <!-- Map Section -->
  <section class="map-section">
    <div class="container">
      <div class="section-head" style="margin-bottom:24px;">
        <div>
          <p class="eyebrow"><i class="fas fa-map-marked-alt"></i> Lokasi</p>
          <h2>Temukan Kantor Kami</h2>
        </div>
      </div>
      <div class="map-container reveal">
        <div class="map-content">
          <div class="map-iframe-wrapper">
            <iframe
              src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3988.827!2d124.595!3d1.497!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x32838d85c31d4e29%3A0x2c7a3e28a0e0d8c9!2sKalasey%20Dua%2C%20Mandolang%2C%20Minahasa%2C%20North%20Sulawesi!5e0!3m2!1sen!2sid!4v1686567890000"
              allowfullscreen=""
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
              title="Peta lokasi Dinas Perkebunan Sulut">
            </iframe>
          </div>
          <div class="map-info">
            <h2>📍 Lokasi Kantor Dinas</h2>
            <p>Kantor Dinas Perkebunan Daerah Provinsi Sulawesi Utara berlokasi strategis di Kalasey Dua, Mandolang, untuk memberikan kemudahan akses pelayanan publik.</p>
            <div class="map-addr">
              <strong><i class="fas fa-map-marker-alt" style="margin-right:6px;color:#2f8f46;"></i>Alamat Lengkap</strong>
              <p>Kalasey Dua, Kecamatan Mandolang<br>Kabupaten Minahasa<br>Sulawesi Utara, 95614</p>
            </div>
            <div class="map-badge"><i class="fas fa-location-arrow" style="margin-right:6px;"></i>Plus Code: CQRC+GRH</div>
            <p style="margin-top:16px;font-size:0.88rem;color:#666;">
              <i class="fas fa-info-circle" style="margin-right:6px;color:#2f8f46;"></i>
              Kunjungi kami untuk konsultasi dan layanan terkait pengembangan sektor perkebunan Sulawesi Utara.
            </p>
            <a href="https://www.google.com/maps/dir//Kalasey+Dua,+Mandolang,+Minahasa" target="_blank" rel="noopener" class="btn btn-primary" style="margin-top:16px;display:inline-flex;width:fit-content;">
              <i class="fas fa-directions"></i> Petunjuk Arah
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<script>
// Real-time form validation
const form = document.getElementById('contactForm');

function validateField(id, errId, checkFn) {
  const input = document.getElementById(id);
  const errEl = document.getElementById(errId);
  const grp   = document.getElementById('fg-' + id);
  if (!input) return;

  const validate = () => {
    const msg = checkFn(input.value.trim());
    if (msg) {
      grp.classList.add('error');
      grp.classList.remove('valid');
      errEl.textContent = msg;
    } else {
      grp.classList.remove('error');
      grp.classList.add('valid');
      errEl.textContent = '';
    }
  };

  input.addEventListener('blur', validate);
  input.addEventListener('input', () => {
    if (grp.classList.contains('error') || grp.classList.contains('valid')) validate();
  });
}

validateField('nama', 'err-nama', v => v.length < 2 ? 'Nama minimal 2 karakter.' : '');
validateField('email', 'err-email', v => {
  if (!v) return 'Email wajib diisi.';
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? '' : 'Format email tidak valid.';
});
validateField('subjek', 'err-subjek', v => v.length < 3 ? 'Subjek minimal 3 karakter.' : '');
validateField('pesan', 'err-pesan', v => {
  if (!v) return 'Pesan wajib diisi.';
  if (v.length > 2000) return 'Pesan maksimal 2000 karakter.';
  return '';
});

// Character counter for textarea
const pesanEl = document.getElementById('pesan');
const charEl  = document.getElementById('char-count');

if (pesanEl && charEl) {
  const update = () => {
    const len = pesanEl.value.length;
    charEl.textContent = len + ' / 2000';
    charEl.classList.toggle('warn',  len > 1600 && len <= 2000);
    charEl.classList.toggle('limit', len > 2000);
  };
  pesanEl.addEventListener('input', update);
  update();
}

// Submit button loading state
if (form) {
  form.addEventListener('submit', () => {
    const btn = document.getElementById('submitBtn');
    if (btn) {
      btn.classList.add('loading');
      btn.disabled = true;
      document.getElementById('btnIcon').style.display = 'none';
      document.getElementById('btnText').textContent = 'Mengirim...';
    }
  });
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
