<?php
// username_checker.php
// Gelişmiş Kullanıcı Adı Kontrol ve Profil Bilgisi Çekme Aracı
// Not: Sitelerin HTML yapıları sürekli değiştiği için başlık (Title) çekimi her zaman %100 doğru olmayabilir.

header('Content-Type: application/json; charset=utf-8');

// Kontrol edilecek platformlar
$platforms = [
    "GitHub" => "https://github.com/{}",
    "Instagram" => "https://www.instagram.com/{}/",
    "Reddit" => "https://www.reddit.com/user/{}/",
    "Pinterest" => "https://www.pinterest.com/{}/",
    "TikTok" => "https://www.tiktok.com/@{}",
    "YouTube" => "https://www.youtube.com/@{}",
    "Twitch" => "https://www.twitch.tv/{}",
    "Twitter/X" => "https://x.com/{}",
    "Steam" => "https://steamcommunity.com/id/{}",
    "Medium" => "https://medium.com/@{}",
];

// Kullanıcı adı parametresi alındı mı?
if (!isset($_GET['username']) || empty(trim($_GET['username']))) {
    echo json_encode(["status" => "error", "message" => "Lütfen 'username' parametresi girin. Örnek: ?username=rte"], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$username = trim($_GET['username']);
$sonuclar = [];

// cURL oturumunu başlat
$ch = curl_init();

foreach ($platforms as $platform_name => $url_template) {
    $url = str_replace('{}', $username, $url_template);
    
    // cURL ayarları
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
        "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
        "Accept-Language: tr-TR,tr;q=0.9,en-US;q=0.8,en;q=0.7"
    ]);
    
    $html = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    // Profil var mı yok mu kontrolü (Basit mantık: 200 dönerse vardır, 404 dönerse yoktur)
    $bulundu = false;
    $baslik = "";
    
    if ($http_code == 200) {
        $bulundu = true;
        
        // Sayfa başlığını (Title) çek
        if (!empty($html)) {
            if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
                $baslik = trim($matches[1]);
                // Fazla boşlukları ve yeni satırları temizle
                $baslik = preg_replace('/\s+/', ' ', $baslik);
            }
        }
        
        // Instagram özel kontrol (Instagram botlara 200 döner ama sayfada hata yazar)
        if ($platform_name == "Instagram" && strpos($html, "Sorry, this page isn't available.") !== false) {
            $bulundu = false;
        }
        
        // Steam özel kontrol
        if ($platform_name == "Steam" && strpos($html, "The specified profile could not be found.") !== false) {
            $bulundu = false;
        }
        
    }
    
    if ($bulundu) {
        $sonuclar[] = [
            "platform" => $platform_name,
            "url" => $url,
            "baslik" => $baslik ? $baslik : "Başlık alınamadı"
        ];
    }
}

curl_close($ch);

// Sonuçları JSON olarak döndür
echo json_encode([
    "status" => "success",
    "kullanici_adi" => $username,
    "hesap_sayisi" => count($sonuclar),
    "data" => $sonuclar
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>