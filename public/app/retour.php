<?php
/* Online retourformulier (herroeping) op de pagina Herroeping en retour.
   De vragen over reden en staat zijn vrijwillig: voor herroepen hoeft een klant geen reden te geven. */

function retour_q(): array {
    $en = lang() === 'en';
    return [
        'reason' => [$en ? 'Why are you returning it?' : 'Waarom stuur je het terug?', $en
            ? ['notneeded' => 'Not needed after all', 'nofit' => 'Does not suit my home or installation', 'defect' => 'Does not work properly', 'damaged' => 'Damaged on arrival', 'other' => 'Other reason']
            : ['notneeded' => 'Toch niet nodig', 'nofit' => 'Past niet bij mijn huis of installatie', 'defect' => 'Werkt niet goed', 'damaged' => 'Beschadigd aangekomen', 'other' => 'Andere reden']],
        'pack' => [$en ? 'What about the packaging?' : 'Hoe is de verpakking?', $en
            ? ['sealed' => 'Unopened', 'opened' => 'Opened, but complete', 'incomplete' => 'Not complete anymore']
            : ['sealed' => 'Nog niet geopend', 'opened' => 'Geopend, maar compleet', 'incomplete' => 'Niet meer compleet']],
        'used' => [$en ? 'Has the product been used?' : 'Is het product gebruikt?', $en
            ? ['no' => 'No', 'looked' => 'Only unpacked and looked at', 'connected' => 'Yes, connected or used']
            : ['no' => 'Nee', 'looked' => 'Alleen uitgepakt en bekeken', 'connected' => 'Ja, aangesloten of gebruikt']],
        'parts' => [$en ? 'Are all parts and accessories still there?' : 'Zijn alle onderdelen en accessoires er nog?', $en
            ? ['yes' => 'Yes', 'no' => 'No, something is missing']
            : ['yes' => 'Ja', 'no' => 'Nee, er mist iets']],
    ];
}

/* verwerkt een verzonden formulier; geeft [fouten, waarden, referentie, controlestap] terug.
   Eerst controleert de klant wat hij invulde; pas na "Herroeping bevestigen" wordt de herroeping verstuurd (eis herroepingsknop sinds 19-6-2026). */
function retour_handle(): array {
    $f = ['name', 'email', 'address', 'order', 'ordered', 'received', 'items', 'reason', 'pack', 'used', 'parts', 'note'];
    $v = array_fill_keys($f, '');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return [[], $v, null, false];
    foreach ($f as $k) $v[$k] = trim(mb_substr((string)($_POST[$k] ?? ''), 0, $k === 'items' || $k === 'note' ? 1500 : 200));
    $err = [];
    if (!csrf_ok()) $err[] = t('rt_err_sess');
    if (($_POST['website'] ?? '') !== '') $err[] = t('rt_err_sess');
    if (isset($_POST['edit'])) return [[], $v, null, false];
    foreach (['name', 'items'] as $k) if ($v[$k] === '') $err[] = t('rt_err_' . $k);
    $v['order'] = strtoupper(preg_replace('/\s+/', '', $v['order']));
    if ($v['order'] === '') $err[] = t('rt_err_order');
    elseif (!order_ok($v['order']) || !order($v['order'])) $err[] = t('rt_err_order_nf');
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = t('rt_err_email');
    foreach (retour_q() as $k => [, $opts]) if ($v[$k] !== '' && !isset($opts[$v[$k]])) $v[$k] = '';
    if ($err) return [$err, $v, null, false];
    if (!isset($_POST['confirm'])) return [[], $v, null, true];
    if (!rate('retour_' . ip(), 5, 3600)) return [[t('rt_err_rate')], $v, null, false];
    $at = date('d-m-Y H:i');

    $ref = 'RET-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $dir = wp_dir() . '/retouren'; if (!is_dir($dir)) @mkdir($dir, 0700, true);
    file_put_contents($dir . '/' . $ref . '.json', json_encode($v + ['ref' => $ref, 'lang' => lang(), 'at' => date('c')], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

    $s = settings(); $en = lang() === 'en'; $L = [];
    $lab = $en ? ['name' => 'Name', 'email' => 'Email', 'address' => 'Address', 'order' => 'Order number', 'ordered' => 'Ordered on', 'received' => 'Received on', 'items' => 'Products']
               : ['name' => 'Naam', 'email' => 'E-mail', 'address' => 'Adres', 'order' => 'Bestelnummer', 'ordered' => 'Besteld op', 'received' => 'Ontvangen op', 'items' => 'Producten'];
    foreach ($lab as $k => $n) $L[] = "$n: " . ($v[$k] !== '' ? $v[$k] : '-');
    foreach (retour_q() as $k => [$q, $opts]) $L[] = "$q " . ($v[$k] !== '' ? $opts[$v[$k]] : '-');
    if ($v['note'] !== '') $L[] = ($en ? 'Note: ' : 'Toelichting: ') . $v['note'];
    $body = implode("\n", $L);
    send_mail($s['admin_email'] ?: $s['email'], "Retour $ref van {$v['name']}" . ($v['order'] ? " ({$v['order']})" : ''), "Er is een retourmelding binnengekomen via de site.\n\n$body\n\nOntvangen op: $at");
    send_mail($v['email'], $en ? "We received your return $ref" : "We hebben je retourmelding $ref ontvangen",
        ($en ? "Hi {$v['name']},\n\nThank you. We have received your notice that you are withdrawing from your purchase. We will contact you within one working day to arrange the collection of the battery.\n\nThis is what you sent us:\n\n"
             : "Hoi {$v['name']},\n\nBedankt. We hebben je melding ontvangen dat je afziet van je aankoop. Binnen één werkdag nemen we contact met je op om het ophalen van de batterij af te spreken.\n\nDit heb je ons gestuurd:\n\n")
        . $body . "\n\n" . ($en ? "We received your request on: $at\n\nThis email confirms receipt. We then check whether the withdrawal is within the period." : "Wij hebben je verzoek ontvangen op: $at\n\nMet deze mail bevestigen we dat we je verzoek hebben ontvangen. Daarna kijken we of de herroeping binnen de termijn valt.") . "\n\nWattpack · {$s['email']}");
    return [[], $v, $ref, false];
}

function retour_form(): string {
    [$err, $v, $ref, $review] = retour_handle(); $en = lang() === 'en';
    if ($review) {   // stap 2: controleren en bevestigen
        $lab = ['name' => t('rt_name'), 'email' => t('rt_email'), 'address' => t('rt_address'), 'order' => t('rt_order'), 'ordered' => t('rt_ordered'), 'received' => t('rt_received'), 'items' => t('rt_items')];
        $o = '<form class="rtform rt-review" id="retour" method="post" action="' . h(u('herroeping')) . '#retour"><h3>' . h(t('rt_review_h')) . '</h3><p class="small">' . h(t('rt_review_p')) . '</p><dl class="specs">';
        foreach ($lab as $k => $l) if ($v[$k] !== '') $o .= '<div><dt>' . h($l) . '</dt><dd>' . nl2br(h($v[$k])) . '</dd></div>';
        foreach (retour_q() as $k => [$q, $opts]) if ($v[$k] !== '') $o .= '<div><dt>' . h($q) . '</dt><dd>' . h($opts[$v[$k]]) . '</dd></div>';
        if ($v['note'] !== '') $o .= '<div><dt>' . h(t('rt_note')) . '</dt><dd>' . nl2br(h($v['note'])) . '</dd></div>';
        $o .= '</dl><input type="hidden" name="csrf" value="' . h(csrf()) . '">';
        foreach ($v as $k => $val) $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($val) . '">';
        return $o . '<p class="rt-btns"><button class="btn btn-amber" type="submit" name="confirm" value="1">' . h(t('rt_confirm')) . '</button> <button class="btn btn-ghost" type="submit" name="edit" value="1">' . h(t('rt_edit')) . '</button></p></form>';
    }
    if ($ref) return '<div class="note note-ok rt-done" id="retour"><b>' . h(t('rt_ok_h')) . '</b><p>' . h(t('rt_ok_p', $ref)) . '</p></div>';
    $o = '<form class="rtform" id="retour" method="post" action="' . h(u('herroeping')) . '#retour" novalidate>';
    if ($err) $o .= '<div class="note note-err"><ul>' . implode('', array_map(fn($e) => '<li>' . h($e) . '</li>', array_unique($err))) . '</ul></div>';
    $o .= '<input type="hidden" name="csrf" value="' . h(csrf()) . '"><input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">';
    $in = fn($k, $type = 'text', $req = true, $ac = '') => '<label class="fld"><span>' . h(t('rt_' . $k)) . ($req ? '' : ' <em class="muted">' . h(t('rt_opt')) . '</em>') . '</span><input type="' . $type . '" name="' . $k . '" value="' . h($v[$k]) . '"' . ($req ? ' required' : '') . ($ac ? ' autocomplete="' . $ac . '"' : '') . ($k === 'order' ? ' placeholder="WP-…"' : '') . '></label>';
    $o .= '<fieldset><legend>' . h(t('rt_who')) . '</legend><div class="rt-2">' . $in('name', 'text', true, 'name') . $in('email', 'email', true, 'email') . '</div>' . $in('address', 'text', false, 'street-address') . '</fieldset>';
    $o .= '<fieldset><legend>' . h(t('rt_what')) . '</legend><div class="rt-3">' . $in('order', 'text', true) . $in('ordered', 'date', false) . $in('received', 'date', false) . '</div>';
    $o .= '<label class="fld"><span>' . h(t('rt_items')) . '</span><textarea name="items" rows="2" required>' . h($v['items']) . '</textarea></label></fieldset>';
    $o .= '<fieldset><legend>' . h(t('rt_state')) . ' <em class="muted">' . h(t('rt_opt')) . '</em></legend><p class="small muted">' . h(t('rt_state_p')) . '</p>';
    foreach (retour_q() as $k => [$q, $opts]) {
        $o .= '<div class="fld"><span>' . h($q) . '</span><div class="pills">';
        foreach ($opts as $ov => $ol) $o .= '<label class="pill"><input type="radio" name="' . $k . '" value="' . h($ov) . '"' . ($v[$k] === $ov ? ' checked' : '') . '><span>' . h($ol) . '</span></label>';
        $o .= '</div></div>';
    }
    $o .= '<label class="fld"><span>' . h(t('rt_note')) . ' <em class="muted">' . h(t('rt_opt')) . '</em></span><textarea name="note" rows="2">' . h($v['note']) . '</textarea></label></fieldset>';
    $o .= '<p class="small muted">' . h(t('rt_privacy')) . '</p><button class="btn btn-amber" type="submit">' . h(t('rt_send')) . ' →</button></form>';
    return $o;
}
