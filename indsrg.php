<?php
// indsrg.php
// Telegram ID veya Telefon Numarası ile Sorgulama (tg_India.json dosyasından okur)

header('Content-Type: application/json; charset=utf-8');

// JSON dosyasının yolu
$json_dosyasi = __DIR__ . "/tg_India.json";

if (!file_exists($json_dosyasi)) {
    echo json_encode(["status" => "error", "message" => "tg_India.json dosyası bulunamadı. Lütfen dosyanın aynı dizinde olduğundan emin olun."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$json_icerik = file_get_contents($json_dosyasi);
$veri_listesi = json_decode($json_icerik, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($veri_listesi)) {
    echo json_encode(["status" => "error", "message" => "tg_India.json dosyası geçerli bir JSON formatında değil."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// GET parametrelerini al
$tg_id = $_GET['tg_id'] ?? null;
$telefon = $_GET['telefon'] ?? null;

// --- 1. TELEGRAM ID İLE SORGULAMA ---
if (!empty($tg_id)) {
    $tg_id = trim($tg_id);
    
    // JSON'daki anahtar (Key) doğrudan Telegram ID'si olduğu için isset ile kontrol ediyoruz
    if (isset($veri_listesi[$tg_id])) {
        $kayit = $veri_listesi[$tg_id];
        
        echo json_encode([
            "status" => "success",
            "type" => "tg_id_sorgu",
            "aranan_tg_id" => $tg_id,
            "data" => [
                "tg_id" => $tg_id,
                "telefon_numarasi" => $kayit['number'] ?? "-",
                "ulke" => $kayit['country'] ?? "-",
                "ulke_kodu" => $kayit['country_code'] ?? "-"
            ]
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["status" => "error", "message" => "Bu Telegram ID'ye ('$tg_id') ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    exit;
} 

// --- 2. TELEFON NUMARASI İLE SORGULAMA ---
elseif (!empty($telefon)) {
    // Aranan numarayı temizle (sadece rakamları tut)
    $telefon_temiz = preg_replace('/[^0-9]/', '', $telefon);
    $bulunan_kayitlar = [];
    
    foreach ($veri_listesi as $kayit_tg_id => $kayit) {
        if (isset($kayit['number'])) {
            $kayit_telefon_temiz = preg_replace('/[^0-9]/', '', $kayit['number']);
            
            // Numarayı ararken son 10 hanesini karşılaştır (Ülke kodlarını tolere etmek için)
            if (substr($kayit_telefon_temiz, -10) === substr($telefon_temiz, -10)) {
                $bulunan_kayitlar[] = [
                    "tg_id" => $kayit_tg_id,
                    "telefon_numarasi" => $kayit['number'],
                    "ulke" => $kayit['country'] ?? "-",
                    "ulke_kodu" => $kayit['country_code'] ?? "-"
                ];
            }
        }
    }

    if (count($bulunan_kayitlar) > 0) {
        echo json_encode([
            "status" => "success",
            "type" => "telefon_sorgu",
            "aranan_telefon" => $telefon,
            "bulunan_kayit_sayisi" => count($bulunan_kayitlar),
            "data" => $bulunan_kayitlar
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["status" => "error", "message" => "Bu telefon numarasına ('$telefon') ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    exit;
}

// --- 3. EKSİK PARAMETRE ---
else {
    echo json_encode([
        "status" => "error", 
        "message" => "Lütfen 'tg_id' veya 'telefon' parametresi gönderin.",
        "usage" => [
            "Telegram ID ile sorgu" => "?tg_id=203990200",
            "Telefon ile sorgu" => "?telefon=9766014167"
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
?>