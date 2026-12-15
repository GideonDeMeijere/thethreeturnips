<?php
declare(strict_types=1);

namespace Kennel\Media;

use Kennel\Content\Trash;

/** Stores processed photos as data/media/<kind>/<slug>/<id>-{l,s}.jpg */
final class MediaStore
{
    public const KINDS = ['dogs', 'litters', 'site'];

    public function __construct(private string $dataDir, private ?ImageProcessor $processor = null)
    {
        $this->dataDir = rtrim($dataDir, '/');
        $this->processor ??= new ImageProcessor();
    }

    /** @throws ImageRejected */
    public function store(string $kind, string $slug, string $srcPath): string
    {
        if (!self::validKind($kind, $slug)) {
            throw new \InvalidArgumentException('Ongeldige map');
        }
        $r = $this->processor->process($srcPath);
        $dir = $this->dir($kind, $slug);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $id = bin2hex(random_bytes(8));
        file_put_contents("$dir/$id-l.jpg", $r['large'], LOCK_EX);
        file_put_contents("$dir/$id-s.jpg", $r['small'], LOCK_EX);
        return $id;
    }

    public function path(string $kind, string $slug, string $id, string $size): ?string
    {
        if (!self::validKind($kind, $slug) || !preg_match('/^[0-9a-f]{16}$/', $id) || !in_array($size, ['l', 's'], true)) {
            return null;
        }
        $p = $this->dir($kind, $slug) . "/$id-$size.jpg";
        return is_file($p) ? $p : null;
    }

    public function remove(string $kind, string $slug, string $id, Trash $trash, array $meta = []): void
    {
        $paths = array_filter([$this->path($kind, $slug, $id, 'l'), $this->path($kind, $slug, $id, 's')]);
        if ($paths) {
            $trash->move('photo', $slug, array_values($paths), $meta + ['owner_kind' => $kind, 'id' => $id]);
        }
    }

    public function dir(string $kind, string $slug): string
    {
        return "{$this->dataDir}/media/$kind/$slug";
    }

    public static function url(string $kind, string $slug, ?string $id, string $size = 's'): string
    {
        return $id ? "/media/$kind/$slug/$id-$size.jpg" : '/assets/img/placeholder.svg';
    }

    private static function validKind(string $kind, string $slug): bool
    {
        return in_array($kind, self::KINDS, true) && (bool) preg_match('/^[a-z0-9-]+$/', $slug);
    }
}
