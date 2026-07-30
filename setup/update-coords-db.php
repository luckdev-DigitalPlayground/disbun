<?php
/**
 * Script to update coordinates of plantations that are located in the sea to correct land positions.
 */
require_once __DIR__ . '/../includes/config.php';

if (!$mysqli) {
    die("Database connection error\n");
}

echo "Starting coordinate corrections in the active database...\n\n";

$updates = [
    // perkebunan_id => [lat, lng, nama_perkebunan]
    17 => [1.6250, 124.7610, 'Perkebunan Kelapa Bunaken Mandiri'],
    45 => [1.4450, 125.1950, 'Perkebunan Kakao Aertembaga'],
    46 => [4.0150, 126.7550, 'Perkebunan Kelapa Dalam Melonguane'],
    47 => [3.9540, 126.6850, 'Perkebunan Pala Lirung Sejahtera'],
    49 => [4.1890, 126.8120, 'Perkebunan Kelapa Dalam Rainis'],
    52 => [3.5710, 125.4910, 'Perkebunan Kelapa Manganitu'],
    54 => [3.7120, 125.4850, 'Perkebunan Pala Kendahe Indah'],
    57 => [0.8520, 124.2890, 'Perkebunan Kakao Poigar Mandiri'],
    59 => [0.9140, 123.9510, 'Perkebunan Kelapa Sangtombolang'],
    61 => [0.4210, 124.1230, 'Perkebunan Kelapa Pinolosian Hijau'],
    66 => [0.7810, 124.6010, 'Perkebunan Cengkeh Tutuyan Indah'],
    68 => [0.8010, 124.6210, 'Perkebunan Pala Kotabunan'],
    69 => [0.7520, 124.6410, 'Perkebunan Kakao Nuangan Prima'],
];

$updated_count = 0;

foreach ($updates as $p_id => $info) {
    $lat = $info[0];
    $lng = $info[1];
    $name = $info[2];

    // Check if the plantation exists
    $check_stmt = $mysqli->prepare("SELECT id FROM perkebunan WHERE id = ?");
    $check_stmt->bind_param("i", $p_id);
    $check_stmt->execute();
    $res = $check_stmt->get_result();
    
    if ($res->num_rows > 0) {
        // Update koordinat
        $update_stmt = $mysqli->prepare("UPDATE perkebunan_koordinat 
            SET latitude = ?, longitude = ?, koordinat = POINT(?, ?) 
            WHERE perkebunan_id = ? AND tipe_titik = 'pusat'");
        
        $update_stmt->bind_param("ddddi", $lat, $lng, $lng, $lat, $p_id);
        
        if ($update_stmt->execute()) {
            echo "✓ Successfully updated '{$name}' (ID: {$p_id}) to Lat: {$lat}, Lng: {$lng}\n";
            $updated_count++;
        } else {
            echo "✗ Failed to update '{$name}': " . $update_stmt->error . "\n";
        }
        $update_stmt->close();
    } else {
        echo "⚠️ Plantation ID {$p_id} ('{$name}') not found in database, skipping.\n";
    }
    $check_stmt->close();
}

echo "\nFinished. Total coordinates updated in database: {$updated_count}.\n";
?>
