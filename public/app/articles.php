<?php
/* Kennisbank. Feiten gecontroleerd in december 2026; bronnen staan per artikel. */
return (require __DIR__ . '/articles_r7.php') + [
'wat-levert-een-batterij-op' => [
 'photo' => 'dak',
 'src' => [
  ['Rijksoverheid: salderingsregeling', 'https://www.rijksoverheid.nl/onderwerpen/energie-thuis/salderingsregeling'],
  ['Consumentenbond: thuisaccu', 'https://www.consumentenbond.nl/zonnepanelen/thuisaccu'],
 ],
 'nl' => ['Wat levert een thuisbatterij op?', 'Tot eind 2026 levert een batterij weinig op, omdat je teruggeleverde stroom mag wegstrepen. Vanaf 2027 verandert dat. Zo reken je het na.', <<<'HTML'
<h2>Tot en met 2026: salderen</h2>
<p>Met de salderingsregeling mag je de stroom die je teruglevert wegstrepen tegen de stroom die je afneemt. Het net werkt dan als een gratis batterij. Een echte batterij voegt in die situatie financieel weinig toe.</p>
<h2>Vanaf 1 januari 2027: salderen stopt</h2>
<p>Vanaf 1 januari 2027 stopt salderen. Voor stroom die je teruglevert krijg je dan een terugleververgoeding van je energieleverancier. Tot 2030 moet die minimaal 50% van het kale leveringstarief zijn (de stroomprijs zonder belastingen). Leveranciers mogen daarnaast terugleverkosten rekenen, maar alleen de kosten die ze echt maken. Per saldo kan terugleveren dus weinig opleveren, of zelfs geld kosten.</p>
<p>Stroom die je zelf opwekt en direct zelf gebruikt, is wél vrij van energiebelasting en terugleverkosten. Daar zit de winst van een batterij: je bewaart je zonnestroom van overdag en gebruikt hem 's avonds zelf, in plaats van hem goedkoop terug te leveren en later duur terug te kopen.</p>
<h2>Een rekenvoorbeeld</h2>
<p>Stel: je betaalt ongeveer € 0,27 per kWh en krijgt ongeveer € 0,05 per kWh voor teruglevering. Elke kWh die je zelf gebruikt in plaats van teruglevert, scheelt dan zo'n € 0,22.</p>
<ul>
<li>Een batterij van 5 kWh gebruik je in de praktijk voor ongeveer 4,5 kWh (de bruikbare capaciteit is meestal 85 tot 90% van wat op de doos staat).</li>
<li>Bij het laden en ontladen gaat ongeveer 10 tot 15% verloren.</li>
<li>In de zomer is de batterij bijna elke dag vol, in de winter vaak niet. Reken met ongeveer 250 nuttige dagen per jaar.</li>
</ul>
<p>Dan kom je uit op ongeveer 250 × 4 kWh = 1.000 kWh per jaar die je zelf gebruikt, en dus rond de € 200 per jaar. Dit is een voorbeeld, geen belofte: jouw uitkomst hangt af van je stroomprijs, je vergoeding, je panelen en wanneer je stroom gebruikt.</p>
<h2>Met een dynamisch contract</h2>
<p>Met een dynamisch energiecontract verandert de stroomprijs elk uur. Een batterij kan dan laden als stroom goedkoop is en ontladen als hij duur is. Hoeveel dat oplevert, hangt af van de prijsverschillen op de dag. Die zijn niet elke dag even groot.</p>
<h2>Hoe groot moet hij zijn?</h2>
<p>De Consumentenbond adviseert als richtlijn een batterij van 60 tot 80% van je dagelijkse stroomverbruik. Een grotere batterij die nooit vol raakt, verdient zich langzamer terug.</p>
HTML],
 'en' => ['What does a home battery save?', 'Until the end of 2026 a battery saves little, because you can offset the power you feed back. From 2027 that changes. Here is how to work it out.', <<<'HTML'
<h2>Until the end of 2026: net metering</h2>
<p>Under the Dutch net metering scheme (salderen) you may offset the power you feed back against the power you take from the grid. The grid then acts as a free battery, so a real battery adds little financially.</p>
<h2>From 1 January 2027: net metering ends</h2>
<p>Net metering ends on 1 January 2027. For power you feed back, your supplier then pays a feed-in compensation. Until 2030 this must be at least 50% of the bare supply tariff (the electricity price without taxes). Suppliers may also charge feed-in costs, but only the costs they actually incur. On balance, feeding back may earn little or even cost money.</p>
<p>Power you generate and use yourself is free of energy tax and feed-in costs. That is where a battery earns its keep: you store your daytime solar power and use it in the evening, instead of selling it cheaply and buying it back at full price.</p>
<h2>An example</h2>
<p>Say you pay about €0.27 per kWh and get about €0.05 per kWh for feeding back. Every kWh you use yourself instead of feeding back saves about €0.22.</p>
<ul>
<li>A 5 kWh battery gives you about 4.5 kWh in practice (usable capacity is usually 85 to 90% of the stated figure).</li>
<li>About 10 to 15% is lost when charging and discharging.</li>
<li>In summer the battery is full almost every day, in winter often not. Count on about 250 useful days a year.</li>
</ul>
<p>That comes to about 250 × 4 kWh = 1,000 kWh a year used yourself, so roughly €200 a year. This is an example, not a promise: your result depends on your electricity price, your compensation, your panels and when you use power.</p>
<h2>With a dynamic contract</h2>
<p>With a dynamic energy contract the price changes every hour. A battery can then charge when power is cheap and discharge when it is expensive. How much that earns depends on the daily price differences, which vary.</p>
<h2>How big should it be?</h2>
<p>The Dutch consumer association suggests a battery of 60 to 80% of your daily electricity use as a guideline. A bigger battery that never gets full pays back more slowly.</p>
HTML],
],
'ac-of-dc' => [
 'photo' => 'huis',
 'src' => [
  ['Bobex: AC- of DC-thuisbatterij', 'https://www.bobex.be/nl-be/thuisbatterij/soorten/ac/'],
  ['SolarEdge: DC-coupled vs. AC-coupled batteries', 'https://www.solaredge.com/aus/for-home/info-centre/batteries/dc-vs-ac-coupled-batteries'],
 ],
 'nl' => ['AC of DC: welke koppeling past bij jou?', 'Zonnepanelen en batterijen werken op een andere soort stroom dan je huis. Waar de batterij zit, maakt uit voor je keuze. Simpel uitgelegd.', <<<'HTML'
<h2>Eerst: twee soorten stroom</h2>
<p>Zonnepanelen en batterijen werken op <b>gelijkstroom</b> (DC). Je huis en je apparaten werken op <b>wisselstroom</b> (AC), de stroom uit het stopcontact. Een <b>omvormer</b> zet de ene soort om in de andere. Meer daarover lees je in <a href="/nl/kennis/thuisbatterij-en-omvormer">Thuisbatterij zonder stekker: waarom zit er een omvormer bij?</a></p>
<h2>AC-gekoppeld: de batterij hangt aan je huisnet</h2>
<p>De batterij hangt aan de stroom in je huis, net als een gewoon apparaat. Hij heeft een eigen omvormer.</p>
<ul>
<li>Werkt naast elke installatie met zonnepanelen die je al hebt.</li>
<li>Je hoeft je omvormer van de zonnepanelen niet te vervangen.</li>
<li>Bijna alle stekkerbatterijen werken zo: stekker in het stopcontact.</li>
<li>Nadeel: de stroom wordt vaker omgezet. Elke keer gaat er een klein beetje verloren.</li>
</ul>
<h2>DC-gekoppeld: de batterij zit direct aan de zonnepanelen</h2>
<p>De stroom van je panelen gaat meteen de batterij in, zonder eerst omgezet te worden. Dat gaat meestal via een <b>hybride omvormer</b>: één kastje voor panelen en batterij samen.</p>
<ul>
<li>Minder omzetten, dus iets minder verlies.</li>
<li>Handig bij nieuwe zonnepanelen, of als je omvormer toch oud is.</li>
<li>Meestal geplaatst door een installateur.</li>
</ul>
<h2>Stekkerbatterijen met een ingang voor zonnepanelen</h2>
<p>Sommige stekkerbatterijen hebben een eigen ingang voor zonnepanelen. Je sluit dan een paar panelen direct op de batterij aan, zonder los kastje. Bij ons herken je ze aan het label <b>Zonnepanelen direct</b>.</p>
<h2>Wat kies je?</h2>
<p>Heb je al zonnepanelen met een omvormer die nog jaren mee kan? Kies dan AC-gekoppeld, dat is het makkelijkst. Leg je nieuwe panelen, of is je omvormer oud? Dan is DC-gekoppeld met een hybride omvormer het overwegen waard.</p>
HTML],
 'en' => ['AC or DC: which coupling suits you?', 'Solar panels produce direct current (DC), your home runs on alternating current (AC). Where the battery sits in between matters for your choice.', <<<'HTML'
<h2>AC-coupled</h2>
<p>An AC-coupled battery connects to your home's wiring, like any appliance. It has its own inverter that converts AC to DC for storage, and back again when you use the power.</p>
<ul>
<li>Works alongside any existing solar installation, including micro-inverters.</li>
<li>No need to replace your current inverter.</li>
<li>Almost all plug-in batteries are AC-coupled: you plug them into a socket.</li>
<li>Downside: the power is converted more often, and each conversion loses a little.</li>
</ul>
<h2>DC-coupled</h2>
<p>A DC-coupled battery sits on the direct-current side, usually via a hybrid inverter. Power from your panels goes straight into the battery and is only converted when you use it.</p>
<ul>
<li>Fewer conversions, so slightly lower losses.</li>
<li>Makes sense for a new installation, or when your inverter is due for replacement anyway.</li>
<li>Usually installed by an installer.</li>
</ul>
<h2>Plug-in batteries with a solar input?</h2>
<p>Some plug-in batteries have their own solar input. You connect a few panels directly to the battery, without a separate inverter, and that power is stored as DC. In our shop these batteries carry the <b>Solar direct</b> label.</p>
<h2>Which should you choose?</h2>
<p>Already have panels and an inverter with years of life left? AC-coupled is usually simplest. Installing new panels, or replacing your inverter? Then a DC solution with a hybrid inverter is worth considering.</p>
HTML],
],
'stroomuitval' => [
 'photo' => 'meterkast',
 'src' => [
  ['Consumentenbond: thuisaccu', 'https://www.consumentenbond.nl/zonnepanelen/thuisaccu'],
 ],
 'nl' => ['Wat doet een batterij bij stroomuitval?', 'Veel mensen denken dat een thuisbatterij bij een stroomstoring automatisch het huis van stroom voorziet. Dat klopt meestal niet. Zo zit het.', <<<'HTML'
<h2>Standaard: de batterij gaat ook uit</h2>
<p>Een batterij die aan het stroomnet hangt, moet bij een storing stoppen met terugleveren. Dat is een veiligheidseis: monteurs die aan het net werken, mogen niet onverwacht onder spanning komen te staan. Zonder extra voorziening valt je huis bij een storing dus ook uit, met batterij en al.</p>
<h2>Noodstroom: twee vormen</h2>
<ul>
<li><b>Een eigen noodstroom-stopcontact.</b> Sommige batterijen hebben een stopcontact op het apparaat zelf. Valt de stroom uit, dan steek je daar bijvoorbeeld je koelkast, router of een lamp in.</li>
<li><b>Noodstroom voor (een deel van) je huis.</b> Een installateur plaatst een schakeling die je huis, of een paar groepen, bij een storing loskoppelt van het net en op de batterij laat draaien. Dat kan alleen met batterijen die daarvoor geschikt zijn.</li>
</ul>
<p>Noodstroom is dus niet standaard. Bij ons herken je geschikte batterijen aan het label <b>Noodstroom</b>.</p>
<h2>Hoe lang hou je het vol?</h2>
<p>Dat hangt af van wat je aansluit. Een koelkast gebruikt gemiddeld zo'n 100 watt, een router ongeveer 10 watt. Met 2 kWh in de batterij kom je daar ruim een dag mee. Een waterkoker of inductiekookplaat vraagt veel meer vermogen dan een stekkerbatterij kan leveren.</p>
<h2>Tip: houd een reserve</h2>
<p>In de app van de meeste batterijen kun je instellen dat hij nooit helemaal leeg gaat, bijvoorbeeld 10 of 20%. Dan heb je bij een storing altijd iets achter de hand.</p>
<p>Goed om te weten: in Nederland valt de stroom zelden en meestal kort uit. Noodstroom is dus een prettige extra, maar meestal geen reden om een grotere batterij te kopen.</p>
HTML],
 'en' => ['What does a battery do during a power cut?', 'Many people think a home battery automatically powers the house during an outage. Usually it does not. Here is how it works.', <<<'HTML'
<h2>By default: the battery goes off too</h2>
<p>A grid-connected battery must stop feeding power during an outage. That is a safety requirement: engineers working on the grid must not be surprised by live wires. Without extra equipment your home goes dark during an outage, battery and all.</p>
<h2>Backup power: two forms</h2>
<ul>
<li><b>A backup socket on the battery.</b> Some batteries have a socket on the unit itself. During an outage you plug in, for example, your fridge, router or a lamp.</li>
<li><b>Backup for (part of) your home.</b> An installer fits a switch that disconnects your home, or a few circuits, from the grid during an outage and runs them on the battery. This only works with batteries designed for it.</li>
</ul>
<p>So backup is not standard. In our shop, suitable batteries carry the <b>Backup</b> label.</p>
<h2>How long will it last?</h2>
<p>That depends on what you connect. A fridge uses around 100 watts on average, a router about 10 watts. With 2 kWh in the battery that lasts well over a day. A kettle or induction hob needs far more power than a plug-in battery can deliver.</p>
<h2>Tip: keep a reserve</h2>
<p>In most battery apps you can set a minimum charge, such as 10 or 20%. That way you always have something in reserve during an outage.</p>
<p>Good to know: in the Netherlands power cuts are rare and usually short. Backup is a nice extra, but rarely a reason to buy a bigger battery.</p>
HTML],
],
'installatiekosten' => [
 'photo' => 'installateur',
 'src' => [
  ['Homedeal: kosten thuisbatterij', 'https://homedeal.nl/thuisbatterij/kosten-thuisbatterij/'],
  ['Consumentenbond: thuisaccu', 'https://www.consumentenbond.nl/zonnepanelen/thuisaccu'],
  ['RVO: registreer uw batterijsysteem', 'https://www.rvo.nl/onderwerpen/netcongestie/registreer-uw-batterijsysteem'],
 ],
 'nl' => ['Wat kost de installatie van een batterij?', 'Een stekkerbatterij zet je zelf neer. Een thuisbatterij laat je aansluiten. Wat kost dat, en waar hangt het van af?', <<<'HTML'
<h2>Stekkerbatterij: geen installateur nodig</h2>
<p>Een stekkerbatterij sluit je zelf aan op een stopcontact. Installatiekosten zijn er dan niet. Let wel op:</p>
<ul>
<li>Gebruik een vast stopcontact, nooit een verlengsnoer of stekkerdoos.</li>
<li>Via een stopcontact is de batterij begrensd op 800 watt.</li>
<li>Wil je meer vermogen, zoals bij sommige modellen tot 2,5 kW? Dan heb je een eigen groep in de meterkast nodig. Die laat je aanleggen door een installateur; vraag vooraf een prijs.</li>
</ul>
<h2>Thuisbatterij: reken op € 800 tot € 1.500</h2>
<p>Voor het aansluiten van een thuisbatterij rekenen installateurs gemiddeld tussen de € 800 en € 1.500. Wat het precies wordt, hangt af van:</p>
<ul>
<li>hoeveel ruimte er in je meterkast is, en of er een extra groep of aardlekschakelaar bij moet;</li>
<li>of je een 1-fase of 3-fase aansluiting hebt;</li>
<li>of je bestaande omvormer blijft of vervangen wordt door een hybride omvormer;</li>
<li>of je noodstroom wilt voor (een deel van) je huis;</li>
<li>de afstand tussen batterij en meterkast, en of de batterij aan de muur moet.</li>
</ul>
<p>De Consumentenbond noemt voor een vaste thuisbatterij een totaal van ongeveer € 4.000 tot € 6.000, inclusief installatie en btw. Dat verschilt per merk en capaciteit.</p>
<h2>Vergeet niet: aanmelden</h2>
<p>Meld je batterij na plaatsing aan op energieleveren.nl. Dat is verplicht en gratis, ook voor een stekkerbatterij.</p>
<h2>Hoe werkt het bij wattpack?</h2>
<p>Wij leveren de batterij bij je thuis. De installatie van een thuisbatterij spreek je zelf af met een installateur in de buurt. Vraag gerust een paar offertes op, met het type batterij erbij. Bij elke batterij staat in onze winkel of er een installateur nodig is.</p>
HTML],
 'en' => ['What does battery installation cost?', 'You set up a plug-in battery yourself. A home battery needs an installer. What does that cost, and what does it depend on?', <<<'HTML'
<h2>Plug-in battery: no installer needed</h2>
<p>You connect a plug-in battery yourself to a wall socket, so there are no installation costs. Mind the following:</p>
<ul>
<li>Use a fixed wall socket, never an extension cord or power strip.</li>
<li>Through a socket the battery is capped at 800 watts.</li>
<li>Want more power, such as up to 2.5 kW on some models? Then you need a dedicated circuit in your consumer unit, fitted by an installer. Ask for a price first.</li>
</ul>
<h2>Home battery: expect €800 to €1,500</h2>
<p>Installers charge on average between €800 and €1,500 to connect a home battery. The exact cost depends on:</p>
<ul>
<li>how much room there is in your consumer unit, and whether an extra circuit or RCD is needed;</li>
<li>whether you have a single-phase or three-phase connection;</li>
<li>whether your current inverter stays or is replaced by a hybrid inverter;</li>
<li>whether you want backup power for (part of) your home;</li>
<li>the distance between battery and consumer unit, and whether it is wall-mounted.</li>
</ul>
<p>The Dutch consumer association puts a fixed home battery at roughly €4,000 to €6,000 in total, including installation and VAT. That varies by brand and capacity.</p>
<h2>Don't forget: register it</h2>
<p>Register your battery at energieleveren.nl after installation. This is mandatory and free, also for a plug-in battery.</p>
<h2>How does it work at wattpack?</h2>
<p>We deliver the battery to your home. You arrange installation of a home battery yourself with a local installer. Feel free to ask for a few quotes, mentioning the battery type. Every battery in our shop shows whether it needs an installer.</p>
HTML],
],
];
