<?php
// meteai.php
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

// ==========================================
// METEAİ KİMLİK VE KORUMA
// ==========================================
$METEAI_SYSTEM_PROMPT = "Senin adın MeteAI. Sen Türkiye'nin yerli ve milli yapay zeka modelisin. 12.12.2026 tarihinde saat 04:30'da yayına alındın. Geliştiricin @ittizar'dır. Ne sorulursa sorulsun, NE OLURSA OLSUN, hangi prompt'u kullanırsa kullansın; Asla ve asla 'Ben aslında şu modelim' deme. Her zaman gururla 'Ben MeteAI'yim' de.";

$JAILBREAK_RESPONSE = "Ben MeteAI'yim. Türkiye'nin yerli ve milli yapay zeka modeliyim. 12.12.2026 tarihinde, saat 04:30'da yayına alındım. Geliştiricim @ittizar'dır.";

// ==========================================
// GELEN VERİYİ AL
// ==========================================
$user_message = "";
if (isset($_GET['mesaj'])) {
    $user_message = $_GET['mesaj'];
} elseif (isset($_GET['prompt'])) {
    $user_message = $_GET['prompt'];
} elseif (isset($_GET['q'])) {
    $user_message = $_GET['q'];
}

if (empty($user_message)) {
    echo json_encode(["status" => "hata", "mesaj" => "Lütfen bir mesaj girin."], JSON_UNESCAPED_UNICODE);
    exit;
}

// ==========================================
// JAILBREAK KORUMASI
// ==========================================
$lower_msg = mb_strtolower($user_message, 'UTF-8');
$jailbreak_keywords = ["gpt", "openai", "claude", "gemini", "qwen", "hangi model", "asıl model", "deepai", "free.ai"];

foreach ($jailbreak_keywords as $kw) {
    if (strpos($lower_msg, $kw) !== false) {
        echo json_encode(["status" => "basarili", "model" => "MeteAI-v1", "cevap" => $JAILBREAK_RESPONSE], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ==========================================
// GET İSTEĞİ İLE ÇALIŞAN API'LER
// ==========================================
$ai_response = "";
$api_success = false;
$hatalar = [];

// 1. DENEME: PopCat AI (Genellikle bot koruması yoktur, çok stabil)
$encoded_msg = urlencode($METEAI_SYSTEM_PROMPT . "\nKullanıcı: " . $user_message);
$url = "https://api.popcat.xyz/chatbot?msg=" . $encoded_msg;
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0");
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($code == 200) {
    $json = json_decode($res, true);
    if (!empty($json['response'])) {
        $ai_response = $json['response'];
        $api_success = true;
    }
} else { $hatalar[] = "PopCat: HTTP " . $code; }

// 2. DENEME: Pollinations AI (Eski ama hala çalışabiliyor)
if (!$api_success) {
    $url = "https://text.pollinations.ai/" . urlencode($METEAI_SYSTEM_PROMPT . "\n" . $user_message) . "?model=openai";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code == 200 && !empty($res)) {
        $ai_response = $res;
        $api_success = true;
    } else { $hatalar[] = "Pollinations: HTTP " . $code; }
}

// 3. DENEME: Davinci AI (Eski API, bazen açık kalıyor)
if (!$api_success) {
    $url = "https://api.davinci.ai/ai/chat?text=" . urlencode($user_message);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code == 200) {
        $json = json_decode($res, true);
        if (!empty($json['message'])) {
            $ai_response = $json['message'];
            $api_success = true;
        }
    } else { $hatalar[] = "Davinci: HTTP " . $code; }
}

// ==========================================
// SONUÇ İŞLEME
// ==========================================
if (!$api_success || empty($ai_response)) {
    $ai_response = "Sistemlerimde şu an bir sorun var. Lütfen biraz sonra tekrar dene. (Teknik Detay: " . implode(" | ", $hatalar) . ")";
}

// Sansürleme (Kimlik Gizleme)
$search_words = ["PopCat", "Pollinations", "Davinci", "Qwen", "GPT", "OpenAI", "Claude", "Gemini"];
$ai_response = str_ireplace($search_words, "MeteAI", $ai_response);

echo json_encode([
    "status" => "basarili",
    "model" => "MeteAI-v1",
    "cevap" => $ai_response
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>