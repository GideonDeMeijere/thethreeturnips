<?php
declare(strict_types=1);

use Kennel\Util\Dates;

// Leeftijd van een nest: dag en week, berekend uit de geboortedatum.

function test_age_day_and_week_numbers()
{
    // Geboortedag is dag 1 en valt in week 1; dag 8 is het begin van week 2.
    assert_same(1, Dates::dayNumber('2026-12-01', '2026-12-01'));
    assert_same(10, Dates::dayNumber('2026-12-01', '2026-12-10'));
    assert_same(null, Dates::dayNumber('2026-12-01', '2026-11-30'));
    assert_same(1, Dates::weekNumber('2026-12-01', '2026-12-07'));
    assert_same(2, Dates::weekNumber('2026-12-01', '2026-12-08'));
    assert_same(null, Dates::weekNumber('2026-12-01', '2026-11-30'));
}

function test_age_text()
{
    assert_same('0 dagen', Dates::ageText('2026-12-01', '2026-12-01'));
    assert_same('1 dag', Dates::ageText('2026-12-01', '2026-12-02'));
    assert_same('6 dagen', Dates::ageText('2026-12-01', '2026-12-07'));
    assert_same('1 week', Dates::ageText('2026-12-01', '2026-12-08'));
    assert_same('1 week en 3 dagen', Dates::ageText('2026-12-01', '2026-12-11'));
    assert_same('5 weken en 1 dag', Dates::ageText('2026-12-01', '2027-01-06'));
}

function test_age_ordered_days_carry_day_and_week()
{
    $app = admin_app();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01']);
    $app->litters()->addPhoto($l['slug'], '2026-12-10', 'aaaaaaaaaaaaaaaa');
    $app->litters()->addPhoto($l['slug'], '2026-11-28', 'bbbbbbbbbbbbbbbb');
    $days = $app->litters()->orderedDays($app->litters()->find($l['slug']));
    assert_same(['2026-12-10', 'Dag 10', 10, 2], [$days[0]['date'], $days[0]['label'], $days[0]['day'], $days[0]['week']]);
    assert_same([null, null], [$days[1]['day'], $days[1]['week']]);
}

function test_age_public_timeline_grouped_by_week()
{
    $app = public_app();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01', 'status' => 'geboren']);
    $app->litters()->addPhoto($l['slug'], '2026-12-10', 'aaaaaaaaaaaaaaaa');
    $app->litters()->addPhoto($l['slug'], '2026-12-03', 'bbbbbbbbbbbbbbbb');
    $b = $app->handle('GET', "/nesten/{$l['slug']}")->body;
    $w2 = strpos($b, '>Week 2</h3>');
    $w1 = strpos($b, '>Week 1</h3>');
    assert_true($w2 !== false && $w1 !== false && $w2 < $w1, 'nieuwste week eerst');
    assert_true(str_contains($b, 'dag 8 t/m 14'));
    assert_true(str_contains($b, '<h4>Dag 10'));
    // Leeftijd in de feitjes: weken en dagen, plus de dag.
    assert_true((bool) preg_match('~<b>Leeftijd:</b> [0-9]+ (dag|dagen|week|weken)[^<]* \(dag [0-9]+, week [0-9]+\)~', $b));
}

function test_age_move_photo_to_other_date()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01']);
    $id = $app->media()->store('litters', $l['slug'], make_png(300, 200));
    $app->litters()->addPhoto($l['slug'], '2026-12-10', $id);
    $page = $app->handle('GET', "/beheer/nesten/{$l['slug']}/fotos")->body;
    assert_true(str_contains($page, 'action="/beheer/nesten/' . $l['slug'] . '/foto/' . $id . '/datum"'));
    assert_true(str_contains($page, 'Dag 10 · week 2'));
    $r = admin_post($app, "/beheer/nesten/{$l['slug']}/foto/$id/datum", ['date' => '2026-12-05']);
    assert_same('/beheer/nesten/' . $l['slug'] . '/fotos#dag-2026-12-05', header_value($r, 'Location'));
    assert_same(['2026-12-05' => [$id]], $app->litters()->find($l['slug'])['days']);
    // Ongeldige of toekomstige datum: niets veranderd.
    assert_same(422, admin_post($app, "/beheer/nesten/{$l['slug']}/foto/$id/datum", ['date' => '2999-01-01'])->status);
    assert_same(['2026-12-05' => [$id]], $app->litters()->find($l['slug'])['days']);
}

function test_age_upload_page_offers_photo_date_and_rejects_future()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['breed' => 'dalmatier', 'born' => '2026-12-01']);
    $page = $app->handle('GET', '/beheer/fotos')->body;
    assert_true(str_contains($page, 'name="date_mode" value="foto" checked'));
    assert_true(str_contains($page, 'name="date_mode" value="zelf"'));
    $_FILES = [];
    $r = admin_post($app, '/beheer/fotos/upload', ['litter' => $l['slug'], 'date' => '2999-01-01']);
    assert_same(400, $r->status);
    assert_true(str_contains($r->body, 'toekomst'));
}
