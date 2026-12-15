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
    public const MAX_PIXELS = 40_000_000;
    public const LARGE = 1600;
    public const SMALL = 400;
    public const QUALITY = 82;
    private const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /** @return array{large:string, small:string, width:int, height:int} */
    public function process(string $srcPath): array
    {
        if (!is_file($srcPath) || filesize($srcPath) === 0) {
            throw new ImageRejected('Dit bestand is geen foto.');
        }
        if (filesize($srcPath) > self::MAX_BYTES) {
            throw new ImageRejected('Deze foto is te groot.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($srcPath);
        if (!in_array($mime, self::MIMES, true)) {
            throw new ImageRejected('Dit bestand is geen foto.');
        }
        $info = @getimagesize($srcPath);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw new ImageRejected('Dit bestand is geen foto.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new ImageRejected('Deze foto is te groot.');
        }
        $im = @imagecreatefromstring((string) file_get_contents($srcPath));
        if ($im === false) {
            throw new ImageRejected('Deze foto kan niet gelezen worden.');
        }
        if ($mime === 'image/jpeg') {
            $im = $this->applyOrientation($im, $srcPath);
        }
        $large = $this->fit($im, self::LARGE);
        $small = $this->fit($im, self::SMALL);
        $out = ['large' => $this->jpeg($large), 'small' => $this->jpeg($small), 'width' => imagesx($large), 'height' => imagesy($large)];
        return $out;
    }

    private function applyOrientation(\GdImage $im, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $im;
        }
        $exif = @exif_read_data($path);
        $o = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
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
