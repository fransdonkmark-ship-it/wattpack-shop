<?php
/* Promoties op de openingspagina (wens Mark, 16-12-2026).
   Een rustige promotiekaart in plaats van een schreeuwerige banner. In beheer (Marketing → Promoties) kies je per promotie
   de plaats op de pagina, de vorm, de kleuren, het product, de productfoto en een achtergrondfoto, plus een start- en einddatum.
   Na de einddatum verdwijnt de promotie vanzelf; een product dat niet meer te koop is, wordt ook niet meer gepromoot.
   Gegevens: wattpack-data/promos.json. */
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'promos.php') { http_response_code(404); exit; }

const WP_PROMO_SEED = '2026-12-16-promo-marstek';
const WP_PROMO_MAX = 3; // hooguit drie kaarten naast elkaar op één plek

/* Plaatsen op de openingspagina, van boven naar beneden. */
function promo_places(): array {
    return [
        'top'  => 'Helemaal bovenaan, boven de openingsfoto (smalle strook werkt hier het best)',
        'hero' => 'Direct onder de openingsfoto (aanrader)',
        'feat' => 'Boven de uitgelichte producten ("Veel gekozen om een goede reden")',
        'how'  => 'Boven "Hoe het werkt"',
        'sald' => 'Boven het blok "Salderen stopt"',
        'end'  => 'Onderaan, boven de nieuwsbrief',
    ];
}
function promo_layouts(): array {
    return [
        'left'  => 'Kaart: foto links, tekst rechts',
        'right' => 'Kaart: tekst links, foto rechts',
        'wide'  => 'Brede banner over een achtergrondfoto',
        'strip' => 'Smalle strook (één regel)',
    ];
}
function promo_shapes(): array { return ['round' => 'Ruim afgerond', 'soft' => 'Licht afgerond', 'square' => 'Strak, rechte hoeken']; }
/* Kleurensets in de huisstijl; je kunt daarna elke kleur zelf aanpassen. */
function promo_themes(): array {
    return [
        'licht'  => ['Licht',     '#FFFFFF', '#FFB800'],
        'mist'   => ['Mistwit',   '#F4F6F7', '#0F4C5C'],
        'petrol' => ['Petrol',    '#0F4C5C', '#FFB800'],
        'zwart'  => ['Zwart',     '#000000', '#FFB800'],
        'amber'  => ['Amber',     '#FFB800', '#000000'],
        'groen'  => ['Groen',     '#E8F5EE', '#1E9E61'],
    ];
}

function promos(): array { return wp_read('promos.json', []); }
function promos_save(array $L): void { wp_write('promos.json', array_values($L)); }
function promo_defaults(): array {
    return ['id' => '', 'name' => '', 'active' => false, 'place' => 'hero', 'layout' => 'left', 'shape' => 'round', 'bg' => '#FFFFFF', 'accent' => '#FFB800',
        'bgimg' => '', 'dim' => 45, 'image' => '', 'label' => '', 'label_en' => '', 'title' => '', 'title_en' => '', 'text' => '', 'text_en' => '',
        'cta' => 'Bekijk aanbieding', 'cta_en' => 'View offer', 'product' => '', 'link' => '', 'showprice' => true, 'start' => date('Y-m-d'), 'end' => '', 'sort' => 0];
}
function promo_hex(string $c, string $def): string { return preg_match('/^#[0-9a-f]{6}$/i', $c) ? strtoupper($c) : $def; }
/* Leesbare tekstkleur op een achtergrond: zwart op licht, wit op donker. */
function promo_ink(string $hex): string {
    $hex = ltrim(promo_hex($hex, '#FFFFFF'), '#');
    $l = array_map(fn($c) => ($c /= 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))]);
    return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2] > 0.36 ? '#15191D' : '#FFFFFF';
}
/* Achtergrondfoto's om uit te kiezen: dezelfde bibliotheek als bij Posters (vrije stockfoto's + je eigen uploads). */
function promo_bg_choices(): array {
    $o = [];
    foreach (json_decode((string)@file_get_contents(dirname(__DIR__) . '/assets/img/poster-bg/lijst.json'), true) ?: [] as $b) $o[(string)$b['file']] = (string)$b['name'];
    foreach (wp_read('poster_bgs.json', []) as $b) $o['/media/' . $b['file']] = 'Eigen foto: ' . $b['name'];
    return $o;
}
function promo_bg_ok(string $f): bool { return $f === '' || isset(promo_bg_choices()[$f]); }

/* Is de promotie nu zichtbaar voor bezoekers? */
function promo_live(array $r): bool {
    if (empty($r['active'])) return false; $t = time();
    if (!empty($r['start']) && strtotime($r['start']) > $t) return false;
    if (!empty($r['end']) && strtotime($r['end'] . ' 23:59:59') < $t) return false;
    if (($r['product'] ?? '') !== '') { $p = product($r['product']); if (!$p || !sellable($p)) return false; }
    return true;
}
function promo_status(array $r): string {
    if (empty($r['active'])) return 'uit';
    if (!empty($r['end']) && strtotime($r['end'] . ' 23:59:59') < time()) return 'afgelopen';
    if (!empty($r['start']) && strtotime($r['start']) > time()) return 'gepland';
    if (($r['product'] ?? '') !== '' && (!($p = product($r['product'])) || !sellable($p))) return 'product niet te koop';
    return 'zichtbaar';
}
function promo_txt(array $r, string $k): string { return (string)(lang() === 'en' && trim((string)($r[$k . '_en'] ?? '')) !== '' ? $r[$k . '_en'] : ($r[$k] ?? '')); }
function promo_url(array $r): string {
    $l = trim((string)($r['link'] ?? ''));
    if ($l !== '') return preg_match('#^(https://|/)#', $l) ? $l : u($l);
    return ($r['product'] ?? '') !== '' ? u('product/' . $r['product']) : u('acties');
}
function promo_imgsrc(array $r, ?array $p): ?string {
    $im = (string)($r['image'] ?? '');
    if ($im === 'none') return null;
    if ($im !== '' && is_file(media_dir() . '/' . basename($im))) return '/media/' . basename($im);
    if ($p && ($c = p_cover($p))) return '/media/' . $c;
    return null;
}

/* Eén promotiekaart (ook gebruikt voor het voorbeeld in beheer). */
function promo_card(array $r): string {
    $r += promo_defaults(); $p = $r['product'] !== '' ? product($r['product']) : null;
    $bg = promo_hex($r['bg'], '#FFFFFF'); $acc = promo_hex($r['accent'], '#FFB800');
    $hasBg = $r['bgimg'] !== '' && $r['layout'] !== 'strip';
    $ink = $hasBg ? '#FFFFFF' : promo_ink($bg);
    $img = promo_imgsrc($r, $p);
    $title = promo_txt($r, 'title') ?: ($p ? p_name($p) : ''); $label = promo_txt($r, 'label'); $text = promo_txt($r, 'text'); $cta = promo_txt($r, 'cta') ?: t('view');
    $now = $p ? price_now($p) : null; $ref = $p ? price_ref($p) : null;
    $style = '--pb:' . $bg . ';--pf:' . $ink . ';--pa:' . $acc . ';--pak:' . promo_ink($acc) . ';--pd:' . max(0, min(85, (int)$r['dim'])) / 100;
    $cls = 'promo pl-' . h($r['layout']) . ' sh-' . h($r['shape']) . ($hasBg ? ' has-bg' : '') . (($img || ($p && $r['image'] !== 'none' && $r['layout'] !== 'strip')) ? ' has-img' : ' no-img');
    ob_start(); ?>
<article class="<?= $cls ?>" style="<?= h($style) ?>"<?= $r['id'] !== '' ? ' id="p-' . h($r['id']) . '"' : '' ?>>
  <?php if ($hasBg): ?><div class="promo-bg" aria-hidden="true"><img src="<?= h($r['bgimg']) ?>" alt="" loading="lazy" decoding="async"></div><?php endif; ?>
  <div class="promo-in">
  <?php if ($img): ?><div class="promo-media"><img src="<?= h($img) ?>" alt="<?= h($p ? p_name($p) : $title) ?>" loading="lazy" decoding="async"></div><?php elseif ($p && $r['image'] !== 'none' && $r['layout'] !== 'strip'): ?><div class="promo-media promo-art"><?= product_art($p, 260) ?></div><?php endif; ?>
  <div class="promo-body">
    <?php if ($label !== ''): ?><span class="promo-label"><?= h($label) ?></span><?php endif; ?>
    <h3 class="promo-title"><?= h($title) ?></h3>
    <?php if ($r['showprice'] && $now !== null): ?><p class="promo-price"><?php if ($ref): ?><s title="<?= t('from_price') ?>"><?= eur($ref) ?></s> <?php endif; ?><b><?= eur($now) ?></b></p><?php endif; ?>
    <?php if ($text !== ''): ?><p class="promo-text"><?= nl2br(h($text)) ?></p><?php endif; ?>
    <a class="promo-cta" href="<?= h(promo_url($r)) ?>"><?= h($cta) ?> <span aria-hidden="true">→</span></a>
  </div>
  </div>
</article>
<?php return (string)ob_get_clean();
}

/* Alle zichtbare promoties op één plek van de openingspagina. Een beheerder kan met ?promo=<id> een promotie vooraf bekijken. */
function promo_block(string $place): string {
    $pv = tester() ? (string)($_GET['promo'] ?? '') : '';
    $L = array_filter(promos(), fn($r) => ($r['place'] ?? '') === $place && (promo_live($r) || ($pv !== '' && ($r['id'] ?? '') === $pv)));
    if (!$L) return '';
    usort($L, fn($a, $b) => [(int)($a['sort'] ?? 0), $a['id']] <=> [(int)($b['sort'] ?? 0), $b['id']]);
    $L = array_slice($L, 0, WP_PROMO_MAX); $n = count($L);
    $out = '<section class="promo-band promo-at-' . h($place) . '" aria-label="' . h(t('nav_actions')) . '"><div class="wrap"><div class="promos n' . $n . '">';
    foreach ($L as $r) $out .= promo_card($r);
    return $out . '</div></div></section>';
}

/* Eerste promotie: de pre-order van de Marstek Venus E 4.0 met € 50 extra korting, direct onder de openingsfoto. */
function promo_seed_apply(): void {
    $vf = wp_dir() . '/promo_seed_version.txt';
    if (trim((string)@file_get_contents($vf)) === WP_PROMO_SEED) return;
    $fp = fopen($vf . '.lock', 'c'); if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return;
    $L = promos(); $has = false; foreach ($L as $r) if (($r['id'] ?? '') === 'marstek-venus-e-4-preorder') $has = true;
    if (!$has) {
        $L[] = ['id' => 'marstek-venus-e-4-preorder', 'name' => 'Pre-order Marstek Venus E 4.0 (€ 50 extra korting)', 'active' => true, 'place' => 'hero', 'layout' => 'left', 'shape' => 'round',
            'bg' => '#FFFFFF', 'accent' => '#FFB800', 'bgimg' => '', 'dim' => 45, 'image' => '',
            'label' => 'Pre-order · € 50 extra korting', 'label_en' => 'Pre-order · € 50 extra discount',
            'title' => 'Marstek Venus E 4.0', 'title_en' => 'Marstek Venus E 4.0',
            'text' => "De nieuwste stekkerbatterij van Marstek: 5 kWh en 3 kW. Bestel nu vooruit voor de voordeligste prijs.\nLeverbaar vanaf eind januari 2027, we bezorgen zodra hij binnen is.",
            'text_en' => "Marstek's newest plug-in battery: 5 kWh and 3 kW. Pre-order now for the best price.\nAvailable from late January 2027, we deliver as soon as it arrives.",
            'cta' => 'Bekijk aanbieding', 'cta_en' => 'View offer', 'product' => 'marstek-venus-e-4', 'link' => '', 'showprice' => true,
            'start' => '2026-12-16', 'end' => '2027-01-31', 'sort' => 0];
        promos_save($L);
    }
    file_put_contents($vf, WP_PROMO_SEED); flock($fp, LOCK_UN); fclose($fp);
    wp_log('promoties: Marstek-pre-order toegevoegd');
}
