<?php
declare(strict_types=1);

function dog_post(array $over = []): array
{
    return $over + ['call_name' => 'Zoë', 'registered_name' => 'Zoë Of The Three Turnip\'s', 'breed' => 'dalmatier', 'sex' => 'teef', 'born' => '2021-03-14', 'color' => 'Zwart-wit',
        'health_label' => ['Gehoor (BAER)', 'HD', '', '', ''], 'health_value' => ['Tweezijdig horend', 'A', '', '', ''], 'text' => 'Lief'];
}

function fake_upload(string $field, array $paths): void
{
    $_FILES[$field] = ['name' => array_map('basename', $paths), 'tmp_name' => $paths, 'error' => array_fill(0, count($paths), UPLOAD_ERR_OK), 'size' => array_map('filesize', $paths), 'type' => array_fill(0, count($paths), 'image/png')];
}

function test_admin_dog_create()
{
    $app = admin_app();
    admin_login();
    assert_same(200, $app->handle('GET', '/beheer/honden/nieuw')->status);
    $r = admin_post($app, '/beheer/honden/nieuw', dog_post());
    assert_same('/beheer/honden/zoe', header_value($r, 'Location'));
    $dog = $app->dogs()->find('zoe');
    assert_same([['label' => 'Gehoor (BAER)', 'value' => 'Tweezijdig horend'], ['label' => 'HD', 'value' => 'A']], $dog['health']);
    $page = $app->handle('GET', '/beheer/honden/zoe');
    assert_true(str_contains($page->body, '✔ Hond opgeslagen'));
    assert_true(str_contains($app->handle('GET', '/beheer/honden')->body, 'Zoë'));
}

function test_admin_dog_invalid_keeps_values()
{
    $app = admin_app();
    admin_login();
    $r = admin_post($app, '/beheer/honden/nieuw', dog_post(['call_name' => '', 'color' => 'Bruinig']));
    assert_same(422, $r->status);
    assert_true(str_contains($r->body, 'Vul een roepnaam in.'));
    assert_true(str_contains($r->body, 'value="Bruinig"'));
    assert_same([], $app->dogs()->all());
}

function test_admin_dog_edit_and_past()
{
    $app = admin_app();
    admin_login();
    admin_post($app, '/beheer/honden/nieuw', dog_post());
    admin_post($app, '/beheer/honden/zoe', dog_post(['color' => 'Zwart', 'past' => '1']));
    $d = $app->dogs()->find('zoe');
    assert_same('Zwart', $d['color']);
    assert_same(true, $d['past']);
}

function test_admin_dog_photos_and_delete()
{
    $app = admin_app();
    admin_login();
    admin_post($app, '/beheer/honden/nieuw', dog_post());
    fake_upload('photo', [make_png(800, 600), make_png(600, 800)]);
    $r = admin_post($app, '/beheer/honden/zoe/foto', []);
    $_FILES = [];
    assert_same('/beheer/honden/zoe#fotos', header_value($r, 'Location'));
    $d = $app->dogs()->find('zoe');
    assert_same(2, count($d['photos']));
    assert_same($d['photos'][0], $d['profile_photo']);
    admin_post($app, '/beheer/honden/zoe/foto/' . $d['photos'][1] . '/profiel', []);
    assert_same($d['photos'][1], $app->dogs()->find('zoe')['profile_photo']);
    admin_post($app, '/beheer/honden/zoe/foto/' . $d['photos'][1] . '/verwijder', []);
    $d2 = $app->dogs()->find('zoe');
    assert_same([$d['photos'][0]], $d2['photos']);
    assert_same($d['photos'][0], $d2['profile_photo'], 'profile falls back to remaining photo');
    // delete needs confirmation page first
    $c = $app->handle('GET', '/beheer/honden/zoe/verwijder');
    assert_true(str_contains($c->body, 'Weet u zeker dat u'));
    admin_post($app, '/beheer/honden/zoe/verwijder', []);
    assert_same(null, $app->dogs()->find('zoe'));
    assert_same(404, $app->handle('GET', '/honden/zoe')->status);
    $kinds = array_column($app->trash()->list(), 'kind');
    assert_true(in_array('dog', $kinds, true));
}

function test_admin_dog_photo_ajax_json()
{
    $app = admin_app();
    admin_login();
    admin_post($app, '/beheer/honden/nieuw', dog_post());
    fake_upload('photo', [make_png(500, 400)]);
    $r = admin_post($app, '/beheer/honden/zoe/foto', ['ajax' => '1']);
    $_FILES = [];
    $j = json_decode($r->body, true);
    assert_same(true, $j['ok']);
    assert_true(str_starts_with($j['thumb'], '/media/dogs/zoe/'));
}

function test_admin_bitch_gets_kennel_name_added()
{
    $app = admin_app();
    admin_login();
    // Bij een teef vult men alleen het eerste deel in; "Of The Three Turnip's" komt er vanzelf achter.
    admin_post($app, '/beheer/honden/nieuw', dog_post(['registered_name' => '  Zoë ']));
    assert_same('Zoë Of The Three Turnip\'s', $app->dogs()->find('zoe')['registered_name']);
    // Het formulier toont het eerste deel in het vak en de kennelnaam er vast achter.
    $page = $app->handle('GET', '/beheer/honden/zoe')->body;
    assert_true(str_contains($page, 'id="registered_name" name="registered_name" value="Zoë"'));
    assert_true(str_contains($page, 'Of The Three Turnip&#039;s</span>'));
    // Opnieuw opslaan of de volledige naam intypen geeft geen dubbele kennelnaam.
    admin_post($app, '/beheer/honden/zoe', dog_post(['registered_name' => 'Zoë of the Threeturnips']));
    assert_same('Zoë Of The Three Turnip\'s', $app->dogs()->find('zoe')['registered_name']);
    admin_post($app, '/beheer/honden/zoe', dog_post(['registered_name' => 'Zoë']));
    assert_same('Zoë Of The Three Turnip\'s', $app->dogs()->find('zoe')['registered_name']);
}

function test_admin_new_dog_form_shows_kennel_name_for_bitch()
{
    $app = admin_app();
    admin_login();
    $page = $app->handle('GET', '/beheer/honden/nieuw')->body;
    assert_true(str_contains($page, 'Of The Three Turnip&#039;s</span>'));
    assert_true(str_contains($page, '/assets/js/dog-form.js'));
}

function test_admin_dogs_are_always_bitches_without_basset()
{
    $app = admin_app();
    admin_login();
    // Eigen honden zijn altijd teven: geen keuze reu/teef, en geen Basset meer als ras.
    $page = $app->handle('GET', '/beheer/honden/nieuw')->body;
    assert_true(!str_contains($page, 'name="sex"'), 'geen keuze reu of teef');
    assert_true(!str_contains($page, 'value="basset"'), 'geen basset');
    assert_true(str_contains($page, 'value="dalmatier"') && str_contains($page, 'value="whippet"'));
    // Ook een geknoeid formulier maakt er een teef van.
    admin_post($app, '/beheer/honden/nieuw', dog_post(['call_name' => 'Max', 'sex' => 'reu', 'registered_name' => 'Max']));
    $d = $app->dogs()->find('max');
    assert_same('teef', $d['sex']);
    assert_same('Max Of The Three Turnip\'s', $d['registered_name']);
    // Een teef zonder stamboomnaam blijft leeg.
    admin_post($app, '/beheer/honden/nieuw', dog_post(['call_name' => 'Saar', 'registered_name' => '']));
    assert_same('', $app->dogs()->find('saar')['registered_name']);
}

function test_admin_dog_link_and_unlink_litter()
{
    $app = admin_app();
    admin_login();
    admin_post($app, '/beheer/honden/nieuw', dog_post());
    $l = $app->litters()->create(['name' => 'Sterrennest', 'breed' => 'dalmatier', 'born' => '2026-12-01', 'mother' => ['dog' => null, 'name' => 'Iemand']]);
    // Het nest staat in de keuzelijst op de pagina van de hond.
    $page = $app->handle('GET', '/beheer/honden/zoe')->body;
    assert_true(str_contains($page, 'action="/beheer/honden/zoe/nest"'));
    assert_true(str_contains($page, '<option value="' . $l['slug'] . '">'));
    // Koppelen: de hond wordt de moeder van het nest.
    $r = admin_post($app, '/beheer/honden/zoe/nest', ['litter' => $l['slug']]);
    assert_same('/beheer/honden/zoe#nesten', header_value($r, 'Location'));
    assert_same(['dog' => 'zoe', 'name' => 'Zoë'], $app->litters()->find($l['slug'])['mother']);
    $page = $app->handle('GET', '/beheer/honden/zoe')->body;
    assert_true(str_contains($page, 'action="/beheer/honden/zoe/nest/' . $l['slug'] . '/los"'));
    assert_true(str_contains($app->handle('GET', '/honden/zoe')->body, 'Sterrennest'));
    // Loskoppelen: de koppeling is weg; de website toont dan "Onbekend".
    admin_post($app, '/beheer/honden/zoe/nest/' . $l['slug'] . '/los', []);
    assert_same(['dog' => null, 'name' => ''], $app->litters()->find($l['slug'])['mother']);
    // Een onbekend nest koppelen doet niets.
    assert_same(404, admin_post($app, '/beheer/honden/zoe/nest', ['litter' => 'bestaat-niet'])->status);
}

function test_admin_forms_keep_changes_before_other_actions()
{
    $app = admin_app();
    admin_login();
    admin_post($app, '/beheer/honden/nieuw', dog_post());
    assert_true(str_contains($app->handle('GET', '/beheer/honden/zoe')->body, 'data-autosave="ja"'));
    assert_true(str_contains($app->handle('GET', '/beheer/honden/nieuw')->body, 'data-autosave="nieuw"'));
    assert_true(str_contains($app->handle('GET', '/beheer/teksten/over-ons')->body, 'data-autosave="ja"'));
    assert_true(str_contains($app->handle('GET', '/beheer/teksten/over-ons')->body, '/assets/js/keep-changes.js'));
}

function test_kennel_name_in_middle_is_not_doubled()
{
    // Oude naam met de kennelnaam niet aan het eind (zoals de voorbeeldgegevens).
    assert_same('Zoë (voorbeeld)', \Kennel\Content\DogRepo::ownPart('Zoë Of The Three Turnip\'s (voorbeeld)'));
    assert_same('Zoë (voorbeeld) Of The Three Turnip\'s', \Kennel\Content\DogRepo::registeredName('Zoë Of The Three Turnip\'s (voorbeeld)', 'teef'));
}


function test_dogs_kennel_name_new_spelling()
{
    // Oude en nieuwe schrijfwijze (ook met een krul-apostrof) worden herkend.
    foreach (['Zoë Of The Three Turnips', "Zoë Of The Three Turnip's", 'Zoë of the three turnip’s', 'Zoë'] as $in) {
        assert_same("Zoë Of The Three Turnip's", \Kennel\Content\DogRepo::registeredName($in, 'teef'), $in);
    }
    // Een bewaarde teef met de oude spelling krijgt vanzelf de nieuwe.
    $app = admin_app();
    $app->dogs()->create(['call_name' => 'Xena', 'registered_name' => 'Xfactor Xantippe Of The Three Turnips', 'breed' => 'dalmatier', 'sex' => 'teef']);
    assert_same("Xfactor Xantippe Of The Three Turnip's", $app->dogs()->find('xena')['registered_name']);
}

function test_admin_dogs_list_grouped_by_breed()
{
    $app = admin_app();
    admin_login();
    $app->dogs()->create(['call_name' => 'Flits', 'breed' => 'whippet', 'sex' => 'teef']);
    $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $app->dogs()->create(['call_name' => 'Dora', 'breed' => 'basset', 'sex' => 'teef', 'past' => true]);
    $b = $app->handle('GET', '/beheer/honden')->body;
    $d = strpos($b, '<h2>Dalmatiërs <span class="count">(1)</span></h2>');
    $w = strpos($b, '<h2>Whippets <span class="count">(1)</span></h2>');
    $p = strpos($b, '<h2>Uit het verleden <span class="count">(1)</span></h2>');
    assert_true($d !== false && $w !== false && $p !== false && $d < $w && $w < $p, 'groepen in volgorde');
    assert_true($d < strpos($b, 'Zoë') && strpos($b, 'Zoë') < $w && $w < strpos($b, 'Flits') && strpos($b, 'Flits') < $p && $p < strpos($b, 'Dora'));
    assert_true(str_contains($b, 'href="/beheer/honden/nieuw?ras=whippet"'));
    assert_true(str_contains($b, 'href="/beheer/honden/nieuw?ras=dalmatier"'));
}

function test_admin_dogs_list_shows_profile_thumb()
{
    $app = admin_app();
    admin_login();
    $d = $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $app->dogs()->create(['call_name' => 'Flits', 'breed' => 'whippet', 'sex' => 'teef']);
    $a = $app->media()->store('dogs', $d['slug'], make_png(300, 200));
    $p = $app->media()->store('dogs', $d['slug'], make_png(300, 200));
    $app->dogs()->update($d['slug'], fn($x) => ['photos' => [$a, $p], 'profile_photo' => $p] + $x);
    $b = $app->handle('GET', '/beheer/honden')->body;
    assert_true(str_contains($b, '<img class="dog-thumb" src="/media/dogs/' . $d['slug'] . '/' . $p . '-s.jpg"'), 'profielfoto');
    assert_true(str_contains($b, '<img class="dog-thumb" src="/assets/img/cards/honden.svg"'), 'zonder foto: icoon');
}
