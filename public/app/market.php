<?php
/* Marktprijzen: wat andere winkels voor dezelfde producten vragen.
   Per product staat een lijst "comp" (winkel, prijs incl. btw, link). Deze code rekent laagste/gemiddelde/hoogste uit,
   controleert bekende winkelpagina's opnieuw en kan (met een eigen Anthropic API-sleutel) nieuwe winkels zoeken. */
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'market.php') { http_response_code(404); exit; }

const MK_TYPES = ['stekker', 'thuis', 'uitbreiding'];
const MK_MODEL = 'claude-opus-5-5';

/* Winkelnaam als sleutel: "www.Bol.com" en "bol" zijn dezelfde winkel. */
function mk_key(string $shop): string {
    $s = mb_strtolower(trim($shop)); $s = preg_replace('#^https?://#', '', $s); $s = preg_replace('/^www\./', '', $s);
    $s = preg_replace('/\.(nl|com|be|eu|de|shop|store)$/', '', $s); return preg_replace('/[^a-z0-9]/', '', $s);
}
/* Telt een aanbieding mee voor de marktprijs? Sets, uitverkochte en verdwenen aanbiedingen niet. */
function mk_counts(array $c): bool {
    return ($c['price'] ?? null) !== null && empty($c['bundle']) && !in_array($c['stock'] ?? '', ['uitverkocht', 'weg'], true);
}
function mk_stats(array $p): ?array {
    $L = array_values(array_filter($p['comp'] ?? [], 'mk_counts')); if (!$L) return null;
    usort($L, fn($a, $b) => (float)$a['price'] <=> (float)$b['price']);
    $sum = array_sum(array_map(fn($c) => (float)$c['price'], $L));
    $last = max(array_map(fn($c) => (string)($c['checked'] ?? $c['date'] ?? ''), $p['comp']));
    return ['low' => $L[0], 'high' => $L[count($L) - 1], 'avg' => $sum / count($L), 'n' => count($L), 'last' => $last];
}

/* Nieuwe of gewijzigde aanbiedingen in de lijst zetten. Geeft per wijziging een regel tekst terug. */
function mk_merge(array &$p, array $found, string $src): array {
    $log = []; $now = date('Y-m-d H:i'); $comp = $p['comp'] ?? [];
    $idx = []; foreach ($comp as $i => $c) $idx[mk_key((string)$c['shop'])] = $i;
    foreach ($found as $f) {
        $shop = trim((string)($f['shop'] ?? '')); if ($shop === '') continue; $k = mk_key($shop); if ($k === '') continue;
        $price = isset($f['price']) && $f['price'] !== null && $f['price'] !== '' ? round((float)$f['price'], 2) : null;
        if (isset($idx[$k])) {
            $c = &$comp[$idx[$k]];
            if ($price !== null && ($c['price'] === null || abs((float)$c['price'] - $price) > 0.009)) {
                $log[] = $shop . ': ' . ($c['price'] === null ? 'nieuw' : '€ ' . number_format((float)$c['price'], 2, ',', '.')) . ' → € ' . number_format($price, 2, ',', '.');
                $c['prev'] = $c['price']; $c['price'] = $price; $c['date'] = date('Y-m-d');
            }
            foreach (['url', 'via', 'note', 'stock'] as $fk) if (isset($f[$fk]) && $f[$fk] !== '') $c[$fk] = $f[$fk];
            if (array_key_exists('stock', $f) && ($f['stock'] ?? '') === '' ) unset($c['stock']);
            if (!empty($f['bundle'])) $c['bundle'] = true;
            $c['checked'] = $now; $c['src'] = $src; unset($c);
        } elseif ($price !== null) {
            $row = ['shop' => $shop, 'price' => $price, 'url' => (string)($f['url'] ?? ''), 'date' => date('Y-m-d'), 'note' => (string)($f['note'] ?? ''), 'checked' => $now, 'src' => $src];
            foreach (['via', 'stock'] as $fk) if (!empty($f[$fk])) $row[$fk] = $f[$fk];
            $comp[] = $row; $idx[$k] = count($comp) - 1;
            $log[] = $shop . ': nieuw gevonden, € ' . number_format($price, 2, ',', '.');
        }
    }
    $p['comp'] = $comp; return $log;
}

/* ---------- 1. bekende winkelpagina opnieuw bekijken ---------- */
function mk_http(string $url, int $timeout = 15): ?string {
    $pu = parse_url($url); if (($pu['scheme'] ?? '') !== 'https' || empty($pu['host'])) return null;
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_ENCODING => '', CURLOPT_MAXFILESIZE => 6 << 20,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
        CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: nl-NL,nl;q=0.9']]);
    $d = curl_exec($ch); $st = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return ($st === 200 && is_string($d)) ? $d : null;
}
/* Prijs en voorraad uit een productpagina halen: eerst schema.org (JSON-LD), dan meta-tags. */
function mk_parse_price(string $html): ?array {
    $best = null;
    if (preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#si', $html, $m)) {
        foreach ($m[1] as $js) {
            $j = json_decode(html_entity_decode(trim($js), ENT_QUOTES | ENT_HTML5), true); if (!is_array($j)) continue;
            $stack = [$j];
            while ($stack) {
                $n = array_pop($stack); if (!is_array($n)) continue;
                $t = $n['@type'] ?? ''; $t = is_array($t) ? implode(',', $t) : (string)$t;
                if (preg_match('/\b(Aggregate)?Offer\b/', $t)) {
                    $pr = $n['price'] ?? $n['lowPrice'] ?? ($n['priceSpecification']['price'] ?? null);
                    $cur = strtoupper((string)($n['priceCurrency'] ?? ($n['priceSpecification']['priceCurrency'] ?? 'EUR')));
                    if (is_numeric(str_replace(',', '.', (string)$pr)) && $cur === 'EUR') {
                        $av = (string)($n['availability'] ?? '');
                        $best ??= ['price' => (float)str_replace(',', '.', (string)$pr), 'stock' => preg_match('/(OutOfStock|SoldOut|Discontinued)/i', $av) ? 'uitverkocht' : ''];
                    }
                }
                foreach ($n as $v) if (is_array($v)) $stack[] = $v;
            }
        }
    }
    if ($best) return $best;
    foreach (['#<meta[^>]+(?:property|name)=["\'](?:product:price:amount|og:price:amount)["\'][^>]+content=["\']([\d.,]+)#i', '#<meta[^>]+content=["\']([\d.,]+)["\'][^>]+(?:property|name)=["\'](?:product:price:amount|og:price:amount)#i', '#itemprop=["\']price["\'][^>]*content=["\']([\d.,]+)#i', '#content=["\']([\d.,]+)["\'][^>]*itemprop=["\']price["\']#i'] as $re)
        if (preg_match($re, $html, $mm)) { $v = $mm[1]; if (preg_match('/,\d{1,2}$/', $v)) $v = str_replace(['.', ','], ['', '.'], $v); else $v = str_replace(',', '', $v); if (is_numeric($v) && (float)$v > 0) return ['price' => (float)$v, 'stock' => '']; }
    return null;
}
/* Alle winkels met een eigen productlink opnieuw bekijken. Links via een vergelijker of marktplaats slaan we over. */
function mk_recheck(array &$p): array {
    $log = []; $fail = []; $found = [];
    foreach ($p['comp'] ?? [] as $i => $c) {
        if (empty($c['url']) || !empty($c['via']) || !empty($c['bundle'])) continue;
        $html = mk_http((string)$c['url']); $r = $html ? mk_parse_price($html) : null;
        if (!$r) { $fail[] = $c['shop']; $p['comp'][$i]['check_fail'] = date('Y-m-d H:i'); continue; }
        unset($p['comp'][$i]['check_fail']);
        $old = (float)($c['price'] ?? 0);
        if ($old > 0 && ($r['price'] < $old * 0.4 || $r['price'] > $old * 2.5)) { $fail[] = $c['shop'] . ' (prijs € ' . number_format($r['price'], 2, ',', '.') . ' lijkt niet te kloppen, niet overgenomen)'; continue; }
        $found[] = ['shop' => $c['shop'], 'price' => $r['price'], 'stock' => $r['stock']];
    }
    $log = mk_merge($p, $found, 'pagina');
    return [$log, $fail];
}

/* ---------- 2. nieuwe winkels zoeken met Claude (web search) ---------- */
function mk_ai_key(): string { return trim((string)(settings()['anthropic_key'] ?? '')); }
function mk_ai_search(array $p, string $key): array {
    $known = implode(', ', array_map(fn($c) => $c['shop'], $p['comp'] ?? []));
    $prompt = "Zoek de huidige verkoopprijzen in Nederlandse webwinkels voor dit product:\n\n"
        . p_name($p) . (!empty($p['cap_kwh']) ? ' (' . $p['cap_kwh'] . ' kWh)' : '') . "\nType: " . $p['type'] . "\n"
        . ($known ? "Al bekende winkels (zoek ook hun actuele prijs): $known\n" : '')
        . "\nRegels:\n- Alleen winkels die aan Nederlandse klanten verkopen, prijs in euro inclusief btw.\n- Precies dit model en deze uitvoering. Geen sets of bundels met extra batterijen, geen tweedehands, geen andere capaciteit.\n- Neem alleen een prijs op die je op de pagina zelf ziet, met de directe link naar de productpagina.\n- Geef bij uitverkocht stock \"uitverkocht\", anders \"\".\n- Hoogstens 8 winkels. Vind je niets betrouwbaars, geef dan een lege lijst.\n\n"
        . 'Antwoord als laatste met alleen dit JSON-blok: {"offers":[{"shop":"winkelnaam.nl","price":999.00,"url":"https://...","stock":""}]}';
    $body = ['model' => MK_MODEL, 'max_tokens' => 16000, 'output_config' => ['effort' => 'low'], 'fallbacks' => 'default',
        'tools' => [['type' => 'web_search_20260318', 'name' => 'web_search', 'max_uses' => 5, 'user_location' => ['type' => 'approximate', 'country' => 'NL']]],
        'messages' => [['role' => 'user', 'content' => $prompt]]];
    $searches = 0; $tokIn = 0; $tokOut = 0;
    for ($turn = 0; $turn < 3; $turn++) {
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 100, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['content-type: application/json', 'x-api-key: ' . $key, 'anthropic-version: 2023-06-01', 'anthropic-beta: server-side-fallback-2026-07-01'],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        $raw = curl_exec($ch); $st = curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
        $r = is_string($raw) ? json_decode($raw, true) : null;
        if ($st !== 200 || !is_array($r)) {
            $msg = $r['error']['message'] ?? ($err ?: 'HTTP ' . $st);
            if ($st === 401) $msg = 'de API-sleutel klopt niet'; elseif ($st === 429) $msg = 'te veel verzoeken of tegoed op, probeer het later'; elseif ($st === 402 || stripos((string)$msg, 'credit') !== false) $msg = 'geen tegoed meer op het Anthropic-account';
            return ['error' => 'Zoeken lukte niet: ' . $msg];
        }
        $tokIn += (int)($r['usage']['input_tokens'] ?? 0); $tokOut += (int)($r['usage']['output_tokens'] ?? 0); $searches += (int)($r['usage']['server_tool_use']['web_search_requests'] ?? 0);
        if (($r['stop_reason'] ?? '') === 'refusal') return ['error' => 'Zoeken geweigerd door het model.'];
        if (($r['stop_reason'] ?? '') === 'pause_turn') { $body['messages'][] = ['role' => 'assistant', 'content' => $r['content']]; continue; }
        $text = ''; foreach ($r['content'] ?? [] as $b) if (($b['type'] ?? '') === 'text') $text .= $b['text'];
        $cost = $tokIn / 1e6 * 4 + $tokOut / 1e6 * 20 + $searches * 0.01;
        if (!preg_match('/\{\s*"offers"\s*:\s*\[.*\]\s*\}/s', $text, $m)) return ['offers' => [], 'cost' => $cost, 'searches' => $searches];
        $j = json_decode($m[0], true); $out = [];
        foreach ((array)($j['offers'] ?? []) as $o) {
            $url = (string)($o['url'] ?? ''); $pr = $o['price'] ?? null;
            if (!is_numeric($pr) || (float)$pr <= 0 || !preg_match('#^https://#', $url) || trim((string)($o['shop'] ?? '')) === '') continue;
            $out[] = ['shop' => mb_substr(trim((string)$o['shop']), 0, 60), 'price' => (float)$pr, 'url' => $url, 'stock' => ($o['stock'] ?? '') === 'uitverkocht' ? 'uitverkocht' : ''];
        }
        return ['offers' => $out, 'cost' => $cost, 'searches' => $searches];
    }
    return ['error' => 'Zoeken duurde te lang.'];
}

/* Eén product bijwerken: eerst de bekende pagina's, daarna (als er een sleutel is) zoeken naar nieuwe winkels. */
function mk_update_one(string $id, bool $ai): array {
    $P = products(true); if (!isset($P[$id])) return ['error' => 'onbekend product'];
    $p = $P[$id]; $before = mk_stats($p);
    [$log, $fail] = mk_recheck($p); $cost = 0.0; $aiErr = '';
    if ($ai && ($key = mk_ai_key()) !== '') {
        $r = mk_ai_search($p, $key);
        if (isset($r['error'])) $aiErr = $r['error'];
        else {
            $cost = $r['cost'];
            /* Prijzen die ver van de rest liggen zijn vaak een ander model of een set: niet overnemen. */
            $ref = $before['avg'] ?? (base_price($p) ?? null);
            $ok = array_filter($r['offers'], fn($o) => !$ref || ($o['price'] > $ref * 0.5 && $o['price'] < $ref * 1.8));
            foreach (array_diff_key($r['offers'], $ok) as $o) $fail[] = $o['shop'] . ' (€ ' . number_format($o['price'], 2, ',', '.') . ' wijkt te veel af, niet overgenomen)';
            $log = array_merge($log, mk_merge($p, array_values($ok), 'zoeken'));
        }
    }
    /* Opnieuw inlezen vlak voor opslaan, zodat een tegelijk opgeslagen productwijziging niet verloren gaat. */
    $P = products(true); if (isset($P[$id])) { $P[$id]['comp'] = $p['comp']; $P[$id]['mk_checked'] = date('Y-m-d H:i'); products_save($P); }
    $after = mk_stats($p);
    return ['id' => $id, 'name' => p_name($p), 'changes' => $log, 'failed' => $fail, 'ai_error' => $aiErr, 'cost' => round($cost, 3),
        'low' => $after['low']['price'] ?? null, 'avg' => $after['avg'] ?? null, 'high' => $after['high']['price'] ?? null];
}
function mk_log_read(): array { return wp_read('market_log.json'); }
function mk_log_write(array $run): void { $L = mk_log_read(); array_unshift($L, $run); wp_write('market_log.json', array_slice($L, 0, 20)); }
