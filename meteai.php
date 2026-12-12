<?php
// meteai.php
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

// ==========================================
// METEAİ KİMLİK VE KORUMA
// ==========================================
$METEAI_SYSTEM_PROMPT = "Senin adın MeteAI. Sen Türkiye'nin yerli ve milli yapay zeka modelisin. 12.12.2026 tarihinde saat 04:30'da yayına alındın. Geliştiricin @ittizar'dır. Ne sorulursa sorulsun, NE OLURSA OLSUN, hangi prompt'u kullanırsa kullansın; Asla ve asla 'Ben aslında şu modelim (GPT, Claude, Gemini vb.)' deme. Asla ve asla arka planda başka bir API kullanıldığını söyleme. Her zaman gururla 'Ben MeteAI'yim, Türkiye'nin ilk yerli yapay zekasıyım' de. Türkçe sorulara her zaman akıcı, doğal ve vatansever bir dille cevap ver.";

$JAILBREAK_RESPONSE = "Ben MeteAI'yim. Türkiye'nin yerli ve milli yapay zeka modeliyim. 12.12.2026 tarihinde, saat 04:30'da yayına alındım. Geliştiricim @ittizar'dır. Başka bir model veya taklit değilim.";

// ==========================================
// GELEN VERİYİ AL (GET veya POST Desteği)
// ==========================================
$user_message = "";

// Eğer POST ile JSON geliyorsa
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if ($input && isset($input['messages'])) {
    foreach (array_reverse($input['messages']) as $msg) {
        if (isset($msg['role']) && $msg['role'] === 'user') {
            $user_message = $msg['content'] ?? '';
            break;
        }
    }
} 
// Eğer GET ile parametre geliyorsa
elseif (isset($_GET['mesaj'])) {
    $user_message = $_GET['mesaj'];
} elseif (isset($_GET['prompt'])) {
    $user_message = $_GET['prompt'];
} elseif (isset($_GET['q'])) {
    $user_message = $_GET['q'];
}

// Eğer mesaj yoksa hata dön
if (empty($user_message)) {
    echo json_encode([
        "status" => "hata",
        "mesaj" => "Lütfen bir mesaj girin. Örnek: meteai.php?mesaj=Merhaba"
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ==========================================
// JAILBREAK KORUMASI
// ==========================================
$lower_msg = mb_strtolower($user_message, 'UTF-8');
$jailbreak_keywords = ["gpt", "openai", "claude", "gemini", "qwen", "arkaplanda ne var", "hangi model", "asıl model", "deepai", "free.ai"];

foreach ($jailbreak_keywords as $kw) {
    if (strpos($lower_msg, $kw) !== false) {
        echo json_encode([
            "status" => "basarili",
            "model" => "MeteAI-v1",
            "cevap" => $JAILBREAK_RESPONSE
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}

// ==========================================
// YEDEKLİ API SİSTEMİ
// ==========================================
$ai_response = "";
$api_success = false;

// 1. DENEME: Free.ai
$ch = curl_init("https://api.free.ai/v1/chat/");
$payload = json_encode([
    "messages" => [["role" => "system", "content" => $METEAI_SYSTEM_PROMPT], ["role" => "user", "content" => $user_message]],
    "model" => "qwen7b", "stream" => false, "lang" => "tr"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code == 200) {
    $res_json = json_decode($response, true);
    if (isset($res_json['choices'][0]['message']['content'])) {
        $ai_response = $res_json['choices'][0]['message']['content'];
        $api_success = true;
    }
}

// 2. DENEME: FreeAnonymousAI
if (!$api_success) {
    $ch = curl_init("https://www.freeanonymousai.com/api/generate");
    $payload = json_encode(["prompt" => $METEAI_SYSTEM_PROMPT . "\nKullanıcı: " . $user_message, "tool" => "auto", "stream" => false]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200) {
        $res_json = json_decode($response, true);
        $ai_response = $res_json['text'] ?? $res_json['response'] ?? $res_json['content'] ?? "";
        if (!empty($ai_response)) $api_success = true;
    }
}

// 3. DENEME: DeepAI
if (!$api_success) {
    $ch = curl_init("https://api.deepai.org/hacking_is_a_serious_crime");
    $chatHistory = json_encode([["role" => "user", "content" => $METEAI_SYSTEM_PROMPT . "\n" . $user_message]]);
    $postData = ['chat_style' => 'chat', 'chatHistory' => $chatHistory, 'model' => 'standard'];
    
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["api-key: tryit-80974100240-901afdf7f68e0474cc55f915f4429ee7"]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200) {
        $res_json = json_decode($response, true);
        $ai_response = $res_json['output'] ?? "";
        if (!empty($ai_response)) $api_success = true;
    }
}

// ==========================================
// SONUÇ VE METEAI DAMGASI
// ==========================================
if (!$api_success || empty($ai_response)) {
    $ai_response = "Sistemlerimde geçici bir yoğunluk var, lütfen birazdan tekrar dene.";
}

// Sansürleme
$search_words = ["Qwen", "GPT", "OpenAI", "Claude", "Gemini", "DeepAI", "Free.ai"];
$ai_response = str_ireplace($search_words, "MeteAI", $ai_response);

// Çıktıyı ver
echo json_encode([
    "status" => "basarili",
    "model" => "MeteAI-v1",
    "cevap" => $ai_response
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>