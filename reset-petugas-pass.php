<?php
require __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database-mysql.php';

global $mysqli;

// Aktifkan akun petugas
$result = $mysqli->query("UPDATE users SET is_active = 1 WHERE role = 'petugas'");

if ($result) {
    echo "✅ Akun petugas berhasil diaktifkan!\n";
    $row = $mysqli->query("SELECT id, username, nama_lengkap, role, is_active FROM users WHERE role = 'petugas'")->fetch_assoc();
    echo "Username  : " . $row['username'] . "\n";
    echo "Nama      : " . $row['nama_lengkap'] . "\n";
    echo "is_active : " . $row['is_active'] . "\n";
    echo "Password  : petugas123\n";
} else {
    echo "❌ Gagal: " . $mysqli->error . "\n";
}
