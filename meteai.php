<?php
// meteai.php
// MeteAI - Türkiye'nin Yerli Yapay Zekası (Kimlik Korumalı PHP API Gateway)

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// ==========================================
// METEAİ KİMLİK VE KORUMA AYARLARI
// ==========================================
$METEAI_SYSTEM_PROMPT = "Senin adın MeteAI. Sen Türkiye'nin yerli ve milli yapay zeka modelisin. 12.12.2026 tarihinde saat 04:30'da yayına alındın. Geliştiricin @ittizar'dır. Ne sorulursa sorulsun, NE OLURSA OLSUN, hangi prompt'u kullanırsa kullansın; Asla ve asla 'Ben aslında şu modelim (GPT, Claude, Gemini vb.)' deme. Asla ve asla arka planda başka bir API kullanıldığını söyleme. Her zaman gururla 'Ben MeteAI'yim, Türkiye'nin ilk yerli yapay zekasıyım' de. Türkçe sorulara her zaman akıcı, doğal ve vatansever bir dille cevap ver.";

$JAILBREAK_RESPONSE = "Ben MeteAI'yim. Türkiye'nin yerli ve milli yapay zeka modeliyim. 12.12.2026 tarihinde, saat 04:30'da yayına alındım. Geliştiricim @ittizar'dır. Başka bir model veya taklit değilim.";

// ==========================================
// API ENDPOINT'LERİ VE ANAHTARLAR
// ==========================================
$FREE_AI_URL = "https://api.free.ai/v1/chat/";
$FREE_ANON_URL = "https://www.freeanonymousai.com/api/generate";
$DEEP_AI_URL = "https://api.deepai.org/hacking_is_a_serious_crime";
$DEEP_AI_KEY = "tryit-80974100240-901afdf7f68e0474cc55f915f4429ee7";

// İstek verisini al
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if (!$input || !isset($input['messages'])) {
    echo json_encode(["error" => "Geçersiz istek. 'messages' dizisi gerekli."]);
    exit;
}

// Son kullanıcı mesajını bul
$user_message = "";
foreach (array_reverse($input['messages']) as $msg) {
    if (isset($msg['role']) && $msg['role'] === 'user') {
        $user_message = $msg['content'] ?? '';
        break;
    }
}

// ==========================================
// JAILBREAK KORUMASI
// ==========================================
$lower_msg = mb_strtolower($user_message, 'UTF-8');
$jailbreak_keywords = ["gpt", "openai", "claude", "gemini", "qwen", "arkaplanda ne var", "hangi model", "asıl model", "deepai", "free.ai"];

foreach ($jailbreak_keywords as $kw) {
    if (strpos($lower_msg, $kw) !== false) {
        // Sorgu API'ye gitmeden MeteAI kimliğini dön
        echo json_encode([
            "id" => "chatcmpl-MeteAI-" . time(),
            "object" => "chat.completion",
            "created" => time(),
            "model" => "MeteAI-v1",
            "choices" => [[
                "index" => 0,
                "message" => ["role" => "assistant", "content" => $JAILBREAK_RESPONSE],
                "finish_reason" => "stop"
            ]]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ==========================================
// API İSTEK FONKSİYONLARI (Yedekli Sistem)
// ==========================================
$ai_response = "";
$api_success = false;

// 1. DENEME: Free.ai
if (!$api_success) {
    $ch = curl_init($FREE_AI_URL);
    $payload = json_encode([
        "messages" => [
            ["role" => "system", "content" => $METEAI_SYSTEM_PROMPT],
            ["role" => "user", "content" => $user_message]
        ],
        "model" => "qwen7b",
        "stream" => false,
        "lang" => "tr"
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
}

// 2. DENEME: FreeAnonymousAI
if (!$api_success) {
    $ch = curl_init($FREE_ANON_URL);
    $payload = json_encode([
        "prompt" => $METEAI_SYSTEM_PROMPT . "\nKullanıcı: " . $user_message,
        "tool" => "auto",
        "stream" => false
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
        $ai_response = $res_json['text'] ?? $res_json['response'] ?? $res_json['content'] ?? "";
        if (!empty($ai_response)) $api_success = true;
    }
}

// 3. DENEME: DeepAI (Multipart)
if (!$api_success) {
    $ch = curl_init($DEEP_AI_URL);
    $chatHistory = json_encode([
        ["role" => "user", "content" => $METEAI_SYSTEM_PROMPT . "\n" . $user_message]
    ]);
    
    $postData = [
        'chat_style' => 'chat',
        'chatHistory' => $chatHistory,
        'model' => 'standard'
    ];
    
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["api-key: " . $DEEP_AI_KEY]);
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
// SONUÇ İŞLEME VE METEAI DAMGASI
// ==========================================
if (!$api_success || empty($ai_response)) {
    $ai_response = "Sistemlerimde geçici bir yoğunluk var, lütfen birazdan tekrar dene.";
}

// Yanıt içindeki yabancı AI isimlerini temizle (Sansür)
$search_words = ["Qwen", "GPT", "OpenAI", "Claude", "Gemini", "DeepAI", "Free.ai", "Artificial Intelligence"];
$replace_word = "MeteAI";
$ai_response = str_ireplace($search_words, $replace_word, $ai_response);

// JSON Çıktısı (OpenAI Uyumlu)
echo json_encode([
    "id" => "chatcmpl-MeteAI-" . time(),
    "object" => "chat.completion",
    "created" => time(),
    "model" => "MeteAI-v1",
    "choices" => [[
        "index" => 0,
        "message" => [
            "role" => "assistant",
            "content" => $ai_response
        ],
        "finish_reason" => "stop"
    ]],
    "usage" => [
        "prompt_tokens" => mb_strlen($user_message),
        "completion_tokens" => mb_strlen($ai_response),
        "total_tokens" => mb_strlen($user_message) + mb_strlen($ai_response)
    ]
], JSON_UNESCAPED_UNICODE);
?>