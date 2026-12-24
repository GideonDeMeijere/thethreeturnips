<?php
declare(strict_types=1);

use Kennel\Http\HttpsRedirect;

// De doorverwijzing naar https mag nooit naar een host gaan die de bezoeker zelf meestuurt (Host-header).
function test_security_https_redirect_uses_configured_host()
{
    $cfg = ['base_url' => 'https://www.thethreeturnips.nl'];
    assert_same('https://www.thethreeturnips.nl/nesten?x=1', HttpsRedirect::target($cfg, '/nesten?x=1', 'evil.example'));
}

function test_security_https_redirect_without_base_url_uses_clean_host()
{
    assert_same('https://localhost/', HttpsRedirect::target(['base_url' => ''], '/', 'localhost'));
    // Rare tekens en een vreemd pad vormen nooit een ander adres
    assert_same('https://ab.nl/', HttpsRedirect::target([], '//evil.example/x', "ab.nl\r\nX: y"));
}

function test_security_https_redirect_keeps_only_path_and_query()
{
    $cfg = ['base_url' => 'https://www.thethreeturnips.nl/'];
    assert_same('https://www.thethreeturnips.nl/beheer', HttpsRedirect::target($cfg, '/beheer', 'x'));
    assert_same('https://www.thethreeturnips.nl/', HttpsRedirect::target($cfg, 'http://evil.example/', 'x'));
}

function test_security_error_page_has_no_inline_style()
{
    $html = HttpsRedirect::errorPage();
    assert_true(!str_contains($html, 'style='), 'CSP blokkeert inline stijl');
    assert_true(str_contains($html, 'Er ging iets mis'));
}

// Staat de hele map in de webroot (FTP), dan stuurt de .htaccess in de hoofdmap alles naar public/.
function test_security_root_htaccess_routes_everything_to_public()
{
    $root = (string) file_get_contents(__DIR__ . '/../.htaccess');
    assert_true(str_contains($root, 'RewriteRule ^(.*)$ public/$1 [L]'), 'alles naar public/');
    assert_true(str_contains($root, 'RewriteRule (^|/)\. - [F,L]'), 'verborgen bestanden geweigerd');
    $pub = (string) file_get_contents(__DIR__ . '/../public/.htaccess');
    assert_true(str_contains($pub, '!^(/public)?/index\.php$'), 'index.php ook via /public/');
}

// Testsite: het testwachtwoord raden wordt na een paar pogingen per adres geblokkeerd.
function test_security_demo_worker_limits_password_guessing()
{
    $w = (string) file_get_contents(__DIR__ . '/../demo/worker/index.js');
    assert_true(str_contains($w, 'MAX_FAILS'), 'grens op mislukte pogingen');
    assert_true(str_contains($w, 'cf-connecting-ip'), 'per bezoekersadres');
    assert_true(str_contains($w, '429'), 'te veel pogingen geeft 429');
    assert_true(str_contains($w, 'store.attempt('), 'tellen en beslissen in één stap, dus niet te omzeilen met veel pogingen tegelijk');
    assert_true(str_contains($w, '/64'), 'een IPv6-aansluiting telt als één adres');
}

// Na het wijzigen van het wachtwoord zijn alle oude inlogsessies ongeldig (ook die van iemand die het oude wachtwoord had).
function test_security_password_change_ends_old_sessions()
{
    [$a, $rl, $d] = auth_fixture();
    assert_same('ok', $a->attempt('oma', 'geheim-123', '1.2.3.4'));
    assert_same(true, $a->check());
    $new = new Kennel\Auth\Auth(['admin_user' => 'oma', 'admin_password_hash' => password_hash('nieuw-geheim-456', PASSWORD_DEFAULT), 'data_dir' => $d], $rl, "$d/state/auth.log");
    assert_same(false, $new->check(), 'oude sessie geldt niet meer');
    $none = new Kennel\Auth\Auth(['admin_user' => '', 'admin_password_hash' => '', 'data_dir' => $d], $rl, "$d/state/auth.log");
    assert_same(false, $none->check(), 'zonder beheeraccount is niemand ingelogd');
}

// Bij IPv6 heeft één aansluiting ontelbaar veel adressen: het hele /64-blok telt als één bezoeker.
function test_security_login_limit_counts_ipv6_network_as_one()
{
    [$a] = auth_fixture();
    for ($i = 1; $i <= 5; $i++) {
        assert_same('invalid', $a->attempt('oma', 'fout', "2001:db8:1:2::$i"));
    }
    assert_same('blocked', $a->attempt('oma', 'geheim-123', '2001:db8:1:2:aaaa:bbbb:cccc:dddd'));
    assert_same('ok', $a->attempt('oma', 'geheim-123', '2001:db8:1:3::1'), 'een ander netwerk heeft er geen last van');
    // Een IPv4-adres in IPv6-schrijfwijze is hetzelfde adres.
    for ($i = 0; $i < 5; $i++) {
        $a->attempt('oma', 'fout', '9.9.9.9');
    }
    assert_same('blocked', $a->attempt('oma', 'fout', '::ffff:9.9.9.9'));
}

// IP-adressen van oude pogingen worden niet eeuwig bewaard, en het logboek groeit niet onbeperkt.
function test_security_login_records_are_cleaned_up()
{
    $d = tmp_dir();
    $rl = new Kennel\Auth\RateLimiter("$d/ratelimit.json");
    $rl->hit('1.1.1.1', 1000);
    $rl->hit('2.2.2.2', 5000);
    assert_same(['2.2.2.2'], array_keys(json_decode((string) file_get_contents("$d/ratelimit.json"), true)));

    [$a, , $d] = auth_fixture();
    mkdir("$d/state", 0770, true);
    file_put_contents("$d/state/auth.log", str_repeat("oud\n", 100000));
    $a->attempt('oma', 'fout', '1.2.3.4');
    assert_same(1, substr_count((string) file_get_contents("$d/state/auth.log"), "\n"), 'nieuw logboek');
    assert_true(is_file("$d/state/auth.log.1"), 'het vorige blijft één keer bewaard');
}

// Kan de teller niet worden bijgehouden, dan wordt er niemand ingelogd (en staat het wachtwoord niet in de foutmelding).
function test_security_login_refused_when_limiter_cannot_write()
{
    $d = tmp_dir();
    mkdir("$d/ratelimit.json");
    assert_throws(RuntimeException::class, fn() => @(new Kennel\Auth\RateLimiter("$d/ratelimit.json"))->hit('1.1.1.1'));
    $index = (string) file_get_contents(__DIR__ . '/../public/index.php');
    assert_true(str_contains($index, "ini_set('zend.exception_ignore_args', '1')"), 'geen wachtwoorden in foutmeldingen');
    assert_true(str_contains($index, "ini_set('display_errors', '0')"), 'geen technische meldingen op de site');
    assert_true(str_contains($index, "header_remove('X-Powered-By')"), 'PHP-versie niet tonen');
}

// Alle beheerpagina's (behalve inloggen) sturen iemand zonder inlog weg, ook /beheer/controle en de back-up.
function test_security_every_admin_route_needs_login()
{
    $app = admin_app();
    $_SESSION = [];
    $_POST = [];
    $r = new ReflectionProperty(Kennel\Http\Router::class, 'routes');
    $n = 0;
    foreach ($r->getValue($app->router()) as [$method, $regex]) {
        if (!str_contains($regex, '/beheer') || str_contains($regex, '/beheer/inloggen')) {
            continue;
        }
        $path = preg_replace(['/\(\?P<id>[^)]*\)/', '/\(\?P<[a-z]+>[^)]*\)/', '/^#\^|\$#$/'], ['0123456789abcdef', 'proef', ''], $regex);
        $res = $app->handle($method, $path);
        assert_true(($res->status === 303 && header_value($res, 'Location') === '/beheer/inloggen') || $res->status === 401, "$method $path gaf {$res->status}");
        $n++;
    }
    assert_true($n > 30, "alle beheerpagina's bekeken ($n)");
}

// De back-up wordt klaargezet in de eigen map van de website, niet in de gedeelde tijdelijke map van de hosting.
function test_security_backup_is_prepared_in_own_dir()
{
    $app = admin_app();
    admin_login();
    $app->site()->save(['home' => ['intro' => 'x']]);
    $r = $app->handle('GET', '/beheer/backup');
    assert_true(str_starts_with((string) $r->file, $app->filesDir() . '/state/'), (string) $r->file);
}

// Een back-upbestand heeft een naam die niet te raden is, voor als de map ooit toch via het web bereikbaar is.
function test_security_backup_file_name_cannot_be_guessed()
{
    $d = tmp_dir();
    mkdir("$d/content", 0775, true);
    file_put_contents("$d/content/site.json", '{}');
    $name = basename(Kennel\Backup::rotate($d));
    assert_same(1, preg_match('/^threeturnips-backup-\d{4}-\d\d-\d\d-\d{6}-[0-9a-f]{16}\.zip$/', $name), $name);
}

// De installatiepagina en Beheer › Controle zeggen alleen "veilig" als de webmap echt public/ is.
function test_security_webroot_check_is_honest()
{
    $root = realpath(__DIR__ . '/..');
    assert_same(true, Kennel\Install\Installer::webrootIsPublic($root, "$root/public"));
    assert_same(false, Kennel\Install\Installer::webrootIsPublic($root, $root));
    $app = admin_app();
    admin_login();
    $_SERVER['DOCUMENT_ROOT'] = $root;
    $b = $app->handle('GET', '/beheer/controle')->body;
    assert_true(str_contains($b, '✖ Webmap') && str_contains($b, 'public'), 'advies als de hele map in de webmap staat');
    $_SERVER['DOCUMENT_ROOT'] = "$root/public";
    assert_true(str_contains($app->handle('GET', '/beheer/controle')->body, '✔ Webmap'));
    unset($_SERVER['DOCUMENT_ROOT']);
}

// Kan de website niet in data/ schrijven, dan moet verwijderen (en terugzetten) met MySQL ook werken, zonder iets kwijt te raken.
function test_security_delete_keeps_dog_when_data_folder_is_not_writable()
{
    $blocker = tmp_dir() . '/geen-map';
    file_put_contents($blocker, 'x');
    $files = tmp_dir();
    $app = new Kennel\App(['data_dir' => "$blocker/data", 'fallback_files_dir' => $files, 'db' => ['dsn' => 'sqlite:' . tmp_dir() . '/t.sqlite'], 'base_url' => 'http://x', 'force_https' => false]);
    $app->store()->createTables();
    $app->store()->setAdmin('oma', password_hash('geheim-123', PASSWORD_DEFAULT));
    $_SESSION = [];
    admin_login($app);
    $slug = $app->dogs()->create(['call_name' => 'Pien', 'breed' => 'whippet', 'sex' => 'teef'])['slug'];
    admin_post($app, "/beheer/honden/$slug/verwijder", []);
    assert_same(null, $app->dogs()->find($slug));
    $items = $app->trash()->list();
    assert_same(1, count($items), 'staat in de prullenbak');
    admin_post($app, '/beheer/prullenbak/' . $items[0]['entry'] . '/terugzetten', []);
    assert_same('Pien', $app->dogs()->find($slug)['call_name']);
}

// Bezoekers en bots zonder inlog laten geen sessiebestanden achter die een maand blijven staan.
function test_security_anonymous_sessions_are_removed_after_a_day()
{
    [$a, , $d] = auth_fixture();
    mkdir("$d/state/sessions", 0770, true);
    $old = time() - 2 * 86400;
    foreach (['anoniem-oud' => ['csrf|s:1:"x";', $old], 'ingelogd-oud' => ['csrf|s:1:"x";auth|a:1:{s:2:"at";i:1;}', $old], 'anoniem-nieuw' => ['csrf|s:1:"x";', time()]] as $n => [$data, $t]) {
        file_put_contents("$d/state/sessions/sess_$n", $data);
        touch("$d/state/sessions/sess_$n", $t);
    }
    assert_same('ok', $a->attempt('oma', 'geheim-123', '1.2.3.4'));
    assert_same(['sess_anoniem-nieuw', 'sess_ingelogd-oud'], array_map('basename', glob("$d/state/sessions/*")));
}

// Beide foutpagina's: de tekening staat erin, een weg terug, en niets wat de Content-Security-Policy blokkeert.
function test_error_pages_have_drawing_and_way_back()
{
    $missing = admin_app()->handle('GET', '/bestaat-niet');
    assert_same(404, $missing->status);
    foreach ([$missing->body, HttpsRedirect::errorPage()] as $html) {
        assert_true(str_contains($html, 'class="oeps-art"') && str_contains($html, 'Naar de voorpagina'));
        assert_true(!str_contains($html, 'style=') && !str_contains($html, '<style'));
    }
}
