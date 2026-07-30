<?php
/**
 * Script untuk menambahkan 'Minahasa Selatan' ke kolom daerah ENUM di database.
 */

$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Mengubah struktur kolom daerah pada tabel perkebunan...\n";

$query = "ALTER TABLE perkebunan MODIFY COLUMN daerah ENUM(
    'Manado', 
    'Bitung', 
    'Tomohon', 
    'Minahasa', 
    'Minahasa Utara', 
    'Minahasa Tenggara', 
    'Minahasa Selatan', 
    'Kepulauan Sangihe', 
    'Kepulauan Talaud'
) NOT NULL";

if ($mysqli->query($query)) {
    echo "✓ Kolom daerah berhasil diubah untuk menyertakan 'Minahasa Selatan'!\n";
} else {
    echo "✗ Gagal mengubah kolom daerah: " . $mysqli->error . "\n";
}

$mysqli->close();
