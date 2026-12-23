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
        return $this->save($kind, $slug, $this->processor->process($srcPath));
    }

    /** Slaat een foto op die al in het geheugen staat (geen tijdelijk bestand nodig). */
    public function storeBytes(string $kind, string $slug, string $bytes): string
    {
        if (!self::validKind($kind, $slug)) {
            throw new \InvalidArgumentException('Ongeldige map');
        }
        return $this->save($kind, $slug, $this->processor->processBytes($bytes));
    }

    /** @param array{large:string, small:string} $r */
    private function save(string $kind, string $slug, array $r): string
    {
        $dir = $this->dir($kind, $slug);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            error_log('Foto opslaan: kan map niet maken: ' . $dir);
            throw new ImageRejected('De website mag de foto niet opslaan (map voor foto\'s is niet schrijfbaar op de hosting).');
        }
        $id = bin2hex(random_bytes(8));
        if (@file_put_contents("$dir/$id-l.jpg", $r['large'], LOCK_EX) === false || @file_put_contents("$dir/$id-s.jpg", $r['small'], LOCK_EX) === false) {
            @unlink("$dir/$id-l.jpg");
            error_log('Foto opslaan: kan niet schrijven in ' . $dir);
            throw new ImageRejected('De website mag de foto niet opslaan (map voor foto\'s is niet schrijfbaar op de hosting).');
        }
        return $id;
    }

    /**
     * Snijdt een foto bij tot het kader (x, y, breedte, hoogte als deel van de foto, 0..1).
     * Maakt een nieuwe foto (nieuw id, zodat browsers geen oude versie tonen) en verwijdert de oude:
     * het weggesneden deel is daarna weg.
     * @throws \InvalidArgumentException bij een kader dat niet op de foto past of een onbekende foto
     */
    public function crop(string $kind, string $slug, string $id, float $x, float $y, float $w, float $h, ?float $ratio = null): string
    {
        $eps = 0.0005;
        foreach ([$x, $y, $w, $h] as $v) {
            if (!is_finite($v)) {
                throw new \InvalidArgumentException(self::BAD_CROP);
            }
        }
        if ($x < 0 || $y < 0 || $w < 0.02 || $h < 0.02 || $x + $w > 1 + $eps || $y + $h > 1 + $eps) {
            throw new \InvalidArgumentException(self::BAD_CROP);
        }
        $src = $this->path($kind, $slug, $id, 'l');
        $im = $src ? @imagecreatefromjpeg($src) : false;
        if ($im === false) {
            throw new \InvalidArgumentException('Deze foto bestaat niet meer.');
        }
        $W = imagesx($im);
        $H = imagesy($im);
        // De vorm van het vak op de website (breedte/hoogte); 2% speling voor afronding.
        if ($ratio !== null && abs(($w * $W) / ($h * $H) - $ratio) / $ratio > 0.02) {
            throw new \InvalidArgumentException(self::BAD_SHAPE);
        }
        $px = (int) round($x * $W);
        $py = (int) round($y * $H);
        $pw = max(1, min($W - $px, (int) round($w * $W)));
        $ph = max(1, min($H - $py, (int) round($h * $H)));
        $part = imagecrop($im, ['x' => $px, 'y' => $py, 'width' => $pw, 'height' => $ph]);
        if ($part === false) {
            throw new \InvalidArgumentException(self::BAD_CROP);
        }
        $tmp = $this->dir($kind, $slug) . "/$id-crop.tmp";
        imagejpeg($part, $tmp, 95);
        try {
            $new = $this->store($kind, $slug, $tmp);
        } finally {
            @unlink($tmp);
        }
        @unlink($this->dir($kind, $slug) . "/$id-l.jpg");
        @unlink($this->dir($kind, $slug) . "/$id-s.jpg");
        return $new;
    }

    public const BAD_CROP = 'Dit kader past niet op de foto.';
    public const BAD_SHAPE = 'Dit kader heeft niet de vorm van het vak op de website.';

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
