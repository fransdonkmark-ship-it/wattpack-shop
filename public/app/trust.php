<?php
/* Vertrouwen en gemak: WhatsApp en openingstijden, concrete garantie, levertijd met verwachte leverdatum. */
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'trust.php') { http_response_code(404); exit; }

/* WhatsApp-nummer in internationale vorm (31612345678). Zonder apart nummer: het telefoonnummer, als dat een 06-nummer is. */
function wa_number(): ?string {
    $s = settings(); if (!empty($s['whatsapp_off'])) return null;
    $n = preg_replace('/[^0-9+]/', '', (string)($s['whatsapp'] ?: $s['phone']));
    if (preg_match('/^(?:\+31|0031|0)(6\d{8})$/', $n, $m)) return '31' . $m[1];
    if (!empty($s['whatsapp']) && preg_match('/^\+?(\d{10,15})$/', $n, $m)) return $m[1];
    return null;
}
function wa_link(string $about = ''): string {
    $n = wa_number(); if (!$n) return '';
    $txt = lang() === 'en' ? 'Hi Wattpack, I have a question' . ($about !== '' ? ' about ' . $about : '') . '.' : 'Hoi Wattpack, ik heb een vraag' . ($about !== '' ? ' over ' . $about : '') . '.';
    return 'https://wa.me/' . $n . '?text=' . rawurlencode($txt);
}
function hours_txt(): string { return trim((string)(settings()['hours'] ?? '')); }

/* ---------- levertijd ---------- */
/* Levertijd van de leverancier die het product levert; anders de algemene levertijd uit de instellingen. */
function p_delivery_days(array $p): string {
    if (($po = p_preorder($p)) !== null) return $po;
    $o = best_offer($p); $d = $o ? trim((string)(suppliers()[$o['supplier']]['delivery_days'] ?? '')) : '';
    return $d !== '' ? $d : (string)settings()['delivery_days'];
}
function p_delivery_txt(array $p): string { $d = p_delivery_days($p); return lang() === 'en' ? preg_replace(['/\btot\b/', '/werkdagen/', '/dagen/'], ['to', 'working days', 'days'], $d) : $d; }
/* Werkdag: geen weekend en geen vaste feestdagen waarop vervoerders niet rijden. Pasen en Pinksteren bewegen; die tellen we niet mee. */
function is_workday(int $ts): bool {
    if ((int)date('N', $ts) >= 6) return false;
    $md = date('m-d', $ts); if (in_array($md, ['01-01', '04-27', '12-25', '12-26'], true)) return false;
    $y = (int)date('Y', $ts); $e = easter_ts($y);
    foreach ([1, 39, 50] as $off) if (date('Y-m-d', $ts) === date('Y-m-d', strtotime("+$off days", $e))) return false;   // 2e paasdag, Hemelvaart, 2e pinksterdag
    return true;
}
function easter_ts(int $y): int { $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $mo = intdiv($h + $l - 7 * $m + 114, 31); $da = (($h + $l - 7 * $m + 114) % 31) + 1; return mktime(12, 0, 0, $mo, $da, $y); }
function add_workdays(int $ts, int $n): int { while ($n > 0) { $ts = strtotime('+1 day', $ts); if (is_workday($ts)) $n--; } return $ts; }
/* Verwachte leverdatum als [van, tot], of null als de levertijd geen "X tot Y werkdagen" is. Na 15:00 telt de volgende werkdag als dag 0. */
function p_delivery_range(array $p, ?int $now = null): ?array {
    if (!preg_match('/(\d+)\s*(?:tot|-|–)\s*(\d+)\s*werkdag/i', p_delivery_days($p), $m) && !preg_match('/(\d+)()\s*werkdag/i', p_delivery_days($p), $m)) return null;
    $a = (int)$m[1]; $b = $m[2] === '' ? $a : (int)$m[2];
    $t = mktime(12, 0, 0, (int)date('n', $now ?? time()), (int)date('j', $now ?? time()), (int)date('Y', $now ?? time()));
    if ((int)date('G', $now ?? time()) >= 15 || !is_workday($t)) $t = add_workdays($t, 1);
    return [add_workdays($t, $a), add_workdays($t, $b)];
}
function nl_day(int $ts): string {
    $en = lang() === 'en';
    $d = $en ? ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] : ['', 'ma', 'di', 'wo', 'do', 'vr', 'za', 'zo'];
    $mo = $en ? ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] : ['', 'jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
    return $d[(int)date('N', $ts)] . ' ' . date('j', $ts) . ' ' . $mo[(int)date('n', $ts)];
}
function p_delivery_expect(array $p): string {
    $r = p_delivery_range($p); if (!$r) return '';
    return $r[0] === $r[1] ? nl_day($r[0]) : nl_day($r[0]) . ' – ' . nl_day($r[1]);
}

/* ---------- garantie ---------- */
/* Eenmalig: fabrieksgarantie per merk (bronnen 14-12-2026: Solar Magazine productzoeker, TechRadar, Anker SOLIX, Slimster).
   Alleen invullen waar nog niets staat. Anker en HYXiPOWER per product, omdat de termijn per serie verschilt of niet bekend is. */
const WP_WARRANTY_SEED = '2026-12-14-garantie';
function warranty_seed_apply(): void {
    $vf = wp_dir() . '/warranty_seed_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_WARRANTY_SEED) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $B = wp_read('brands.json');
    $set = ['AEG' => 10, 'Hoymiles' => 10, 'Jackery' => 10, 'Marstek' => 10, 'Sessy' => 10, 'Sigenergy' => 10, 'Zendure' => 10];
    foreach ($set as $bn => $y) {
        if (!isset($B[$bn])) continue;
        if (empty($B[$bn]['warranty_y'])) $B[$bn]['warranty_y'] = $y;
        if ($bn === 'Sessy' && empty($B[$bn]['warranty'])) $B[$bn]['warranty'] = '10 jaar op de batterij, 5 jaar op de omvormer';
    }
    wp_write('brands.json', $B); brands(true);
    $P = wp_read('products.json');
    foreach ($P as &$x) if (in_array($x['id'], ['anker-solarbank-max-ac', 'anker-bp7000'], true) && empty($x['warranty_y'])) $x['warranty_y'] = 10;
    unset($x); wp_write('products.json', $P); products(true);
    file_put_contents($vf, WP_WARRANTY_SEED); flock($fp, LOCK_UN); fclose($fp);
    wp_log('garantie per merk ingevuld');
}
