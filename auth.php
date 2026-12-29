<?php
// auth.php — index.html ilk açıldığında çağrılır, HttpOnly cookie set eder
ini_set('display_errors', '0');
error_reporting(E_ALL);
define('AURUM_INTERNAL', true);
$config = require __DIR__ . '/config.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$host = $_SERVER['HTTP_HOST'] ?? '';
$ref  = $_SERVER['HTTP_REFERER'] ?? '';
if ($ref && parse_url($ref, PHP_URL_HOST) !== $host) {
    http_response_code(403);
    exit;
}

$sameSite = 'Strict';
$secure   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? true : false;

setcookie('aurum_token', $config['hmac_secret'], [
    'expires'  => time() + 3600,
    'path'     => '/',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => $sameSite,
]);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok'=>true]);