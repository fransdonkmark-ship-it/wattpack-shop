<?php
/* Productreviews van echte klanten.
   - Alleen wie het product bij Wattpack kocht en betaalde kan een review schrijven, via een persoonlijke link per bestelling.
   - Elke review wacht op goedkeuring in beheer. Goedkeuren is controleren, niet selecteren: ook negatieve reviews worden geplaatst.
   - Alleen goedgekeurde reviews van echte (geen test)bestellingen staan op de site en in de gestructureerde gegevens voor Google.
   - Er staan geen voorbeeld- of verzonnen reviews in deze code of in de seed-bestanden. Zonder echte reviews toont de site niets. */
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'reviews.php') { http_response_code(404); exit; }

const RV_CLOSED = ['retour', 'geannuleerd', 'niet_betaald'];

function reviews(): array { return wp_read('reviews.json', []); }
function reviews_save(array $r): void { wp_write('reviews.json', array_values($r)); }

/* Sleutel voor de reviewlink: afgeleid van het geheime ordertoken, zodat de link niet ook de factuur opent. */
function review_key(array $o): string { return substr(hash_hmac('sha256', 'review|' . $o['code'], (string)($o['token'] ?? '')), 0, 24); }
function review_link(array $o): string { return shop_url() . '/' . (($o['lang'] ?? 'nl') === 'en' ? 'en' : 'nl') . '/review?o=' . rawurlencode($o['code']) . '&k=' . review_key($o); }
function review_order_ok(array $o): bool { return ($o['pay_status'] ?? '') === 'paid' && !in_array($o['status'] ?? '', RV_CLOSED, true) && !empty($o['token']); }

/* Producten uit de bestelling waarover een review kan (ieder product één keer). */
function review_items(array $o): array {
    $out = [];
    foreach ($o['items'] ?? [] as $it) { $id = (string)($it['id'] ?? ''); if ($id === '' || isset($out[$id])) continue; $out[$id] = ['id' => $id, 'name' => (string)($it['name'] ?? $id), 'p' => product($id)]; }
    return $out;
}
function review_find(array $R, string $code, string $pid): ?int { foreach ($R as $i => $r) if ($r['order'] === $code && $r['pid'] === $pid) return $i; return null; }

/* Goedgekeurde reviews van een product, nieuwste eerst. Testreviews alleen voor wie in testmodus kijkt, en nooit voor Google. */
function product_reviews(string $pid, bool $withTest = false): array {
    $out = array_filter(reviews(), fn($r) => $r['pid'] === $pid && $r['status'] === 'approved' && ($withTest || empty($r['test'])));
    usort($out, fn($a, $b) => strcmp($b['created'], $a['created']));
    return array_values($out);
}
function review_summary(array $list): ?array {
    if (!$list) return null;
    $sum = 0; foreach ($list as $r) $sum += (int)$r['rating'];
    return ['avg' => round($sum / count($list), 1), 'count' => count($list)];
}
function rv_stars(float $v, string $cls = ''): string {
    return '<span class="rvstars' . ($cls ? ' ' . $cls : '') . '" style="--rv:' . round($v / 5 * 100) . '%" aria-hidden="true">★★★★★</span>';
}
function rv_num(float $v): string { return lang() === 'en' ? number_format($v, 1, '.', '') : number_format($v, 1, ',', ''); }

/* Kleine regel bovenaan de productpagina, alleen als er echte reviews zijn. */
function review_line(array $p): string {
    $S = review_summary(product_reviews($p['id'], tester())); if (!$S) return '';
    return '<a class="rvline" href="#reviews">' . rv_stars($S['avg']) . ' <b>' . rv_num($S['avg']) . '</b> <span>' . h(t($S['count'] === 1 ? 'rv_n1' : 'rv_n', $S['count'])) . '</span></a>';
}

/* Blok met reviews onderaan de productpagina. Zonder goedgekeurde reviews: niets. */
function review_section(array $p): string {
    $L = product_reviews($p['id'], tester()); $S = review_summary($L); if (!$S) return '';
    $dist = array_fill(1, 5, 0); foreach ($L as $r) $dist[(int)$r['rating']]++;
    $o = '<section class="band light rv-band" id="reviews"><div class="wrap rv-grid"><div class="rv-sum"><h2 class="h2">' . h(t('rv_h')) . '</h2>'
        . '<p class="rv-big">' . rv_stars($S['avg']) . ' <b>' . rv_num($S['avg']) . '</b> ' . h(t('rv_of5')) . '</p><p class="muted">' . h(t($S['count'] === 1 ? 'rv_n1' : 'rv_n', $S['count'])) . '</p><ul class="rv-dist">';
    for ($i = 5; $i >= 1; $i--) $o .= '<li><span>' . $i . ' ★</span><i style="--f:' . round($dist[$i] / $S['count'] * 100) . '%"></i><span>' . $dist[$i] . '</span></li>';
    $o .= '</ul><p class="small muted rv-how">' . h(t('rv_how')) . '</p></div><div class="rv-list">';
    foreach (array_slice($L, 0, 30) as $r) {
        $o .= '<article class="rv-item"' . (($r['lang'] ?? 'nl') !== lang() ? ' lang="' . h($r['lang'] ?? 'nl') . '"' : '') . '><header>' . rv_stars((float)$r['rating']) . '<span class="sr">' . (int)$r['rating'] . ' / 5</span>'
            . ($r['title'] !== '' ? ' <b>' . h($r['title']) . '</b>' : '') . '</header>'
            . '<p>' . nl2br(h($r['text'])) . '</p>'
            . '<footer class="small muted">' . h($r['name']) . ' · ' . date('j-n-Y', strtotime($r['created'])) . ' · <span class="rv-ver">✓ ' . h(t('rv_verified')) . '</span>' . (!empty($r['test']) ? ' · <b>TEST</b>' : '') . '</footer>'
            . (!empty($r['reply']) ? '<div class="rv-reply"><b>' . h(t('rv_reply')) . '</b><p>' . nl2br(h($r['reply'])) . '</p></div>' : '')
            . '</article>';
    }
    return $o . '</div></div></section>';
}

/* Gestructureerde gegevens: alleen met minstens één goedgekeurde review van een echte bestelling. */
function review_schema(array $p): array {
    $L = product_reviews($p['id']); $S = review_summary($L); if (!$S) return [];
    $out = ['aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => $S['avg'], 'reviewCount' => $S['count'], 'bestRating' => 5, 'worstRating' => 1], 'review' => []];
    foreach (array_slice($L, 0, 10) as $r) {
        $x = ['@type' => 'Review', 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)$r['rating'], 'bestRating' => 5, 'worstRating' => 1],
            'author' => ['@type' => 'Person', 'name' => $r['name']], 'datePublished' => substr($r['created'], 0, 10), 'reviewBody' => $r['text']];
        if ($r['title'] !== '') $x['name'] = $r['title'];
        $out['review'][] = $x;
    }
    return $out;
}

/* ---------- reviewpagina voor de klant: /nl/review?o=WP-…&k=… ---------- */
function review_route(): void {
    header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
    $code = (string)($_GET['o'] ?? $_POST['o'] ?? ''); $key = (string)($_GET['k'] ?? $_POST['k'] ?? '');
    $o = order($code);
    $valid = $o && $key !== '' && hash_equals(review_key($o), $key);
    page_head(t('rv_form_h') . ' · wattpack', '', 'p-review');
    echo '<section class="band light"><div class="wrap narrow">';
    if (!$valid) { echo '<h1>' . h(t('rv_bad_h')) . '</h1><p>' . h(t('rv_bad_p')) . '</p></div></section>'; page_foot(); return; }
    if (!review_order_ok($o)) { echo '<h1>' . h(t('rv_form_h')) . '</h1><p>' . h(t('rv_closed')) . '</p></div></section>'; page_foot(); return; }
    $items = review_items($o); $msg = ''; $err = []; $old = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $pid = (string)($_POST['pid'] ?? ''); $old = $_POST;
        if (!csrf_ok()) $err['form'] = t('rv_e_sess');
        elseif (($_POST['website'] ?? '') !== '') $err['form'] = t('rv_e_sess');
        elseif (!isset($items[$pid])) $err['form'] = t('rv_bad_p');
        elseif (!rate('rv:' . ip(), 12, 3600)) $err['form'] = t('rv_e_rate');
        else {
            $rating = (int)($_POST['rating'] ?? 0);
            $title = trim(preg_replace('/\s+/u', ' ', (string)($_POST['title'] ?? '')));
            $text = trim(str_replace("\r", '', (string)($_POST['text'] ?? '')));
            $name = trim(preg_replace('/\s+/u', ' ', (string)($_POST['name'] ?? '')));
            if ($rating < 1 || $rating > 5) $err['rating'] = t('rv_e_rating');
            if (mb_strlen($text) < 10) $err['text'] = t('rv_e_text');
            if ($name === '') $err['name'] = t('rv_e_name');
            if (empty($_POST['ok'])) $err['ok'] = t('rv_e_ok');
            if (!$err) {
                $fp = fopen(wp_dir() . '/reviews.lock', 'c'); flock($fp, LOCK_EX);
                $R = reviews(); $i = review_find($R, $o['code'], $pid);
                if ($i !== null && $R[$i]['status'] !== 'pending') { $err['form'] = t('rv_done_already'); }
                else {
                    $row = ['id' => $i !== null ? $R[$i]['id'] : 'rv-' . bin2hex(random_bytes(6)), 'pid' => $pid, 'order' => $o['code'], 'lang' => lang(), 'rating' => $rating,
                        'title' => mb_substr($title, 0, 90), 'text' => mb_substr($text, 0, 2000), 'name' => mb_substr($name, 0, 40), 'status' => 'pending',
                        'created' => date('c'), 'test' => !empty($o['test']), 'ip_hash' => substr(hash('sha256', ip()), 0, 16)];
                    if ($i !== null) $R[$i] = $row; else $R[] = $row;
                    reviews_save($R);
                    $msg = t('rv_thanks');
                    wp_log('review ' . $row['id'] . ' voor ' . $pid . ' (' . $o['code'] . '), ' . $rating . ' sterren');
                    $pn = $items[$pid]['p'] ? p_name($items[$pid]['p']) : $items[$pid]['name'];
                    send_mail(settings()['admin_email'], 'Nieuwe review (' . $rating . '★) voor ' . $pn . (!empty($o['test']) ? ' [test]' : ''),
                        "Er is een nieuwe productreview binnen van bestelling {$o['code']}.\n\n" . str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) . ($title !== '' ? "  $title" : '') . "\n$text\n— $name\n\nKeur hem goed in beheer onder Verkoop > Reviews. Plaats ook negatieve reviews; weiger alleen als de review niet over het product gaat, beledigend is of persoonsgegevens bevat.");
                    $old = [];
                }
                flock($fp, LOCK_UN); fclose($fp);
            }
        }
    }
    $R = reviews(); $en = lang() === 'en';
    $first = trim(explode(' ', trim((string)($o['customer']['name'] ?? '')))[0] ?? '');
    $city = trim((string)($o['customer']['city'] ?? ''));
    $defName = $first !== '' ? $first . ($city !== '' ? ' ' . t('rv_from') . ' ' . mb_convert_case(mb_strtolower($city), MB_CASE_TITLE) : '') : '';
    echo '<h1>' . h(t('rv_form_h')) . '</h1><p class="lead">' . h(t('rv_form_p')) . '</p>';
    if ($msg) echo '<p class="note note-ok" role="status">' . h($msg) . '</p>';
    if (!empty($err['form'])) echo '<p class="note note-err" role="alert">' . h($err['form']) . '</p>';
    foreach ($items as $pid => $it) {
        $p = $it['p']; $nm = $p ? p_name($p) : $it['name'];
        $i = review_find($R, $o['code'], $pid); $have = $i !== null ? $R[$i] : null;
        echo '<div class="rvform" id="rv-' . h($pid) . '"><div class="rvf-head">' . ($p ? product_img($p, 'rvf-img', 160) : '') . '<h2 class="h3">' . h($nm) . '</h2></div>';
        if ($have && $have['status'] !== 'pending') { echo '<p class="muted">' . h(t('rv_done_already')) . '</p></div>'; continue; }
        $mine = ($old['pid'] ?? '') === $pid; $v = fn($k, $d = '') => $mine ? (string)($old[$k] ?? $d) : ($have[$k] ?? $d);
        if ($have && !$mine) echo '<p class="small muted">' . h(t('rv_pending')) . '</p>';
        $e = fn($k) => $mine && !empty($err[$k]) ? '<span class="rv-err" role="alert">' . h($err[$k]) . '</span>' : '';
        echo '<form method="post" action="' . h(u('review')) . '#rv-' . h($pid) . '"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="o" value="' . h($o['code']) . '"><input type="hidden" name="k" value="' . h($key) . '"><input type="hidden" name="pid" value="' . h($pid) . '">'
            . '<input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">'
            . '<fieldset class="rv-pick"><legend>' . h(t('rv_rating')) . '</legend><div class="rv-stars-in">';
        for ($s = 5; $s >= 1; $s--) echo '<input type="radio" id="r' . $s . '-' . h($pid) . '" name="rating" value="' . $s . '"' . ((int)$v('rating', 0) === $s ? ' checked' : '') . ' required><label for="r' . $s . '-' . h($pid) . '" title="' . $s . '/5"><span class="sr">' . h(t('rv_stars_n', $s)) . '</span>★</label>';
        echo '</div>' . $e('rating') . '</fieldset>'
            . '<label>' . h(t('rv_title')) . ' <small class="muted">(' . h(t('rv_optional')) . ')</small><input type="text" name="title" maxlength="90" value="' . h($v('title')) . '"></label>'
            . '<label>' . h(t('rv_text')) . '<textarea name="text" rows="5" maxlength="2000" required minlength="10" placeholder="' . h(t('rv_text_ph')) . '">' . h($v('text')) . '</textarea>' . $e('text') . '</label>'
            . '<label>' . h(t('rv_name')) . '<input type="text" name="name" maxlength="40" required value="' . h($v('name', $defName)) . '"><small class="muted">' . h(t('rv_name_note')) . '</small>' . $e('name') . '</label>'
            . '<label class="ck"><input type="checkbox" name="ok" value="1" required' . ($mine && !empty($old['ok']) ? ' checked' : '') . '> ' . h(t('rv_ok')) . '</label>' . $e('ok')
            . '<p><button class="btn btn-amber" type="submit">' . h($have ? t('rv_update') : t('rv_send')) . '</button></p></form></div>';
    }
    echo '<p class="small muted">' . h(t('rv_how')) . '</p></div></section>';
    page_foot();
}

/* ---------- uitnodiging per mail, als de bestelling op 'Geleverd' komt (of met de knop in beheer) ---------- */
function review_invite(array &$o): bool {
    if (!review_order_ok($o) || empty($o['customer']['email'])) return false;
    $en = ($o['lang'] ?? 'nl') === 'en'; $s = settings();
    $names = array_map(fn($it) => '- ' . ($it['p'] ? p_name($it['p']) : $it['name']), review_items($o));
    $first = trim(explode(' ', trim((string)($o['customer']['name'] ?? '')))[0] ?? '');
    $txt = ($en ? "Hi" . ($first ? " $first" : '') . ",\n\nYour order {$o['code']} has been delivered. How do you like it? Other buyers would love to know.\nWrite a short review of:\n\n" . implode("\n", $names) . "\n\nGive your rating here (takes a minute):\n" . review_link($o) . "\n\nWe publish every genuine review, positive or negative. Only customers who bought the product from us can write one.\n"
                : "Hoi" . ($first ? " $first" : '') . ",\n\nJe bestelling {$o['code']} is geleverd. Hoe bevalt het? Andere kopers horen het graag.\nSchrijf een korte review over:\n\n" . implode("\n", $names) . "\n\nGeef hier je beoordeling (kost een minuut):\n" . review_link($o) . "\n\nWe plaatsen elke echte review, positief of negatief. Alleen klanten die het product bij ons kochten kunnen er een schrijven.\n")
        . "\nWattpack\n{$s['email']}";
    $ok = send_mail($o['customer']['email'], $en ? 'How do you like your ' . ($names ? 'purchase' : 'order') . '? Write a review' : 'Hoe bevalt je aankoop? Schrijf een review', $txt);
    if ($ok) { $o['review_invite'] = date('c'); $o['log'][] = date('c') . ' reviewuitnodiging gemaild'; }
    return $ok;
}
