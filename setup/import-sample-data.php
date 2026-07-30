<?php
$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Starting sample data import...\n";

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
    echo "✓ Total Perkebunan: " . $row['cnt'] . "\n";
    
    $result = $mysqli->query('SELECT COUNT(*) as cnt FROM perkebunan_koordinat');
    $row = $result->fetch_assoc();
    echo "✓ Total Koordinat: " . $row['cnt'] . "\n";
    
    $result = $mysqli->query('SELECT COUNT(*) as cnt FROM peta_layer');
    $row = $result->fetch_assoc();
    echo "✓ Total Layers: " . $row['cnt'] . "\n";
} else {
    echo "✗ Error: " . $mysqli->error . "\n";
}

$mysqli->close();
