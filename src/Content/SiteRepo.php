<?php
declare(strict_types=1);

namespace Kennel\Content;

use Kennel\Store\Store;

final class SiteRepo
{
    private const FILE = 'content/site.json';
    public const DEFAULTS = [
        'home' => ['intro' => '', 'hero' => null],
        'about' => ['text' => '', 'photos' => []],
        'contact' => ['phone' => '', 'email' => '', 'street' => '', 'postcode' => '', 'place' => '', 'puppy_text' => ''],
        // Rasinformatie, met de gezondheid per ras: één tekst per pagina (zie InfoPages).
        'info' => ['dalmatier' => '', 'whippet' => '', 'hd' => '', 'doofheid' => '', 'gezondheid_whippet' => ''],
        'rehome' => ['text' => ''],
    ];

    public function __construct(private Store $store)
    {
    }

    /** Begin van de oude voorbeeldtekst; die wordt vervangen door het echte verhaal van de kennel. */
    private const OLD_PLACEHOLDER = '(voorbeeld) Wij zijn een klein, huiselijk kennel.';
    private const OLD_PUPPY_PLACEHOLDER = '(voorbeeld) Bel of mail ons gerust.';
    public const PLACE = 'Lambertschaag (Noord-Holland)';

    /** Zinnen uit eerdere beginteksten die nu ook de Nederlandse Whippet Club noemen; alleen als de zin nog precies zo in de tekst staat. */
    private const UPDATED_SENTENCES = [
        'Wij fokken via de Nederlandse Club voor Dalmatische Honden ([NCDH](https://www.ncdh.nl/)) en houden ons aan de reglementen en richtlijnen rondom fokkerij, gezondheid en nestinventarisatie.' => 'Onze dalmatiërs fokken wij via de Nederlandse Club voor Dalmatische Honden ([NCDH](https://www.ncdh.nl/)) en onze whippets via de [Nederlandse Whippet Club](https://nederlandsewhippetclub.nl/). We houden ons aan de reglementen en richtlijnen van beide clubs rondom fokkerij, gezondheid en nestinventarisatie.',
        'We zijn lid van de [NCDH](https://www.ncdh.nl/).' => 'We zijn lid van de [NCDH](https://www.ncdh.nl/) en van de [Nederlandse Whippet Club](https://nederlandsewhippetclub.nl/), en fokken onze dalmatiërs en whippets volgens de richtlijnen van deze clubs.',
    ];

    public function get(): array
    {
        return self::fill($this->store->read(self::FILE));
    }

    /** Het opgeslagen bestand aangevuld met de beginwaarden (ook de beginteksten uit src/Content/*.txt). */
    private static function fill(array $raw): array
    {
        $site = self::merge(self::DEFAULTS, $raw);
        $text = $raw['about']['text'] ?? null;
        if (!is_string($text) || str_starts_with($text, self::OLD_PLACEHOLDER)) {
            $site['about']['text'] = self::aboutText();
        }
        $pup = $raw['contact']['puppy_text'] ?? null;
        if (!is_string($pup) || str_starts_with($pup, self::OLD_PUPPY_PLACEHOLDER)) {
            $site['contact']['puppy_text'] = self::puppyText();
        }
        if (str_starts_with((string) ($raw['contact']['place'] ?? ''), '(voorbeeld) Ergens in Nederland')) {
            $site['contact']['place'] = self::PLACE;
        }
        // Nog nooit opgeslagen: de beginteksten uit src/Content/*.txt (een bewust leeg gemaakte tekst blijft leeg).
        foreach (InfoPages::texts() as $key => $page) {
            if (!is_string($raw['info'][$key] ?? null)) {
                $site['info'][$key] = self::textFile($page['file']);
            }
        }
        if (!is_string($raw['rehome']['text'] ?? null)) {
            $site['rehome']['text'] = self::textFile('herplaatsers');
        }
        foreach (['about' => 'text', 'contact' => 'puppy_text'] as $group => $k) {
            $site[$group][$k] = strtr($site[$group][$k], self::UPDATED_SENTENCES);
        }
        // Kennelnaam in de juiste schrijfwijze, ook in eerder opgeslagen teksten.
        array_walk_recursive($site, function (&$v) { if (is_string($v)) { $v = DogRepo::spellKennel($v); } });
        return $site;
    }

    /** Nederlandse postcode netjes: "1234ab" wordt "1234 AB"; iets anders blijft zoals het is. */
    public static function postcode(string $in): string
    {
        $in = trim($in);
        return preg_match('/^(\d{4})\s*([a-z]{2})$/i', $in, $m) ? $m[1] . ' ' . strtoupper($m[2]) : $in;
    }

    /** Adresregels om onder elkaar te tonen: straat, en daaronder postcode en plaats. @return string[] */
    public static function addressLines(array $c): array
    {
        $second = trim(($c['postcode'] ?? '') . ' ' . ($c['place'] ?? ''));
        return array_values(array_filter([trim($c['street'] ?? ''), $second], fn($l) => $l !== ''));
    }

    /** Begintekst uit src/Content/<naam>.txt; leeg als het bestand er niet is. */
    public static function textFile(string $name): string
    {
        if (!preg_match('/^[a-z-]+$/', $name)) {
            return '';
        }
        return trim((string) @file_get_contents(__DIR__ . "/$name.txt"));
    }

    /** Het verhaal van de kennel (src/Content/over-ons.txt): beginwaarde van de pagina Over ons. */
    /** Tekst "Interesse in een pup?" op de contactpagina (src/Content/pup.txt). */
    public static function puppyText(): string
    {
        return trim((string) @file_get_contents(__DIR__ . '/pup.txt'));
    }

    public static function aboutText(): string
    {
        return trim((string) @file_get_contents(__DIR__ . '/over-ons.txt'));
    }

    public function save(array $partial): void
    {
        // Aanvullen zoals get() doet, zodat een opgeslagen deel nooit een begintekst leeg wegschrijft.
        $this->store->update(self::FILE, fn(array $cur) => self::merge(self::fill($cur), $partial));
    }

    /** Vervangt een foto door een andere (bijv. na bijsnijden): de grote foto of een foto bij Over ons. */
    public function replacePhoto(string $old, string $new): void
    {
        $site = $this->get();
        $this->save([
            'home' => ['hero' => $site['home']['hero'] === $old ? $new : $site['home']['hero']],
            'about' => ['photos' => array_map(fn($i) => $i === $old ? $new : $i, $site['about']['photos'])],
        ]);
    }

    private static function merge(array $base, array $over): array
    {
        foreach ($base as $k => $v) {
            if (!array_key_exists($k, $over)) {
                continue;
            }
            $base[$k] = (is_array($v) && is_array($over[$k]) && !array_is_list($v)) ? self::merge($v, $over[$k]) : $over[$k];
        }
        return $base;
    }
}
