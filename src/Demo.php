<?php
declare(strict_types=1);

namespace Kennel;

use Kennel\Util\Dates;

/** Fills an empty data dir with clearly marked example content (for previews and tests). */
final class Demo
{
    public static function seed(App $app): void
    {
        $tmp = sys_get_temp_dir() . '/kt-demo-' . bin2hex(random_bytes(4)) . '.png';
        $photo = function (string $kind, string $slug, int $seed) use ($app, $tmp): string {
            self::image($tmp, $seed);
            return $app->media()->store($kind, $slug, $tmp);
        };
        $hero = $photo('site', 'site', 1);
        $app->site()->save([
            'home' => ['intro' => "(voorbeeld) Al ruim dertig jaar fokken wij met veel zorg en aandacht **dalmatiërs** en **whippets**. Vroeger fokten we ook bassets.\n\nOnze pups groeien op in de woonkamer, midden in het gezinsleven.", 'hero' => $hero],
            'about' => ['text' => "(voorbeeld) Wij zijn een klein, huiselijk kennel. Hier vertellen we wie we zijn en hoe we werken.\n\nWe zijn lid van de [NCDH](https://www.ncdh.nl/).", 'photos' => [$photo('site', 'site', 2), $photo('site', 'site', 3)]],
            'contact' => ['phone' => '06-12345678', 'email' => 'info@example.nl', 'place' => '(voorbeeld) Ergens in Nederland', 'puppy_text' => "(voorbeeld) Bel of mail ons gerust. We maken graag kennis voordat er een pup verhuist."],
        ]);
        $dogs = [
            ['call_name' => 'Zoë', 'registered_name' => 'Zoë Of The Three Turnips (voorbeeld)', 'breed' => 'dalmatier', 'sex' => 'teef', 'born' => '2021-03-14', 'color' => 'Zwart-wit',
                'health' => [['label' => 'Gehoor (BAER)', 'value' => 'Tweezijdig horend'], ['label' => 'HD', 'value' => 'A'], ['label' => 'ED', 'value' => 'Vrij']], 'text' => 'Lieve, vrolijke moederhond.'],
            ['call_name' => 'Max', 'registered_name' => 'Max (voorbeeld)', 'breed' => 'dalmatier', 'sex' => 'reu', 'born' => '2019-08-02', 'color' => 'Zwart-wit',
                'health' => [['label' => 'Gehoor (BAER)', 'value' => 'Tweezijdig horend'], ['label' => 'HD', 'value' => 'A']], 'text' => ''],
            ['call_name' => 'Flits', 'registered_name' => 'Flits Of The Three Turnips (voorbeeld)', 'breed' => 'whippet', 'sex' => 'reu', 'born' => '2022-05-20', 'color' => 'Fawn',
                'health' => [['label' => 'Ogen', 'value' => 'Vrij']], 'text' => 'Snel buiten, rustig binnen.'],
            ['call_name' => 'Saar', 'registered_name' => 'Saar (voorbeeld)', 'breed' => 'whippet', 'sex' => 'teef', 'born' => '2020-01-09', 'color' => 'Brindle', 'health' => [], 'text' => ''],
            ['call_name' => 'Bertus', 'registered_name' => 'Bertus (voorbeeld)', 'breed' => 'basset', 'sex' => 'reu', 'born' => '2008-02-02', 'color' => 'Driekleur', 'health' => [], 'text' => 'Onze laatste basset.', 'past' => true],
        ];
        foreach ($dogs as $i => $d) {
            $dog = $app->dogs()->create($d);
            $ids = [$photo('dogs', $dog['slug'], 10 + $i), $photo('dogs', $dog['slug'], 20 + $i), $photo('dogs', $dog['slug'], 30 + $i)];
            $dog['photos'] = $ids;
            $dog['profile_photo'] = $ids[0];
            $app->dogs()->save($dog);
        }
        $born = (new \DateTimeImmutable('today'))->modify('-11 days')->format('Y-m-d');
        $l = $app->litters()->create(['breed' => 'dalmatier', 'mother' => ['dog' => 'zoe', 'name' => 'Zoë'], 'father' => ['dog' => 'max', 'name' => 'Max'],
            'born' => $born, 'males' => 4, 'females' => 3, 'status' => 'geboren', 'text' => "(voorbeeld) Moeder en pups maken het prima! Elke dag zetten we nieuwe foto's online."]);
        for ($day = 0; $day < 7; $day++) {
            $date = (new \DateTimeImmutable($born))->modify("+$day days")->format('Y-m-d');
            for ($k = 0; $k < 6; $k++) {
                $app->litters()->addPhoto($l['slug'], $date, $photo('litters', $l['slug'], 100 + $day * 10 + $k));
            }
        }
        $old = $app->litters()->create(['name' => 'Basset-nest 2012 (voorbeeld)', 'breed' => 'basset', 'mother' => ['dog' => null, 'name' => 'Dora'], 'father' => ['dog' => 'bertus', 'name' => 'Bertus'],
            'born' => '2012-04-10', 'males' => 3, 'females' => 2, 'status' => 'geplaatst', 'text' => 'Ons laatste bassetnest.']);
        $app->litters()->addPhoto($old['slug'], '2012-05-01', $photo('litters', $old['slug'], 900));
        @unlink($tmp);
    }

    /** Abstract "photo": soft background with dalmatian-like spots. */
    private static function image(string $path, int $seed): void
    {
        mt_srand($seed);
        $w = 1200;
        $h = 800;
        $im = imagecreatetruecolor($w, $h);
        $palettes = [[[236, 232, 224], [40, 40, 40]], [[226, 214, 196], [90, 70, 50]], [[214, 226, 236], [30, 40, 60]], [[240, 236, 230], [200, 50, 58]]];
        [$bg, $fg] = $palettes[$seed % 4];
        for ($y = 0; $y < $h; $y += 4) {
            $f = $y / $h;
            $c = imagecolorallocate($im, (int) ($bg[0] - 25 * $f), (int) ($bg[1] - 25 * $f), (int) ($bg[2] - 25 * $f));
            imagefilledrectangle($im, 0, $y, $w, $y + 3, $c);
        }
        $spot = imagecolorallocatealpha($im, $fg[0], $fg[1], $fg[2], 30);
        for ($i = 0; $i < 38; $i++) {
            $r = mt_rand(14, 60);
            imagefilledellipse($im, mt_rand(0, $w), mt_rand(0, $h), $r, (int) ($r * 0.8), $spot);
        }
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 30, $h - 90, 360, $h - 30, $white);
        imagestring($im, 5, 50, $h - 68, 'Voorbeeldfoto #' . $seed, imagecolorallocate($im, 60, 60, 60));
        imagepng($im, $path);
    }
}
