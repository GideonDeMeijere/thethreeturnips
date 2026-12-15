<?php
declare(strict_types=1);

use Kennel\Content\Trash;
use Kennel\Media\ImageProcessor;
use Kennel\Media\ImageRejected;
use Kennel\Media\MediaStore;

function make_png(int $w, int $h): string
{
    $f = tmp_dir() . '/img.png';
    $im = imagecreatetruecolor($w, $h);
    imagefilledrectangle($im, 0, 0, $w - 1, $h - 1, imagecolorallocate($im, 200, 60, 60));
    imagepng($im, $f);
    return $f;
}

/** JPEG (landscape 300x200) with an EXIF APP1 segment: Orientation=6 and a GPS marker string. */
function make_exif_jpeg(): string
{
    $im = imagecreatetruecolor(300, 200);
    ob_start();
    imagejpeg($im);
    $jpg = (string) ob_get_clean();
    // Big-endian TIFF: IFD0 with Orientation (0x0112, SHORT, 1, value 6)
    $tiff = "MM\x00\x2A\x00\x00\x00\x08" . "\x00\x01" . "\x01\x12\x00\x03\x00\x00\x00\x01\x00\x06\x00\x00" . "\x00\x00\x00\x00" . 'GPSLatitude52.0';
    $app1 = "Exif\x00\x00" . $tiff;
    $seg = "\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1;
    $f = tmp_dir() . '/exif.jpg';
    file_put_contents($f, substr($jpg, 0, 2) . $seg . substr($jpg, 2));
    return $f;
}

function test_media_resizes_two_sizes()
{
    $r = (new ImageProcessor())->process(make_png(3000, 2000));
    $l = imagecreatefromstring($r['large']);
    $s = imagecreatefromstring($r['small']);
    assert_same([1600, 1067], [imagesx($l), imagesy($l)]);
    assert_same([400, 267], [imagesx($s), imagesy($s)]);
    assert_same([1600, 1067], [$r['width'], $r['height']]);
}

function test_media_small_image_not_upscaled()
{
    $r = (new ImageProcessor())->process(make_png(300, 200));
    assert_same([300, 200], [$r['width'], $r['height']]);
}

function test_media_strips_exif_and_rotates()
{
    $src = make_exif_jpeg();
    assert_true(str_contains(file_get_contents($src), 'Exif'));
    $r = (new ImageProcessor())->process($src);
    assert_true(!str_contains($r['large'], 'Exif') && !str_contains($r['large'], 'GPS'));
    assert_true(!str_contains($r['small'], 'Exif'));
    assert_same([200, 300], [$r['width'], $r['height']], 'portrait after Orientation=6');
}

function test_media_rejects_non_image()
{
    $f = tmp_dir() . '/fake.jpg';
    file_put_contents($f, "<?php echo 'hi';");
    assert_throws(ImageRejected::class, fn() => (new ImageProcessor())->process($f), 'Dit bestand is geen foto.');
}

function test_media_rejects_huge_dimensions_before_decoding()
{
    $f = make_png(1, 1);
    $b = file_get_contents($f);
    // IHDR width/height live at byte 16..23
    $b = substr($b, 0, 16) . pack('NN', 12000, 9000) . substr($b, 24);
    file_put_contents($f, $b);
    assert_throws(ImageRejected::class, fn() => (new ImageProcessor())->process($f), 'Deze foto is te groot.');
}

function test_media_store_and_paths()
{
    $d = tmp_dir();
    $m = new MediaStore($d);
    $id = $m->store('litters', 'nest-a', make_png(800, 600));
    assert_true((bool) preg_match('/^[0-9a-f]{16}$/', $id));
    assert_true(is_file($m->path('litters', 'nest-a', $id, 'l')));
    assert_true(is_file($m->path('litters', 'nest-a', $id, 's')));
    assert_same(null, $m->path('litters', '../x', $id, 'l'));
    assert_same(null, $m->path('etc', 'nest-a', $id, 'l'));
    assert_same(null, $m->path('litters', 'nest-a', $id, 'x'));
    assert_same(null, $m->path('litters', 'nest-a', 'ffffffffffffffff', 'l'));
    $m->remove('litters', 'nest-a', $id, new Trash($d), ['date' => '2027-01-01']);
    assert_same(null, $m->path('litters', 'nest-a', $id, 'l'));
    assert_same(1, count((new Trash($d))->list()));
}
