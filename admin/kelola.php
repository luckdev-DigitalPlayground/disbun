<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$userInfo = getUserInfo();
$isAdminDaerah = isAdminDaerah();
$role = $userInfo['role'] ?? '';
$pageTitle = 'Kelola Data & Fitur Sistem';

$manageCards = [
    [
        'title' => 'Dashboard KPI',
        'description' => 'Lihat KPI, rekap komoditas, dan laporan ringkasan statistik admin.',
        'url' => 'kpi-dashboard.php',
        'icon' => 'fas fa-chart-line',
        'category' => 'Analitik',
        'color' => 'green'
    ],
    [
        'title' => 'Data Perkebunan',
        'description' => 'Kelola data perkebunan, komoditas, lokasi, dan informasi wilayah.',
        'url' => 'perkebunan-manage.php',
        'icon' => 'fas fa-seedling',
        'category' => 'Data Utama',
        'color' => 'teal'
    ],
    [
        'title' => 'Monitoring Kegiatan',
        'description' => 'Pantau jadwal, progres, dan status kegiatan lapangan petugas.',
        'url' => 'kegiatan-manage.php',
        'icon' => 'fas fa-list-check',
        'category' => 'Operasional',
        'color' => 'gold'
    ],
    [
        'title' => 'Kelola Berita',
        'description' => 'Tambah, sunting, dan atur berita yang terbit di portal publik.',
        'url' => 'berita-manage.php',
        'icon' => 'fas fa-newspaper',
        'category' => 'Publikasi',
        'color' => 'blue'
    ],
    [
        'title' => 'Kelola Konten Website',
        'description' => 'Atur agenda kegiatan, FAQ, dan informasi pendukung website.',
        'url' => 'website-content.php',
        'icon' => 'fas fa-cubes',
        'category' => 'Konten',
        'color' => 'purple'
    ],
    [
        'title' => 'Kelola Galeri',
        'description' => 'Unggah dan urutkan foto-foto kegiatan atau dokumentasi dinas.',
        'url' => 'galeri-manage.php',
        'icon' => 'fas fa-images',
        'category' => 'Media',
        'color' => 'pink'
    ],
];

if (isSuperAdmin()) {
    $manageCards[] = [
        'title' => 'Kelola User',
        'description' => 'Atur akun admin, hak akses pengguna, dan manajemen peran.',
        'url' => 'admin-manage.php',
        'icon' => 'fas fa-users-gear',
        'category' => 'Pengaturan',
        'color' => 'red'
    ];
}

if ($isAdminDaerah) {
    $manageCards = array_filter($manageCards, function($card) {
        return in_array($card['url'], ['perkebunan-manage.php', 'kegiatan-manage.php', 'website-content.php', 'berita-manage.php']);
    });
    $manageCards = array_values($manageCards);
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> – Disbunda Sulut</title>
    <meta name="description" content="Pusat pengelolaan data dan fitur admin Dinas Perkebunan Sulawesi Utara" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css" />
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --sidebar-w:  256px;
            --topbar-h:   64px;
            --bg:         #0b1e12;
            --bg-card:    rgba(255,255,255,0.035);
            --bg-card-h:  rgba(255,255,255,0.06);
            --border:     rgba(255,255,255,0.07);
            --border-g:   rgba(76,175,112,0.25);
            --green-400:  #4caf70;
            --green-500:  #2f8f46;
            --green-600:  #236b35;
            --green-700:  #1a5029;
            --gold:       #e8c55a;
            --text:       #e8f2e9;
            --text-muted: #7a957c;
            --radius:     16px;
            --radius-sm:  10px;
            --shadow-g:   0 10px 30px rgba(47,143,70,0.2);
        }

        html, body {
            font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ══ LAYOUT ══════════════════════════════════ */
        .admin-layout {
            display: grid;
            grid-template-columns: var(--sidebar-w) 1fr;
            min-height: 100vh;
            align-items: start;
        }

        /* ══ TOPBAR ══════════════════════════════════ */
        .topbar {
            position: fixed;
            top: 0; left: var(--sidebar-w); right: 0;
            height: var(--topbar-h);
            background: rgba(11,30,18,0.88);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            z-index: 100;
            gap: 16px;
        }

        .topbar-left { display: flex; flex-direction: column; gap: 2px; }

        .topbar-eyebrow {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--green-400);
        }

        .topbar-title {
            font-size: 1rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.02em;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .topbar-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            font-size: 0.83rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 1px solid var(--border);
            background: rgba(255,255,255,0.05);
            color: var(--text);
            font-family: inherit;
        }

        .topbar-btn:hover {
            background: rgba(255,255,255,0.1);
            color: #fff;
            transform: translateY(-1px);
        }

        /* ══ MAIN ════════════════════════════════════ */
        .admin-main {
            grid-column: 2;
            padding: calc(var(--topbar-h) + 32px) 32px 48px;
            position: relative;
            min-height: 100vh;
        }

        .admin-main::before {
            content: '';
            position: fixed;
            top: 0; left: var(--sidebar-w); right: 0; bottom: 0;
            background:
                radial-gradient(ellipse 60% 50% at 80% 10%, rgba(47,143,70,0.06) 0%, transparent 70%),
                radial-gradient(ellipse 40% 40% at 10% 80%, rgba(76,175,112,0.04) 0%, transparent 60%);
            pointer-events: none;
            z-index: 0;
        }

        .admin-main > * { position: relative; z-index: 1; }

        /* ══ PAGE HEADER ═════════════════════════════ */
        .page-header {
            margin-bottom: 32px;
        }

        .page-header h1 {
            font-size: 1.65rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.025em;
            line-height: 1.2;
        }

        .page-header p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-top: 4px;
        }

        /* ══ MANAGE GRID ═════════════════════════════ */
        .manage-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .manage-card {
            display: flex;
            flex-direction: column;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            text-decoration: none;
            color: var(--text);
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
        }

        .manage-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 3px;
            background: var(--card-accent, var(--green-500));
            opacity: 0.7;
            transition: height 0.2s ease, opacity 0.2s ease;
        }

        .manage-card:hover {
            background: var(--bg-card-h);
            border-color: var(--border-g);
            transform: translateY(-4px);
            box-shadow: var(--shadow-g);
        }

        .manage-card:hover::before {
            height: 4px;
            opacity: 1;
        }

        .card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .card-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: transform 0.25s ease;
        }

        .manage-card:hover .card-icon {
            transform: scale(1.08) rotate(-4deg);
        }

        /* Color thematic icons */
        .card-icon--green    { background: rgba(47,143,70,0.18);  color: #6ddb84; --card-accent: #2f8f46; }
        .card-icon--teal     { background: rgba(79,209,197,0.18); color: #4fd1c5; --card-accent: #319795; }
        .card-icon--gold     { background: rgba(232,197,90,0.18); color: #e8c55a; --card-accent: #d69e2e; }
        .card-icon--blue     { background: rgba(99,179,237,0.18); color: #63b3ed; --card-accent: #3182ce; }
        .card-icon--purple   { background: rgba(183,148,244,0.18);color: #b794f4; --card-accent: #805ad5; }
        .card-icon--pink     { background: rgba(246,135,179,0.18);color: #f687b3; --card-accent: #d53f8c; }
        .card-icon--orange   { background: rgba(246,173,85,0.18); color: #f6ad55; --card-accent: #dd6b20; }
        .card-icon--cyan     { background: rgba(56,178,172,0.18); color: #38b2ac; --card-accent: #00a3c4; }
        .card-icon--whatsapp { background: rgba(37,211,102,0.18); color: #25d366; --card-accent: #25d366; }
        .card-icon--red      { background: rgba(254,178,178,0.18);color: #fc8181; --card-accent: #e53e3e; }

        .card-category {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 99px;
            background: rgba(255,255,255,0.06);
            color: var(--text-muted);
            border: 1px solid var(--border);
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .card-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 8px;
            letter-spacing: -0.01em;
        }

        .card-desc {
            font-size: 0.86rem;
            color: var(--text-muted);
            line-height: 1.6;
            flex: 1;
            margin-bottom: 18px;
        }

        .card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 14px;
            border-top: 1px solid var(--border);
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--green-400);
            transition: color 0.2s ease;
        }

        .manage-card:hover .card-footer {
            color: #fff;
        }

        .card-arrow {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px; height: 28px;
            border-radius: 50%;
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border);
            transition: all 0.25s ease;
        }

        .manage-card:hover .card-arrow {
            background: var(--green-500);
            border-color: var(--green-500);
            color: #fff;
            transform: translateX(4px);
        }

        /* ══ ANIMATIONS ══════════════════════════════ */
        .fade-up {
            opacity: 0;
            transform: translateY(18px);
            animation: fadeUp 0.45s ease forwards;
        }

        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }

        .d1 { animation-delay: 0.04s; }
        .d2 { animation-delay: 0.08s; }
        .d3 { animation-delay: 0.12s; }
        .d4 { animation-delay: 0.16s; }
        .d5 { animation-delay: 0.20s; }
        .d6 { animation-delay: 0.24s; }

        /* ══ RESPONSIVE ══════════════════════════════ */
        @media (max-width: 768px) {
            :root { --sidebar-w: 0px; }
            .admin-layout { grid-template-columns: 1fr; }
            .topbar { left: 0; padding: 0 16px; }
            .admin-main { padding: calc(var(--topbar-h) + 20px) 16px 40px; }
            .manage-grid { grid-template-columns: 1fr; gap: 14px; }
        }
    </style>
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <!-- ══ TOPBAR ══ -->
    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-eyebrow">Pusat Akses Sistem</div>
            <div class="topbar-title">Kelola Data</div>
        </div>
        <div class="topbar-right">
            <a href="dashboard.php" class="topbar-btn">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- ══ MAIN ══ -->
    <main class="admin-main">

        <!-- Page Header -->
        <div class="page-header fade-up d1">
            <h1>Kelola Data &amp; Modul Sistem</h1>
            <p>Pilih modul pengelolaan di bawah ini untuk mengakses fitur kontrol sistem Disbunda Sulut.</p>
        </div>

        <!-- ── MANAGE CARDS GRID ── -->
        <div class="manage-grid">
            <?php foreach ($manageCards as $idx => $card): ?>
                <?php
                $colorClass = 'card-icon--' . ($card['color'] ?? 'green');
                $delayClass = 'd' . min(6, ($idx % 6) + 1);
                ?>
                <a href="<?php echo htmlspecialchars($card['url'], ENT_QUOTES, 'UTF-8'); ?>" class="manage-card fade-up <?php echo $delayClass; ?>">
                    <div class="card-top">
                        <div class="card-icon <?php echo $colorClass; ?>">
                            <i class="<?php echo htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                        </div>
                        <span class="card-category"><?php echo htmlspecialchars($card['category'] ?? 'Modul', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <h3 class="card-title"><?php echo htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="card-desc"><?php echo htmlspecialchars($card['description'], ENT_QUOTES, 'UTF-8'); ?></p>

                    <div class="card-footer">
                        <span>Akses Modul</span>
                        <div class="card-arrow"><i class="fas fa-chevron-right" style="font-size:0.75rem;"></i></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

    </main><!-- /.admin-main -->
</div><!-- /.admin-layout -->
</body>
</html>
