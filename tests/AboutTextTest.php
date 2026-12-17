<?php
declare(strict_types=1);

use Kennel\Content\SiteRepo;

// "Over ons": de echte kennelgeschiedenis (Anita de Boer eigenaar, Freek Nierop oprichter, overleden).
function test_about_new_site_starts_with_kennel_story()
{
    $app = public_app();
    $text = $app->site()->get()['about']['text'];
    assert_true(str_contains($text, 'Anita de Boer'), 'eigenaar');
    assert_true(str_contains($text, 'Freek Nierop, die helaas is overleden'), 'Freek overleden');
    assert_true(str_contains($text, '22 februari 1967'));
    $html = $app->handle('GET', '/over-ons')->body;
    assert_true(str_contains($html, '<strong>Hoe het begon</strong>'), 'tussenkopjes vet');
}

function test_about_old_placeholder_is_replaced_but_own_text_kept()
{
    $app = public_app();
    $app->site()->save(['about' => ['text' => "(voorbeeld) Wij zijn een klein, huiselijk kennel. Hier vertellen we wie we zijn en hoe we werken.\n\nWe zijn lid van de [NCDH](https://www.ncdh.nl/)."]]);
    assert_true(str_contains($app->site()->get()['about']['text'], 'Lambertschaag'), 'voorbeeld vervangen');
    $app->site()->save(['about' => ['text' => 'Eigen tekst van Anita.']]);
    assert_same('Eigen tekst van Anita.', $app->site()->get()['about']['text']);
    $app->site()->save(['about' => ['text' => '']]);
    assert_same('', $app->site()->get()['about']['text'], 'bewust leeggemaakt blijft leeg');
}

function test_about_demo_seed_uses_kennel_story()
{
    assert_same(SiteRepo::aboutText(), trim((string) file_get_contents(__DIR__ . '/../src/Content/over-ons.txt')));
}
