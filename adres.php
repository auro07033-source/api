<?php
// tc_gsm_sorgu_json.php
// TC'den GSM veya GSM'den TC Sorgulama (adres.json dosyasından okuyarak)
// Kullanım: Tarayıcıdan veya API isteği ile çalışır.

header('Content-Type: application/json; charset=utf-8');

// ==========================================
// AYARLAR
// ==========================================
$json_dosyasi = __DIR__ . "/adres.json"; // JSON dosyasının tam yolu

// ==========================================
// DOSYA KONTROLÜ VE OKUMA
// ==========================================
if (!file_exists($json_dosyasi)) {
    echo json_encode(["status" => "error", "message" => "adres.json dosyası bulunamadı. Lütfen dosyanın aynı dizinde olduğundan emin olun."], JSON_UNESCAPED_UNICODE);
    exit;
}

$json_icerik = file_get_contents($json_dosyasi);
$veri_listesi = json_decode($json_icerik, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($veri_listesi)) {
    echo json_encode(["status" => "error", "message" => "adres.json dosyası geçerli bir JSON formatında değil."], JSON_UNESCAPED_UNICODE);
    exit;
}

// ==========================================
// İSTEK İŞLEME
// ==========================================
$method = $_SERVER['REQUEST_METHOD'];
$input_data = json_decode(file_get_contents('php://input'), true);

$tc = $_GET['tc'] ?? $_POST['tc'] ?? $input_data['tc'] ?? null;
$gsm = $_GET['gsm'] ?? $_POST['gsm'] ?? $input_data['gsm'] ?? null;

if (!empty($tc)) {
    // TC'den Arama
    $tc = trim($tc);
    $sonuclar = array_filter($veri_listesi, function($kayit) use ($tc) {
        return isset($kayit['tc']) && trim($kayit['tc']) == $tc;
    });

    if (count($sonuclar) > 0) {
        echo json_encode(["status" => "success", "type" => "tc_sorgu", "data" => array_values($sonuclar)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["status" => "error", "message" => "Bu TC'ye ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE);
    }
    exit;
} 
elseif (!empty($gsm)) {
    // GSM'den Arama
    // Numarayı temizle (sadece rakamları tut)
    $gsm_temiz = preg_replace('/[^0-9]/', '', $gsm);
    
    $sonuclar = array_filter($veri_listesi, function($kayit) use ($gsm_temiz) {
        if (isset($kayit['gsm'])) {
            $kayit_gsm_temiz = preg_replace('/[^0-9]/', '', $kayit['gsm']);
            // Son 10 hanesini karşılaştır (Başındaki 0 veya 90 farkını tolere etmek için)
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
    echo json_encode([
        "status" => "error", 
        "message" => "Lütfen geçerli bir parametre gönderin.",
        "usage" => [
            "TC ile sorgu" => "?tc=11111111110",
            "GSM ile sorgu" => "?gsm=5551234567"
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
?>