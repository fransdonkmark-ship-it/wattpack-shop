<?php
/* Export van de verkopen per maand als ZIP: pak je hem uit, dan krijg je mappen per jaar en maand
   met een overzicht (CSV voor Excel), alle facturen als PDF en een kopie van elke bestelling. */
require_once __DIR__ . '/invoice.php';

const WP_MONTHS = [1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];

function sale_ym(array $o): string { return date('Y-m', strtotime((string)($o['paid_at'] ?? $o['created']))); }
function sales(): array { return array_values(array_filter(orders(), fn($o) => empty($o['test']) && ($o['pay_status'] ?? '') === 'paid')); }

/* ['2026-12' => ['n' => 3, 'total' => 1234.5, 'vat' => 200.1], ...], nieuwste eerst */
function sales_by_month(): array {
    $m = [];
    foreach (sales() as $o) { $k = sale_ym($o); $m[$k] ??= ['n' => 0, 'total' => 0.0, 'vat' => 0.0]; $m[$k]['n']++; $m[$k]['total'] += (float)$o['total']; $m[$k]['vat'] += (float)($o['vat'] ?? 0); }
    krsort($m); return $m;
}

function month_folder(string $ym): string { [$y, $mo] = explode('-', $ym); return 'Wattpack verkopen/' . $y . '/' . $mo . ' ' . WP_MONTHS[(int)$mo]; }

function export_csv(array $list, string $ym): string {
    $n = fn($x) => number_format((float)$x, 2, ',', '');
    $rows = [['Factuurnummer', 'Factuurdatum', 'Bestelnummer', 'Klant', 'Adres', 'Postcode', 'Plaats', 'E-mail', 'Telefoon', 'Producten', 'Betaalmethode', 'Bezorgkosten', 'Totaal excl. btw', 'Btw', 'Totaal incl. btw', 'Status']];
    $T = [0.0, 0.0, 0.0];
    foreach ($list as $o) {
        $c = $o['customer']; $tot = (float)$o['total']; $vat = (float)($o['vat'] ?? 0);
        $T[0] += $tot - $vat; $T[1] += $vat; $T[2] += $tot;
        $rows[] = [$o['invoice']['nr'] ?? '', isset($o['invoice']['date']) ? date('d-m-Y', strtotime($o['invoice']['date'])) : '', $o['code'], $c['name'], $c['street'], $c['postcode'], $c['city'], $c['email'], $c['phone'],
            implode(', ', array_map(fn($i) => (int)$i['qty'] . 'x ' . $i['name'], $o['items'])), (string)($o['pay_method'] ?? ''), $n($o['ship'] ?? 0), $n($tot - $vat), $n($vat), $n($tot), str_replace('_', ' ', (string)$o['status'])];
    }
    $rows[] = []; $rows[] = ['Totaal ' . $ym, '', count($list) . (count($list) === 1 ? ' bestelling' : ' bestellingen'), '', '', '', '', '', '', '', '', '', $n($T[0]), $n($T[1]), $n($T[2]), ''];
    $f = fopen('php://temp', 'w+'); fwrite($f, "\xEF\xBB\xBF");
    foreach ($rows as $r) fputcsv($f, $r, ';', '"', '');
    rewind($f); $s = stream_get_contents($f); fclose($f); return $s;
}

/* Maakt de ZIP en geeft het pad van het tijdelijke bestand. $ym = 'JJJJ-MM' of '' voor alles. */
function export_zip(string $ym): string {
    $byMonth = []; $all = sales();
    usort($all, fn($a, $b) => strcmp((string)($a['paid_at'] ?? $a['created']), (string)($b['paid_at'] ?? $b['created'])));   // oudste eerst: ontbrekende factuurnummers op volgorde
    foreach ($all as $o) {
        if (empty($o['invoice']['nr'])) { if (invoice_assign($o)) order_save($o); }
        $k = sale_ym($o); if ($ym === '' || $k === $ym) $byMonth[$k][] = $o;
    }
    $tmp = tempnam(sys_get_temp_dir(), 'wpx'); $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
    if (!$byMonth) $z->addFromString('Wattpack verkopen/geen verkopen.txt', 'Geen betaalde bestellingen in deze periode.');
    ksort($byMonth);
    foreach ($byMonth as $k => $list) {
        usort($list, fn($a, $b) => strcmp((string)($a['invoice']['nr'] ?? ''), (string)($b['invoice']['nr'] ?? '')));
        $dir = month_folder($k);
        $z->addFromString($dir . '/verkopen-' . $k . '.csv', export_csv($list, $k));
        foreach ($list as $o) {
            $z->addFromString($dir . '/facturen/' . invoice_filename($o), invoice_pdf($o));
            $z->addFromString($dir . '/bestellingen/' . $o['code'] . '.json', json_encode($o, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
    }
    $z->close(); return $tmp;
}
