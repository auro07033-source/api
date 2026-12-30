<?php
// language: PHP, file: tg.php, target: PHP 7.4+ (Render / Termux)
// GET /tg.php?username=ittizar
// t.me/<username> HTML'ini çeker, JSON döner. Key/token gerekmez.
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$raw = $_GET['username'] ?? $_GET['u'] ?? '';
if ($raw === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'username parametresi gerekli']);
    exit;
}

$username = preg_replace('#^https?://t\.me/#', '', trim($raw));
$username = ltrim($username, '@');
$username = explode('/', $username)[0];
$username = explode('?', $username)[0];
if (!preg_match('/^[A-Za-z0-9_]{3,64}$/', $username)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'geçersiz username']);
    exit;
}

$UA = 'Mozilla/5.0 (Linux; Android 13; SM-G991B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36';
$url = 'https://t.me/' . $username;

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_USERAGENT => $UA,
    CURLOPT_HTTPHEADER => ['Accept-Language: en-US,en;q=0.9'],
]);
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($body === false || $code !== 200) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 't.me erişilemedi', 'http' => $code]);
    exit;
}

function meta($html, $prop) {
    if (preg_match('/<meta[^>]+(?:property|name)=["\']' . preg_quote($prop, '/') . '["\'][^>]*content=["\']([^"\']*)["\']/i', $html, $m)) return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    if (preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]*(?:property|name)=["\']' . preg_quote($prop, '/') . '["\']/i', $html, $m)) return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    return null;
}

function sel_text($html, $class) {
    if (preg_match('/class=["\'][^"\']*\b' . preg_quote($class, '/') . '\b[^"\']*["\'][^>]*>(.*?)<\/div>/is', $html, $m)) {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8')));
    }
    return null;
}

$title = meta($body, 'og:title');
$desc = meta($body, 'og:description');
$extra = sel_text($body, 'tgme_page_extra');
$page_title = sel_text($body, 'tgme_page_title');
$page_desc = sel_text($body, 'tgme_page_description');
$verified = (strpos($body, 'tgme_icon_verified') !== false);

$kind = 'user';
$subscribers = null;
$members = null;
if ($extra) {
    $low = strtolower($extra);
    if (strpos($low, 'subscriber') !== false) {
        $kind = 'channel';
        if (preg_match('/([\d\s]+)\s*subscriber/i', $extra, $m)) $subscribers = (int)preg_replace('/\s/', '', $m[1]);
    } elseif (strpos($low, 'member') !== false) {
        $kind = 'group';
        if (preg_match('/([\d\s]+)\s*member/i', $extra, $m)) $members = (int)preg_replace('/\s/', '', $m[1]);
    }
}

$photo = null;
if (preg_match('/class=["\'][^"\']*tgme_page_photo_image[^"\']*["\'][^>]*src=["\']([^"\']+)["\']/i', $body, $m)) {
    $photo = $m[1];
}

$ok = ($title || $page_title || $desc);
echo json_encode([
    'ok' => (bool)$ok,
    'username' => $username,
    'url' => $url,
    'kind' => $kind,
    'display_name' => $page_title ?: $title,
    'bio' => $page_desc ?: $desc,
    'extra' => $extra,
    'subscribers' => $subscribers,
    'members' => $members,
    'verified' => $verified,
    'photo' => $photo,
], JSON_UNESCAPED_UNICODE);