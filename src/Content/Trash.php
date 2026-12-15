<?php
declare(strict_types=1);

namespace Kennel\Content;

use InvalidArgumentException;

/** Moves files/directories into data/trash/<entry>/ so they can be restored for 30 days. */
final class Trash
{
    private string $dir;

    public function __construct(private string $dataDir)
    {
        $this->dataDir = rtrim($dataDir, '/');
        $this->dir = $this->dataDir . '/trash';
    }

    /** @param string[] $paths absolute paths inside the data dir (files or directories) */
    public function move(string $kind, string $slug, array $paths, array $meta): string
    {
        $entry = date('YmdHis') . '-' . preg_replace('/[^a-z0-9-]/', '', $kind) . '-' . preg_replace('/[^a-z0-9-]/', '', $slug) . '-' . bin2hex(random_bytes(3));
        $base = "{$this->dir}/$entry";
        mkdir("$base/files", 0775, true);
        $moved = [];
        foreach ($paths as $p) {
            if (!file_exists($p)) {
                continue;
            }
            $rel = $this->relative($p);
            $target = "$base/files/$rel";
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0775, true);
            }
            rename($p, $target);
            $moved[] = $rel;
        }
        file_put_contents("$base/meta.json", json_encode($meta + ['kind' => $kind, 'slug' => $slug, 'created' => time(), 'files' => $moved], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $entry;
    }

    /** @return array<int, array> newest first; each meta + 'entry' */
    public function list(): array
    {
        if (!is_dir($this->dir)) {
            return [];
        }
        $out = [];
        foreach (scandir($this->dir, SCANDIR_SORT_DESCENDING) as $e) {
            $meta = $this->get($e);
            if ($meta !== null) {
                $out[] = $meta + ['entry' => $e];
            }
        }
        return $out;
    }

    /** Moves files back; returns the entry's meta so callers can re-link content. */
    public function restore(string $entry): array
    {
        $meta = $this->get($entry) ?? throw new InvalidArgumentException('Onbekend item in prullenbak');
        $base = "{$this->dir}/$entry";
        // Never overwrite or lose anything: refuse when any target already exists.
        foreach ($meta['files'] as $rel) {
            if (str_contains((string) $rel, '..') || file_exists("{$this->dataDir}/$rel")) {
                throw new \RuntimeException('Er staat al iets met dezelfde naam op de website.');
            }
        }
        foreach ($meta['files'] as $rel) {
            $target = "{$this->dataDir}/$rel";
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0775, true);
            }
            if (file_exists("$base/files/$rel")) {
                rename("$base/files/$rel", $target);
            }
        }
        self::rrmdir($base);
        return $meta;
    }

    public function purge(int $days = 30, ?int $now = null): int
    {
        $now ??= time();
        $n = 0;
        foreach ($this->list() as $m) {
            if (($m['created'] ?? 0) < $now - $days * 86400) {
                self::rrmdir("{$this->dir}/{$m['entry']}");
                $n++;
            }
        }
        return $n;
    }

    public function get(string $entry): ?array
    {
        if (!preg_match('/^[0-9]{14}-[a-z0-9-]+$/', $entry)) {
            return null;
        }
        $f = "{$this->dir}/$entry/meta.json";
        $m = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        return is_array($m) ? $m : null;
    }

    private function relative(string $path): string
    {
        $real = realpath($path);
        $root = realpath($this->dataDir);
        if ($real === false || $root === false || !str_starts_with($real, $root . '/')) {
            throw new InvalidArgumentException('Pad buiten de datamap');
        }
        return substr($real, strlen($root) + 1);
    }

    public static function rrmdir(string $d): void
    {
        if (!is_dir($d)) {
            return;
        }
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($d, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $f) {
            $f->isDir() && !$f->isLink() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir($d);
    }
}
