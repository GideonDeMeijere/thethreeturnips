<?php
declare(strict_types=1);

use Kennel\App;
use Kennel\Seed;

// De standaardinhoud (map seed/): de inhoud van de testsite, vastgelegd als beginpunt.
function test_seed_folder_is_complete()
{
    $dir = Seed::dir();
    $site = json_decode((string) file_get_contents("$dir/content/site.json"), true);
    assert_true(is_array($site), 'site.json leesbaar');
    assert_true(!is_dir("$dir/trash"), 'geen prullenbak');
    assert_true(!str_contains((string) json_encode($site), '(voorbeeld) Wij zijn een klein'), 'echte Over ons-tekst');
    $json = '';
    foreach (glob("$dir/content/*/*.json") as $f) {
        assert_true(is_array(json_decode((string) file_get_contents($f), true)), basename($f));
        $json .= file_get_contents($f);
    }
    $json .= json_encode($site);
    preg_match_all('/"([0-9a-f]{16})"/', $json, $m);
    foreach (array_unique($m[1]) as $id) {
        assert_true(count(glob("$dir/media/*/*/$id-l.jpg")) === 1, "foto $id aanwezig");
    }
    assert_true(is_file("$dir/.htaccess"), 'niet via het web bereikbaar');
}

function test_seed_install_fills_empty_data_dir_only()
{
    $d = tmp_dir();
    $n = Seed::install($d);
    assert_true($n > 50, 'bestanden gekopieerd');
    $app = new App(['data_dir' => $d, 'admin_user' => '', 'admin_password_hash' => '', 'base_url' => '', 'force_https' => false]);
    assert_true(count($app->dogs()->all()) >= 7, 'honden');
    assert_true(str_contains($app->handle('GET', '/over-ons')->body, 'Anita de Boer'));
    assert_same(0, Seed::install($d), 'niet over bestaande inhoud heen');
}
