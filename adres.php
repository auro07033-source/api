<?php
// adres.php (Düzeltilmiş Sürüm)
// TC'den veya GSM'den Sorgulama (adres.json dosyasından okuyarak)

header('Content-Type: application/json; charset=utf-8');

// JSON dosyasının yolu (Aynı dizinde olduğunu varsayıyoruz)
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

// Parametreleri al
$tc = $_GET['tc'] ?? null;
$gsm = $_GET['gsm'] ?? null;

// --- TC SORGULAMA ---
if (!empty($tc)) {
    $tc = trim($tc);
    $sonuclar = array_filter($veri_listesi, function($kayit) use ($tc) {
        // DÜZELTME: JSON'daki anahtar ismi 'TC' (Büyük harf)
        return isset($kayit['TC']) && trim((string)$kayit['TC']) === $tc;
    });

    if (count($sonuclar) > 0) {
        echo json_encode(["status" => "success", "type" => "tc_sorgu", "data" => array_values($sonuclar)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["status" => "error", "message" => "Bu TC'ye ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE);
    }
    exit;
} 
// --- GSM SORGULAMA ---
elseif (!empty($gsm)) {
    $gsm_temiz = preg_replace('/[^0-9]/', '', $gsm);
    
    $sonuclar = array_filter($veri_listesi, function($kayit) use ($gsm_temiz) {
        // DÜZELTME: JSON'daki anahtar ismi 'Telefon' (Büyük harf)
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
} 
else {
    echo json_encode(["status" => "error", "message" => "Lütfen ?tc=... veya ?gsm=... parametresi girin."], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
?>