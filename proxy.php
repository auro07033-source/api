<?php
/**
 * AURUM proxy.php
 * - Sadece api.php'de listelenen endpoint'lere gider
 * - Origin/Referer/Sec-Fetch kontrolü
 * - Oturum çerezi + HMAC imza
 * - IP rate limit
 * - Method sadece GET
 * - Hata mesajları sızdırmaz
 */
ini_set('display_errors', '0');
error_reporting(E_ALL);
define('AURUM_INTERNAL', true);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

$config = require __DIR__ . '/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok'=>false,'code'=>405,'error'=>'Method not allowed']);
    exit;
}

$host    = $_SERVER['HTTP_HOST'] ?? '';
$ref     = $_SERVER['HTTP_REFERER'] ?? '';
$refHost = $ref ? parse_url($ref, PHP_URL_HOST) : '';

// 1) Referer aynı origin mi?
if (!$ref || $refHost !== $host) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'code'=>403,'error'=>'Forbidden']);
    exit;
}

// 2) Sec-Fetch-Site varsa same-origin/none dışındaysa reddet
$sfs = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
if ($sfs && !in_array($sfs, ['same-origin', 'none'], true)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'code'=>403,'error'=>'Forbidden']);
    exit;
}

// 3) Oturum çerezi + HMAC imza
$token = $_COOKIE['aurum_token'] ?? '';
if (!hash_equals($config['hmac_secret'], $token)) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'code'=>401,'error'=>'Unauthorized']);
    exit;
}

// 4) IP rate limit (dosya tabanlı basit sayaç)
$ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$key = hash('sha256', $ip);
$rlFile = sys_get_temp_dir() . '/aurum_rl_' . $key . '.json';
$now = time();
$rl = ['window_start'=>$now, 'count'=>0];
if (is_file($rlFile)) {
    $d = json_decode(file_get_contents($rlFile), true);
    if ($d && $now - ($d['window_start'] ?? 0) < $config['rate_limit']['window']) {
        $rl = $d;
    }
}
if ($rl['count'] >= $config['rate_limit']['max']) {
    http_response_code(429);
    echo json_encode(['ok'=>false,'code'=>429,'error'=>'Too many requests']);
    exit;
}
$rl['count']++;
@file_put_contents($rlFile, json_encode($rl), LOCK_EX);

// 5) Hedef URL kontrolü
$url  = $_GET['url'] ?? '';
$host = parse_url($url, PHP_URL_HOST);
$path = ltrim(parse_url($url, PHP_URL_PATH) ?? '', '/');

if (!$url || !$host || !isset($config['proxy_allowed'][$host]) ||
    !in_array($path, $config['proxy_allowed'][$host], true)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'code'=>403,'error'=>'Bu endpoint çağrılamaz']);
    exit;
}

// 6) Upstream
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_TIMEOUT        => 45,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_USERAGENT      => 'AurumProxy/1.0',
    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
]);
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($body === false) {
    http_response_code(504);
    echo json_encode(['ok'=>false,'code'=>504,'error'=>'Upstream error']);
    exit;
}

$decoded = json_decode($body, true);
if ($decoded === null) {
    echo json_encode(['ok'=>false,'code'=>$code,'error'=>'Invalid upstream JSON']);
    exit;
}

// 7) Standart sarmalayıcı
echo json_encode([
    'ok'   => ($code >= 200 && $code < 300),
    'code' => $code,
    'data' => $decoded,
], JSON_UNESCAPED_UNICODE);