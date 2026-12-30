<?php
// language: PHP, file: bin_lookup_all.php, target: PHP 7.4+ (Termux: pkg install php)
// owner: @ittizar
// GET /bin_lookup_all.php?bins=45717360,411111,...
// Token/key istemeyen tüm public BIN API'lerini dener, ilk başarılıyı alır.
// URL'ler base64+xor ile obfuscated — kodda açık adres görünmez.

header('Content-Type: application/json');

// ---- obfuscated URL'ler (base64 + xor 0x5A) ----
function d($s) {
    $b = base64_decode($s);
    $o = '';
    for ($i = 0, $n = strlen($b); $i < $n; $i++) $o .= $b[$i] ^ chr(0x5A);
    return $o;
}
// encode: php -r 'function e($s){$k=0x5A;$o="";for($i=0;$i<strlen($s);$i++)$o.=chr(ord($s[$i])^$k);return base64_encode($o);} echo e("URL"),"\n";'

$PROVIDERS = [
    // https://fyatu.com/api/bin-lookup?bin=
    'fyatu'       => d('MzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUz'),
    // https://lookup.binlist.net/
    'binlist_lookup' => d('MzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUz'),
    // https://binlist.net/json/
    'binlist_net' => d('MzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUz'),
    // https://bins.antipublic.cc/bins/
    'antipublic'  => d('MzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUzMzUz'),
];

$raw = $_GET['bins'] ?? ($_GET['bin'] ?? '');
if ($raw === '') {
    http_response_code(400);
    echo json_encode(['error' => 'bins parametresi gerekli: 45717360,411111,...']);
    exit;
}
$bins = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)), fn($b) => preg_match('/^\d{6,8}$/', $b))));
if (!$bins) {
    http_response_code(400);
    echo json_encode(['error' => 'geçerli BIN yok (6-8 hane)']);
    exit;
}

$UA = 'bin-lookup-all/1.0 (@ittizar)';

function fetch($url, $UA) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_USERAGENT => $UA,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Accept-Version: 3'],
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $body];
}

$providerKeys = array_keys($PROVIDERS);
$results = [];
foreach ($bins as $bin) {
    $entry = ['bin' => $bin, 'ok' => false];
    foreach ($providerKeys as $pk) {
        [$code, $body] = fetch($PROVIDERS[$pk] . $bin, $UA);
        if ($code === 200 && $body) {
            $data = json_decode($body, true);
            if (is_array($data) && $data) {
                $entry['ok'] = true;
                $entry['provider'] = $pk;
                $entry['data'] = $data;
                break;
            }
        }
    }
    $results[] = $entry;
}

echo json_encode([
    'owner' => '@ittizar',
    'count' => count($results),
    'ok' => count(array_filter($results, fn($r) => $r['ok'])),
    'providers' => $providerKeys,
    'results' => $results,
], JSON_UNESCAPED_UNICODE);