<?php
// language: PHP, file: bin.php, target: PHP 7.4+ (Render / Termux)
// GET /bin.php?bin=45717360
// fyatu.com BIN API'sine Referer + UA ile gider, CORS açık JSON döner.
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$bin = $_GET['bin'] ?? '';
if (!preg_match('/^\d{6,8}$/', $bin)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'geçersiz BIN (6-8 hane)']);
    exit;
}

$ch = curl_init('https://fyatu.com/api/bin-lookup?bin=' . $bin);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_USERAGENT => 'Mozilla/5.0 (Android 15; Mobile; rv:162.0) Gecko/162.0 Firefox/162.0',
    CURLOPT_HTTPHEADER => [
        'Accept: */*',
        'Accept-Language: tr-TR',
        'Referer: https://fyatu.com/tools/bin-checker/',
        'Sec-Fetch-Dest: empty',
        'Sec-Fetch-Mode: cors',
        'Sec-Fetch-Site: same-origin',
    ],
    CURLOPT_ENCODING => '',
]);
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($body === false || $code !== 200) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'fyatu erişilemedi', 'http' => $code]);
    exit;
}
echo $body;