<?php
// usercheck.php
// Gelişmiş Kullanıcı Adı Kontrol ve Detaylı Profil Çekme Aracı

header('Content-Type: application/json; charset=utf-8');

// Kontrol edilecek platformlar ve URL şablonları
$platforms = [
    "GitHub"    => "https://github.com/{}",
    "Instagram" => "https://www.instagram.com/{}/",
    "Pinterest" => "https://www.pinterest.com/{}/",
    "TikTok"    => "https://www.tiktok.com/@{}",
    "YouTube"   => "https://www.youtube.com/@{}",
    "Twitch"    => "https://www.twitch.tv/{}",
    "Twitter/X" => "https://x.com/{}",
    "Steam"     => "https://steamcommunity.com/id/{}",
];

// GET parametresi kontrolü
if (!isset($_GET['username']) || empty(trim($_GET['username']))) {
    echo json_encode(["status" => "error", "message" => "Lütfen 'username' parametresi girin. Örnek: ?username=rte"], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$username = trim($_GET['username']);
$sonuclar = [];

// cURL başlat
$ch = curl_init();

foreach ($platforms as $platform_name => $url_template) {
    $url = str_replace('{}', $username, $url_template);
    
    // cURL Ayarları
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
    
    $bulundu = false;
    $baslik = "";
    $bio = "";
    $ekstra = "";
    
    // 200 OK veya diğer başarılı kodlar
    if ($http_code == 200 && !empty($html)) {
        $bulundu = true;
        
        // 1. Sayfa Başlığını (Title) Regex ile Çek
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
            $baslik = trim(preg_replace('/\s+/', ' ', $matches[1]));
        }

        // 2. Açıklama Etiketini (Description / Bio) Çek
        if (preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\'](.*?)["\']/is', $html, $matches)) {
            $bio = trim(html_entity_decode(strip_tags($matches[1])));
        } elseif (preg_match('/<meta[^>]*property=["\']og:description["\'][^>]*content=["\'](.*?)["\']/is', $html, $matches)) {
            $bio = trim(html_entity_decode(strip_tags($matches[1])));
        }

        // 3. Platforma Özel Ekstra Bilgi Çekimi
        if ($platform_name == "GitHub") {
            // Repo sayısı veya takipçi bilgisi çekilebilir (Basit regex)
            if (preg_match('/(\d+)\s*repositories/i', $html, $m)) $ekstra = "Repo: " . $m[1];
        } 
        elseif ($platform_name == "Steam") {
            // Steam özel durum: Olmayan profil kontrolü
            if (strpos($html, "The specified profile could not be found.") !== false) {
                $bulundu = false;
            } else {
                // Steam için başlıktan sonraki ismi (Zch2121 gibi) ayıkla
                $baslik = str_replace("Steam Topluluğu :: ", "Steam: ", $baslik);
            }
        }
        elseif ($platform_name == "Instagram") {
            if (strpos($html, "Sorry, this page isn't available.") !== false) {
                $bulundu = false;
            }
        }
    }
    
    if ($bulundu) {
        // Sonuçları JSON formatına uygun ve okunaklı ekle
        $profil_data = [
            "platform" => $platform_name,
            "profil_adi" => $baslik,
            "url" => $url
        ];
        
        // Eğer biyografi veya ekstra bilgi bulunduysa ekle
        if (!empty($bio) && strlen($bio) > 3) {
            $profil_data["biyografi"] = substr($bio, 0, 200); // Çok uzunsa kes
        }
        if (!empty($ekstra)) {
            $profil_data["ekstra"] = $ekstra;
        }

        $sonuclar[] = $profil_data;
    }
}

curl_close($ch);

// Sonuçları daha okunaklı bir JSON yapısıyla döndür
echo json_encode([
    "status" => "success",
    "sorgulanan_kullanici_adi" => $username,
    "bulunan_hesap_sayisi" => count($sonuclar),
    "data" => $sonuclar
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>