<?php
declare(strict_types=1);
// Vult een LEGE datamap met de standaardinhoud uit seed/ (honden, nesten, teksten en foto's): php bin/seed-demo.php
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../src/bootstrap.php';
$app = new Kennel\App(kennel_config());
if ($app->dogs()->all() || $app->litters()->all(true)) {
    fwrite(STDERR, "De datamap bevat al inhoud; er is niets veranderd.\n");
    exit(1);
}
$n = Kennel\Seed::install($app->dataDir());
if ($app->store() instanceof Kennel\Store\DbStore) {
    $app->store()->importFiles(); // teksten, honden en nesten in MySQL; de foto's blijven in de datamap
}
echo "Standaardinhoud toegevoegd in " . $app->dataDir() . " ($n bestanden)\n";
