<?php
require __DIR__ . '/includes/config.php';
requireLogin();
requireSuperAdmin();

$users = USE_MYSQL ? DatabaseMySQL::getAllUsers() : [];
$message = '';

// Handle add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    if (USE_MYSQL) {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $email = trim($_POST['email'] ?? '');
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $role = $_POST['role'] ?? 'admin_daerah';
        $daerah = !empty($_POST['daerah']) ? $_POST['daerah'] : null;
        $no_hp = trim($_POST['no_hp'] ?? '');

        if ($username && $password && $email && $nama_lengkap) {
            if (DatabaseMySQL::createUser($username, $password, $email, $nama_lengkap, $role, $daerah, $no_hp)) {
                $message = 'User berhasil ditambahkan!';
                $users = DatabaseMySQL::getAllUsers();
            } else {
                $message = 'Gagal menambahkan user. Username mungkin sudah ada.';
            }
        } else {
            $message = 'Semua field harus diisi!';
        }
    }
}

// Handle edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_user') {
    if (USE_MYSQL) {
        $id = intval($_POST['user_id'] ?? 0);
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? '';
        $daerah = !empty($_POST['daerah']) ? $_POST['daerah'] : null;
        $no_hp = trim($_POST['no_hp'] ?? '');
        
        if ($id > 0 && $nama_lengkap && $email && $role) {
            if (DatabaseMySQL::updateUser($id, $nama_lengkap, $email, $role, $daerah, $no_hp)) {
                $message = 'User berhasil diperbarui!';
                $users = DatabaseMySQL::getAllUsers();
            } else {
                $message = 'Gagal memperbarui data user.';
            }
        } else {
            $message = 'Data input tidak lengkap!';
        }
    }
}

// Handle reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    if (USE_MYSQL) {
        $id = intval($_POST['user_id'] ?? 0);
        $new_password = $_POST['new_password'] ?? '';
        
        if ($id > 0 && $new_password) {
            if (DatabaseMySQL::resetUserPassword($id, $new_password)) {
                $message = 'Password user berhasil di-reset!';
                $users = DatabaseMySQL::getAllUsers();
            } else {
                $message = 'Gagal mereset password.';
            }
        } else {
            $message = 'Password baru harus diisi!';
        }
    }
}

// Handle deactivate user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'deactivate') {
    if (USE_MYSQL) {
        $user_id = intval($_POST['user_id']);
        if ($user_id > 0) {
            DatabaseMySQL::deactivateUser($user_id);
            $message = 'User berhasil dinonaktifkan!';
            $users = DatabaseMySQL::getAllUsers();
        }
    }
}

// Handle activate user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'activate') {
    if (USE_MYSQL) {
        $user_id = intval($_POST['user_id']);
        if ($user_id > 0) {
            DatabaseMySQL::activateUser($user_id);
            $message = 'User berhasil diaktifkan kembali!';
            $users = DatabaseMySQL::getAllUsers();
        }
    }
}

// Handle delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_user') {
    if (USE_MYSQL) {
        $user_id = intval($_POST['user_id']);
        if ($user_id > 0) {
            if (DatabaseMySQL::deleteUser($user_id)) {
                $message = 'User berhasil dihapus secara permanen!';
                $users = DatabaseMySQL::getAllUsers();
            } else {
                $message = 'Gagal menghapus user.';
            }
        }
    }
}

// Search & Filter Logic
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$filterRole = isset($_GET['filter_role']) ? trim($_GET['filter_role']) : '';

$totalCount = count($users);
$activeCount = count(array_filter($users, fn($u) => $u['is_active']));
$inactiveCount = $totalCount - $activeCount;

if (!empty($searchQuery) || !empty($filterRole)) {
    $users = array_filter($users, function($user) use ($searchQuery, $filterRole) {
        $matchSearch = true;
        $matchRole = true;
        
        if (!empty($searchQuery)) {
            $matchSearch = stripos($user['username'], $searchQuery) !== false ||
                          stripos($user['nama_lengkap'], $searchQuery) !== false ||
                          stripos($user['email'], $searchQuery) !== false;
        }
        
        if (!empty($filterRole)) {
            $matchRole = $user['role'] === $filterRole;
        }
        
        return $matchSearch && $matchRole;
    });
    $users = array_values($users);
}

$pageTitle = 'Kelola User Admin';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css" />
    
    <style>
        .admin-layout { display: grid; grid-template-columns: 240px minmax(0, 1fr); min-height: 100vh; }
        .admin-main {
            background: linear-gradient(135deg, #0d1e13 0%, #15321f 100%);
            background-attachment: fixed;
            padding: 40px;
            position: relative;
            color: #fff;
            min-width: 0;
        }
        .admin-main::before {
            content: ''; position: fixed; top: 0; left: 240px; right: 0; bottom: 0;
            background: radial-gradient(circle at 10% 20%, rgba(79, 195, 98, 0.04) 0%, transparent 60%);
            pointer-events: none; z-index: 1;
        }
        .admin-main > * { position: relative; z-index: 2; }
        
        .page-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 28px; flex-wrap: wrap; gap: 16px;
        }
        .page-header h1 {
            font-size: 1.8rem; font-weight: 700; margin: 0;
            letter-spacing: -0.5px;
            color: #fff;
        }
        
        /* Minimal Stats Summary */
        .stats-summary {
            display: flex; gap: 20px; align-items: center;
            margin-bottom: 24px; font-size: 0.88rem; color: rgba(255,255,255,0.6);
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.06);
            padding: 10px 20px; border-radius: 99px; width: fit-content;
        }
        .stats-summary strong { color: #fff; font-weight: 700; margin-left: 4px; }
        .stats-summary .dot { color: rgba(255,255,255,0.2); }
        .stats-summary .active-color { color: #8ceb7f; }
        .stats-summary .inactive-color { color: #ff6b6b; }

        /* Minimal Card Table */
        .content-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        /* Search & Filter Toolbar */
        .toolbar {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex; justify-content: space-between; align-items: center;
            gap: 16px; flex-wrap: wrap;
        }
        .toolbar-form { display: flex; gap: 12px; align-items: center; flex: 1; }
        
        /* Search Wrapper and Inputs */
        .search-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            flex: 1;
            max-width: 400px;
        }
        .search-wrapper .search-icon {
            position: absolute;
            left: 16px;
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.88rem;
            pointer-events: none;
            transition: color 0.2s ease;
            z-index: 3;
        }
        
        /* High specificity to override style.css global inputs */
        input[type="text"].form-control,
        select.form-control {
            background: rgba(255, 255, 255, 0.06) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: #fff !important; 
            border-radius: 30px !important; 
            padding: 10px 16px !important;
            font-size: 0.88rem; 
            outline: none; 
            transition: all 0.3s ease;
            font-family: inherit;
        }
        .search-wrapper input[type="text"].search-input {
            padding-left: 42px !important;
            width: 100%;
        }
        input[type="text"].form-control:focus,
        select.form-control:focus {
            border-color: #8ceb7f !important;
            background: rgba(255, 255, 255, 0.1) !important;
            box-shadow: 0 0 0 3px rgba(140, 235, 127, 0.2), inset 0 1px 2px rgba(0,0,0,0.2) !important;
        }
        .search-wrapper input[type="text"].search-input:focus ~ .search-icon {
            color: #8ceb7f;
        }
        input[type="text"].form-control::placeholder { 
            color: rgba(255, 255, 255, 0.45) !important; 
        }
        .form-control option { background: #15321f; color: #fff; }

        .search-input { min-width: 260px; }
        .select-filter { min-width: 160px; }
        
        /* Adjusting buttons in toolbar to be rounded & match the input height */
        .toolbar-form .btn {
            border-radius: 30px !important;
            padding: 9px 20px;
            font-weight: 600;
        }

        /* Buttons */
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 18px; border-radius: 8px; font-weight: 600;
            font-size: 0.88rem; cursor: pointer; border: none;
            transition: all 0.2s ease; text-decoration: none;
            font-family: inherit;
        }
        .btn-primary {
            background: #2f8f46; color: #fff;
        }
        .btn-primary:hover {
            background: #3fa658;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(47, 143, 70, 0.25);
        }
        .btn-outline {
            background: transparent; border: 1px solid rgba(255,255,255,0.25); color: #fff;
        }
        .btn-outline:hover {
            background: rgba(255,255,255,0.08);
            border-color: rgba(255,255,255,0.4);
        }
        .btn-secondary {
            background: rgba(255, 255, 255, 0.05); color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        .btn-sm { padding: 6px 12px; font-size: 0.78rem; border-radius: 6px; }

        .message {
            padding: 12px 18px; border-radius: 12px; margin-bottom: 20px;
            font-weight: 600; display: flex; align-items: center; gap: 8px; font-size: 0.9rem;
        }
        .message-success { background: rgba(79,195,98,.15); border: 1px solid rgba(79,195,98,.3); color: #4fc362; }
        .message-error { background: rgba(255,82,82,.15); border: 1px solid rgba(255,82,82,.3); color: #ff5252; }

        /* Table styles */
        .table-wrap { overflow-x: auto; }
        .table { 
            width: 100%; 
            border-collapse: separate; 
            border-spacing: 0 10px; 
            text-align: left; 
        }
        .table th {
            padding: 12px 24px; font-size: 0.78rem; font-weight: 600;
            color: rgba(255,255,255,0.5); text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: none;
        }
        .table td {
            padding: 16px 24px; font-size: 0.88rem;
            color: rgba(255,255,255,0.85); vertical-align: middle;
            background: rgba(255, 255, 255, 0.02);
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            transition: all 0.2s ease;
        }
        .table td:first-child {
            border-left: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 12px 0 0 12px;
        }
        .table td:last-child {
            border-right: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 0 12px 12px 0;
        }
        .table tbody tr { transition: all 0.2s ease; }
        .table tbody tr:hover td { 
            background: rgba(255, 255, 255, 0.05); 
            border-color: rgba(140, 235, 127, 0.25);
        }

        /* Minimal Badges & Status */
        .badge-role {
            font-size: 0.78rem; font-weight: 500;
            color: rgba(255,255,255,0.85);
            display: inline-flex; align-items: center; gap: 6px;
        }
        .badge-role i { color: #5ab86c; font-size: 0.8rem; }
        
        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 0.78rem;
            font-weight: 600;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .status-badge::before {
            content: '';
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }
        .status-badge.active {
            background: rgba(140, 235, 127, 0.08);
            border-color: rgba(140, 235, 127, 0.3);
            color: #8ceb7f;
        }
        .status-badge.active::before {
            background-color: #8ceb7f;
            box-shadow: 0 0 6px #8ceb7f;
        }
        .status-badge.inactive {
            background: rgba(255, 107, 107, 0.08);
            border-color: rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
        }
        .status-badge.inactive::before {
            background-color: #ff6b6b;
            box-shadow: 0 0 6px #ff6b6b;
        }

        /* Actions buttons styles */
        .actions-cell { display: flex; gap: 8px; align-items: center; justify-content: center; flex-wrap: nowrap; white-space: nowrap; }
        .action-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.03);
            color: rgba(255, 255, 255, 0.6);
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 0.82rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .action-icon-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.25);
            color: #fff;
        }
        .action-icon-btn.edit:hover {
            background: rgba(100, 181, 246, 0.15);
            border-color: rgba(100, 181, 246, 0.4);
            color: #64b5f6;
        }
        .action-icon-btn.reset:hover {
            background: rgba(255, 193, 7, 0.15);
            border-color: rgba(255, 193, 7, 0.4);
            color: #ffc107;
        }
        .action-icon-btn.deactivate:hover {
            background: rgba(255, 82, 82, 0.15);
            border-color: rgba(255, 82, 82, 0.4);
            color: #ff5252;
        }
        .action-icon-btn.activate:hover {
            background: rgba(140, 235, 127, 0.15);
            border-color: rgba(140, 235, 127, 0.4);
            color: #8ceb7f;
        }
        .action-icon-btn.delete:hover {
            background: rgba(255, 82, 82, 0.2);
            border-color: rgba(255, 82, 82, 0.4);
            color: #ff5252;
        }

        /* Dropdown Action Menu styling */
        .dropdown-action {
            position: relative;
            display: inline-block;
        }
        .dropdown-action-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.6);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .dropdown-action-btn:hover {
            background: rgba(90, 184, 108, 0.15);
            border-color: rgba(90, 184, 108, 0.3);
            color: #8ceb7f;
            transform: translateY(-1px);
        }
        .dropdown-action-menu {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            background: #112618;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            width: 190px;
            z-index: 100;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            padding: 6px 0;
        }
        .dropdown-action-menu.show {
            display: block;
            animation: dropFade 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        @keyframes dropFade {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .dropdown-action-menu button {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            background: transparent;
            border: none;
            padding: 10px 16px;
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.85rem;
            text-align: left;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            transition: all 0.15s ease;
        }
        .dropdown-action-menu button:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
        }
        .dropdown-action-menu button.danger-hover:hover {
            background: rgba(255, 82, 82, 0.1);
            color: #ff5252;
        }
        .dropdown-action-menu button.success-hover:hover {
            background: rgba(140, 235, 127, 0.1);
            color: #8ceb7f;
        }
        .dropdown-action-menu button i {
            width: 16px;
            text-align: center;
            font-size: 0.9rem;
        }
        .dropdown-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.08);
            margin: 6px 0;
        }

        /* Detail Table inside Modal */
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 0.9rem;
        }
        .detail-table tr {
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .detail-table tr:last-child {
            border-bottom: none;
        }
        .detail-table th, .detail-table td {
            padding: 12px 0;
            text-align: left;
            vertical-align: top;
        }
        .detail-table th {
            width: 35%;
            color: rgba(255, 255, 255, 0.5);
            font-weight: 500;
        }
        .detail-table td {
            color: #fff;
            font-weight: 600;
        }

        /* Modals style overrides */
        .modal-overlay {
            display: none; position: fixed; inset: 0; background: rgba(13,30,19,0.7);
            z-index: 1000; align-items: center; justify-content: center; padding: 20px;
            backdrop-filter: blur(8px); overflow-y: auto;
        }
        .modal-overlay.open { display: flex; }
        .modal {
            background: #112618; border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px; padding: 32px; width: 100%; max-width: 440px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3); color: #fff;
            position: relative; margin: auto;
        }
        .modal h2 { font-size: 1.25rem; font-weight: 600; margin-bottom: 24px; color: #fff; display: flex; align-items: center; gap: 8px; }
        .modal-close { position: absolute; top: 20px; right: 20px; background: none; border: none; color: rgba(255,255,255,0.4); font-size: 1.2rem; cursor: pointer; }
        .modal-close:hover { color: #fff; }

        .form-group { margin-bottom: 16px; display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-size: 0.82rem; font-weight: 600; color: rgba(255,255,255,0.6); }

        @media (max-width: 768px) {
            .admin-layout { grid-template-columns: 1fr; }
            .admin-main::before { left: 0; }
            .toolbar { flex-direction: column; align-items: stretch; }
            .toolbar-form { flex-direction: column; align-items: stretch; }
            .search-input { min-width: 0; }
            .select-filter { min-width: 0; }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <?php include __DIR__ . '/includes/admin-sidebar.php'; ?>

        <!-- Main Content -->
        <main class="admin-main">
            <div class="page-header">
                <div>
                    <h1>Manajemen Pengguna</h1>
                </div>
                <div style="display: flex; gap: 12px;">
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Tambah User
                    </button>
                    <a href="dashboard.php" class="btn btn-outline">Kembali</a>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="message message-<?php echo strpos($message, 'gagal') !== false || strpos($message, 'Gagal') !== false ? 'error' : 'success'; ?>">
                    <i class="fas <?php echo strpos($message, 'gagal') !== false || strpos($message, 'Gagal') !== false ? 'fa-circle-xmark' : 'fa-check-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <!-- Stats Summary -->
            <div class="stats-summary">
                <span>Total Akun: <strong><?php echo $totalCount; ?></strong></span>
                <span class="dot">·</span>
                <span class="active-color">Aktif: <strong><?php echo $activeCount; ?></strong></span>
                <span class="dot">·</span>
                <span class="inactive-color">Nonaktif: <strong><?php echo $inactiveCount; ?></strong></span>
            </div>

            <!-- Content Card -->
            <div class="content-card">
                <!-- Toolbar -->
                <div class="toolbar">
                    <form method="get" action="" class="toolbar-form">
                        <div class="search-wrapper">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" class="form-control search-input" placeholder="Cari nama, email..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                        </div>
                        <select name="filter_role" class="form-control select-filter">
                            <option value="">Semua Role</option>
                            <option value="super_admin" <?php echo $filterRole === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                            <option value="admin_daerah" <?php echo $filterRole === 'admin_daerah' ? 'selected' : ''; ?>>Admin Daerah</option>
                            <option value="petugas" <?php echo $filterRole === 'petugas' ? 'selected' : ''; ?>>Petugas</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
                        <?php if (!empty($searchQuery) || !empty($filterRole)): ?>
                            <a href="admin-manage.php" class="btn btn-outline btn-sm" style="padding: 5px 12px;"><i class="fas fa-rotate-left"></i> Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Table Wrap -->
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Hak Akses</th>
                                <th>Status</th>
                                <th style="width: 100px; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($users) > 0): ?>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                     <td><strong style="color: #fff;"><?php echo htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                     <td><?php echo htmlspecialchars($user['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></td>
                                     <td>
                                         <span class="badge-role">
                                             <?php if ($user['role'] === 'super_admin'): ?>
                                                 <i class="fas fa-crown" style="color: #ffd700;"></i>
                                             <?php elseif ($user['role'] === 'admin_daerah'): ?>
                                                 <i class="fas fa-map-location-dot"></i>
                                             <?php else: ?>
                                                 <i class="fas fa-user-gear"></i>
                                             <?php endif; ?>
                                             <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>
                                         </span>
                                     </td>
                                     <td>
                                         <span class="status-badge <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                             <?php echo $user['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                         </span>
                                     </td>
                                     <td style="text-align: center;">
                                         <div class="dropdown-action">
                                             <button class="dropdown-action-btn" title="Aksi" onclick="toggleActionMenu(event, <?php echo $user['id']; ?>)">
                                                 <i class="fas fa-ellipsis-v"></i>
                                             </button>
                                             <div class="dropdown-action-menu" id="action-menu-<?php echo $user['id']; ?>">
                                                 <button type="button" onclick="openDetailModal(<?php echo htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8'); ?>)">
                                                     <i class="fas fa-eye" style="color: #8ceb7f;"></i> Lihat Detail
                                                 </button>
                                                 <button type="button" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8'); ?>)">
                                                     <i class="fas fa-user-pen" style="color: #64b5f6;"></i> Edit Profil
                                                 </button>
                                                 <button type="button" onclick="openResetModal(<?php echo htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8'); ?>)">
                                                     <i class="fas fa-key" style="color: #ffa000;"></i> Reset Password
                                                 </button>
                                                 
                                                 <div class="dropdown-divider"></div>
                                                 
                                                 <?php if ($user['is_active']): ?>
                                                     <form method="post" action="" style="margin: 0;" onsubmit="return confirm('Nonaktifkan user ini?');">
                                                         <input type="hidden" name="action" value="deactivate">
                                                         <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                         <button type="submit" class="danger-hover">
                                                             <i class="fas fa-user-slash" style="color: #ff5252;"></i> Nonaktifkan
                                                         </button>
                                                     </form>
                                                 <?php else: ?>
                                                     <form method="post" action="" style="margin: 0;">
                                                         <input type="hidden" name="action" value="activate">
                                                         <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                         <button type="submit" class="success-hover">
                                                             <i class="fas fa-user-check" style="color: #8ceb7f;"></i> Aktifkan
                                                         </button>
                                                     </form>
                                                 <?php endif; ?>

                                                 <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                     <form method="post" action="" style="margin: 0;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus user secara permanen? Tindakan ini tidak dapat dibatalkan.');">
                                                         <input type="hidden" name="action" value="delete_user">
                                                         <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                         <button type="submit" class="danger-hover">
                                                             <i class="fas fa-trash-can" style="color: #ff5252;"></i> Hapus Permanen
                                                         </button>
                                                     </form>
                                                 <?php endif; ?>
                                             </div>
                                         </div>
                                     </td>
                                 </tr>
                                 <?php endforeach; ?>
                             <?php else: ?>
                                 <tr>
                                     <td colspan="5" style="padding: 48px; text-align: center; color: rgba(255,255,255,0.4);">
                                         <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 12px; display: block; opacity: 0.5;"></i>
                                         <p>Tidak ada data user yang sesuai.</p>
                                     </td>
                                 </tr>
                             <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Tambah User -->
    <div id="addUserModal" class="modal-overlay">
        <div class="modal">
            <button class="modal-close" onclick="closeAddModal()">✕</button>
            <h2><i class="fas fa-user-plus" style="color: #5ab86c; margin-right: 6px;"></i> Tambah User Baru</h2>
            <form method="post" action="">
                <input type="hidden" name="action" value="add_user">
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Contoh: budi_ppl" required autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" placeholder="Budi Santoso, S.P." required>
                </div>

                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="budi@gmail.com" required>
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor HP / WhatsApp</label>
                    <input type="text" id="no_hp" name="no_hp" class="form-control" placeholder="081234567890">
                </div>

                <div class="form-group">
                    <label for="role">Hak Akses (Role)</label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="admin_daerah">Admin Daerah</option>
                        <option value="super_admin">Super Admin</option>
                        <option value="petugas">Petugas</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label for="daerah">Daerah Wilayah Kerja (opsional)</label>
                    <select id="daerah" name="daerah" class="form-control">
                        <option value="">-- Pilih Daerah --</option>
                        <option value="Manado">Manado</option>
                        <option value="Bitung">Bitung</option>
                        <option value="Tomohon">Tomohon</option>
                        <option value="Minahasa">Minahasa</option>
                        <option value="Minahasa Utara">Minahasa Utara</option>
                        <option value="Minahasa Tenggara">Minahasa Tenggara</option>
                        <option value="Minahasa Selatan">Minahasa Selatan</option>
                        <option value="Kepulauan Sangihe">Kepulauan Sangihe</option>
                        <option value="Kepulauan Talaud">Kepulauan Talaud</option>
                        <option value="Bolaang Mongondow">Bolaang Mongondow</option>
                        <option value="Bolaang Mongondow Selatan">Bolaang Mongondow Selatan</option>
                        <option value="Bolaang Mongondow Timur">Bolaang Mongondow Timur</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-plus"></i> Buat Akun
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Edit User -->
    <div id="editUserModal" class="modal-overlay">
        <div class="modal">
            <button class="modal-close" onclick="closeEditModal()">✕</button>
            <h2><i class="fas fa-user-pen" style="color: #64b5f6; margin-right: 6px;"></i> Edit Data Pengguna</h2>
            <form method="post" action="" id="editUserForm">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="edit_username" class="form-control" readonly style="background: rgba(255,255,255,0.06); border-color: transparent; color: rgba(255,255,255,0.45);">
                </div>
                
                <div class="form-group">
                    <label for="edit_nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="edit_nama_lengkap" name="nama_lengkap" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_email">Alamat Email</label>
                    <input type="email" id="edit_email" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="edit_no_hp">Nomor HP / WhatsApp</label>
                    <input type="text" id="edit_no_hp" name="no_hp" class="form-control" placeholder="081234567890">
                </div>
                
                <div class="form-group">
                    <label for="edit_role">Hak Akses (Role)</label>
                    <select id="edit_role" name="role" class="form-control" required>
                        <option value="admin_daerah">Admin Daerah</option>
                        <option value="super_admin">Super Admin</option>
                        <option value="petugas">Petugas</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 24px;">
                    <label for="edit_daerah">Daerah Wilayah Kerja</label>
                    <select id="edit_daerah" name="daerah" class="form-control">
                        <option value="">-- Pilih Daerah --</option>
                        <option value="Manado">Manado</option>
                        <option value="Bitung">Bitung</option>
                        <option value="Tomohon">Tomohon</option>
                        <option value="Minahasa">Minahasa</option>
                        <option value="Minahasa Utara">Minahasa Utara</option>
                        <option value="Minahasa Tenggara">Minahasa Tenggara</option>
                        <option value="Minahasa Selatan">Minahasa Selatan</option>
                        <option value="Kepulauan Sangihe">Kepulauan Sangihe</option>
                        <option value="Kepulauan Talaud">Kepulauan Talaud</option>
                        <option value="Bolaang Mongondow">Bolaang Mongondow</option>
                        <option value="Bolaang Mongondow Selatan">Bolaang Mongondow Selatan</option>
                        <option value="Bolaang Mongondow Timur">Bolaang Mongondow Timur</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-floppy-disk"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Reset Password -->
    <div id="resetPasswordModal" class="modal-overlay">
        <div class="modal" style="max-width: 400px;">
            <button class="modal-close" onclick="closeResetModal()">✕</button>
            <h2><i class="fas fa-key" style="color: #ffa000; margin-right: 6px;"></i> Reset Password Pengguna</h2>
            <form method="post" action="" id="resetPasswordForm">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset_user_id">
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="reset_username" class="form-control" readonly style="background: rgba(255,255,255,0.06); border-color: transparent; color: rgba(255,255,255,0.45);">
                </div>
                
                <div class="form-group" style="margin-bottom: 24px;">
                    <label for="new_password">Password Baru</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Masukkan password baru..." required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; background: linear-gradient(135deg, #ff9800, #ff5722); font-weight:700;">
                    <i class="fas fa-shield-halved"></i> Reset Password
                </button>
            </form>
        </div>
    <!-- Modal Detail User -->
    <div id="detailUserModal" class="modal-overlay">
        <div class="modal" style="max-width: 480px;">
            <button class="modal-close" onclick="closeDetailModal()">✕</button>
            <h2><i class="fas fa-eye" style="color: #8ceb7f; margin-right: 6px;"></i> Detail Informasi Pengguna</h2>
            
            <table class="detail-table">
                <tr>
                    <th>Username</th>
                    <td id="detail_username"></td>
                </tr>
                <tr>
                    <th>Nama Lengkap</th>
                    <td id="detail_nama_lengkap"></td>
                </tr>
                <tr>
                    <th>Alamat Email</th>
                    <td id="detail_email"></td>
                </tr>
                <tr>
                    <th>WhatsApp / No. HP</th>
                    <td id="detail_no_hp"></td>
                </tr>
                <tr>
                    <th>Hak Akses (Role)</th>
                    <td id="detail_role"></td>
                </tr>
                <tr>
                    <th>Wilayah Kerja</th>
                    <td id="detail_daerah"></td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td id="detail_status"></td>
                </tr>
            </table>
            
            <div style="margin-top: 24px; display: flex; justify-content: flex-end;">
                <button type="button" class="btn btn-outline" onclick="closeDetailModal()">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('username').value = '';
            document.getElementById('password').value = '';
            document.getElementById('nama_lengkap').value = '';
            document.getElementById('email').value = '';
            document.getElementById('role').value = 'admin_daerah';
            document.getElementById('daerah').value = '';
            document.getElementById('addUserModal').classList.add('open');
        }

        function closeAddModal() {
            document.getElementById('addUserModal').classList.remove('open');
        }

        function openEditModal(user) {
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_nama_lengkap').value = user.nama_lengkap;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_no_hp').value = user.no_hp || '';
            document.getElementById('edit_role').value = user.role;
            document.getElementById('edit_daerah').value = user.daerah || '';
            document.getElementById('editUserModal').classList.add('open');
        }

        function closeEditModal() {
            document.getElementById('editUserModal').classList.remove('open');
        }

        function openResetModal(user) {
            document.getElementById('reset_user_id').value = user.id;
            document.getElementById('reset_username').value = user.username;
            document.getElementById('new_password').value = '';
            document.getElementById('resetPasswordModal').classList.add('open');
        }

        function closeResetModal() {
            document.getElementById('resetPasswordModal').classList.remove('open');
        }

        // Close on overlay click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('open');
                }
            });
        });

        // Toggle action dropdown menu
        function toggleActionMenu(event, id) {
            event.stopPropagation();
            const targetMenu = document.getElementById('action-menu-' + id);
            const isShown = targetMenu.classList.contains('show');
            
            // Close all dropdowns first
            document.querySelectorAll('.dropdown-action-menu').forEach(el => {
                el.classList.remove('show');
            });
            
            if (!isShown) {
                targetMenu.classList.add('show');
            }
        }

        // Close dropdowns when clicking outside
        document.addEventListener('click', function() {
            document.querySelectorAll('.dropdown-action-menu').forEach(el => {
                el.classList.remove('show');
            });
        });

        // Open Detail Modal
        function openDetailModal(user) {
            document.getElementById('detail_username').innerText = user.username;
            document.getElementById('detail_nama_lengkap').innerText = user.nama_lengkap;
            document.getElementById('detail_email').innerText = user.email || '—';
            document.getElementById('detail_no_hp').innerText = user.no_hp || '—';
            
            // Format role text
            let roleText = '';
            if (user.role === 'super_admin') {
                roleText = 'Super Admin 👑';
            } else if (user.role === 'admin_daerah') {
                roleText = 'Admin Daerah 🗺️';
            } else if (user.role === 'petugas') {
                roleText = 'Petugas Lapangan 👷';
            } else {
                roleText = user.role;
            }
            document.getElementById('detail_role').innerText = roleText;
            document.getElementById('detail_daerah').innerText = user.daerah || 'Semua Daerah';
            
            // Format status badge
            const statusTd = document.getElementById('detail_status');
            if (parseInt(user.is_active)) {
                statusTd.innerHTML = '<span class="status-badge active">Aktif</span>';
            } else {
                statusTd.innerHTML = '<span class="status-badge inactive">Nonaktif</span>';
            }
            
            document.getElementById('detailUserModal').classList.add('open');
        }

        // Close Detail Modal
        function closeDetailModal() {
            document.getElementById('detailUserModal').classList.remove('open');
        }
    </script>
</body>
</html>
