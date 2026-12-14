<?php
/* Modelformulier voor herroeping (wettelijk verplicht, Bijlage I-B bij Boek 6 BW) als PDF om te downloaden en in te vullen. */
require_once __DIR__ . '/invoice.php';

function modelform_lines(bool $en): array {
    $s = settings();
    $to = 'Wattpack' . ($s['address'] ? ', ' . $s['address'] . ', ' . $s['postcode_city'] : '') . ', ' . $s['email'];
    return $en ? [
        'title' => 'Model withdrawal form',
        'sub' => '(only fill in and return this form if you want to withdraw from the contract)',
        'to' => 'To: ' . $to,
        'body' => 'I/We (*) hereby give notice that I/We (*) withdraw from my/our (*) contract of sale of the following goods:',
        'fields' => ['Product(s)', 'Ordered on (*) / received on (*)', 'Order number', 'Name of consumer(s)', 'Address of consumer(s)', 'Signature of consumer(s) (only if this form is notified on paper)', 'Date'],
        'note' => '(*) Delete as appropriate.',
        'tip' => 'You can also withdraw online at wattpack.nl/en/herroeping, or send this form by email to ' . $s['email'] . '.',
    ] : [
        'title' => 'Modelformulier voor herroeping',
        'sub' => '(dit formulier alleen invullen en terugzenden als u de overeenkomst wilt herroepen)',
        'to' => 'Aan: ' . $to,
        'body' => 'Ik/Wij (*) deel/delen (*) u hierbij mede dat ik/wij (*) onze overeenkomst betreffende de verkoop van de volgende producten herroep/herroepen (*):',
        'fields' => ['Product(en)', 'Besteld op (*) / ontvangen op (*)', 'Bestelnummer', 'Naam consument(en)', 'Adres consument(en)', 'Handtekening van consument(en) (alleen wanneer dit formulier op papier wordt ingediend)', 'Datum'],
        'note' => '(*) Doorhalen wat niet van toepassing is.',
        'tip' => 'Je kunt ook online herroepen via wattpack.nl/nl/herroeping, of dit formulier mailen naar ' . $s['email'] . '.',
    ];
}

function modelform_html(bool $en): string {
    $L = modelform_lines($en); $f = '';
    foreach ($L['fields'] as $x) $f .= '<p class="mf-field"><span>' . h($x) . ':</span><i></i></p>';
    return '<div class="modelform"><p><b>' . h($L['title']) . '</b> ' . h($L['sub']) . '</p><p>' . h($L['to']) . '</p><p>' . h($L['body']) . '</p>' . $f . '<p class="small">' . h($L['note']) . '</p></div>';
}

function modelform_pdf(bool $en): string {
    $L = modelform_lines($en);
    $ops = []; $F = ['R' => '/F1', 'B' => '/F2'];
    $txt = function (float $x, float $y, string $s, float $size = 10, string $f = 'R', ?array $rgb = null) use (&$ops, $F) {
        $col = $rgb ? sprintf('%.3f %.3f %.3f rg ', ...$rgb) : '0.12 0.14 0.17 rg ';
        $ops[] = sprintf('BT %s%s %.1f Tf %.2f %.2f Td (%s) Tj ET', $col, $F[$f], $size, $x, $y, inv_esc(inv_enc($s)));
    };
    $wrap = function (string $s, float $max, float $size) { $out = []; $cur = '';
        foreach (preg_split('/\s+/', trim($s)) as $w) { $try = $cur === '' ? $w : "$cur $w"; if (inv_w(inv_enc($try), $size) > $max && $cur !== '') { $out[] = $cur; $cur = $w; } else $cur = $try; }
        if ($cur !== '') $out[] = $cur; return $out ?: ['']; };
    $line = function (float $x1, float $y1, float $x2, float $y2) use (&$ops) { $ops[] = sprintf('0.55 0.58 0.62 RG 0.6 w %.2f %.2f m %.2f %.2f l S', $x1, $y1, $x2, $y2); };
    $teal = [0.06, 0.30, 0.36]; $mut = [0.42, 0.46, 0.50]; $X0 = 50; $X1 = 545; $W = $X1 - $X0;

    $ops[] = sprintf('%.3f %.3f %.3f rg 0 742 595 100 re f', ...$teal);
    $logo = @file_get_contents(__DIR__ . '/invoice-logo.jpg'); $lw = 0; $sz = null;
    if ($logo && ($sz = @getimagesizefromstring($logo))) { $lh = 88; $lw = round($sz[0] / $sz[1] * $lh, 2); $ops[] = sprintf('q %.2f 0 0 %.2f %.2f %.2f cm /Im1 Do Q', $lw, $lh, $X0 - 6, 748); }
    else $txt($X0, 785, 'Wattpack', 18, 'B', [1, 1, 1]);

    $y = 700;
    $txt($X0, $y, $L['title'], 17, 'B'); $y -= 20;
    foreach ($wrap($L['sub'], $W, 10) as $r) { $txt($X0, $y, $r, 10, 'R', $mut); $y -= 13; }
    $y -= 14;
    foreach ($wrap($L['to'], $W, 11) as $r) { $txt($X0, $y, $r, 11, 'B'); $y -= 15; }
    $y -= 10;
    foreach ($wrap($L['body'], $W, 11) as $r) { $txt($X0, $y, $r, 11); $y -= 15; }
    $y -= 8;
    foreach ($L['fields'] as $i => $fl) {
        $y -= 14;
        foreach ($wrap($fl . ':', $W, 10) as $r) { $txt($X0, $y, $r, 10, 'B', $mut); $y -= 13; }
        $n = $i === 0 || $i === 4 ? 2 : 1;           // meer ruimte voor producten en adres
        for ($k = 0; $k < $n; $k++) { $y -= 20; $line($X0, $y, $X1, $y); }
        if ($i === 5) { $y -= 16; }                   // ruimte voor handtekening
        $y -= 4;
    }
    $y -= 20; $txt($X0, $y, $L['note'], 9, 'R', $mut);
    $y -= 14; foreach ($wrap($L['tip'], $W, 9) as $r) { $txt($X0, $y, $r, 9, 'R', $mut); $y -= 12; }
    $s = settings();
    $ops[] = '0.80 0.83 0.86 RG 0.4 w 50 60 m 545 60 l S';
    $txt($X0, 46, 'Wattpack · KvK ' . $s['kvk'] . ($s['btw_nr'] ? ' · ' . ($en ? 'VAT ID ' : 'Btw-id ') . $s['btw_nr'] : '') . ' · ' . $s['email'] . ' · wattpack.nl', 8, 'R', $mut);

    $stream = implode("\n", $ops);
    $objs = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>' . ($lw ? ' /XObject << /Im1 8 0 R >>' : '') . ' >> /Contents 6 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
        '<< /Title (' . inv_esc(inv_enc($L['title'] . ' Wattpack')) . ') /Producer (wattpack) >>',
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
