<?php
/**
 * Script untuk memperbarui koordinat perkebunan Tomohon menjadi latitude positif (riil utara ekuator).
 */

$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Mengubah koordinat 5 perkebunan Tomohon ke latitude positif...\n";

// Ambil ID perkebunan Tomohon yang baru dimasukkan
$names = [
    'Perkebunan Cengkeh Kakaskasen',
    'Perkebunan Pala Kayawu Makmur',
    'Perkebunan Kelapa Woloan',
    'Perkebunan Kopi Matani',
    'Perkebunan Kakao Tumatangtang'
];

$coords = [
    'Perkebunan Cengkeh Kakaskasen' => ['lat' => 1.35800000, 'lng' => 124.83200000],
    'Perkebunan Pala Kayawu Makmur' => ['lat' => 1.34500000, 'lng' => 124.81500000],
    'Perkebunan Kelapa Woloan' => ['lat' => 1.32200000, 'lng' => 124.80500000],
    'Perkebunan Kopi Matani' => ['lat' => 1.31800000, 'lng' => 124.85200000],
    'Perkebunan Kakao Tumatangtang' => ['lat' => 1.29800000, 'lng' => 124.83000000]
];

$updated = 0;
foreach ($coords as $name => $c) {
    // Cari perkebunan_id
    $stmt = $mysqli->prepare("SELECT id FROM perkebunan WHERE nama_perkebunan = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $p_id = $row['id'];
        $stmt->close();
        
        // Update koordinat
        $update_stmt = $mysqli->prepare("UPDATE perkebunan_koordinat 
            SET latitude = ?, longitude = ?, koordinat = POINT(?, ?) 
            WHERE perkebunan_id = ? AND tipe_titik = 'pusat'");
        
        $update_stmt->bind_param("ddddi", $c['lat'], $c['lng'], $c['lng'], $c['lat'], $p_id);
        if ($update_stmt->execute()) {
            echo "✓ Berhasil memperbarui '{$name}' ke Lat: {$c['lat']}, Lng: {$c['lng']}\n";
            $updated++;
        } else {
            echo "✗ Gagal memperbarui '{$name}': " . $update_stmt->error . "\n";
        }
        $update_stmt->close();
    } else {
        echo "⚠️ Perkebunan '{$name}' tidak ditemukan.\n";
        $stmt->close();
    }
}

echo "\nSelesai. Total data diperbarui: $updated.\n";
$mysqli->close();
