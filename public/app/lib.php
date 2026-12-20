<?php
/* wattpack webshop – gedeelde functies voor winkel en beheer.
   Gegevens staan buiten public_html in ../wattpack-data (zelfde aanpak als BATTNEXUS).
   Geheimen (Mollie-sleutels, wachtwoord-hash) staan alleen daar, nooit in code of JavaScript. */
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'lib.php') { http_response_code(404); exit; }
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Amsterdam');
mb_internal_encoding('UTF-8');

const WP_VERSION = '1.0.0';
const WP_TYPES = ['pakket', 'stekker', 'thuis', 'uitbreiding', 'omvormer', 'accessoire'];
const WP_FUNCS = ['meter', 'montage', 'kabel', 'noodstroom', 'communicatie', 'overig'];
require_once __DIR__ . '/market.php';
require_once __DIR__ . '/packages.php';
require_once __DIR__ . '/trust.php';
require_once __DIR__ . '/wwk.php';
require_once __DIR__ . '/solardeals.php';
require_once __DIR__ . '/promos.php';

/* ---------- opslag ---------- */
function wp_dir(): string {
    static $d = null; if ($d) return $d;
    $pub = dirname(__DIR__);                       // public_html
    foreach ([dirname($pub) . '/wattpack-data', __DIR__ . '/data'] as $c) {
        if (!is_dir($c)) @mkdir($c, 0700, true);
        if (is_dir($c) && is_writable($c)) {
            foreach (['orders', 'media-src', 'log'] as $sub) if (!is_dir("$c/$sub")) @mkdir("$c/$sub", 0700, true);
            if (!is_file("$c/.htaccess")) @file_put_contents("$c/.htaccess", "Require all denied\nDeny from all\n");
            if (!is_file("$c/products.json")) @copy(__DIR__ . '/seed/products.json', "$c/products.json");
            if (!is_file("$c/suppliers.json")) @copy(__DIR__ . '/seed/suppliers.json', "$c/suppliers.json");
            if (!is_file("$c/brands.json")) @copy(__DIR__ . '/seed/brands.json', "$c/brands.json");
            $d = $c; seed_migrate(); natec_prices_apply(); apex_prices_apply(); price_research_apply(); margin_rule_apply(); market_prices_apply(); margin_rule2_apply(); margin_rule3_apply(); pkg_seed_apply(); warranty_seed_apply(); brand_remove_apply(); solardeals_apply(); solardeals_imgs_apply(); solardeals_imgs_kick(); promo_seed_apply(); return $d;
        }
    }
    http_response_code(500); exit('Gegevensmap niet schrijfbaar.');
}
/* Eenmalig (wens Mark, 15-12-2026): de merken Sessy en HYXiPOWER helemaal uit de webshop.
   Producten, merkpagina's en hun foto's gaan weg. Bestellingen blijven ongewijzigd. */
const WP_BRAND_REMOVE = '2026-12-15-sessy-hyxi';
function brand_remove_apply(): void {
    $vf = wp_dir() . '/brand_remove_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_BRAND_REMOVE) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $gone = ['Sessy', 'HYXiPOWER'];
    $keep = []; $drop = []; $files = [];
    foreach (wp_read('products.json') as $x) {
        if (in_array($x['brand'] ?? '', $gone, true)) { $drop[] = $x['id']; foreach ($x['images'] ?? [] as $im) if (!empty($im['file'])) $files[$im['file']] = 1; }
        else $keep[] = $x;
    }
    foreach ($keep as $x) foreach ($x['images'] ?? [] as $im) unset($files[$im['file'] ?? '']);
    $B = wp_read('brands.json');
    foreach ($gone as $bn) { if (!empty($B[$bn]['logo'])) $files[$B[$bn]['logo']] = 1; unset($B[$bn]); }
    wp_write('products.json', $keep); products(true);
    wp_write('brands.json', $B); brands(true);
    $nf = 0; foreach (array_keys($files) as $f) { $f = basename((string)$f); if ($f !== '' && is_file(media_dir() . '/' . $f) && @unlink(media_dir() . '/' . $f)) $nf++; }
    file_put_contents($vf, WP_BRAND_REMOVE); flock($fp, LOCK_UN); fclose($fp);
    wp_log('merken verwijderd (Sessy, HYXiPOWER): ' . count($drop) . ' producten (' . implode(', ', $drop) . '), ' . $nf . ' foto\'s');
}
/* Nieuwe velden uit de meegeleverde productlijst toevoegen aan de lijst op de server,
   zonder prijzen, zichtbaarheid, foto's of andere bestaande waarden te overschrijven. */
const WP_SEED_V = 5;
function seed_migrate(): void {
    $vf = wp_dir() . '/seed_version.txt';
    if ((int)@file_get_contents($vf) >= WP_SEED_V) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $seed = json_decode((string)file_get_contents(__DIR__ . '/seed/products.json'), true) ?: [];
    $cur = []; foreach (wp_read('products.json') as $x) $cur[$x['id']] = $x;
    foreach ($seed as $x) { $cur[$x['id']] = isset($cur[$x['id']]) ? $cur[$x['id']] + $x : $x; }
    /* eigen artikelnummers voor producten die er nog geen hebben */
    $used = []; foreach ($cur as $x) if (!empty($x['sku_own'])) $used[(int)substr($x['sku_own'], 3)] = 1;
    $ord = array_values($cur); $tp = ['stekker' => 0, 'thuis' => 1, 'uitbreiding' => 2, 'omvormer' => 3, 'accessoire' => 4];
    usort($ord, fn($a, $b) => [$tp[$a['type']] ?? 9, mb_strtolower($a['brand']), (float)($a['cap_kwh'] ?? 0), $a['name']] <=> [$tp[$b['type']] ?? 9, mb_strtolower($b['brand']), (float)($b['cap_kwh'] ?? 0), $b['name']]);
    $n = 1001; foreach ($ord as $x) { if (!empty($cur[$x['id']]['sku_own'])) continue; while (isset($used[$n])) $n++; $cur[$x['id']]['sku_own'] = 'WP-' . $n; $used[$n] = 1; }
    wp_write('products.json', array_values($cur));
    $sb = json_decode((string)file_get_contents(__DIR__ . '/seed/brands.json'), true) ?: []; $b = wp_read('brands.json');
    foreach ($sb as $k => $v) $b[$k] = isset($b[$k]) ? $b[$k] + $v : $v;
    wp_write('brands.json', $b);
    $st = wp_read('settings.json'); if (($st['delivery_days'] ?? '') === '5 tot 10 werkdagen') { $st['delivery_days'] = '5 tot 7 werkdagen'; wp_write('settings.json', $st); }
    file_put_contents($vf, (string)WP_SEED_V); flock($fp, LOCK_UN); fclose($fp);
    wp_log('seed migrated to v' . WP_SEED_V);
}
/* Natec-prijslijst (seed/natec_prices.json) eenmalig toepassen op de batterijen in de winkel.
   Verkoopprijs excl. btw = originele prijs van Natec, inkoop = originele prijs min de Natec-korting (= marge).
   De prijs krijgt een bron mee ("price_src"), zodat hij in beheer herkenbaar is als Natec-prijs. */
function natec_prices_apply(): void {
    $src = __DIR__ . '/seed/natec_prices.json'; if (!is_file($src)) return;
    $L = json_decode((string)file_get_contents($src), true); if (!$L || empty($L['items'])) return;
    $vf = wp_dir() . '/natec_prices_version.txt'; $ver = (string)$L['date'];
    if (trim((string)@file_get_contents($vf)) === $ver) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $cur = []; foreach (wp_read('products.json') as $x) $cur[$x['id']] = $x;
    $vat = vat_rate(); $dt = date('d-m-Y', strtotime($ver)); $n = 0;
    foreach ($L['items'] as $it) {
        if (!isset($cur[$it['id']])) continue; $x = &$cur[$it['id']];
        $found = false;
        foreach ($x['offers'] as &$o) if ($o['supplier'] === 'natec') { $found = true; break; }
        if (!$found) { $x['offers'][] = ['supplier' => 'natec', 'sku' => '', 'ref' => '', 'url' => '', 'buy_ex' => null, 'smart_delivery' => true]; $o = &$x['offers'][count($x['offers']) - 1]; }
        $o['sku'] = $it['sku']; $o['buy_ex'] = (float)$it['buy_ex'];
        if (empty($o['url'])) $o['url'] = 'https://natec.com/nl/?s=' . rawurlencode($it['sku']);
        $o['buy_note'] = 'Natec-prijslijst ' . $dt . ': € ' . number_format((float)$it['list_ex'], 2, ',', '.') . ' − ' . rtrim(rtrim(number_format((float)$it['disc_pct'], 1, ',', ''), '0'), ',') . '% korting';
        unset($o);
        $np = round((float)$it['list_ex'] * (1 + $vat / 100), 2); $old = isset($x['price']) && $x['price'] !== null && $x['price'] !== '' ? (float)$x['price'] : null;
        if (empty($x['price_log']) && $old !== null) $x['price_log'][] = ['d' => $x['updated'] ?? date('Y-m-d', strtotime('-31 days')), 'p' => $old];
        if ($old === null || abs($old - $np) > 0.004) { $x['price'] = $np; $x['price_log'][] = ['d' => date('Y-m-d H:i'), 'p' => $np]; $x['price_log'] = array_slice($x['price_log'], -60); }
        $x['price_src'] = ['supplier' => 'natec', 'date' => $ver, 'list_ex' => (float)$it['list_ex'], 'disc_pct' => (float)$it['disc_pct'], 'buy_ex' => (float)$it['buy_ex'], 'sku' => $it['sku'], 'price' => $np];
        $x['price_note'] = '';
        $x['updated'] = date('Y-m-d'); unset($x); $n++;
    }
    wp_write('products.json', array_values($cur));
    file_put_contents($vf, $ver); flock($fp, LOCK_UN); fclose($fp);
    wp_log('natec prices ' . $ver . ' applied to ' . $n . ' products');
}
/* Is de huidige verkoopprijs nog de prijs uit de Natec-prijslijst? */
function natec_price(array $p): ?array {
    $s = $p['price_src'] ?? null; if (!$s || ($s['supplier'] ?? '') !== 'natec') return null;
    return (base_price($p) !== null && abs(base_price($p) - (float)$s['price']) < 0.01) ? $s : null;
}
/* Apex-prijzen (seed/apex_prices.json) eenmalig toepassen. Apex toont ingelogd één nettoprijs per stuk: dat is de inkoop.
   De verkoopprijs blijft staan; de inkoop krijgt een bron mee, zodat hij in beheer herkenbaar is als Apex-prijs. */
function apex_prices_apply(): void {
    $src = __DIR__ . '/seed/apex_prices.json'; if (!is_file($src)) return;
    $L = json_decode((string)file_get_contents($src), true); if (!$L || empty($L['items'])) return;
    $vf = wp_dir() . '/apex_prices_version.txt'; $ver = (string)$L['date'];
    if (trim((string)@file_get_contents($vf)) === $ver) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $cur = []; foreach (wp_read('products.json') as $x) $cur[$x['id']] = $x;
    $dt = date('d-m-Y', strtotime($ver)); $n = 0;
    foreach ($L['items'] as $it) {
        if (!isset($cur[$it['id']])) continue; $x = &$cur[$it['id']];
        $found = false;
        foreach ($x['offers'] as &$o) if ($o['supplier'] === 'apex') { $found = true; break; }
        if (!$found) { $x['offers'][] = ['supplier' => 'apex', 'sku' => '', 'ref' => '', 'url' => '', 'buy_ex' => null, 'smart_delivery' => false]; $o = &$x['offers'][count($x['offers']) - 1]; }
        $o['sku'] = $it['sku']; $o['buy_ex'] = (float)$it['buy_ex'];
        if (empty($o['url'])) $o['url'] = 'https://apexpowersupplies.com/products/' . rawurlencode($it['handle']);
        $o['buy_note'] = 'Apex-prijs ' . $dt . ' (nettoprijs partneraccount)';
        $o['price_src'] = ['supplier' => 'apex', 'date' => $ver, 'buy_ex' => (float)$it['buy_ex']];
        unset($o); $x['updated'] = date('Y-m-d'); unset($x); $n++;
    }
    wp_write('products.json', array_values($cur));
    file_put_contents($vf, $ver); flock($fp, LOCK_UN); fclose($fp);
    wp_log('apex prices ' . $ver . ' applied to ' . $n . ' products');
}
/* Marktprijzen (seed/market_prices.json) eenmalig toevoegen aan de concurrentenlijst per product.
   Bestaande winkels krijgen de nieuwe prijs, nieuwe winkels komen erbij; handmatig ingevulde winkels blijven staan. */
function market_prices_apply(): void {
    $src = __DIR__ . '/seed/market_prices.json'; if (!is_file($src)) return;
    $L = json_decode((string)file_get_contents($src), true); if (!$L || empty($L['items'])) return;
    $vf = wp_dir() . '/market_prices_version.txt'; $ver = (string)$L['date'];
    if (trim((string)@file_get_contents($vf)) === $ver) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $cur = []; foreach (wp_read('products.json') as $x) $cur[$x['id']] = $x; $n = 0;
    foreach ($L['items'] as $id => $offers) { if (!isset($cur[$id])) continue; mk_merge($cur[$id], $offers, 'onderzoek'); $n++; }
    wp_write('products.json', array_values($cur));
    file_put_contents($vf, $ver); flock($fp, LOCK_UN); fclose($fp);
    wp_log('market prices ' . $ver . ' applied to ' . $n . ' products');
}
/* Prijsonderzoek (seed/price_research.json) eenmalig toepassen: concurrentprijzen toevoegen (bestaande winkels blijven staan)
   en een voorgestelde verkoopprijs zetten, alleen bij producten die nog geen verkoopprijs hebben. */
function price_research_apply(): void {
    $src = __DIR__ . '/seed/price_research.json'; if (!is_file($src)) return;
    $L = json_decode((string)file_get_contents($src), true); if (!$L || empty($L['items'])) return;
    $vf = wp_dir() . '/price_research_version.txt'; $ver = (string)$L['date'];
    if (trim((string)@file_get_contents($vf)) === $ver) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $cur = []; foreach (wp_read('products.json') as $x) $cur[$x['id']] = $x;
    $nc = 0; $np = 0;
    foreach ($L['items'] as $it) {
        if (!isset($cur[$it['id']])) continue; $x = &$cur[$it['id']];
        $have = array_map(fn($c) => mb_strtolower(trim((string)$c['shop'])), $x['comp'] ?? []);
        foreach ($it['comp'] ?? [] as $c) if (!in_array(mb_strtolower(trim($c['shop'])), $have, true)) { $x['comp'][] = $c; $nc++; }
        if (isset($it['price']) && (!isset($x['price']) || $x['price'] === null || $x['price'] === '')) {
            $x['price'] = (float)$it['price']; $x['price_note'] = (string)($it['price_note'] ?? '');
            $x['price_log'][] = ['d' => date('Y-m-d H:i'), 'p' => (float)$it['price']]; $np++;
        }
        $x['updated'] = date('Y-m-d'); unset($x);
    }
    wp_write('products.json', array_values($cur));
    file_put_contents($vf, $ver); flock($fp, LOCK_UN); fclose($fp);
    wp_log('price research ' . $ver . ': ' . $nc . ' concurrentprijzen, ' . $np . ' voorgestelde verkoopprijzen');
}
/* Prijsregel van 12-12-2026 (eenmalig): met inkoopprijs en op voorraad -> verkoopprijs = inkoop + 20% marge
   (marge als deel van de verkoopprijs excl. btw, afgerond naar boven op hele euro's incl. btw);
   zonder inkoopprijs -> niet zichtbaar in de winkel. */
const WP_MARGIN_RULE = '2026-12-12-20pct';
function margin_rule_apply(): void {
    $vf = wp_dir() . '/margin_rule_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_MARGIN_RULE) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $cur = wp_read('products.json'); $vat = vat_rate(); $np = 0; $nh = 0;
    foreach ($cur as &$x) {
        $o = best_offer($x); $buy = ($o && $o['buy_ex'] !== null && $o['buy_ex'] !== '') ? (float)$o['buy_ex'] : null;
        if ($buy === null) { if (!empty($x['visible'])) { $x['visible'] = false; $x['hidden_reason'] = 'geen inkoopprijs (prijsregel 12-12-2026)'; $nh++; } continue; }
        if (!in_stock($x)) continue;
        $new = (float)ceil(round($buy / 0.8 * (1 + $vat / 100), 4));
        $old = base_price($x);
        if ($old === null || abs($old - $new) > 0.004) {
            if (empty($x['price_log']) && $old !== null) $x['price_log'][] = ['d' => $x['updated'] ?? date('Y-m-d', strtotime('-31 days')), 'p' => $old];
            $x['price'] = $new; $x['price_log'][] = ['d' => date('Y-m-d H:i'), 'p' => $new]; $x['price_log'] = array_slice($x['price_log'], -60); $np++;
        }
        $x['price_note'] = 'prijsregel 12-12-2026: inkoop € ' . number_format($buy, 2, ',', '.') . ' (' . supplier_name($o['supplier']) . ') + 20% marge';
        $x['updated'] = date('Y-m-d');
    }
    unset($x);
    wp_write('products.json', $cur);
    file_put_contents($vf, WP_MARGIN_RULE); flock($fp, LOCK_UN); fclose($fp);
    wp_log('prijsregel 20% marge: ' . $np . ' verkoopprijzen aangepast, ' . $nh . ' producten zonder inkoop verborgen');
}
/* Prijsregel van 14-12-2026 (eenmalig, wens Mark): elk product minimaal 15% marge NA verzendkosten.
   Ligt de prijs al hoger, dan blijft hij staan. Twee producten die bij de concurrent veel goedkoper zijn, gaan uit de winkel. */
const WP_MARGIN_RULE2 = '2026-12-14-15pct-netto';
function margin_rule2_apply(): void {
    $vf = wp_dir() . '/margin_rule2_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_MARGIN_RULE2) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $cur = wp_read('products.json'); $np = 0; $nh = 0; $log = [];
    foreach ($cur as &$x) {
        if (in_array($x['id'], ['anker-solarbank-4-e5000-pro', 'hyxi-halo-3'], true) && !empty($x['visible'])) {
            $x['visible'] = false; $x['hidden_reason'] = 'concurrent veel goedkoper dan inkoop + verzending (14-12-2026)'; $nh++; continue;
        }
        $min = min_price($x); $old = base_price($x);
        if ($min === null || $old === null || $old >= $min) continue;
        $x['price'] = $min; $x['price_log'][] = ['d' => date('Y-m-d H:i'), 'p' => $min]; $x['price_log'] = array_slice($x['price_log'], -60);
        $x['price_note'] = 'prijsregel 14-12-2026: minimaal 15% marge na verzending (was € ' . number_format($old, 0, ',', '.') . ')';
        $x['updated'] = date('Y-m-d'); $np++; $log[] = $x['id'] . ' ' . $old . '->' . $min;
    }
    unset($x);
    wp_write('products.json', $cur); products(true);
    file_put_contents($vf, WP_MARGIN_RULE2); flock($fp, LOCK_UN); fclose($fp);
    wp_log('prijsregel 15% netto: ' . $np . ' prijzen verhoogd, ' . $nh . ' verborgen. ' . implode(', ', $log));
}
/* Prijsregel van 14-12-2026 middag (eenmalig, wens Mark):
   - ben je goedkoper dan de goedkoopste concurrent, dan gaat de prijs naar € 24 onder die concurrent (afgerond op hele euro's omlaag);
   - Sigenergy: alleen de SigenMate 2700-serie (stekkerbatterij + uitbreiding) blijft in de winkel;
   - SigenMate 2700 Ultra: specificaties van eu-store.sigenergy.com en de prijs daar als vergelijking. */
const WP_MARGIN_RULE3 = '2026-12-14-24-onder-concurrent';
function margin_rule3_apply(): void {
    $vf = wp_dir() . '/margin_rule3_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_MARGIN_RULE3) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $cur = wp_read('products.json'); $np = 0; $nh = 0; $log = [];
    foreach ($cur as &$x) {
        if (($x['brand'] ?? '') === 'Sigenergy' && !in_array($x['id'], ['sigenmate-2700-ultra', 'sigenmate-bat-2700'], true)) {
            if (!empty($x['visible'])) { $x['visible'] = false; $x['hidden_reason'] = 'Sigenergy: alleen de SigenMate 2700-serie in de winkel (14-12-2026)'; $nh++; }
            continue;
        }
        if ($x['id'] === 'sigenmate-2700-ultra') {
            $x['backup'] = true; $x['cycles'] = 6000; $x['warranty_y'] = 10; $x['ip'] = 'IP66'; $x['weight_kg'] = 29; $x['max_kwh'] = 18.8;
            $x['intro_nl'] = 'Stekkerbatterij van 2,7 kWh met vier MPPT\'s voor tot 4.000 W zonnepanelen, twee noodstroomstopcontacten (1.400 W) en uitbreidbaar tot 18,8 kWh. IP66, dus ook buiten te plaatsen. 10 jaar garantie.';
            $x['intro_en'] = '2.7 kWh plug-in battery with four MPPTs for up to 4,000 W of solar panels, two backup sockets (1,400 W) and expandable to 18.8 kWh. IP66, so it can also stand outside. 10-year warranty.';
            $has = false; foreach ($x['comp'] ?? [] as $c) if (str_contains((string)($c['shop'] ?? ''), 'sigenergy')) $has = true;
            if (!$has) $x['comp'][] = ['shop' => 'eu-store.sigenergy.com', 'price' => 1299, 'url' => 'https://eu-store.sigenergy.com/products/sigenmate-2700-ultra', 'date' => '2026-12-14', 'note' => 'fabrikant, incl. gratis slimme meter, verzending € 39'];
        }
        if (empty($x['visible']) || ($p = base_price($x)) === null) continue;
        $low = null; foreach ($x['comp'] ?? [] as $c) if (!empty($c['price']) && ($low === null || $c['price'] < $low)) $low = (float)$c['price'];
        if ($low === null) continue;
        $target = floor($low - 24);
        if ($p < $target) {
            $x['price'] = $target; $x['price_log'][] = ['d' => date('Y-m-d H:i'), 'p' => $target]; $x['price_log'] = array_slice($x['price_log'], -60);
            $x['price_note'] = 'prijsregel 14-12-2026: € 24 onder de goedkoopste concurrent (€ ' . number_format($low, 2, ',', '.') . ')';
            $x['updated'] = date('Y-m-d'); $np++; $log[] = $x['id'] . ' ' . $p . '->' . $target;
        }
    }
    unset($x);
    wp_write('products.json', $cur); products(true);
    file_put_contents($vf, WP_MARGIN_RULE3); flock($fp, LOCK_UN); fclose($fp);
    wp_log('prijsregel 24 onder concurrent: ' . $np . ' prijzen verhoogd, ' . $nh . ' Sigenergy verborgen. ' . implode(', ', $log));
}
/* Waarom is een product wel of niet te koop in de winkel? */
function visibility_reason(array $p): string {
    if (empty($p['visible'])) return 'verborgen: ' . ($p['hidden_reason'] ?? 'met de hand uitgezet');
    if (base_price($p) === null) return 'zichtbaar, maar zonder verkoopprijs: klant ziet "prijs op aanvraag"';
    if (!in_stock($p)) return 'zichtbaar, niet op voorraad';
    return 'zichtbaar en te koop';
}
/* Is de inkoop bij deze leverancier nog de prijs uit de prijslijst (Apex of Natec)? */
function offer_src(array $o): ?array {
    $s = $o['price_src'] ?? null;
    if (!$s && $o['supplier'] === 'natec' && !empty($o['buy_note']) && str_starts_with($o['buy_note'], 'Natec-prijslijst')) return ['supplier' => 'natec'];
    if (!$s || $o['buy_ex'] === null) return null;
    return abs((float)$o['buy_ex'] - (float)$s['buy_ex']) < 0.01 ? $s : null;
}
function apex_price(array $p): ?array { foreach ($p['offers'] ?? [] as $o) if ($o['supplier'] === 'apex' && ($s = offer_src($o))) return $s; return null; }
/* Goedkoopste leverancier (laagste inkoop), alleen als minstens twee leveranciers een inkoopprijs hebben. */
function cheapest_supplier(array $p): ?string {
    $c = array_filter($p['offers'] ?? [], fn($o) => $o['buy_ex'] !== null && $o['buy_ex'] !== '');
    if (count($c) < 2) return null;
    usort($c, fn($a, $b) => (float)$a['buy_ex'] <=> (float)$b['buy_ex']);
    return (float)$c[0]['buy_ex'] < (float)$c[1]['buy_ex'] - 0.004 ? $c[0]['supplier'] : 'gelijk';
}
function wp_read(string $name, $def = []) { $f = wp_dir() . '/' . $name; if (!is_file($f)) return $def; $j = json_decode((string)file_get_contents($f), true); return is_array($j) ? $j : $def; }
function wp_write(string $name, array $d): void {
    $f = wp_dir() . '/' . $name; $t = $f . '.tmp' . bin2hex(random_bytes(3));
    file_put_contents($t, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX); rename($t, $f);
}
function wp_log(string $msg): void { @file_put_contents(wp_dir() . '/log/' . date('Y-m') . '.log', date('c') . ' ' . $msg . "\n", FILE_APPEND | LOCK_EX); }
/* Foto's staan buiten public_html, zodat een nieuwe versie van de site ze niet overschrijft. */
function media_dir(): string { $d = wp_dir() . '/media'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }

/* ---------- instellingen ---------- */
function settings(): array {
    static $s = null; if ($s !== null) return $s;
    $s = wp_read('settings.json') + [
        'company' => 'WattNexus', 'brand' => 'wattpack', 'owner' => 'Mark Fransdonk', 'kvk' => '42025977', 'btw_nr' => '',
        'address' => '', 'postcode_city' => '', 'phone' => '', 'whatsapp' => '', 'whatsapp_off' => false, 'wwk_on' => false, 'wwk_id' => '', 'wwk_key' => '', 'wwk_delay' => 10, 'hours' => '', 'email' => 'info@wattpack.nl', 'iban' => '',
        'vat_mode' => 'btw',            // btw = 21% rekenen en tonen; kor = kleineondernemersregeling, geen btw
        'vat_rate' => 21, 'admin_show' => 'incl',
        'ship_fee' => 0, 'free_from' => 0, 'return_cost' => 95, 'redelivery_max' => 100, 'delivery_days' => '5 tot 7 werkdagen', 'pickup' => true,
        'mode' => 'test', 'mollie_test_key' => '', 'mollie_live_key' => '', 'mollie_methods' => [], 'mollie_methods_at' => 0,
        'mail_from' => 'info@wattpack.nl', 'admin_email' => 'info@wattnexus.nl', 'smtp_pass' => '', 'smtp_host' => '',
        'base_url' => '', 'pass_hash' => '', 'setup_token' => '', 'setup_until' => 0, 'devices' => [],
        'instagram' => '', 'facebook' => '', 'noindex' => true,
        'review_name' => '', 'review_url' => '', 'review_score' => '', 'review_count' => '',
    ];
    /* contact op de site gaat via het wattpack-adres (wens Mark, 14-12-2026) */
    if (strcasecmp((string)$s['email'], 'info@wattnexus.nl') === 0) $s['email'] = 'info@wattpack.nl';
    if (strcasecmp((string)$s['mail_from'], 'info@wattnexus.nl') === 0) $s['mail_from'] = 'info@wattpack.nl';
    /* sociale kanalen van Wattpack (Mark, 18-12-2026); in Beheer > Instellingen te overschrijven */
    if (trim((string)$s['instagram']) === '') $s['instagram'] = 'https://www.instagram.com/wattpack.nl/';
    if (trim((string)$s['facebook']) === '') $s['facebook'] = 'https://www.facebook.com/profile.php?id=61597443217830';
    return $s;
}
/* Facebook- en Instagram-icoon met link, voor de footer. Alleen https-adressen; geen externe scripts. */
function social_links(): string {
    $s = settings();
    $ico = [
        'facebook' => ['Facebook', '<path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21z"/>'],
        'instagram' => ['Instagram', '<path d="M12 3c-2.4 0-2.7 0-3.7.1-1 0-1.6.2-2.2.4-.6.2-1.1.6-1.6 1.1S3.7 5.6 3.5 6.1c-.2.6-.4 1.2-.4 2.2C3 9.3 3 9.6 3 12s0 2.7.1 3.7c0 1 .2 1.6.4 2.2.2.6.6 1.1 1.1 1.6s1 .8 1.6 1.1c.6.2 1.2.4 2.2.4 1 .1 1.3.1 3.7.1s2.7 0 3.7-.1c1 0 1.6-.2 2.2-.4.6-.2 1.1-.6 1.6-1.1s.8-1 1.1-1.6c.2-.6.4-1.2.4-2.2.1-1 .1-1.3.1-3.7s0-2.7-.1-3.7c0-1-.2-1.6-.4-2.2-.2-.6-.6-1.1-1.1-1.6s-1-.8-1.6-1.1c-.6-.2-1.2-.4-2.2-.4C14.7 3 14.4 3 12 3zm0 1.6c2.4 0 2.7 0 3.6.1.9 0 1.4.2 1.7.3.4.2.7.4 1 .7.3.3.5.6.7 1 .1.3.3.8.3 1.7.1.9.1 1.2.1 3.6s0 2.7-.1 3.6c0 .9-.2 1.4-.3 1.7-.2.4-.4.7-.7 1-.3.3-.6.5-1 .7-.3.1-.8.3-1.7.3-.9.1-1.2.1-3.6.1s-2.7 0-3.6-.1c-.9 0-1.4-.2-1.7-.3-.4-.2-.7-.4-1-.7-.3-.3-.5-.6-.7-1-.1-.3-.3-.8-.3-1.7-.1-.9-.1-1.2-.1-3.6s0-2.7.1-3.6c0-.9.2-1.4.3-1.7.2-.4.4-.7.7-1 .3-.3.6-.5 1-.7.3-.1.8-.3 1.7-.3.9-.1 1.2-.1 3.6-.1zm0 2.8a4.6 4.6 0 1 0 0 9.2 4.6 4.6 0 0 0 0-9.2zM12 15a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm5.9-7.8a1.1 1.1 0 1 1-2.2 0 1.1 1.1 0 0 1 2.2 0z"/>'],
    ];
    $out = '';
    foreach ($ico as $k => [$name, $path]) {
        $url = trim((string)($s[$k] ?? ''));
        if (!preg_match('~^https://~i', $url)) continue;
        $label = 'Wattpack op ' . $name;
        $out .= '<a href="' . h($url) . '" target="_blank" rel="noopener" aria-label="' . h($label) . '" title="' . h($label) . '"><svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true">' . $path . '</svg></a>';
    }
    return $out !== '' ? '<div class="foot-social">' . $out . '</div>' : '';
}
function settings_save(array $s): void { wp_write('settings.json', $s); }
function vat_on(): bool { return settings()['vat_mode'] !== 'kor'; }
function vat_rate(): float { return vat_on() ? (float)settings()['vat_rate'] : 0.0; }
function ex_vat(float $incl): float { return vat_on() ? $incl / (1 + vat_rate() / 100) : $incl; }
function legal_ready(): bool { $s = settings(); return $s['kvk'] !== '' && $s['address'] !== '' && $s['postcode_city'] !== ''; }
function tester_token(): string { return hash_hmac('sha256', 'wattpack-tester', (string)settings()['pass_hash']); }
/* link uit beheer die op het winkeladres zelf de testcookie zet (geldig 1 tot 2 uur) */
function tester_link_token(int $hoursAgo = 0): string { return substr(hash_hmac('sha256', 'testlink|' . (intdiv(time(), 3600) - $hoursAgo), (string)settings()['pass_hash']), 0, 32); }
/* Link voor de keuring door WebwinkelKeur: werkt 14 tot 28 dagen, zet de testbestelmodus aan. */
function keur_link_token(int $back = 0): string { return substr(hash_hmac('sha256', 'keurlink|' . (intdiv(time(), 14 * 86400) - $back), (string)settings()['pass_hash']), 0, 32); }
function tester(): bool { return settings()['pass_hash'] !== '' && hash_equals(tester_token(), (string)($_COOKIE['wp_tester'] ?? '')); }
/* Winkel staat open voor bezoekers en Google (modus live, KvK en adres ingevuld), ook als betalen nog op test staat. */
function site_open(): bool { return settings()['mode'] === 'live' && legal_ready(); }
function live(): bool { return settings()['mode'] === 'live' && legal_ready() && settings()['mollie_live_key'] !== ''; }
function base_url(): string {
    $b = settings()['base_url']; if ($b) return rtrim($b, '/');
    $host = $_SERVER['HTTP_HOST'] ?? 'wattpack.nl'; return 'https://' . preg_replace('/[^a-z0-9.\-:]/i', '', $host);
}
function shop_url(): string { return 'https://wattpack.nl'; }

/* ---------- producten ---------- */
function products(bool $fresh = false): array {
    static $p = null; if ($p !== null && !$fresh) return $p;
    $list = wp_read('products.json'); $p = [];
    foreach ($list as $x) $p[$x['id']] = $x;
    $raw = $p; foreach ($p as $id => $x) if (is_pkg($x)) $p[$id] = pkg_enrich($x, $raw);
    return $p;
}
function product(string $id): ?array { return products()[$id] ?? null; }
function products_save(array $map): void { wp_write('products.json', array_values(array_map('pkg_strip', $map))); products(true); }
function suppliers(): array { return wp_read('suppliers.json'); }
function supplier_name(string $k): string { return suppliers()[$k]['name'] ?? ucfirst($k); }

/* Prijs incl. btw zoals de klant betaalt (rekening houdend met lopende actie). */
function base_price(array $p): ?float { return isset($p['price']) && $p['price'] !== null && $p['price'] !== '' ? (float)$p['price'] : null; }
function price_now(array $p): ?float {
    $b = base_price($p); if ($b === null) return null;
    $a = action_for($p['id']);
    if ($a) {
        if ($a['type'] === 'price' && (float)$a['value'] > 0) return round((float)$a['value'], 2);
        if ($a['type'] === 'percent' && (float)$a['value'] > 0) return round($b * (1 - (float)$a['value'] / 100), 2);
    }
    return $b;
}
/* Omnibus: laagste prijs van de 30 dagen vóór de actie. */
function price_ref(array $p): ?float {
    $a = action_for($p['id']); if (!$a || !in_array($a['type'] ?? '', ['price', 'percent'], true)) return null;
    $start = strtotime($a['start'] ?: 'today'); $from = $start - 30 * 86400;
    $low = null; $log = $p['price_log'] ?? [];
    $cur = null;
    foreach ($log as $e) { $t = strtotime($e['d']); if ($t <= $from) $cur = (float)$e['p']; }
    if ($cur !== null) $low = $cur;
    foreach ($log as $e) { $t = strtotime($e['d']); if ($t > $from && $t < $start) $low = $low === null ? (float)$e['p'] : min($low, (float)$e['p']); }
    if ($low === null) $low = base_price($p);
    /* Geen doorgestreepte prijs bij een pre-order of nieuw product dat nooit voor de gewone prijs verkocht is:
       Google (beleid Verkeerde voorstelling) en de ACM eisen dat de 'van'-prijs echt gevraagd is. Een zelf genoemde
       'ref' of adviesprijs telt daarom niet; de actieprijs staat dan als gewone prijs. */
    if ((function_exists('p_preorder') && p_preorder($p) !== null) || (isset($a['ref']) && (float)$a['ref'] > 0)) return null;
    $now = price_now($p);
    return ($low !== null && $now !== null && $low > $now + 0.009) ? $low : null;
}
function sellable(array $p): bool { return !empty($p['visible']) && price_now($p) !== null && (!is_pkg($p) || pkg_complete($p)); }
function best_offer(array $p): ?array {
    $best = null;
    foreach ($p['offers'] ?? [] as $o) {
        if (!empty($p['supplier_pref']) && $o['supplier'] === $p['supplier_pref']) return $o;
        if ($best === null || ($o['buy_ex'] !== null && ($best['buy_ex'] === null || $o['buy_ex'] < $best['buy_ex']))) $best = $o;
    }
    return $best;
}
/* Verzendkosten (excl. btw) als dit product los bij de leverancier wordt besteld en naar de klant gaat.
   Accessoires gaan mee met de batterij en kosten dan niets extra. */
function ship_cost_ex(array $p, ?array $o = null): float {
    $o = $o ?? best_offer($p); if (!$o || ($p['type'] ?? '') === 'accessoire') return 0.0;
    if (is_pkg($p)) return pkg_shipex_safe($p, (string)$o['supplier']);
    $cfg = suppliers()[$o['supplier']] ?? [];
    if ($o['supplier'] === 'natec') {
        if (($p['type'] ?? '') === 'omvormer') return (float)($cfg['ship_ex'] ?? 70) + (float)($cfg['ship_inverter_ex'] ?? 10);
        $heavy = ($p['type'] ?? '') === 'thuis' || (float)($p['weight_kg'] ?? 0) > 65;
        return (float)($heavy ? ($cfg['ship_heavy_ex'] ?? 90) : ($cfg['ship_ex'] ?? 70));
    }
    return (float)($cfg['ship_ex'] ?? 80);
}
/* Marge per product: eur en pct zijn NA verzendkosten (wat je echt overhoudt); gross_* is zonder verzending. */
function margin(array $p): ?array {
    $o = best_offer($p); $pr = base_price($p);
    if (!$o || $o['buy_ex'] === null || $o['buy_ex'] === '' || $pr === null) return null;
    $sale_ex = ex_vat($pr); $buy = (float)$o['buy_ex']; $ship = ship_cost_ex($p, $o);
    $g = $sale_ex - $buy; $m = $g - $ship;
    return ['sale_ex' => $sale_ex, 'buy' => $buy, 'ship' => $ship, 'eur' => $m, 'pct' => $sale_ex > 0 ? $m / $sale_ex * 100 : 0,
        'gross_eur' => $g, 'gross_pct' => $sale_ex > 0 ? $g / $sale_ex * 100 : 0, 'supplier' => $o['supplier']];
}
/* Laagste verkoopprijs (incl. btw) waarbij je na inkoop en verzending minstens WP_MIN_MARGIN % overhoudt. */
const WP_MIN_MARGIN = 15;
function min_price(array $p): ?float {
    $o = best_offer($p); if (!$o || $o['buy_ex'] === null || $o['buy_ex'] === '') return null;
    return (float)ceil(round(((float)$o['buy_ex'] + ship_cost_ex($p, $o)) / (1 - WP_MIN_MARGIN / 100) * (1 + vat_rate() / 100), 4));
}
function comp_low(array $p): ?array { $low = null; foreach ($p['comp'] ?? [] as $c) if ($c['price'] !== null && ($low === null || $c['price'] < $low['price'])) $low = $c; return $low; }
function p_name(array $p): string { return $p['brand'] . ' ' . $p['name']; }
/* levertijd in de taal van de bezoeker */
function delivery_txt(): string { $d = settings()['delivery_days']; return lang() === 'en' ? preg_replace(['/\btot\b/', '/werkdagen/', '/dagen/'], ['to', 'working days', 'days'], $d) : $d; }
function in_stock(array $p): bool { return ($p['in_stock'] ?? true) !== false; }
function short_name(array $p): string { return trim(preg_replace('/\s*\([^)]*\)\s*$/', '', $p['name'])) ?: $p['name']; }
function p_intro(array $p): string { return (lang() === 'en' && !empty($p['intro_en'])) ? $p['intro_en'] : ($p['intro_nl'] ?? ''); }
function p_cover(array $p): ?string { $im = $p['images'] ?? []; if (!$im) return null; $i = (int)($p['cover'] ?? 0); return $im[$i]['file'] ?? $im[0]['file'] ?? null; }

/* ---------- acties ---------- */
function actions(): array { return wp_read('actions.json'); }
function actions_save(array $a): void { wp_write('actions.json', array_values($a)); }
function action_active(array $a): bool {
    if (empty($a['active'])) return false; $t = time();
    if (!empty($a['start']) && strtotime($a['start']) > $t) return false;
    if (!empty($a['end']) && strtotime($a['end'] . ' 23:59:59') < $t) return false;
    return true;
}
function action_discount(array $a): bool { return in_array($a['type'] ?? '', ['price', 'percent'], true); }
function action_for(string $pid): ?array {
    static $map = null;
    if ($map === null) { $map = []; foreach (actions() as $a) if (action_active($a)) foreach ($a['products'] ?? [] as $id) $map[$id] = $map[$id] ?? $a; }
    return $map[$pid] ?? null;
}

/* ---------- taal ---------- */
function lang(): string { return $GLOBALS['WP_LANG'] ?? 'nl'; }
function t(string $k, ...$a): string {
    static $T = null; if ($T === null) { $T = require __DIR__ . '/i18n.php'; foreach (['i18n_more.php', 'i18n_r6.php', 'i18n_r7.php', 'i18n_r8.php', 'i18n_r9.php', 'i18n_r10.php', 'i18n_r11.php'] as $mf) { $M = require __DIR__ . '/' . $mf; foreach ($M as $L => $A) $T[$L] = $A + $T[$L]; } }
    $s = $T[lang()][$k] ?? $T['nl'][$k] ?? $k;
    return $a ? vsprintf($s, $a) : $s;
}
function u(string $path = ''): string { return '/' . lang() . '/' . ltrim($path, '/'); }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function eur($x, bool $cents = true): string {
    if ($x === null) return '–';
    $x = (float)$x; $dec = ($cents && abs($x - round($x)) > 0.004) ? 2 : 0;
    return lang() === 'en' ? '€' . number_format($x, $dec, '.', ',') : '€ ' . number_format($x, $dec, ',', '.') . ($dec ? '' : ',-');
}
function num($x, int $d = 1): string { if ($x === null || $x === '') return '–'; $x = (float)$x; $d = abs($x - round($x)) < 0.005 ? 0 : $d; return lang() === 'en' ? number_format($x, $d, '.', ',') : number_format($x, $d, ',', '.'); }
function type_label(string $t): string { return t('type_' . $t); }

/* ---------- sessie, CSRF, rem ---------- */
function sess(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('wp_sess');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function csrf(): string { sess(); if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_ok(): bool { sess(); $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? ''; return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t); }
function ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? '0'); }
function rate(string $key, int $n, int $sec): bool {
    $f = wp_dir() . '/rate.json'; $fp = fopen($f, 'c+'); flock($fp, LOCK_EX);
    $d = json_decode((string)stream_get_contents($fp), true) ?: []; $now = time();
    foreach ($d as $k => $v) { $d[$k] = array_values(array_filter($v, fn($t) => $t > $now - 86400)); if (!$d[$k]) unset($d[$k]); }
    $hits = array_filter($d[$key] ?? [], fn($t) => $t > $now - $sec); $ok = count($hits) < $n;
    if ($ok) $d[$key][] = $now;
    ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($d)); flock($fp, LOCK_UN); fclose($fp);
    return $ok;
}

/* ---------- winkelmand ---------- */
function cart(): array { sess(); return $_SESSION['cart'] ?? []; }
function cart_set(string $id, int $qty): void { sess(); $c = $_SESSION['cart'] ?? []; if ($qty <= 0) unset($c[$id]); else $c[$id] = min(20, $qty); $_SESSION['cart'] = $c; }
function cart_lines(bool $pickup = false): array {
    $lines = []; $tot = 0.0;
    foreach (cart() as $id => $q) {
        $p = product((string)$id); if (!$p || !sellable($p)) continue;
        $pr = price_now($p); $lines[] = ['p' => $p, 'qty' => $q, 'price' => $pr, 'sum' => $pr * $q]; $tot += $pr * $q;
    }
    $s = settings(); $ship = (float)$s['ship_fee'];
    if ($s['free_from'] > 0 && $tot >= (float)$s['free_from']) $ship = 0.0;
    if (!$lines || $pickup) $ship = 0.0;
    $total = $tot + $ship;
    /* alleen accessoires: de levering kost meer dan het oplevert, dus alleen samen met een batterij of omvormer */
    $acc_only = $lines && !array_filter($lines, fn($l) => ($l['p']['type'] ?? '') !== 'accessoire');
    return ['lines' => $lines, 'sub' => $tot, 'ship' => $ship, 'total' => $total, 'vat' => vat_on() ? $total - $total / (1 + vat_rate() / 100) : 0.0, 'acc_only' => $acc_only];
}
/* telt alleen producten die nog te koop zijn, net als de winkelmand zelf */
function cart_count(): int { $n = 0; foreach (cart() as $id => $q) { $p = product((string)$id); if ($p && sellable($p)) $n += (int)$q; } return $n; }

/* ---------- bestellingen ---------- */
function order_code(): string { return 'WP-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5)); }
function order_ok(string $c): bool { return (bool)preg_match('/^WP-\d{6}-[A-Z0-9]{5}$/', $c); }
function order_file(string $c): string { return wp_dir() . '/orders/' . $c . '.json'; }
function order(string $c): ?array { if (!order_ok($c)) return null; $f = order_file($c); return is_file($f) ? wp_read('orders/' . $c . '.json', null) : null; }
function order_save(array $o): void { $o['updated'] = date('c'); wp_write('orders/' . $o['code'] . '.json', $o); }
function orders(): array { $out = []; foreach (glob(wp_dir() . '/orders/WP-*.json') ?: [] as $f) { $o = json_decode((string)file_get_contents($f), true); if ($o) $out[] = $o; } usort($out, fn($a, $b) => strcmp($b['created'], $a['created'])); return $out; }

/* Leveranciersinstructies: per leverancier welke artikelen, wat de verzendkosten zijn (excl. btw) en wat er bij de bestelling nodig is. */
function supplier_plan(array $o): array {
    $S = suppliers(); $plan = [];
    foreach ($o['items'] as $it) {
        $p = product($it['id']); $sup = $it['supplier'] ?: 'apex';
        if ($p && is_pkg($p)) {   // pakket: de leverancier krijgt de losse onderdelen
            foreach (pkg_order_items($it, $p, $sup) as $pi) { $pp = product($pi['id']); $plan[$sup]['items'][] = $pi + ['weight_kg' => $pp['weight_kg'] ?? null, 'type' => $pp['type'] ?? '', 'sd' => $pi['smart_delivery']]; }
            continue;
        }
        $plan[$sup]['items'][] = $it + ['weight_kg' => $p['weight_kg'] ?? null, 'type' => $p['type'] ?? '', 'sd' => $it['smart_delivery'] ?? false];
    }
    foreach ($plan as $sup => &$pl) {
        $cfg = $S[$sup] ?? [];
        if ($sup === 'natec') {
            $bat = 0; $heavy = false; $inv = 0;
            foreach ($pl['items'] as $it) {
                if (in_array($it['type'], ['stekker', 'thuis', 'uitbreiding'], true)) { $bat += $it['qty']; if (($it['weight_kg'] ?? 0) > 65) $heavy = true; }
                if ($it['type'] === 'omvormer') $inv += $it['qty'];
            }
            $cost = 0.0;
            if ($bat > 0) $cost = $heavy ? $cfg['ship_heavy_ex'] + max(0, $bat - 1) * $cfg['ship_heavy_extra_ex'] : $cfg['ship_ex'] + max(0, $bat - 1) * $cfg['ship_extra_ex'];
            if ($inv > 0) $cost += $cfg['ship_inverter_ex'] ?? 10;
            $pl['ship_ex'] = $cost; $pl['method'] = 'Natec Smart Delivery (drempellevering)';
            $pl['all_sd'] = !array_filter($pl['items'], fn($i) => empty($i['sd']));
        } elseif ($sup === 'solardeals') {
            $pl['ship_ex'] = (float)($cfg['ship_ex'] ?? 80); $pl['method'] = 'SolarDeals: bestellen in het partneraccount';
        } else {
            $pl['ship_ex'] = (float)($cfg['ship_ex'] ?? 80); $pl['method'] = 'Apex dropship naar eindklant';
        }
        $pl['buy_ex'] = array_sum(array_map(fn($i) => ((float)($i['buy_ex'] ?? 0)) * $i['qty'], $pl['items']));
    }
    return $plan;
}

/* ---------- Mollie ---------- */
function mollie_key(): string { $s = settings(); return live() ? $s['mollie_live_key'] : $s['mollie_test_key']; }
function mollie(string $method, string $path, ?array $body = null, ?string $key = null): array {
    $key = $key ?? mollie_key();
    if (!$key) return ['_err' => 'Geen Mollie-sleutel ingesteld', '_status' => 0];
    $ch = curl_init('https://api.mollie.com/v2' . $path);
    $h = ['Authorization: Bearer ' . $key, 'Accept: application/json'];
    if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $h, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
    $r = curl_exec($ch); $st = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $e = curl_error($ch); curl_close($ch);
    $j = json_decode((string)$r, true) ?: [];
    if ($st < 200 || $st >= 300) { $j['_err'] = $j['detail'] ?? ($e ?: 'HTTP ' . $st); $j['_status'] = $st; }
    return $j;
}
/* Betaalmethoden die in het Mollie-account aan staan (1 uur in cache). */
function mollie_methods(bool $refresh = false): array {
    $s = settings();
    if (!$refresh && $s['mollie_methods'] && time() - (int)$s['mollie_methods_at'] < 3600) return $s['mollie_methods'];
    $r = mollie('GET', '/methods?locale=' . (lang() === 'en' ? 'en_US' : 'nl_NL') . '&amount[value]=100.00&amount[currency]=EUR');
    if (!empty($r['_err'])) return $s['mollie_methods'] ?: [];
    $m = [];
    foreach ($r['_embedded']['methods'] ?? [] as $x) $m[] = ['id' => $x['id'], 'name' => $x['description'], 'img' => $x['image']['svg'] ?? ''];
    $all = wp_read('settings.json'); $all['mollie_methods'] = $m; $all['mollie_methods_at'] = time(); settings_save($all);
    return $m;
}
function sync_payment(array &$o): void {
    if (empty($o['payment_id'])) return;
    $p = mollie('GET', '/payments/' . rawurlencode($o['payment_id']), null, $o['mollie_key_mode'] === 'live' ? settings()['mollie_live_key'] : settings()['mollie_test_key']);
    if (!empty($p['_err'])) return;
    $old = $o['pay_status'] ?? '';
    $o['pay_status'] = $p['status'] ?? $old; $o['pay_method'] = $p['method'] ?? '';
    if ($o['pay_status'] === 'paid' && $old !== 'paid') {
        $o['paid_at'] = date('c'); $o['status'] = 'betaald';
        require_once __DIR__ . '/invoice.php'; invoice_assign($o);
        order_margin($o); mail_order_confirm($o); mail_admin_new($o); wwk_invite($o);
    } elseif (in_array($o['pay_status'], ['canceled', 'expired', 'failed'], true) && $o['status'] === 'open') {
        $o['status'] = 'niet_betaald';
    }
}

/* ---------- mail ---------- */
/* Mail versturen. Met een mailboxwachtwoord in de instellingen gaat de mail via de echte mailbox
   (smtp.hostinger.com, met DKIM-handtekening en SPF van wattpack.nl), zodat hij veel minder snel in de spam
   belandt. Zonder wachtwoord, of als dat mislukt, valt de site terug op PHP mail().
   $att: lijst van [bestandsnaam, inhoud, mime-type] die als bijlage meegaan. */
function send_mail(string $to, string $subject, string $text, array $att = []): bool {
    $s = settings(); $from = $s['mail_from'] ?: 'info@wattpack.nl';
    $dom = substr(strrchr($from, '@'), 1) ?: 'wattpack.nl';
    $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $H = ['From' => 'Wattpack <' . $from . '>', 'Reply-To' => $s['email'] ?: $from, 'Date' => date('r'),
        'Message-ID' => '<' . bin2hex(random_bytes(12)) . '@' . $dom . '>', 'MIME-Version' => '1.0', 'X-Mailer' => 'wattpack'];
    if ($att) {
        $b = 'wp' . bin2hex(random_bytes(12));
        $H['Content-Type'] = 'multipart/mixed; boundary="' . $b . '"';
        $body = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text));
        foreach ($att as [$fn, $data, $mime]) {
            $fn = preg_replace('/[^A-Za-z0-9._\-]/', '', (string)$fn);
            $body .= "--$b\r\nContent-Type: $mime; name=\"$fn\"\r\nContent-Disposition: attachment; filename=\"$fn\"\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode((string)$data));
        }
        $body .= "--$b--\r\n";
    } else {
        $H['Content-Type'] = 'text/plain; charset=UTF-8'; $H['Content-Transfer-Encoding'] = 'base64';
        $body = chunk_split(base64_encode($text));
    }
    $ok = false; $via = 'mail()';
    if (!empty($s['smtp_pass'])) {
        $hdr = 'To: ' . $to . "\r\nSubject: " . $subj . "\r\n"; foreach ($H as $k => $v) $hdr .= "$k: $v\r\n";
        $err = smtp_send($from, (string)$s['smtp_pass'], $to, $hdr . "\r\n" . $body);
        if ($err === '') { $ok = true; $via = 'smtp'; } else wp_log("smtp mislukt ($err), terugval op mail()");
    }
    if (!$ok) { $hs = ''; foreach ($H as $k => $v) $hs .= "$k: $v\r\n"; $ok = @mail($to, $subj, $body, $hs, '-f' . $from); }
    wp_log("mail to $to via $via: $subject " . ($ok ? 'ok' : 'FAILED')); return $ok;
}
/* Kleine SMTP-client (SSL op poort 465). Geeft '' bij succes, anders de foutmelding. */
function smtp_send(string $user, string $pass, string $to, string $data): string {
    $host = (settings()['smtp_host'] ?? '') ?: 'smtp.hostinger.com';
    $fp = @stream_socket_client('ssl://' . $host . ':465', $en, $es, 15);
    if (!$fp) return "verbinding: $es";
    stream_set_timeout($fp, 20);
    $rd = function () use ($fp) { $r = ''; while (($l = fgets($fp, 1024)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $r; };
    $cmd = function (string $c, string $want) use ($fp, $rd) { if ($c !== '') fwrite($fp, $c . "\r\n"); $r = $rd(); return str_starts_with($r, $want) ? '' : (trim(preg_replace('/\s+/', ' ', $r)) ?: 'geen antwoord'); };
    $steps = [['', '220'], ['EHLO wattpack.nl', '250'], ['AUTH LOGIN', '334'], [base64_encode($user), '334'], [base64_encode($pass), '235'],
        ['MAIL FROM:<' . $user . '>', '250'], ['RCPT TO:<' . $to . '>', '25'], ['DATA', '354']];
    foreach ($steps as $i => [$c, $w]) { $e = $cmd($c, $w); if ($e !== '') { fclose($fp); return ($i === 4 ? 'inloggen: ' : '') . $e; } }
    $data = str_replace(["\r\n", "\r"], "\n", $data); $data = str_replace("\n", "\r\n", $data);
    $data = preg_replace('/^\./m', '..', $data);
    $e = $cmd($data . "\r\n.", '250'); $cmd('QUIT', '221'); fclose($fp);
    return $e;
}
function order_text(array $o): string {
    $L = [];
    foreach ($o['items'] as $i) $L[] = sprintf("%d × %s  %s", $i['qty'], $i['name'], eur($i['price'] * $i['qty']));
    $L[] = ''; $L[] = (!empty($o['pickup']) ? 'Afhalen (op afspraak)' : 'Bezorging') . ': ' . eur($o['ship']); $L[] = 'Totaal: ' . eur($o['total']) . (vat_on() ? ' (incl. ' . eur($o['vat']) . ' btw)' : '');
    $c = $o['customer'];
    $L[] = ''; $L[] = 'Afleveradres:'; $L[] = $c['name']; $L[] = $c['street']; $L[] = $c['postcode'] . ' ' . $c['city'];
    return implode("\n", $L);
}
function mail_order_confirm(array $o): void {
    require_once __DIR__ . '/invoice.php';
    $s = settings(); $en = ($o['lang'] ?? 'nl') === 'en'; $pk = !empty($o['pickup']);
    $dd = $en ? preg_replace(['/\btot\b/', '/werkdagen/'], ['to', 'working days'], $s['delivery_days']) : $s['delivery_days'];
    $txt = ($en ? "Thank you for your order {$o['code']}.\n\nWe have received your payment. " . ($pk ? "You chose to collect it: we will email you the pick-up address and agree a moment. It is usually ready within {$dd}. Card or cash payment on collection is not possible; you have already paid online.\n\n" : "We will contact you to agree a delivery moment and deliver it to your home (inside your front door) within {$dd}. Prefer to pick it up after all? Just reply to this email.\n\n")
                : "Bedankt voor je bestelling {$o['code']}.\n\nWe hebben je betaling ontvangen. " . ($pk ? "Je kiest voor afhalen: we mailen je het afhaaladres en spreken een moment af. Meestal ligt hij binnen {$dd} klaar. Pinnen of contant betalen bij afhalen is niet mogelijk; je hebt al online betaald.\n\n" : "We nemen contact met je op om een aflevermoment af te spreken en leveren je bestelling binnen {$dd} bij je thuis af (binnen achter de voordeur). Toch liever zelf afhalen? Beantwoord dan gewoon deze mail.\n\n"))
        . order_text($o) . "\n\n"
        . (!empty($o['invoice']['nr']) ? ($en ? "Your invoice {$o['invoice']['nr']} is attached as a PDF. You can also download it here: " : "Je factuur {$o['invoice']['nr']} zit als PDF in de bijlage. Je kunt hem ook hier downloaden: ") . invoice_url($o) . "\n\n" : '')
        . ($en ? "Tip: add {$s['email']} to your contacts, so our emails about delivery do not end up in your spam folder.\n\n" : "Tip: zet {$s['email']} in je contacten, dan komen onze mails over de levering niet in je spammap terecht.\n\n")
        . ($en ? "You may withdraw from this purchase within 14 days after receipt. See " . shop_url() . "/en/herroeping\n" : "Je mag binnen 14 dagen na ontvangst zonder reden afzien van de koop. Zie " . shop_url() . "/nl/herroeping\n")
        . "\nWattpack · KvK {$s['kvk']}\n{$s['email']}";
    send_mail($o['customer']['email'], ($en ? 'Order confirmation ' : 'Bevestiging bestelling ') . $o['code'], $txt, invoice_att($o));
}
function mail_admin_new(array $o): void {
    send_mail(settings()['admin_email'], 'Nieuwe betaalde bestelling ' . $o['code'] . ' (' . eur($o['total']) . ')',
        "Er is een nieuwe betaalde bestelling binnen. Open het beheer om de inkoop bij de leverancier te doen.\n\n" . order_text($o)
        . (!empty($o['invoice']['nr']) ? "\n\nFactuur {$o['invoice']['nr']} staat in de bijlage." : ''), invoice_att($o));
}
/* De factuur als bijlage, als de bestelling er een heeft. */
function invoice_att(array $o): array {
    if (empty($o['invoice']['nr'])) return [];
    require_once __DIR__ . '/invoice.php';
    return [[invoice_filename($o), invoice_pdf($o), 'application/pdf']];
}

/* ---------- productbeeld als er (nog) geen vrijgegeven foto is ---------- */
function product_art(array $p, int $w = 400): string {
    $cap = (float)($p['cap_kwh'] ?? 0); $fill = $cap > 0 ? min(1, $cap / 10) : 0.15;
    $type = $p['type']; $brand = h($p['brand']);
    $label = $cap > 0 ? num($cap, 2) . ' kWh' : h(type_label($type));
    $id = 'g' . substr(md5($p['id']), 0, 6);
    if ($type === 'accessoire' || $type === 'omvormer') {
        $icon = match ($p['func'] ?? '') {
            'meter' => '<circle cx="200" cy="150" r="58" fill="none" stroke="#F4F6F7" stroke-width="8"/><path d="M200 150 L236 118" stroke="#FFB800" stroke-width="10" stroke-linecap="round"/><circle cx="200" cy="150" r="9" fill="#FFB800"/>',
            'kabel' => '<path d="M110 190 C150 90 250 210 290 110" fill="none" stroke="#F4F6F7" stroke-width="10" stroke-linecap="round"/><rect x="280" y="92" width="34" height="26" rx="5" fill="#FFB800"/>',
            'montage' => '<rect x="120" y="190" width="160" height="16" rx="4" fill="#F4F6F7"/><rect x="150" y="96" width="100" height="94" rx="10" fill="none" stroke="#F4F6F7" stroke-width="7"/>',
            'noodstroom' => '<path d="M212 78 L168 160 H204 L188 222 L240 134 H204 Z" fill="#FFB800"/>',
            'communicatie' => '<path d="M150 150 a50 50 0 0 1 100 0 M126 150 a74 74 0 0 1 148 0" fill="none" stroke="#F4F6F7" stroke-width="8" stroke-linecap="round"/><circle cx="200" cy="160" r="12" fill="#FFB800"/>',
            default => '<rect x="130" y="92" width="140" height="120" rx="14" fill="none" stroke="#F4F6F7" stroke-width="8"/><path d="M206 118 L180 160 H202 L192 192 L224 148 H202 Z" fill="#FFB800"/>',
        };
        return '<svg class="art" viewBox="0 0 400 300" width="' . $w . '" role="img" aria-label="' . h(p_name($p)) . '"><rect width="400" height="300" rx="18" fill="#15191D"/>' . $icon . '<text x="24" y="276" fill="#B8C0C7" font-family="Figtree,sans-serif" font-size="17">' . $brand . '</text></svg>';
    }
    $bw = 252 * $fill;
    return '<svg class="art" viewBox="0 0 400 300" width="' . $w . '" role="img" aria-label="' . h(p_name($p)) . '">'
        . '<rect width="400" height="300" rx="18" fill="#15191D"/>'
        . '<rect x="60" y="92" width="268" height="116" rx="20" fill="none" stroke="#F4F6F7" stroke-width="8"/><rect x="334" y="128" width="12" height="44" rx="4" fill="#F4F6F7"/>'
        . '<rect x="72" y="104" width="' . round(max(18, $bw)) . '" height="92" rx="12" fill="#FFB800"><animate attributeName="width" from="18" to="' . round(max(18, $bw)) . '" dur="1.2s" fill="freeze"/></rect>'
        . '<text x="24" y="52" fill="#F4F6F7" font-family="\'Bricolage Grotesque\',sans-serif" font-weight="700" font-size="30">' . $label . '</text>'
        . '<text x="24" y="276" fill="#B8C0C7" font-family="Figtree,sans-serif" font-size="17">' . $brand . ($p['plugin'] ? ' · ' . h(t('plug_short')) : '') . '</text></svg>';
}
function product_img(array $p, string $cls = '', int $w = 400): string {
    $c = p_cover($p);
    if ($c) return '<img class="' . h($cls) . '" src="/media/' . h($c) . '" alt="' . h(p_name($p)) . '" loading="lazy" width="' . $w . '">';
    return product_art($p, $w);
}


/* ---------- merken ---------- */
function brands(bool $fresh = false): array { static $b = null; if ($b === null || $fresh) $b = wp_read('brands.json'); return $b; }
function brands_save(array $b): void { ksort($b, SORT_NATURAL | SORT_FLAG_CASE); wp_write('brands.json', $b); brands(true); }
function brand(string $name): array { return brands()[$name] ?? ['name' => $name, 'logo' => '']; }
/* Logo van een merk; zonder logo een gezet woordmerk. Eén bron, dus een nieuw logo staat meteen overal. */
function brand_logo(string $name, string $cls = 'blogo'): string {
    $b = brand($name); $f = $b['logo'] ?? '';
    if ($f && is_file(media_dir() . '/' . $f)) return '<img class="' . h($cls) . '" src="/media/' . h($f) . '?v=' . filemtime(media_dir() . '/' . $f) . '" alt="' . h($b['name'] ?? $name) . '" loading="lazy">';
    return '<span class="' . h($cls) . ' bword">' . h($b['name'] ?? $name) . '</span>';
}
/* Volt de kat geeft een korte tip */
function volt_tip(string $key, string $cls = ''): string {
    return '<aside class="volt ' . h($cls) . '"><span class="volt-cat" aria-hidden="true"></span><p><b>' . h(t('volt_says')) . '</b> ' . h(t('volt_' . $key)) . '</p></aside>';
}
/* sfeerfoto's: rechtenvrij (Unsplash License, naamsvermelding niet verplicht); bron en fotograaf staan alleen in wattpack-data/site_photos.json */
function site_photo_src(): array {
    return [
        'huis' => ['url' => 'https://images.unsplash.com/photo-1730807908064-c087959dd52c?fm=jpg&q=70&w=1800&fit=crop', 'page' => 'https://unsplash.com/photos/a-house-with-a-lot-of-solar-panels-on-the-roof-yxiP843xyrI', 'by' => 'Uitbundig',
            'nl' => 'Nederlandse woningen met zonnepanelen op het dak', 'en' => 'Dutch homes with solar panels on the roof'],
        'dak' => ['url' => 'https://images.unsplash.com/photo-1655300283246-1ef0317a565d?fm=jpg&q=70&w=1800&fit=crop', 'page' => 'https://unsplash.com/photos/a-house-with-solar-panels-gqpuuF3a2tY', 'by' => 'Watt A Lot',
            'nl' => 'Zonnepanelen in de middagzon op een dak', 'en' => 'Solar panels in the midday sun on a roof'],
        'installateur' => ['url' => 'https://images.unsplash.com/photo-1758101755915-462eddc23f57?fm=jpg&q=70&w=1800&fit=crop', 'page' => 'https://unsplash.com/photos/electrician-testing-electrical-panel-with-multimeter-PkHf7BUWbtk', 'by' => 'Toolmash Expo',
            'nl' => 'Een installateur meet een verdeelkast door', 'en' => 'An electrician tests a distribution board'],
        'meterkast' => ['url' => 'https://images.unsplash.com/photo-1660330589693-99889d60181e?fm=jpg&q=70&w=1800&fit=crop', 'page' => 'https://unsplash.com/photos/electrician-working-on-electrical-panel-GXLPLG3_Vf4', 'by' => 'Raze Solar',
            'nl' => 'Een installateur werkt aan een groepenkast', 'en' => 'An electrician working on a consumer unit'],
        'woonkamer' => ['url' => 'https://images.unsplash.com/photo-1754999809963-79a41e8fb648?fm=jpg&q=70&w=1800&fit=crop', 'page' => 'https://unsplash.com/photos/cozy-living-room-with-elegant-furniture-and-decor-AO6BYTEnlMo', 'by' => 'Clay Banks',
            'nl' => 'Een gezellige woonkamer met lampen aan', 'en' => 'A cosy living room with the lights on'],
    ];
}
function site_photos(): array {
    static $S = null;
    if ($S === null) {
        $S = json_decode((string)@file_get_contents(wp_dir() . '/site_photos.json'), true) ?: [];
        /* ontbreken er foto's, dan na afloop van dit verzoek één keer per uur proberen ze op te halen */
        $mk = wp_dir() . '/site_photos.try';
        if (array_diff_key(site_photo_src(), $S) && (int)@filemtime($mk) < time() - 3600) { @touch($mk); register_shutdown_function('site_photos_import'); }
    }
    return $S;
}
function site_photos_import(): void {
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    @set_time_limit(120);
    $f = wp_dir() . '/site_photos.json'; $fp = fopen($f . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $S = json_decode((string)@file_get_contents($f), true) ?: [];
    foreach (site_photo_src() as $k => $src) {
        if (!empty($S[$k])) continue;
        $d = img_fetch($src['url']); $fn = $d ? img_store($d, 'site-' . $k, 1800) : null;
        if ($fn) $S[$k] = ['file' => $fn, 'source' => $src['url'], 'page' => $src['page'], 'photographer' => $src['by'], 'license' => 'Unsplash License (https://unsplash.com/license): gratis te gebruiken, ook commercieel, naamsvermelding niet verplicht', 'added' => date('Y-m-d')];
    }
    file_put_contents($f, json_encode($S, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
    flock($fp, LOCK_UN); fclose($fp);
}
function site_photo(string $key, string $cls = '', string $cap = '', bool $eager = false): string {
    $m = site_photos()[$key] ?? null; $src = site_photo_src()[$key] ?? null;
    if (!$m || !$src || !is_file(media_dir() . '/' . basename($m['file']))) return '';
    $f = basename($m['file']); [$w, $hh] = @getimagesize(media_dir() . '/' . $f) ?: [1400, 933];
    return '<figure class="sph ' . h($cls) . '"><img src="/media/' . h($f) . '" alt="' . h($src[lang()] ?? $src['nl']) . '" width="' . (int)$w . '" height="' . (int)$hh . '"' . ($eager ? '' : ' loading="lazy"') . ' decoding="async">'
        . ($cap !== '' ? '<figcaption class="sph-cap">' . h($cap) . '</figcaption>' : '') . '</figure>';
}
/* geschat jaarverbruik waar een batterij goed bij past (vuistregel rekenhulp: ca. 1,25 kWh opslag per 1.000 kWh) */
function p_fit(array $p): string {
    $c = (float)($p['max_kwh'] ?? 0) > 0 && $p['type'] === 'uitbreiding' ? 0 : (float)($p['cap_kwh'] ?? 0);
    if ($c <= 0 || !in_array($p['type'], ['stekker', 'thuis'], true)) return '';
    $lo = max(1000, (int)(round($c * 600 / 500) * 500)); $hi = max($lo + 500, (int)(round($c * 1000 / 500) * 500));
    return t('fit_use', num($lo), num($hi));
}
/* wat heb je nog nodig naast deze batterij */
function p_needs(array $p): array {
    $n = [];
    if ($p['type'] === 'uitbreiding') { if (!empty($p['expansion_for']) && ($b = product($p['expansion_for']))) $n[] = t('need_base', short_name($b)); return $n; }
    if (!in_array($p['type'], ['stekker', 'thuis'], true)) return $n;
    if (!empty($p['installer'])) $n[] = t('need_inst');
    elseif (!empty($p['plugin'])) $n[] = t('need_socket');
    if (($p['p1'] ?? '') === 'los') $n[] = t('need_p1');
    return $n;
}
/* garantie: product, anders wat bij het merk staat */
function p_warranty(array $p): string {
    if (!empty($p['warranty_y'])) return t('war_years', (int)$p['warranty_y']);
    $B = brand($p['brand']); $w = (string)($B['warranty'] ?? '');
    if ($w !== '' && lang() !== 'en') return $w;
    return !empty($B['warranty_y']) ? t('war_years', (int)$B['warranty_y']) : $w;
}
/* echte reviews van een onafhankelijk platform, alleen als Mark ze heeft ingevuld */
/* WebwinkelKeur-keurmerk: alleen tonen als we lid zijn. Logo staat lokaal (geen externe scripts of cookies). */
function wwk_member(): bool { $s = settings(); return !empty($s['wwk_on']) && (string)($s['wwk_id'] ?? '') !== ''; }
function wwk_url(): string { $s = settings(); $u = (string)($s['review_url'] ?? ''); return str_starts_with($u, 'https://www.webwinkelkeur.nl/') ? $u : 'https://www.webwinkelkeur.nl/webshop/Wattnexus_' . (int)($s['wwk_id'] ?? 0); }
function wwk_mark(int $px = 20): string {
    $f = is_file(media_dir() . '/wwk-beeldmerk.png') ? '/media/wwk-beeldmerk.png' : '';
    return $f !== '' ? '<img class="wwk-mark" src="' . $f . '" alt="" width="' . $px . '" height="' . $px . '">' : '<svg class="wwk-mark" width="' . $px . '" height="' . $px . '" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="9" fill="#1E9E61"/><path d="M5.5 10.5l3 3 6-7" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}
function wwk_logo_html(int $w = 150): string {
    $f = is_file(media_dir() . '/wwk-logo.png') ? '/media/wwk-logo.png' : (is_file(media_dir() . '/wwk-logo.svg') ? '/media/wwk-logo.svg' : '');
    return $f !== '' ? '<img class="wwk-logo" src="' . $f . '" alt="WebwinkelKeur" width="' . $w . '" loading="lazy">' : '<span class="wwk-logo-t">' . wwk_mark(28) . ' <b>WebwinkelKeur</b></span>';
}
/* Officiële keurmerkbeelden eenmalig ophalen bij WebwinkelKeur en lokaal bewaren. */
function wwk_fetch_logos(): array {
    $out = []; $src = ['wwk-logo' => 'https://dashboard.webwinkelkeur.nl/trustmarks/logo/nld', 'wwk-beeldmerk' => 'https://dashboard.webwinkelkeur.nl/img/assurance_sources/icons/5/icon64_Beeldmerk-WebwinkelKeur-2019-(CMYK).png'];
    foreach ($src as $name => $url) {
        $ch = curl_init($url); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4, CURLOPT_TIMEOUT => 20]);
        $raw = curl_exec($ch); $ct = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE); curl_close($ch);
        if (!is_string($raw) || $raw === '') { $out[$name] = 'mislukt'; continue; }
        if (str_contains($ct, 'svg') || str_starts_with(ltrim($raw), '<svg') || str_starts_with(ltrim($raw), '<?xml')) { if (preg_match('/<script|on\w+=/i', $raw)) { $out[$name] = 'geweigerd (svg met script)'; continue; } file_put_contents(media_dir() . "/$name.svg", $raw); $out[$name] = 'svg ' . strlen($raw); continue; }
        $im = @imagecreatefromstring($raw); if (!$im) { $out[$name] = 'geen afbeelding (' . $ct . ')'; continue; }
        imagesavealpha($im, true); imagepng($im, media_dir() . "/$name.png"); $out[$name] = 'png ' . imagesx($im) . 'x' . imagesy($im); imagedestroy($im);
    }
    return $out;
}
function review_badge(): string {
    if (($wb = wwk_badge()) !== '') return $wb;   // echte score rechtstreeks van WebwinkelKeur
    $s = settings(); if (empty($s['review_url']) || empty($s['review_name']) || empty($s['review_count'])) return '';
    return '<a class="revbadge" href="' . h($s['review_url']) . '" target="_blank" rel="noopener">' . ($s['review_score'] !== '' ? '<b>' . h($s['review_score']) . '</b> ' : '') . h(t('rev_line', (int)$s['review_count'], $s['review_name'])) . ' ↗</a>';
}
function brand_slug(string $name): string { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-'); }
function brand_by_slug(string $slug): ?string { foreach (brands() as $k => $_) if (brand_slug($k) === $slug) return $k; return null; }
function brand_url(string $name): string { return u('merk/' . brand_slug($name)); }
function brand_band(): string {
    $names = array_keys(brands()); if (!$names) return '';
    $one = ''; foreach ($names as $n) $one .= '<li>' . brand_logo($n, 'mq-logo') . '</li><li class="mq-txt" aria-hidden="true">' . h(t('mq_stock')) . '</li>';
    return '<div class="mq" data-fullbleed><p class="sr">' . h(t('mq_stock')) . ': ' . h(implode(', ', $names)) . '</p><div class="mq-track" aria-hidden="true"><ul>' . $one . '</ul><ul>' . $one . '</ul></div></div>';
}

/* ---------- uitbreiden en stapelen ---------- */
function expansions_of(array $p): array {
    $out = [];
    foreach (products() as $x) {
        if (empty($x['visible']) || $x['id'] === $p['id']) continue;
        if (($x['expansion_for'] ?? '') === $p['id'] || ($p['expansion_id'] ?? '') === $x['id'] || (($p['stack']['mod_id'] ?? '') === $x['id'])) $out[$x['id']] = $x;
    }
    return $out;
}
function expandable(array $p): bool {
    if (!in_array($p['type'], ['stekker', 'thuis'], true)) return false;
    return !empty($p['stack']) || !empty($p['expansion_id']) || ((float)($p['max_kwh'] ?? 0) > (float)($p['cap_kwh'] ?? 0) + 0.01 && !empty($p['cap_kwh']));
}
/* Opstelling voor de stapelanimatie, of null als het product niet stapelbaar is. */
function stack_cfg(array $p): ?array {
    $s = $p['stack'] ?? null; if (!$s || empty($s['mode'])) return null;
    $cap = (float)($p['cap_kwh'] ?? 0);
    if ($s['mode'] === 'unit') {
        $m = product((string)($s['mod_id'] ?? '')); if (!$m) return null;
        return ['mode' => 'unit', 'base' => $p, 'mod' => $m, 'min' => (int)($s['min'] ?? 0), 'max' => max(1, (int)($s['max'] ?? 3)),
                'base_cap' => $cap, 'mod_cap' => (float)($m['cap_kwh'] ?? 0),
                'base_price' => sellable($p) ? price_now($p) : null, 'mod_price' => sellable($m) ? price_now($m) : null];
    }
    $base = !empty($s['base_id']) ? product((string)$s['base_id']) : null;
    return ['mode' => 'module', 'base' => $base, 'base_label' => (string)($s['label'] ?? ''), 'mod' => $p, 'min' => max(1, (int)($s['min'] ?? 1)), 'max' => max(1, (int)($s['max'] ?? 4)),
            'base_cap' => 0.0, 'mod_cap' => $cap,
            'base_price' => ($base && sellable($base)) ? price_now($base) : null, 'mod_price' => sellable($p) ? price_now($p) : null];
}

/* ---------- kleurlabels ---------- */
function p_badges(array $p): string {
    $b = [];
    if (!empty($p['power_w'])) $b[] = ['kw', num($p['power_w'] / 1000, 1) . ' kW'];
    if (!empty($p['plugin'])) $b[] = ['plug', t('plug_short')];
    if (!empty($p['backup'])) $b[] = ['backup', mb_strtolower(t('sp_backup'))];
    if (!empty($p['pv_direct'])) $b[] = ['pv', t('pv_direct')];
    if (expandable($p)) $b[] = ['exp', t('expandable')];
    if (!$b) return '';
    return '<ul class="badges">' . implode('', array_map(fn($x) => '<li><button type="button" class="bd bd-' . $x[0] . '" data-info="' . h(t('info_' . $x[0])) . '" aria-expanded="false">' . h($x[1]) . '</button></li>', $b)) . '</ul>';
}

/* ---------- foto's opslaan (verkleind naar webp) en ophalen bij leverancier ---------- */
function img_store(string $data, string $id, int $max = 1400): ?string {
    $info = @getimagesizefromstring($data); if (!$info) return null;
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime']] ?? null; if (!$ext) return null;
    $base = preg_replace('/[^a-z0-9\-]/', '', strtolower($id)) . '-' . bin2hex(random_bytes(4));
    if (function_exists('imagewebp') && function_exists('imagecreatefromstring') && $info[0] * $info[1] < 40e6) {
        $im = @imagecreatefromstring($data);
        if ($im) {
            [$w, $hh] = [imagesx($im), imagesy($im)]; $k = min(1, $max / max($w, $hh));
            if ($k < 1) { $nw = (int)round($w * $k); $nh = (int)round($hh * $k); $n = imagecreatetruecolor($nw, $nh); imagealphablending($n, false); imagesavealpha($n, true);
                imagefill($n, 0, 0, imagecolorallocatealpha($n, 0, 0, 0, 127)); imagecopyresampled($n, $im, 0, 0, 0, 0, $nw, $nh, $w, $hh); imagedestroy($im); $im = $n; }
            else { imagepalettetotruecolor($im); imagealphablending($im, false); imagesavealpha($im, true); }
            $ok = imagewebp($im, media_dir() . '/' . $base . '.webp', 84); imagedestroy($im);
            if ($ok) return $base . '.webp';
        }
    }
    file_put_contents(media_dir() . '/' . $base . '.' . $ext, $data); return $base . '.' . $ext;
}
function img_fetch(string $url): ?string {
    $pu = parse_url($url); $h = strtolower((string)($pu['host'] ?? ''));
    if (($pu['scheme'] ?? '') !== 'https' || !preg_match('/(^|\.)(cdn\.shopify\.com|natec\.com|apexpowersupplies\.com|solardeals\.nl)$/', $h) && $h !== 'images.unsplash.com') return null;
    $path = implode('/', array_map(fn($s) => preg_match('/[^\x21-\x7e]/', $s) ? rawurlencode($s) : $s, explode('/', $pu['path'] ?? '/')));
    $url = 'https://' . $h . $path . (isset($pu['query']) ? '?' . $pu['query'] : '');
    $ch = curl_init($url); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_MAXFILESIZE => 15 << 20, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'Mozilla/5.0 (wattpack beheer)']);
    $d = curl_exec($ch); $st = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return ($st === 200 && is_string($d) && strlen($d) < 15 << 20) ? $d : null;
}
/* Testbestellingen en onbetaalde bestellingen zonder factuur mag je verwijderen; betaalde bestellingen met factuur niet (7 jaar bewaarplicht). */
function order_deletable(array $o): bool { return !empty($o['test']) || (empty($o['invoice']['nr']) && ($o['pay_status'] ?? '') !== 'paid'); }
/* Marge van een betaalde bestelling: omzet excl. btw min inkoop en verzendkosten van de leverancier (excl. btw).
   Wordt bij de betaling vastgelegd, zodat latere inkoopprijswijzigingen de cijfers niet veranderen. Mollie-kosten zitten er niet in. */
function order_margin(array &$o): array {
    if (isset($o['margin']['eur'])) return $o['margin'];
    $rev = (float)$o['total'] - (float)($o['vat'] ?? 0); $cost = 0.0; $incomplete = false;
    foreach (supplier_plan($o) as $pl) { $cost += $pl['buy_ex'] + $pl['ship_ex']; foreach ($pl['items'] as $i) if ((float)($i['buy_ex'] ?? 0) <= 0) $incomplete = true; }
    $eur = round($rev - $cost, 2);
    $o['margin'] = ['rev_ex' => round($rev, 2), 'cost_ex' => round($cost, 2), 'eur' => $eur, 'pct' => $rev > 0 ? round($eur / $rev * 100, 1) : 0.0, 'incomplete' => $incomplete, 'at' => date('c')];
    return $o['margin'];
}
/* Posters die je in beheer bewaart of uploadt (bestanden in de mediamap). */
function posters(): array { return wp_read('posters.json', []); }
