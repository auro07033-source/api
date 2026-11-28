<?php
// asi.php - cal_days_in_month() hatası giderildi.
// Takvim (Calendar) eklentisi olmayan sunucularda (Render/VDS) çalışır.
// Kullanım: https://domain.com/asi.php?isim=Ali&tarih=03.06.2026

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$isim = $_REQUEST['isim'] ?? $_REQUEST['name'] ?? '';
$tarih_str = $_REQUEST['tarih'] ?? $_REQUEST['dogum_tarihi'] ?? $_REQUEST['date'] ?? '';

if (empty($isim) || empty($tarih_str)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "developer" => "@ittizar", "mesaj" => "isim ve tarih parametreleri gerekli"], JSON_UNESCAPED_UNICODE);
    exit;
}

$dogum_t = DateTime::createFromFormat('d.m.Y', $tarih_str);
if (!$dogum_t) {
    http_response_code(400);
    echo json_encode(["status" => "error", "developer" => "@ittizar", "mesaj" => "Tarih formati GG.AA.YYYY olmalidir"], JSON_UNESCAPED_UNICODE);
    exit;
}

// cal_days_in_month() yerine yerel gün sayısı bulma fonksiyonu
function ayin_gun_sayisi($ay, $yil) {
    return (int)date('t', mktime(0, 0, 0, $ay, 1, $yil));
}

function ay_ekle($tarih, $ay_sayisi) {
    $yeni_ay = (int)$tarih->format('m') + $ay_sayisi;
    $yil_ek = intval(($yeni_ay - 1) / 12);
    $yeni_yil = (int)$tarih->format('Y') + $yil_ek;
    $yeni_ay = (($yeni_ay - 1) % 12) + 1;
    
    $max_gun = ayin_gun_sayisi($yeni_ay, $yeni_yil); // Yerel fonksiyon kullanıldı
    $yeni_gun = min((int)$tarih->format('d'), $max_gun);
    
    $t = new DateTime();
    $t->setDate($yeni_yil, $yeni_ay, $yeni_gun);
    return $t;
}

function yil_ekle($tarih, $yil_sayisi) {
    $yeni_yil = (int)$tarih->format('Y') + $yil_sayisi;
    $ay = (int)$tarih->format('m');
    
    $max_gun = ayin_gun_sayisi($ay, $yeni_yil); // Yerel fonksiyon kullanıldı
    $yeni_gun = min((int)$tarih->format('d'), $max_gun);
    
    $t = new DateTime();
    $t->setDate($yeni_yil, $ay, $yeni_gun);
    return $t;
}

$takvim = [
    ["tip" => "ay", "deger" => 0, "baslik" => "Bebek Doğduğunda", "asi" => "Hepatit B Aşısı"],
    ["tip" => "ay", "deger" => 1, "baslik" => "1. Ay", "asi" => "Hepatit B Aşısı"],
    ["tip" => "ay", "deger" => 2, "baslik" => "2. Ay", "asi" => "DTPa, Polyo ve Rotavirüs Aşısı"],
    ["tip" => "ay", "deger" => 3, "baslik" => "3. Ay", "asi" => "Tüberküloz Aşısı"],
    ["tip" => "ay", "deger" => 4, "baslik" => "4. Ay", "asi" => "DTPa, Polyo ve Rotavirüs Aşısı"],
    ["tip" => "ay", "deger" => 6, "baslik" => "6. Ay", "asi" => "DTPa, Polyo ve Hepatit B Aşısı"],
    ["tip" => "ay", "deger" => 12, "baslik" => "12. Ay", "asi" => "Suçiçeği, Kızamık, Kızamıkçık ve Kabakulak Aşısı"],
    ["tip" => "ay", "deger" => 18, "baslik" => "18. Ay", "asi" => "DTPa ve Polyo Aşısı"],
    ["tip" => "ay", "deger" => 24, "baslik" => "24. Ay", "asi" => "Hepatit A Aşısı veya Kombine Hepatit A ve B Aşısı"],
    ["tip" => "ay", "deger" => 30, "baslik" => "30. Ay", "asi" => "Hepatit A Aşısı"],
    ["tip" => "yil", "deger" => 4, "baslik" => "4-6 Yaş", "asi" => "DTPa, Polyo, Suçiçeği, Kızamık, Kızamıkcık ve Kabakulak Aşısı"],
    ["tip" => "yil", "deger" => 6, "baslik" => "6. Yaş", "asi" => "Tüberküloz Aşısı"],
    ["tip" => "yil_ay", "yil" => 10, "ay" => 0, "baslik" => "10-25 Yaş 0. Ay", "asi" => "HPV (Human Papilloma Virüs) Aşısı*"],
    ["tip" => "yil_ay", "yil" => 10, "ay" => 1, "baslik" => "10-25 Yaş 1. Ay", "asi" => "HPV (Human Papilloma Virüs) Aşısı*"],
    ["tip" => "yil_ay", "yil" => 10, "ay" => 6, "baslik" => "10-25 Yaş 6. Ay", "asi" => "HPV (Human Papilloma Virüs) Aşısı*"],
];

$sonuclar = [];
foreach ($takvim as $t) {
    $hedef = null;
    if ($t["tip"] == "ay") {
        $hedef = ay_ekle($dogum_t, $t["deger"]);
    } elseif ($t["tip"] == "yil") {
        $hedef = yil_ekle($dogum_t, $t["deger"]);
    } elseif ($t["tip"] == "yil_ay") {
        $gecici = yil_ekle($dogum_t, $t["yil"]);
        $hedef = ay_ekle($gecici, $t["ay"]);
    }

    if ($hedef) {
        $sonuclar[] = [
            "zamanlama" => $t["baslik"],
            "tarih" => $hedef->format('d.m.Y'),
            "asi_turu" => $t["asi"]
        ];
    }
}

echo json_encode([
    "status" => "success",
    "developer" => "@ittizar",
    "isim" => $isim,
    "dogum_tarihi" => $tarih_str,
    "takvim" => $sonuclar
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);