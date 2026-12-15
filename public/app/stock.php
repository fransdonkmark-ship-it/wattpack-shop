<?php
/* Dagelijkse voorraadcheck bij de leveranciers.
   Apex is een Shopify-winkel: /products/<handle>.js geeft per variant "available" (op voorraad ja/nee).
   Natec toont voorraad alleen in het klantportaal; die producten worden (nog) niet gecontroleerd.
   Regels:
   - Staat een product bij jou op voorraad, heeft het alleen Apex als leverancier en is het daar uitverkocht,
     dan zetten we het automatisch op "niet op voorraad" (en onthouden dat de check dat deed).
   - Is het later weer leverbaar bij Apex en had de check het uitgezet, dan zetten we het weer aan.
   - Heeft een product ook Natec als leverancier, dan veranderen we niets, maar melden we het wel. */

function apex_available(array $offer): ?bool {
    $h = (string)($offer['ref'] ?? '');
    if ($h === '' && preg_match('#/products/([a-z0-9\-]+)#i', (string)($offer['url'] ?? ''), $m)) $h = $m[1];
    if (!preg_match('/^[a-z0-9\-]+$/i', $h)) return null;
    $ch = curl_init('https://apexpowersupplies.com/products/' . $h . '.js');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
        CURLOPT_HTTPHEADER => ['Accept: application/json'], CURLOPT_USERAGENT => 'Wattpack-voorraadcheck/1.0']);
    for ($try = 0; ; $try++) {   // Shopify remt bij te veel verzoeken (429): even wachten en opnieuw
        $r = curl_exec($ch); $st = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (($st !== 429 && $st < 500) || $try >= 3) break;
        sleep(10 * ($try + 1));
    }
    curl_close($ch);
    if ($st === 404) return false;                 // product bestaat niet meer: niet leverbaar
    if ($st !== 200 || !$r) return null;
    $j = json_decode((string)$r, true); if (!is_array($j)) return null;
    $sku = strtolower(trim((string)($offer['sku'] ?? '')));
    if ($sku !== '') foreach ($j['variants'] ?? [] as $v) if (strtolower(trim((string)($v['sku'] ?? ''))) === $sku) return !empty($v['available']);
    return !empty($j['available']);
}

function stock_check(?callable $fetch = null): array {
    $fetch ??= 'apex_available';
    $P = products(true); $now = date('c');
    $rep = ['at' => $now, 'checked' => 0, 'off' => [], 'on' => [], 'mixed' => [], 'errors' => []];
    foreach ($P as $id => &$p) {
        if (is_pkg($p) || empty($p['offers'])) continue;
        $sup = array_unique(array_column($p['offers'], 'supplier'));
        $apex = []; foreach ($p['offers'] as $k => &$o) {
            if (($o['supplier'] ?? '') !== 'apex') continue;
            $a = $fetch($o); if ($fetch === 'apex_available') usleep(1200000); $rep['checked']++;
            if ($a === null) { $rep['errors'][] = p_name($p); continue; }
            $o['stock'] = $a; $o['stock_at'] = $now; $apex[] = $a;
        } unset($o);
        if (!$apex) continue;
        $anyIn = in_array(true, $apex, true); $onlyApex = $sup === ['apex'];
        if ($onlyApex && !$anyIn && in_stock($p) && !empty($p['visible'])) { $p['in_stock'] = false; $p['stock_auto_off'] = $now; $rep['off'][] = p_name($p); }
        elseif ($anyIn && !in_stock($p) && !empty($p['stock_auto_off'])) { $p['in_stock'] = true; unset($p['stock_auto_off']); $rep['on'][] = p_name($p); }
        elseif (!$onlyApex && !$anyIn && in_stock($p) && !empty($p['visible'])) { if (empty($p['apex_out'])) { $p['apex_out'] = $now; $rep['mixed'][] = p_name($p); } }   // één keer melden
        if ($anyIn) unset($p['apex_out']);
    } unset($p);
    products_save($P);
    wp_write('stock_report.json', $rep);
    wp_log('voorraadcheck: ' . $rep['checked'] . ' gecontroleerd, ' . count($rep['off']) . ' uit, ' . count($rep['on']) . ' weer aan, ' . count($rep['errors']) . ' fouten');
    if ($rep['off'] || $rep['on'] || $rep['mixed']) {
        $s = settings(); $to = $s['admin_email'] ?: $s['email']; $t = "Voorraadcheck Wattpack " . date('d-m-Y H:i') . "\n\n";
        if ($rep['off']) $t .= "Uitverkocht bij Apex, in de winkel op 'niet op voorraad' gezet:\n- " . implode("\n- ", $rep['off']) . "\n\n";
        if ($rep['on']) $t .= "Weer leverbaar bij Apex, weer op voorraad gezet:\n- " . implode("\n- ", $rep['on']) . "\n\n";
        if ($rep['mixed']) $t .= "Uitverkocht bij Apex, maar ook te koop via Natec (niets veranderd, controleer Natec):\n- " . implode("\n- ", $rep['mixed']) . "\n\n";
        $t .= "Bekijk en wijzig dit in beheer onder Producten.\n";
        send_mail($to, 'Voorraadcheck: ' . (count($rep['off']) + count($rep['on']) + count($rep['mixed'])) . ' wijziging(en)', $t);
    }
    return $rep;
}
