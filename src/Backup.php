<?php
declare(strict_types=1);

namespace Kennel;

use Kennel\Store\DbStore;
use Kennel\Store\Store;
use RuntimeException;
use ZipArchive;

final class Backup
{
    /** Zips the data dir (without backups/, state/ and lock files). $textsOnly skips media/ and trash/. */
    public static function zip(string $dataDir, string $target, bool $textsOnly = false, ?Store $store = null): void
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('zip-extensie ontbreekt');
        }
        $root = realpath($dataDir);
        if ($root === false) {
            throw new RuntimeException('Datamap bestaat niet');
        }
        $z = new ZipArchive();
        if ($z->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Kan back-up niet maken');
        }
        $skip = $textsOnly ? ['backups', 'state', 'media', 'trash'] : ['backups', 'state'];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $rel = substr($file->getPathname(), strlen($root) + 1);
            if (in_array(explode('/', $rel)[0], $skip, true) || str_ends_with($rel, '.lock') || str_ends_with($rel, '.tmp')) {
                continue;
            }
            $z->addFile($file->getPathname(), $rel);
            // JPEGs are already compressed
            if (str_ends_with($rel, '.jpg')) {
                $z->setCompressionName($rel, ZipArchive::CM_STORE);
            }
        }
        if ($store instanceof DbStore) {
            // De teksten staan in MySQL: als dezelfde bestanden in de back-up, zodat hij er hetzelfde uitziet.
            foreach ($store->all() as $rel => $data) {
                $z->addFromString($rel, (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        }
        $z->close();
    }

    /** Writes a backup into data/backups and keeps only the newest $keep. Returns the path. */
    public static function rotate(string $dataDir, int $keep = 8, ?string $name = null, bool $textsOnly = false, ?Store $store = null): string
    {
        $dir = rtrim($dataDir, '/') . '/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0770, true);
        }
        // Met een willekeurig stuk in de naam: zo is hij niet te raden als de map ooit via het web bereikbaar is.
        $name ??= 'threeturnips-backup-' . date('Y-m-d-His') . ($textsOnly ? '-teksten' : '') . '-' . bin2hex(random_bytes(8));
        $path = "$dir/$name.zip";
        self::zip($dataDir, $path, $textsOnly, $store);
        $all = glob("$dir/*.zip") ?: [];
        usort($all, fn($a, $b) => filemtime($b) <=> filemtime($a) ?: strcmp($b, $a));
        foreach (array_slice($all, $keep) as $old) {
            unlink($old);
        }
        return $path;
    }
}
