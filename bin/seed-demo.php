<?php
declare(strict_types=1);
// Vult een LEGE datamap met voorbeeldinhoud: php bin/seed-demo.php
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../src/bootstrap.php';
$app = new Kennel\App(kennel_config());
if ($app->dogs()->all() || $app->litters()->all(true)) {
    fwrite(STDERR, "De datamap bevat al inhoud; er is niets veranderd.\n");
    exit(1);
}
Kennel\Demo::seed($app);
echo "Voorbeeldinhoud toegevoegd in " . $app->dataDir() . "\n";
