<?php
// atsorgu.php (API Key Korumalı)
header('Content-Type: application/json; charset=utf-8');

// --- API KEY KONTROLÜ ---
$api_key = $_GET['api_key'] ?? '';
$gecerli_key = "ittizarvipapi"; // Buraya kendi şifreni yaz

if ($api_key !== $gecerli_key) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Yetkisiz Erişim. Geçerli bir API Key girin."], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_GET['atismi']) || empty(trim($_GET['atismi']))) {
    echo json_encode(["status" => "error", "message" => "Lütfen 'atismi' parametresi girin. Örnek: ?atismi=KARAYEL"], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$atismi = trim($_GET['atismi']);
$base_url = "https://www.tjk.org/TR/YarisSever/Query/Data/Atlar";
$query_params = http_build_query([
    'QueryParameter_AtIsmi' => $atismi,
    'QueryParameter_IrkId' => '-1',
    'QueryParameter_CinsiyetId' => '-1',
    'QueryParameter_Yas' => '',
    'QueryParameter_BabaId' => '',
    'QueryParameter_AnneId' => '',
    'QueryParameter_UzerineKosanSahipId' => '',
    'QueryParameter_YetistiricAdi' => '',
    'QueryParameter_AntronorId' => '',
    'QueryParameter_UlkeId' => '-1',
    'Era' => 'today',
    'Sort' => '',
    'OldQueryParameter_OLDUFLG' => 'on'
]);

$url = $base_url . "?" . $query_params;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
    "Accept: application/json, text/javascript, */*; q=0.01",
    "X-Requested-With: XMLHttpRequest",
    "Referer: https://www.tjk.org/TR/YarisSever/Query/Page/Data/Atlar"
]);

$html_content = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code != 200 || empty($html_content)) {
    echo json_encode(["status" => "error", "message" => "TJK sunucusuna bağlanılamadı veya yanıt boş döndü. (HTTP: $http_code)"], JSON_UNESCAPED_UNICODE);
    exit;
}

$dom = new DOMDocument();
libxml_use_internal_errors(true);
$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html_content);
libxml_clear_errors();

$rows = $dom->getElementsByTagName("tr");
$sonuclar = [];

foreach ($rows as $row) {
    $cols = $row->getElementsByTagName("td");
    $veriler = [];
    
    foreach ($cols as $col) {
        $veriler[] = trim($col->textContent);
    }
    
    if (count($veriler) >= 5 && !empty($veriler[0])) {
        $sonuclar[] = [
            "At Adı"   => $veriler[0],
            "Irk"      => $veriler[1] ?? "-",
            "Cinsiyet" => $veriler[2] ?? "-",
            "Yaş"      => $veriler[3] ?? "-",
            "Soy"      => $veriler[4] ?? "-",
            "Sahip"    => $veriler[5] ?? "-"
        ];
    }
}

if (count($sonuclar) > 0) {
    echo json_encode(["status" => "success", "query" => $atismi, "total" => count($sonuclar), "data" => $sonuclar], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} else {
    echo json_encode(["status" => "error", "message" => "Aranan at ismine ('$atismi') ait kayıt bulunamadı."], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
?>