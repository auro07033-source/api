<?php
// Geliştirici: @ittizar
// BossGPT tarafından hazırlanmıştır.
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // CORS izni

function freeChatGPT($mesaj) {
    $base_url = "https://freechatgpt.info";
    $chat_url = "$base_url/chat/send";
    $cookie_file = __DIR__ . "/cookies.txt"; // Çerezleri burada saklayacağız
    
    // 1. Çerezleri ve CSRF Token'ını Al
    $csrf_token = "";
    $ch = curl_init("$base_url/chat");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookie_file,
        CURLOPT_COOKIEFILE => $cookie_file,
        CURLOPT_USERAGENT => "Mozilla/5.0 (Android 15; Mobile; rv:159.0) Gecko/159.0 Firefox/159.0",
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $html = curl_exec($ch);
    
    // HTML içinden CSRF token'ını çek
    if (preg_match('/<meta name="csrf-token" content="([^"]+)"/', $html, $matches)) {
        $csrf_token = $matches[1];
    }
    curl_close($ch);

    if (!$csrf_token) {
        return ["status" => "error", "response" => "CSRF Token alınamadı."];
    }

    // 2. AI'ya İsteği Gönder (Stream)
    $payload = json_encode([
        "messages" => [["role" => "user", "content" => $mesaj]]
    ]);

    $fingerprint = hash('sha256', uniqid()); // Rastgele parmak izi
    $full_response = "";

    $ch = curl_init($chat_url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            "User-Agent: Mozilla/5.0 (Android 15; Mobile; rv:159.0) Gecko/159.0 Firefox/159.0",
            "Accept: text/event-stream",
            "Content-Type: application/json",
            "X-CSRF-TOKEN: $csrf_token",
            "X-Browser-Fingerprint: $fingerprint",
            "X-Turnstile-Token: ",
            "Origin: $base_url",
            "Referer: $base_url/chat"
        ],
        CURLOPT_COOKIEJAR => $cookie_file,
        CURLOPT_COOKIEFILE => $cookie_file,
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_SSL_VERIFYPEER => false,
        // 3. Gelen Stream'i Oku
        CURLOPT_WRITEFUNCTION => function($ch, $chunk) use (&$full_response) {
            $lines = explode("\n", $chunk);
            foreach ($lines as $line) {
                if (strpos($line, 'data: ') === 0) {
                    $data_str = substr($line, 6);
                    if (trim($data_str) === '{"type":"done"}') continue;
                    
                    $data = json_decode($data_str, true);
                    if (isset($data['type']) && $data['type'] == 'text' && isset($data['content'])) {
                        $full_response .= $data['content'];
                    }
                }
            }
            return strlen($chunk);
        }
    ]);
    
    curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code != 200 || empty($full_response)) {
        return ["status" => "error", "response" => "AI yanıt veremedi veya yedek sisteme geçilmeli."];
    }

    return ["status" => "success", "response" => trim($full_response)];
}

// ==========================================
// API ÇALIŞMA MANTIĞI
// ==========================================
$mesaj = "";
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $mesaj = $_GET['q'] ?? '';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // JSON veya Form verisi al
    $input = json_decode(file_get_contents('php://input'), true);
    $mesaj = $input['message'] ?? $_POST['message'] ?? $_POST['q'] ?? '';
}

if (empty($mesaj)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Mesaj boş olamaz."], JSON_UNESCAPED_UNICODE);
    exit;
}

// AI'ya sor
$result = freeChatGPT($mesaj);

// Sonucu dön
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);