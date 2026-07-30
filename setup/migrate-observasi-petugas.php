<?php
require_once __DIR__ . '/../includes/db-config.php';

if (!$mysqli) {
    die("Database connection failed.\n");
}

echo "Database connection successful!\n";

// Add columns
$queries = [
    "ALTER TABLE observasi_lapangan ADD COLUMN IF NOT EXISTS petugas_id INT NULL AFTER petugas_kontak",
    "ALTER TABLE observasi_lapangan ADD COLUMN IF NOT EXISTS tanggal_selesai DATE NULL AFTER status",
    "ALTER TABLE observasi_lapangan ADD COLUMN IF NOT EXISTS keterangan_selesai TEXT NULL AFTER tanggal_selesai"
];

foreach ($queries as $q) {
    if ($mysqli->query($q)) {
        echo "Successfully executed: $q\n";
    } else {
        echo "Error executing query: " . $mysqli->error . "\n";
    }
}

// Add foreign key constraint (nested in try-catch to avoid error if constraint already exists)
try {
    $fkQuery = "ALTER TABLE observasi_lapangan ADD CONSTRAINT fk_observasi_petugas FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL";
    if ($mysqli->query($fkQuery)) {
        echo "Successfully added Foreign Key constraint.\n";
    } else {
        // If error code is 1061 (duplicate key name) or 1826 (duplicate constraint)
        if ($mysqli->errno === 1061 || $mysqli->errno === 1826 || strpos($mysqli->error, 'already exists') !== false || strpos($mysqli->error, 'Duplicate') !== false) {
            echo "Foreign Key constraint already exists. Skipping.\n";
        } else {
            echo "Error adding Foreign Key constraint: " . $mysqli->error . "\n";
        }
    }
} catch (Exception $e) {
    echo "Exception adding Foreign Key: " . $e->getMessage() . "\n";
}

echo "Migration finished.\n";
?>
