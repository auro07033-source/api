<?php
// language: PHP, file: bin_lookup.php, target: PHP 7.4+ (Termux: pkg install php)
// owner: @ittizar
// GET /bin_lookup.php?bins=45717360,411111,...
// BIN (6-8 hane) → banka, kart tipi, ülke. binsxrg.php?bin= kullanır.

header('Content-Type: application/json');

$raw = $_GET['bins'] ?? ($_GET['bin'] ?? '');
if ($raw === '') { http_response_code(400); echo json_encode(['error' => 'bins gerekli']); exit; }
$bins = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)), fn($b) => preg_match('/^\d{6,8}$/', $b))));
if (!$bins) { http_response_code(400); echo json_encode(['error' => 'geçerli BIN yok (6-8 hane)']); exit; }

$API = 'https://ittizarservice.onrender.com/binsxrg.php?bin=';
$UA = 'bin-lookup/1.0 (@ittizar)';
$CONC = 10;
$mh = curl_multi_init(); $handles = []; $results = []; $idx = 0; $total = count($bins);

$add = function ($bin) use (&$handles, $mh, $API, $UA) {
    $ch = curl_init($API . $bin);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_USERAGENT => $UA, CURLOPT_FOLLOWLOCATION => true]);
    curl_multi_add_handle($mh, $ch);
    $handles[] = ['ch' => $ch, 'bin' => $bin];
};

while ($idx < $total || $handles) {
    while ($idx < $total && count($handles) < $CONC) $add($bins[$idx++]);
    do { $status = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.3); } while ($active && $status == CURLM_OK);
    while ($info = curl_multi_info_read($mh)) {
        $ch = $info['handle']; $body = curl_multi_getcontent($ch); $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        foreach ($handles as $k => $h) { if ($h['ch'] === $ch) { $bin = $h['bin']; unset($handles[$k]); break; } }
        $handles = array_values($handles);
        $d = $body !== false ? json_decode($body, true) : null;
        $results[] = is_array($d)
            ? ['bin' => $bin, 'ok' => true, 'scheme' => $d['scheme'] ?? null, 'type' => $d['type'] ?? null,
               'brand' => $d['brand'] ?? null, 'bank' => $d['bank']['name'] ?? null,
               'country' => $d['country']['name'] ?? null, 'cc' => $d['country']['alpha2'] ?? null]
            : ['bin' => $bin, 'ok' => false, 'http' => $http];
        curl_multi_remove_handle($mh, $ch); curl_close($ch);
    }
}
curl_multi_close($mh);
echo json_encode(['owner' => '@ittizar', 'count' => count($results),
    'ok' => count(array_filter($results, fn($r) => $r['ok'])), 'results' => $results], JSON_UNESCAPED_UNICODE);