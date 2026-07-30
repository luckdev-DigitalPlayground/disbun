<?php
require __DIR__ . '/../includes/config.php';

// Cek koneksi
if (!$mysqli) {
    die("Database connection error");
}

echo "=== DEBUG MARKER DATA ===\n\n";

// Cek data perkebunan
$result = $mysqli->query('SELECT COUNT(*) as cnt FROM perkebunan');
if ($result) {
    $row = $result->fetch_assoc();
    echo "Jumlah Perkebunan: " . $row['cnt'] . "\n";
} else {
    echo "Error querying perkebunan: " . $mysqli->error . "\n";
}

// Cek data koordinat
$result = $mysqli->query('SELECT COUNT(*) as cnt FROM perkebunan_koordinat');
if ($result) {
    $row = $result->fetch_assoc();
    echo "Jumlah Koordinat: " . $row['cnt'] . "\n";
} else {
    echo "Error querying perkebunan_koordinat: " . $mysqli->error . "\n";
}

// Cek sample koordinat
echo "\n=== SAMPLE KOORDINAT ===\n";
$result = $mysqli->query('SELECT pk.id, pk.perkebunan_id, pk.latitude, pk.longitude, p.nama_perkebunan 
                          FROM perkebunan_koordinat pk 
                          LEFT JOIN perkebunan p ON pk.perkebunan_id = p.id 
                          LIMIT 5');

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "ID: " . $row['id'] . 
             " | Perkebunan: " . ($row['nama_perkebunan'] ?? 'NULL') . 
             " | Lat: " . $row['latitude'] . 
             " | Lon: " . $row['longitude'] . "\n";
    }
} else {
    echo "No data found or error: " . $mysqli->error . "\n";
}

// Cek NULL coordinates
echo "\n=== CEK KOORDINAT NULL ===\n";
$result = $mysqli->query('SELECT COUNT(*) as cnt FROM perkebunan_koordinat WHERE latitude IS NULL OR longitude IS NULL');
if ($result) {
    $row = $result->fetch_assoc();
    echo "Koordinat NULL: " . $row['cnt'] . "\n";
}

// Test getAllKoordinatGeoJSON function
echo "\n=== TEST GEOJSON FUNCTION ===\n";
require_once __DIR__ . '/../includes/database-mysql.php';

$geojson = DatabaseMySQL::getAllKoordinatGeoJSON();
echo "GeoJSON Features: " . count($geojson['features']) . "\n";
if (count($geojson['features']) > 0) {
    echo "First feature:\n";
    echo json_encode($geojson['features'][0], JSON_PRETTY_PRINT);
}
