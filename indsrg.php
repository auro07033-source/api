<?php
// indsrg.php
// ID veya Telefon Numarası ile Hindistan Numarası Sorgulama (tg_India.json dosyasından okur)

header('Content-Type: application/json; charset=utf-8');

// JSON dosyasının yolu
$json_dosyasi = __DIR__ . "/tg_India.json";

// Dosya kontrolü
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
$id = $_GET['id'] ?? null;
$telefon = $_GET['telefon'] ?? null;

// --- 1. ID İLE SORGULAMA ---
if (!empty($id)) {
    $id = trim($id);
    
    // Dizi içinde ID anahtarı var mı kontrol et
    if (isset($veri_listesi[$id])) {
        echo json_encode([
            "status" => "success",
            "type" => "id_sorgu",
            "aranan" => $id,
            "data" => [
                "id" => $id,
                "number" => $veri_listesi[$id]['number'] ?? "-",
                "country" => $veri_listesi[$id]['country'] ?? "-",
                "country_code" => $veri_listesi[$id]['country_code'] ?? "-"
            ]
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["status" => "error", "message" => "Bu ID'ye ('$id') ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    exit;
} 

// --- 2. TELEFON NUMARASI İLE SORGULAMA ---
elseif (!empty($telefon)) {
    // Numarayı temizle (sadece rakamları tut)
    $telefon_temiz = preg_replace('/[^0-9]/', '', $telefon);
    $bulunan_kayitlar = [];
    
    foreach ($veri_listesi as $kayit_id => $kayit) {
        if (isset($kayit['number'])) {
            $kayit_telefon_temiz = preg_replace('/[^0-9]/', '', $kayit['number']);
            
            // Numarayı ararken son 10 hanesini karşılaştır (Ülke kodlarını tolere etmek için)
            if (substr($kayit_telefon_temiz, -10) === substr($telefon_temiz, -10)) {
                $bulunan_kayitlar[] = [
                    "id" => $kayit_id,
                    "number" => $kayit['number'],
                    "country" => $kayit['country'] ?? "-",
                    "country_code" => $kayit['country_code'] ?? "-"
                ];
            }
        }
    }

    if (count($bulunan_kayitlar) > 0) {
        echo json_encode([
            "status" => "success",
            "type" => "telefon_sorgu",
            "aranan" => $telefon,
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
        "message" => "Lütfen 'id' veya 'telefon' parametresi gönderin.",
        "usage" => [
            "ID ile sorgu" => "?id=53022785",
            "Telefon ile sorgu" => "?telefon=9490042952"
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
?>