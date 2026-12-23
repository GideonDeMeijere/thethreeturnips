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

function test_design_link_litter_option_shows_current_mother()
{
    $app = admin_app();
    admin_login();
    $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $app->dogs()->create(['call_name' => 'Saar', 'breed' => 'whippet', 'sex' => 'teef']);
    $app->litters()->create(['name' => 'Oud', 'breed' => 'dalmatier', 'born' => '2020-01-01', 'mother' => ['dog' => 'saar', 'name' => 'Oude naam']]);
    $app->litters()->create(['name' => 'Los', 'breed' => 'dalmatier', 'born' => '2021-01-01', 'mother' => ['dog' => null, 'name' => 'Dora']]);
    $page = $app->handle('GET', '/beheer/honden/zoe')->body;
    assert_true(str_contains($page, 'Oud – moeder nu: Saar'), 'live naam');
    assert_true(str_contains($page, 'Los – moeder nu: onbekend'));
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
    assert_true(str_contains($app->handle('GET', '/beheer/teksten/home')->body, 'class="btn big save"'));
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

function test_live_link_mother_shows_current_name_or_unknown()
{
    $app = admin_app();
    admin_login();
    $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01', 'status' => 'geboren', 'mother' => ['dog' => 'zoe', 'name' => 'Zoë'], 'father' => ['dog' => null, 'name' => '']]);
    // Live: na hernoemen staat overal meteen de nieuwe naam.
    $app->dogs()->update('zoe', fn($d) => ['call_name' => 'Xantippe'] + $d);
    $page = $app->handle('GET', "/nesten/{$l['slug']}")->body;
    assert_true(str_contains($page, '>Xantippe</a>') && !str_contains($page, 'Zoë'));
    assert_true(str_contains($app->handle('GET', '/')->body, '>Xantippe</a>'), 'ook op de homepagina, als link');
    // Vader niet ingevuld: Onbekend.
    assert_true(str_contains($page, '<b>Vader:</b> Onbekend'));
    // Loskoppelen: de oude naam verdwijnt, er staat Onbekend.
    admin_post($app, "/beheer/honden/zoe/nest/{$l['slug']}/los", []);
    $page = $app->handle('GET', "/nesten/{$l['slug']}")->body;
    assert_true(str_contains($page, '<b>Moeder:</b> Onbekend'));
    assert_true(!str_contains($page, 'Xantippe'));
    // Een verwijderde hond telt ook als niet gekoppeld.
    $l2 = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-11-01', 'mother' => ['dog' => 'bestaat-niet', 'name' => 'Weg']]);
    assert_true(str_contains($app->handle('GET', "/nesten/{$l2['slug']}")->body, '<b>Moeder:</b> Onbekend'));
}

function test_live_link_litter_form_only_own_bitches()
{
    $app = admin_app();
    admin_login();
    $app->dogs()->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $page = $app->handle('GET', '/beheer/nesten/nieuw')->body;
    assert_true(!str_contains($page, 'name="mother_name"'), 'geen los naamvak meer');
    assert_true(str_contains($page, '>Onbekend (nog niet gekoppeld)</option>'));
    admin_post($app, '/beheer/nesten/nieuw', litter_post(['mother_dog' => '', 'mother_name' => 'Iemand']));
    $l = $app->litters()->find('dalmatier-nest-2026-12');
    assert_same(['dog' => null, 'name' => ''], $l['mother']);
    // In de nestenlijst van het beheer staat de moeder erbij.
    assert_true(str_contains($app->handle('GET', '/beheer/nesten')->body, 'moeder: onbekend'));
}

function test_live_link_dog_without_litter()
{
    $app = admin_app();
    admin_login();
    $app->dogs()->create(['call_name' => 'Saar', 'breed' => 'whippet', 'sex' => 'teef']);
    assert_true(str_contains($app->handle('GET', '/honden/saar')->body, 'Nog geen nest gehad'));
    assert_true(str_contains($app->handle('GET', '/beheer/honden/saar')->body, 'Nog geen nest gehad'));
}

function test_design_cards_use_brand_icons_without_photo()
{
    $app = public_app();
    $b = $app->handle('GET', '/')->body;
    foreach (['honden', 'nesten', 'over-ons', 'pup'] as $n) {
        assert_true(str_contains($b, "/assets/img/cards/$n-icoon.svg"), "icoon $n");
    }
    // Over ons toont altijd het icoon, ook als er hondenfoto's zijn.
    $d = $app->dogs()->create(['call_name' => 'Saar', 'breed' => 'whippet', 'sex' => 'teef']);
    $id = $app->media()->store('dogs', $d['slug'], make_png(300, 200));
    $app->dogs()->update($d['slug'], fn($x) => ['photos' => [$id]] + $x);
    $b = $app->handle('GET', '/')->body;
    // Direct naar: altijd de vier iconen, ook als er foto's zijn.
    foreach (['honden', 'nesten', 'over-ons', 'pup'] as $n) {
        assert_true(str_contains($b, "/assets/img/cards/$n-icoon.svg"), "vast icoon $n");
    }
    $b = $app->handle('GET', '/honden')->body;
    assert_true(!str_contains($b, 'placeholder.svg'));
}

function test_design_logo_in_header_and_welcome()
{
    $app = public_app();
    $app->site()->save(['home' => ['hero' => 'abcdefabcdefabcd']]);
    $b = $app->handle('GET', '/')->body;
    assert_true(str_contains($b, '<img class="welcome-logo" src="/assets/img/logo-1966.webp"'), 'welkom toont altijd het logo');
    assert_true(!str_contains($b, '/media/site/site/abcdefabcdefabcd'));
    assert_true(str_contains($b, 'naar de voorpagina"><img src="/assets/img/logo-1966-160.png"'));
    assert_true(str_contains($app->handle('GET', '/nesten')->body, '/assets/img/logo-1966-160.png'));
}

// De profielfoto van een hond scrolt gewoon mee met de pagina (niet blijven plakken).
function test_design_profile_photo_not_sticky()
{
    $css = (string) file_get_contents(__DIR__ . '/../public/assets/css/site.css');
    assert_true(!str_contains($css, 'sticky'), 'geen sticky op de publieke site');
}

// Beweging: alleen met "geen voorkeur voor minder beweging", en zacht overvloeien tussen pagina's.
function test_design_motion_respects_reduced_motion()
{
    $css = (string) file_get_contents(__DIR__ . '/../public/assets/css/site.css');
    $start = strpos($css, '@media (prefers-reduced-motion:no-preference){');
    assert_true($start !== false, 'bewegingsblok');
    $motion = substr($css, $start);
    assert_true(str_contains($motion, '@view-transition{navigation:auto}'), 'overvloeien tussen pagina\'s');
    assert_true(str_contains($motion, 'main h1 + .bar{'), 'rode streep tekent zich');
    $before = substr($css, 0, $start);
    assert_true(!str_contains($before, '@keyframes'), 'geen animaties buiten het bewegingsblok');
    $js = (string) file_get_contents(__DIR__ . '/../public/assets/js/lightbox.js');
    assert_true(str_contains($js, "classList.add('in')"), 'lightbox vloeit over');
}

// Kop: logo met "Kennel" klein en de naam op één regel; het menu heeft één glijdende streep.
function test_design_header_lockup_and_gliding_menu_line()
{
    $html = public_app()->handle('GET', '/')->body;
    assert_true(str_contains($html, '<span class="logo-pre">Kennel</span><b>Of The Three Turnip&#039;s</b>') || str_contains($html, "<span class=\"logo-pre\">Kennel</span><b>Of The Three Turnip's</b>"), 'naam als één regel');
    assert_true(str_contains($html, '<script src="/assets/js/nav.js"></script>'), 'menu-streep script');
    $css = (string) file_get_contents(__DIR__ . '/../public/assets/css/site.css');
    assert_true(str_contains($css, 'view-transition-name:menu-streep'), 'streep schuift mee tussen pagina\'s');
}

// Welkom: vlekken rond het logo (decoratie, verborgen voor schermlezers), twee duidelijke knoppen,
// en compacte "Direct naar"-tegels. De vlekken verschijnen alleen met beweging aan.
function test_design_welcome_spots_buttons_and_tiles()
{
    $b = public_app()->handle('GET', '/')->body;
    assert_true(str_contains($b, '<svg class="spots spots-lg" viewBox="0 0 460 460" aria-hidden="true" focusable="false">'), 'grote vlekken bij het logo');
    assert_true(str_contains($b, '<svg class="spots spots-sm" viewBox="0 0 150 80" aria-hidden="true" focusable="false">'), 'kleine vlekken voor de telefoon');
    assert_true(str_contains($b, '<a class="btn" href="/nesten">Bekijk de nesten</a>'), 'hoofdknop');
    assert_true(str_contains($b, '<a class="btn ghost" href="/over-ons">Over ons</a>'), 'tweede knop');
    assert_same(4, substr_count($b, '<a class="jump" href="'), 'vier tegels');
    foreach (['honden', 'nesten', 'over-ons', 'pup'] as $n) {
        assert_true(is_file(__DIR__ . "/../public/assets/img/cards/$n-icoon.svg"), "icoonbestand $n");
    }
    $css = (string) file_get_contents(__DIR__ . '/../public/assets/css/site.css');
    $motion = substr($css, (int) strpos($css, '@media (prefers-reduced-motion:no-preference){'));
    assert_true(str_contains($motion, '@keyframes vlek'), 'vlekken verschijnen in het bewegingsblok');
    assert_true(str_contains($motion, '@keyframes kwispel'), 'icoon kwispelt in het bewegingsblok');
}
