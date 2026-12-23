<?php
declare(strict_types=1);

use Kennel\App;

function public_app(): App
{
    $d = tmp_dir();
    return new App(['data_dir' => $d, 'admin_user' => '', 'admin_password_hash' => '', 'base_url' => 'https://www.thethreeturnips.nl', 'force_https' => false]);
}

function public_seed(App $app): array
{
    $app->site()->save(['home' => ['intro' => 'Welkom bij ons'], 'contact' => ['phone' => '06-11', 'email' => 'a@b.nl', 'place' => 'Ergens', 'puppy_text' => 'Bel ons']]);
    $zoe = $app->dogs()->create(['call_name' => 'Zoë', 'registered_name' => 'Zoë of the Three Turnips', 'breed' => 'dalmatier', 'sex' => 'teef', 'born' => '2020-04-01',
        'health' => [['label' => 'Gehoor (BAER)', 'value' => 'Tweezijdig horend'], ['label' => 'HD', 'value' => 'A']], 'text' => '<script>alert(1)</script>']);
    $app->dogs()->create(['call_name' => 'Bello', 'breed' => 'basset', 'sex' => 'reu', 'past' => true]);
    $app->dogs()->create(['call_name' => 'Flits', 'breed' => 'whippet', 'sex' => 'reu']);
    $l = $app->litters()->create(['name' => 'Sterrennest', 'breed' => 'dalmatier', 'mother' => ['dog' => $zoe['slug'], 'name' => 'Zoë'], 'father' => ['dog' => null, 'name' => 'Max van Elders'],
        'born' => '2026-12-01', 'males' => 4, 'females' => 3, 'status' => 'geboren', 'text' => 'Alles goed!']);
    $app->litters()->addPhoto($l['slug'], '2026-12-01', 'aaaaaaaaaaaaaaaa');
    $app->litters()->addPhoto($l['slug'], '2026-12-02', 'bbbbbbbbbbbbbbbb');
    $h = $app->litters()->create(['name' => 'Geheim', 'breed' => 'whippet', 'born' => '2026-11-01', 'status' => 'geboren']);
    $h['hidden'] = true;
    $app->litters()->save($h);
    $app->litters()->create(['name' => 'Oud nest', 'breed' => 'basset', 'born' => '2015-06-01', 'status' => 'geplaatst']);
    return ['litter' => $l, 'zoe' => $zoe];
}

function test_public_home()
{
    $app = public_app();
    public_seed($app);
    $r = $app->handle('GET', '/');
    assert_same(200, $r->status);
    assert_true(str_contains($r->body, 'Sterrennest'), 'current litter on home');
    assert_true(str_contains($r->body, 'Welkom bij ons'));
    assert_true(str_contains($r->body, '<title>Home – Kennel Of The Three Turnip&#039;s</title>'));
    foreach (['Home', 'Onze honden', 'Nesten', 'Over ons', 'Contact'] as $m) {
        assert_true(str_contains($r->body, ">$m</a>"), "menu $m");
    }
    assert_true(str_contains($r->body, 'ncdh-logo.png'));
}

function test_public_home_empty_site()
{
    $r = public_app()->handle('GET', '/');
    assert_same(200, $r->status);
}

function test_public_hidden_litter_404()
{
    $app = public_app();
    public_seed($app);
    assert_same(404, $app->handle('GET', '/nesten/geheim')->status);
    assert_true(!str_contains($app->handle('GET', '/nesten')->body, 'Geheim'));
}

function test_public_litter_days_order()
{
    $app = public_app();
    public_seed($app);
    $b = $app->handle('GET', '/nesten/sterrennest')->body;
    $txt = preg_replace('/\s+/', ' ', strip_tags($b));
    $p2 = strpos($txt, 'Dag 2 ');
    $p1 = strpos($txt, 'Dag 1 ');
    assert_true($p2 !== false && $p1 !== false && $p2 < $p1, 'Dag 2 before Dag 1');
    assert_true(str_contains($b, '4 reutjes, 3 teefjes'));
    assert_true(str_contains($b, 'href="/honden/zoe"'), 'mother linked');
    assert_true(str_contains($b, 'Max van Elders'));
    assert_true(str_contains($b, '/media/litters/sterrennest/bbbbbbbbbbbbbbbb-s.jpg'));
    assert_true(str_contains($b, 'data-lightbox'));
}

function test_public_litter_archive_by_year()
{
    $app = public_app();
    public_seed($app);
    $b = $app->handle('GET', '/nesten')->body;
    assert_true(str_contains($b, '2015') && str_contains($b, 'Oud nest') && str_contains($b, 'Basset'));
}

function test_public_dog_page()
{
    $app = public_app();
    public_seed($app);
    $b = $app->handle('GET', '/honden/zoe')->body;
    assert_true(str_contains($b, 'Gehoor (BAER)') && str_contains($b, 'Tweezijdig horend'));
    assert_true(!str_contains($b, '<script>alert(1)'), 'escaped');
    assert_true(str_contains($b, '&lt;script&gt;'));
    assert_same(404, $app->handle('GET', '/honden/nope')->status);
}

function test_public_dogs_groups()
{
    $app = public_app();
    public_seed($app);
    $b = $app->handle('GET', '/honden')->body;
    $a = strpos($b, 'Dalmatiërs');
    $w = strpos($b, 'Whippets');
    $v = strpos($b, 'Uit het verleden');
    assert_true($a !== false && $w !== false && $v !== false && $a < $w && $w < $v);
    assert_true(strpos($b, 'Bello') > $v, 'basset under past');
}

function test_public_contact_and_about()
{
    $app = public_app();
    public_seed($app);
    $c = $app->handle('GET', '/contact')->body;
    assert_true(str_contains($c, 'tel:0611') && str_contains($c, 'mailto:a@b.nl') && str_contains($c, 'Bel ons'));
    assert_same(200, $app->handle('GET', '/over-ons')->status);
}

function test_public_dogs_breed_choice()
{
    $app = public_app();
    public_seed($app);
    // Onder "Onze honden" een keuze tussen Dalmatiërs en Whippets; zonder keuze alle honden.
    $all = $app->handle('GET', '/honden')->body;
    assert_true(str_contains($all, 'href="/honden/dalmatiers"') && str_contains($all, 'href="/honden/whippets"'));
    assert_true(str_contains($all, 'Zoë') && str_contains($all, 'Flits'));
    $d = $app->handle('GET', '/honden/dalmatiers');
    assert_same(200, $d->status);
    assert_true(str_contains($d->body, '<h1>Onze honden</h1>'));
    assert_true(str_contains($d->body, 'href="/honden/dalmatiers" class="on" aria-current="page"'));
    assert_true(str_contains($d->body, 'Zoë') && !str_contains($d->body, 'Flits') && !str_contains($d->body, 'Bello'));
    $w = $app->handle('GET', '/honden/whippets')->body;
    assert_true(str_contains($w, 'Flits') && !str_contains($w, 'Zoë'));
    // Ook in het hoofdmenu, onder "Onze honden".
    assert_true(str_contains($app->handle('GET', '/')->body, 'class="sub"'));
}

function test_dog_slug_never_clashes_with_breed_pages()
{
    $app = public_app();
    $d = $app->dogs()->create(['call_name' => 'Whippets', 'breed' => 'whippet', 'sex' => 'teef']);
    assert_true($d['slug'] !== 'whippets');
}
