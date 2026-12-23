<?php
declare(strict_types=1);

use Kennel\App;
use Kennel\Install\Installer;

/** @return array{0:Installer,1:string,2:string} installer, config file, data dir */
function installer(): array
{
    $base = tmp_dir();
    mkdir("$base/config");
    $cfg = "$base/config/config.php";
    $data = "$base/data";
    return [new Installer(KENNEL_ROOT, $cfg, $data), $cfg, $data];
}

function install_post(Installer $i, array $over = [], string $ip = '1.2.3.4'): \Kennel\Http\Response
{
    $post = $over + ['code' => $i->code(), 'user' => 'anita', 'pass' => 'een-lang-wachtwoord', 'pass2' => 'een-lang-wachtwoord',
        'base_url' => 'https://www.thethreeturnips.nl', 'force_https' => '1', 'content' => 'huidig', 'storage' => 'bestanden'];
    return $i->handle('POST', '/installeren', $post, ['REMOTE_ADDR' => $ip, 'HTTP_HOST' => 'www.thethreeturnips.nl', 'HTTPS' => 'on']);
}

function test_install_sends_every_page_to_the_installer_until_installed()
{
    [$i] = installer();
    $r = $i->handle('GET', '/', [], []);
    assert_same(302, $r->status);
    assert_true(in_array('Location: /installeren', $r->headers, true));
    assert_same(503, $i->handle('POST', '/beheer/inloggen', [], [])->status, 'geen formulieren van de site');
}

function test_install_code_only_on_the_server()
{
    [$i, , $data] = installer();
    $r = $i->handle('GET', '/installeren', [], ['HTTP_HOST' => 'example.nl']);
    assert_same(200, $r->status);
    $code = $i->code();
    assert_true((bool) preg_match('/^[A-Z2-9]{20}$/', $code), 'lange code');
    assert_true(!str_contains($r->body, substr($code, 0, 5)), 'code staat niet op de pagina');
    assert_true(str_contains($r->body, Installer::CODE_FILE), 'pagina zegt waar de code staat');
    assert_true(is_file("$data/.htaccess"), 'datamap afgeschermd');
    assert_true(in_array('Cache-Control: no-store', $r->headers, true));
    assert_same($code, Installer::normalizeCode(strtolower(implode('-', str_split($code, 5)))), 'streepjes en kleine letters mogen');
}

function test_install_wrong_code_changes_nothing_and_is_rate_limited()
{
    [$i, $cfg] = installer();
    $r = install_post($i, ['code' => 'AAAAA-AAAAA-AAAAA-AAAAA']);
    assert_true(str_contains($r->body, 'De installatiecode klopt niet'));
    assert_true(!is_file($cfg));
    for ($n = 0; $n < 9; $n++) {
        install_post($i, ['code' => 'fout']);
    }
    $r = install_post($i); // goede code, maar te veel pogingen
    assert_true(str_contains($r->body, 'Te veel pogingen'));
    assert_true(!is_file($cfg));
    install_post($i, [], '5.6.7.8');
    assert_true(is_file($cfg), 'ander IP-adres kan wel');
}

function test_install_validates_account_and_address()
{
    [$i, $cfg] = installer();
    assert_true(str_contains(install_post($i, ['pass' => 'kort', 'pass2' => 'kort'])->body, 'minstens 12 tekens'));
    assert_true(str_contains(install_post($i, ['pass2' => 'iets-anders-lang'])->body, 'niet gelijk'));
    assert_true(str_contains(install_post($i, ['user' => 'a b'])->body, 'gebruikersnaam'));
    assert_true(str_contains(install_post($i, ['base_url' => 'https://x.nl/pad'])->body, 'webadres'));
    assert_true(str_contains(install_post($i, ['base_url' => 'http://x.nl'])->body, 'https://'));
    assert_true(!is_file($cfg));
}

function test_install_with_current_content_then_installer_is_gone()
{
    [$i, $cfg, $data] = installer();
    $r = install_post($i);
    assert_true(str_contains($r->body, 'De website is geïnstalleerd'), $r->body);
    $config = require $cfg;
    assert_same(realpath($data), realpath($config['data_dir']));
    assert_same('anita', $config['admin_user']);
    assert_true(password_verify('een-lang-wachtwoord', $config['admin_password_hash']));
    assert_same('https://www.thethreeturnips.nl', $config['base_url']);
    assert_same(true, $config['force_https']);
    assert_true(!is_file("$data/" . Installer::CODE_FILE), 'code weggegooid');
    assert_same(404, $i->handle('GET', '/installeren', [], [])->status, 'installatiepagina is weg');
    assert_same(404, install_post(new Installer(KENNEL_ROOT, $cfg, $data))->status);
    $app = new App($config);
    assert_true(count($app->dogs()->all()) > 0, 'honden van de testsite');
    assert_same(200, $app->handle('GET', '/')->status);
}

function test_install_completely_empty_site()
{
    [$i, $cfg, $data] = installer();
    install_post($i, ['content' => 'leeg']);
    $app = new App(require $cfg);
    assert_same([], $app->dogs()->all());
    assert_same([], $app->litters()->all());
    assert_same([], glob("$data/media/*/*") ?: []);
    $site = $app->site()->get();
    assert_same('', $site['about']['text'], 'geen verhaal');
    assert_same('', $site['contact']['puppy_text']);
    assert_same('', $site['contact']['email']);
    foreach (['/', '/honden', '/nesten', '/over-ons', '/contact'] as $p) {
        $r = $app->handle('GET', $p);
        assert_same(200, $r->status, $p);
        assert_true(!str_contains($r->body, 'Lambertschaag'), "geen oude inhoud op $p");
    }
}

function test_install_keeps_existing_content()
{
    [$i, $cfg, $data] = installer();
    $old = new App(['data_dir' => $data, 'admin_user' => '', 'admin_password_hash' => '', 'base_url' => 'https://x.nl', 'force_https' => false]);
    $old->dogs()->create(['call_name' => 'Saar', 'breed' => 'whippet', 'sex' => 'teef']);
    $r = install_post($i, ['content' => 'leeg']);
    assert_true(str_contains($r->body, 'al op de hosting stond'));
    $app = new App(require $cfg);
    assert_same(['Saar'], array_map(fn($d) => $d['call_name'], $app->dogs()->all()));
}

function test_install_shows_config_when_folder_not_writable()
{
    $base = tmp_dir();
    $cfg = "$base/geen-map/config.php"; // map bestaat niet: niet schrijfbaar
    $i = new Installer(KENNEL_ROOT, $cfg, "$base/data");
    $r = install_post($i);
    assert_true(str_contains($r->body, 'Nog één stap'));
    assert_true(str_contains($r->body, 'admin_password_hash'));
    assert_true(!str_contains($r->body, 'een-lang-wachtwoord'), 'geen wachtwoord in de tekst');
    assert_true(is_file("$base/data/" . Installer::CODE_FILE), 'code blijft tot de site is ingesteld');
}

function test_install_front_controller_uses_installer_when_not_installed()
{
    $index = (string) file_get_contents(KENNEL_ROOT . '/public/index.php');
    $a = strpos($index, 'if (!kennel_is_installed())');
    assert_true($a !== false && $a < strpos($index, '$config = kennel_config();'), 'installer vóór het laden van de configuratie');
    assert_true(str_contains(file_get_contents(KENNEL_ROOT . '/.gitignore'), '/config/config.php'), 'configuratie nooit in Git');
}
