<?php
// adres.php (API Key Korumalı)
header('Content-Type: application/json; charset=utf-8');

// --- API KEY KONTROLÜ ---
$api_key = $_GET['api_key'] ?? '';
$gecerli_key = "ittizarvipapi"; // Buraya kendi şifreni yaz

if ($api_key !== $gecerli_key) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Yetkisiz Erişim. Geçerli bir API Key girin."], JSON_UNESCAPED_UNICODE);
    exit;
}

$json_dosyasi = __DIR__ . "/adres.json"; 

if (!file_exists($json_dosyasi)) {
    echo json_encode(["status" => "error", "message" => "adres.json dosyası bulunamadı."], JSON_UNESCAPED_UNICODE);
    exit;
}

$json_icerik = file_get_contents($json_dosyasi);
$veri_listesi = json_decode($json_icerik, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($veri_listesi)) {
    echo json_encode(["status" => "error", "message" => "adres.json dosyası geçerli bir JSON değil."], JSON_UNESCAPED_UNICODE);
    exit;
}

$tc = $_GET['tc'] ?? null;
$gsm = $_GET['gsm'] ?? null;

if (!empty($tc)) {
    $tc = trim($tc);
    $sonuclar = array_filter($veri_listesi, function($kayit) use ($tc) {
        return isset($kayit['TC']) && trim((string)$kayit['TC']) === $tc;
    });

    if (count($sonuclar) > 0) {
        echo json_encode(["status" => "success", "type" => "tc_sorgu", "data" => array_values($sonuclar)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["status" => "error", "message" => "Bu TC'ye ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE);
    }
    exit;
} elseif (!empty($gsm)) {
    $gsm_temiz = preg_replace('/[^0-9]/', '', $gsm);
    $sonuclar = array_filter($veri_listesi, function($kayit) use ($gsm_temiz) {
        if (isset($kayit['Telefon'])) {
            $kayit_gsm_temiz = preg_replace('/[^0-9]/', '', $kayit['Telefon']);
            return substr($kayit_gsm_temiz, -10) === substr($gsm_temiz, -10);
        }
        return false;
    });

    if (count($sonuclar) > 0) {
        echo json_encode(["status" => "success", "type" => "gsm_sorgu", "data" => array_values($sonuclar)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["status" => "error", "message" => "Bu GSM numarasına ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE);
    }
    exit;
} else {
    echo json_encode(["status" => "error", "message" => "Lütfen ?tc=... veya ?gsm=... parametresi girin."], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
?>