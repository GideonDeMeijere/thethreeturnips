<?php
declare(strict_types=1);

use Kennel\Content\LitterRepo;

// "Actueel nest": per nest in te stellen, meerdere tegelijk, en vanzelf weg 9 weken na de geboorte.

function test_current_new_litter_is_current_by_default()
{
    $app = public_app();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'expected' => '2027-01-20', 'status' => 'verwacht']);
    assert_same(true, $app->litters()->find($l['slug'])['current']);
    // Oude bestanden zonder deze instelling zijn niet actueel.
    assert_same(false, LitterRepo::normalize(['breed' => 'whippet'])['current']);
}

function test_current_ends_nine_weeks_after_birth()
{
    $l = LitterRepo::normalize(['current' => true, 'born' => '2026-10-01']);
    assert_same(true, LitterRepo::isCurrent($l, '2026-12-02'), 'dag 63 nog actueel');
    assert_same(false, LitterRepo::isCurrent($l, '2026-12-03'), 'na 9 weken niet meer');
    assert_same(true, LitterRepo::isCurrent(LitterRepo::normalize(['current' => true, 'expected' => '2026-01-01']), '2026-12-17'), 'verwacht nest blijft actueel');
    assert_same(false, LitterRepo::isCurrent(LitterRepo::normalize(['current' => false, 'born' => '2026-12-10']), '2026-12-17'));
}

function test_current_home_shows_all_current_litters_or_none()
{
    $app = public_app();
    $app->site()->save(['home' => ['intro' => 'Hoi']]);
    $a = $app->litters()->create(['name' => 'Sterrennest', 'breed' => 'dalmatier', 'born' => '2026-12-05']);
    $b = $app->litters()->create(['name' => 'Maannest', 'breed' => 'whippet', 'expected' => '2027-01-20', 'status' => 'verwacht']);
    $old = $app->litters()->create(['name' => 'Oudnest', 'breed' => 'whippet', 'born' => '2026-01-05']);
    $body = $app->handle('GET', '/')->body;
    assert_true(str_contains($body, 'Actuele nesten'));
    assert_true(str_contains($body, 'Sterrennest') && str_contains($body, 'Maannest'));
    assert_true(!str_contains($body, 'Oudnest'), 'ouder dan 9 weken');
    foreach ([$a, $b] as $l) {
        $app->litters()->update($l['slug'], fn($x) => ['current' => false] + $x);
    }
    $body = $app->handle('GET', '/')->body;
    assert_true(!str_contains($body, 'Actueel nest') && !str_contains($body, 'Actuele nesten'), 'geen actueel nest');
}

function test_current_admin_checkbox_saves()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-05']);
    $form = $app->handle('GET', '/beheer/nesten/' . $l['slug'])->body;
    assert_true(str_contains($form, 'name="current" value="1" checked'));
    assert_true(str_contains($app->handle('GET', '/beheer/nesten/nieuw')->body, 'name="current" value="1" checked'), 'nieuw nest staat standaard aan');
    $post = ['breed' => 'dalmatier', 'born' => '2026-12-05', 'status' => 'geboren', 'father_name' => 'Max'];
    admin_post($app, '/beheer/nesten/' . $l['slug'], $post);
    assert_same(false, $app->litters()->find($l['slug'])['current']);
    admin_post($app, '/beheer/nesten/' . $l['slug'], $post + ['current' => '1']);
    assert_same(true, $app->litters()->find($l['slug'])['current']);
    assert_true(str_contains($app->handle('GET', '/beheer/nesten')->body, 'actueel op de voorpagina'));
    // Verlopen: uitleg in het formulier.
    $o = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-01-05']);
    assert_true(str_contains($app->handle('GET', '/beheer/nesten/' . $o['slug'])->body, 'ouder dan 9 weken'));
}

function test_current_multiple_litters_in_slider()
{
    $app = public_app();
    $app->site()->save(['home' => ['intro' => 'Hoi']]);
    $a = $app->litters()->create(['name' => 'Sterrennest', 'breed' => 'dalmatier', 'born' => '2026-12-05']);
    $body = $app->handle('GET', '/')->body;
    assert_true(!str_contains($body, 'nest-slider'), 'één nest: geen slider');
    $app->litters()->create(['name' => 'Maannest', 'breed' => 'whippet', 'expected' => '2027-01-20', 'status' => 'verwacht']);
    $body = $app->handle('GET', '/')->body;
    assert_true(str_contains($body, '<div class="nest-slider" data-slider>'));
    assert_same(2, substr_count($body, 'class="nest-card slide"'));
    assert_true(str_contains($body, 'aria-label="Vorig nest"') && str_contains($body, 'aria-label="Volgend nest"'));
    assert_true((bool) preg_match('~<button[^>]*data-go="0"[^>]*>Maannest</button>~', $body), 'knop met naam per nest');
    assert_true(str_contains($body, '<script type="module" src="/assets/js/nest-slider.js"></script>'));
}
