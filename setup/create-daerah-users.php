<?php
/**
 * Script untuk membuat user Admin Daerah untuk semua 12 daerah yang terdaftar di database.
 */

$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error (' . $mysqli->connect_errno . ') ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Memulai proses pendaftaran user Admin Daerah untuk seluruh wilayah...\n\n";

$daerahs = [
    'Manado' => 'admin_manado',
    'Bitung' => 'admin_bitung',
    'Tomohon' => 'admin_tomohon',
    'Minahasa' => 'admin_minahasa',
    'Minahasa Utara' => 'admin_minut',
    'Minahasa Tenggara' => 'admin_mitra',
    'Minahasa Selatan' => 'admin_minsel',
    'Kepulauan Sangihe' => 'admin_sangihe',
    'Kepulauan Talaud' => 'admin_talaud',
    'Bolaang Mongondow' => 'admin_bolmong',
    'Bolaang Mongondow Selatan' => 'admin_bolsel',
    'Bolaang Mongondow Timur' => 'admin_boltim'
];

$default_password = 'password123';
$role = 'admin_daerah';
$success_count = 0;

foreach ($daerahs as $daerah => $username) {
    // Cek duplikasi username
    $check_stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ?");
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        echo "⚠️ Username '{$username}' sudah ada di database, skip.\n";
        $check_stmt->close();
        continue;
    }
    $check_stmt->close();
    
    // Siapkan data
    $email = $username . "@disbun.id";
    $nama_lengkap = "Admin Disbun " . $daerah;
    $hash = password_hash($default_password, PASSWORD_DEFAULT);
    
    // Insert user
    $stmt = $mysqli->prepare("INSERT INTO users 
        (username, password, nama_lengkap, email, role, daerah, is_active, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
        
    $stmt->bind_param("ssssss", $username, $hash, $nama_lengkap, $email, $role, $daerah);
    
    if ($stmt->execute()) {
        echo "✓ Berhasil mendaftarkan user untuk daerah '{$daerah}' -> Username: {$username} | Pass: {$default_password}\n";
        $success_count++;
    } else {
        echo "✗ Gagal mendaftarkan user untuk daerah '{$daerah}': " . $stmt->error . "\n";
    }
    $stmt->close();
}

echo "\nProses selesai. Berhasil membuat $success_count user Admin Daerah baru.\n";
$mysqli->close();
