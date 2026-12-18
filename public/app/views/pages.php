<?php
/* Vaste pagina's: over ons, contact, voorwaarden, herroeping, privacy, cookies, bezorging. */
function legal_page(string $page): void {
    $s = settings(); $en = lang() === 'en';
    $co = 'Wattpack'; $mail = '<a href="mailto:' . h($s['email']) . '">' . h($s['email']) . '</a>';
    $kvk = $s['kvk'] ? h($s['kvk']) : '<em>' . t('missing') . '</em>';
    $addr = $s['address'] ? h($s['address']) . ', ' . h($s['postcode_city']) : '<em>' . t('missing') . '</em>';
    $ret = eur($s['return_cost']); $redel = eur($s['redelivery_max']); $days = h($s['delivery_days']);
    $id = "<p class=\"idcard\"><b>$co</b><br>$addr<br>KvK $kvk" . ($s['btw_nr'] ? '<br>btw ' . h($s['btw_nr']) : '') . "<br>$mail" . ($s['phone'] ? '<br>' . h($s['phone']) : '') . (wa_link() !== '' ? '<br><a href="' . h(wa_link()) . '" target="_blank" rel="noopener">WhatsApp</a>' : '') . (hours_txt() !== '' ? '<br>' . h(t('hours_lbl', hours_txt())) : '') . '</p>';
    $wwk = !empty($s['wwk_on']);   // lid van WebwinkelKeur: pas dan de verwijzingen tonen
    $wwkGeschil = 'https://www.webwinkelkeur.nl/kennisbank/consumenten/geschil';
    $retAddr = $s['address'] ? 'Wattpack, ' . h($s['address']) . ', ' . h($s['postcode_city']) : '<em>' . t('missing') . '</em>';
    $mfUrl = u('modelformulier');
    $model = '<p><a class="btn btn-dark" href="' . $mfUrl . '">' . ($en ? 'Click here for the model withdrawal form' : 'Klik hier voor het modelformulier') . '</a></p>';
    $T = []; // [titel, html]
    switch ($page) {
    case 'over-ons':
        $T = $en ? ['About wattpack', "<p class=\"lead\">Wattpack is a Dutch online shop for plug-in and home batteries.</p>
<p>On this site we explain what a battery does and does not do, without sales talk. That is why we show the price per kWh, say when a battery needs an installer, and have a calculator that sometimes advises a smaller battery.</p>
<p>We agree a moment with you and deliver your order to your home. Prefer to pick it up yourself? That is possible too. If something is wrong, you contact us and we sort it out.</p>" . ($wwk ? "<h2>Reviews</h2><p>We think it is important that reviews give the best possible picture of our products and service. Our reviews are therefore managed impartially by <a href=\"https://www.webwinkelkeur.nl/\" rel=\"noopener\">WebwinkelKeur</a>. WebwinkelKeur has taken measures to guarantee that reviews are genuine; read which ones <a href=\"https://www.webwinkelkeur.nl/kennisbank/consumenten/waarom-webwinkelkeur/klantbeoordelingen\" rel=\"noopener\">here</a>. If customers receive a reward for writing a review, such as a gift, discount or fee, this is clearly stated with the review as a sponsored review.</p>" : "") . "$id"]
        : ['Over wattpack', "<p class=\"lead\">Wattpack is een Nederlandse webwinkel in stekkerbatterijen en thuisbatterijen.</p>
<p>Op deze site leggen we uit wat een batterij wel en niet doet, zonder verkooppraat. Daarom zie je bij ons de prijs per kWh, staat erbij wanneer een batterij een installateur nodig heeft, en adviseert de rekenhulp soms gewoon een kleinere batterij.</p>
<p>De bestelling wordt in overleg bij je thuis afgeleverd. Liever zelf afhalen? Dat kan ook. Is er iets mis, dan neem je contact op met ons en regelen wij het.</p>" . ($wwk ? "<h2>Reviews</h2><p>We vinden het belangrijk dat reviews een zo goed mogelijk beeld geven van onze producten en service. Onze beoordelingen worden daarom onpartijdig beheerd door <a href=\"https://www.webwinkelkeur.nl/\" rel=\"noopener\">WebwinkelKeur</a>. WebwinkelKeur heeft maatregelen getroffen om de echtheid van reviews te garanderen. Welke maatregelen dit zijn, lees je <a href=\"https://www.webwinkelkeur.nl/kennisbank/consumenten/waarom-webwinkelkeur/klantbeoordelingen\" rel=\"noopener\">hier</a>. Wanneer klanten een beloning ontvangen voor het schrijven van een review, bijvoorbeeld in de vorm van een cadeau, korting of vergoeding, wordt dit duidelijk bij de review vermeld als gesponsorde review.</p>" : "") . "$id"];
        break;
    case 'contact':
        $T = $en ? ['Contact', "<p class=\"lead\">Question about a battery or an order? Email us. We usually reply within one working day.</p>$id"]
                 : ['Contact', "<p class=\"lead\">Vraag over een batterij of een bestelling? Mail ons. Meestal hoor je binnen één werkdag van ons.</p>$id"];
        break;
    case 'bezorging':
        $T = $en ? ['Delivery', "<p class=\"lead\">We deliver in the Netherlands only. Delivery time: $days after payment.</p>
<h2>Delivered to your home, by appointment</h2><p>We agree a delivery moment with you. Batteries are heavy (often 20 to 60 kg, sometimes more). We bring the battery inside your front door, on the ground floor or the floor you entered at checkout. It is not installed or carried to the attic.</p>
<h2>Prefer to pick it up?</h2><p>That is possible too. Let us know after your order and we will agree a time.</p><h2>Be at home</h2><p>We contact you by phone or text to agree the delivery moment. If nobody is home, a second delivery may cost extra and the delivery time starts again. We pass on those costs at cost price, at most $redel, and tell you in advance.</p>
<h2>Costs</h2><p>" . ($s['ship_fee'] > 0 ? 'Delivery costs ' . eur($s['ship_fee']) . ' per order' . ($s['free_from'] > 0 ? ', free from ' . eur($s['free_from']) : '') . '.' : 'Delivery is included in the price.') . "</p>
<h2>Damage</h2><p>Check the packaging when it arrives. Visible damage? Note it on the delivery receipt and send us a photo within 48 hours.</p>"]
        : ['Bezorging', "<p class=\"lead\">We bezorgen alleen in Nederland. Levertijd: $days na betaling.</p>
<h2>In overleg thuis afgeleverd</h2><p>We spreken samen een aflevermoment af. Batterijen zijn zwaar (vaak 20 tot 60 kg, soms meer). We zetten de batterij binnen achter je voordeur, op de begane grond of op de verdieping die je bij het afrekenen opgeeft. Hij wordt niet geïnstalleerd en niet naar zolder gedragen.</p>
<h2>Liever zelf afhalen?</h2><p>Dat kan ook. Laat het ons na je bestelling weten, dan spreken we een tijd af.</p><h2>Zorg dat je thuis bent</h2><p>We nemen telefonisch of per sms contact met je op om het aflevermoment af te spreken. Is er niemand thuis, dan kan een tweede bezorging extra kosten en begint de levertijd opnieuw. Die kosten geven we tegen kostprijs door, maximaal $redel, en we vertellen het je vooraf.</p>
<h2>Kosten</h2><p>" . ($s['ship_fee'] > 0 ? 'Bezorging kost ' . eur($s['ship_fee']) . ' per bestelling' . ($s['free_from'] > 0 ? ', gratis vanaf ' . eur($s['free_from']) : '') . '.' : 'Bezorging zit in de prijs.') . "</p>
<h2>Schade</h2><p>Bekijk de verpakking bij aankomst. Zichtbare schade? Noteer het op de vrachtbrief en stuur ons binnen 48 uur een foto.</p>"];
        break;
    case 'herroeping':
        require_once dirname(__DIR__) . '/retour.php'; $form = retour_form();
        $T = $en ? ['Withdrawal and returns', "<p class=\"lead\">You may withdraw from your purchase within 14 days after you received the product, without giving a reason.</p>
<h2>How</h2><p>Fill in the return form below, or let us know by email ($mail). After your return notice you have 14 days to return the product.</p>
<h2>Returning a battery</h2><p>A lithium battery is dangerous goods and may not be sent by regular post. We arrange collection by a specialised carrier. The direct cost of returning is for your account; this is about $ret. Keep the battery unused and in the original packaging if possible.</p>
<h2>Refund</h2><p>We refund the purchase price including the original delivery costs within 14 days after your notice, using the same payment method. We may wait until we have the product back.</p>
<h2>Handle with care</h2><p>If the product is damaged, or the packaging is damaged more than needed to try the product, we may charge you for that reduction in value. So handle the product with care and make sure it is packed well for the return.</p>
<h2>Return address</h2><p>$retAddr. Please do not post a battery yourself: we arrange collection.</p>
<h2>Exceptions</h2><p>No exceptions to the right of withdrawal apply to our products.</p>
<h2>Withdraw online</h2><p>Fill in the form and confirm it. You will receive a confirmation of receipt by email right away, with the date and time.</p>$form
<h2>Prefer email or post?</h2><p>You may also use the model withdrawal form (to download as PDF) and send it to $mail.</p>$model"]
        : ['Herroeping en retour', "<p class=\"lead\">Je mag binnen 14 dagen nadat je het product hebt ontvangen zonder opgave van reden afzien van de koop.</p>
<h2>Zo doe je het</h2><p>Vul het retourformulier hieronder in, of laat het ons weten per e-mail ($mail). Na melding van retourzending heb je 14 dagen om het product retour te sturen.</p>
<h2>Een batterij retour</h2><p>Een lithiumbatterij is gevaarlijke stof en mag niet met de gewone post. Wij laten hem ophalen door een gespecialiseerde vervoerder. De rechtstreekse kosten van het terugsturen zijn voor jouw rekening; dat is ongeveer $ret. Laat de batterij het liefst ongebruikt en in de originele verpakking.</p>
<h2>Terugbetaling</h2><p>We betalen het aankoopbedrag inclusief de oorspronkelijke bezorgkosten binnen 14 dagen na je melding terug, via dezelfde betaalmethode. We mogen wachten tot we het product terug hebben.</p>
<h2>Waardevermindering</h2><p>Mocht het product beschadigd of de verpakking meer beschadigd zijn dan nodig is om het product te proberen, dan kunnen we deze waardevermindering van het product aan je doorberekenen. Behandel het product dus met zorg en zorg ervoor dat het bij een retour goed verpakt is.</p>
<h2>Retouradres</h2><p>$retAddr. Stuur een batterij niet zelf op: wij laten hem ophalen.</p>
<h2>Uitzonderingen</h2><p>Voor onze producten gelden geen uitzonderingen op het herroepingsrecht.</p>
<h2>Online herroepen</h2><p>Vul het formulier in en bevestig het. Je krijgt meteen een ontvangstbevestiging per e-mail, met de datum en het tijdstip.</p>$form
<h2>Liever per e-mail of post?</h2><p>Je mag ook het modelformulier voor herroeping gebruiken (te downloaden als PDF) en naar $mail sturen.</p>$model"];
        break;
    case 'voorwaarden':
        $T = $en ? ['Terms and conditions', "$id<ol class=\"terms\">
<li><b>Scope.</b> These terms apply to every offer and purchase in the wattpack online shop. Consumers keep all rights under Dutch and EU law; nothing here limits them.</li>
<li><b>Offer and price.</b> Prices are in euros" . (vat_on() ? ' including VAT' : '; no VAT is charged under the small business scheme (KOR)') . ". Obvious mistakes in prices or descriptions do not bind us. An offer shows the lowest price of the 30 days before it.</li>
<li><b>Contract.</b> The contract is concluded when you complete the order and the payment succeeds. You receive a confirmation by email.</li>
<li><b>Payment.</b> You pay via Mollie, directly (for example iDEAL) or afterwards (for example with Klarna). We do not see your bank or card details.</li>
<li><b>Delivery.</b> Within the Netherlands, delivered to your home, within $days. If we cannot deliver within 30 days, you may cancel free of charge. If nobody is home at the agreed moment, a second delivery costs at most $redel.</li>
<li><b>Withdrawal.</b> 14 days after receipt. See <a href=\"" . u('herroeping') . "\">withdrawal and returns</a>.</li>
<li><b>Warranty.</b> Products have the manufacturer's warranty stated on the product page. You also have the statutory conformity right: the product must be fit for normal use for a reasonable period. Report defects to us; we handle them with the manufacturer.</li>
<li><b>Installation and use.</b> Follow the manual. Home batteries marked as such must be connected by a certified installer. Plug-in batteries may export at most 800 W via a wall socket.</li>
<li><b>Liability.</b> We are not liable for damage caused by incorrect installation or use against the manual, except in case of intent or gross negligence on our part.</li>
<li><b>Withdrawal and returns.</b> You may withdraw within 14 days after receipt without giving a reason. Use the <a href=\"" . u('herroeping') . "#retour\">withdrawal button</a> or the <a href=\"" . u('modelformulier') . "\">model withdrawal form</a>. If you withdraw, you must:<ul>
<li>handle the product and its packaging with care. You may only unpack or use the product as far as needed to establish its nature, characteristics and functioning. If you handle it beyond that, you are liable for any resulting reduction in value, unless we did not give you all legally required information about the right of withdrawal before or when concluding the contract;</li>
<li>return the product within 14 days after the day you notified us of the withdrawal. The direct cost of returning is for your account; we inform you of this before the purchase;</li>
<li>return the product as far as possible with all supplied accessories, in its original condition and packaging, and according to our reasonable and clear instructions.</li></ul>
<b>Returning a battery.</b> A lithium battery is dangerous goods and may not be sent by regular post. We arrange collection by a specialised carrier. The direct cost of returning is for your account; this is about $ret. Keep the battery unused and in the original packaging if possible.<br>
<b>Refund.</b> We refund the full order amount, including the original delivery costs, within 14 days after your withdrawal notice, using the same payment method you used, unless you explicitly agree otherwise. We may wait until we have received the product back or you have shown that you returned it, whichever is earlier.</li>
<li><b>Complaints.</b> Email $mail. We respond within 14 days. See <a href=\"" . u('klachten') . "\">complaints</a>." . ($wwk ? " If we cannot resolve it together, you can submit the dispute for mediation via <a href=\"$wwkGeschil\" rel=\"noopener\">WebwinkelKeur</a>." : " If we cannot resolve it together, you can go to the competent court.") . "</li>
<li><b>Law.</b> Dutch law applies.</li></ol>"]
        : ['Algemene voorwaarden', "$id<ol class=\"terms\">
<li><b>Toepassing.</b> Deze voorwaarden gelden voor elk aanbod en elke koop in de webwinkel wattpack. Als consument houd je alle rechten uit Nederlands en Europees recht; niets hierin beperkt die.</li>
<li><b>Aanbod en prijs.</b> Prijzen zijn in euro's" . (vat_on() ? ' inclusief btw' : '; er wordt geen btw berekend (kleineondernemersregeling)') . ". Kennelijke vergissingen in prijs of omschrijving binden ons niet. Bij een actie tonen we de laagste prijs van de 30 dagen ervoor.</li>
<li><b>Overeenkomst.</b> De koop komt tot stand als je de bestelling afrondt en de betaling lukt. Je krijgt een bevestiging per e-mail.</li>
<li><b>Betaling.</b> Je betaalt via Mollie, direct (bijvoorbeeld iDEAL) of achteraf (bijvoorbeeld met Klarna). Wij zien je bank- of kaartgegevens niet.</li>
<li><b>Levering.</b> Binnen Nederland, bezorgd aan huis, binnen $days. Lukt levering niet binnen 30 dagen, dan mag je kosteloos annuleren. Is er op het afgesproken moment niemand thuis, dan kost een tweede bezorging maximaal $redel.</li>
<li><b>Herroeping.</b> 14 dagen na ontvangst. Zie <a href=\"" . u('herroeping') . "\">herroeping en retour</a>.</li>
<li><b>Garantie.</b> Producten hebben de fabrieksgarantie die op de productpagina staat. Daarnaast heb je de wettelijke garantie: het product moet een redelijke tijd normaal bruikbaar zijn. Meld gebreken bij ons; wij regelen het met de fabrikant.</li>
<li><b>Installatie en gebruik.</b> Volg de handleiding. Thuisbatterijen waarbij dat staat, sluit een erkend installateur aan. Stekkerbatterijen leveren via een stopcontact maximaal 800 W terug.</li>
<li><b>Aansprakelijkheid.</b> We zijn niet aansprakelijk voor schade door verkeerde installatie of gebruik in strijd met de handleiding, behalve bij opzet of grove schuld van onze kant.</li>
<li><b>Herroeping en retour.</b> Je mag binnen 14 dagen na ontvangst zonder opgave van reden afzien van de koop. Gebruik de <a href=\"" . u('herroeping') . "#retour\">herroepingsknop</a> of het <a href=\"" . u('modelformulier') . "\">modelformulier</a>. Als je gebruikmaakt van het herroepingsrecht, dien je:<ul>
<li>zorgvuldig om te gaan met de ontvangen zaken en de verpakking daarvan. Je mag het product alleen uitpakken of gebruiken in de mate die nodig is om de aard, de kenmerken en de werking ervan vast te stellen. Ga je er op een andere manier mee om, dan ben je aansprakelijk voor de waardevermindering die daardoor ontstaat, tenzij wij je niet voor of bij het sluiten van de overeenkomst alle wettelijk verplichte informatie over het herroepingsrecht hebben gegeven;</li>
<li>na melding van retourzending het product binnen 14 dagen retour te sturen. De rechtstreekse kosten van het terugzenden zijn voor jouw rekening; dat vertellen we je voor de aankoop;</li>
<li>het product zoveel mogelijk terug te sturen met alle geleverde toebehoren, in de originele staat en verpakking, en volgens de redelijke en duidelijke instructies die wij je geven.</li></ul>
<b>Een batterij retour.</b> Een lithiumbatterij is gevaarlijke stof en mag niet met de gewone post. Wij laten hem ophalen door een gespecialiseerde vervoerder. De rechtstreekse kosten van het terugsturen zijn voor jouw rekening; dat is ongeveer $ret. Laat de batterij het liefst ongebruikt en in de originele verpakking.<br>
<b>Terugbetaling.</b> Wij betalen het volledige orderbedrag, inclusief de oorspronkelijke verzendkosten, binnen 14 dagen na je herroeping terug, via dezelfde betaalmethode die je hebt gebruikt, tenzij je uitdrukkelijk met iets anders instemt. We mogen wachten met terugbetalen tot we het product terug hebben of tot je hebt aangetoond dat je het hebt teruggestuurd, als dat eerder is.</li>
<li><b>Klachten.</b> Mail naar $mail. We reageren binnen 14 dagen. Zie ook <a href=\"" . u('klachten') . "\">klachten</a>." . ($wwk ? " Komen we er samen niet uit, dan kun je je geschil aanmelden voor bemiddeling via <a href=\"$wwkGeschil\" rel=\"noopener\">WebwinkelKeur</a>." : " Komen we er samen niet uit, dan kun je naar de bevoegde rechter.") . "</li>
<li><b>Recht.</b> Nederlands recht is van toepassing.</li></ol>"];
        break;
    case 'privacy':
        $T = $en ? ['Privacy', "<p class=\"lead\">We only collect what we need to deliver your order, and we never sell it.</p>$id
<h2>What and why</h2><ul><li><b>Order:</b> name, address, email, phone, delivery details and order. Needed to perform the contract.</li>
<li><b>Payment:</b> handled by Mollie B.V. We receive the payment status, not your bank details.</li>
<li><b>Visitor statistics:</b> we count visits without cookies. We do not store IP addresses; we only keep totals per day, such as which pages are viewed and from which country.</li>
<li><b>Delivery:</b> we use your name, address, phone and email only to agree the delivery moment and deliver your order. If a carrier brings it, we share only what they need for that.</li>
<li><b>Offers newsletter:</b> only your email address, only with your consent (double opt-in). Unsubscribe via the link in every email.</li></ul>
<h2>How long</h2><p>Order data: 7 years (tax obligation). Newsletter: until you unsubscribe.</p>
<h2>Your rights</h2><ul><li><b>Access:</b> you may see which data we hold about you.</li><li><b>Rectification:</b> you may have incorrect data corrected.</li><li><b>Erasure:</b> you may have your data deleted, unless we must keep it by law.</li><li><b>Restriction:</b> you may ask us to temporarily use your data less.</li><li><b>Portability:</b> you may receive your data in a common format.</li><li><b>Objection and other rights:</b> you may object to how we use your data.</li></ul><p>Email $mail; we respond within one month. You can also complain to the Autoriteit Persoonsgegevens.</p>" . ($wwk ? "<h2>Reviews</h2><p>After your order you receive an invitation to write a review. For this we share your name, email address, phone number, order number and ordered products with WebwinkelKeur, which manages the reviews independently.</p>" : "") . "
<h2>Security</h2><p>The site runs on HTTPS, data is stored on a server in the EU (Hostinger) and only we have access.</p>"]
        : ['Privacy', "<p class=\"lead\">We verzamelen alleen wat nodig is om je bestelling te leveren, en we verkopen niets door.</p>$id
<h2>Wat en waarom</h2><ul><li><b>Bestelling:</b> naam, adres, e-mail, telefoon, bezorggegevens en bestelling. Nodig om de koop uit te voeren.</li>
<li><b>Betaling:</b> loopt via Mollie B.V. Wij krijgen de status van de betaling, niet je bankgegevens.</li>
<li><b>Bezoekersstatistieken:</b> we tellen bezoeken zonder cookies. We bewaren geen IP-adressen, alleen totalen per dag, zoals welke pagina's bekeken worden en uit welk land.</li>
<li><b>Bezorging:</b> we gebruiken naam, adres, telefoon en e-mail alleen om een aflevermoment af te spreken en je bestelling af te leveren. Brengt een vervoerder hem, dan delen we alleen wat die daarvoor nodig heeft.</li>
<li><b>Nieuwsbrief over acties:</b> alleen je e-mailadres, alleen met je toestemming (dubbele bevestiging). Afmelden via de link in elke mail.</li></ul>
<h2>Hoe lang</h2><p>Bestelgegevens: 7 jaar (fiscale bewaarplicht). Nieuwsbrief: tot je je afmeldt.</p>
<h2>Jouw rechten</h2><ul><li><b>Inzage:</b> je mag zien welke gegevens we van je hebben.</li><li><b>Rectificatie:</b> je mag onjuiste gegevens laten verbeteren.</li><li><b>Verwijdering:</b> je mag je gegevens laten wissen, behalve wat we wettelijk moeten bewaren.</li><li><b>Beperking:</b> je mag vragen je gegevens tijdelijk minder te gebruiken.</li><li><b>Overdraagbaarheid:</b> je mag je gegevens in een gangbaar bestand krijgen.</li><li><b>Bezwaar en overige rechten:</b> je mag bezwaar maken tegen hoe we je gegevens gebruiken.</li></ul><p>Mail naar $mail; we reageren binnen een maand. Je kunt ook klagen bij de Autoriteit Persoonsgegevens.</p>" . ($wwk ? "<h2>Reviews</h2><p>Na je bestelling krijg je een uitnodiging om een review te schrijven. Daarvoor delen we je naam, e-mailadres, telefoonnummer, bestelnummer en bestelde producten met WebwinkelKeur, dat de reviews onafhankelijk beheert.</p>" : "") . "
<h2>Beveiliging</h2><p>De site draait op HTTPS, gegevens staan op een server in de EU (Hostinger) en alleen wij hebben toegang.</p>"];
        break;
    case 'klachten':
        $T = $en ? ['Complaints', "<p class=\"lead\">Something can always go differently than planned. Please let us know first by emailing $mail" . ($s['phone'] ? ' or calling ' . h($s['phone']) : '') . ". We respond within 14 days.</p>" . ($wwk ? "<p>If this does not lead to a solution, you can submit your dispute for mediation via WebwinkelKeur: <a href=\"$wwkGeschil\" rel=\"noopener\">$wwkGeschil</a>.</p>" : "<p>If this does not lead to a solution, you can go to the competent court.</p>") . $id]
                 : ['Klachten', "<p class=\"lead\">Het kan altijd voorkomen dat er iets niet helemaal gaat zoals gepland. We raden je aan om klachten eerst bij ons te melden door te mailen naar $mail" . ($s['phone'] ? ' of te bellen naar ' . h($s['phone']) : '') . ". We reageren binnen 14 dagen.</p>" . ($wwk ? "<p>Leidt dit niet tot een oplossing, dan kun je je geschil aanmelden voor bemiddeling via WebwinkelKeur: <a href=\"$wwkGeschil\" rel=\"noopener\">$wwkGeschil</a>.</p>" : "<p>Leidt dit niet tot een oplossing, dan kun je naar de bevoegde rechter.</p>") . $id];
        break;
    case 'modelformulier':
        require_once dirname(__DIR__) . '/modelform.php';
        $pdf = u('modelformulier/pdf');
        $T = $en ? ['Model withdrawal form', "<p class=\"lead\">Want to withdraw from your purchase by email or post? You may use this form. Online is quicker: use the <a href=\"" . u('herroeping') . "#retour\">withdrawal form on our site</a>.</p><p><a class=\"btn btn-amber\" href=\"$pdf\" download>Download as PDF</a></p>" . modelform_html(true) . "<p>Send the completed form to $mail or by post to the return address on the <a href=\"" . u('herroeping') . "\">withdrawal page</a>.</p>"]
                 : ['Modelformulier voor herroeping', "<p class=\"lead\">Wil je per e-mail of post afzien van je aankoop? Dan mag je dit formulier gebruiken. Online gaat sneller: gebruik het <a href=\"" . u('herroeping') . "#retour\">herroepingsformulier op onze site</a>.</p><p><a class=\"btn btn-amber\" href=\"$pdf\" download>Download als PDF</a></p>" . modelform_html(false) . "<p>Stuur het ingevulde formulier naar $mail of per post naar het retouradres op de <a href=\"" . u('herroeping') . "\">herroepingspagina</a>.</p>"];
        break;
    case 'cookies':
        $T = $en ? ['Cookies', "<p class=\"lead\">wattpack uses no tracking cookies and no advertising cookies, and shares nothing with Google, Meta or anyone else. That is why we do not ask for permission.</p>
<table class=\"ctable\"><thead><tr><th>Name</th><th>Purpose</th><th>Lifetime</th></tr></thead><tbody>
<tr><td>wp_sess</td><td>Keeps your cart and protects forms (functional, necessary)</td><td>until you close the browser</td></tr>
<tr><td>wp_cookie_ok</td><td>Remembers that you closed the cookie notice (stored in your browser)</td><td>1 year</td></tr>
<tr><td>wp_camp</td><td>Only if you arrive through one of our ads: the name of that campaign, so we can count which ad leads to orders. Nothing about you, not shared with anyone (stored in your browser)</td><td>30 days</td></tr></tbody></table>
<p>Fonts and images are served from our own server. Only during payment you go to Mollie, which has its own <a href=\"https://www.mollie.com/privacy\" rel=\"noopener\">privacy and cookie policy</a>.</p>"]
        : ['Cookies', "<p class=\"lead\">wattpack gebruikt geen trackingcookies en geen advertentiecookies, en deelt niets met Google, Meta of andere partijen. Daarom vragen we ook geen toestemming.</p>
<table class=\"ctable\"><thead><tr><th>Naam</th><th>Doel</th><th>Bewaartijd</th></tr></thead><tbody>
<tr><td>wp_sess</td><td>Onthoudt je winkelmand en beveiligt formulieren (functioneel, noodzakelijk)</td><td>tot je de browser sluit</td></tr>
<tr><td>wp_cookie_ok</td><td>Onthoudt dat je de cookiemelding hebt gesloten (opgeslagen in je browser)</td><td>1 jaar</td></tr>
<tr><td>wp_camp</td><td>Alleen als je via een advertentie van ons binnenkomt: de naam van die campagne, zodat wij kunnen tellen welke advertentie tot bestellingen leidt. Niets over jou, niet gedeeld met anderen (opgeslagen in je browser)</td><td>30 dagen</td></tr></tbody></table>
<p>Lettertypes en afbeeldingen komen van onze eigen server. Alleen tijdens het betalen ga je naar Mollie, dat een eigen <a href=\"https://www.mollie.com/nl/privacy\" rel=\"noopener\">privacy- en cookiebeleid</a> heeft.</p>"];
        break;
    }
    page_head($T[0] . ' · wattpack', '', 'p-page');
    echo '<section class="band light page"><div class="wrap narrow prose"><h1>' . h($T[0]) . '</h1>' . $T[1];
    if (!$s['kvk'] && in_array($page, ['voorwaarden', 'herroeping', 'over-ons', 'contact'], true)) echo '<p class="note">' . t('legal_pending') . '</p>';
    echo '</div></section>';
    page_foot();
}
