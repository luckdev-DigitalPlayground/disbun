<?php
/**
 * Admin Sidebar - Reusable Component
 * Include this file di setiap halaman admin untuk konsistensi menu
 * 
 * Usage: <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>
 */

// Tentukan halaman aktif berdasarkan nama file
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? null;
$daerah = $_SESSION['daerah'] ?? '';

// Definisi menu items berdasarkan role
$role_petugas = defined('ROLE_PETUGAS') ? ROLE_PETUGAS : 'petugas';
$role_admin_daerah = defined('ROLE_ADMIN_DAERAH') ? ROLE_ADMIN_DAERAH : 'admin_daerah';

// Hitung laporan baru untuk badge petugas
$sidebar_badge_baru = 0;
if ($role === $role_petugas && isset($_SESSION['user_id'])) {
    try {
        $sidebar_badge_baru = count(DatabaseMySQL::getKendalaBaruForPetugas(intval($_SESSION['user_id']), 999));
    } catch (Exception $e) { $sidebar_badge_baru = 0; }
}

// Hitung pengaduan baru untuk badge admin
$sidebar_badge_pengaduan = 0;
$sidebar_badge_laporan = 0;
if ($role !== $role_petugas) {
    try {
        if ($role === $role_admin_daerah) {
            $sidebar_badge_pengaduan = DatabaseMySQL::countPengaduanBaru($daerah);
            $sidebar_badge_laporan = DatabaseMySQL::countLaporanPetugasBaru($daerah);
        } else {
            $sidebar_badge_pengaduan = DatabaseMySQL::countPengaduanBaru();
            $sidebar_badge_laporan = DatabaseMySQL::countLaporanPetugasBaru();
        }
    } catch (Exception $e) { 
        $sidebar_badge_pengaduan = 0; 
        $sidebar_badge_laporan = 0;
    }
}

if ($role === $role_petugas) {
    $menuItems = [
        ['url' => 'petugas-dashboard.php', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard', 'badge' => $sidebar_badge_baru],
        ['url' => 'sig-peta.php',          'icon' => 'fas fa-map-marked-alt', 'label' => 'Peta SIG'],
        ['url' => 'petugas-tugas.php',     'icon' => 'fas fa-tasks',          'label' => 'Laporan Kendala', 'badge' => $sidebar_badge_baru],
        ['url' => 'logout.php',            'icon' => 'fas fa-sign-out-alt',   'label' => 'Logout'],
    ];
} elseif ($role === $role_admin_daerah) {
    $menuItems = [
        ['url' => 'dashboard.php',              'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
        ['url' => 'kpi-dashboard.php',          'icon' => 'fas fa-chart-line',     'label' => 'Dashboard KPI'],
        ['url' => 'kelola.php',                 'icon' => 'fas fa-seedling',       'label' => 'Kelola Data'],
        ['url' => 'sig-peta.php',               'icon' => 'fas fa-map-marked-alt', 'label' => 'Visualisasi Peta'],    
        ['url' => 'laporan-petugas-manage.php', 'icon' => 'fas fa-clipboard-check','label' => 'Laporan Petugas', 'badge' => $sidebar_badge_laporan],
        ['url' => 'pengaduan-manage.php',       'icon' => 'fas fa-comments',       'label' => 'Aspirasi & Pengaduan', 'badge' => $sidebar_badge_pengaduan],
        ['url' => 'logout.php',                 'icon' => 'fas fa-sign-out-alt',   'label' => 'Logout'],
    ];
} else {
    $menuItems = [
        ['url' => 'dashboard.php',              'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
        ['url' => 'kpi-dashboard.php',          'icon' => 'fas fa-chart-line',     'label' => 'Dashboard KPI'],
        ['url' => 'kelola.php',                 'icon' => 'fas fa-seedling',       'label' => 'Kelola Data'],
        ['url' => 'sig-peta.php',               'icon' => 'fas fa-map-marked-alt', 'label' => 'Peta SIG'],
        ['url' => 'laporan-petugas-manage.php', 'icon' => 'fas fa-clipboard-check','label' => 'Laporan Petugas', 'badge' => $sidebar_badge_laporan],
        ['url' => 'pengaduan-manage.php',       'icon' => 'fas fa-comments',       'label' => 'Aspirasi & Pengaduan', 'badge' => $sidebar_badge_pengaduan],
        ['url' => 'logout.php',                 'icon' => 'fas fa-sign-out-alt',   'label' => 'Logout'],
    ];
}

// Filter menu yang ditampilkan (hide certain pages dari sidebar)
$visibleMenuItems = array_filter($menuItems, function($item) {
    if (isset($item['hidden']) && $item['hidden']) return false;
    if (isset($item['required_role'])) {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== $item['required_role']) {
            return false;
        }
    }
    return true;
});
?>

<style>
    .admin-sidebar {
        background: linear-gradient(180deg, #0f2818 0%, #163a22 100%);
        color: #eef8ef;
        padding: 18px 14px;
        position: sticky;
        top: 0;
        max-height: 100vh;
        overflow-y: auto;
        border-right: 1px solid rgba(141, 214, 149, 0.1);
        box-shadow: inset -1px 0 0 rgba(255,255,255,.03), 0 10px 24px rgba(0,0,0,.18);
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.15) transparent;
    }

    /* Custom Transparent Scrollbar for Admin Sidebar */
    .admin-sidebar::-webkit-scrollbar {
        width: 5px;
    }
    .admin-sidebar::-webkit-scrollbar-track {
        background: transparent;
    }
    .admin-sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.15);
        border-radius: 10px;
        transition: background 0.2s ease;
    }
    .admin-sidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.35);
    }

    .admin-sidebar-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px 16px;
        border-bottom: 1px solid rgba(210, 235, 213, 0.1);
    }

    .admin-sidebar-brand__icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: linear-gradient(135deg, #2f8f46, #5ab86c);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.18);
    }

    .brand-dot {
        width: 10px;
        height: 10px;
        background: #eef8ef;
        display: inline-block;
        border-radius: 50%;
        margin: 0 3px;
    }

    .brand-dot--small {
        width: 6px;
        height: 6px;
        opacity: 0.8;
    }

    .admin-sidebar-brand__text span {
        display: block;
        font-size: 0.78rem;
        color: #b8d7bb;
        text-transform: uppercase;
        letter-spacing: 0.18em;
    }

    .admin-sidebar-brand__text strong {
        display: block;
        font-size: 1rem;
        color: #fff;
    }

    .admin-sidebar-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        margin: 14px 0 10px;
        padding: 10px 12px;
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        color: #eef8ef;
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 600;
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .admin-sidebar-back:hover {
        background: rgba(90, 184, 108, 0.18);
        transform: translateY(-1px);
    }

    .admin-sidebar-user {
        padding: 10px 12px 14px;
        color: #cfe7d0;
        font-size: 0.9rem;
        border-bottom: 1px solid rgba(210, 235, 213, 0.08);
        margin-bottom: 10px;
    }

    .admin-sidebar nav {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .admin-sidebar nav a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 12px;
        border-radius: 12px;
        color: #d8ead8;
        text-decoration: none;
        font-size: 0.94rem;
        font-weight: 500;
        transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
    }

    .admin-sidebar nav a:hover,
    .admin-sidebar nav a.active {
        background: linear-gradient(90deg, rgba(47, 143, 70, 0.28), rgba(90, 184, 108, 0.16));
        color: #fff;
        transform: translateX(2px);
    }

    @media (max-width: 768px) {
        .admin-sidebar {
            position: relative;
            max-height: none;
        }
    }

    .sidebar-badge {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 18px; height: 18px; border-radius: 99px;
        background: #ff5252; color: #fff; font-size: 0.65rem;
        font-weight: 800; padding: 0 5px; margin-left: auto;
        animation: pulse-badge 2s ease-in-out infinite;
    }
    @keyframes pulse-badge {
        0%, 100% { box-shadow: 0 0 0 0 rgba(255, 82, 82, 0.4); }
        50% { box-shadow: 0 0 0 4px rgba(255, 82, 82, 0); }
    }

    .sidebar-role-chip {
        display: inline-flex; align-items: center; gap: 5px;
        background: rgba(140, 235, 127, 0.1); border: 1px solid rgba(140, 235, 127, 0.25);
        color: #8ceb7f; border-radius: 99px; font-size: 0.7rem;
        padding: 2px 9px; font-weight: 600; letter-spacing: 0.3px;
        margin-top: 4px;
    }
</style>

<aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
        <div class="admin-sidebar-brand__icon">
            <?php if ($role === 'petugas'): ?>
                <i class="fas fa-hard-hat" style="color:#8ceb7f; font-size:1.1rem;"></i>
            <?php else: ?>
                <span class="brand-dot"></span>
                <span class="brand-dot brand-dot--small"></span>
            <?php endif; ?>
        </div>
        <div class="admin-sidebar-brand__text">
            <span><?php echo $role === 'petugas' ? 'Petugas' : 'Admin'; ?></span>
            <strong>DISBUN</strong>
            <?php if ($role === 'petugas'): ?>
                <div class="sidebar-role-chip"><i class="fas fa-shield-alt"></i> Lapangan</div>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($role === 'petugas'): ?>
        <a href="petugas-dashboard.php" class="admin-sidebar-back">← Dashboard</a>
    <?php else: ?>
        <a href="dashboard.php" class="admin-sidebar-back">← Kembali</a>
    <?php endif; ?>
    <a href="../index.php" class="admin-sidebar-back" style="background: rgba(47, 143, 70, 0.15); border-color: rgba(47, 143, 70, 0.3); color: #8ceb7f;"><i class="fas fa-external-link-alt" style="margin-right: 4px;"></i> Website Publik</a>
    <div class="admin-sidebar-user">
        <span><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
    <nav>
        <?php foreach ($visibleMenuItems as $item): ?>
            <?php 
            $menuUrl = $item['url'];
            $menuPath = basename(parse_url($menuUrl, PHP_URL_PATH));
            $isActive = $currentPage === $menuPath;
            $activeClass = $isActive ? 'active' : '';
            $menuIcon = $item['icon'] ?? 'fas fa-circle';
            $menuBadge = isset($item['badge']) && $item['badge'] > 0 ? $item['badge'] : 0;
            ?>
            <a href="<?php echo htmlspecialchars($menuUrl, ENT_QUOTES, 'UTF-8'); ?>" 
               class="<?php echo $activeClass; ?>" style="justify-content: flex-start;">
                <i class="<?php echo htmlspecialchars($menuIcon, ENT_QUOTES, 'UTF-8'); ?>" style="width:18px; text-align:center; opacity:0.75;"></i>
                <span style="flex:1;"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php if ($menuBadge > 0): ?>
                    <span class="sidebar-badge"><?php echo min($menuBadge, 99); ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
