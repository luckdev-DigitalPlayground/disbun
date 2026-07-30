<?php
/**
 * Database Configuration untuk MySQL
 * Ganti host, user, password sesuai XAMPP Anda
 */

// Konfigurasi MySQL
define('DB_HOST', 'localhost');
define('DB_USER', 'root');           // Default XAMPP: root
define('DB_PASS', '');               // Default XAMPP: kosong
define('DB_NAME', 'disbun_db');      // Nama database

// Koneksi MySQL menggunakan MySQLi (tanpa crash jika offline)
$mysqli = null;
try {
    // Nonaktifkan mysqli reporting exceptions untuk menghindari PHP Warning saat koneksi gagal
    if (class_exists('mysqli_driver')) {
        $driver = new mysqli_driver();
        @$driver->report_mode = MYSQLI_REPORT_OFF;
    }
    
    $mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Cek koneksi
    if ($mysqli->connect_error) {
        $mysqli = null;
    } else {
        // Set charset UTF-8
        $mysqli->set_charset("utf8mb4");
    }
    
} catch (Exception $e) {
    $mysqli = null;
}
?>
