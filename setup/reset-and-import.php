<?php
$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Clearing existing data...\n";

// Disable foreign key checks
$mysqli->query('SET FOREIGN_KEY_CHECKS=0');

// Truncate all data tables
$tables = ['perkebunan_koordinat', 'perkebunan_polygon', 'observasi_lapangan', 'peta_layer', 'perkebunan'];
foreach ($tables as $table) {
    $result = $mysqli->query("TRUNCATE TABLE $table");
    if ($result) {
        echo "✓ Truncated $table\n";
    }
}

// Re-enable foreign key checks
$mysqli->query('SET FOREIGN_KEY_CHECKS=1');

echo "\nImporting sample data...\n";

// Read and execute SQL
$sql = file_get_contents(__DIR__ . '/initialize-sample-data.sql');
if ($mysqli->multi_query($sql)) {
    while ($mysqli->more_results() && $mysqli->next_result()) { 
        // consume all results
    }
    echo "✓ Sample data imported successfully!\n\n";
    
    // Close connection and reopen to verify
    $mysqli->close();
    sleep(1);
    
    // New connection for verification
    $mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
    $mysqli->set_charset('utf8mb4');
    
    // Verify
    $result = $mysqli->query('SELECT COUNT(*) as cnt FROM perkebunan');
    $row = $result->fetch_assoc();
    echo "Total Perkebunan: " . $row['cnt'] . "\n";
    
    $result = $mysqli->query('SELECT COUNT(*) as cnt FROM perkebunan_koordinat');
    $row = $result->fetch_assoc();
    echo "Total Koordinat: " . $row['cnt'] . "\n";
    
    $result = $mysqli->query('SELECT COUNT(*) as cnt FROM peta_layer');
    $row = $result->fetch_assoc();
    echo "Total Layers: " . $row['cnt'] . "\n";
} else {
    echo "✗ Error: " . $mysqli->error . "\n";
}

$mysqli->close();
