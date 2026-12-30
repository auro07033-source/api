<?php
// language: PHP, file: deepseek.php, target: PHP 7.4+ (Render / Termux)
// GET /deepseek.php?q=selam
// DeepAI chat endpoint'ine gider, JSON döner. owner: @ittizar

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$OWNER = '@ittizar';

$q = $_GET['q'] ?? ($_GET['prompt'] ?? ($_GET['message'] ?? ''));
if ($q === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'owner' => $OWNER, 'error' => 'q parametresi gerekli']);
    exit;
}
$q = trim($q);
$model = $_GET['model'] ?? 'deepseek-v4.1-flash';
$session = $_GET['session'] ?? 'a9aca989-c408-49c8-b588-02e5faf2ac4c';

$API = 'https://api.deepai.org/hacking_is_a_serious_crime';
$KEY = 'tryit-19601983096-22ebcf321f668462666944d5bded63e2';
$UA  = 'Mozilla/5.0 (Android 15; Mobile; rv:162.0) Gecko/162.0 Firefox/162.0';

$history = json_encode([['role' => 'user', 'content' => $q]], JSON_UNESCAPED_UNICODE);

$fields = [
    'chat_style' => 'chat',
    'language' => 'en',
    'web_access_enabled' => 'true',
    'sandbox_enabled' => 'false',
    'chatHistory' => $history,
    'model' => $model,
    'session_uuid' => $session,
    'sensitivity_request_id' => sprintf('%s-%s-%s-%s-%s',
        bin2hex(random_bytes(4)), bin2hex(random_bytes(2)), bin2hex(random_bytes(2)),
        bin2hex(random_bytes(2)), bin2hex(random_bytes(6))),
    'tool_activity_support' => '1',
    'thinking_image_tool_support' => '1',
    'hacker_is_stinky' => 'very_stinky',
    'enabled_tools' => '["image_generator","image_editor"]',
];

$ch = curl_init($API);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $fields,
    CURLOPT_HTTPHEADER => [
        'User-Agent: ' . $UA,
        'api-key: ' . $KEY,
        'Origin: https://deepai.org',
        'Referer: https://deepai.org/',
        'Accept: */*',
    ],
    CURLOPT_COOKIE => 'deepai_device_id=WTO-Lr5TyWjRXjQXc4WlRDQskYg4FSz9OVKMI3ouy7g; user_sees_ads=true',
    CURLOPT_TIMEOUT => 90,
    CURLOPT_CONNECTTIMEOUT => 20,
]);
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$ct   = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$err  = curl_error($ch);
curl_close($ch);

if ($body === false) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'owner' => $OWNER, 'error' => 'DeepAI erişilemedi', 'detail' => $err]);
    exit;
}
if ($code !== 200) {
    http_response_code($code >= 400 ? $code : 502);
    echo json_encode(['ok' => false, 'owner' => $OWNER, 'http' => $code, 'error' => substr($body, 0, 300)]);
    exit;
}

$response = null;
if (stripos($ct, 'text/plain') !== false) {
    $response = trim($body);
} else {
    $j = json_decode($body, true);
    if (is_array($j)) {
        foreach ([
            ['output'], ['response'], ['data', 'output'], ['data', 'response'],
            ['choices', 0, 'message', 'content'],
        ] as $path) {
            $cur = $j; $ok = true;
            foreach ($path as $p) {
                if (is_array($cur) && array_key_exists($p, $cur)) {
                    $cur = $cur[$p];
                } else { $ok = false; break; }
            }
            if ($ok && is_string($cur) && $cur !== '') { $response = $cur; break; }
        }
        if ($response === null) $response = $body;
    } else {
        $out = [];
        foreach (explode("\n", $body) as $line) {
            $line = trim($line);
            if (strpos($line, 'data:') === 0) {
                $payload = trim(substr($line, 5));
                if ($payload === '[DONE]') continue;
                $jd = json_decode($payload, true);
                if (is_array($jd)) {
                    $out[] = $jd['response'] ?? $jd['output'] ?? $jd['content'] ?? '';
                } else {
                    $out[] = $payload;
                }
            }
        }
        $response = implode('', $out) ?: $body;
    }
}

echo json_encode([
    'ok' => true,
    'owner' => $OWNER,
    'model' => $model,
    'query' => $q,
    'response' => $response,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);