# wattpack webshop

PHP 8 zonder framework. `public/` is de inhoud van public_html op Hostinger.
Gegevens (producten, bestellingen, instellingen, Mollie-sleutels, foto's) staan op de server buiten public_html in `../wattpack-data` en zitten **niet** in deze repository.

- Winkel: https://wattpack.eu (wattpack.nl stuurt door)
- Beheer: alleen op het Hostinger-beheeradres onder `/beheer`, niet op wattpack.eu/.nl
- `deploy/wattpack.zip` is het pakket dat op Hostinger wordt uitgepakt.
- Lokaal testen: `php -S 127.0.0.1:8088 -t public router.php`
