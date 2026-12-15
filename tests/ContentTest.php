<?php
declare(strict_types=1);

use Kennel\Content\DogRepo;
use Kennel\Content\LitterRepo;
use Kennel\Content\SiteRepo;
use Kennel\Content\Trash;
use Kennel\Store\JsonStore;

function content_fixture(): array
{
    $d = tmp_dir();
    $s = new JsonStore($d);
    return [$d, new SiteRepo($s), new DogRepo($s), new LitterRepo($s)];
}

function test_site_defaults_and_save()
{
    [, $site] = content_fixture();
    assert_same('', $site->get()['contact']['phone']);
    $site->save(['contact' => ['phone' => '06-1']]);
    $g = $site->get();
    assert_same('06-1', $g['contact']['phone']);
    assert_same('', $g['contact']['email']);
    assert_same('', $g['home']['intro']);
}

function test_dog_validate_dutch()
{
    [, , $dogs] = content_fixture();
    $errors = $dogs->validate(['call_name' => '', 'breed' => 'poedel', 'sex' => 'x', 'born' => '2020-02-31']);
    assert_true(in_array('Vul een roepnaam in.', $errors, true), implode('|', $errors));
    assert_true(in_array('Kies een ras.', $errors, true));
    assert_true(in_array('Kies reu of teef.', $errors, true));
    assert_true(in_array('De geboortedatum klopt niet.', $errors, true));
    assert_same([], $dogs->validate(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef', 'born' => '']));
}

function test_dog_create_and_sort()
{
    [, , $dogs] = content_fixture();
    $dogs->create(['call_name' => 'Wim', 'breed' => 'whippet', 'sex' => 'reu']);
    $dogs->create(['call_name' => 'Bas', 'breed' => 'basset', 'sex' => 'reu', 'past' => true]);
    $z = $dogs->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $dogs->create(['call_name' => 'Anna', 'breed' => 'dalmatier', 'sex' => 'teef']);
    $z2 = $dogs->create(['call_name' => 'Zoë', 'breed' => 'dalmatier', 'sex' => 'teef']);
    assert_same('zoe', $z['slug']);
    assert_same('zoe-2', $z2['slug']);
    assert_same(['anna', 'zoe', 'zoe-2', 'wim', 'bas'], array_column($dogs->all(), 'slug'));
    assert_same([], $dogs->find('zoe')['photos']);
    assert_same(null, $dogs->find('nope'));
}

function litter_input(array $over = []): array
{
    return $over + ['name' => '', 'breed' => 'dalmatier', 'mother' => ['dog' => null, 'name' => 'Zoë'], 'father' => ['dog' => null, 'name' => 'Max'],
        'born' => '2027-01-01', 'expected' => '', 'males' => 3, 'females' => 4, 'status' => 'geboren', 'text' => ''];
}

function test_litter_validate()
{
    [, , , $l] = content_fixture();
    $e = $l->validate(litter_input(['breed' => '', 'born' => '', 'expected' => '', 'males' => 30, 'status' => 'x']));
    assert_true(in_array('Kies een ras.', $e, true), implode('|', $e));
    assert_true(in_array('Vul een geboortedatum of een verwachte datum in.', $e, true));
    assert_true(in_array('Het aantal reutjes moet tussen 0 en 20 liggen.', $e, true));
    assert_true(in_array('Kies een status.', $e, true));
    assert_same([], $l->validate(litter_input()));
}

function test_litter_slug_from_breed_month_or_name()
{
    [, , , $l] = content_fixture();
    assert_same('dalmatier-nest-2027-01', $l->create(litter_input())['slug']);
    assert_same('dalmatier-nest-2027-01-2', $l->create(litter_input())['slug']);
    assert_same('nest-a', $l->create(litter_input(['name' => 'Nest A']))['slug']);
    assert_same('whippet-nest-2027-03', $l->create(litter_input(['breed' => 'whippet', 'born' => '', 'expected' => '2027-03-10', 'status' => 'verwacht']))['slug']);
}

function test_litter_current_and_sort()
{
    [, , , $l] = content_fixture();
    $old = $l->create(litter_input(['name' => 'Oud', 'born' => '2025-05-01', 'status' => 'geplaatst']));
    $hid = $l->create(litter_input(['name' => 'Verborgen', 'born' => '2027-02-01']));
    $hid['hidden'] = true;
    $l->save($hid);
    $now = $l->create(litter_input(['name' => 'Nu', 'born' => '2026-12-01']));
    assert_same('nu', $l->current()['slug']);
    assert_same(['nu', 'oud'], array_column($l->all(), 'slug'));
    assert_same(['verborgen', 'nu', 'oud'], array_column($l->all(true), 'slug'));
    assert_same([2026, 2025], array_keys($l->byYear()));
}

function test_litter_add_remove_photo()
{
    [, , , $l] = content_fixture();
    $x = $l->create(litter_input());
    $l->addPhoto($x['slug'], '2027-01-02', 'aaaaaaaaaaaaaaaa');
    $l->addPhoto($x['slug'], '2027-01-02', 'bbbbbbbbbbbbbbbb');
    $l->addPhoto($x['slug'], '2027-01-01', 'cccccccccccccccc');
    $x = $l->find($x['slug']);
    $x['cover'] = 'cccccccccccccccc';
    $l->save($x);
    $l->removePhoto($x['slug'], 'cccccccccccccccc');
    $x = $l->find($x['slug']);
    assert_same(null, $x['cover']);
    assert_same(['2027-01-02' => ['aaaaaaaaaaaaaaaa', 'bbbbbbbbbbbbbbbb']], $x['days']);
    assert_same('2027-01-02', $l->dateOfPhoto($x, 'bbbbbbbbbbbbbbbb'));
}

function test_litter_ordered_days()
{
    [, , , $l] = content_fixture();
    $x = $l->create(litter_input(['born' => '2027-01-10']));
    $l->addPhoto($x['slug'], '2027-01-08', 'aaaaaaaaaaaaaaaa');
    $l->addPhoto($x['slug'], '2027-01-11', 'bbbbbbbbbbbbbbbb');
    $days = $l->orderedDays($l->find($x['slug']));
    assert_same(['2027-01-11', '2027-01-08'], array_column($days, 'date'));
    assert_same(['Dag 2', 'Voor de geboorte'], array_column($days, 'label'));
    $y = $l->create(litter_input(['born' => '', 'expected' => '2027-03-01', 'status' => 'verwacht']));
    $l->addPhoto($y['slug'], '2027-02-01', 'cccccccccccccccc');
    assert_same(['Voor de geboorte'], array_column($l->orderedDays($l->find($y['slug'])), 'label'));
}

function test_trash_move_restore_purge()
{
    $d = tmp_dir();
    mkdir("$d/media/litters/x", 0775, true);
    file_put_contents("$d/media/litters/x/a-l.jpg", 'L');
    file_put_contents("$d/media/litters/x/a-s.jpg", 'S');
    $t = new Trash($d);
    $id = $t->move('photo', 'x', ["$d/media/litters/x/a-l.jpg", "$d/media/litters/x/a-s.jpg"], ['date' => '2027-01-01', 'id' => 'a', 'title' => 'Foto']);
    assert_true(!is_file("$d/media/litters/x/a-l.jpg"));
    assert_same(1, count($t->list()));
    $meta = $t->restore($id);
    assert_same('2027-01-01', $meta['date']);
    assert_same('L', file_get_contents("$d/media/litters/x/a-l.jpg"));
    assert_same(0, count($t->list()));
    $t->move('photo', 'x', ["$d/media/litters/x/a-l.jpg"], []);
    assert_same(0, $t->purge(30, time() + 29 * 86400));
    assert_same(1, $t->purge(30, time() + 31 * 86400));
    assert_same(0, count($t->list()));
    assert_throws(InvalidArgumentException::class, fn() => $t->restore('../etc'));
}
