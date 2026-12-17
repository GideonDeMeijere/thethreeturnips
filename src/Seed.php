<?php
declare(strict_types=1);

namespace Kennel;

/**
 * Standaardinhoud: de map seed/ (content/ en media/), vastgelegd van de testsite.
 * Wordt alleen in een LEGE datamap gezet; bestaande inhoud wordt nooit overschreven.
 */
final class Seed
{
    public static function dir(): string
    {
        return dirname(__DIR__) . '/seed';
    }

    /** @return int aantal gekopieerde bestanden (0 als de datamap al inhoud heeft) */
    public static function install(string $dataDir, ?string $from = null): int
    {
        $from ??= self::dir();
        $dataDir = rtrim($dataDir, '/');
        if (is_file("$dataDir/content/site.json") || glob("$dataDir/content/*/*.json")) {
            return 0;
        }
        $n = 0;
        foreach (['content', 'media'] as $top) {
            if (!is_dir("$from/$top")) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$from/$top", \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                $rel = substr($file->getPathname(), strlen($from) + 1);
                $target = "$dataDir/$rel";
                if (!is_dir(dirname($target))) {
                    mkdir(dirname($target), 0775, true);
                }
                copy($file->getPathname(), $target);
                $n++;
            }
        }
        return $n;
    }
}
