<?php
/**
 * Mock Fonnte API Gateway for local testing
 */
header('Content-Type: application/json');

$headers = getallheaders();
$token = $headers['Authorization'] ?? ($headers['authorization'] ?? '');
$target = $_POST['target'] ?? '';
$message = $_POST['message'] ?? '';

// Write to log file in the disbun/data directory
$log_dir = __DIR__ . '/../data';
if (!is_dir($log_dir)) {
    @mkdir($log_dir, 0777, true);
}
$log_file = $log_dir . '/fonnte_whatsapp.log';

$log_entry = "[" . date('Y-m-d H:i:s') . "] TOKEN: " . $token . " | TARGET: " . $target . "\n";
$log_entry .= "MESSAGE:\n" . $message . "\n";
$log_entry .= "-----------------------------------------------------------------------\n";

@file_put_contents($log_file, $log_entry, FILE_APPEND);

if (empty($token)) {
    echo json_encode([
        'status' => false,
        'reason' => 'missing authorization token'
    ]);
    exit();
}

if (empty($target)) {
    echo json_encode([
        'status' => false,
        'reason' => 'target phone number is required'
    ]);
    exit();
}

echo json_encode([
    'status' => true,
    'detail' => 'pesan terkirim (MOCK FONNTE SUCCESS)',
    'id' => [rand(100000, 999999)]
]);
