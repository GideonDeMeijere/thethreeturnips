<?php
declare(strict_types=1);

function upload_fixture(): array
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01', 'status' => 'geboren']);
    return [$app, $l['slug']];
}

function test_upload_form_preselects_current()
{
    [$app, $slug] = upload_fixture();
    $b = $app->handle('GET', '/beheer/fotos')->body;
    assert_true(str_contains($b, 'value="' . $slug . '" selected'), 'current litter preselected');
    assert_true(str_contains($b, 'data-born="2026-12-01"'));
    assert_true(str_contains($b, "Sleep hier uw foto's naartoe"));
}

function test_upload_stores_under_date()
{
    [$app, $slug] = upload_fixture();
    fake_upload('photo', [make_png(900, 600)]);
    $r = admin_post($app, '/beheer/fotos/upload', ['litter' => $slug, 'date' => '2026-12-05']);
    $_FILES = [];
    assert_same(200, $r->status, $r->body);
    $j = json_decode($r->body, true);
    assert_same(true, $j['ok']);
    assert_same([$j['id']], $app->litters()->find($slug)['days']['2026-12-05']);
    assert_same("/media/litters/$slug/{$j['id']}-s.jpg", $j['thumb']);
}

function test_upload_requires_session()
{
    [$app, $slug] = upload_fixture();
    $_SESSION = [];
    fake_upload('photo', [make_png(100, 100)]);
    $r = admin_post($app, '/beheer/fotos/upload', ['litter' => $slug, 'date' => '2026-12-05'], false);
    $_FILES = [];
    assert_same(401, $r->status);
    assert_same(['error' => 'uitgelogd'], json_decode($r->body, true));
}

function test_upload_bad_csrf()
{
    [$app, $slug] = upload_fixture();
    fake_upload('photo', [make_png(100, 100)]);
    $_POST = ['litter' => $slug, 'date' => '2026-12-05', 'csrf' => 'fout'];
    $r = $app->handle('POST', '/beheer/fotos/upload');
    $_POST = $_FILES = [];
    assert_same(400, $r->status);
    assert_same([], $app->litters()->find($slug)['days']);
}

function test_upload_rejects_non_image_and_bad_input()
{
    [$app, $slug] = upload_fixture();
    $f = tmp_dir() . '/x.jpg';
    file_put_contents($f, 'geen foto');
    fake_upload('photo', [$f]);
    $r = admin_post($app, '/beheer/fotos/upload', ['litter' => $slug, 'date' => '2026-12-05']);
    assert_same(400, $r->status);
    assert_same('Dit bestand is geen foto.', json_decode($r->body, true)['error']);
    fake_upload('photo', [make_png(100, 100)]);
    $r = admin_post($app, '/beheer/fotos/upload', ['litter' => 'bestaat-niet', 'date' => '2026-12-05']);
    assert_same(400, $r->status);
    fake_upload('photo', [make_png(100, 100)]);
    $r = admin_post($app, '/beheer/fotos/upload', ['litter' => $slug, 'date' => '2026-13-45']);
    $_FILES = [];
    assert_same(400, $r->status);
    assert_same([], $app->litters()->find($slug)['days']);
}
