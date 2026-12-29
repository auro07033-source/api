<?php
// discordsxrg.php — Kaynak API'yi proxy'ler
// UYARI: Kişisel veri (e-posta) ifşası. Yayına almadan önce yasal kontrol yapın.

header('Content-Type: application/json; charset=utf-8');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($q === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'q parametresi gerekli']);
    exit;
}

$source = 'https://discordsorguapi.onrender.com/ara?q=' . urlencode($q);

$ch = curl_init($source);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
]);
$body = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($body === false) {
    http_response_code(502);
    echo json_encode(['status' => 'error', 'message' => 'Kaynak API hatası', 'detail' => $err]);
    exit;
}

// Kaynak yanıtını olduğu gibi döndür (veya alanları seç)
$data = json_decode($body, true);
if ($data === null) {
    http_response_code(502);
    echo json_encode(['status' => 'error', 'message' => 'Geçersiz JSON']);
    exit;
}

http_response_code($http ?: 200);
echo json_encode([
    'status'     => 'success',
    'sorgu'      => $q,
    'gelistirici'=> '@ittizar',
    'data'       => $data,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);