<?php
/* SolarDeals als derde inkooppartner (wens Mark, 16-12-2026) en de complete Marstek-lijn via SolarDeals.
   - leverancier "solardeals" erbij;
   - inkoopprijzen uit het SolarDeals-partneraccount (seed/solardeals_prices.json) bij de bestaande Marstek-producten;
   - de Marstek-modellen die nog ontbraken erbij, met prijs volgens de vaste regels (20% marge en minimaal 15% na verzending);
   - Venus E 4.0: € 1.599, pre-order (leverbaar vanaf eind januari 2027) met € 50 extra korting als actie. */
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'solardeals.php') { http_response_code(404); exit; }

const WP_SOLARDEALS = '2026-12-16-solardeals-marstek';
const WP_SOLARDEALS_SHIP = '2026-12-18-solardeals-bezorgkosten';
const SD_DROPSHIP = 'Bezorgkosten SolarDeals: € 80 excl. btw per levering (definitief, 18-12-2026). Levering vanaf het magazijn in Zwijndrecht, bij voorraad 24 tot 48 uur; afhalen in het magazijn is gratis. Schade of tekorten binnen één dag na levering schriftelijk melden. Retour alleen na toestemming en ongeopend.';

/* Gegevens van SolarDeals voor beheer. Bezorgkosten: € 80 excl. btw per levering, definitief (Mark, 18-12-2026). */
function solardeals_supplier(): array {
    return ['name' => 'SolarDeals B.V.', 'address' => 'Fruiteniersstraat 16, 3334 KA Zwijndrecht', 'phone' => '+31 85 080 5902', 'web' => 'https://solardeals.nl',
        'email' => 'info@solardeals.nl', 'account' => '', 'kvk' => '91406463',
        'dropship' => SD_DROPSHIP,
        'ship_ex' => 80, 'order_url' => 'https://solardeals.nl/mijn-account/'];
}

/* Pre-order: tekst in de taal van de bezoeker zolang de datum niet voorbij is, anders null. */
function p_preorder(array $p): ?string {
    $po = $p['preorder'] ?? null; if (!is_array($po) || empty($po['until'])) return null;
    if (strtotime($po['until'] . ' 23:59:59') < time()) return null;
    return (string)(lang() === 'en' ? ($po['en'] ?? $po['nl'] ?? '') : ($po['nl'] ?? ''));
}

/* Nieuwe Marstek-producten. Velden zoals in seed/products.json; offers en prijs vult solardeals_apply(). */
function solardeals_new_products(): array {
    $d = ['func' => '', 'cap_kwh' => null, 'max_kwh' => null, 'power_w' => null, 'socket_w' => null, 'plugin' => false, 'installer' => false, 'phase' => '', 'ip' => '', 'chem' => 'LFP',
        'cycles' => null, 'warranty_y' => 10, 'backup' => false, 'weight_kg' => null, 'expansion_for' => '', 'expansion_id' => '', 'max_units' => null, 'comp' => [],
        'in_calc' => false, 'featured' => false, 'images' => [], 'cover' => 0, 'image_sources' => [], 'stack' => null, 'pv_direct' => false, 'manual_url' => '', 'manual_lang' => '', 'p1' => ''];
    $L = [
        ['id' => 'marstek-venus-a', 'name' => 'Venus A (2,12 kWh, 1,2 kW)', 'type' => 'stekker', 'system' => 'marstek-venus-a', 'cap_kwh' => 2.12, 'max_kwh' => 12.72, 'power_w' => 1200, 'socket_w' => 800,
         'plugin' => true, 'ip' => 'IP65', 'backup' => true, 'pv_direct' => true, 'expansion_id' => 'marstek-venus-a-module', 'max_units' => 6, 'in_calc' => true, 'p1' => 'los',
         'stack' => ['mode' => 'unit', 'mod_id' => 'marstek-venus-a-module', 'max' => 5, 'min' => 0, 'label' => '', 'base_id' => ''],
         'intro_nl' => 'Instapper van Marstek: batterij en omvormer in één, met 2,12 kWh en 1,2 kW. Vier MPPT\'s voor tot 2,4 kW zonnepanelen, een noodstroomuitgang (1.200 W) en uit te breiden tot 12,72 kWh.',
         'intro_en' => 'Marstek entry model: battery and inverter in one, 2.12 kWh and 1.2 kW. Four MPPTs for up to 2.4 kW of solar panels, a backup output (1,200 W) and expandable to 12.72 kWh.'],
        ['id' => 'marstek-venus-a-module', 'name' => 'Venus A uitbreidingsmodule (2,12 kWh)', 'type' => 'uitbreiding', 'system' => 'marstek-venus-a', 'cap_kwh' => 2.12, 'ip' => 'IP65', 'expansion_for' => 'marstek-venus-a',
         'intro_nl' => 'Extra batterijmodule voor de Venus A. Elke module voegt 2,12 kWh toe, tot zes modules (12,72 kWh).',
         'intro_en' => 'Extra battery module for the Venus A. Each module adds 2.12 kWh, up to six modules (12.72 kWh).'],
        ['id' => 'marstek-venus-d', 'name' => 'Venus D omvormermodule (2,2 kW)', 'type' => 'omvormer', 'system' => 'marstek-venus-d', 'max_kwh' => 15.36, 'power_w' => 2200, 'socket_w' => 800, 'plugin' => true,
         'ip' => 'IP65', 'chem' => '', 'backup' => true, 'pv_direct' => true, 'weight_kg' => 17.5, 'expansion_id' => 'marstek-venus-d-module', 'max_units' => 6, 'p1' => 'los',
         'intro_nl' => 'Het hart van het modulaire Venus D-systeem: 2,2 kW omvormer met vier MPPT\'s (tot 4 kW zonnepanelen) en noodstroom. Combineer met één tot zes batterijmodules van 2,56 kWh.',
         'intro_en' => 'The heart of the modular Venus D system: 2.2 kW inverter with four MPPTs (up to 4 kW of solar panels) and backup. Combine with one to six 2.56 kWh battery modules.'],
        ['id' => 'marstek-venus-d-module', 'name' => 'Venus D batterijmodule (2,56 kWh)', 'type' => 'uitbreiding', 'system' => 'marstek-venus-d', 'cap_kwh' => 2.56, 'ip' => 'IP65', 'weight_kg' => 26, 'expansion_for' => 'marstek-venus-d',
         'intro_nl' => 'Batterijmodule voor de Venus D-omvormer. Stapelbaar tot zes modules, samen 15,36 kWh.',
         'intro_en' => 'Battery module for the Venus D inverter. Stackable up to six modules, 15.36 kWh in total.'],
        ['id' => 'marstek-venus-x', 'name' => 'Venus X (10 kWh, 1-fase)', 'type' => 'thuis', 'system' => 'marstek-venus-x', 'cap_kwh' => 10.0, 'max_kwh' => 60, 'power_w' => 6000, 'installer' => true, 'phase' => '1',
         'backup' => true, 'in_calc' => true, 'p1' => 'los',
         'intro_nl' => 'Thuisbatterij met 10 kWh, een ingebouwde omvormer van 6 kW en noodstroom voor het hele huis. AC-gekoppeld, dus je bestaande zonnepanelen en omvormer blijven gewoon werken. Uit te breiden tot 60 kWh. Vaste aansluiting door een installateur.',
         'intro_en' => 'Home battery with 10 kWh, a built-in 6 kW inverter and whole-home backup. AC-coupled, so your existing solar panels and inverter keep working. Expandable to 60 kWh. Fixed connection by an installer.'],
        ['id' => 'marstek-venus-g-inv-5', 'name' => 'Venus G omvormermodule 5 kW (1-fase)', 'type' => 'omvormer', 'system' => 'marstek-venus-g', 'max_kwh' => 30, 'power_w' => 5000, 'installer' => true, 'phase' => '1', 'chem' => '',
         'backup' => true, 'pv_direct' => true, 'expansion_id' => 'marstek-venus-g-bat',
         'intro_nl' => 'Hybride omvormer voor het modulaire Venus G-systeem, 1-fase, twee MPPT\'s. Met één tot zes batterijmodules van 5 kWh (5 tot 30 kWh).',
         'intro_en' => 'Hybrid inverter for the modular Venus G system, single-phase, two MPPTs. With one to six 5 kWh battery modules (5 to 30 kWh).'],
        ['id' => 'marstek-venus-g-inv-10', 'name' => 'Venus G omvormermodule 10 kW (3-fase)', 'type' => 'omvormer', 'system' => 'marstek-venus-g', 'max_kwh' => 30, 'power_w' => 10000, 'installer' => true, 'phase' => '3', 'chem' => '',
         'backup' => true, 'pv_direct' => true, 'expansion_id' => 'marstek-venus-g-bat',
         'intro_nl' => 'Hybride omvormer voor het modulaire Venus G-systeem, 3-fase, twee MPPT\'s. Met één tot zes batterijmodules van 5 kWh (5 tot 30 kWh).',
         'intro_en' => 'Hybrid inverter for the modular Venus G system, three-phase, two MPPTs. With one to six 5 kWh battery modules (5 to 30 kWh).'],
        ['id' => 'marstek-venus-g-bat', 'name' => 'Venus G batterijmodule (5 kWh)', 'type' => 'thuis', 'system' => 'marstek-venus-g', 'cap_kwh' => 5.0, 'max_kwh' => 30, 'installer' => true,
         'stack' => ['mode' => 'module', 'label' => 'Venus G omvormermodule', 'base_id' => 'marstek-venus-g-inv-5', 'max' => 6, 'min' => 1],
         'intro_nl' => 'Stapelbare batterijmodule (LiFePO4, hoogspanning) voor het Venus G-systeem. Van 5 tot 30 kWh, met een Venus G-omvormermodule (1- of 3-fase).',
         'intro_en' => 'Stackable battery module (LiFePO4, high voltage) for the Venus G system. From 5 to 30 kWh, with a Venus G inverter module (single or three-phase).'],
        ['id' => 'marstek-mars-1-plus-inv-6', 'name' => 'MARS I PLUS omvormer 6 kW (1-fase)', 'type' => 'omvormer', 'system' => 'marstek-mars-1-plus', 'max_kwh' => 30.72, 'power_w' => 6000, 'installer' => true, 'phase' => '1', 'chem' => '',
         'backup' => true, 'pv_direct' => true, 'expansion_id' => 'marstek-mars-1-plus-bat',
         'intro_nl' => 'All-in-one hybride omvormer van 6 kW (1-fase) voor het MARS I PLUS-systeem, met hoogspanningsbatterijen van 5,12 kWh tot 30,72 kWh.',
         'intro_en' => 'All-in-one 6 kW hybrid inverter (single-phase) for the MARS I PLUS system, with high-voltage batteries from 5.12 kWh up to 30.72 kWh.'],
        ['id' => 'marstek-mars-1-plus-inv-12', 'name' => 'MARS I PLUS omvormer 12 kW (3-fase)', 'type' => 'omvormer', 'system' => 'marstek-mars-1-plus', 'max_kwh' => 30.72, 'power_w' => 12000, 'installer' => true, 'phase' => '3', 'chem' => '',
         'backup' => true, 'pv_direct' => true, 'expansion_id' => 'marstek-mars-1-plus-bat',
         'intro_nl' => 'All-in-one hybride omvormer van 12 kW (3-fase) met vier MPPT\'s, voor woningen en kleine bedrijven. Met hoogspanningsbatterijen van 5,12 kWh tot 30,72 kWh.',
         'intro_en' => 'All-in-one 12 kW hybrid inverter (three-phase) with four MPPTs, for homes and small businesses. With high-voltage batteries from 5.12 kWh up to 30.72 kWh.'],
        ['id' => 'marstek-mars-1-plus-bat', 'name' => 'MARS I PLUS batterijmodule (5,12 kWh)', 'type' => 'thuis', 'system' => 'marstek-mars-1-plus', 'cap_kwh' => 5.12, 'max_kwh' => 30.72, 'installer' => true,
         'stack' => ['mode' => 'module', 'label' => 'MARS I PLUS hybride omvormer', 'base_id' => 'marstek-mars-1-plus-inv-6', 'max' => 6, 'min' => 1],
         'intro_nl' => 'Hoogspanningsbatterij (LiFePO4) voor het MARS I PLUS-systeem. Stapelbaar tot 30,72 kWh.',
         'intro_en' => 'High-voltage battery (LiFePO4) for the MARS I PLUS system. Stackable up to 30.72 kWh.'],
        ['id' => 'marstek-smartbox-1f', 'name' => 'SmartBox 1-fase noodstroom (DB63S)', 'type' => 'accessoire', 'func' => 'noodstroom', 'system' => 'marstek-e4', 'chem' => '', 'warranty_y' => null,
         'intro_nl' => 'Schakelt bij stroomuitval automatisch over op je Marstek-batterij. Met de SmartBox koppel je ook tot drie Venus E 4.0-batterijen (samen 15 kWh en 9 kW).',
         'intro_en' => 'Switches automatically to your Marstek battery during a power cut. The SmartBox also links up to three Venus E 4.0 batteries (15 kWh and 9 kW together).'],
    ];
    return array_map(fn($x) => $x + ['brand' => 'Marstek'] + $d, $L);
}

/* Verkoopprijs incl. btw volgens de vaste regels: inkoop + 20% marge, en minstens 15% marge na verzending. Hele euro's omhoog. */
function solardeals_rule_price(array $p): ?float {
    $o = best_offer($p); if (!$o || $o['buy_ex'] === null || $o['buy_ex'] === '') return null;
    $r20 = (float)ceil(round((float)$o['buy_ex'] / 0.8 * (1 + vat_rate() / 100), 4));
    return max($r20, (float)(min_price($p) ?? 0));
}

/* Bezorgkosten SolarDeals definitief: € 80 excl. btw per levering. Zet het bedrag vast en vervangt de oude tekst "nog navragen"
   (een tekst die Mark zelf al had aangepast blijft staan). De prijzen rekenden al met € 80, dus die veranderen niet. */
function solardeals_ship_apply(): void {
    $vf = wp_dir() . '/solardeals_ship_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_SOLARDEALS_SHIP) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $S = wp_read('suppliers.json');
    if (isset($S['solardeals'])) {
        $S['solardeals']['ship_ex'] = 80;
        if (str_starts_with((string)($S['solardeals']['dropship'] ?? ''), 'Nog navragen') || trim((string)($S['solardeals']['dropship'] ?? '')) === '') $S['solardeals']['dropship'] = SD_DROPSHIP;
        wp_write('suppliers.json', $S);
        wp_log('SolarDeals: bezorgkosten definitief € 80 excl. btw per levering');
    }
    file_put_contents($vf, WP_SOLARDEALS_SHIP); flock($fp, LOCK_UN); fclose($fp);
}

function solardeals_apply(): void {
    solardeals_ship_apply();
    $vf = wp_dir() . '/solardeals_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_SOLARDEALS) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $L = json_decode((string)@file_get_contents(__DIR__ . '/seed/solardeals_prices.json'), true) ?: ['date' => '2026-12-16', 'items' => []];
    $ver = (string)$L['date']; $dt = date('d-m-Y', strtotime($ver)); $now = date('Y-m-d H:i'); $log = [];

    /* 1. leverancier */
    $S = wp_read('suppliers.json'); if (!isset($S['solardeals'])) { $S['solardeals'] = solardeals_supplier(); wp_write('suppliers.json', $S); $log[] = 'leverancier toegevoegd'; }

    /* 2. ontbrekende Marstek-producten */
    $cur = []; foreach (wp_read('products.json') as $x) $cur[$x['id']] = $x;
    $new = [];
    foreach (solardeals_new_products() as $x) {
        if (isset($cur[$x['id']])) continue;
        $cur[$x['id']] = $x + ['offers' => [], 'price' => null, 'price_note' => '', 'visible' => true, 'in_stock' => true, 'updated' => date('Y-m-d')]; $new[] = $x['id'];
    }
    /* eigen artikelnummer voor de nieuwe producten */
    $used = []; foreach ($cur as $x) if (!empty($x['sku_own'])) $used[(int)substr($x['sku_own'], 3)] = 1;
    $n = 1001; foreach ($new as $id) { while (isset($used[$n])) $n++; $cur[$id]['sku_own'] = 'WP-' . $n; $used[$n] = 1; }

    /* 3. inkoopprijzen SolarDeals */
    foreach ($L['items'] as $it) {
        if (!isset($cur[$it['id']])) continue; $x = &$cur[$it['id']];
        $x['offers'] = array_values(array_filter($x['offers'] ?? [], fn($o) => ($o['supplier'] ?? '') !== 'solardeals'));
        /* Was het product al te koop via Apex of Natec, en is SolarDeals inclusief verzending niet goedkoper? Dan blijft de huidige leverancier de vaste keus. */
        $old = best_offer($x);
        if ($old && $old['buy_ex'] !== null && empty($x['supplier_pref']) && $x['type'] !== 'accessoire') {
            $S2 = wp_read('suppliers.json');
            $sdship = (float)($S2['solardeals']['ship_ex'] ?? 80);
            if ((float)$it['buy_ex'] + $sdship >= (float)$old['buy_ex'] + ship_cost_ex($x, $old) - 0.004) $x['supplier_pref'] = $old['supplier'];
        }
        $x['offers'][] = ['supplier' => 'solardeals', 'sku' => (string)$it['sku'], 'ref' => (string)$it['handle'], 'url' => 'https://solardeals.nl/product/' . $it['handle'] . '/',
            'buy_ex' => (float)$it['buy_ex'], 'smart_delivery' => false, 'buy_note' => 'SolarDeals-partnerprijs ' . $dt . (!empty($it['note']) ? ' (' . $it['note'] . ')' : ''),
            'price_src' => ['supplier' => 'solardeals', 'date' => $ver, 'buy_ex' => (float)$it['buy_ex']]];
        $x['updated'] = date('Y-m-d'); unset($x);
    }

    /* 4. prijzen: nieuwe producten en de CT002 (stond op aanvraag) volgens de vaste regels */
    foreach (array_merge($new, ['marstek-ct002']) as $id) {
        if (!isset($cur[$id]) || base_price($cur[$id]) !== null) continue; $x = &$cur[$id];
        $pr = solardeals_rule_price($x); if ($pr === null) { unset($x); continue; }
        $x['price'] = $pr; $x['price_log'][] = ['d' => $now, 'p' => $pr];
        $x['price_note'] = 'prijsregel 16-12-2026: SolarDeals-inkoop + 20% marge, minimaal 15% na verzending';
        $x['visible'] = true; $x['in_stock'] = true; unset($x['hidden_reason']); unset($x);
    }

    /* 5. Venus E 4.0: € 1.599, pre-order tot eind januari 2027 */
    if (isset($cur['marstek-venus-e-4'])) {
        $x = &$cur['marstek-venus-e-4'];
        if (abs((float)(base_price($x) ?? 0) - 1599) > 0.004) { $x['price'] = 1599.0; $x['price_log'][] = ['d' => $now, 'p' => 1599.0]; $x['price_log'] = array_slice($x['price_log'], -60); }
        $x['price_note'] = 'vaste prijs Mark 16-12-2026: € 1.599 (inkoop SolarDeals € 990)';
        $x['visible'] = true; $x['in_stock'] = true; $x['supplier_pref'] = 'solardeals'; unset($x['hidden_reason']);
        $x['preorder'] = ['until' => '2027-01-31', 'nl' => 'Pre-order: leverbaar vanaf eind januari 2027', 'en' => 'Pre-order: available from late January 2027'];
        $x['cycles'] = 10000; $x['backup'] = true; $x['power_w'] = 3000; $x['ip'] = 'IP65'; $x['weight_kg'] = 47.2;
        $x['intro_nl'] = 'De nieuwste generatie stekkerbatterij van Marstek: 5 kWh, 3 kW laden en ontladen en automatische noodstroom binnen 10 ms. Fluisterstil (< 30 dB), IP65 voor binnen en buiten, en met de SmartBox tot drie stuks te koppelen (15 kWh, 9 kW).';
        $x['intro_en'] = 'Marstek\'s newest plug-in battery: 5 kWh, 3 kW charging and discharging and automatic backup within 10 ms. Whisper quiet (< 30 dB), IP65 for indoors and outdoors, and up to three can be linked with the SmartBox (15 kWh, 9 kW).';
        $x['updated'] = date('Y-m-d'); unset($x);
    }
    wp_write('products.json', array_values($cur)); products(true);

    /* 6. pakketten */
    $pk = [
        ['pakket-marstek-venus-d-5', 'Venus D 2,2 kW + 2× batterijmodule (5,12 kWh)', [['marstek-venus-d', 1], ['marstek-venus-d-module', 2]], true],
        ['pakket-marstek-venus-g-10', 'Venus G 5 kW 1-fase + 2× batterijmodule (10 kWh)', [['marstek-venus-g-inv-5', 1], ['marstek-venus-g-bat', 2]], false],
        ['pakket-marstek-mars-10', 'MARS I PLUS 6 kW 1-fase + 2× batterijmodule (10,24 kWh)', [['marstek-mars-1-plus-inv-6', 1], ['marstek-mars-1-plus-bat', 2]], false],
    ];
    $cur = wp_read('products.json'); $map = array_column($cur, null, 'id'); $np = 0;
    foreach ($pk as [$id, $name, $parts, $calc]) {
        if (isset($map[$id]) || array_filter($parts, fn($pt) => !isset($map[$pt[0]]))) continue;
        $buy = 0.0; foreach ($parts as [$pid, $q]) foreach ($map[$pid]['offers'] as $o) if ($o['supplier'] === 'solardeals') $buy += (float)$o['buy_ex'] * $q;
        $cfg = solardeals_supplier(); $ship = (float)(wp_read('suppliers.json')['solardeals']['ship_ex'] ?? $cfg['ship_ex']);
        $price = max((float)ceil(round($buy / 0.8 * (1 + vat_rate() / 100), 4)), (float)ceil(round(($buy + $ship) / 0.85 * (1 + vat_rate() / 100), 4)));
        $txt = implode(' + ', array_map(fn($pt) => ($pt[1] > 1 ? $pt[1] . '× ' : '') . $map[$pt[0]]['name'], $parts));
        $cur[] = ['id' => $id, 'brand' => 'Marstek', 'name' => $name, 'type' => 'pakket', 'func' => '', 'bundle' => array_map(fn($pt) => ['id' => $pt[0], 'qty' => $pt[1]], $parts),
            'supplier_pref' => 'solardeals', 'price' => $price, 'price_log' => [['d' => $now, 'p' => $price]], 'price_note' => 'pakketprijs 16-12-2026: SolarDeals-inkoop + 20% marge, één zending',
            'promoted' => false, 'visible' => true, 'in_stock' => true, 'in_calc' => $calc, 'featured' => false, 'sku_own' => '', 'comp' => [],
            'intro_nl' => 'Compleet pakket: ' . $txt . '. Alles komt in één levering, en je betaalt minder dan wanneer je de onderdelen los koopt.',
            'intro_en' => 'Complete bundle: ' . $txt . '. Everything arrives in one delivery, and you pay less than buying the parts separately.',
            'updated' => date('Y-m-d')];
        $np++;
    }
    wp_write('products.json', $cur); products(true);

    /* 7. actie: pre-order Venus E 4.0 met € 50 extra korting */
    $A = actions(); $has = false; foreach ($A as $a) if (($a['key'] ?? '') === 'preorder-venus-e-4') $has = true;
    if (!$has) {
        $A[] = ['key' => 'preorder-venus-e-4', 'title' => 'Pre-order: Marstek Venus E 4.0 met € 50 extra korting', 'title_en' => 'Pre-order: Marstek Venus E 4.0 with € 50 extra discount',
            'text' => "Bestel de nieuwe Marstek Venus E 4.0 nu vooruit en betaal € 1.549 in plaats van € 1.599.\nLet op: de Venus E 4.0 is leverbaar vanaf eind januari 2027. We bezorgen hem zodra hij binnen is.",
            'text_en' => "Pre-order the new Marstek Venus E 4.0 now and pay € 1,549 instead of € 1,599.\nPlease note: the Venus E 4.0 is available from late January 2027. We deliver it as soon as it arrives.",
            'type' => 'price', 'poster' => '', 'value' => 1549, 'ref' => 1599, 'start' => date('Y-m-d'), 'end' => '2027-01-31', 'products' => ['marstek-venus-e-4'], 'active' => true];
        actions_save($A); $log[] = 'actie pre-order Venus E 4.0';
    }

    file_put_contents($vf, WP_SOLARDEALS); flock($fp, LOCK_UN); fclose($fp);
    wp_log('SolarDeals ' . $ver . ': ' . implode(', ', $log) . '; nieuwe producten: ' . implode(', ', $new) . '; pakketten: ' . $np);
}

/* Productfoto's van SolarDeals (16-12-2026) als fotobron bij de Marstek-producten.
   Overnemen gebeurt in beheer (per foto, of in één keer onder Leveranciers), met vastgelegde toestemming. */
const WP_SOLARDEALS_IMG = '2026-12-16-solardeals-fotos';
function solardeals_imgs_apply(): void {
    $vf = wp_dir() . '/solardeals_img_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_SOLARDEALS_IMG) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $L = json_decode((string)@file_get_contents(__DIR__ . '/seed/solardeals_prices.json'), true) ?: ['items' => []];
    $cur = []; foreach (wp_read('products.json') as $x) $cur[$x['id']] = $x; $n = 0;
    foreach ($L['items'] as $it) {
        if (!isset($cur[$it['id']]) || empty($it['images'])) continue; $x = &$cur[$it['id']];
        $have = array_column($x['image_sources'] ?? [], 'url');
        foreach ($it['images'] as $u) if (!in_array($u, $have, true)) { $x['image_sources'][] = ['url' => $u, 'supplier' => 'solardeals', 'status' => 'toestemming_nodig']; $n++; }
        unset($x);
    }
    wp_write('products.json', array_values($cur)); products(true);
    file_put_contents($vf, WP_SOLARDEALS_IMG); flock($fp, LOCK_UN); fclose($fp);
    wp_log('SolarDeals-foto\'s als bron toegevoegd: ' . $n);
}

/* Alle nog niet overgenomen SolarDeals-foto's overnemen. Alleen bij producten zonder eigen foto, tenzij $all.
   Per keer maximaal $max foto's. De foto's krijgen een eigen naam (productnaam-foto-n) in plaats van de bestandsnaam van SolarDeals.
   Opslaan gebeurt op een vers ingelezen productlijst, zodat een gelijktijdige wijziging in beheer niet verloren gaat. */
function solardeals_imgs_import(string $permission, bool $all = false, int $max = 20): array {
    @set_time_limit(300);
    $lk = fopen(wp_dir() . '/solardeals_img_import.lock', 'c'); if (!$lk || !flock($lk, LOCK_EX | LOCK_NB)) return ['done' => 0, 'fail' => 0, 'left' => -1];
    $got = []; $done = 0; $fail = 0; $left = 0;
    foreach (wp_read('products.json') as $x) {
        if (is_pkg($x) || empty($x['image_sources'])) continue; $id = $x['id'];
        $had = !empty($x['images']) && !array_filter($x['images'], fn($im) => str_contains((string)($im['source'] ?? ''), 'solardeals.nl'));
        if ($had && !$all) continue;
        $nr = count($x['images'] ?? []);
        foreach ($x['image_sources'] as $src) {
            if (($src['supplier'] ?? '') !== 'solardeals' || ($src['status'] ?? '') === 'geimporteerd') continue;
            if ($done + $fail >= $max) { $left++; continue; }
            $data = img_fetch($src['url']); $f = $data ? img_store($data, $id . '-foto-' . (++$nr)) : null;
            if (!$f) { $fail++; $nr--; continue; }
            $got[$id][$src['url']] = $f; $done++;
        }
    }
    if ($got) {
        $cur = wp_read('products.json');
        foreach ($cur as &$x) {
            if (empty($got[$x['id']])) continue;
            $noimg = empty($x['images']);
            foreach ($x['image_sources'] as &$src) {
                if (!isset($got[$x['id']][$src['url']])) continue;
                $x['images'][] = ['file' => $got[$x['id']][$src['url']], 'source' => $src['url'], 'license' => 'Toestemming SolarDeals B.V. (' . $permission . ')', 'added' => date('Y-m-d')];
                $src['status'] = 'geimporteerd'; $src['permission'] = $permission . ' · ' . date('Y-m-d');
            }
            unset($src);
            if ($noimg) $x['cover'] = 0;
        }
        unset($x);
        wp_write('products.json', $cur); products(true);
    }
    flock($lk, LOCK_UN); fclose($lk);
    wp_log('SolarDeals-foto\'s overgenomen: ' . $done . ', mislukt: ' . $fail . ', nog te doen: ' . $left);
    return ['done' => $done, 'fail' => $fail, 'left' => $left];
}

/* Mark heeft toestemming van SolarDeals (16-12-2026): de foto's komen vanzelf binnen, na afloop van een paginabezoek,
   20 per keer en hooguit één keer per minuut, tot alles binnen is. Bij alle Marstek-producten; bestaande foto's blijven staan. */
const WP_SOLARDEALS_IMG_OK = 'Mark, toestemming SolarDeals 16-12-2026';
function solardeals_imgs_kick(): void {
    $done = wp_dir() . '/solardeals_img_done.txt'; if (is_file($done)) return;
    $mk = wp_dir() . '/solardeals_img.try'; if ((int)@filemtime($mk) > time() - 60) return;
    @touch($mk);
    register_shutdown_function(function () use ($done) {
        if (function_exists('litespeed_finish_request')) @litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        $r = solardeals_imgs_import(WP_SOLARDEALS_IMG_OK, true, 20);
        if ($r['left'] === 0 && $r['fail'] === 0) @file_put_contents($done, date('c'));
        elseif ($r['left'] === 0 && $r['fail'] > 0) { $n = (int)@file_get_contents($done . '.fails') + 1; @file_put_contents($done . '.fails', (string)$n); if ($n >= 10) @file_put_contents($done, date('c') . ' (gestopt na herhaald mislukken)'); }
    });
}
