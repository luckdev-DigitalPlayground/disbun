<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: dashboard.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    $db = USE_MYSQL ? 'DatabaseMySQL' : 'Database';
    $db::deleteNews($id);
}

header('Location: berita-manage.php?deleted=1');
exit;
?>
