<?php
/* WebwinkelKeur: na een betaalde bestelling een reviewuitnodiging laten versturen, en de echte score tonen.
   De API-sleutel staat alleen in de instellingen op de server (nooit in code of JavaScript).
   Documentatie: https://docs.webwinkelkeur.nl/api/invitations/add en /api/ratings/retrieve_summary */
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'wwk.php') { http_response_code(404); exit; }

const WWK_API = 'https://dashboard.webwinkelkeur.nl/api/1.0/';

function wwk_ready(): bool { $s = settings(); return !empty($s['wwk_on']) && (string)$s['wwk_id'] !== '' && (string)$s['wwk_key'] !== ''; }

function wwk_call(string $method, string $endpoint, ?array $body = null): array {
    $s = settings();
    $ch = curl_init(WWK_API . $endpoint . '?' . http_build_query(['id' => $s['wwk_id'], 'code' => $s['wwk_key']]));
    $opt = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => ['Accept: application/json']];
    if ($body !== null) { $opt[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $opt[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json'; }
    curl_setopt_array($ch, $opt);
    $raw = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
    if ($raw === false) return ['status' => 'error', 'message' => 'Geen verbinding: ' . $err];
    $j = json_decode((string)$raw, true);
    return is_array($j) ? $j : ['status' => 'error', 'message' => 'Onverwacht antwoord van WebwinkelKeur'];
}

/* Uitnodiging voor een review, alleen voor echte (geen test)bestellingen en maar één keer per bestelling.
   De uitnodiging gaat pas na 'wwk_delay' dagen, zodat de klant de batterij eerst heeft ontvangen. */
function wwk_invite(array &$o): void {
    if (!wwk_ready() || !empty($o['test']) || !empty($o['wwk_invite']['ok'])) return;
    $c = $o['customer'] ?? []; if (empty($c['email'])) return;
    $prods = [];
    foreach ($o['items'] ?? [] as $it) $prods[] = ['id' => (string)$it['id'], 'name' => (string)$it['name'], 'url' => shop_url() . '/nl/product/' . rawurlencode((string)$it['id']), 'price' => (float)$it['price']];
    $r = wwk_call('POST', 'invitations.json', [
        'email' => $c['email'], 'order' => $o['code'], 'language' => ($o['lang'] ?? 'nl') === 'en' ? 'en' : 'nl',
        'delay' => max(0, (int)(settings()['wwk_delay'] ?? 10)), 'customer_name' => $c['name'] ?? '', 'phone_numbers' => !empty($c['phone']) ? [$c['phone']] : [],
        'order_total' => round((float)$o['total'], 2), 'order_data' => ['products' => $prods], 'client' => 'wattpack', 'plugin_version' => '1.0']);
    $ok = ($r['status'] ?? '') === 'success';
    $o['wwk_invite'] = ['at' => date('c'), 'ok' => $ok, 'msg' => mb_substr((string)($r['message'] ?? ''), 0, 200)];
    wp_log('WebwinkelKeur-uitnodiging ' . $o['code'] . ': ' . ($ok ? 'ingepland' : 'mislukt: ' . $o['wwk_invite']['msg']));
}

/* Gemiddelde en aantal reviews, zes uur bewaard zodat de site niet bij elke pagina WebwinkelKeur vraagt. */
function wwk_summary(bool $fresh = false): ?array {
    if (!wwk_ready()) return null;
    $f = wp_dir() . '/wwk_summary.json'; $c = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    if (!$fresh && is_array($c) && ($c['t'] ?? 0) > time() - 6 * 3600) return $c['d'] ?? null;
    $r = wwk_call('GET', 'ratings_summary.json');
    $d = ($r['status'] ?? '') === 'success' ? ($r['data'] ?? null) : null;
    if ($d === null && is_array($c)) $d = $c['d'] ?? null;   // bij een storing de vorige score houden
    @file_put_contents($f, json_encode(['t' => time(), 'd' => $d]), LOCK_EX);
    return $d;
}
/* Score voor de badge: alleen reviews die via WebwinkelKeur zijn verzameld. */
function wwk_badge(): string {
    $d = wwk_summary(); if (!$d || (int)($d['own_amount'] ?? 0) < 1) return '';
    $avg = (float)($d['own_rating_average'] ?? 0); $n = (int)$d['own_amount']; $url = (string)(settings()['review_url'] ?? '');
    $txt = '<b>' . number_format($avg, 1, ',', '') . '</b> ' . h(t('rev_line', $n, 'WebwinkelKeur'));
    return $url !== '' ? '<a class="revbadge" href="' . h($url) . '" target="_blank" rel="noopener">' . $txt . ' ↗</a>' : '<span class="revbadge">' . $txt . '</span>';
}
