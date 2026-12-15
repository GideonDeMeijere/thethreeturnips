<?php
declare(strict_types=1);

use Kennel\Backup;

function test_backup_zip_contents()
{
    $app = admin_app();
    $app->site()->save(['home' => ['intro' => 'x']]);
    $id = $app->media()->store('site', 'site', make_png(200, 100));
    mkdir($app->dataDir() . '/state', 0775, true);
    file_put_contents($app->dataDir() . '/state/ratelimit.json', '{}');
    $zip = tmp_dir() . '/b.zip';
    Backup::zip($app->dataDir(), $zip);
    $z = new ZipArchive();
    assert_same(true, $z->open($zip));
    $names = [];
    for ($i = 0; $i < $z->numFiles; $i++) {
        $names[] = $z->getNameIndex($i);
    }
    assert_true(in_array('content/site.json', $names, true), implode(',', $names));
    assert_true(in_array("media/site/site/$id-l.jpg", $names, true));
    assert_true(!in_array('state/ratelimit.json', $names, true));
    assert_same([], array_values(array_filter($names, fn($n) => str_ends_with($n, '.lock'))));
    $t = tmp_dir() . '/t.zip';
    Backup::zip($app->dataDir(), $t, true);
    $z2 = new ZipArchive();
    $z2->open($t);
    assert_same(false, $z2->locateName("media/site/site/$id-l.jpg"));
    assert_true($z2->locateName('content/site.json') !== false);
}

function test_backup_route()
{
    $app = admin_app();
    admin_login();
    $app->site()->save(['home' => ['intro' => 'x']]);
    $r = $app->handle('GET', '/beheer/backup');
    assert_same(200, $r->status);
    assert_same('application/zip', header_value($r, 'Content-Type'));
    assert_true(str_contains((string) header_value($r, 'Content-Disposition'), 'threeturnips-backup-' . date('Y-m-d') . '.zip'));
    assert_true(is_file((string) $r->file));
}

function test_backup_rotation()
{
    $d = tmp_dir();
    mkdir("$d/content", 0775, true);
    file_put_contents("$d/content/site.json", '{}');
    for ($i = 0; $i < 10; $i++) {
        Backup::rotate($d, 8, "backup-test-$i");
    }
    assert_same(8, count(glob("$d/backups/*.zip")));
}
