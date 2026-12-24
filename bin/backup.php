<?php
declare(strict_types=1);
// Maakt een back-up in data/backups en bewaart de nieuwste 8.
// Gebruik: php bin/backup.php [--texts-only]
// Bijvoorbeeld wekelijks via cron: 17 3 * * 0 php /pad/naar/site/bin/backup.php
require __DIR__ . '/../src/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$app = new Kennel\App(kennel_config());
$path = Kennel\Backup::rotate($app->filesDir(), 8, null, in_array('--texts-only', $argv, true), $app->store());
echo "Back-up gemaakt: $path\n";
