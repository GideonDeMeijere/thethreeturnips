<?php
declare(strict_types=1);

function litter_post(array $over = []): array
{
    return $over + ['name' => '', 'breed' => 'dalmatier', 'mother_dog' => '', 'mother_name' => 'Zoë', 'father_dog' => '', 'father_name' => 'Max van Elders',
        'born' => '2026-12-01', 'expected' => '', 'males' => '4', 'females' => '3', 'status' => 'geboren', 'text' => 'Alles goed'];
}

function test_admin_litter_create_external_father()
{
    $app = admin_app();
    admin_login();
    assert_same(200, $app->handle('GET', '/beheer/nesten/nieuw')->status);
    $r = admin_post($app, '/beheer/nesten/nieuw', litter_post());
    assert_same('/beheer/nesten/dalmatier-nest-2026-12', header_value($r, 'Location'));
    assert_true(str_contains($app->handle('GET', '/nesten/dalmatier-nest-2026-12')->body, 'Max van Elders'));
    assert_true(str_contains($app->handle('GET', '/beheer/nesten/dalmatier-nest-2026-12')->body, '✔ Nest opgeslagen'));
}

function test_admin_litter_own_dog_parent()
{
    $app = admin_app();
    admin_login();
    $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    admin_post($app, '/beheer/nesten/nieuw', litter_post(['mother_dog' => 'zoe', 'mother_name' => '']));
    $l = $app->litters()->find('dalmatier-nest-2026-12');
    assert_same(['dog' => 'zoe', 'name' => 'Zoë'], $l['mother']);
}

function test_admin_litter_invalid()
{
    $app = admin_app();
    admin_login();
    $r = admin_post($app, '/beheer/nesten/nieuw', litter_post(['born' => '', 'expected' => '']));
    assert_same(422, $r->status);
    assert_true(str_contains($r->body, 'Vul een geboortedatum of een verwachte datum in.'));
    assert_true(str_contains($r->body, 'Max van Elders'), 'values kept');
}

function test_admin_litter_photo_delete_restore()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01', 'status' => 'geboren']);
    $id = $app->media()->store('litters', $l['slug'], make_png(600, 400));
    $app->litters()->addPhoto($l['slug'], '2026-12-03', $id);
    assert_true(str_contains($app->handle('GET', "/beheer/nesten/{$l['slug']}/fotos")->body, $id));
    admin_post($app, "/beheer/nesten/{$l['slug']}/foto/$id/omslag", []);
    assert_same($id, $app->litters()->find($l['slug'])['cover']);
    admin_post($app, "/beheer/nesten/{$l['slug']}/foto/$id/verwijder", []);
    assert_same([], $app->litters()->find($l['slug'])['days']);
    assert_same(null, $app->media()->path('litters', $l['slug'], $id, 'l'));
    $trash = $app->handle('GET', '/beheer/prullenbak');
    assert_true(str_contains($trash->body, 'Terugzetten'));
    $entry = $app->trash()->list()[0]['entry'];
    $r = admin_post($app, "/beheer/prullenbak/$entry/terugzetten", []);
    assert_same('/beheer/prullenbak', header_value($r, 'Location'));
    assert_same(['2026-12-03' => [$id]], $app->litters()->find($l['slug'])['days']);
    assert_true($app->media()->path('litters', $l['slug'], $id, 'l') !== null);
}

function test_admin_litter_hide_and_delete()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['name' => 'Nest A', 'breed' => 'whippet', 'born' => '2026-10-01', 'status' => 'geboren']);
    admin_post($app, '/beheer/nesten/nest-a/verbergen', []);
    assert_same(404, $app->handle('GET', '/nesten/nest-a')->status);
    assert_true(str_contains($app->handle('GET', '/beheer/nesten')->body, '(verborgen)'));
    admin_post($app, '/beheer/nesten/nest-a/verbergen', []);
    assert_same(200, $app->handle('GET', '/nesten/nest-a')->status);
    assert_true(str_contains($app->handle('GET', '/beheer/nesten/nest-a/verwijder')->body, 'Weet u zeker dat u'));
    admin_post($app, '/beheer/nesten/nest-a/verwijder', []);
    assert_same(null, $app->litters()->find('nest-a'));
    $entry = $app->trash()->list()[0]['entry'];
    admin_post($app, "/beheer/prullenbak/$entry/terugzetten", []);
    assert_same('Nest A', $app->litters()->find('nest-a')['name']);
}

function test_admin_dog_photo_restore()
{
    $app = admin_app();
    admin_login();
    $d = $app->dogs()->create(['call_name' => 'Flits', 'breed' => 'whippet', 'sex' => 'reu']);
    $id = $app->media()->store('dogs', 'flits', make_png(300, 200));
    $d['photos'] = [$id];
    $d['profile_photo'] = $id;
    $app->dogs()->save($d);
    admin_post($app, "/beheer/honden/flits/foto/$id/verwijder", []);
    assert_same([], $app->dogs()->find('flits')['photos']);
    admin_post($app, '/beheer/prullenbak/' . $app->trash()->list()[0]['entry'] . '/terugzetten', []);
    assert_same([$id], $app->dogs()->find('flits')['photos']);
    assert_same($id, $app->dogs()->find('flits')['profile_photo']);
}

function test_admin_litter_form_father_is_fill_in_with_tests()
{
    $app = admin_app();
    admin_login();
    $page = $app->handle('GET', '/beheer/nesten/nieuw')->body;
    // Geen keuzelijst met eigen reuen meer, wel invulvelden met de gezondheidsuitslagen.
    assert_true(!str_contains($page, 'name="father_dog"'));
    assert_true(str_contains($page, 'name="father_name"') && str_contains($page, 'name="father_registered"'));
    assert_true(str_contains($page, 'name="father_health_label[]" value="HD"'));
    assert_true(str_contains($page, 'name="father_health_value[]"'));
    assert_true(!str_contains($page, 'value="basset"'), 'geen basset bij een nieuw nest');
}

function test_admin_litter_saves_father_with_tests()
{
    $app = admin_app();
    admin_login();
    admin_post($app, '/beheer/nesten/nieuw', litter_post(['father_registered' => 'Max van de Molen',
        'father_health_label' => ['HD', 'ED', 'Gehoor (BAER)', '', ''], 'father_health_value' => ['A', ' ', 'Tweezijdig horend', '', '']]));
    $l = $app->litters()->find('dalmatier-nest-2026-12');
    assert_same(['dog' => null, 'name' => 'Max van Elders', 'registered_name' => 'Max van de Molen',
        'health' => [['label' => 'HD', 'value' => 'A'], ['label' => 'Gehoor (BAER)', 'value' => 'Tweezijdig horend']]], $l['father']);
    // Het formulier toont de ingevulde gegevens weer.
    $form = $app->handle('GET', '/beheer/nesten/dalmatier-nest-2026-12')->body;
    assert_true(str_contains($form, 'value="Max van de Molen"') && str_contains($form, 'value="Tweezijdig horend"'));
    // De website toont de vader met stamboomnaam en uitslagen.
    $b = $app->handle('GET', '/nesten/dalmatier-nest-2026-12')->body;
    assert_true(str_contains($b, 'Max van de Molen'));
    assert_true(str_contains($b, 'Tweezijdig horend'));
}

function test_admin_old_basset_litter_keeps_breed_on_edit()
{
    $app = admin_app();
    admin_login();
    $old = $app->litters()->create(['name' => 'Oud nest', 'breed' => 'basset', 'born' => '2012-05-01', 'status' => 'geplaatst',
        'father' => ['dog' => 'bertus', 'name' => 'Bertus']]);
    $form = $app->handle('GET', '/beheer/nesten/' . $old['slug'])->body;
    assert_true(str_contains($form, 'value="basset" checked'), 'oud bassetnest houdt zijn ras');
    assert_true(str_contains($form, 'name="father_name" value="Bertus"'));
}
