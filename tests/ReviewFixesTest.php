<?php
declare(strict_types=1);

use Kennel\App;
use Kennel\Auth\Auth;
use Kennel\Auth\RateLimiter;
use Kennel\Content\Trash;
use Kennel\Media\ImageProcessor;
use Kennel\Media\ImageRejected;

// I1: restore must never destroy files when something already exists at the target
function test_fix_trash_restore_conflict_keeps_entry()
{
    $d = tmp_dir();
    mkdir("$d/media/litters/x", 0775, true);
    file_put_contents("$d/media/litters/x/a-l.jpg", 'OLD');
    file_put_contents("$d/media/litters/x/b-l.jpg", 'OLD-B');
    $t = new Trash($d);
    $id = $t->move('litter', 'x', ["$d/media/litters/x"], ['title' => 'Nest']);
    mkdir("$d/media/litters/x", 0775, true);
    file_put_contents("$d/media/litters/x/new.jpg", 'NEW');
    assert_throws(RuntimeException::class, fn() => $t->restore($id));
    assert_same(1, count($t->list()), 'entry kept');
    assert_same('NEW', file_get_contents("$d/media/litters/x/new.jpg"));
    assert_same('OLD-B', file_get_contents("$d/trash/$id/files/media/litters/x/b-l.jpg"));
}

function test_fix_restore_photo_of_deleted_litter_refused()
{
    $app = admin_app();
    admin_login();
    $l = $app->litters()->create(['name' => 'Nest Z', 'breed' => 'dalmatier', 'born' => '2026-12-01', 'status' => 'geboren']);
    $p1 = $app->media()->store('litters', 'nest-z', make_png(300, 200));
    $p2 = $app->media()->store('litters', 'nest-z', make_png(300, 200));
    $app->litters()->addPhoto('nest-z', '2026-12-02', $p1);
    $app->litters()->addPhoto('nest-z', '2026-12-02', $p2);
    admin_post($app, "/beheer/nesten/nest-z/foto/$p1/verwijder", []);
    admin_post($app, '/beheer/nesten/nest-z/verwijder', []);
    $entries = $app->trash()->list();
    $photoEntry = array_values(array_filter($entries, fn($e) => $e['kind'] === 'photo'))[0]['entry'];
    $litterEntry = array_values(array_filter($entries, fn($e) => $e['kind'] === 'litter'))[0]['entry'];
    admin_post($app, "/beheer/prullenbak/$photoEntry/terugzetten", []);
    assert_same(2, count($app->trash()->list()), 'photo entry stays while its litter is gone');
    admin_post($app, "/beheer/prullenbak/$litterEntry/terugzetten", []);
    admin_post($app, "/beheer/prullenbak/$photoEntry/terugzetten", []);
    assert_true($app->media()->path('litters', 'nest-z', $p2, 'l') !== null, 'p2 survived');
    assert_true($app->media()->path('litters', 'nest-z', $p1, 'l') !== null, 'p1 restored');
    assert_same([$p2, $p1], $app->litters()->find('nest-z')['days']['2026-12-02']);
}

function test_fix_restore_litter_when_slug_reused_shows_message()
{
    $app = admin_app();
    admin_login();
    $app->litters()->create(['name' => 'Nest Q', 'breed' => 'dalmatier', 'born' => '2026-12-01', 'status' => 'geboren']);
    admin_post($app, '/beheer/nesten/nest-q/verwijder', []);
    $app->litters()->create(['name' => 'Nest Q', 'breed' => 'whippet', 'born' => '2026-12-05', 'status' => 'geboren']);
    $entry = $app->trash()->list()[0]['entry'];
    admin_post($app, "/beheer/prullenbak/$entry/terugzetten", []);
    assert_same('whippet', $app->litters()->find('nest-q')['breed'], 'new litter untouched');
    assert_same(1, count($app->trash()->list()));
    assert_true(str_contains($app->handle('GET', '/beheer/prullenbak')->body, 'Er staat al iets met dezelfde naam'));
}

// M1: actions on a deleted litter/dog must not create ghost records
function test_fix_no_ghost_records()
{
    $app = admin_app();
    admin_login();
    $app->litters()->addPhoto('weg', '2026-12-01', 'aaaaaaaaaaaaaaaa');
    admin_post($app, '/beheer/nesten/weg/verbergen', []);
    admin_post($app, '/beheer/nesten/weg/foto/aaaaaaaaaaaaaaaa/omslag', []);
    admin_post($app, '/beheer/honden/weg/foto/aaaaaaaaaaaaaaaa/profiel', []);
    assert_same(false, is_file($app->dataDir() . '/content/litters/weg.json'));
    assert_same(false, is_file($app->dataDir() . '/content/dogs/weg.json'));
}

// I3: parallel wrong logins must not get more than 5 tries
function test_fix_rate_limiter_parallel()
{
    $d = tmp_dir();
    $boot = realpath(__DIR__ . '/../src/bootstrap.php');
    $hash = password_hash('juist-wachtwoord', PASSWORD_BCRYPT, ['cost' => 11]);
    $code = '<?php require ' . var_export($boot, true) . '; $_SESSION = [];'
        . '$a = new Kennel\Auth\Auth(["admin_user" => "oma", "admin_password_hash" => ' . var_export($hash, true) . ', "data_dir" => ' . var_export($d, true) . '], new Kennel\Auth\RateLimiter(' . var_export("$d/rl.json", true) . '), ' . var_export("$d/auth.log", true) . ');'
        . 'echo $a->attempt("oma", "fout", "6.6.6.6");';
    file_put_contents("$d/w.php", $code);
    $procs = [];
    for ($i = 0; $i < 12; $i++) {
        $procs[] = proc_open([PHP_BINARY, "$d/w.php"], [1 => ['pipe', 'w']], $pipes);
        $outs[] = $pipes[1];
    }
    $results = [];
    foreach ($procs as $i => $p) {
        $results[] = stream_get_contents($outs[$i]);
        proc_close($p);
    }
    assert_true(count(array_filter($results, fn($r) => $r === 'invalid')) <= 5, implode(',', $results));
}

function test_fix_rate_limiter_success_does_not_count()
{
    [$a] = auth_fixture();
    for ($i = 0; $i < 4; $i++) {
        $a->attempt('oma', 'fout', '7.7.7.7');
    }
    assert_same('ok', $a->attempt('oma', 'geheim-123', '7.7.7.7'));
    assert_same('invalid', $a->attempt('oma', 'fout', '7.7.7.7'), 'counter reset after success');
}

// I2: memory estimate and lower pixel cap
function test_fix_image_memory_estimate()
{
    $p = new ImageProcessor(16 * 1024 * 1024);
    assert_throws(ImageRejected::class, fn() => $p->process(make_png(3000, 2000)), 'Deze foto is te groot.');
}

function test_fix_pixel_cap_25mp()
{
    $f = make_png(1, 1);
    $b = file_get_contents($f);
    file_put_contents($f, substr($b, 0, 16) . pack('NN', 6000, 4500) . substr($b, 24));
    assert_throws(ImageRejected::class, fn() => (new ImageProcessor())->process($f), 'Deze foto is te groot.');
}

function test_fix_post_too_large_message()
{
    $app = admin_app();
    admin_login();
    $_SERVER['CONTENT_LENGTH'] = '99999999';
    $_POST = [];
    $r = $app->handle('POST', '/beheer/honden/nieuw');
    unset($_SERVER['CONTENT_LENGTH']);
    assert_same(413, $r->status);
    assert_true(str_contains($r->body, 'te groot om in één keer te versturen'));
}

function test_fix_site_photo_endpoints_ajax()
{
    $app = admin_app();
    admin_login();
    fake_upload('photo', [make_png(400, 300)]);
    $r = admin_post($app, '/beheer/teksten/hero', ['ajax' => '1']);
    $j = json_decode($r->body, true);
    assert_same(true, $j['ok'], $r->body);
    assert_same($j['id'], $app->site()->get()['home']['hero']);
    fake_upload('photo', [make_png(400, 300)]);
    $r = admin_post($app, '/beheer/teksten/fotos', ['ajax' => '1']);
    $_FILES = [];
    $j = json_decode($r->body, true);
    assert_same([$j['id']], $app->site()->get()['about']['photos']);
    $b = $app->handle('GET', '/beheer/teksten/over-ons')->body;
    assert_true(str_contains($b, 'data-upload="/beheer/teksten/fotos"'));
    assert_true(!str_contains($b, 'data-upload="/beheer/teksten/hero"'), 'grote foto is nu vast het logo');
    $app->dogs()->create(['call_name' => 'Rex', 'breed' => 'whippet', 'sex' => 'reu']);
    assert_true(str_contains($app->handle('GET', '/beheer/honden/rex')->body, 'data-upload="/beheer/honden/rex/foto"'));
}

// M3
function test_fix_cookie_samesite_lax()
{
    assert_same('Lax', Auth::COOKIE_SAMESITE);
}

// M5
function test_fix_private_dirs_denied()
{
    $root = realpath(__DIR__ . '/..');
    foreach (['src', 'templates', 'bin', 'tests', 'config', 'docs'] as $dir) {
        assert_true(is_file("$root/$dir/.htaccess") && str_contains(file_get_contents("$root/$dir/.htaccess"), 'Require all denied'), $dir);
    }
    $app = admin_app();
    $app->site()->get();
    $app->protectDataDir();
    assert_true(str_contains((string) @file_get_contents($app->dataDir() . '/.htaccess'), 'Require all denied'));
    foreach (['bin/seed-demo.php', 'bin/backup.php', 'bin/set-password.php', 'tests/run.php'] as $f) {
        assert_true(str_contains(file_get_contents("$root/$f"), "PHP_SAPI !== 'cli'"), $f);
    }
}
