<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

define('AURUM_INTERNAL', true);
$config = require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$host    = $_SERVER['HTTP_HOST'] ?? '';
$ref     = $_SERVER['HTTP_REFERER'] ?? '';
$refHost = $ref ? parse_url($ref, PHP_URL_HOST) : '';

if (!$ref || $refHost !== $host) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'code'=>403,'error'=>'Sadece panelden erişilebilir']);
    exit;
}

// Servis listesini döndür ama hmac_secret gibi hassas alanları sızdırma
$out = [
    'owner'    => $config['owner'],
    'bases'    => $config['bases'],
    'services' => $config['services'],
];
echo json_encode($out, JSON_UNESCAPED_UNICODE);