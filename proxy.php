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

// $_GET['url'] PHP tarafından bir kez decode edilmiş gelir.
// Bu yüzden encode/decode YAPMA, olduğu gibi kullan.
$url = $_GET['url'] ?? '';

if (!$url) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'code'=>400,'error'=>'url parametresi eksik']);
    exit;
}

$host = parse_url($url, PHP_URL_HOST);
$path = ltrim(parse_url($url, PHP_URL_PATH) ?? '', '/');

if (!$host || !isset($allowed[$host]) || !in_array($path, $allowed[$host], true)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'code'=>403,'error'=>'Bu endpoint çağrılamaz','debug_host'=>$host,'debug_path'=>$path]);
    exit;
}

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => $url,   // tam URL, query string korunur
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
    echo json_encode(['ok'=>false,'code'=>$code,'error'=>'Kaynak geçersiz JSON','raw'=>substr($body,0,1000)]);
    exit;
}

echo json_encode([
    'ok'   => ($code >= 200 && $code < 300),
    'code' => $code,
    'data' => $decoded,
], JSON_UNESCAPED_UNICODE);