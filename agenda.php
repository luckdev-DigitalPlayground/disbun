<?php
require __DIR__ . '/includes/config.php';
$pageTitle = 'Disbunda Sulut - Agenda';
$activePage = 'agenda';

$contentFile = __DIR__ . '/data/site-content.json';
$events = [];
if (is_file($contentFile)) {
    $content = json_decode(file_get_contents($contentFile), true);
    if (is_array($content) && isset($content['agenda']) && is_array($content['agenda'])) {
        $events = $content['agenda'];
    }
}

if (empty($events)) {
    $events = [
        [
            'date'     => '22 Juni 2026',
            'day'      => 'Selasa',
            'time'     => '09.00 - 12.00 WITA',
            'title'    => 'Sosialisasi Budidaya Kakao Berkelanjutan',
            'category' => 'Sosialisasi',
            'location' => 'Aula Dinas Perkebunan Sulut',
            'summary'  => 'Diskusi bersama kelompok tani dan pengurus koperasi terkait teknik budidaya kakao yang lebih efisien dan ramah lingkungan.',
        ],
        [
            'date'     => '28 Juni 2026',
            'day'      => 'Senin',
            'time'     => '08.00 - 16.00 WITA',
            'title'    => 'Pelatihan GAP Kelapa Rakyat',
            'category' => 'Pelatihan',
            'location' => 'Balai Latihan Pertanian, Tomohon',
            'summary'  => 'Pelatihan Good Agricultural Practice (GAP) untuk petani kelapa rakyat guna meningkatkan produktivitas dan kualitas hasil panen.',
        ],
        [
            'date'     => '5 Juli 2026',
            'day'      => 'Minggu',
            'time'     => '07.00 - 13.00 WITA',
            'title'    => 'Kunjungan Lapangan Kebun Cengkeh Minahasa',
            'category' => 'Kunjungan Lapangan',
            'location' => 'Kecamatan Tompaso, Minahasa',
            'summary'  => 'Inspeksi dan evaluasi program pembinaan kebun cengkeh di wilayah Minahasa bersama tim teknis dan kelompok tani setempat.',
        ],
        [
            'date'     => '15 Juli 2026',
            'day'      => 'Rabu',
            'time'     => '10.00 - 14.00 WITA',
            'title'    => 'Forum Koordinasi Lintas Dinas',
            'category' => 'Rapat',
            'location' => 'Gedung Gubernuran, Manado',
            'summary'  => 'Koordinasi program antar dinas terkait pengembangan hilirisasi hasil perkebunan dan akses pasar ekspor.',
        ],
    ];
}

// Determine event status
function getEventStatus(string $dateStr): string {
    $ts = strtotime($dateStr);
    if ($ts === false) return 'upcoming';
    $today = mktime(0,0,0, date('n'), date('j'), date('Y'));
    if ($ts < $today) return 'done';
    if ($ts === $today) return 'ongoing';
    return 'upcoming';
}

// Find nearest upcoming event for countdown
$nearestEvent = null;
$nearestTs    = PHP_INT_MAX;
$now = time();

foreach ($events as $ev) {
    $ts = strtotime($ev['date'] ?? '');
    if ($ts !== false && $ts > $now && $ts < $nearestTs) {
        $nearestTs    = $ts;
        $nearestEvent = $ev;
    }
}

require __DIR__ . '/includes/header.php';
?>

<style>
  .agenda-section { background: linear-gradient(180deg, #f0f9ed 0%, #f7fbf4 100%); }
  .agenda-hero {
    background: linear-gradient(135deg, #0f2818 0%, #1a3a26 25%, #0d2817 50%, #1f4a33 75%, #0f2818 100%);
    background-attachment: fixed;
    color: #fff; padding: 80px 0 60px; position: relative; overflow: hidden;
  }
  .agenda-hero::before {
    content:''; position:absolute; inset:0;
    background: radial-gradient(circle at 20% 50%, rgba(79,195,98,.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(47,143,70,.1) 0%, transparent 50%);
    pointer-events:none; z-index:1;
  }
  .agenda-hero .container { position:relative; z-index:2; }
  .agenda-hero h1 {
    background: linear-gradient(135deg,#fff,#d4f5d4);
    -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
  }
  .agenda-hero p { color:rgba(255,255,255,.85); }

  .agenda-item {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 24px 24px 24px 28px;
    display: grid;
    grid-template-columns: 120px 1fr;
    gap: 20px;
    transition: var(--transition-bounce);
    position: relative;
    overflow: hidden;
  }

  .agenda-item::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 5px;
    border-radius: 5px 0 0 5px;
  }

  .agenda-item.status-upcoming::before { background: linear-gradient(180deg, #2f8f46, #4fc362); }
  .agenda-item.status-ongoing::before  { background: linear-gradient(180deg, #f0a300, #f5b84d); }
  .agenda-item.status-done::before     { background: linear-gradient(180deg, #9e9e9e, #bdbdbd); }

  .agenda-item:hover { transform: translateY(-4px); box-shadow: 0 18px 36px rgba(31,95,47,0.12); border-color: #2f8f46; }

  .agenda-date-box {
    background: linear-gradient(135deg, #2f8f46, #1f5f2f);
    color: #fff;
    border-radius: 14px;
    text-align: center;
    padding: 16px 10px;
    align-self: start;
    flex-shrink: 0;
  }

  .agenda-item.status-ongoing .agenda-date-box  { background: linear-gradient(135deg, #f0a300, #d9871f); }
  .agenda-item.status-done .agenda-date-box     { background: linear-gradient(135deg, #78909c, #546e7a); }

  .agenda-date-box .day   { font-size: 0.75rem; opacity: 0.85; display: block; margin-bottom: 3px; }
  .agenda-date-box .num   { font-size: 1.9rem; font-weight: 800; line-height: 1; display: block; font-family:"Outfit",sans-serif; }
  .agenda-date-box .month { font-size: 0.78rem; opacity: 0.85; display: block; margin-top: 3px; }

  .agenda-meta {
    display: flex; flex-wrap: wrap;
    align-items: center; gap: 8px;
    margin-bottom: 8px;
  }

  .agenda-cat {
    background: rgba(47,143,70,0.1);
    color: var(--primary);
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
    border: 1px solid rgba(47,143,70,0.2);
  }

  .agenda-time { font-size: 0.82rem; color: var(--muted); font-weight: 600; display: flex; align-items: center; gap: 4px; }

  .agenda-detail h3 { color: var(--ink); font-size: 1.2rem; margin-bottom: 8px; }
  .agenda-detail p  { color: #506450; font-size: 0.9rem; line-height: 1.65; margin-bottom: 10px; }

  .agenda-location-row {
    display: flex; align-items: center; gap: 6px;
    color: var(--primary); font-weight: 600; font-size: 0.85rem;
    margin-bottom: 12px;
  }

  .agenda-actions { display: flex; gap: 8px; flex-wrap: wrap; }

  .btn-cal {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 14px;
    border-radius: 8px;
    background: rgba(47,143,70,0.08);
    color: var(--primary);
    font-weight: 700; font-size: 0.82rem;
    border: 1px solid rgba(47,143,70,0.2);
    transition: var(--transition); cursor:pointer; font-family:inherit;
  }

  .btn-cal:hover { background: var(--primary); color: #fff; border-color: var(--primary); }

  @media (max-width: 640px) {
    .agenda-item { grid-template-columns: 1fr; }
    .agenda-date-box { display: flex; gap: 8px; align-items: center; padding: 12px 16px; border-radius: 10px; }
    .agenda-date-box .num { font-size: 1.4rem; }
  }
</style>

<main>
  <section class="page-hero agenda-hero">
    <div class="container">
      <p class="breadcrumb" style="color:rgba(255,255,255,0.6);">
        <a href="index.php" style="color:rgba(255,255,255,0.6);">Beranda</a>
        <i class="fas fa-chevron-right" style="font-size:0.65rem;"></i> Agenda
      </p>
      <h1><i class="fas fa-calendar-alt" style="margin-right:12px;"></i>Agenda Kegiatan</h1>
      <p>
        Lihat jadwal kegiatan, sosialisasi, pelatihan, dan kunjungan lapangan yang akan kami laksanakan
        bersama masyarakat dan mitra kerja Disbunda Sulut.
      </p>
    </div>
  </section>

  <section class="section agenda-section">
    <div class="container">

      <!-- Countdown Widget -->
      <?php if ($nearestEvent): ?>
        <div class="countdown-widget reveal" style="margin-bottom:32px;">
          <p class="countdown-title">⏳ WAKTU MENUJU KEGIATAN BERIKUTNYA</p>
          <p class="countdown-event">
            <i class="fas fa-calendar-check" style="margin-right:8px;"></i>
            <?php echo htmlspecialchars($nearestEvent['title'], ENT_QUOTES, 'UTF-8'); ?>
          </p>
          <div class="countdown-timer" id="countdown-timer">
            <div class="countdown-unit"><span class="num" id="cd-days">00</span><span class="label">HARI</span></div>
            <div class="countdown-sep">:</div>
            <div class="countdown-unit"><span class="num" id="cd-hours">00</span><span class="label">JAM</span></div>
            <div class="countdown-sep">:</div>
            <div class="countdown-unit"><span class="num" id="cd-mins">00</span><span class="label">MENIT</span></div>
            <div class="countdown-sep">:</div>
            <div class="countdown-unit"><span class="num" id="cd-secs">00</span><span class="label">DETIK</span></div>
          </div>
        </div>
      <?php endif; ?>

      <div class="section-head">
        <div>
          <p class="eyebrow"><i class="fas fa-list-ul"></i> Jadwal</p>
          <h2>Kalender Kegiatan</h2>
        </div>
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;font-size:0.82rem;font-weight:600;">
          <span style="display:flex;align-items:center;gap:6px;color:var(--primary);">
            <span style="width:12px;height:12px;background:#2f8f46;border-radius:3px;display:inline-block;"></span> Akan Datang
          </span>
          <span style="display:flex;align-items:center;gap:6px;color:#f0a300;">
            <span style="width:12px;height:12px;background:#f0a300;border-radius:3px;display:inline-block;"></span> Berlangsung
          </span>
          <span style="display:flex;align-items:center;gap:6px;color:#9e9e9e;">
            <span style="width:12px;height:12px;background:#9e9e9e;border-radius:3px;display:inline-block;"></span> Selesai
          </span>
        </div>
      </div>

      <div class="agenda-list" style="margin-top:20px;">
        <?php foreach ($events as $event):
          $status = getEventStatus($event['date'] ?? '');

          // Parse date for display
          $ts = strtotime($event['date'] ?? '');
          $dayNum = $ts ? date('d', $ts) : ($event['date'] ?? '');
          $monthStr = $ts ? date('M', $ts) : '';
          $dayName  = $event['day'] ?? '';

          $statusLabel = match($status) {
            'ongoing'  => '<span class="agenda-status status-ongoing"><i class="fas fa-circle" style="font-size:0.5rem;"></i> Berlangsung</span>',
            'done'     => '<span class="agenda-status status-done"><i class="fas fa-check-circle" style="font-size:0.7rem;"></i> Selesai</span>',
            default    => '<span class="agenda-status status-upcoming"><i class="fas fa-clock" style="font-size:0.65rem;"></i> Akan Datang</span>',
          };

          // Google Calendar link
          $gcTitle = urlencode($event['title'] ?? '');
          $gcDate  = $ts ? date('Ymd', $ts) : '';
          $gcLoc   = urlencode($event['location'] ?? '');
          $gcLink  = "https://calendar.google.com/calendar/render?action=TEMPLATE&text={$gcTitle}&dates={$gcDate}/{$gcDate}&location={$gcLoc}";
        ?>
          <article class="agenda-item status-<?php echo $status; ?> reveal">
            <div class="agenda-date-box">
              <span class="day"><?php echo htmlspecialchars($dayName, ENT_QUOTES, 'UTF-8'); ?></span>
              <span class="num"><?php echo $dayNum; ?></span>
              <span class="month"><?php echo $monthStr; ?></span>
            </div>
            <div class="agenda-detail">
              <div class="agenda-meta">
                <span class="agenda-cat">
                  <i class="fas fa-tag" style="margin-right:4px;"></i>
                  <?php echo htmlspecialchars($event['category'], ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <span class="agenda-time">
                  <i class="fas fa-clock"></i>
                  <?php echo htmlspecialchars($event['time'], ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <?php echo $statusLabel; ?>
              </div>
              <h3><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
              <p><?php echo htmlspecialchars($event['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
              <div class="agenda-location-row">
                <i class="fas fa-map-marker-alt"></i>
                <?php echo htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8'); ?>
              </div>
              <div class="agenda-actions">
                <?php if ($status === 'upcoming'): ?>
                  <a href="<?php echo $gcLink; ?>" target="_blank" rel="noopener" class="btn-cal">
                    <i class="fas fa-calendar-plus"></i> Tambah ke Kalender
                  </a>
                <?php endif; ?>
                <button class="btn-cal" onclick="shareAgenda('<?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars($event['date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>')">
                  <i class="fas fa-share-alt"></i> Bagikan
                </button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>

<script>
// Countdown Timer
<?php if ($nearestEvent): ?>
(function() {
  const target = new Date('<?php echo date('Y-m-d', $nearestTs); ?>T00:00:00').getTime();

  function updateCountdown() {
    const diff = target - Date.now();
    if (diff <= 0) {
      document.getElementById('countdown-timer').innerHTML = '<span style="font-size:1.1rem;color:#d4f5d4;font-weight:700;">Kegiatan sedang berlangsung! 🎉</span>';
      return;
    }
    const d = Math.floor(diff / 86400000);
    const h = Math.floor((diff % 86400000) / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    const s = Math.floor((diff % 60000) / 1000);

    document.getElementById('cd-days').textContent  = String(d).padStart(2, '0');
    document.getElementById('cd-hours').textContent = String(h).padStart(2, '0');
    document.getElementById('cd-mins').textContent  = String(m).padStart(2, '0');
    document.getElementById('cd-secs').textContent  = String(s).padStart(2, '0');
  }

  updateCountdown();
  setInterval(updateCountdown, 1000);
})();
<?php endif; ?>

// Share Agenda
function shareAgenda(title, date) {
  const text = `Agenda Kegiatan Disbunda Sulut:\n📅 ${title}\n🗓️ ${date}\n\nKunjungi: ${window.location.href}`;
  if (navigator.share) {
    navigator.share({ title: 'Agenda - ' + title, text });
  } else {
    navigator.clipboard.writeText(text).then(() => {
      alert('Info agenda berhasil disalin ke clipboard!');
    });
  }
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
