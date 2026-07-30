<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

require_once __DIR__ . '/../includes/database-mysql.php';

// Check data
$koordinat_geojson = DatabaseMySQL::getAllKoordinatGeoJSON();
$polygon_geojson = DatabaseMySQL::getAllPolygonGeoJSON();
$observasi_geojson = DatabaseMySQL::getObservasiGeoJSON();

echo "<h2>DEBUG - GeoJSON Data</h2>";
echo "<pre>";
echo "KOORDINAT: " . count($koordinat_geojson['features']) . " features\n";
echo json_encode($koordinat_geojson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
echo "POLYGON: " . count($polygon_geojson['features']) . " features\n";
echo json_encode($polygon_geojson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
echo "OBSERVASI: " . count($observasi_geojson['features']) . " features\n";
echo json_encode($observasi_geojson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
echo "</pre>";
