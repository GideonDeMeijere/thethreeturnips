<?php
declare(strict_types=1);

namespace Kennel\Store;

use InvalidArgumentException;
use RuntimeException;

/** JSON files under a base directory: atomic writes, locked read-modify-write. */
final class JsonStore implements Store
{
    public function __construct(private string $baseDir)
    {
    }

    public function read(string $rel, array $default = []): array
    {
        $path = $this->path($rel);
        if (!is_file($path)) {
            return $default;
        }
        $raw = file_get_contents($path);
        $data = json_decode((string) $raw, true);
        return is_array($data) ? $data : $default;
    }

    public function write(string $rel, array $data): void
    {
        $path = $this->path($rel);
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("Kan map niet maken: $dir");
        }
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException("Kan bestand niet opslaan: $rel");
        }
    }

    /** @param callable(array):?array $fn  return null to abort without writing */
    public function update(string $rel, callable $fn, array $default = []): ?array
    {
        $path = $this->path($rel);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $lock = fopen($path . '.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException("Kan bestand niet vergrendelen: $rel");
        }
        try {
            flock($lock, LOCK_EX);
            $data = $fn($this->read($rel, $default));
            if ($data === null) {
                return null;
            }
            $this->write($rel, $data);
            return $data;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return string[] slugs of *.json files, sorted */
    public function list(string $relDir): array
    {
        $dir = $this->path($relDir);
        if (!is_dir($dir)) {
            return [];
        }
        $out = [];
        foreach (scandir($dir) as $f) {
            if (str_ends_with($f, '.json')) {
                $out[] = substr($f, 0, -5);
            }
        }
        sort($out);
        return $out;
    }

    public function delete(string $rel): void
    {
        $path = $this->path($rel);
        @unlink($path);
        @unlink($path . '.lock');
    }

    /** Bij bestanden staat het document al in de datamap. */
    public function detach(string $rel): void
    {
        $this->path($rel);
    }

    public function attach(string $rel): void
    {
        $this->path($rel);
    }

    public function all(): array
    {
        $out = [];
        $root = rtrim($this->baseDir, '/');
        foreach ([...(glob("$root/content/*.json") ?: []), ...(glob("$root/content/*/*.json") ?: [])] as $f) {
            $out[substr($f, strlen($root) + 1)] = $this->read(substr($f, strlen($root) + 1));
        }
        return $out;
    }

    public function baseDir(): string
    {
        return $this->baseDir;
    }

    private function path(string $rel): string
    {
        if ($rel === '' || str_starts_with($rel, '/') || str_contains($rel, '..') || str_contains($rel, "\0") || str_contains($rel, '\\')) {
            throw new InvalidArgumentException('Ongeldig pad');
        }
        return rtrim($this->baseDir, '/') . '/' . $rel;
    }
}
