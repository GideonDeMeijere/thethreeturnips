<?php
declare(strict_types=1);
// Inhoud als SQL voor MySQL/MariaDB (bijv. voor phpMyAdmin):
//   php bin/export-sql.php --seed > seed/kennel-mysql.sql     standaardinhoud (de testsite) uit seed/
//   php bin/export-sql.php > inhoud.sql                       de inhoud van deze site
// Optioneel: --prefix=kennel_   (voorvoegsel van de tabellen)
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../src/bootstrap.php';
$prefix = 'kennel_';
foreach ($argv as $a) {
    if (str_starts_with($a, '--prefix=')) {
        $prefix = substr($a, 9);
    }
}
if (in_array('--seed', $argv, true)) {
    $store = new Kennel\Store\JsonStore(Kennel\Seed::dir());
    $when = '2026-12-23 00:00:00'; // vast, zodat het bestand alleen verandert als de inhoud verandert
} else {
    $store = (new Kennel\App(kennel_config()))->store();
    $when = null;
}
echo Kennel\Store\SqlExport::sql($store->all(), $prefix, $when);
