<?php
/* Bezoekersstatistieken zonder cookies.
   - We slaan geen IP-adressen op. Een bezoeker wordt per dag herkend aan een hash van IP + browser + een geheim
     dat elke dag nieuw is en daarna wordt weggegooid. Morgen is dezelfde bezoeker dus niet meer terug te vinden.
   - Per dag bewaren we alleen tellingen: aantal bezoekers, paginaweergaven, pagina's, merken, producten, landen,
     herkomst (welke site linkte) en apparaat.
   - Het land komt uit een vrije IP-landentabel (geo-whois-asn-country, CC0) in app/geo/. */

function stats_dir(): string { $d = wp_dir() . '/stats'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }

function stats_is_bot(string $ua): bool {
    return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|bing|google-|facebookexternalhit|embedly|preview|curl|wget|python|httpclient|java\/|go-http|headless|lighthouse|pingdom|uptime|monitor|scan|semrush|ahrefs|mj12|petal|yandex|baidu|dataprovider|feed/i', $ua);
}

/* Landcode voor een IP-adres, of '' als onbekend. */
function geo_country(string $ip): string {
    foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'GEOIP_COUNTRY_CODE'] as $h) {
        $c = strtoupper((string)($_SERVER[$h] ?? '')); if (preg_match('/^[A-Z]{2}$/', $c) && $c !== 'XX') return $c;
    }
    $bin = @inet_pton($ip); if ($bin === false) return '';
    if (strlen($bin) === 4) { $file = __DIR__ . '/geo/ip4.bin'; $kl = 4; $key = $bin; }
    else {
        if (str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) { $file = __DIR__ . '/geo/ip4.bin'; $kl = 4; $key = substr($bin, 12); }
        else { $file = __DIR__ . '/geo/ip6.bin'; $kl = 8; $key = substr($bin, 0, 8); }
    }
    $rl = $kl + 2; $sz = @filesize($file); if (!$sz) return '';
    $fp = fopen($file, 'rb'); $lo = 0; $hi = intdiv($sz, $rl) - 1; $hit = -1;
    while ($lo <= $hi) {
        $mid = ($lo + $hi) >> 1; fseek($fp, $mid * $rl); $k = fread($fp, $kl);
        if (strcmp($k, $key) <= 0) { $hit = $mid; $lo = $mid + 1; } else $hi = $mid - 1;
    }
    $c = '';
    if ($hit >= 0) { fseek($fp, $hit * $rl + $kl); $c = (string)fread($fp, 2); }
    fclose($fp);
    return preg_match('/^[A-Z]{2}$/', $c) ? $c : '';
}

/* Telt de huidige paginaweergave. Wordt na het tonen van de pagina aangeroepen (alleen bij status 200). */
function stats_track(string $page, string $arg): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || http_response_code() !== 200) return;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (stats_is_bot($ua) || isset($_COOKIE['wp_adm'])) return;
    $pf = strtolower((string)($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? $_SERVER['HTTP_X_MOZ'] ?? ''));
    if (str_contains($pf, 'prefetch')) return;

    $day = date('Y-m-d'); $dir = stats_dir();
    $fp = fopen($dir . '/.lock', 'c'); if (!$fp) return; flock($fp, LOCK_EX);
    /* dagelijks geheim; oude geheimen en bezoekerslijsten gaan weg */
    $saltf = $dir . '/salt-' . $day;
    if (!is_file($saltf)) {
        foreach (glob($dir . '/{salt,seen}-*', GLOB_BRACE) ?: [] as $old) @unlink($old);
        file_put_contents($saltf, bin2hex(random_bytes(16)));
    }
    $vid = substr(hash('sha256', file_get_contents($saltf) . '|' . ip() . '|' . $ua), 0, 16);
    $seenf = $dir . '/seen-' . $day; $seen = is_file($seenf) ? (string)file_get_contents($seenf) : '';
    $new = !str_contains($seen, $vid . "\n");
    if ($new) file_put_contents($seenf, $vid . "\n", FILE_APPEND);

    $f = $dir . '/' . $day . '.json';
    $d = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    $inc = function (string $grp, string $k) use (&$d) { if ($k === '') return; $d[$grp][$k] = ($d[$grp][$k] ?? 0) + 1; };
    $d['views'] = ($d['views'] ?? 0) + 1;
    $path = '/' . trim($page . ($arg !== '' ? '/' . $arg : ''), '/');
    if ($page === 'kennis' || $page === 'product' || $page === 'merk' || $page === '' || preg_match('/^[a-z0-9\-]+$/', $page)) $inc('pages', mb_substr($path, 0, 120));
    if ($page === 'merk') { $b = brand_by_slug($arg); if ($b) $inc('brands', $b); }
    if ($page === 'product') { $p = product($arg); if ($p) { $inc('products', (string)$p['id']); if (!empty($p['brand'])) $inc('brands', (string)$p['brand']); } }
    /* Advertentiecampagnes: een bezoek dat binnenkomt via een link met utm_campaign (of Googles gclid) telt als
       één aankomst uit die campagne. Alleen de campagnenaam wordt geteld, niets over de bezoeker. */
    $camp = preg_replace('/[^a-z0-9\-_.]/', '', strtolower((string)($_GET['utm_campaign'] ?? '')));
    $src = preg_replace('/[^a-z0-9\-_.]/', '', strtolower((string)($_GET['utm_source'] ?? '')));
    if ($camp !== '') $inc('camps', mb_substr(($src !== '' ? $src . ' · ' : '') . $camp, 0, 80));
    elseif (isset($_GET['gclid']) || isset($_GET['gbraid']) || isset($_GET['wbraid'])) $inc('camps', 'google · advertentie');
    if ($new) {
        $d['visitors'] = ($d['visitors'] ?? 0) + 1;
        $inc('countries', geo_country(ip()) ?: '??');
        $inc('devices', preg_match('/iPad|Tablet/i', $ua) ? 'tablet' : (preg_match('/Mobi|Android|iPhone/i', $ua) ? 'mobiel' : 'computer'));
        $inc('lang', lang());
        $ref = strtolower((string)parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST));
        $ref = preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $ref);
        $own = ['wattpack.nl', 'wattpack.eu', 'deepskyblue-panther-977781.hostingersite.com'];
        $inc('refs', $ref === '' || in_array($ref, $own, true) ? '(direct)' : mb_substr($ref, 0, 80));
    }
    foreach (['pages' => 300, 'refs' => 200, 'products' => 300, 'camps' => 100] as $g => $max) if (isset($d[$g]) && count($d[$g]) > $max) { arsort($d[$g]); $d[$g] = array_slice($d[$g], 0, $max, true); }
    file_put_contents($f . '.tmp', json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); rename($f . '.tmp', $f);
    flock($fp, LOCK_UN); fclose($fp);
}

/* Een betaalde bestelling die binnenkwam via een advertentiecampagne (campagnenaam bewaard in de browser van de klant). */
function stats_order(string $camp, float $total): void {
    $dir = stats_dir(); $fp = fopen($dir . '/.lock', 'c'); if (!$fp) return; flock($fp, LOCK_EX);
    $f = $dir . '/' . date('Y-m-d') . '.json';
    $d = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    $d['camp_orders'][$camp] = ($d['camp_orders'][$camp] ?? 0) + 1;
    $d['camp_rev'][$camp] = round(($d['camp_rev'][$camp] ?? 0) + $total, 2);
    file_put_contents($f . '.tmp', json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); rename($f . '.tmp', $f);
    flock($fp, LOCK_UN); fclose($fp);
}

/* Telt de dagen van een periode op. */
function stats_range(int $days): array {
    $sum = ['views' => 0, 'visitors' => 0, 'daily' => []];
    for ($i = $days - 1; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-$i day"));
        $d = wp_read('stats/' . $day . '.json', []);
        $sum['daily'][$day] = [(int)($d['visitors'] ?? 0), (int)($d['views'] ?? 0)];
        $sum['views'] += (int)($d['views'] ?? 0); $sum['visitors'] += (int)($d['visitors'] ?? 0);
        foreach (['pages', 'brands', 'products', 'countries', 'devices', 'refs', 'lang', 'camps', 'camp_orders', 'camp_rev'] as $g) foreach ($d[$g] ?? [] as $k => $n) $sum[$g][$k] = ($sum[$g][$k] ?? 0) + $n;
    }
    foreach (['pages', 'brands', 'products', 'countries', 'devices', 'refs', 'lang', 'camps', 'camp_orders', 'camp_rev'] as $g) { $sum[$g] = $sum[$g] ?? []; arsort($sum[$g]); }
    return $sum;
}

function country_name(string $cc): string {
    static $N = ['NL' => 'Nederland', 'BE' => 'België', 'DE' => 'Duitsland', 'FR' => 'Frankrijk', 'GB' => 'Verenigd Koninkrijk', 'US' => 'Verenigde Staten', 'LU' => 'Luxemburg',
        'ES' => 'Spanje', 'IT' => 'Italië', 'PL' => 'Polen', 'AT' => 'Oostenrijk', 'CH' => 'Zwitserland', 'DK' => 'Denemarken', 'SE' => 'Zweden', 'NO' => 'Noorwegen', 'FI' => 'Finland',
        'IE' => 'Ierland', 'PT' => 'Portugal', 'CZ' => 'Tsjechië', 'CN' => 'China', 'IN' => 'India', 'CA' => 'Canada', 'AU' => 'Australië', 'TR' => 'Turkije', 'RU' => 'Rusland',
        'SG' => 'Singapore', 'JP' => 'Japan', 'BR' => 'Brazilië', 'SR' => 'Suriname', 'CW' => 'Curaçao', 'AW' => 'Aruba', 'ZA' => 'Zuid-Afrika', 'UA' => 'Oekraïne', 'RO' => 'Roemenië',
        'HU' => 'Hongarije', 'GR' => 'Griekenland', 'HK' => 'Hongkong', 'KR' => 'Zuid-Korea', 'VN' => 'Vietnam', 'ID' => 'Indonesië', 'MA' => 'Marokko', '??' => 'Onbekend'];
    return $N[$cc] ?? $cc;
}
