<?php
/* Facturen: een doorlopend factuurnummer per betaalde bestelling en een PDF met btw.
   Het nummer en de verkopersgegevens worden bij de eerste keer vastgelegd in de bestelling,
   zodat een oude factuur niet verandert als je later iets in de instellingen aanpast. */

/* Geeft de bestelling een factuurnummer als die betaald is en er nog geen heeft. true als er iets veranderd is. */
function invoice_assign(array &$o): bool {
    if (!empty($o['invoice']['nr']) || ($o['pay_status'] ?? '') !== 'paid') return false;
    $test = !empty($o['test']);
    $date = !empty($o['paid_at']) ? strtotime((string)$o['paid_at']) : time();
    $year = date('Y', $date);
    $dir = wp_dir(); if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $fp = fopen($dir . '/invoice_seq.lock', 'c'); flock($fp, LOCK_EX);
    $seq = wp_read('invoice_seq.json', []);
    $key = ($test ? 'test-' : '') . $year;
    $n = (int)($seq[$key] ?? 0) + 1; $seq[$key] = $n;
    wp_write('invoice_seq.json', $seq);
    flock($fp, LOCK_UN); fclose($fp);
    $s = settings();
    $o['invoice'] = [
        'nr' => ($test ? 'TEST-' : '') . $year . '-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT),
        'date' => date('Y-m-d', $date),
        'mode' => $o['vat_mode'] ?? $s['vat_mode'],
        'rate' => ($o['vat_mode'] ?? $s['vat_mode']) === 'kor' ? 0 : (float)$s['vat_rate'],
        'seller' => ['name' => 'Wattpack', 'address' => $s['address'], 'postcode_city' => $s['postcode_city'],
            'kvk' => $s['kvk'], 'btw_nr' => $s['btw_nr'], 'email' => $s['email'], 'phone' => $s['phone'], 'iban' => $s['iban']],
    ];
    return true;
}

function invoice_filename(array $o): string { return 'factuur-' . preg_replace('/[^A-Za-z0-9\-]/', '', $o['invoice']['nr'] ?? $o['code']) . '.pdf'; }

/* Bedragen op de factuur: altijd in Nederlandse notatie met twee decimalen. */
function inv_eur(float $x): string { return '€ ' . number_format($x, 2, ',', '.'); }

/* De factuurregels en totalen, uitgerekend uit de bestelling. */
function invoice_lines(array $o): array {
    $inv = $o['invoice']; $kor = $inv['mode'] === 'kor'; $r = $kor ? 0.0 : (float)$inv['rate'];
    $ex = fn(float $incl) => $kor ? $incl : $incl / (1 + $r / 100);
    $L = [];
    foreach ($o['items'] as $i) $L[] = [(int)$i['qty'], (string)$i['name'], $ex((float)$i['price']), $ex((float)$i['price'] * (int)$i['qty'])];
    $en = ($o['lang'] ?? 'nl') === 'en';
    $L[] = [1, !empty($o['pickup']) ? ($en ? 'Collection by appointment' : 'Afhalen op afspraak') : ($en ? 'Delivery to your home' : 'Thuis afleveren'), $ex((float)$o['ship']), $ex((float)$o['ship'])];
    $total = (float)$o['total']; $vat = $kor ? 0.0 : round((float)$o['vat'], 2);
    return [$L, round($total - $vat, 2), $vat, $total, $r, $kor];
}

/* ---------- PDF ---------- */
function inv_w(string $s, float $size): float {
    static $W = null;
    if ($W === null) {
        $a = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
        $W = []; foreach ($a as $i => $w) $W[32 + $i] = $w;
    }
    $t = 0; foreach (str_split($s) as $ch) $t += $W[ord($ch)] ?? 556;
    return $t * $size / 1000;
}
function inv_enc(string $s): string {
    $c = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s); if ($c === false) $c = preg_replace('/[^\x20-\x7E]/', '?', $s);
    return $c;
}
function inv_esc(string $s): string { return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']); }

function invoice_pdf(array $o): string {
    $en = ($o['lang'] ?? 'nl') === 'en'; $inv = $o['invoice']; $S = $inv['seller']; $c = $o['customer'];
    [$L, $ex, $vat, $total, $r, $kor] = invoice_lines($o);
    $T = $en
        ? ['Invoice', 'Invoice number', 'Invoice date', 'Order number', 'Paid on', 'Payment', 'Invoice to', 'Qty', 'Description', 'Unit price excl. VAT', 'Amount excl. VAT', 'Total excl. VAT', 'VAT', 'Total incl. VAT', 'Total', 'Paid', 'No VAT is charged: small business scheme (KOR).', 'Delivery date: the date we deliver or you collect, after agreement.', 'KvK', 'VAT ID', 'Thank you for your order. Questions? Email ']
        : ['Factuur', 'Factuurnummer', 'Factuurdatum', 'Bestelnummer', 'Betaald op', 'Betaling', 'Factuur aan', 'Aantal', 'Omschrijving', 'Prijs per stuk excl. btw', 'Bedrag excl. btw', 'Totaal excl. btw', 'Btw', 'Totaal incl. btw', 'Totaal', 'Betaald', 'Geen btw berekend: kleineondernemersregeling (KOR).', 'Leverdatum: de dag waarop we afleveren of je afhaalt, in overleg.', 'KvK', 'Btw-id', 'Bedankt voor je bestelling. Vragen? Mail naar '];
    if ($kor) { $T[9] = $en ? 'Unit price' : 'Prijs per stuk'; $T[10] = $en ? 'Amount' : 'Bedrag'; }
    $d = fn($x) => date('d-m-Y', strtotime((string)$x));
    $ops = []; $F = ['R' => '/F1', 'B' => '/F2'];
    $txt = function (float $x, float $y, string $s, float $size = 10, string $f = 'R', ?array $rgb = null) use (&$ops, $F) {
        $s = inv_enc($s); $col = $rgb ? sprintf('%.3f %.3f %.3f rg ', ...$rgb) : '0.12 0.14 0.17 rg ';
        $ops[] = sprintf('BT %s%s %.1f Tf %.2f %.2f Td (%s) Tj ET', $col, $F[$f], $size, $x, $y, inv_esc($s));
    };
    $rt = function (float $xr, float $y, string $s, float $size = 10, string $f = 'R', ?array $rgb = null) use ($txt) {
        $txt($xr - inv_w(inv_enc($s), $size) * ($f === 'B' && preg_match('/[A-Za-z]/', $s) ? 1.04 : 1), $y, $s, $size, $f, $rgb);
    };
    $line = function (float $x1, float $y1, float $x2, float $y2, float $w = 0.6) use (&$ops) { $ops[] = sprintf('0.80 0.83 0.86 RG %.2f w %.2f %.2f m %.2f %.2f l S', $w, $x1, $y1, $x2, $y2); };
    $wrap = function (string $s, float $max, float $size) { $out = []; $cur = '';
        foreach (preg_split('/\s+/', trim($s)) as $w) { $try = $cur === '' ? $w : "$cur $w"; if (inv_w(inv_enc($try), $size) > $max && $cur !== '') { $out[] = $cur; $cur = $w; } else $cur = $try; }
        if ($cur !== '') $out[] = $cur; return $out ?: ['']; };
    $teal = [0.06, 0.30, 0.36]; $mut = [0.42, 0.46, 0.50];
    $X0 = 50; $X1 = 545;

    /* kop: band met het logo met Volt erop */
    $ops[] = sprintf('%.3f %.3f %.3f rg 0 742 595 100 re f', ...$teal);
    $logo = @file_get_contents(__DIR__ . '/invoice-logo.jpg'); $lw = 0; $lh = 0;
    if ($logo && ($sz = @getimagesizefromstring($logo))) { $lh = 88; $lw = round($sz[0] / $sz[1] * $lh, 2); $ops[] = sprintf('q %.2f 0 0 %.2f %.2f %.2f cm /Im1 Do Q', $lw, $lh, $X0 - 6, 748); }
    else $txt($X0, 785, 'Wattpack', 18, 'B', [1, 1, 1]);
    $rt($X1, 785, mb_strtoupper($T[0]), 16, 'B', [1, 1, 1]);

    /* verkoper (alleen de naam Wattpack, geen persoonsnaam) */
    $y = 715; $sl = array_filter(['Wattpack', $S['address'], $S['postcode_city'], $T[18] . ' ' . $S['kvk'], (!$kor && $S['btw_nr']) ? $T[19] . ' ' . $S['btw_nr'] : '', $S['email'], $S['phone'], $S['iban'] ? 'IBAN ' . $S['iban'] : '']);
    foreach ($sl as $i => $l) { $rt($X1, $y, $l, 9, $i === 0 ? 'B' : 'R', $i === 0 ? null : $mut); $y -= 12; }

    /* klant */
    $y = 715; $txt($X0, $y, $T[6], 8, 'B', $mut); $y -= 14;
    foreach (array_filter([$c['name'], $c['street'], trim($c['postcode'] . ' ' . $c['city']), $c['email']]) as $i => $l) { $txt($X0, $y, $l, 10, $i === 0 ? 'B' : 'R'); $y -= 13; }

    /* factuurgegevens */
    $y = 610;
    $meta = [[$T[1], $inv['nr']], [$T[2], $d($inv['date'])], [$T[3], $o['code']], [$T[4], $d($o['paid_at'] ?? $inv['date'])]];
    if (!empty($o['pay_method'])) $meta[] = [$T[5], (['ideal' => 'iDEAL', 'bancontact' => 'Bancontact', 'creditcard' => ($en ? 'Credit card' : 'Creditcard'), 'applepay' => 'Apple Pay', 'paypal' => 'PayPal'][$o['pay_method']] ?? ucfirst((string)$o['pay_method'])) . ' (Mollie)'];
    foreach ($meta as [$k, $v]) { $txt($X0, $y, $k, 9, 'R', $mut); $txt($X0 + 105, $y, $v, 9, $k === $T[1] ? 'B' : 'R'); $y -= 13; }

    /* regels */
    $y -= 14; $cQ = $X0; $cD = $X0 + 38; $cU = 445; $cA = $X1;
    $ops[] = sprintf('0.95 0.96 0.97 rg %.2f %.2f %.2f 18 re f', $X0 - 4, $y - 5, $X1 - $X0 + 8);
    $txt($cQ, $y, $T[7], 8, 'B', $mut); $txt($cD, $y, $T[8], 8, 'B', $mut); $rt($cU, $y, $T[9], 8, 'B', $mut); $rt($cA, $y, $T[10], 8, 'B', $mut);
    $y -= 20;
    foreach ($L as [$q, $name, $unit, $amt]) {
        $rows = $wrap($name, $cU - $cD - 95, 10);
        $txt($cQ, $y, (string)$q, 10); $rt($cU, $y, inv_eur($unit), 10); $rt($cA, $y, inv_eur($amt), 10);
        foreach ($rows as $j => $rw) { $txt($cD, $y - $j * 12, $rw, 10); }
        $y -= 12 * count($rows) + 12; $line($X0, $y + 14, $X1, $y + 14, 0.4);
        if ($y < 160) break;
    }

    /* totalen */
    $y -= 8; $lx = 330;
    if ($kor) {
        $txt($lx, $y, $T[14], 11, 'B'); $rt($cA, $y, inv_eur($total), 11, 'B'); $y -= 16;
    } else {
        $txt($lx, $y, $T[11], 10); $rt($cA, $y, inv_eur($ex), 10); $y -= 14;
        $txt($lx, $y, $T[12] . ' ' . rtrim(rtrim(number_format($r, 1, ',', ''), '0'), ',') . '% ' . ($en ? 'on' : 'over') . ' ' . inv_eur($ex), 10); $rt($cA, $y, inv_eur($vat), 10); $y -= 6;
        $line($lx, $y, $X1, $y, 0.8); $y -= 14;
        $txt($lx, $y, $T[13], 11, 'B'); $rt($cA, $y, inv_eur($total), 11, 'B'); $y -= 16;
    }
    $txt($lx, $y, $T[15], 9, 'R', [0.12, 0.55, 0.35]); $rt($cA, $y, inv_eur($total), 9, 'R', [0.12, 0.55, 0.35]); $y -= 30;

    /* voetnoten */
    $notes = [];
    if ($kor) $notes[] = $T[16];
    $notes[] = $T[17];
    $notes[] = $T[20] . $S['email'] . '.';
    foreach ($notes as $n) foreach ($wrap($n, $X1 - $X0, 9) as $rw) { $txt($X0, $y, $rw, 9, 'R', $mut); $y -= 12; }
    $line($X0, 60, $X1, 60, 0.4);
    $txt($X0, 46, 'Wattpack · ' . $T[18] . ' ' . $S['kvk'] . ($kor || !$S['btw_nr'] ? '' : ' · ' . $T[19] . ' ' . $S['btw_nr']) . ' · ' . $S['email'] . ' · wattpack.nl', 8, 'R', $mut);

    $stream = implode("\n", $ops);
    $objs = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>' . ($lw ? ' /XObject << /Im1 8 0 R >>' : '') . ' >> /Contents 6 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
        '<< /Title (' . inv_esc(inv_enc($T[0] . ' ' . $inv['nr'])) . ') /Producer (wattpack) >>',
    ];
    if ($lw) $objs[] = '<< /Type /XObject /Subtype /Image /Width ' . $sz[0] . ' /Height ' . $sz[1] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($logo) . " >>\nstream\n" . $logo . "\nendstream";
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $off = [];
    foreach ($objs as $i => $ob) { $off[] = strlen($pdf); $pdf .= ($i + 1) . " 0 obj\n" . $ob . "\nendobj\n"; }
    $x = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    foreach ($off as $ofs) $pdf .= sprintf("%010d 00000 n \n", $ofs);
    $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R /Info 7 0 R >>\nstartxref\n$x\n%%EOF\n";
    return $pdf;
}

/* /factuur?o=CODE&t=TOKEN: de klant (of jij vanuit beheer) downloadt de factuur. */
function invoice_route(): void {
    $code = (string)($_GET['o'] ?? ''); $tok = (string)($_GET['t'] ?? '');
    $o = order($code);
    if (!$o || !hash_equals((string)($o['token'] ?? ''), $tok) || ($o['pay_status'] ?? '') !== 'paid') { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'Factuur niet gevonden.'; return; }
    if (empty($o['invoice']['nr'])) {
        $fp = fopen(order_file($code) . '.lock', 'c'); flock($fp, LOCK_EX);
        $o = order($code); if (invoice_assign($o)) order_save($o);
        flock($fp, LOCK_UN); fclose($fp);
    }
    header('Content-Type: application/pdf'); header('Content-Disposition: inline; filename="' . invoice_filename($o) . '"');
    header('Cache-Control: private, no-store'); header('X-Content-Type-Options: nosniff'); header('X-Robots-Tag: noindex');
    echo invoice_pdf($o);
}

function invoice_url(array $o): string { return shop_url() . '/factuur?o=' . rawurlencode($o['code']) . '&t=' . rawurlencode((string)$o['token']); }
