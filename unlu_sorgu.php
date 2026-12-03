<?php
// unlu_sorgu.php
// Ünlü Kişi ve Telefon Numarası Sorgulama Aracı (adres.json / gsm.json dosyasından okur)

header('Content-Type: application/json; charset=utf-8');

// JSON dosyasının yolu (Aynı dizinde olduğunu varsayıyoruz)
$json_dosyasi = __DIR__ . "/gsm.json"; 

// Dosya kontrolü
if (!file_exists($json_dosyasi)) {
    echo json_encode(["status" => "error", "message" => "gsm.json dosyası bulunamadı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$json_icerik = file_get_contents($json_dosyasi);
$veri_listesi = json_decode($json_icerik, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($veri_listesi)) {
    echo json_encode(["status" => "error", "message" => "gsm.json dosyası geçerli bir JSON formatında değil."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// GET parametrelerini al (isim veya telefon)
$isim = $_GET['isim'] ?? null;
$telefon = $_GET['telefon'] ?? null;

$sonuclar = [];

// --- 1. İSİM İLE SORGULAMA ---
if (!empty($isim)) {
    $isim_aranan = mb_strtolower(trim($isim), 'UTF-8');
    
    foreach ($veri_listesi as $kayit) {
        $kayit_isim = mb_strtolower($kayit['isim'] ?? '', 'UTF-8');
        
        // Aranan isim, kayıtlı ismin içinde geçiyor mu? (Kısmi arama destekler)
        if (strpos($kayit_isim, $isim_aranan) !== false) {
            $sonuclar[] = $kayit;
        }
    }

    if (count($sonuclar) > 0) {
        echo json_encode([
            "status" => "success", 
            "type" => "isim_sorgu", 
            "aranan" => $isim,
            "bulunan_kayit_sayisi" => count($sonuclar),
            "data" => array_values($sonuclar)
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["status" => "error", "message" => "'$isim' ismine ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    exit;
}

// --- 2. TELEFON NUMARASI İLE SORGULAMA ---
elseif (!empty($telefon)) {
    // Numarayı temizle (sadece rakamları tut)
    $telefon_temiz = preg_replace('/[^0-9]/', '', $telefon);
    // Sadece son 10 haneyi al (Başındaki 0, 90, +90 farklarını yoksaymak için)
    $telefon_son10 = substr($telefon_temiz, -10);
    
    foreach ($veri_listesi as $kayit) {
        if (isset($kayit['telefon']) && is_array($kayit['telefon'])) {
            foreach ($kayit['telefon'] as $kayitli_tel) {
                $kayitli_tel_temiz = preg_replace('/[^0-9]/', '', $kayitli_tel);
                if (substr($kayitli_tel_temiz, -10) === $telefon_son10) {
                    $sonuclar[] = $kayit;
                    break; // Aynı kişiye ait diğer numaraları kontrol etmeye gerek yok
                }
            }
        }
    }

    if (count($sonuclar) > 0) {
        echo json_encode([
            "status" => "success", 
            "type" => "telefon_sorgu", 
            "aranan" => $telefon,
            "data" => array_values($sonuclar)
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["status" => "error", "message" => "'$telefon' numarasına ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    exit;
}

// --- 3. EKSİK PARAMETRE ---
else {
    echo json_encode([
        "status" => "error", 
        "message" => "Lütfen 'isim' veya 'telefon' parametresi gönderin.",
        "usage" => [
            "İsim ile sorgu" => "?isim=Ahmet",
            "Telefon ile sorgu" => "?telefon=5300117878"
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
?>