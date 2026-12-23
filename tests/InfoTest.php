<?php
declare(strict_types=1);

// Rasinformatie, Gezondheid (HD, doofheid) en Herplaatsers onder Over ons.

function test_info_pages_show_the_texts_from_the_word_file()
{
    $app = public_app();
    $home = $app->handle('GET', '/')->body;
    foreach (['Rasinformatie'] as $m) {
        assert_true(str_contains($home, ">$m</a>"), "menu $m");
    }
    assert_true(!str_contains($home, 'href="/gezondheid"'), 'geen eigen menukop Gezondheid meer');
    foreach (['/rasinformatie/dalmatier', '/rasinformatie/whippet', '/rasinformatie/dalmatier/gezondheid', '/rasinformatie/whippet/gezondheid', '/over-ons/herplaatsers'] as $href) {
        assert_true(str_contains($home, 'href="' . $href . '"'), "submenu $href");
    }
    $hd = $app->handle('GET', '/rasinformatie/dalmatier/gezondheid/hd');
    assert_same(200, $hd->status);
    assert_true(str_contains($hd->body, '<h1>HD (heupdysplasie)</h1>'));
    assert_true(str_contains($hd->body, '<h3>Het beoordelingspanel</h3>'), 'tussenkoppen');
    assert_true(str_contains($hd->body, 'Norbergwaarde'));
    $doof = $app->handle('GET', '/rasinformatie/dalmatier/gezondheid/doofheid')->body;
    assert_true(str_contains($hd->body, '<a href="/rasinformatie">Rasinformatie</a> › <a href="/rasinformatie/dalmatier">Dalmatiër</a> › <a href="/rasinformatie/dalmatier/gezondheid">Gezondheid</a> › HD'), 'kruimelpad');
    assert_true(str_contains($doof, 'Cochleaire doofheid bij Dalmatische Honden'));
    assert_true(str_contains($doof, 'BAER'));
    $dal = $app->handle('GET', '/rasinformatie/dalmatier')->body;
    assert_true(str_contains($dal, 'Oost-Indisch doof'));
    assert_true(str_contains($dal, 'href="/rasinformatie/dalmatier/gezondheid/doofheid"'), 'link naar de doofheidspagina');
    // Whippet heeft nog geen tekst.
    assert_true(str_contains($app->handle('GET', '/rasinformatie/whippet')->body, 'Hier komt binnenkort meer informatie.'));
    // Overzichten met een kaart per pagina, samenvatting zonder tussenkop.
    $r = $app->handle('GET', '/rasinformatie')->body;
    assert_true(str_contains($r, '<h2>Dalmatiër</h2>') && str_contains($r, 'href="/rasinformatie/whippet"'));
    // Bij het ras: knoppen naar de gezondheidspagina's.
    assert_true(str_contains($dal, '>Rasinformatie</a>') && str_contains($dal, 'href="/rasinformatie/dalmatier/gezondheid"'));
    $gd = $app->handle('GET', '/rasinformatie/dalmatier/gezondheid')->body;
    assert_true(str_contains($gd, '<h1>Gezondheid van de dalmatiër</h1>') && str_contains($gd, '<h2>Doofheid</h2>') && str_contains($gd, 'href="/rasinformatie/dalmatier/gezondheid/hd"'));
    assert_true(!str_contains($gd, 'Wat is HD oftewel'), 'kop niet in samenvatting');
    assert_true(str_contains($app->handle('GET', '/rasinformatie/whippet/gezondheid')->body, 'Hier komt binnenkort meer informatie.'));
    // Oude adressen sturen door.
    foreach (['/gezondheid/hd' => '/rasinformatie/dalmatier/gezondheid/hd', '/rasinformatie/dalmatier/hd' => '/rasinformatie/dalmatier/gezondheid/hd', '/gezondheid/dalmatier/doofheid' => '/rasinformatie/dalmatier/gezondheid/doofheid', '/gezondheid' => '/rasinformatie'] as $from => $to) {
        $old = $app->handle('GET', $from);
        assert_same(301, $old->status);
        assert_same($to, header_value($old, 'Location'));
    }
    assert_same(200, $app->handle('GET', '/rasinformatie')->status);
    assert_same(404, $app->handle('GET', '/rasinformatie/iets')->status);
}

function test_info_texts_are_editable_and_can_be_emptied()
{
    $app = admin_app();
    admin_login();
    // Teksten is een keuzelijst; elke tekst heeft een eigen pagina.
    $page = $app->handle('GET', '/beheer/teksten')->body;
    foreach (['home', 'over-ons', 'contact', 'dalmatier', 'hd', 'doofheid', 'whippet', 'gezondheid-whippet'] as $part) {
        assert_true(str_contains($page, 'href="/beheer/teksten/' . $part . '"'), "keuze $part");
        assert_same(200, $app->handle('GET', "/beheer/teksten/$part")->status);
    }
    assert_true(str_contains($page, 'Dalmatiër › Gezondheid › HD (heupdysplasie)') && str_contains($page, 'href="/beheer/herplaatsers"'));
    $hd = $app->handle('GET', '/beheer/teksten/hd')->body;
    assert_true(str_contains($hd, 'name="info_hd"') && !str_contains($hd, 'name="intro"') && str_contains($hd, 'href="/rasinformatie/dalmatier/gezondheid/hd"'));
    // Opslaan van één onderdeel laat de rest staan en gaat terug naar dat onderdeel.
    $r = admin_post($app, '/beheer/teksten', ['terug' => 'doofheid', 'info_doofheid' => 'Alleen doofheid']);
    assert_same('/beheer/teksten/doofheid', header_value($r, 'Location'));
    assert_true(str_contains($app->site()->get()['about']['text'], 'Freek'), 'Over ons niet leeggemaakt');
    admin_post($app, '/beheer/teksten', ['terug' => 'doofheid', 'info_doofheid' => \Kennel\Content\SiteRepo::textFile('gezondheid-doofheid')]);
    admin_post($app, '/beheer/teksten', ['intro' => 'Hoi', 'about' => 'Wij', 'info_whippet' => "## Karakter\nSnel en lief.", 'info_hd' => '']);
    admin_post($app, '/beheer/herplaatsers/tekst', ['rehome_text' => 'Zoekt een thuis']);
    assert_true(str_contains($app->handle('GET', '/beheer/herplaatsers')->body, 'Zoekt een thuis</textarea>'));
    assert_same(400, admin_post($app, '/beheer/herplaatsers/tekst', ['rehome_text' => 'x'], false)->status, 'zonder csrf');
    $site = $app->site()->get();
    assert_same("## Karakter\nSnel en lief.", $site['info']['whippet']);
    assert_same('', $site['info']['hd'], 'bewust leeg blijft leeg');
    assert_true(str_contains($site['info']['doofheid'], 'Cochleaire'), 'niet meegestuurd: begintekst blijft');
    assert_true(str_contains($app->handle('GET', '/rasinformatie/whippet')->body, 'Snel en lief.'));
    assert_true(str_contains($app->handle('GET', '/over-ons/herplaatsers')->body, 'Zoekt een thuis'));
}

function test_saving_one_part_keeps_default_texts()
{
    $app = public_app();
    $app->site()->save(['home' => ['hero' => null]]);
    $raw = $app->store()->read('content/site.json');
    assert_true(str_contains($raw['info']['hd'], 'heupdysplasie'), 'begintekst opgeslagen, niet leeg');
    assert_true(str_contains($raw['about']['text'], 'Freek'), 'over ons blijft');
}

function test_rehome_dogs_work_like_dogs_under_about_us()
{
    $app = admin_app();
    admin_login();
    assert_true(str_contains($app->handle('GET', '/beheer')->body, 'href="/beheer/herplaatsers"'));
    assert_true(str_contains($app->handle('GET', '/beheer/herplaatsers')->body, 'Er zoekt nu geen hond een nieuw thuis.'));
    $_GET = ['soort' => 'herplaatser'];
    $form = $app->handle('GET', '/beheer/honden/nieuw');
    $_GET = [];
    assert_true(str_contains($form->body, 'name="rehome" value="1"') && str_contains($form->body, 'name="sex" value="reu"'));
    assert_true(!str_contains($form->body, 'class="suffix"'), 'geen kennelnaam achter de stamboomnaam');
    // Reu of teef moet gekozen worden.
    $r = admin_post($app, '/beheer/honden/nieuw', dog_post(['call_name' => 'Boris', 'registered_name' => 'Boris van de Polder', 'sex' => '', 'rehome' => '1']));
    assert_same(422, $r->status);
    $r = admin_post($app, '/beheer/honden/nieuw', dog_post(['call_name' => 'Boris', 'registered_name' => 'Boris van de Polder', 'sex' => 'reu', 'rehome' => '1']));
    assert_same('/beheer/honden/boris', header_value($r, 'Location'));
    $boris = $app->dogs()->find('boris');
    assert_true($boris['rehome']);
    assert_same('reu', $boris['sex']);
    assert_same('Boris van de Polder', $boris['registered_name']);
    admin_post($app, '/beheer/honden/nieuw', dog_post(['call_name' => 'Saar']));
    // Gescheiden lijsten.
    assert_same(['saar'], array_column($app->dogs()->all(), 'slug'));
    assert_same(['boris'], array_column($app->dogs()->rehomes(), 'slug'));
    $edit = $app->handle('GET', '/beheer/honden/boris')->body;
    assert_true(!str_contains($edit, 'id="nesten"'), 'geen nesten bij een herplaatser');
    assert_true(str_contains($edit, 'href="/over-ons/herplaatsers/boris"'));
    assert_true(str_contains($app->handle('GET', '/beheer/herplaatsers')->body, 'Boris'));
    assert_true(!str_contains($app->handle('GET', '/beheer/honden')->body, 'Boris'));
    assert_true(!str_contains($app->handle('GET', '/beheer/nesten/nieuw')->body, 'Boris'), 'geen moeder van een nest');
    // Website.
    assert_true(!str_contains($app->handle('GET', '/honden')->body, 'Boris'));
    $list = $app->handle('GET', '/over-ons/herplaatsers')->body;
    assert_true(str_contains($list, 'href="/over-ons/herplaatsers/boris"') && str_contains($list, 'Zoekt een nieuw thuis'));
    $page = $app->handle('GET', '/over-ons/herplaatsers/boris');
    assert_same(200, $page->status);
    assert_true(str_contains($page->body, 'Boris van de Polder') && str_contains($page->body, 'Interesse in Boris?'));
    assert_true(!str_contains($page->body, 'Nesten van Boris'));
    assert_same(301, $app->handle('GET', '/honden/boris')->status);
    assert_same('/over-ons/herplaatsers/boris', header_value($app->handle('GET', '/honden/boris'), 'Location'));
    assert_same(301, $app->handle('GET', '/over-ons/herplaatsers/saar')->status);
    // Nieuw thuis gevonden; blijft herplaatser bij aanpassen.
    admin_post($app, '/beheer/honden/boris', dog_post(['call_name' => 'Boris', 'sex' => 'reu', 'past' => '1', 'rehome' => '1']));
    $boris = $app->dogs()->find('boris');
    assert_true($boris['rehome'] && $boris['past']);
    assert_true(str_contains($app->handle('GET', '/over-ons/herplaatsers')->body, 'Nieuw thuis gevonden'));
    // Een eigen hond wordt niet stiekem herplaatser.
    admin_post($app, '/beheer/honden/saar', dog_post(['call_name' => 'Saar', 'rehome' => '1', 'sex' => 'reu']));
    $saar = $app->dogs()->find('saar');
    assert_true(!$saar['rehome']);
    assert_same('teef', $saar['sex']);
    // Verwijderen gaat terug naar de herplaatsers.
    $r = admin_post($app, '/beheer/honden/boris/verwijder', []);
    assert_same('/beheer/herplaatsers', header_value($r, 'Location'));
}

function test_empty_install_has_empty_info_pages()
{
    $app = public_app();
    $app->store()->write('content/site.json', ['info' => ['dalmatier' => '', 'whippet' => '', 'hd' => '', 'doofheid' => '', 'gezondheid_whippet' => ''], 'rehome' => ['text' => '']]);
    assert_true(str_contains($app->handle('GET', '/rasinformatie/dalmatier/gezondheid/hd')->body, 'Hier komt binnenkort meer informatie'));
}

function test_contact_address_has_street_postcode_and_place_on_separate_lines()
{
    $app = admin_app();
    admin_login();
    $form = $app->handle('GET', '/beheer/teksten/contact')->body;
    assert_true(str_contains($form, 'name="street"') && str_contains($form, 'name="postcode"') && str_contains($form, 'name="place"'));
    admin_post($app, '/beheer/teksten', ['terug' => 'contact', 'phone' => '06-1', 'email' => '', 'street' => ' Dorpsweg 12 ', 'postcode' => '1234ab', 'place' => 'Lambertschaag', 'puppy_text' => 'Bel']);
    $c = $app->site()->get()['contact'];
    assert_same(['Dorpsweg 12', '1234 AB', 'Lambertschaag'], [$c['street'], $c['postcode'], $c['place']]);
    assert_true(str_contains($app->site()->get()['about']['text'], 'Freek'), 'andere teksten blijven');
    $page = $app->handle('GET', '/contact')->body;
    assert_true(str_contains($page, '<span class="lbl">Adres</span>Dorpsweg 12<br>1234 AB Lambertschaag'));
    assert_true(str_contains($page, 'Dorpsweg 12<br>1234 AB Lambertschaag'), 'ook in de voet');
    // Alleen een plaats: zoals vroeger.
    admin_post($app, '/beheer/teksten', ['terug' => 'contact', 'street' => '', 'postcode' => '', 'place' => 'Hoorn']);
    assert_true(str_contains($app->handle('GET', '/contact')->body, '<span class="lbl">Plaats</span>Hoorn'));
    assert_same('B-1000', \Kennel\Content\SiteRepo::postcode(' B-1000 '));
}

function test_new_dog_rehome_and_litter_start_with_hd_a_and_baer_hearing()
{
    $app = admin_app();
    admin_login();
    $_GET = ['soort' => 'herplaatser'];
    $rehome = $app->handle('GET', '/beheer/honden/nieuw')->body;
    $_GET = [];
    foreach (['health' => $app->handle('GET', '/beheer/honden/nieuw')->body, 'health ' => $rehome, 'father_health' => $app->handle('GET', '/beheer/nesten/nieuw')->body] as $prefix => $page) {
        $prefix = trim($prefix);
        assert_same(2, substr_count($page, 'name="' . $prefix . '_label[]" value="') - 1, "$prefix: twee regels (plus de lege voor + Regel toevoegen)");
        assert_true(str_contains($page, 'name="' . $prefix . '_label[]" value="HD" aria-label="Onderzoek" placeholder="Bijv. ED"><input name="' . $prefix . '_value[]" value="A"'));
        assert_true(str_contains($page, 'value="Gehoor (BAER)" aria-label="Onderzoek" placeholder="Bijv. ED"><input name="' . $prefix . '_value[]" value="Tweezijdig horend"'));
        assert_true(!str_contains($page, 'value="ED"') && !str_contains($page, 'value="DNA"'), 'de rest is weg');
        assert_true(str_contains($page, '+ Regel toevoegen') && str_contains($page, '/assets/js/health-rows.js'));
    }
    // Een bestaand nest zonder gegevens van de vader krijgt geen uitslagen ingevuld.
    $l = $app->litters()->create(['breed' => 'dalmatier', 'status' => 'geboren', 'born' => '2026-01-01']);
    assert_true(!str_contains($app->handle('GET', '/beheer/nesten/' . $l['slug'])->body, 'value="Tweezijdig horend"'));
}

function test_kennel_name_is_spelled_of_the_three_turnips_everywhere()
{
    $app = public_app();
    // Eerder opgeslagen teksten met de oude schrijfwijze.
    $app->store()->write('content/site.json', ['about' => ['text' => 'Bud of the Three Turnip\'s en Lady Sharon Of the Three Turnip’s', 'photos' => []]]);
    $app->dogs()->create(['call_name' => 'Saar', 'registered_name' => 'Saar of the Three Turnip\'s', 'breed' => 'dalmatier', 'sex' => 'teef', 'text' => 'Dochter van Bud of the Three Turnip\'s']);
    $about = $app->handle('GET', '/over-ons')->body;
    assert_true(str_contains($about, 'Bud Of The Three Turnip&#039;s') && str_contains($about, 'Sharon Of The Three Turnip’s'));
    $saar = $app->dogs()->find('saar');
    assert_same('Saar Of The Three Turnip\'s', $saar['registered_name']);
    assert_same('Dochter van Bud Of The Three Turnip\'s', $saar['text']);
    foreach (['/', '/honden/saar', '/over-ons', '/contact', '/rasinformatie/dalmatier'] as $u) {
        $b = $app->handle('GET', $u)->body;
        assert_true(!preg_match("/of the Three Turnip/i", str_replace('Of The Three Turnip', '', $b)), "oude schrijfwijze op $u");
    }
    assert_same('thethreeturnips.nl', \Kennel\Content\DogRepo::spellKennel('thethreeturnips.nl'));
}

function test_member_of_the_dutch_whippet_club_and_breeds_whippets_there()
{
    $app = public_app();
    $home = $app->handle('GET', '/')->body;
    assert_true(str_contains($home, 'href="https://nederlandsewhippetclub.nl/"') && str_contains($home, 'Nederlandse Whippet Club'), 'in de voet');
    assert_true(str_contains($home, 'href="https://www.ncdh.nl/"'));
    assert_true(str_contains($app->handle('GET', '/over-ons')->body, 'van de <a href="https://nederlandsewhippetclub.nl/"'));
    assert_true(str_contains($app->handle('GET', '/contact')->body, 'onze whippets via de <a href="https://nederlandsewhippetclub.nl/"'));
    // Al opgeslagen teksten met de oude zin krijgen de nieuwe; eigen teksten blijven staan.
    $app->site()->save(['contact' => ['puppy_text' => "Hallo.\n\nWij fokken via de Nederlandse Club voor Dalmatische Honden ([NCDH](https://www.ncdh.nl/)) en houden ons aan de reglementen en richtlijnen rondom fokkerij, gezondheid en nestinventarisatie. Meer."]]);
    assert_true(str_contains($app->site()->get()['contact']['puppy_text'], "Hallo.\n\nOnze dalmatiërs fokken wij via"));
    $app->site()->save(['contact' => ['puppy_text' => 'Eigen tekst over de NCDH.']]);
    assert_same('Eigen tekst over de NCDH.', $app->site()->get()['contact']['puppy_text']);
}

function test_photo_upload_as_text_needs_no_server_tmp_dir()
{
    $app = admin_app();
    admin_login();
    $dog = $app->dogs()->create(['call_name' => 'Pien', 'breed' => 'whippet', 'sex' => 'teef']);
    $img = imagecreatetruecolor(800, 600);
    imagefill($img, 0, 0, imagecolorallocate($img, 200, 120, 40));
    ob_start(); imagejpeg($img, null, 85); $jpg = ob_get_clean();
    $_FILES = [];
    $r = admin_post($app, '/beheer/honden/' . $dog['slug'] . '/foto', ['ajax' => '1', 'photo_data' => base64_encode($jpg), 'photo_name' => 'pien.jpg']);
    assert_true(str_contains($r->body, '"ok":true'), $r->status . ' ' . $r->body);
    assert_same(1, count($app->dogs()->find($dog['slug'])['photos']));
    assert_same([], glob($app->dataDir() . '/tmp/up-*') ?: [], 'tijdelijk bestand opgeruimd');
    // Geen foto maar onzin: nette foutmelding, niets opgeslagen.
    $r = admin_post($app, '/beheer/honden/' . $dog['slug'] . '/foto', ['ajax' => '1', 'photo_data' => base64_encode('geen foto'), 'photo_name' => 'x.jpg']);
    assert_true(str_contains($r->body, '"ok":false') || $r->status >= 400);
    assert_same(1, count($app->dogs()->find($dog['slug'])['photos']));
}

function test_photos_go_to_uploads_folder_when_data_folder_is_not_writable()
{
    // Zoals op de Plesk-hosting: de datamap bestaat niet en kan niet gemaakt worden.
    $blocker = tmp_dir() . '/geen-map';
    file_put_contents($blocker, 'x');
    $fallback = tmp_dir();
    $app = new \Kennel\App(['data_dir' => "$blocker/data", 'fallback_files_dir' => $fallback, 'admin_user' => '', 'admin_password_hash' => '', 'base_url' => 'http://x', 'force_https' => false]);
    assert_same($fallback, $app->filesDir());
    $img = imagecreatetruecolor(300, 200);
    ob_start(); imagejpeg($img); $jpg = ob_get_clean();
    $id = $app->media()->storeBytes('dogs', 'pien', $jpg);
    assert_true(is_file("$fallback/media/dogs/pien/$id-l.jpg") && is_file("$fallback/media/dogs/pien/$id-s.jpg"));
    // Een schrijfbare datamap blijft gewoon de plek voor foto's.
    $d = tmp_dir();
    assert_same($d, (new \Kennel\App(['data_dir' => $d, 'fallback_files_dir' => $fallback] + $app->config))->filesDir());
}

function test_uploads_folder_ships_with_git_and_is_closed_to_visitors()
{
    $root = __DIR__ . '/..';
    assert_true(str_contains((string) file_get_contents("$root/uploads/.htaccess"), 'Require all denied'));
    assert_true(str_contains((string) file_get_contents("$root/uploads/.gitignore"), "*\n!.gitignore\n!.htaccess"));
}

function test_admin_check_page_shows_whether_photos_can_be_stored()
{
    $app = admin_app();
    admin_login();
    $b = $app->handle('GET', '/beheer/controle')->body;
    assert_true(str_contains($b, 'Controle van de hosting') && str_contains($b, '✔ Proeffoto opslaan'), $b);
    assert_same([], glob($app->filesDir() . '/media/site/proef/*') ?: []);
    assert_true(str_contains($app->handle('GET', '/beheer')->body, 'href="/beheer/controle"'));
}
