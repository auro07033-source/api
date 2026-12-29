<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

$allowed = [
    'ittizarservice.onrender.com' => ['discordsxrg.php'],
    'forexservisi.onrender.com'   => ['intsorgu.php', 'ibanczm.php'],
];

$url  = $_GET['url'] ?? '';
$host = parse_url($url, PHP_URL_HOST);
$path = ltrim(parse_url($url, PHP_URL_PATH) ?? '', '/');

if (!$url || !$host || !isset($allowed[$host]) || !in_array($path, $allowed[$host], true)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'code'=>403,'error'=>'Bu endpoint proxy üzerinden çağrılamaz']);
    exit;
}

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT        => 60,
    CURLOPT_CONNECTTIMEOUT => 20,
    CURLOPT_USERAGENT      => 'AurumProxy/1.0',
    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
]);
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($body === false) {
    http_response_code(504);
    echo json_encode(['ok'=>false,'code'=>504,'error'=>'Proxy bağlantı hatası','detail'=>$err]);
    exit;
}

$decoded = json_decode($body, true);
if ($decoded === null) {
    echo json_encode(['ok'=>false,'code'=>$code,'error'=>'Kaynak geçersiz JSON döndürdü','raw'=>substr($body,0,1000)]);
    exit;
}

echo json_encode([
    'ok'   => ($code >= 200 && $code < 300),
    'code' => $code,
    'data' => $decoded,
], JSON_UNESCAPED_UNICODE);