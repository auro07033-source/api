<?php
// usercheck.php
// Kullanıcı Adı Kontrol ve Maksimum Detay Çekme Aracı (Advanced)

header('Content-Type: application/json; charset=utf-8');

// Kontrol edilecek platformlar
$platforms = [
    "GitHub"    => "https://github.com/{}",
    "Instagram" => "https://www.instagram.com/{}/",
    "Pinterest" => "https://www.pinterest.com/{}/",
    "TikTok"    => "https://www.tiktok.com/@{}",
    "YouTube"   => "https://www.youtube.com/@{}",
    "Twitch"    => "https://www.twitch.tv/{}",
    "Twitter/X" => "https://x.com/{}",
    "Steam"     => "https://steamcommunity.com/id/{}",
    "Reddit"    => "https://www.reddit.com/user/{}/",
];

if (!isset($_GET['username']) || empty(trim($_GET['username']))) {
    echo json_encode(["status" => "error", "message" => "Lütfen 'username' parametresi girin."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$username = trim($_GET['username']);
$sonuclar = [];

$ch = curl_init();

foreach ($platforms as $platform_name => $url_template) {
    $url = str_replace('{}', $username, $url_template);
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
        "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
        "Accept-Language: tr-TR,tr;q=0.9,en-US;q=0.8,en;q=0.7"
    ]);
    
    $html = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    $bulundu = false;
    $profil_data = [
        "platform" => $platform_name,
        "url" => $url,
        "profil_adi" => "",
        "biyografi" => "",
        "ek_bilgiler" => []
    ];
    
    if ($http_code == 200 && !empty($html)) {
        $bulundu = true;
        
        // 1. Sayfa Başlığı (Title)
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
            $profil_data["profil_adi"] = trim(preg_replace('/\s+/', ' ', html_entity_decode($matches[1])));
        }

        // 2. Biyografi / Açıklama (Description)
        if (preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\'](.*?)["\']/is', $html, $matches)) {
            $profil_data["biyografi"] = trim(html_entity_decode(strip_tags($matches[1])));
        } elseif (preg_match('/<meta[^>]*property=["\']og:description["\'][^>]*content=["\'](.*?)["\']/is', $html, $matches)) {
            $profil_data["biyografi"] = trim(html_entity_decode(strip_tags($matches[1])));
        }

        // 3. Platforma Özel Detaylı Çekimler
        if ($platform_name == "GitHub") {
            // Takipçi, Repo sayısı vb.
            if (preg_match('/(\d+)\s*followers/i', $html, $m)) $profil_data["ek_bilgiler"]["Takipci"] = $m[1];
            if (preg_match('/(\d+)\s*repositories/i', $html, $m)) $profil_data["ek_bilgiler"]["Repo"] = $m[1];
        }
        
        elseif ($platform_name == "Steam") {
            if (strpos($html, "The specified profile could not be found.") !== false) {
                $bulundu = false;
            } else {
                // Steam seviye, arkadaş sayısı, oyun sayısı
                if (preg_match('/Level\s*<span[^>]*>(\d+)<\/span>/i', $html, $m)) $profil_data["ek_bilgiler"]["Seviye"] = $m[1];
                if (preg_match('/<span class="count_link">([\d,]+)<\/span>\s*Arkadaş/i', $html, $m)) $profil_data["ek_bilgiler"]["Arkadas"] = $m[1];
            }
        }
        
        elseif ($platform_name == "Instagram") {
            if (strpos($html, "Sorry, this page isn't available.") !== false) {
                $bulundu = false;
            } else {
                // Instagram JSON-LD verilerinden takipçi vs. çekme
                if (preg_match('/"edge_followed_by":{"count":(\d+)}/', $html, $m)) $profil_data["ek_bilgiler"]["Takipci"] = $m[1];
                if (preg_match('/"edge_follow":{"count":(\d+)}/', $html, $m)) $profil_data["ek_bilgiler"]["Takip_Edilen"] = $m[1];
            }
        }
        
        elseif ($platform_name == "Twitter/X") {
            // Twitter genelde botlara kapalıdır ama yine de deneyelim
            if (preg_match('/data-testid="UserName">.*?<span>(.*?)<\/span>/is', $html, $m)) {
                $profil_data["profil_adi"] = trim($m[1]);
            }
        }
        
        // 4. Genel Ekstra: Sayfada bulunan tüm sosyal medya linkleri
        if (preg_match_all('/href="(https?:\/\/(?:www\.)?(?:instagram|twitter|x|facebook|linkedin|tiktok)\.com\/[^"\']+)"/i', $html, $matches)) {
            $sosyal_linkler = array_unique($matches[1]);
            if (count($sosyal_linkler) > 0) {
                $profil_data["ek_bilgiler"]["Sosyal_Linkler"] = array_slice($sosyal_linkler, 0, 5); // En fazla 5 tane
            }
        }
        
        // 5. Genel Ekstra: E-posta adresi araması
        if (preg_match_all('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $html, $matches)) {
            $emailler = array_unique($matches[0]);
            if (count($emailler) > 0) {
                $profil_data["ek_bilgiler"]["Emailler"] = $emailler;
            }
        }
    }
    
    if ($bulundu) {
        // Boş alanları temizle
        if (empty($profil_data["biyografi"])) unset($profil_data["biyografi"]);
        if (empty($profil_data["ek_bilgiler"])) unset($profil_data["ek_bilgiler"]);
        $sonuclar[] = $profil_data;
    }
}

curl_close($ch);

// Sonuçları Döndür
echo json_encode([
    "status" => "success",
    "sorgulanan_kullanici_adi" => $username,
    "bulunan_hesap_sayisi" => count($sonuclar),
    "data" => $sonuclar
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>