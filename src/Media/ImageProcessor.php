<?php
declare(strict_types=1);

namespace Kennel\Media;

/**
 * Validates an uploaded image and re-encodes it as JPEG in two sizes.
 * Re-encoding drops all metadata (EXIF/GPS) and any non-image payload.
 */
final class ImageProcessor
{
    public const MAX_BYTES = 15 * 1024 * 1024;
    public const MAX_PIXELS = 25_000_000;
    public const LARGE = 1600;
    public const SMALL = 400;
    public const QUALITY = 82;
    private const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /** @param ?int $memoryLimit bytes; null = read PHP's memory_limit */
    public function __construct(private ?int $memoryLimit = null)
    {
    }

    /** @return array{large:string, small:string, width:int, height:int} */
    public function process(string $srcPath): array
    {
        if (!is_file($srcPath) || filesize($srcPath) === 0) {
            throw new ImageRejected('Dit bestand is geen foto.');
        }
        if (filesize($srcPath) > self::MAX_BYTES) {
            throw new ImageRejected('Deze foto is te groot.');
        }
        return $this->processBytes((string) file_get_contents($srcPath));
    }

    /**
     * Zelfde als process(), maar vanuit het geheugen: geen tijdelijk bestand nodig.
     * @return array{large:string, small:string, width:int, height:int}
     */
    public function processBytes(string $bytes): array
    {
        if ($bytes === '') {
            throw new ImageRejected('Dit bestand is geen foto.');
        }
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new ImageRejected('Deze foto is te groot.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if (!in_array($mime, self::MIMES, true)) {
            throw new ImageRejected('Dit bestand is geen foto.');
        }
        $info = @getimagesizefromstring($bytes);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw new ImageRejected('Dit bestand is geen foto.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new ImageRejected('Deze foto is te groot.');
        }
        $rotate = $mime === 'image/jpeg' && $this->orientation($bytes) !== 1;
        // A decoded bitmap needs ~5 bytes per pixel (+ a second copy when rotating) plus the large/small copies.
        $need = (int) ($info[0] * $info[1] * 5 * ($rotate ? 2 : 1) + self::LARGE * self::LARGE * 5 + strlen($bytes) + 4 * 1024 * 1024);
        if ($need > $this->available()) {
            throw new ImageRejected('Deze foto is te groot.');
        }
        $im = @imagecreatefromstring($bytes);
        if ($im === false) {
            throw new ImageRejected('Deze foto kan niet gelezen worden.');
        }
        if ($mime === 'image/jpeg') {
            $im = $this->applyOrientation($im, $bytes);
        }
        $large = $this->fit($im, self::LARGE);
        $small = $this->fit($im, self::SMALL);
        $out = ['large' => $this->jpeg($large), 'small' => $this->jpeg($small), 'width' => imagesx($large), 'height' => imagesy($large)];
        return $out;
    }

    private function orientation(string $bytes): int
    {
        if (!function_exists('exif_read_data')) {
            return 1;
        }
        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, $bytes);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);
        return is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
    }

    private function available(): int
    {
        $limit = $this->memoryLimit ?? self::bytes((string) ini_get('memory_limit'));
        return $limit <= 0 ? PHP_INT_MAX : $limit - memory_get_usage();
    }

    private static function bytes(string $v): int
    {
        $v = trim($v);
        if ($v === '' || $v === '-1') {
            return -1;
        }
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    private function applyOrientation(\GdImage $im, string $bytes): \GdImage
    {
        $o = $this->orientation($bytes);
        $angle = match ($o) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $im;
        }
        $rot = imagerotate($im, $angle, 0);
        return $rot === false ? $im : $rot;
    }

    private function fit(\GdImage $im, int $max): \GdImage
    {
        $w = imagesx($im);
        $h = imagesy($im);
        if (max($w, $h) <= $max) {
            $nw = $w;
            $nh = $h;
        } elseif ($w >= $h) {
            $nw = $max;
            $nh = max(1, (int) round($h * $max / $w));
        } else {
            $nh = $max;
            $nw = max(1, (int) round($w * $max / $h));
        }
        // Copy onto a white canvas: flattens PNG/WebP transparency for JPEG.
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    private function jpeg(\GdImage $im): string
    {
        imageinterlace($im, true);
        ob_start();
        imagejpeg($im, null, self::QUALITY);
        return (string) ob_get_clean();
    }
}
