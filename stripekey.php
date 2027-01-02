<?php
// language: PHP 8+, file: key_checker.php, target: web sunucu (Apache/Nginx + PHP-FPM)
// Sahip: @ittizar
// Kullanım: key_checker.php?key=sk_live_...

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Powered-By: @ittizar');

const OWNER = '@ittizar';
const OWNER_URL = 'https://t.me/ittizar';

$RATE_LIMIT_MAX = 20;
$RATE_WINDOW_SEC = 60;
$STORE_DIR = sys_get_temp_dir() . '/keychecker_rl';
if (!is_dir($STORE_DIR)) {
    @mkdir($STORE_DIR, 0777, true);
}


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


function stripe_get(string $url, string $secret): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secret,
            'Stripe-Version: 2020-08-27',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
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

// ── parametre ──
$key = trim((string)($_GET['key'] ?? ''));
if ($key === '') {
    json_out(['ok' => false, 'hata' => 'key parametresi gerekli'], 400);
}

// Stripe secret key biçim kontrolü
if (!preg_match('/^(sk|rk)_(live|test)_[A-Za-z0-9]+$/', $key)) {
    json_out([
        'ok' => false,
        'gecerli' => false,
        'hata' => 'bu bir Stripe secret key formatında değil',
        'bicim' => 'sk_live_... / sk_test_... / rk_live_... / rk_test_...',
    ], 400);
}

$mode = strpos($key, '_live_') !== false ? 'live' : 'test';

// ── Stripe'a sor ──
$acct = stripe_get('https://api.stripe.com/v1/account', $key);

if (isset($acct['error'])) {
    $msg = $acct['error']['message'] ?? 'bilinmeyen hata';
    $type = $acct['error']['type'] ?? null;
    $code = $acct['error']['code'] ?? null;

    json_out([
        'ok' => false,
        'gecerli' => false,
        'mod' => $mode,
        'mesaj' => $msg,
        'tip' => $type,
        'kod' => $code,
        'stripe' => $acct['error'],
    ]);
}

// geçerli — hesap bilgileri
$out = [
    'ok' => true,
    'gecerli' => true,
    'mod' => $mode,
    'hesap_id' => $acct['id'] ?? null,
    'email' => $acct['email'] ?? null,
    'ulke' => $acct['country'] ?? null,
    'para_birimi' => $acct['default_currency'] ?? null,
    'isim' => $acct['settings']['dashboard']['display_name'] ?? null,
    'charges_enabled' => $acct['charges_enabled'] ?? null,
    'payouts_enabled' => $acct['payouts_enabled'] ?? null,
];

// bakiye de çek
$bal = stripe_get('https://api.stripe.com/v1/balance', $key);
if (!isset($bal['error'])) {
    $out['bakiye'] = [];
    foreach (($bal['available'] ?? []) as $b) {
        $out['bakiye'][] = [
            'tutar' => ($b['amount'] ?? 0) / 100,
            'para_birimi' => $b['currency'] ?? null,
        ];
    }
}

json_out($out);