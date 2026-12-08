<?php
header('Content-Type: application/json; charset=utf-8');

// Parametre kontrolü (Türkçe parametre: kanal)
if (!isset($_GET['kanal'])) {
    echo json_encode(["hata" => "'kanal' parametresi eksik. Örnek: ?kanal=MrBeast"], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$kanal = trim($_GET['kanal']);
$kanal = ltrim($kanal, '@');
$kanal = str_replace(['https://www.youtube.com/', 'https://youtube.com/', 'youtube.com/'], '', $kanal);

if (empty($kanal)) {
    echo json_encode(["hata" => "Geçersiz kanal adı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// 1. HTML üzerinden kanal ID'sini bul
$lookup_url = "https://www.youtube.com/@" . $kanal;
$html = @file_get_contents($lookup_url);
$kanal_id = false;

if ($html) {
    if (preg_match('/"channelId":"(UC[\w-]+)"/', $html, $matches)) {
        $kanal_id = $matches[1];
    }
}

if (!$kanal_id) {
    echo json_encode(["hata" => "'@$kanal' için kanal ID'si bulunamadı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// 2. Üçüncü parti API üzerinden detayları çek
$api_url = "https://ytapi.apps.mattw.io/v3/channels?key=foo1&quotaUser=auto123&part=id,snippet,statistics,brandingSettings,contentDetails,status,topicDetails&id={$kanal_id}";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_ENCODING, 'gzip, deflate, br');
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
    'Accept: application/json',
    'origin: https://mattw.io',
    'referer: https://mattw.io/',
    'x-requested-with: com.xbrowser.play'
]);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if (!isset($data['items'][0])) {
    echo json_encode(["hata" => "Kanal verisi bulunamadı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$item = $data['items'][0];

// Türkçe anahtar isimleriyle sonuç dizisi
$sonuc = [
    "kanal_id"          => $item['id'],
    "kanal_adi"         => $item['snippet']['title'] ?? '',
    "aciklama"          => $item['snippet']['description'] ?? '',
    "ozel_url"          => $item['snippet']['customUrl'] ?? '',
    "kurulus_tarihi"    => $item['snippet']['publishedAt'] ?? '',
    "ulke"              => $item['snippet']['country'] ?? '',
    "profil_fotograflari" => $item['snippet']['thumbnails'] ?? [],
    "kapak_fotografi"   => $item['brandingSettings']['image']['bannerExternalUrl'] ?? '',
    "abone_sayisi"      => $item['statistics']['subscriberCount'] ?? '0',
    "izlenme_sayisi"    => $item['statistics']['viewCount'] ?? '0',
    "video_sayisi"      => $item['statistics']['videoCount'] ?? '0',
    "yukleme_listesi"   => $item['contentDetails']['relatedPlaylists']['uploads'] ?? '',
    "cocuklara_ozel"    => $item['status']['madeForKids'] ?? false,
    "kategoriler"       => $item['topicDetails']['topicCategories'] ?? []
];

echo json_encode($sonuc, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);