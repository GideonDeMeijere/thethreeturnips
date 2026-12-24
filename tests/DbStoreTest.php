<?php
declare(strict_types=1);

use Kennel\App;
use Kennel\Backup;
use Kennel\Install\Installer;
use Kennel\Store\DbStore;

/**
 * Database voor de tests: SQLite, of een echte MySQL/MariaDB als KENNEL_TEST_MYSQL_DSN is gezet
 * (bijv. "mysql:host=127.0.0.1;dbname=kennel_test", met KENNEL_TEST_MYSQL_USER en _PASS).
 * Elke test krijgt een eigen voorvoegsel, dus eigen tabellen.
 */
function db_test_settings(): array
{
    $prefix = 't' . bin2hex(random_bytes(4)) . '_';
    $dsn = getenv('KENNEL_TEST_MYSQL_DSN');
    if (is_string($dsn) && $dsn !== '') {
        return ['dsn' => $dsn, 'user' => (string) getenv('KENNEL_TEST_MYSQL_USER'), 'pass' => (string) getenv('KENNEL_TEST_MYSQL_PASS'), 'prefix' => $prefix];
    }
    return ['dsn' => 'sqlite:' . tmp_dir() . '/kennel.sqlite', 'prefix' => $prefix];
}

function db_store(): DbStore
{
    $s = new DbStore(db_test_settings(), tmp_dir());
    $s->createTables();
    return $s;
}

function db_app(): App
{
    $data = tmp_dir();
    $db = db_test_settings();
    $s = new DbStore($db, $data);
    $s->createTables();
    $s->setAdmin('oma', password_hash('geheim-wachtwoord', PASSWORD_BCRYPT));
    return new App(['data_dir' => $data, 'db' => $db, 'base_url' => 'https://www.thethreeturnips.nl', 'force_https' => false]);
}

function test_dbstore_roundtrip_list_delete()
{
    $s = db_store();
    assert_same(['x' => 1], $s->read('content/nope.json', ['x' => 1]));
    $s->write('content/dogs/saar.json', ['naam' => 'Saar', 'tekst' => 'Zoë ❤']);
    $s->write('content/dogs/bello.json', ['naam' => 'Bello']);
    $s->write('content/dogs/sub/x.json', ['niet' => 'direct']);
    $s->write('content/dogsextra/y.json', ['ander' => 'map']);
    assert_same(['naam' => 'Saar', 'tekst' => 'Zoë ❤'], $s->read('content/dogs/saar.json'));
    assert_same(['bello', 'saar'], $s->list('content/dogs'));
    $s->write('content/dogs/saar.json', ['naam' => 'Saar 2']);
    assert_same('Saar 2', $s->read('content/dogs/saar.json')['naam']);
    $s->delete('content/dogs/bello.json');
    assert_same(['saar'], $s->list('content/dogs'));
    assert_throws(InvalidArgumentException::class, fn() => $s->read('../x.json'));
    assert_throws(InvalidArgumentException::class, fn() => $s->write('/etc/x.json', []));
}

function test_dbstore_update_and_abort()
{
    $s = db_store();
    $s->update('content/n.json', fn($d) => ['n' => ($d['n'] ?? 0) + 1]);
    $s->update('content/n.json', fn($d) => ['n' => $d['n'] + 1]);
    assert_same(2, $s->read('content/n.json')['n']);
    assert_same(null, $s->update('content/n.json', fn($d) => null));
    assert_same(2, $s->read('content/n.json')['n']);
    assert_throws(RuntimeException::class, fn() => $s->update('content/n.json', fn() => throw new RuntimeException('stop')));
    assert_same(2, $s->read('content/n.json')['n'], 'fout: niets veranderd');
    $s->write('content/m.json', ['ok' => true]); // na een rollback werkt de verbinding gewoon
    assert_same(['ok' => true], $s->read('content/m.json'));
}

function test_dbstore_like_wildcards_in_folder_names_are_literal()
{
    $s = db_store();
    $s->write('content/a_b/x.json', ['x' => 1]);
    $s->write('content/aXb/y.json', ['y' => 1]);
    assert_same(['x'], $s->list('content/a_b'));
}

function test_dbstore_admin_account()
{
    $s = db_store();
    assert_same(null, $s->admin());
    $s->setAdmin('anita', 'hash1');
    $s->setAdmin('anita2', 'hash2');
    assert_same(['user' => 'anita2', 'hash' => 'hash2'], $s->admin(), 'één account');
}

function test_dbstore_import_and_detach_attach_files()
{
    $data = tmp_dir();
    $s = new DbStore(db_test_settings(), $data);
    $s->createTables();
    mkdir("$data/content/dogs", 0775, true);
    file_put_contents("$data/content/site.json", json_encode(['home' => ['intro' => 'Hoi']]));
    file_put_contents("$data/content/dogs/saar.json", json_encode(['call_name' => 'Saar']));
    assert_same(2, $s->importFiles());
    assert_true(!is_file("$data/content/dogs/saar.json"), 'bestand is overgenomen');
    assert_same('Saar', $s->read('content/dogs/saar.json')['call_name']);
    $s->detach('content/dogs/saar.json');
    assert_true(is_file("$data/content/dogs/saar.json"));
    assert_same([], $s->list('content/dogs'));
    $s->attach('content/dogs/saar.json');
    assert_same(['saar'], $s->list('content/dogs'));
    assert_true(!is_file("$data/content/dogs/saar.json"));
}

function test_dbstore_app_login_uses_database_account()
{
    $app = db_app();
    $a = $app->auth();
    assert_same('invalid', $a->attempt('oma', 'fout', '9.9.9.9'));
    assert_same('ok', $a->attempt('oma', 'geheim-wachtwoord', '9.9.9.9'));
}

function test_dbstore_app_content_trash_restore_and_backup()
{
    $app = db_app();
    admin_login($app);
    admin_post($app, '/beheer/honden/nieuw', dog_post());
    assert_same('Zoë', $app->dogs()->find('zoe')['call_name']);
    assert_true(!is_dir($app->dataDir() . '/content'), 'geen inhoudsbestanden: alles in de database');
    assert_same(200, $app->handle('GET', '/honden/zoe')->status);
    admin_post($app, '/beheer/honden/zoe/verwijder', []);
    assert_same(null, $app->dogs()->find('zoe'));
    $entry = $app->trash()->list()[0]['entry'];
    admin_post($app, "/beheer/prullenbak/$entry/terugzetten", []);
    assert_same('Zoë', $app->dogs()->find('zoe')['call_name'], 'terug uit de prullenbak');
    assert_true(!is_file($app->dataDir() . '/content/dogs/zoe.json'), 'weer in de database');
    $zip = tmp_dir() . '/b.zip';
    Backup::zip($app->dataDir(), $zip, false, $app->store());
    $z = new ZipArchive();
    $z->open($zip);
    assert_true($z->locateName('content/dogs/zoe.json') !== false, 'back-up bevat de hond uit de database');
    assert_same('Zoë', json_decode((string) $z->getFromName('content/dogs/zoe.json'), true)['call_name']);
    $z->close();
}

function test_install_with_mysql_puts_content_and_account_in_database()
{
    $base = tmp_dir();
    mkdir("$base/config");
    $db = db_test_settings();
    $i = new Installer(KENNEL_ROOT, "$base/config/config.php", "$base/data", $db['dsn']);
    $r = install_post($i, ['storage' => 'mysql', 'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => 'kennel',
        'db_user' => $db['user'] ?? 'kennel', 'db_pass' => $db['pass'] ?? 'db-geheim', 'db_prefix' => $db['prefix']]);
    assert_true(str_contains($r->body, 'staan in de MySQL-database'), $r->body);
    $config = require "$base/config/config.php";
    assert_true(!isset($config['admin_password_hash']), 'wachtwoord niet in config.php');
    assert_same($db['prefix'], $config['db']['prefix']);
    $app = new App($config);
    assert_true($app->store() instanceof DbStore);
    assert_true(count($app->dogs()->all()) > 0, 'huidige inhoud in de database');
    assert_same([], glob("$base/data/content/*/*.json") ?: [], 'geen inhoudsbestanden');
    assert_true(count(glob("$base/data/media/*/*") ?: []) > 0, 'foto\'s als bestanden');
    assert_same('ok', $app->auth()->attempt('anita', 'een-lang-wachtwoord', '7.7.7.7'));
}

function test_install_with_mysql_empty_site()
{
    $base = tmp_dir();
    mkdir("$base/config");
    $db = db_test_settings();
    $i = new Installer(KENNEL_ROOT, "$base/config/config.php", "$base/data", $db['dsn']);
    install_post($i, ['storage' => 'mysql', 'content' => 'leeg', 'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => 'kennel',
        'db_user' => $db['user'] ?? 'kennel', 'db_pass' => $db['pass'] ?? '', 'db_prefix' => $db['prefix']]);
    $app = new App(require "$base/config/config.php");
    assert_same([], $app->dogs()->all());
    assert_same('', $app->site()->get()['about']['text']);
    assert_same(200, $app->handle('GET', '/')->status);
}

function test_install_with_mysql_bad_connection_shows_plain_error()
{
    $base = tmp_dir();
    mkdir("$base/config");
    $i = new Installer(KENNEL_ROOT, "$base/config/config.php", "$base/data", 'sqlite:/bestaat/niet/x.sqlite');
    $r = install_post($i, ['storage' => 'mysql', 'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => 'kennel', 'db_user' => 'kennel', 'db_pass' => 'x', 'db_prefix' => 'kennel_']);
    assert_true(str_contains($r->body, 'Verbinding met de database lukt niet'));
    assert_true(!is_file("$base/config/config.php"));
    $r = install_post($i, ['storage' => 'mysql', 'db_host' => 'x;y', 'db_port' => '99999', 'db_name' => 'a b', 'db_user' => '', 'db_prefix' => 'X']);
    foreach (['databaseserver', 'poort', 'naam van de database', 'gebruikersnaam van de database', 'voorvoegsel'] as $w) {
        assert_true(str_contains($r->body, $w), $w);
    }
}

function test_dbstore_concurrent_updates()
{
    $d = tmp_dir();
    $db = db_test_settings();
    (new DbStore($db, $d))->createTables();
    $boot = realpath(__DIR__ . '/../src/bootstrap.php');
    $code = '<?php require ' . var_export($boot, true) . '; $s = new Kennel\Store\DbStore(' . var_export($db, true) . ', ' . var_export($d, true) . ');'
        . 'for ($i = 0; $i < 40; $i++) { $s->update("content/l.json", function ($x) use ($i) { $x["ids"][] = getmypid() . "-" . $i; return $x; }, ["ids" => []]); }';
    file_put_contents("$d/worker.php", $code);
    $procs = [];
    for ($p = 0; $p < 3; $p++) {
        $procs[] = proc_open([PHP_BINARY, "$d/worker.php"], [], $pipes);
    }
    foreach ($procs as $pr) {
        proc_close($pr);
    }
    $ids = (new DbStore($db, $d))->read('content/l.json')['ids'] ?? [];
    assert_same(120, count($ids), 'geen wijziging kwijt');
    assert_same(120, count(array_unique($ids)));
}

// seed/kennel-mysql.sql: de inhoud van de testsite als SQL, altijd gelijk aan seed/content.
function test_sql_export_of_test_site_content_is_current_and_complete()
{
    $docs = (new Kennel\Store\JsonStore(Kennel\Seed::dir()))->all();
    $sql = Kennel\Store\SqlExport::sql($docs, 'kennel_', '2026-12-23 00:00:00');
    assert_same($sql, (string) file_get_contents(Kennel\Seed::dir() . '/kennel-mysql.sql'), 'maak opnieuw: php bin/export-sql.php --seed > seed/kennel-mysql.sql');
    preg_match_all('/VALUES \(CONVERT\(0x([0-9a-f]+) USING utf8mb4\), CONVERT\(0x([0-9a-f]+) USING utf8mb4\)/', $sql, $m, PREG_SET_ORDER);
    assert_same(count($docs), count($m), 'elk document een regel');
    foreach ($m as [, $path, $data]) {
        assert_same($docs[hex2bin($path)], json_decode(hex2bin($data), true), hex2bin($path));
    }
    assert_true(!str_contains($sql, 'kennel_users` ('. 'username) VALUES') && !str_contains($sql, 'INSERT INTO `kennel_users`'), 'geen beheeraccount in de export');
    assert_throws(InvalidArgumentException::class, fn() => Kennel\Store\SqlExport::sql([], 'x`; DROP'));
}

// Alleen met een echte MySQL/MariaDB (KENNEL_TEST_MYSQL_DSN): het bestand importeren en de site ervan laten draaien.
function test_sql_export_imports_into_mysql()
{
    $db = db_test_settings();
    if (!str_starts_with($db['dsn'], 'mysql:')) {
        return;
    }
    $pdo = new PDO($db['dsn'], $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $docs = (new Kennel\Store\JsonStore(Kennel\Seed::dir()))->all();
    foreach (array_filter(explode(";\n", Kennel\Store\SqlExport::sql($docs, $db['prefix']))) as $stmt) {
        if (!str_starts_with(trim($stmt), '--')) {
            $pdo->exec($stmt);
        } else {
            $pdo->exec(preg_replace('/^(--[^\n]*\n)+/', '', $stmt) ?: 'DO 0');
        }
    }
    $app = new App(['data_dir' => tmp_dir(), 'db' => $db, 'base_url' => 'https://x.nl', 'force_https' => false]);
    $got = $app->store()->all();
    ksort($docs);
    ksort($got);
    assert_same($docs, $got);
    assert_same(200, $app->handle('GET', '/honden')->status);
}
