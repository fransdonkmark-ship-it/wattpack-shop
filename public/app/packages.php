<?php
/* Pakketten: een product van het soort "pakket" met onderdelen uit de gewone productlijst.
   In products.json staan alleen naam, prijs, onderdelen ('bundle') en leverancier ('supplier_pref').
   Inkoop, opslag, specificaties en foto's worden bij het laden uit de onderdelen afgeleid,
   zodat een nieuwe inkoopprijs van een onderdeel meteen ook in het pakket doorwerkt. */
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'packages.php') { http_response_code(404); exit; }

function is_pkg(array $p): bool { return ($p['type'] ?? '') === 'pakket'; }

/* Onderdelen als [['p' => product, 'qty' => n], ...]; ontbrekende onderdelen worden overgeslagen. */
function pkg_parts(array $p, ?array $map = null): array {
    $map = $map ?? products(); $out = [];
    foreach ($p['bundle'] ?? [] as $b) { $x = $map[$b['id'] ?? ''] ?? null; if ($x && !is_pkg($x)) $out[] = ['p' => $x, 'qty' => max(1, (int)($b['qty'] ?? 1))]; }
    return $out;
}
/* Soort batterij van het pakket: die van het eerste batterij-onderdeel (stekker of thuis). */
function pkg_kind(array $p): string { foreach (pkg_parts($p) as $pt) if (in_array($pt['p']['type'] ?? '', ['stekker', 'thuis'], true)) return $pt['p']['type']; return ''; }
function pkg_complete(array $p): bool { return $p['bundle'] && count(pkg_parts($p)) === count($p['bundle']); }

/* Velden die een pakket van zijn onderdelen overneemt. Alleen wat in het pakket zelf leeg is, wordt ingevuld,
   en die velden worden bij opslaan weer weggelaten ('_derived'). */
function pkg_enrich(array $x, array $map): array {
    $parts = pkg_parts($x, $map); if (!$parts) return $x;
    $der = [];
    $set = function (string $k, $v) use (&$x, &$der) { if ($v === null || $v === '' || $v === [] || $v === false) return; if (!array_key_exists($k, $x) || $x[$k] === null || $x[$k] === '' || $x[$k] === [] ) { $x[$k] = $v; $der[] = $k; } };
    $cap = 0.0; foreach ($parts as $pt) $cap += (float)($pt['p']['cap_kwh'] ?? 0) * $pt['qty'];
    $set('cap_kwh', $cap > 0 ? round($cap, 2) : null);
    foreach (['power_w', 'socket_w', 'max_kwh', 'cycles', 'warranty_y', 'chem', 'ip', 'phase', 'system', 'p1', 'images', 'cover', 'manual_url', 'manual_lang'] as $k)
        foreach ($parts as $pt) if (!empty($pt['p'][$k]) || ($k === 'cover' && isset($pt['p']['images']))) { $set($k, $pt['p'][$k] ?? null); if (in_array($k, $der, true) || !empty($x[$k])) break; }
    foreach (['plugin', 'backup', 'installer', 'pv_direct'] as $k) { $v = false; foreach ($parts as $pt) if (!empty($pt['p'][$k])) $v = true; if (!array_key_exists($k, $x)) { $x[$k] = $v; $der[] = $k; } }
    /* inkoop per leverancier: alleen als élk onderdeel daar een inkoopprijs heeft */
    $sups = []; foreach ($parts as $pt) foreach ($pt['p']['offers'] ?? [] as $o) $sups[$o['supplier']] = true;
    $offers = [];
    foreach (array_keys($sups) as $s) {
        $buy = 0.0; $sd = true; $ok = true;
        foreach ($parts as $pt) {
            $o = null; foreach ($pt['p']['offers'] ?? [] as $oo) if ($oo['supplier'] === $s) $o = $oo;
            if (!$o || $o['buy_ex'] === null || $o['buy_ex'] === '') { $ok = false; break; }
            $buy += (float)$o['buy_ex'] * $pt['qty']; if (empty($o['smart_delivery'])) $sd = false;
        }
        if ($ok) $offers[] = ['supplier' => $s, 'sku' => '', 'ref' => '', 'url' => '', 'buy_ex' => round($buy, 2), 'smart_delivery' => $sd];
    }
    $x['offers'] = $offers; $der[] = 'offers';
    $x['_derived'] = array_values(array_unique($der));
    return $x;
}
function pkg_strip(array $x): array { foreach ($x['_derived'] ?? [] as $k) unset($x[$k]); unset($x['_derived']); return $x; }

/* Wat de onderdelen los kosten in de winkel, en wat de klant met het pakket bespaart. */
function pkg_sep_price(array $p): ?float {
    $sum = 0.0; foreach (pkg_parts($p) as $pt) { $pr = price_now($pt['p']); if ($pr === null) return null; $sum += $pr * $pt['qty']; }
    return $sum ?: null;
}
function pkg_saving(array $p): ?float { $s = pkg_sep_price($p); $n = price_now($p); return ($s !== null && $n !== null && $s - $n >= 1) ? $s - $n : null; }
function pkg_parts_txt(array $p): string {
    return implode(' + ', array_map(fn($pt) => ($pt['qty'] > 1 ? $pt['qty'] . '× ' : '') . short_name($pt['p']), pkg_parts($p)));
}

/* Verzendkosten (excl. btw) van de leverancier: het hele pakket gaat in één zending. */
function pkg_shipex_safe(array $p, string $sup): float {
    $cfg = suppliers()[$sup] ?? [];
    if ($sup !== 'natec') return (float)($cfg['ship_ex'] ?? 80);
    $bat = 0; $heavy = false; $inv = 0;
    foreach (pkg_parts($p) as $pt) {
        $t = $pt['p']['type'] ?? '';
        if (in_array($t, ['stekker', 'thuis', 'uitbreiding'], true)) { $bat += $pt['qty']; if ($t === 'thuis' || (float)($pt['p']['weight_kg'] ?? 0) > 65) $heavy = true; }
        if ($t === 'omvormer') $inv += $pt['qty'];
    }
    $cost = 0.0;
    if ($bat > 0) $cost = $heavy ? (float)($cfg['ship_heavy_ex'] ?? 90) + max(0, $bat - 1) * (float)($cfg['ship_heavy_extra_ex'] ?? 30)
                                 : (float)($cfg['ship_ex'] ?? 70) + max(0, $bat - 1) * (float)($cfg['ship_extra_ex'] ?? 20);
    if ($inv > 0) $cost += (float)($cfg['ship_inverter_ex'] ?? 10);
    return $cost;
}

/* Een besteld pakket als losse artikelen voor de leverancier. */
function pkg_order_items(array $it, array $p, string $sup): array {
    $out = []; $parts = pkg_parts($p); $tot = 0.0;
    foreach ($parts as $pt) foreach ($pt['p']['offers'] ?? [] as $oo) if ($oo['supplier'] === $sup) $tot += (float)$oo['buy_ex'] * $pt['qty'];
    foreach ($parts as $pt) {
        $o = null; foreach ($pt['p']['offers'] ?? [] as $oo) if ($oo['supplier'] === $sup) $o = $oo;
        /* verkoopprijs van het pakket naar rato van de inkoop over de onderdelen verdelen, zodat de marge per leverancier klopt */
        $share = $tot > 0 ? (float)($o['buy_ex'] ?? 0) * $pt['qty'] / $tot : 1 / max(1, count($parts));
        $out[] = ['id' => $pt['p']['id'], 'sku_own' => $pt['p']['sku_own'] ?? '', 'name' => p_name($pt['p']) . ' (pakket: ' . $p['name'] . ')', 'qty' => $it['qty'] * $pt['qty'],
                  'price' => round((float)$it['price'] * $share / $pt['qty'], 4), 'supplier' => $sup, 'sku' => $o['sku'] ?? '', 'buy_ex' => $o['buy_ex'] ?? null, 'smart_delivery' => !empty($o['smart_delivery']), 'supplier_url' => $o['url'] ?? '', 'pkg' => $p['id']];
    }
    return $out;
}

/* Volgorde in de winkel zonder gekozen sortering: eerst wat je promoot, dan wat je het meest oplevert (marge in euro's na verzending). */
function shop_rank(array $p): array {
    static $c = []; $id = $p['id'];
    if (!isset($c[$id])) { $m = margin($p); $c[$id] = [empty($p['promoted']) ? 1 : 0, $m ? -round($m['eur'], 2) : INF]; }
    return $c[$id];
}

/* Eenmalig: de pakketten uit het voorstel van 14-12-2026 toevoegen. Bestaande pakketten met hetzelfde id blijven zoals ze zijn. */
const WP_PKG_SEED = '2026-12-14-pakketten';
function pkg_seed_apply(): void {
    $vf = wp_dir() . '/pkg_seed_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_PKG_SEED) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $seed = [
        ['pakket-aeg-solarcube-9', 'AEG', 'SolarCube Pro 6 + 3 kWh-uitbreiding (9 kWh)', 'apex', 2349, true, [['aeg-solarcube-pro-6', 1], ['aeg-solarcube-pro-3k', 1]]],
        ['pakket-hoymiles-4020-12', 'Hoymiles', 'HiBattery 4020 AC + 2× Stack (12 kWh)', 'apex', 2999, true, [['hoymiles-hibattery-4020-ac', 1], ['hoymiles-hibattery-4020-stack', 2]]],
        ['pakket-hoymiles-4020-8', 'Hoymiles', 'HiBattery 4020 AC + Stack (8 kWh)', 'apex', 2099, false, [['hoymiles-hibattery-4020-ac', 1], ['hoymiles-hibattery-4020-stack', 1]]],
        ['pakket-zendure-2400-8', 'Zendure', 'SolarFlow 2400 AC+ + 2× AB3000L (8,2 kWh)', 'natec', 2129, false, [['zendure-solarflow-2400-ac-plus', 1], ['zendure-ab3000l', 2]]],
        ['pakket-zendure-2400-5', 'Zendure', 'SolarFlow 2400 AC+ + AB3000L (5,3 kWh)', 'natec', 1499, false, [['zendure-solarflow-2400-ac-plus', 1], ['zendure-ab3000l', 1]]],
        ['pakket-jackery-sv3-5', 'Jackery', 'SolarVault 3 Pro Max AC + BP2500 + P1-lezer (5 kWh)', 'apex', 1429, false, [['jackery-solarvault-3-pro-max-ac', 1], ['jackery-bp2500', 1], ['jackery-p1-reader', 1]]],
        ['pakket-anker-max-14', 'Anker SOLIX', 'Solarbank Max AC + BP7000 + P1-dongle (14 kWh)', 'apex', 3799, false, [['anker-solarbank-max-ac', 1], ['anker-bp7000', 1], ['anker-p1-dongle', 1]]],
        ['pakket-anker-x1-10', 'Anker SOLIX', 'X1 thuisbatterij 10 kWh compleet', 'apex', 5399, false, [['anker-x1-b5', 2], ['anker-x1-h10k-t', 1], ['anker-x1-power-sensor', 1], ['anker-x1-base-plate', 1], ['anker-x1-top-cover', 1]]],
    ];
    $cur = wp_read('products.json'); $ids = array_column($cur, 'id'); $map = array_column($cur, null, 'id'); $n = 0;
    foreach ($seed as [$id, $brand, $name, $sup, $price, $promo, $parts]) {
        if (in_array($id, $ids, true)) continue;
        $miss = array_filter($parts, fn($pt) => !isset($map[$pt[0]])); if ($miss) continue;
        $txt = implode(' + ', array_map(fn($pt) => ($pt[1] > 1 ? $pt[1] . '× ' : '') . $map[$pt[0]]['name'], $parts));
        $cur[] = ['id' => $id, 'brand' => $brand, 'name' => $name, 'type' => 'pakket', 'func' => '', 'bundle' => array_map(fn($pt) => ['id' => $pt[0], 'qty' => $pt[1]], $parts),
            'supplier_pref' => $sup, 'price' => $price, 'price_log' => [['d' => date('Y-m-d H:i'), 'p' => $price]], 'price_note' => 'pakketprijs 14-12-2026: minimaal 15% netto na één zending',
            'promoted' => $promo, 'visible' => true, 'in_stock' => true, 'in_calc' => false, 'featured' => false, 'sku_own' => '', 'comp' => [],
            'intro_nl' => 'Compleet pakket: ' . $txt . '. Alles komt in één levering, en je betaalt minder dan wanneer je de onderdelen los koopt.',
            'intro_en' => 'Complete bundle: ' . $txt . '. Everything arrives in one delivery, and you pay less than buying the parts separately.',
            'updated' => date('Y-m-d')];
        $n++;
    }
    wp_write('products.json', $cur); products(true);
    file_put_contents($vf, WP_PKG_SEED); flock($fp, LOCK_UN); fclose($fp);
    wp_log('pakketten toegevoegd: ' . $n);
}
