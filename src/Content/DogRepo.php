<?php
declare(strict_types=1);

namespace Kennel\Content;

use Kennel\Store\Store;
use Kennel\Util\Dates;
use Kennel\Util\Slug;

final class DogRepo
{
    private const DIR = 'content/dogs';

    public function __construct(private Store $store)
    {
    }

    /** Onze eigen honden (zonder herplaatsers). */
    public function all(): array
    {
        return array_values(array_filter($this->everything(), fn($d) => !$d['rehome']));
    }

    /** Honden die via ons een nieuw thuis zoeken (Over ons › Herplaatsers). */
    public function rehomes(): array
    {
        return array_values(array_filter($this->everything(), fn($d) => $d['rehome']));
    }

    private function everything(): array
    {
        $dogs = array_map(fn($s) => $this->find($s), $this->store->list(self::DIR));
        $dogs = array_values(array_filter($dogs));
        $order = array_flip(array_keys(Breeds::BREEDS));
        usort($dogs, fn($a, $b) => [(int) $a['past'], $order[$a['breed']] ?? 9, mb_strtolower($a['call_name'])]
            <=> [(int) $b['past'], $order[$b['breed']] ?? 9, mb_strtolower($b['call_name'])]);
        return $dogs;
    }

    public function find(string $slug): ?array
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            return null;
        }
        $d = $this->store->read(self::DIR . "/$slug.json");
        return $d ? self::normalize($d) + ['slug' => $slug] : null;
    }

    /** @return string[] Dutch error messages */
    public function validate(array $in): array
    {
        $e = [];
        if (trim((string) ($in['call_name'] ?? '')) === '') {
            $e[] = 'Vul een roepnaam in.';
        }
        // Herplaatsers kunnen ook van een ander ras zijn.
        if (!isset(Breeds::BREEDS[$in['breed'] ?? '']) && !(!empty($in['rehome']) && ($in['breed'] ?? '') === Breeds::OTHER)) {
            $e[] = 'Kies een ras.';
        }
        if (!isset(Breeds::SEXES[$in['sex'] ?? ''])) {
            $e[] = 'Kies reu of teef.';
        }
        $born = trim((string) ($in['born'] ?? ''));
        if ($born !== '' && !Dates::isValid($born)) {
            $e[] = 'De geboortedatum klopt niet.';
        }
        return $e;
    }

    public function create(array $in): array
    {
        $dog = self::normalize($in);
        $dog['slug'] = Slug::unique($dog['call_name'], fn($s) => $s === 'nieuw' || isset(Breeds::PAGES[$s]) || $this->find($s) !== null);
        $this->save($dog);
        return $dog;
    }

    public function save(array $dog): void
    {
        $dog = self::normalize($dog) + ['slug' => $dog['slug']];
        $this->store->write(self::DIR . "/{$dog['slug']}.json", $dog);
    }

    /** Updates an existing record; returns null (and writes nothing) when it does not exist. @param callable(array):array $fn */
    public function update(string $slug, callable $fn): ?array
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            return null;
        }
        return $this->store->update(self::DIR . "/$slug.json", fn($d) => $d === [] ? null : self::normalize($fn(self::normalize($d) + ['slug' => $slug])) + ['slug' => $slug]);
    }

    /** Vervangt een foto door een andere (bijv. na bijsnijden), op dezelfde plek en als profielfoto. */
    public function replacePhoto(string $slug, string $old, string $new): void
    {
        $this->update($slug, function (array $d) use ($old, $new) {
            $d['photos'] = array_map(fn($i) => $i === $old ? $new : $i, $d['photos']);
            if ($d['profile_photo'] === $old) {
                $d['profile_photo'] = $new;
            }
            return $d;
        });
    }

    /** Pad van het document in de opslag, bijv. content/dogs/saar.json. */
    public function relPath(string $slug): string
    {
        return self::DIR . "/$slug.json";
    }

    public function filePath(string $slug): string
    {
        return $this->store->baseDir() . '/' . self::DIR . "/$slug.json";
    }

    /** Al onze teven dragen de kennelnaam achter hun stamboomnaam. */
    public const KENNEL_SUFFIX = 'Of The Three Turnip\'s';

    /** De kennelnaam overal in de juiste schrijfwijze, ook in teksten die al eerder zijn opgeslagen ("Of the Three Turnip's" wordt "Of The Three Turnip's"). */
    public static function spellKennel(string $text): string
    {
        return (string) preg_replace("/\\bof\\s+the\\s+three\\s+turnip(['’])s\\b/iu", 'Of The Three Turnip$1s', $text);
    }

    /** Het eerste deel van een stamboomnaam, zonder de kennelnaam (ook als die anders gespeld is). */
    public static function ownPart(string $name): string
    {
        // Overal weghalen, ook als hij niet aan het eind staat; anders komt hij er twee keer in.
        // Oude ("Of The Three Turnips") en nieuwe schrijfwijze ("Of The Three Turnip's", ook met ’).
        $own = preg_replace("/\\s*\\bof\\s+the\\s+three\\s*turnip['’]?s\\b/iu", '', trim($name));
        return trim((string) preg_replace('/\s{2,}/u', ' ', (string) $own));
    }

    /** Stamboomnaam zoals hij wordt bewaard: bij een teef altijd met de kennelnaam erachter. */
    public static function registeredName(string $name, string $sex): string
    {
        $own = self::ownPart($name);
        if ($sex !== 'teef') {
            return trim($name);
        }
        return $own === '' ? '' : $own . ' ' . self::KENNEL_SUFFIX;
    }

    public static function normalize(array $in): array
    {
        $health = [];
        foreach (($in['health'] ?? []) as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));
            if ($label !== '' || $value !== '') {
                $health[] = ['label' => $label, 'value' => $value];
            }
        }
        $born = trim((string) ($in['born'] ?? ''));
        $rehome = !empty($in['rehome']);
        return [
            'call_name' => trim((string) ($in['call_name'] ?? '')),
            // Onze teven dragen altijd de kennelnaam in de huidige schrijfwijze (ook oude bestanden); herplaatsers niet.
            'registered_name' => ($in['sex'] ?? '') === 'teef' && !$rehome ? self::registeredName((string) ($in['registered_name'] ?? ''), 'teef') : self::spellKennel(trim((string) ($in['registered_name'] ?? ''))),
            'breed' => (string) ($in['breed'] ?? ''),
            'sex' => (string) ($in['sex'] ?? ''),
            'born' => Dates::isValid($born) ? $born : null,
            'color' => trim((string) ($in['color'] ?? '')),
            'health' => $health,
            'text' => self::spellKennel(trim((string) ($in['text'] ?? ''))),
            'profile_photo' => $in['profile_photo'] ?? null,
            'photos' => array_values($in['photos'] ?? []),
            // Bij een herplaatser: heeft een nieuw thuis gevonden.
            'past' => !empty($in['past']),
            'rehome' => $rehome,
        ];
    }
}
