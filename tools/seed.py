#!/usr/bin/env python3
"""Bouwt app/seed/products.json en suppliers.json voor wattpack.
Bronnen (opgehaald 7-12-2026): apexpowersupplies.com (collecties residentieel/thuisbatterijen),
natec.com/nl/batterijen en natec.com/drempelleveringen, 123accu.nl, anwb.nl, slimster.nl.
Teksten zijn eigen formuleringen; geen productteksten van leveranciers overgenomen."""
import json, os, re

D = "2026-12-07"
APEX_CDN = "https://cdn.shopify.com/s/files/1/0956/2203/7891/files/"
A = "https://apexpowersupplies.com/products/"
N = "https://natec.com/nl/product/"
ACCU = "https://www.123accu.nl/"

def comp(shop, price, url, date=D, note=""):
    return {"shop": shop, "price": price, "url": url, "date": date, "note": note}

def apex(handle, imgs=(), sku=""):
    return {"supplier": "apex", "sku": sku, "ref": handle, "url": A + handle, "buy_ex": None,
            "smart_delivery": False, "images": [APEX_CDN + i for i in imgs]}

def natec(slug, sku="", sd=False, imgs=()):
    return {"supplier": "natec", "sku": sku, "ref": slug, "url": (N + slug + "/") if slug else "https://natec.com/drempelleveringen/",
            "buy_ex": None, "smart_delivery": sd, "images": list(imgs)}

P = []
def add(id, brand, name, type, **k):
    p = {"id": id, "brand": brand, "name": name, "type": type,
         "func": k.get("func", ""), "system": k.get("system", ""),
         "cap_kwh": k.get("cap"), "max_kwh": k.get("max"), "power_w": k.get("pw"), "socket_w": k.get("sock"),
         "plugin": k.get("plugin", False), "installer": k.get("inst", False), "phase": k.get("phase", ""),
         "ip": k.get("ip", ""), "chem": k.get("chem", "LFP" if type in ("stekker", "thuis", "uitbreiding") else ""),
         "cycles": k.get("cyc"), "warranty_y": k.get("war"), "backup": k.get("backup", False),
         "weight_kg": k.get("kg"), "expansion_for": k.get("exp_for", ""), "expansion_id": k.get("exp_id", ""),
         "max_units": k.get("units"),
         "intro_nl": k.get("nl", ""), "intro_en": k.get("en", ""),
         "offers": k.get("offers", []), "comp": k.get("comp", []),
         "price": k.get("price"), "price_note": "voorstel: gelijk aan laagste gevonden winkelprijs, controleer" if k.get("price") else "",
         "visible": k.get("vis", True), "in_calc": k.get("calc", False), "featured": k.get("feat", False),
         "images": [], "cover": 0, "updated": D}
    P.append(p)

# ---------------- STEKKERBATTERIJEN (plug-in) ----------------
add("marstek-venus-e-3", "Marstek", "Venus E 3.0 (5,12 kWh)", "stekker", system="marstek-venus-e3",
    cap=5.12, max=46, pw=2500, sock=800, plugin=True, ip="IP65", war=10, backup=False, kg=58, exp_id="", units=None,
    nl="Veel opslag voor je geld: 5,12 kWh in één kast, aan de muur of op de vloer. Via het stopcontact levert hij tot 800 W; met een eigen groep tot 2,5 kW.",
    en="A lot of storage for the money: 5.12 kWh in one unit, wall or floor mounted. Up to 800 W through a socket, up to 2.5 kW on a dedicated circuit.",
    offers=[apex("marstek-venus-e-5-12-v3-0", ["marstek-venus-e-5-12-v3-0_main_679ad5b6-a8fa-48b4-b406-e5a5288701fa.png", "marstek-venus-e-5-12-v3-0_back_038804ca-d746-4885-8d8c-f03758acd879.png"]),
            natec("marstek-venus-e-512-kwh", "6069-0010", True, ["https://natec.com/wp-content/uploads/2025/04/9374-e1761569809993.png"])],
    comp=[comp("123accu.nl", 1099, ACCU + "Marstek-Venus-E-3-0-5-12-kWh-plug-in-thuisbatterij-i57624.html")],
    price=1099, calc=True, feat=True)
add("marstek-venus-e-mini", "Marstek", "Venus E Mini (2 kWh)", "stekker", system="marstek-mini",
    cap=2.0, max=6, sock=800, plugin=True, war=10, units=3,
    nl="Dunne batterij voor aan de wand. Past in een appartement of kleine woning en is uit te breiden tot 6 kWh.",
    en="Slim wall-mounted battery. Fits an apartment or small home and expands to 6 kWh.",
    offers=[natec("marstek-venus-e-mini", imgs=["https://natec.com/wp-content/uploads/2026/10/23883e9c-3342-4358-9f31-cc6a85d6241a.png"])],
    comp=[comp("123accu.nl", 639, ACCU + "Marstek-Venus-E-Mini-2-kWh-plug-in-thuisbatterij-i59880.html"),
          comp("123accu.nl (set 4 kWh)", 1249, ACCU + "Marstek-Venus-E-Mini-4-kWh-plug-in-thuisbatterij-set-i59881.html", note="set van 2")],
    price=639, calc=True)
add("marstek-venus-e-4", "Marstek", "Venus E 4.0 (5 kWh)", "stekker", system="marstek-e4",
    cap=5.0, max=15, pw=3000, sock=800, plugin=True, cyc=10000, war=10, backup=True, units=3,
    nl="Nieuwe generatie: lichter, met noodstroom voor het hele huis (met SmartBox) en uit te breiden tot 15 kWh.",
    en="New generation: lighter, whole-home backup (with SmartBox) and expandable to 15 kWh.",
    offers=[natec("marstek-venus-e-4-0", imgs=["https://natec.com/wp-content/uploads/2026/10/图1-Bewerkt.png"])],
    comp=[comp("123accu.nl", 1699, ACCU + "Marstek-Venus-E-4-0-5-kWh-plug-in-thuisbatterij-i59883.html")],
    price=1699, calc=True)
add("marstek-venus-e-max", "Marstek", "Venus E Max (10 kWh)", "stekker", system="marstek-max",
    cap=10.0, max=30, pw=3600, sock=800, plugin=True, war=10, backup=True, units=3,
    nl="10 kWh in één unit, voor huishoudens met een warmtepomp, auto of veel panelen. Tot drie units parallel.",
    en="10 kWh in one unit, for homes with a heat pump, EV or many panels. Up to three units in parallel.",
    offers=[natec("marstek-venus-e-max", imgs=["https://natec.com/wp-content/uploads/2026/10/fee1697e-1efb-4501-aae7-3d97972c3224.png"])],
    comp=[comp("123accu.nl", 2499, ACCU + "Marstek-Venus-E-Max-10-kWh-plug-in-thuisbatterij-i59886.html")],
    price=2499, calc=True)
add("marstek-venus-c", "Marstek", "Venus C (2,56 kWh)", "stekker", system="marstek-c",
    cap=2.56, sock=800, plugin=True, war=10,
    nl="Instapmodel van Marstek met 2,56 kWh opslag.", en="Marstek entry model with 2.56 kWh of storage.",
    offers=[natec("marstek-venus-c-25kwh", imgs=["https://natec.com/wp-content/uploads/2025/04/Marstek-Venus-C-25kWh-marge-1.png"])],
    vis=False)
add("zendure-solarflow-2400-ac-plus", "Zendure", "SolarFlow 2400 AC+ (2,4 kWh)", "stekker", system="zendure-2400acplus",
    cap=2.4, max=16.8, pw=2400, sock=800, plugin=True, ip="IP65", cyc=6000, exp_id="zendure-ab3000l", units=6,
    nl="Compacte basis met 2,4 kWh die meegroeit: met AB3000L-modules tot 16,8 kWh. Werkt achter je bestaande omvormer.",
    en="Compact 2.4 kWh base that grows with you: up to 16.8 kWh with AB3000L modules. Works behind your existing inverter.",
    offers=[natec("solarflow-2400", imgs=["https://natec.com/wp-content/uploads/2026/02/2400AC右KV-scaled.png"])],
    comp=[comp("anwb.nl", 819, "https://www.anwb.nl/webwinkel/p/252181/zendure-solarflow-2400-ac-thuisbatterij", date="2026-12-06", note="tijdelijk € 795")],
    price=819, calc=True, feat=True)
add("zendure-ab3000l", "Zendure", "AB3000L uitbreidingsbatterij (2,88 kWh)", "uitbreiding", system="zendure-2400acplus",
    cap=2.88, exp_for="zendure-solarflow-2400-ac-plus",
    nl="Extra batterij voor de SolarFlow 2400 AC+. Elke module voegt 2,88 kWh toe.", en="Extra battery for the SolarFlow 2400 AC+. Each module adds 2.88 kWh.",
    offers=[natec("", "6709-0030", True)], vis=True)
add("zendure-solarflow-2400-ac", "Zendure", "SolarFlow 2400 AC (omvormer, modulair)", "omvormer", system="zendure-2400ac",
    pw=2400, sock=800, plugin=True, exp_id="zendure-ab3000x", units=6,
    nl="Het hart van het modulaire Zendure-systeem. Combineer met één tot zes AB3000X-batterijen.", en="The heart of the modular Zendure system. Combine with one to six AB3000X batteries.",
    offers=[natec("zendure-solarflow-2400-ac", "6709-0010", True, ["https://natec.com/wp-content/uploads/2025/10/SolarFlow-2400-AC-1-scaled.png"])])
add("zendure-ab3000x", "Zendure", "AB3000X batterij (2,88 kWh)", "uitbreiding", system="zendure-2400ac",
    cap=2.88, exp_for="zendure-solarflow-2400-ac",
    nl="Batterijmodule voor de SolarFlow 2400 AC.", en="Battery module for the SolarFlow 2400 AC.",
    offers=[natec("zendure-battery-ab3000x", imgs=["https://natec.com/wp-content/uploads/2025/10/AB3000X-1-scaled.png"])])
add("zendure-solarflow-2400-pro", "Zendure", "SolarFlow 2400 Pro (2,4 kWh, hybride)", "stekker", system="zendure-2400pro",
    cap=2.4, pw=2400, sock=800, plugin=True,
    nl="Voor wie panelen direct wil aansluiten: vier MPPT-ingangen (samen 3.000 W) én AC-koppeling.", en="For direct panel connection: four MPPT inputs (3,000 W total) plus AC coupling.",
    offers=[natec("zendure-solarflow-pro", imgs=["https://natec.com/wp-content/uploads/2026/02/2400PRO-前-scaled.png"])])
add("zendure-solarflow-3000-mix-ac", "Zendure", "SolarFlow 3000 Mix AC+ (8 kWh)", "stekker", system="zendure-3000",
    cap=8.04, pw=3000, sock=800, plugin=True, backup=True,
    nl="8 kWh en 3 kW in één systeem, inclusief Zendure P1-meter. Aan te sluiten met stekker of vast.", en="8 kWh and 3 kW in one system, Zendure P1 meter included. Plug-in or hard-wired.",
    offers=[apex("zendure-solarflow-3000-mix-ac", ["ZendureSolarFlow3000MixAC.png"])],
    comp=[comp("123accu.nl", 1745, ACCU + "Zendure-SolarFlow-3000-Mix-AC-8-04-kWh-plug-in-thuisbatterij-i60350.html")],
    price=1745, calc=True)
add("jackery-solarvault-3-pro-max-ac", "Jackery", "SolarVault 3 Pro Max AC (2,52 kWh)", "stekker", system="jackery-sv3",
    cap=2.52, max=15.12, pw=2500, sock=800, plugin=True, ip="IP65", backup=True, exp_id="jackery-bp2500", units=6,
    nl="Begint klein met 2,52 kWh en 2,5 kW, groeit tot 15,12 kWh. Met aparte off-grid poort voor noodstroom. P1-meter inbegrepen.", en="Starts small with 2.52 kWh and 2.5 kW, grows to 15.12 kWh. Separate off-grid port for backup. P1 meter included.",
    offers=[apex("jackery-solarvault-3-pro-max-ac", ["JackerySolarvault3promaxac_f628a327-92c0-429d-bcc8-136e8a236435.png"]),
            natec("jackery-solarvault-3-pro-max-ac", imgs=["https://natec.com/wp-content/uploads/2026/05/3.-SolarVault-3-Pro-Max-AC.webp"])],
    comp=[comp("123accu.nl", 789, ACCU + "Jackery-SolarVault-3-Pro-Max-AC-2-52-kWh-plug-in-thuisbatterij-i58586.html")],
    price=789, calc=True, feat=True)
add("jackery-bp2500", "Jackery", "SolarVault 3 BP2500 (2,52 kWh)", "uitbreiding", system="jackery-sv3",
    cap=2.52, exp_for="jackery-solarvault-3-pro-max-ac", ip="IP65",
    nl="Uitbreidingsbatterij voor de SolarVault 3-serie, in stappen van 2,52 kWh.", en="Expansion battery for the SolarVault 3 series, in 2.52 kWh steps.",
    offers=[apex("jackery-solarvault-3-bp2500", ["JackerySolarVault3BP2500.png"]), natec("jackery-solarvault-3-bp2500", imgs=["https://natec.com/wp-content/uploads/2026/05/4.-SolarVault-3-BP2500.webp"])],
    comp=[comp("123accu.nl", 609, ACCU + "Jackery-SolarVault-2-52-kWh-uitbreidingsbatterij-i58587.html")], price=609)
add("jackery-solarvault-3-pro-max", "Jackery", "SolarVault 3 Pro Max (2,52 kWh, hybride)", "stekker", system="jackery-sv3",
    cap=2.52, max=15.12, plugin=True, ip="IP65", exp_id="jackery-bp2500", units=6,
    nl="Hybride variant: zonnepanelen sluit je direct aan op de batterij.", en="Hybrid version: solar panels connect directly to the battery.",
    offers=[natec("jackery-solarvault-3-pro-max", imgs=["https://natec.com/wp-content/uploads/2026/05/2.-SolarVault-3-Pro-Max.webp"])],
    comp=[comp("123accu.nl", 1089, ACCU + "Jackery-SolarVault-3-Pro-Max-2-52-kWh-plug-in-thuisbatterij-i58585.html")], price=1089, calc=False)
add("jackery-solarvault-3-pro", "Jackery", "SolarVault 3 Pro", "stekker", system="jackery-sv3", plugin=True,
    nl="Instapmodel van de SolarVault 3-serie met directe paneelaansluiting.", en="Entry model of the SolarVault 3 series with direct panel input.",
    offers=[natec("jackery-solarvault-3-pro", imgs=["https://natec.com/wp-content/uploads/2026/05/1.-SolarVault-3-Pro.webp"])], vis=False)
add("aeg-solarcube-pro-6", "AEG", "SolarCube Pro (6 kWh)", "stekker", system="aeg-solarcube-pro",
    cap=6.0, max=18, pw=3000, sock=800, plugin=True, ip="IP66", exp_id="aeg-solarcube-pro-3k", units=5,
    nl="Strak blok met 6 kWh en 3 kW, voor binnen en buiten (IP66). In stappen van 3 kWh uit te breiden tot 18 kWh.", en="Clean 6 kWh, 3 kW unit for indoors and outdoors (IP66). Expands in 3 kWh steps up to 18 kWh.",
    offers=[apex("aeg-as-bbl08-6k-solarcube-pro", ["AEGSolarcubePro_AS-BBL08-6K.png"])],
    comp=[comp("123accu.nl", 1599, ACCU + "AEG-AS-BBL08-6K-SolarCube-Pro-6-kWh-plug-in-thuisbatterij-i59716.html")], price=1599, calc=True)
add("aeg-solarcube-pro-3k", "AEG", "SolarCube Pro uitbreiding (3 kWh)", "uitbreiding", system="aeg-solarcube-pro",
    cap=3.0, exp_for="aeg-solarcube-pro-6",
    nl="Uitbreidingsbatterij van 3 kWh voor de SolarCube Pro.", en="3 kWh expansion battery for the SolarCube Pro.",
    offers=[apex("aeg-as-bbl08-solarcube-pro-3k-battery-extension", ["AEGSolarcubeProuitbreiding3kWh.png"])],
    comp=[comp("123accu.nl", 849, ACCU + "AEG-AS-BML08-3K-SolarCube-Pro-3-kWh-uitbreidingsbatterij-i60304.html")], price=849)
add("anker-solarbank-max-ac", "Anker SOLIX", "Solarbank Max AC (7 kWh) + P1", "stekker", system="anker-max",
    cap=7.0, max=42, pw=3500, sock=800, plugin=True, backup=True, exp_id="anker-bp7000", units=6,
    nl="Grote instap: 7 kWh per module, uit te breiden tot 42 kWh, met noodstroom via de Backup Auto-Switch. P1-meter wordt meegeleverd.", en="A big start: 7 kWh per module, expandable to 42 kWh, backup via the Backup Auto-Switch. P1 meter included.",
    offers=[apex("anker-solix-set-solarbank-max-ac", ["Anker_SOLIX_Solarbank_Max_AC_1.png", "AnkerSOLIXSolarbankMaxACachterkant.png"])],
    comp=[comp("123accu.nl", 1999, ACCU + "Anker-SOLIX-Solarbank-Max-AC-7-kWh-plug-in-thuisbatterij-Basismodule-i59005.html")], price=1999, calc=True)
add("anker-bp7000", "Anker SOLIX", "BP7000 uitbreidingsbatterij (7 kWh)", "uitbreiding", system="anker-max",
    cap=7.0, exp_for="anker-solarbank-max-ac",
    nl="Voegt 7 kWh toe aan een Solarbank Max of Max AC.", en="Adds 7 kWh to a Solarbank Max or Max AC.",
    offers=[apex("anker-solix-bp7000-uitbreidingsbatterij-solarbank-max", ["AnkerSOLIXBP7000.png", "AnkerSOLIXBP7000achterkant.png"])],
    comp=[comp("123accu.nl", 1799, ACCU + "Anker-SOLIX-Solarbank-MAX-AC-7-kWh-uitbreidingsbatterij-i59006.html")], price=1799)
add("anker-solarbank-max", "Anker SOLIX", "Solarbank Max (7 kWh, met MPPT)", "stekker", system="anker-max",
    cap=7.0, max=42, plugin=True, exp_id="anker-bp7000", units=6,
    nl="Zelfde basis als de Max AC, maar met MPPT-ingangen voor tot 10 kW aan zonnepanelen.", en="Same base as the Max AC, with MPPT inputs for up to 10 kW of solar panels.",
    offers=[apex("anker-solix-solarbank-max", ["Anker_SOLIX_Solarbank_Max_AC_1.png"])], vis=False)
add("anker-solarbank-4-e5000-pro", "Anker SOLIX", "Solarbank 4 E5000 Pro (5 kWh)", "stekker", system="anker-sb4",
    cap=5.024, max=30, pw=2500, sock=800, plugin=True, ip="IP66", war=10, backup=True, exp_id="anker-bp5000", units=6,
    nl="5 kWh met vier MPPT's (tot 5.000 W panelen), 2,5 kW AC en een aparte noodstroomuitgang.", en="5 kWh with four MPPTs (up to 5,000 W of panels), 2.5 kW AC and a separate backup outlet.",
    offers=[apex("anker-solix-solarbank-4-e5000-pro", ["Solarbank4e5000pro.png"])], vis=True)
add("anker-bp5000", "Anker SOLIX", "BP5000 uitbreidingsbatterij (5 kWh)", "uitbreiding", system="anker-sb4",
    cap=5.024, exp_for="anker-solarbank-4-e5000-pro", ip="IP66", war=10,
    nl="Voegt 5 kWh toe aan de Solarbank 4 E5000 Pro.", en="Adds 5 kWh to the Solarbank 4 E5000 Pro.",
    offers=[apex("anker-solix-bp5000-expansion-battery", ["BP5000ankersolix.png"])])
add("hoymiles-hibattery-4020-ac", "Hoymiles", "HiBattery 4020 AC (4 kWh)", "stekker", system="hoymiles-hib",
    cap=4.02, max=16.08, pw=2500, sock=800, plugin=True, ip="IP66", cyc=8000, backup=True, exp_id="hoymiles-hibattery-4020-stack", units=4,
    nl="4 kWh met verwarmde cellen voor koude dagen en een off-grid poort van 2,5 kW. P1-meter inbegrepen.", en="4 kWh with heated cells for cold days and a 2.5 kW off-grid port. P1 meter included.",
    offers=[apex("hoymiles-hibattery-4020-ac", ["HoymilesHibattery4020acplugin.png"])],
    comp=[comp("123accu.nl", 1180, ACCU + "Hoymiles-HiBattery-4020-AC-4-02-kWh-plug-in-thuisbatterij-i59810.html")], price=1180, calc=True)
add("hoymiles-hibattery-4020-stack", "Hoymiles", "HiBattery 4020 Stack (4 kWh)", "uitbreiding", system="hoymiles-hib",
    cap=4.02, exp_for="hoymiles-hibattery-4020-ac",
    nl="Uitbreidingsbatterij voor de HiBattery 4020 AC.", en="Expansion battery for the HiBattery 4020 AC.",
    offers=[apex("hoymiles-hibattery-uitbreidingsbatterij", ["HoymilesHiBattery4020stack_1.png"])],
    comp=[comp("123accu.nl", 950, ACCU + "Hoymiles-HiBattery-4020-4-02-kWh-uitbreidingsbatterij-i59814.html")], price=950)
add("sigenmate-2700-ultra", "Sigenergy", "SigenMate 2700 Ultra (2,7 kWh)", "stekker", system="sigenmate",
    cap=2.68, max=18.8, pw=1400, sock=800, plugin=True, exp_id="sigenmate-bat-2700", units=7,
    nl="Stekkerbatterij met dezelfde slimme sturing als de grote Sigenergy-systemen. Vier MPPT's, tot 18,8 kWh.", en="Plug-in battery with the same smart control as Sigenergy's larger systems. Four MPPTs, up to 18.8 kWh.",
    offers=[apex("sigenmate-2700-ultra", ["Sigenmate2700Ultra_1.png"])],
    comp=[comp("123accu.nl", 1199, ACCU + "Sigenergy-SigenMate-Ultra-2700-2-7-kWh-plug-in-thuisbatterij-i59905.html")], price=1199, calc=True)
add("sigenmate-bat-2700", "Sigenergy", "SigenMate BAT 2700 (2,7 kWh)", "uitbreiding", system="sigenmate",
    cap=2.68, exp_for="sigenmate-2700-ultra",
    nl="Uitbreidingsbatterij voor de SigenMate 2700 Ultra.", en="Expansion battery for the SigenMate 2700 Ultra.",
    offers=[apex("sigenmate-bat-2700", ["SigenmateBP2700.png"])],
    comp=[comp("123accu.nl", 849, ACCU + "Sigenergy-SigenMate-BAT-2700-2-7-kWh-uitbreidingsbatterij-i59919.html")], price=849)
add("hyxi-halo-3", "HYXiPOWER", "Halo HYXI-MS-3000AC (3 kWh)", "stekker", system="hyxi-halo",
    cap=3.0, sock=800, plugin=True,
    nl="Hoofdunit van het HYXi Halo-systeem: 3 kWh, met de stekker in het stopcontact. Uit te breiden met Halo-modules.", en="Main unit of the HYXi Halo system: 3 kWh, plugged into a socket. Expandable with Halo modules.",
    offers=[apex("hyxi-halo-3-kwh-plug-in", ["HYXIHalo_HYX-MS3000AC.png", "HYXI_Halo_3_kWh_thuisbatterij.png"])], calc=False)

# ---------------- THUISBATTERIJEN (installateur) ----------------
add("sessy-5", "Sessy", "Sessy 5 kWh (wit)", "thuis", system="sessy", cap=5.2, pw=1700, inst=True, ip="IP20", phase="1/3",
    nl="Nederlandse thuisbatterij voor binnen, stuurt op nul-op-de-meter. 5,2 kWh bruikbaar. Aansluiten door een installateur.", en="Dutch indoor home battery that aims for zero grid exchange. 5.2 kWh usable. Installed by an electrician.",
    offers=[apex("sessy-5-kwh-wit", ["sessy5kwhwitnieuw.png"])],
    comp=[comp("slimster.nl", 3550, "https://slimster.nl/thuisaccu/merken/sessy-thuisbatterij", "2026-11-18", "adviesprijs, excl. installatie")], calc=False)
add("sessy-10", "Sessy", "Sessy 10 kWh (wit)", "thuis", system="sessy", cap=11.0, pw=1700, inst=True, ip="IP20", phase="1/3",
    nl="Twee keer zoveel opslag in dezelfde stille kast. Aansluiten door een installateur.", en="Twice the storage in the same quiet cabinet. Installed by an electrician.",
    offers=[apex("sessy-10-kwh-wit", ["sessy10kwhwit.png"])])
add("sigenstor-bat-6", "Sigenergy", "SigenStor BAT 6.0", "thuis", system="sigenstor", cap=6.0, max=48, inst=True, ip="IP66", cyc=10000,
    nl="Modulaire batterij voor het SigenStor-systeem, te combineren met een Energy Controller.", en="Modular battery for the SigenStor system, combined with an Energy Controller.",
    offers=[apex("sigenstor-bat-6-0", ["sigenstor-bat-6-0_main_4e763fbc-3bdf-4412-a0a2-bcc351a2b946.png"]),
            natec("sigenstor-batterij-6-0-10-0", imgs=["https://natec.com/wp-content/uploads/2025/10/sigenergy-sigenstor-battery-image-1024x575-1.png"])])
add("sigenstor-bat-10", "Sigenergy", "SigenStor BAT 10.0", "thuis", system="sigenstor", cap=9.04, max=54, inst=True, ip="IP66", cyc=10000, kg=78,
    nl="Grotere module (9 kWh netto) voor het SigenStor-systeem. Zwaarder dan 65 kg: bezorging met twee personen.", en="Larger module (9 kWh net) for the SigenStor system. Over 65 kg: two-person delivery.",
    offers=[apex("sigenstor-bat-10-0", ["sigenstor-bat-10-0_main_a9594e4f-1bb2-418e-9346-1b4470bd46af.png"]),
            natec("sigenstor-batterij-6-0-10-0", "6091-0015", True)])
add("sigenstor-neo-bat-6", "Sigenergy", "SigenStor Neo BAT 6.0", "thuis", system="sigenstor-neo", cap=6.02, inst=True,
    nl="Batterij voor SigenStor Neo, tot zes modules per controller.", en="Battery for SigenStor Neo, up to six modules per controller.",
    offers=[apex("sigenstor-neo-bat-6-0", ["SigenStorNeoBAT6.0.png"])])
add("sigenstor-neo-bat-8", "Sigenergy", "SigenStor Neo BAT 8.0", "thuis", system="sigenstor-neo", cap=7.52, inst=True,
    nl="Grotere Neo-module met 7,52 kWh.", en="Larger Neo module with 7.52 kWh.",
    offers=[apex("sigenstor-neo-bat-8-0", ["SigenStorNeoBAT8.0.png"])])
add("hoymiles-hione-8", "Hoymiles", "HiOne batterij 8 kWh", "thuis", system="hoymiles-hione", cap=8.0, inst=True, phase="3",
    nl="Batterijmodule voor het HiOne-systeem, te combineren met een HiOne-omvormer.", en="Battery module for the HiOne system, combined with a HiOne inverter.",
    offers=[apex("hione-thuisbatterij-8kwh", ["HoymilesHiOne-8B-G38kWh.png"])])
add("anker-x1-b5", "Anker SOLIX", "X1 batterijmodule 5 kWh (X1-B5-H)", "thuis", system="anker-x1", cap=5.0, max=30, inst=True, ip="IP66", kg=51,
    nl="Module voor het Anker SOLIX X1-systeem, van 5 tot 30 kWh.", en="Module for the Anker SOLIX X1 system, from 5 to 30 kWh.",
    offers=[apex("anker-solix-x1-5-kwh-batterijmodule", ["ankersolixx15kWhbatterijmodule_f9451291-9b1e-4d72-8683-71f5dd6cab91.png"])])
add("anker-xe", "Anker SOLIX", "XE all-in-one (5 kW / 7 kWh)", "thuis", system="anker-xe", cap=7.0, max=42, pw=5000, inst=True, ip="IP66",
    nl="Hybride omvormer en 7 kWh batterij in één, uit te breiden tot 42 kWh.", en="Hybrid inverter and 7 kWh battery in one, expandable to 42 kWh.",
    offers=[dict(apex("anker-solix-xe", ["AnkerSolixXEvoorzijde.png", "AnkerSolixXEzijaanzicht2.png", "AnkerSolixXEzijaanzicht1.png"]))])
add("hyxi-e50b-h2", "HYXiPOWER", "Accupack HYX-E50B-H2 (5 kWh)", "thuis", system="hyxi-hv", cap=5.0, max=25, inst=True, ip="IP67",
    nl="Hoogvolt-batterijmodule; vijf modules per systeem, samen 25 kWh.", en="High-voltage battery module; five per system, 25 kWh in total.",
    offers=[apex("hyx-e50b-h2-5-kwh-hyxipower-batterijmodule", ["HYX-E50B-H2_5kWh.png"])])

# ---------------- OMVORMERS / CONTROLLERS ----------------
def inv(id, brand, name, system, kw, phase, handle, img, extra_off=None, nl="", en=""):
    offs = [apex(handle, [img])] + (extra_off or [])
    add(id, brand, name, "omvormer", system=system, pw=int(kw * 1000), phase=phase, inst=True,
        nl=nl or f"{'Driefasige' if phase=='3' else 'Eenfasige'} omvormer van {str(kw).replace('.', ',')} kW voor het {system.replace('-', ' ').title()}-systeem.",
        en=en or f"{'Three-phase' if phase=='3' else 'Single-phase'} {kw} kW inverter for the {system.replace('-', ' ').title()} system.", offers=offs)
for kw, ph, h, img in [(3.6, "1", "sigenstor-ec-3-6-sp", "sigenstor-ec-3-6-sp_main_13f35efa-daf2-43a5-965e-dcf1949e77aa.png"),
                       (4.0, "1", "sigen-energycontroller-4-0sp", "sigen-energycontroller-4-0sp_main_2b95b8f7-b9d9-4558-abe9-631b29ebf52b.png"),
                       (4.6, "1", "sigen-energycontroller-4-6sp", "sigen-energycontroller-4-6sp_main_06182145-edc0-40b6-8dae-579acac17106.png"),
                       (5.0, "1", "sigen-energycontroller-5-0sp", "sigen-energycontroller-5-0sp_main_d17d26a8-2cff-4f16-9e1a-d9453c525174.png"),
                       (5.0, "3", "sigen-energycontroller-5-0tp", "sigen-energycontroller-5-0tp_main_2e07da68-6c8d-4fc6-8e4b-e0200df5e222.png"),
                       (6.0, "3", "sigen-energycontroller-6-0tp", "sigen-energycontroller-6-0tp_main_fac6e3d0-bdaf-4bca-bddf-2284ba2f8c4d.png"),
                       (8.0, "3", "sigen-energycontroller-8-0tp", "sigen-energycontroller-8-0tp_main_dd038b30-5b46-4923-88ee-d3535a4e8a4c.png"),
                       (10.0, "3", "sigenstor-ec-10-0-tp", "sigenstor-ec-10-0-tp_main_cc56d858-ad57-4c92-9a02-154fd9d21d34.png"),
                       (12.0, "3", "sigenstor-ec-12-0-tp", "sigenstor-ec-12-0-tp_main_9090dc86-296a-425d-aa82-92237736fe8f.png"),
                       (15.0, "3", "sigenstor-ec-15-0-tp", "sigenstor-ec-15-0-tp_main_665d3b9c-f4c7-406e-ae8a-02e0029cf33f.png"),
                       (17.0, "3", "sigenstor-ec-17-0-tp", "sigenstor-ec-17-0-tp_main_eeb8df02-b86e-465d-9cb0-a5eeebb9f555.png")]:
    k = str(kw).replace(".0", "").replace(".", "-")
    inv(f"sigenstor-ec-{k}-{'tp' if ph=='3' else 'sp'}", "Sigenergy", f"SigenStor Energy Controller {kw:.1f} {'TP' if ph=='3' else 'SP'}", "sigenstor", kw, ph, h, img,
        [natec("", "2507-0120", True)] if h == "sigenstor-ec-10-0-tp" else None)
for kw, ph, h, img in [(3.0, "1", "sigen-hybrid-3-0-sp2", "sigen-hybrid-3-0-sp2_main_87196aaf-68d6-4416-b210-e2e5c73d7f8a.png"),
                       (3.6, "1", "sigen-hybrid-3-6-sp2", "sigen-hybrid-3-6-sp2_main_04750058-e4ee-4f0a-bcf0-87641d78c258.png"),
                       (5.0, "1", "sigen-hybrid-5-0-sp2", "sigen-hybrid-5-0-sp2_main_28a356b9-490c-4e57-ac7d-cfb458efa5be.png"),
                       (5.0, "3", "sigen-hybrid-5-0-tp2", "sigen-hybrid-5-0-tp2_main_dca777f4-a1fd-47ca-a1fe-41c41d59e357.png"),
                       (8.0, "3", "sigen-hybrid-8-0-tp2", "sigen-hybrid-8-0-tp2_main_c23505e1-82d1-4ad8-a6a2-f069780a7318.png"),
                       (10.0, "3", "sigen-hybrid-10-0-tp2", "sigen-hybrid-10-0-tp2_main_bc1450c9-8403-4d27-8ab4-4bca2180c392.png"),
                       (12.0, "3", "sigen-hybrid-12-0-tp2", "sigen-hybrid-12-0-tp2_main_31107609-4c71-42b0-bdaf-8b635959f5ce.png")]:
    k = str(kw).replace(".0", "").replace(".", "-")
    inv(f"sigen-hybrid-{k}-{'tp' if ph=='3' else 'sp'}", "Sigenergy", f"SigenStor Hybrid Inverter {kw:.1f} {'TP' if ph=='3' else 'SP'}", "sigenstor", kw, ph, h, img)
for kw, ph, h, img in [(4.6, "1", "sigenstor-neo-ec-4-6-sp", "SigenStorNeoBAT8.0_5858785b-f1b8-41a1-9362-ab1d802aa66b.png"),
                       (6.0, "3", "sigenstor-neo-ec-6-0-tp", "SigenStorNeoEC6kwTP.png"), (8.0, "3", "sigenstor-neo-ec-8-0-tp", "SigenStorNeoEC8kwTP.png"),
                       (10.0, "3", "sigenstor-neo-ec-10-0-tp", "SigenStorNeoEC10.0TP.png"), (12.0, "3", "sigenstor-neo-ec-12-0-tp", "SigenStorNeoEC12.0TP.png")]:
    k = str(kw).replace(".0", "").replace(".", "-")
    inv(f"sigenstor-neo-ec-{k}-{'tp' if ph=='3' else 'sp'}", "Sigenergy", f"SigenStor Neo EC {kw:.1f} {'TP' if ph=='3' else 'SP'}", "sigenstor-neo", kw, ph, h, img)
for kw, ph, h, img in [(5, "1", "hoymiles-5-kw-omvormer-1-fase-hione-5s-g3", "HoymilesHiOne-5S-G3omvormer.png"),
                       (8, "3", "hoymiles-8-kw-omvormer-3-fase-hione", "HoymilesHiOne-8T-G3omvormer.png"),
                       (10, "3", "hoymiles-10-kw-omvormer-3-fase-hione-10t-g3", "HoymilesHiOne-10T-G3omvormer.png"),
                       (12, "3", "hoymiles-12-kw-omvormer-3-fase-hione-12t-g3", "HoymilesHiOne-12T-G3omvormer.png"),
                       (16, "3", "hoymiles-16-kw-omvormer-3-fase-hione-16t-g3", "HoymilesHiOne-16T-G3omvormer.png"),
                       (20, "3", "hoymiles-20-kw-omvormer-3-fase-hione-20t-g3", "HoymilesHiOne-20T-G3omvormer.png")]:
    inv(f"hoymiles-hione-{kw}{'t' if ph=='3' else 's'}", "Hoymiles", f"HiOne omvormer {kw} kW ({'3-fase' if ph=='3' else '1-fase'})", "hoymiles-hione", kw, ph, h, img)
inv("anker-x1-h10k-t", "Anker SOLIX", "X1-H10K-T omvormer (10 kW, 3-fase)", "anker-x1", 10, "3", "anker-solix-x1-h10k", "ankersolixx1h10k.png",
    nl="Driefasige energiemodule van 10 kW voor het X1-systeem, tot 20 kW aan panelen.", en="Three-phase 10 kW energy module for the X1 system, up to 20 kW of panels.")
inv("hyxi-hta-6-15", "HYXiPOWER", "HYX-H-HTA omvormer 6 t/m 15 kW (3-fase)", "hyxi-hv", 6, "3", "hyx-h-hta-hyxipower-omvormer-6-15-kw", "hyxipoweromvormerHYX-H-HTA.png",
    nl="Driefasige hybride omvormer voor de HYXi-hoogvoltbatterij, van 6,6 tot 15 kW.", en="Three-phase hybrid inverter for the HYXi high-voltage battery, 6.6 to 15 kW.")

# ---------------- ACCESSOIRES (per merk en functie) ----------------
def acc(id, brand, name, func, system, handle=None, img=None, natec_off=None, nl="", en="", price=None, compl=None, vis=True):
    offs = ([apex(handle, [img] if img else [])] if handle else []) + (natec_off or [])
    add(id, brand, name, "accessoire", func=func, system=system, nl=nl, en=en, offers=offs, price=price, comp=compl or [], vis=vis)

acc("marstek-p1-ct003", "Marstek", "P1-meter CT003 (dongle)", "meter", "marstek-venus-e3", "marstek-p1-dongle", "MarstekP1meter.png",
    [natec("", "2035-0010", True)], "Leest je slimme meter uit via de P1-poort, zodat de batterij weet wanneer hij moet laden of leveren.",
    "Reads your smart meter via the P1 port so the battery knows when to charge or discharge.", 49.95,
    [comp("123accu.nl", 49.95, ACCU + "Marstek-P1-meter-CT003-dongle-i59904.html")])
acc("marstek-ct002", "Marstek", "Smart Meter CT002 (meetklemmen)", "meter", "marstek-venus-e3", natec_off=[natec("", "2035-0005", True)],
    nl="Energiemeter met stroomklemmen, voor als uitlezen via P1 niet kan.", en="Energy meter with current clamps, for when P1 reading is not possible.")
acc("jackery-p1-reader", "Jackery", "Smart Meter P1 Reader", "meter", "jackery-sv3", "jackery-smart-meter-p1-reader", "JackerySmartMeterP1Reader.png",
    nl="Verbindt je slimme meter met het Jackery-systeem.", en="Connects your smart meter to the Jackery system.")
acc("jackery-sv3-base", "Jackery", "SolarVault 3 Base (voet)", "montage", "jackery-sv3", "jackery-solarvault-3-base", "JackerySolarVault3Base_a4d5bf4f-bc16-41c4-881d-933645e7b75e.png",
    nl="Stevige voet voor een ongelijke vloer, en een nette afwerking van de stapel.", en="Sturdy base for uneven floors and a tidy finish to the stack.", price=159,
    compl=[comp("123accu.nl", 159, ACCU + "Jackery-SolarVault-3-Base-i59798.html")])
for id, name, func, h, img, nl, en in [
    ("anker-p1-dongle", "P1-dongle", "meter", "anker-solix-p1-dongle", "AnkerSOLIXP1dongle.png", "Leest de slimme meter uit voor Solarbank-systemen.", "Reads the smart meter for Solarbank systems."),
    ("anker-smart-meter-1f", "Smart Meter Gen 2 (1-fase)", "meter", "anker-solix-smart-meter-gen-2-single-phase", "AnkerSOLIXSmartMeterGen2_Single-Phase.png", "Meet het verbruik in huis bij een eenfase-aansluiting.", "Measures home consumption on a single-phase connection."),
    ("anker-smart-meter-3f", "Smart Meter Gen 2 (3-fase)", "meter", "anker-solix-smart-meter-gen-2-three-phase", "AnkerSOLIXSmartMeterGen2_Three-Phase.png", "Snellere en nauwkeurigere meting bij een driefase-aansluiting.", "Faster, more accurate measurement on a three-phase connection."),
    ("anker-ct-1-63", "CT-kabel enkel (63 A)", "meter", "anker-solix-single-ct-63a", "anker-solix-enkele-ct-kabel-63-a-ae1x0310-80.png", "Meetklem voor de eenfase Smart Meter.", "Clamp for the single-phase Smart Meter."),
    ("anker-ct-1-120", "CT-kabel enkel (120 A)", "meter", "anker-solix-single-ct-cable-assembly-120a", "anker-solix-enkele-ct-kabel-120-a-ae1x0310-81.png", "Zwaardere meetklem voor de eenfase Smart Meter.", "Heavier clamp for the single-phase Smart Meter."),
    ("anker-ct-3-63", "CT-kabelset drievoudig (63 A)", "meter", "anker-solix-triple-ct-cable-assembly-63a", "anker-solix-drievoudige-ct-kabel-63-a-ae1x0311-80.png", "Drie meetklemmen voor de driefase Smart Meter.", "Three clamps for the three-phase Smart Meter."),
    ("anker-ct-3-120", "CT-kabelset drievoudig (120 A)", "meter", "anker-solix-triple-ct-cable-assembly-120a", "anker-solix-drievoudige-ct-kabel-120-a-ae1x0311-81.png", "Drie zware meetklemmen voor de driefase Smart Meter.", "Three heavy clamps for the three-phase Smart Meter."),
    ("anker-smart-plug", "Smart Plug Gen 2", "meter", "anker-solix-smart-plug-gen-2", "AnkerSOLIXSmartPlug_Gen2.png", "Meet en stuurt één apparaat, werkt met alle Solarbank-systemen.", "Measures and controls one appliance, works with all Solarbank systems."),
    ("anker-mounting-base-max", "Montagebasis Solarbank Max", "montage", "anker-solix-mounting-base-solarbank-max-ac", "AnkerSOLIXsolarbankMaxmountingbase.png", "Vloerbasis waarop de Solarbank Max-stapel staat.", "Floor base for the Solarbank Max stack."),
    ("anker-backup-switch", "Backup Auto-Switch (63 A, 1-fase)", "noodstroom", "anker-solix-backup-auto-switch-63a-single-phase", "AnkerSolixBackupAuto-Switch_63A_SinglePhase.png", "Schakelt bij stroomuitval automatisch over op de batterij, tot 5.000 W. Door een installateur aan te sluiten.", "Switches to battery power automatically during an outage, up to 5,000 W. Installed by an electrician."),
    ("anker-ac-connector", "AC-connector vaste aansluiting", "kabel", "ac-connector-hardwiring", "anker-solix-ac-connector-voor-vaste-aansluiting-a17e23z1-84.png", "Voor een vaste AC-aansluiting (2,5–6 mm²).", "For a fixed AC connection (2.5–6 mm²)."),
    ("anker-com-kit", "COM Connector Kit", "communicatie", "anker-solix-com-connector-kit", "anker-solix-com-connector-kit-a17e23z1-93.png", "Communicatieaansluiting voor een Solarbank.", "Communication connection for a Solarbank."),
    ("anker-schuko-15", "AC-kabel Schuko (15 m)", "kabel", "ac-kabel-met-schuko-plug-15-m", "anker-solix-ac-kabel-met-schuko-stekker-15-m-a17e23z1-96.png", "Extra lange kabel met gewone stekker.", "Extra long cable with a standard plug."),
    ("anker-wieland-5", "AC-kabel Wieland (5 m)", "kabel", "anker-solix-ac-kabel-met-wieland-plug-5-m", "AnkerSOLIXACkabelmetWielandPlug_5m.png", "Kabel met Wieland-stekker voor een vast aansluitpunt.", "Cable with Wieland plug for a fixed connection point."),
    ("anker-wieland-15", "AC-kabel Wieland (15 m)", "kabel", "anker-solix-ac-kabel-met-wieland-plug-15-m", "AnkerSOLIXACkabelmetWielandPlug_15m.png", "Lange Wieland-kabel, als het aansluitpunt verder weg ligt.", "Long Wieland cable for a distant connection point."),
    ("anker-wieland-panel", "Wieland wandcontactdoos + connector", "kabel", "wieland-socket-panel-en-female-connector", "anker-solix-wieland-wandcontactdoos-en-connector-a17e23z1-95.png", "Wandcontactdoos en connector voor een Wieland-aansluiting.", "Wall socket and connector for a Wieland connection."),
    ("anker-x1-power-sensor", "X1 Power Sensor 3-fase 100 A", "meter", "power-sensor-3-phase-100", "PowerSensor3Phase100A_AnkerSOLIXX1.png", "Meet afname en teruglevering voor een X1-systeem.", "Measures import and export for an X1 system."),
    ("anker-x1-base-plate", "X1 grondplaat (tweede toren)", "montage", "base-plate-for-ground-installation", "Baseplateforgroundinstallation_AnkerSOLIXX1.png", "Alleen nodig bij een tweede toren (meer dan 15 kWh).", "Only needed for a second tower (over 15 kWh)."),
    ("anker-x1-top-cover", "X1 topcover (tweede toren)", "montage", "top-cover-anker-solix-x1-tweede-toren", "TopcovervoorextratorenAnkerSOLIXX1systemen.png", "Afdekkap voor een tweede X1-toren.", "Top cover for a second X1 tower."),
]:
    sysname = "anker-x1" if "x1" in id else "anker-max"
    acc(id, "Anker SOLIX", name, func, sysname, h, img, nl=nl, en=en,
        price=210 if id == "anker-mounting-base-max" else None,
        compl=[comp("123accu.nl", 210, ACCU + "Anker-SOLIX-montagebasis-i59903.html")] if id == "anker-mounting-base-max" else None)
for id, name, func, h, img, nat, nl, en in [
    ("sigen-gateway-homepro-sp", "Gateway HomePro SP (1-fase)", "noodstroom", "sigen-gateway-homepro-sp", "sigen-gateway-homepro-sp_main_9ca3ef68-e4cf-4f00-b1fd-d7ca9e43eb8a.png", "sigenstor-gateway-homepro-sp-homepro-tp", "Automatische noodstroom en sturing op dynamische prijzen bij een eenfase-aansluiting.", "Automatic backup and dynamic price control on a single-phase connection."),
    ("sigen-gateway-homepro-tp", "Gateway HomePro TP (3-fase)", "noodstroom", "sigen-gateway-homepro-tp", "sigen-gateway-homepro-tp_main.png", "sigenstor-gateway-homepro-sp-homepro-tp", "Noodstroom, fasebalancering en nul-teruglevering bij een driefase-aansluiting.", "Backup, phase balancing and zero export on a three-phase connection."),
    ("sigen-gateway-home-tp-30k", "Gateway Home TP 30K", "noodstroom", "sigen-gateway-home-tp-30-kw", "sigenergy-sigen-gateway-home-tp-30k-11110007.png", None, "Driefase gateway zonder smartport.", "Three-phase gateway without smart port."),
    ("sigen-sensor-tp-dh", "Sensor TP-DH", "meter", "sigen-sensor-tp-dh", "sigen-sensor-tp-dh_main_23d0a5a9-5929-496e-b5b8-6a86fbb2638a.png", None, "Driefase spannings- en stroommeting, bekabeld.", "Wired three-phase voltage and current sensor."),
    ("sigen-install-kit-wall", "SigenStor wandmontageset", "montage", "sigen-installation-kit-wall-mounted", "sigen-installation-kit-wall-mounted.png", "6092-0205", "Set om een SigenStor aan de muur te hangen.", "Kit to wall-mount a SigenStor."),
    ("sigen-install-kit-ground", "SigenStor vloermontageset", "montage", "sigen-installation-kit-grounded-mounted", "sigen-installation-kit-grounded-mounted.png", "6092-0210", "Verstelbare set om een SigenStor op de vloer te zetten.", "Adjustable kit to floor-mount a SigenStor."),
    ("sigen-commmod", "SigenStor communicatiemodule", "communicatie", "sigenstor-communication-module", "sigenstor-communication-module.png", "6092-0305", "Mobiele dataverbinding (2G/3G/4G) voor het systeem.", "Mobile data connection (2G/3G/4G) for the system."),
    ("sigen-neo-kit-wall", "SigenStor Neo wandmontageset", "montage", "sigenstor-neo-installation-kit-for-wall-mounted", "sigenergy-sigenstor-neo-wandmontageset-11170072.png", None, "Wandmontage voor SigenStor Neo.", "Wall mounting for SigenStor Neo."),
    ("sigen-neo-kit-ground", "SigenStor Neo vloermontageset", "montage", "sigenstor-neo-installation-kit-for-ground-mounted", "sigenergy-sigenstor-neo-vloermontageset-11170071.png", None, "Vloermontage voor SigenStor Neo.", "Floor mounting for SigenStor Neo."),
]:
    sysn = "sigenstor-neo" if "neo" in id else "sigenstor"
    noff = None
    if nat and nat.startswith("6092"):
        noff = [natec("", nat, True)]
    elif nat:
        noff = [natec(nat, imgs=["https://natec.com/wp-content/uploads/2025/10/sigen_gateway_homepro_tp_front.webp"])]
    acc(id, "Sigenergy", name, func, sysn, h, img, noff, nl, en)
for id, name, func, h, img, nl, en in [
    ("hoymiles-hione-accessory-set", "HiOne accessoireset", "montage", "hoymiles-accessoire-kit-o-a-vloerplaat-en-topcover", "hoymiles-hione-accessoireset-hione-accessory-set.png", "Vloerplaat en topcover; per toren één set.", "Floor plate and top cover; one set per tower."),
    ("hoymiles-hibox-63t", "HiBox 63T gateway (noodstroom)", "noodstroom", "hoymiles-hione-backup-box-3-fase-hibox-63t-g3", "HoymilesBackupboxHiBox-63T-G3.png", "Laat het hele huis doordraaien bij stroomuitval.", "Keeps the whole home running during an outage."),
    ("hoymiles-hione-parallel", "HiOne parallelkabel", "kabel", "hoymiles-hione-expansion-kit", "hoymiles-hione-parallelkabel-hione-expansion-kit.png", "Koppelt een tweede toren als je meer dan vier modules gebruikt.", "Links a second tower when using more than four modules."),
]:
    acc(id, "Hoymiles", name, func, "hoymiles-hione", h, img, nl=nl, en=en)

# controle op dubbelen: zelfde id of zelfde leverancierreferentie twee keer
ids = [p["id"] for p in P]
assert len(ids) == len(set(ids)), [i for i in ids if ids.count(i) > 1]
seen = {}
for p in P:
    for o in p["offers"]:
        key = (o["supplier"], o["ref"] or o["sku"])
        if key in seen and key[1]:
            # zelfde Natec-pagina dekt soms twee varianten (bv. SigenStor 6/10, Gateway SP/TP): toegestaan
            if o["supplier"] == "natec":
                continue
            raise SystemExit(f"dubbel: {key} in {seen[key]} en {p['id']}")
        seen[key] = p["id"]
# afbeeldingsbronnen per product verzamelen (status: toestemming nodig)
for p in P:
    src = []
    for o in p["offers"]:
        for u in o.pop("images", []):
            src.append({"url": u, "supplier": o["supplier"], "status": "toestemming_nodig"})
    p["image_sources"] = src

SUP = {
    "apex": {"name": "Apex Power Supplies B.V.", "address": "Mercuriusplein 38B, 2685 LP Poeldijk", "phone": "+31 174 71 77 37",
             "web": "https://apexpowersupplies.com", "email": "", "account": "",
             "dropship": "Dropshipping naar de eindklant in NL. Verzendkosten dropship: altijd € 80 excl. btw per order (bron: apexpowersupplies.com/pages/verzending-levering, 7-12-2026). België € 150 excl. btw. Levertijd volgens orderbevestiging. Klant moet op afleverdatum thuis zijn; kosten van mislukte levering komen voor de besteller.",
             "ship_ex": 80, "ship_extra_ex": 0, "ship_heavy_ex": 80},
    "natec": {"name": "Natec Sunergy B.V.", "address": "Kantoor: Meerheide 101, 5521 DX Eersel · Magazijn: Pater van den Elsenlaan 4B, 5462 GG Veghel",
              "phone": "+31 73 684 0834", "web": "https://natec.com", "email": "info@natec.com", "account": "", "kvk": "17168905",
              "dropship": "Smart Delivery (drempellevering): levering binnen 7 werkdagen, alleen binnen Nederland, tot over de drempel bij de particuliere eindklant. Kosten excl. btw: batterij < 65 kg € 70 (+ € 20 per extra batterij), batterij > 65 kg € 90 (+ € 30 per extra batterij), omvormer + € 10. Bij afwezigheid van de eindklant kunnen extra kosten volgen en start de levertijd opnieuw. Bestellen via het formulier op natec.com/drempelleveringen met: naam organisatie, e-mail, naam en e-mail eindklant, telefoon bewoner, eigen referentie, leveradres, begane grond ja/nee, verdieping, lift ja/nee, batterij + aantal, omvormer, accessoires. Akkoord algemene voorwaarden Natec (bron: natec.com/drempelleveringen, 7-12-2026).",
              "ship_ex": 70, "ship_extra_ex": 20, "ship_heavy_ex": 90, "ship_heavy_extra_ex": 30, "ship_inverter_ex": 10,
              "form": "https://natec.com/drempelleveringen/"},
}
out = os.path.join(os.path.dirname(__file__), "..", "public", "app", "seed")
os.makedirs(out, exist_ok=True)
json.dump(P, open(os.path.join(out, "products.json"), "w"), ensure_ascii=False, indent=1)
json.dump(SUP, open(os.path.join(out, "suppliers.json"), "w"), ensure_ascii=False, indent=1)
from collections import Counter
print(len(P), Counter(p["type"] for p in P), Counter(p["brand"] for p in P))
print("met prijs:", sum(1 for p in P if p["price"]), " in calculator:", sum(1 for p in P if p["in_calc"]))
print("dubbel bij 2 leveranciers:", [p["id"] for p in P if len({o['supplier'] for o in p['offers']}) > 1])
