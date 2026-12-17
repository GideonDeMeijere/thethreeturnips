<?php
declare(strict_types=1);

// Verbeterpunten uit de ontwerpbeoordeling: duidelijk wat waaraan vastzit, dezelfde woorden overal.

function test_design_litter_photos_show_effective_cover()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01']);
    $a = $app->media()->store('litters', $l['slug'], make_png(300, 200));
    $b = $app->media()->store('litters', $l['slug'], make_png(300, 200));
    $app->litters()->addPhoto($l['slug'], '2026-12-01', $a);
    $app->litters()->addPhoto($l['slug'], '2026-12-02', $b);
    $page = $app->handle('GET', "/beheer/nesten/{$l['slug']}/fotos")->body;
    // Zonder gekozen omslag is de nieuwste foto de omslag; dat staat erbij.
    assert_true(str_contains($page, '✔ Omslagfoto'));
    assert_same(1, substr_count($page, '✔ Omslagfoto'));
    assert_true(str_contains($page, '>Maak omslagfoto</button>'));
    assert_true(str_contains($page, 'Kiest u er zelf geen'));
}

function test_design_litter_form_mother_name_only_for_other_bitch()
{
    $app = admin_app();
    admin_login();
    $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01', 'mother' => ['dog' => 'zoe', 'name' => 'Zoë']]);
    $page = $app->handle('GET', "/beheer/nesten/{$l['slug']}")->body;
    assert_true(str_contains($page, 'id="mother_other" hidden'), 'naamvak verborgen bij eigen teef');
    assert_true(str_contains($page, '/assets/js/litter-form.js'));
    $new = $app->handle('GET', '/beheer/nesten/nieuw')->body;
    assert_true(str_contains($new, 'id="mother_other">') || str_contains($new, 'id="mother_other" >'), 'naamvak zichtbaar bij andere teef');
}

function test_design_link_litter_option_shows_current_mother()
{
    $app = admin_app();
    admin_login();
    $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $app->litters()->create(['name' => 'Oud', 'breed' => 'dalmatier', 'born' => '2020-01-01', 'mother' => ['dog' => null, 'name' => 'Dora']]);
    $page = $app->handle('GET', '/beheer/honden/zoe')->body;
    assert_true(str_contains($page, 'Oud – moeder nu: Dora'));
}

function test_design_same_words_in_admin()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01']);
    $list = $app->handle('GET', '/beheer/nesten')->body;
    $form = $app->handle('GET', "/beheer/nesten/{$l['slug']}")->body;
    foreach (["Foto's toevoegen", "Foto's bekijken of verwijderen"] as $w) {
        assert_true(str_contains($list, $w) && str_contains($form, $w), $w);
    }
    assert_true(str_contains($list, '>Gegevens aanpassen</a>'));
}

function test_design_public_dog_page_and_words()
{
    $app = public_app();
    $seed = public_seed($app);
    $dog = $app->handle('GET', '/honden/zoe')->body;
    // Nesten als kaartjes, tekst bij de gegevens, geen "Geslacht".
    assert_true(str_contains($dog, 'class="dog-grid litters"'));
    assert_true(!str_contains($dog, '<th>Geslacht</th>'));
    assert_true(str_contains($dog, 'class="prose profile-txt"'), 'tekst bij de gegevens');
    // Kaartjes zonder "Teef".
    $dogs = $app->handle('GET', '/honden')->body;
    assert_true(!str_contains($dogs, '· Teef'));
    // Homepagina: Moeder en Vader apart, net als op de nestpagina; "Direct naar" zonder dubbele punt.
    $home = $app->handle('GET', '/')->body;
    assert_true(str_contains($home, '<b>Moeder:</b>') && str_contains($home, '<b>Vader:</b>'));
    assert_true(!str_contains($home, 'Ouders:'));
    assert_true(str_contains($home, '<h2>Direct naar</h2>'));
}

function test_design_sticky_save_for_long_forms()
{
    $app = admin_app();
    admin_login();
    $css = file_get_contents(__DIR__ . '/../public/assets/css/admin.css');
    assert_true(str_contains($css, 'form.dirty > .save'), 'opslaanknop blijft in beeld zodra er iets is gewijzigd');
    assert_true(str_contains($app->handle('GET', '/beheer/teksten')->body, 'class="btn big save"'));
}

function test_design_mother_description_easy_to_find()
{
    $app = admin_app();
    admin_login();
    $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01', 'mother' => ['dog' => 'zoe', 'name' => 'Zoë']]);
    // Bij het nest: een link naar de gegevens en omschrijving van de moeder.
    $form = $app->handle('GET', "/beheer/nesten/{$l['slug']}")->body;
    assert_true(str_contains($form, 'href="/beheer/honden/zoe#omschrijving"'));
    assert_true(str_contains($form, 'Omschrijving en gegevens van <span>Zoë</span> aanpassen'));
    // Bij de hond heet het vak "Omschrijving".
    $dog = $app->handle('GET', '/beheer/honden/zoe')->body;
    assert_true(str_contains($dog, '<legend id="omschrijving">Omschrijving van Zoë</legend>'));
}
