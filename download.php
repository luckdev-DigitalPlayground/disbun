<?php
require __DIR__ . '/includes/config.php';

$allowedFiles = [
    'panduan-pelayanan.txt' => __DIR__ . '/assets/docs/panduan-pelayanan.txt',
    'sop-dinas.txt' => __DIR__ . '/assets/docs/sop-dinas.txt',
    'formulir-data.txt' => __DIR__ . '/assets/docs/formulir-data.txt',
    'formulir-bantuan-bibit.txt' => __DIR__ . '/assets/docs/formulir-bantuan-bibit.txt',
    'panduan-budidaya-kelapa.txt' => __DIR__ . '/assets/docs/panduan-budidaya-kelapa.txt',
    'panduan-hama-cengkeh.txt' => __DIR__ . '/assets/docs/panduan-hama-cengkeh.txt',
    'renstra-disbunda-2021-2026.txt' => __DIR__ . '/assets/docs/renstra-disbunda-2021-2026.txt',
    'lkjip-disbunda-2025.txt' => __DIR__ . '/assets/docs/lkjip-disbunda-2025.txt'
];

$fileKey = isset($_GET['file']) ? basename((string)$_GET['file']) : '';

if (!isset($allowedFiles[$fileKey]) || !is_file($allowedFiles[$fileKey])) {
    http_response_code(404);
    echo 'File tidak ditemukan.';
    exit;
}

$path = $allowedFiles[$fileKey];
$mime = mime_content_type($path) ?: 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . basename($path) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
