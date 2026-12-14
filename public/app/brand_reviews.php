<?php
/* Merkreviews: score van het merk op een externe reviewsite (Trustpilot), met de hand overgenomen.
   Dit zijn reviews over het merk, niet over Wattpack; dat staat er op de site ook altijd bij.
   Beginwaarden hieronder; wat je in beheer bij Merken invult, gaat voor. */
function brand_review_defaults(): array {
    return [
        'Zendure'     => ['score' => 4.2, 'count' => 152,  'url' => 'https://nl.trustpilot.com/review/zendure.nl', 'label' => 'Trustpilot (zendure.nl)', 'date' => '2026-12-14', 'show' => true],
        'Anker SOLIX' => ['score' => 4.5, 'count' => 283,  'url' => 'https://nl.trustpilot.com/review/ankersolix.com/nl', 'label' => 'Trustpilot (Anker SOLIX NL)', 'date' => '2026-12-14', 'show' => true],
        'Jackery'     => ['score' => 4.4, 'count' => 1043, 'url' => 'https://nl.trustpilot.com/review/www.jackery.com', 'label' => 'Trustpilot (jackery.com)', 'date' => '2026-10-22', 'show' => true],
        'Sessy'       => ['score' => 3.7, 'count' => 7,    'url' => 'https://nl.trustpilot.com/review/sessy.nl', 'label' => 'Trustpilot (sessy.nl)', 'date' => '2026-09-18', 'show' => false],
        'Marstek'     => ['score' => 2.1, 'count' => 490,  'url' => 'https://nl.trustpilot.com/review/marstek.de', 'label' => 'Trustpilot (marstek.de)', 'date' => '2026-12-14', 'show' => false],
        'Hoymiles'    => ['score' => 2.7, 'count' => 53,   'url' => 'https://nl.trustpilot.com/review/hoymiles.com', 'label' => 'Trustpilot (hoymiles.com)', 'date' => '2026-10-01', 'show' => false],
        'Sigenergy'   => ['score' => 2.6, 'count' => 106,  'url' => 'https://nl.trustpilot.com/review/sigenergy.com', 'label' => 'Trustpilot (sigenergy.com)', 'date' => '2026-10-10', 'show' => false],
        'AEG'         => ['score' => 2.6, 'count' => 26,   'url' => 'https://nl.trustpilot.com/review/aegthuisbatterij.nl', 'label' => 'Trustpilot (aegthuisbatterij.nl)', 'date' => '2026-12-14', 'show' => false],
    ];
}
/* Ruwe gegevens (ook als ze niet getoond worden), voor beheer. */
function brand_review_raw(string $k): array {
    $B = brands()[$k] ?? [];
    $r = isset($B['rv']) && is_array($B['rv']) ? $B['rv'] : (brand_review_defaults()[$k] ?? []);
    return $r + ['score' => null, 'count' => 0, 'url' => '', 'label' => 'Trustpilot', 'date' => '', 'show' => false];
}
/* Alleen als hij getoond mag worden en compleet is. */
function brand_review(string $k): ?array {
    $r = brand_review_raw($k);
    if (empty($r['show']) || !is_numeric($r['score']) || $r['score'] <= 0 || !preg_match('#^https://#', (string)$r['url'])) return null;
    return $r;
}
function brand_review_html(string $k, bool $compact = false): string {
    $r = brand_review($k); if (!$r) return '';
    $en = lang() === 'en'; $name = brands()[$k]['name'] ?? $k; $sc = (float)$r['score'];
    $num = $en ? number_format($sc, 1, '.', '') : number_format($sc, 1, ',', '');
    $cnt = $en ? number_format((int)$r['count'], 0, '.', ',') : number_format((int)$r['count'], 0, ',', '.');
    $date = $r['date'] ? date('j-n-Y', strtotime((string)$r['date'])) : '';
    $stars = '<span class="rvstars" style="--rv:' . round($sc / 5 * 100) . '%" aria-hidden="true">★★★★★</span>';
    return '<div class="brandrv' . ($compact ? ' brandrv-sm' : '') . '"><p class="brandrv-h">' . h($en ? "What others think of $name" : "Wat anderen van $name vinden") . '</p>'
        . '<p class="brandrv-s">' . $stars . ' <b>' . $num . '</b> ' . ($en ? 'out of 5' : 'uit 5') . ' <span class="muted">· ' . $cnt . ' reviews</span></p>'
        . '<p class="brandrv-n small muted">' . ($en ? 'Reviews about the brand ' . h($name) . ', not about Wattpack. Source: ' : 'Reviews over het merk ' . h($name) . ', niet over Wattpack. Bron: ')
        . '<a href="' . h($r['url']) . '" target="_blank" rel="noopener nofollow">' . h($r['label']) . ' ↗</a>' . ($date ? ($en ? ', checked ' : ', gecontroleerd op ') . $date : '') . '.</p></div>';
}
