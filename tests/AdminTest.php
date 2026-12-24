<?php
declare(strict_types=1);

use Kennel\App;
use Kennel\Auth\Csrf;

function admin_app(): App
{
    $_SESSION = [];
    $_POST = [];
    $_GET = [];
    $_FILES = [];
    $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
    $d = tmp_dir();
    return $GLOBALS['__admin_app'] = new App(['data_dir' => $d, 'admin_user' => 'oma', 'admin_password_hash' => password_hash('geheim-123', PASSWORD_DEFAULT), 'base_url' => 'http://x', 'force_https' => false]);
}

/** Logt in bij $app, of anders bij de laatste admin_app(). */
function admin_login(?App $app = null): string
{
    $_SESSION['auth'] = ['user' => 'oma', 'at' => time(), 'key' => ($app ?? $GLOBALS['__admin_app'])->auth()->accountKey()];
    return Csrf::token();
}

function admin_post(App $app, string $path, array $post, bool $csrf = true)
{
    $_POST = $post + ($csrf ? ['csrf' => Csrf::token()] : []);
    $r = $app->handle('POST', $path);
    $_POST = [];
    return $r;
}

function header_value($r, string $name): ?string
{
    foreach ($r->headers as $h) {
        if (stripos($h, "$name:") === 0) {
            return trim(substr($h, strlen($name) + 1));
        }
    }
    return null;
}

function test_admin_requires_login()
{
    $app = admin_app();
    $r = $app->handle('GET', '/beheer');
    assert_same(303, $r->status);
    assert_same('/beheer/inloggen', header_value($r, 'Location'));
    assert_same(303, $app->handle('GET', '/beheer/teksten')->status);
}

function test_admin_login_flow()
{
    $app = admin_app();
    $page = $app->handle('GET', '/beheer/inloggen');
    assert_same(200, $page->status);
    assert_same('noindex, nofollow', header_value($page, 'X-Robots-Tag'));
    $r = admin_post($app, '/beheer/inloggen', ['user' => 'oma', 'pass' => 'fout']);
    assert_true(str_contains($r->body, 'Gebruikersnaam of wachtwoord klopt niet.'));
    $r = admin_post($app, '/beheer/inloggen', ['user' => 'oma', 'pass' => 'geheim-123']);
    assert_same('/beheer', header_value($r, 'Location'));
    $d = $app->handle('GET', '/beheer');
    assert_same(200, $d->status);
    foreach (["Foto's toevoegen", 'Nesten', 'Honden', 'Teksten', 'Prullenbak', 'Download back-up', 'Bekijk de website', 'Uitloggen'] as $t) {
        assert_true(str_contains($d->body, $t), $t);
    }
}

function test_admin_login_blocked_message()
{
    $app = admin_app();
    for ($i = 0; $i < 5; $i++) {
        admin_post($app, '/beheer/inloggen', ['user' => 'oma', 'pass' => 'fout']);
    }
    $r = admin_post($app, '/beheer/inloggen', ['user' => 'oma', 'pass' => 'geheim-123']);
    assert_true(str_contains($r->body, 'Te veel pogingen. Probeer het over 15 minuten opnieuw.'));
}

function test_admin_login_requires_csrf()
{
    $app = admin_app();
    $r = admin_post($app, '/beheer/inloggen', ['user' => 'oma', 'pass' => 'geheim-123'], false);
    assert_same(400, $r->status);
}

function test_admin_texts_csrf_and_save()
{
    $app = admin_app();
    admin_login();
    $r = admin_post($app, '/beheer/teksten', ['intro' => 'Hallo'], false);
    assert_same(400, $r->status);
    assert_true(str_contains($r->body, 'Deze pagina was verlopen. Probeer het nog eens.'));
    $r = admin_post($app, '/beheer/teksten', ['intro' => 'Hallo **wereld**', 'about' => 'Wij', 'phone' => '06-1', 'email' => 'x@y.nl', 'place' => 'Dorp', 'puppy_text' => 'Bel']);
    assert_same('/beheer/teksten', header_value($r, 'Location'));
    $site = $app->site()->get();
    assert_same('Hallo **wereld**', $site['home']['intro']);
    assert_same('06-1', $site['contact']['phone']);
    $page = $app->handle('GET', '/beheer/teksten');
    assert_true(str_contains($page->body, '✔ Teksten opgeslagen'));
    assert_true(!str_contains($app->handle('GET', '/beheer/teksten')->body, '✔ Teksten opgeslagen'), 'flash shown once');
}

function test_admin_logout()
{
    $app = admin_app();
    admin_login();
    admin_post($app, '/beheer/uitloggen', []);
    assert_same(303, $app->handle('GET', '/beheer')->status);
}
