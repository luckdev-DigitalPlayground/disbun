<?php
header('Cache-Control: public, max-age=86400');

// File logo yang didukung
$supportedFormats = ['logo.png', 'logo.jpg', 'logo.jpeg', 'logo.gif'];
$assetsDir = __DIR__ . '/assets/';
$logoFile = null;

// Cari file logo yang ada
foreach ($supportedFormats as $format) {
    $path = $assetsDir . $format;
    if (file_exists($path)) {
        $logoFile = $path;
        break;
    }
}

// Jika tidak ada logo, gunakan screenshot
if (!$logoFile && file_exists($assetsDir . 'Screenshot 2026-04-16 183414.png')) {
    $logoFile = $assetsDir . 'Screenshot 2026-04-16 183414.png';
}

if ($logoFile) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $logoFile);
    finfo_close($finfo);
    
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($logoFile));
    readfile($logoFile);
} else {
    header('HTTP/1.0 404 Not Found');
    echo 'Logo tidak ditemukan';
}
exit;
?>