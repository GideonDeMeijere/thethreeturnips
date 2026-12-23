<?php
declare(strict_types=1);

// Bijsnijden van foto's na het uploaden (optie B: het weggesneden deel is daarna weg).

/** 600x400 PNG: left half red, right half blue. */
function make_two_tone_png(): string
{
    $f = tmp_dir() . '/two.png';
    $im = imagecreatetruecolor(600, 400);
    imagefilledrectangle($im, 0, 0, 299, 399, imagecolorallocate($im, 220, 0, 0));
    imagefilledrectangle($im, 300, 0, 599, 399, imagecolorallocate($im, 0, 0, 220));
    imagepng($im, $f);
    return $f;
}

function blue_ratio(string $jpegPath): float
{
    $im = imagecreatefromjpeg($jpegPath);
    $blue = $n = 0;
    for ($x = 0; $x < imagesx($im); $x += 10) {
        for ($y = 0; $y < imagesy($im); $y += 10) {
            $c = imagecolorat($im, $x, $y);
            $blue += (($c & 0xFF) > 150 && (($c >> 16) & 0xFF) < 100) ? 1 : 0;
            $n++;
        }
    }
    return $blue / $n;
}

function test_media_crop_keeps_only_region_and_makes_new_id()
{
    $app = admin_app();
    $id = $app->media()->store('litters', 'nest', make_two_tone_png());
    $new = $app->media()->crop('litters', 'nest', $id, 0.5, 0.0, 0.5, 1.0);
    assert_true($new !== $id && (bool) preg_match('/^[0-9a-f]{16}$/', $new), 'new id');
    assert_same(null, $app->media()->path('litters', 'nest', $id, 'l'), 'old large removed');
    assert_same(null, $app->media()->path('litters', 'nest', $id, 's'), 'old small removed');
    $l = $app->media()->path('litters', 'nest', $new, 'l');
    [$w, $h] = getimagesize($l);
    assert_same([300, 400], [$w, $h], 'cropped size');
    assert_true(blue_ratio($l) > 0.95, 'only the blue half is left');
    assert_true($app->media()->path('litters', 'nest', $new, 's') !== null, 'small made');
}

function test_media_crop_rejects_bad_region()
{
    $app = admin_app();
    $id = $app->media()->store('litters', 'nest', make_two_tone_png());
    foreach ([[0, 0, 0, 1], [0.6, 0, 0.5, 1], [-0.1, 0, 0.5, 0.5], [0, 0, 1, 0.001]] as [$x, $y, $w, $h]) {
        assert_throws(InvalidArgumentException::class, fn() => $app->media()->crop('litters', 'nest', $id, $x, $y, $w, $h));
    }
    assert_true($app->media()->path('litters', 'nest', $id, 'l') !== null, 'photo untouched');
}

function test_admin_crop_page()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01', 'status' => 'geboren']);
    $id = $app->media()->store('litters', $l['slug'], make_two_tone_png());
    $app->litters()->addPhoto($l['slug'], '2026-12-03', $id);
    $other = $app->media()->store('litters', $l['slug'], make_two_tone_png());
    $app->litters()->addPhoto($l['slug'], '2026-12-04', $other);
    $app->litters()->update($l['slug'], fn($x) => ['cover' => $other] + $x);
    $r = $app->handle('GET', "/beheer/bijsnijden/litters/{$l['slug']}/$id");
    assert_same(200, $r->status);
    assert_true(str_contains($r->body, "/media/litters/{$l['slug']}/$id-l.jpg"), 'large photo shown');
    assert_true(str_contains($r->body, 'name="csrf"'), 'csrf');
    assert_true(str_contains($r->body, 'data-ratio="3:2"'), 'litter photo: shape of the photo rows');
    assert_true(!str_contains($r->body, 'name="ratio"'), 'no shape choice: the site decides');
    assert_true(str_contains($r->body, '/assets/js/crop.js'), 'script');
    // links to it
    assert_true(str_contains($app->handle('GET', "/beheer/nesten/{$l['slug']}/fotos")->body, "/beheer/bijsnijden/litters/{$l['slug']}/$id"));
}

function test_admin_crop_litter_photo_replaces_references()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01', 'status' => 'geboren']);
    $a = $app->media()->store('litters', $l['slug'], make_two_tone_png());
    $b = $app->media()->store('litters', $l['slug'], make_two_tone_png());
    $app->litters()->addPhoto($l['slug'], '2026-12-03', $a);
    $app->litters()->addPhoto($l['slug'], '2026-12-03', $b);
    admin_post($app, "/beheer/nesten/{$l['slug']}/foto/$a/omslag", []);
    assert_true(str_contains($app->handle('GET', "/beheer/bijsnijden/litters/{$l['slug']}/$a")->body, 'data-ratio="4:3"'), 'cover: shape of the litter cards');
    $r = admin_post($app, "/beheer/bijsnijden/litters/{$l['slug']}/$a", ['x' => '0.5', 'y' => '0', 'w' => '0.5', 'h' => '0.5625']);
    assert_same(303, $r->status);
    assert_same("/beheer/nesten/{$l['slug']}/fotos#dag-2026-12-03", header_value($r, 'Location'));
    $after = $app->litters()->find($l['slug']);
    $ids = $after['days']['2026-12-03'] ?? null;
    assert_true(is_array($ids) && count($ids) === 2 && $ids[1] === $b && $ids[0] !== $a, 'same place, new id');
    assert_same($ids[0], $after['cover'], 'cover follows');
    assert_true(blue_ratio($app->media()->path('litters', $l['slug'], $ids[0], 'l')) > 0.95);
    assert_true(str_contains($app->handle('GET', "/beheer/nesten/{$l['slug']}/fotos")->body, 'Foto bijgesneden'));
}

function test_admin_crop_dog_and_site_photos()
{
    $app = admin_app();
    admin_login();
    $dog = $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $d = $app->media()->store('dogs', $dog['slug'], make_two_tone_png());
    $app->dogs()->update($dog['slug'], fn($x) => ['photos' => [$d], 'profile_photo' => $d] + $x);
    assert_true(str_contains($app->handle('GET', "/beheer/bijsnijden/dogs/{$dog['slug']}/$d")->body, 'data-ratio="4:3"'), 'profile photo: shape of the dog cards');
    $r = admin_post($app, "/beheer/bijsnijden/dogs/{$dog['slug']}/$d", ['x' => '0', 'y' => '0', 'w' => '0.5', 'h' => '0.5625']);
    assert_same("/beheer/honden/{$dog['slug']}#fotos", header_value($r, 'Location'));
    $after = $app->dogs()->find($dog['slug']);
    assert_true($after['photos'][0] !== $d && $after['profile_photo'] === $after['photos'][0], 'dog refs follow');

    $h = $app->media()->store('site', 'site', make_two_tone_png());
    $o = $app->media()->store('site', 'site', make_two_tone_png());
    $app->site()->save(['home' => ['hero' => $h], 'about' => ['photos' => [$o]]]);
    assert_true(str_contains($app->handle('GET', "/beheer/bijsnijden/site/site/$h")->body, 'data-ratio="3:2"'), 'hero: shape of the homepage photo');
    admin_post($app, "/beheer/bijsnijden/site/site/$h", ['x' => '0', 'y' => '0', 'w' => '0.5', 'h' => '0.5']);
    $r = admin_post($app, "/beheer/bijsnijden/site/site/$o", ['x' => '0', 'y' => '0', 'w' => '0.5', 'h' => '0.5']);
    assert_same('/beheer/teksten/over-ons', header_value($r, 'Location'));
    $site = $app->site()->get();
    assert_true($site['home']['hero'] !== $h && $app->media()->path('site', 'site', $site['home']['hero'], 'l') !== null, 'hero follows');
    assert_true($site['about']['photos'][0] !== $o && $app->media()->path('site', 'site', $site['about']['photos'][0], 'l') !== null, 'about follows');
}

function test_admin_crop_unknown_or_bad_input()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01', 'status' => 'geboren']);
    $loose = $app->media()->store('litters', $l['slug'], make_two_tone_png()); // not part of the litter
    assert_same(404, $app->handle('GET', "/beheer/bijsnijden/litters/{$l['slug']}/$loose")->status);
    assert_same(404, $app->handle('GET', '/beheer/bijsnijden/honden/x/0123456789abcdef')->status);
    $id = $app->media()->store('litters', $l['slug'], make_two_tone_png());
    $app->litters()->addPhoto($l['slug'], '2026-12-03', $id);
    $r = admin_post($app, "/beheer/bijsnijden/litters/{$l['slug']}/$id", ['x' => '0.9', 'y' => '0', 'w' => '0.5', 'h' => '1']);
    assert_same(422, $r->status);
    assert_true(str_contains($r->body, 'Dit kader past niet op de foto.'));
    assert_true($app->media()->path('litters', $l['slug'], $id, 'l') !== null, 'unchanged');
    $r = admin_post($app, "/beheer/bijsnijden/litters/{$l['slug']}/$id", ['x' => '0', 'y' => '0', 'w' => '0.5', 'h' => '1']);
    assert_same(422, $r->status, 'wrong shape');
    assert_true(str_contains($r->body, 'Dit kader heeft niet de vorm van het vak op de website.'));
    assert_true($app->media()->path('litters', $l['slug'], $id, 'l') !== null, 'unchanged after wrong shape');
    $r = admin_post($app, "/beheer/bijsnijden/litters/{$l['slug']}/$id", ['x' => '0', 'y' => '0', 'w' => '1', 'h' => '1'], false);
    assert_same(400, $r->status, 'csrf');
}

function test_admin_crop_requires_login()
{
    $app = admin_app();
    $r = $app->handle('GET', '/beheer/bijsnijden/litters/x/0123456789abcdef');
    assert_same(303, $r->status);
}

function test_admin_crop_first_photo_counts_as_profile_and_cover()
{
    $app = admin_app();
    admin_login();
    // Zonder gekozen profielfoto toont de site de eerste foto op de kaart (4:3).
    $dog = $app->dogs()->create(['call_name' => 'Max', 'breed' => 'whippet', 'sex' => 'reu']);
    $a = $app->media()->store('dogs', $dog['slug'], make_two_tone_png());
    $b = $app->media()->store('dogs', $dog['slug'], make_two_tone_png());
    $app->dogs()->update($dog['slug'], fn($x) => ['photos' => [$a, $b]] + $x);
    assert_true(str_contains($app->handle('GET', "/beheer/bijsnijden/dogs/{$dog['slug']}/$a")->body, 'data-ratio="4:3"'));
    assert_true(str_contains($app->handle('GET', "/beheer/bijsnijden/dogs/{$dog['slug']}/$b")->body, 'data-ratio="3:2"'));
}

function test_public_photo_frames_have_fixed_shapes()
{
    $css = (string) file_get_contents(__DIR__ . '/../public/assets/css/site.css');
    assert_true((bool) preg_match('/\.hero-img img\{[^}]*aspect-ratio:3\/2/', $css), 'hero 3:2');
    assert_true((bool) preg_match('/\.card-img img\{[^}]*aspect-ratio:4\/3/', $css), 'cards 4:3');
    assert_true((bool) preg_match('/\.profile-img img\{[^}]*aspect-ratio:4\/3/', $css), 'profile 4:3');
    assert_true((bool) preg_match('/\.photo-grid img\{[^}]*aspect-ratio:3\/2/', $css), 'rows 3:2');
}
