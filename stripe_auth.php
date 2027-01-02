<?php
// language: PHP 8+, file: stripe_auth.php, target: https://ittizarservice.onrender.com/stripe_auth.php
// Sahip: @ittizar
// Kullanım: stripe_auth.php?cc=...&mes=...&yil=...&cvv=...

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Powered-By: @ittizar');

const OWNER = '@ittizar';
const OWNER_URL = 'https://t.me/ittizar';

// ── ayarlar ──
$RATE_LIMIT_MAX = 10;
$RATE_WINDOW_SEC = 60;
$STORE_DIR = sys_get_temp_dir() . '/stripe_ratelimit';
if (!is_dir($STORE_DIR)) {
    @mkdir($STORE_DIR, 0777, true);
}

// ── Stripe anahtarları (sabit) ──
$STRIPE_SECRET = 'sk_live_51ONMPJCYEondzKCZ...'; // buraya kendi secret anahtarını yaz
$STRIPE_PUBLIC = 'pk_live_51ONMPJCYEondzKCZD7N8xv2rgbCsyLOv2tEYGupao0fdROvY0DrlEZh1gUKuofYPBfD8NK35GGAV6t4OBMjHuIA200FTFfkaiy';
$STRIPE_VERSION = '2020-08-27';

// ── yardımcılar ──
function client_ip(): string {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function json_out(array $data, int $code = 200): void {
    $data['owner'] = OWNER;
    $data['owner_url'] = OWNER_URL;
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function rate_limit_check(string $ip, string $dir, int $max, int $window): array {
    $file = $dir . '/' . hash('sha256', $ip) . '.json';
    $now = time();
    $hits = [];
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $decoded = json_decode($raw ?: '[]', true);
        if (is_array($decoded)) {
            foreach ($decoded as $ts) {
                if (is_int($ts) && $ts > $now - $window) {
                    $hits[] = $ts;
                }
            }
        }
    }
    if (count($hits) >= $max) {
        $oldest = min($hits);
        $retry = max(0, $oldest + $window - $now);
        return [false, $retry, count($hits)];
    }
    $hits[] = $now;
    @file_put_contents($file, json_encode($hits), LOCK_EX);
    return [true, 0, count($hits)];
}

function stripe_post(string $url, array $fields, array $headers): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false) {
        return ['error' => ['message' => 'curl: ' . $err], 'http_code' => 0];
    }
    $decoded = json_decode($body, true);
    return is_array($decoded) ? $decoded : ['raw' => $body, 'http_code' => $code];
}

// ── sadece GET ──
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    json_out(['ok' => false, 'hata' => 'sadece GET kabul ediyoruz'], 405);
}

// ── rate limit ──
$ip = client_ip();
[$allowed, $retry, $used] = rate_limit_check($ip, $STORE_DIR, $RATE_LIMIT_MAX, $RATE_WINDOW_SEC);

header('X-RateLimit-Limit: ' . $RATE_LIMIT_MAX);
header('X-RateLimit-Remaining: ' . max(0, $RATE_LIMIT_MAX - $used));

if (!$allowed) {
    header('Retry-After: ' . $retry);
    json_out([
        'ok' => false,
        'hata' => 'çok hızlı gidiyorsun, biraz yavaşla',
        'retry_after' => $retry,
    ], 429);
}

// ── parametreler ──
$cc  = preg_replace('/\D/', '', (string)($_GET['cc'] ?? ''));
$mes = str_pad((string)($_GET['mes'] ?? ''), 2, '0', STR_PAD_LEFT);
$yil = (string)($_GET['yil'] ?? '');
$cvv = preg_replace('/\D/', '', (string)($_GET['cvv'] ?? ''));

if (strlen($cc) < 13 || strlen($cc) > 19) {
    json_out(['ok' => false, 'hata' => 'kart numarası 13-19 hane olmalı'], 400);
}
if (!ctype_digit($mes) || (int)$mes < 1 || (int)$mes > 12) {
    json_out(['ok' => false, 'hata' => 'ay 01-12 arası olmalı'], 400);
}
if (!ctype_digit($yil) || strlen($yil) < 2) {
    json_out(['ok' => false, 'hata' => 'yıl 2 ya da 4 hane olmalı'], 400);
}
if (strlen($yil) === 2) {
    $yil = '20' . $yil;
}
if (!ctype_digit($cvv) || strlen($cvv) < 3) {
    json_out(['ok' => false, 'hata' => 'cvv en az 3 hane olmalı'], 400);
}

// ── 1) SetupIntent ──
$r1 = stripe_post(
    'https://api.stripe.com/v1/setup_intents',
    ['payment_method_types[]' => 'card'],
    [
        'Authorization: Bearer ' . $STRIPE_SECRET,
        'Stripe-Version: ' . $STRIPE_VERSION,
        'Content-Type: application/x-www-form-urlencoded',
    ]
);

if (empty($r1['client_secret']) || empty($r1['id'])) {
    json_out([
        'ok' => false,
        'asama' => 'setup_intent',
        'hata' => $r1['error']['message'] ?? 'client_secret gelmedi',
        'stripe' => $r1,
    ], 502);
}

$intent_id = $r1['id'];
$client_secret = $r1['client_secret'];

// ── 2) onay ──
$confirm_fields = [
    'client_secret' => $client_secret,
    'expand[0]' => 'payment_method',
    'payment_method_data[allow_redisplay]' => 'unspecified',
    'payment_method_data[billing_details][address][country]' => 'TR',
    'payment_method_data[card][cvc]' => $cvv,
    'payment_method_data[card][exp_month]' => $mes,
    'payment_method_data[card][exp_year]' => $yil,
    'payment_method_data[card][number]' => $cc,
    'payment_method_data[type]' => 'card',
    'use_stripe_sdk' => 'true',
];

$r2 = stripe_post(
    'https://api.stripe.com/v1/setup_intents/' . urlencode($intent_id) . '/confirm',
    $confirm_fields,
    [
        'Authorization: Bearer ' . $STRIPE_PUBLIC,
        'Stripe-Version: ' . $STRIPE_VERSION,
        'Content-Type: application/x-www-form-urlencoded',
    ]
);

// ── 3) sonuç ──
if (isset($r2['error'])) {
    json_out([
        'ok' => false,
        'asama' => 'confirm',
        'reddedildi' => true,
        'mesaj' => $r2['error']['message'] ?? 'bilinmeyen hata',
        'kod' => $r2['error']['decline_code'] ?? $r2['error']['code'] ?? null,
        'stripe' => $r2['error'],
    ]);
}

$status = $r2['status'] ?? 'bilinmiyor';
json_out([
    'ok' => $status === 'succeeded',
    'durum' => $status,
    'intent_id' => $intent_id,
    'stripe' => $r2,
]);