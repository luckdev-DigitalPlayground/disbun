<?php
session_start();

// Legacy support - masih support ADMIN_USER
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', '$2y$10$MDB1P7mHVrgNvUvrYYJW0OFUSYOntV9TufZF62XEx0IiCJIwBnwjK');

// Role constants
define('ROLE_SUPER_ADMIN', 'super_admin');
define('ROLE_ADMIN_DAERAH', 'admin_daerah');
define('ROLE_PETUGAS', 'petugas');

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isSuperAdmin() {
    return isLoggedIn() && $_SESSION['role'] === ROLE_SUPER_ADMIN;
}

function isAdminDaerah() {
    return isLoggedIn() && $_SESSION['role'] === ROLE_ADMIN_DAERAH;
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function getUserDaerah() {
    return $_SESSION['daerah'] ?? null;
}

function getUserInfo() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'nama_lengkap' => $_SESSION['nama_lengkap'] ?? null,
        'role' => $_SESSION['role'] ?? null,
        'daerah' => $_SESSION['daerah'] ?? null,
        'email' => $_SESSION['email'] ?? null
    ];
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . dirname($_SERVER['PHP_SELF'], 2) . '/login.php');
        exit();
    }
}

function requireSuperAdmin() {
    if (!isSuperAdmin()) {
        header('Location: ' . dirname($_SERVER['PHP_SELF'], 2) . '/login.php');
        exit();
    }
}

function redirect($path) {
    header('Location: ' . $path);
    exit();
}

// Database mode detection
$useMysql = false;

// Check if MySQL config file exists
if (file_exists(__DIR__ . '/db-config.php')) {
    // Nonaktifkan mysqli reporting exceptions untuk menghindari PHP Warning saat koneksi gagal
    if (class_exists('mysqli_driver')) {
        $driver = new mysqli_driver();
        @$driver->report_mode = MYSQLI_REPORT_OFF;
    }
    
    require_once __DIR__ . '/db-config.php';
    require_once __DIR__ . '/database-mysql.php';
    
    // Gunakan koneksi global dari db-config.php jika berhasil terhubung
    if (isset($mysqli) && $mysqli instanceof mysqli && !$mysqli->connect_error) {
        $useMysql = true;
    }
}

define('USE_MYSQL', $useMysql);

// Always load JSON database class as fallback
require_once __DIR__ . '/database.php';

// Social Media Configuration
define('SOCIAL_MEDIA', [
    'instagram' => [
        'url' => 'https://www.instagram.com/disbundaprovsulut?igsh=MWpyZWdrNmJ6anAxbg==',
        'icon' => 'fab fa-instagram',
        'name' => 'Instagram'
    ],
    'facebook' => [
        'url' => 'https://www.facebook.com/share/1B214QbK7t/?mibextid=wwXIfr',
        'icon' => 'fab fa-facebook',
        'name' => 'Facebook'
    ],
    'youtube' => [
        'url' => 'https://youtube.com',
        'icon' => 'fab fa-youtube',
        'name' => 'YouTube'
    ],
    'whatsapp' => [
        'url' => 'https://wa.me/',
        'icon' => 'fab fa-whatsapp',
        'name' => 'WhatsApp'
    ]
]);

// Notification API Configuration (Fonnte WhatsApp API)
$wa_config_file = __DIR__ . '/whatsapp-config.json';
$wa_config = [
    'enabled' => true,
    'provider' => 'fonnte', // Pilihan: 'fonnte' atau 'mock' (untuk testing tanpa kuota Fonnte)
    'api_url' => 'https://api.fonnte.com/send',
    'token' => 'ZUxz1mGsEBH9bHSCmSmz',
    'default_target' => '081244440004' // Default target jika nomor HP petugas tidak valid
];
if (file_exists($wa_config_file)) {
    $dynamic_wa = json_decode(file_get_contents($wa_config_file), true);
    if (is_array($dynamic_wa)) {
        $wa_config = array_merge($wa_config, $dynamic_wa);
    }
}
define('NOTIFICATION_API', $wa_config);

// OpenWeather API Configuration
define('OPENWEATHER_API', [
    'enabled' => true,
    'key' => 'fb138965f98a7d916bbf10bc823ea6c3'
]);

?>
