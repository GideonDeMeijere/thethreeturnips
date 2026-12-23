<?php
declare(strict_types=1);

namespace Kennel\Content;

use Kennel\Store\Store;
use Kennel\Util\Dates;
use Kennel\Util\Slug;

final class LitterRepo
{
    private const DIR = 'content/litters';

    public function __construct(private Store $store)
    {
    }

    public function all(bool $includeHidden = false): array
    {
        $all = array_values(array_filter(array_map(fn($s) => $this->find($s), $this->store->list(self::DIR))));
        if (!$includeHidden) {
            $all = array_values(array_filter($all, fn($l) => !$l['hidden']));
        }
        usort($all, fn($a, $b) => [self::sortDate($b), $b['slug']] <=> [self::sortDate($a), $a['slug']]);
        return $all;
    }

    /** Een nest is "actueel" tot 9 weken (63 dagen) na de geboorte. */
    public const CURRENT_DAYS = 63;

    /** Actueel: aangevinkt, en niet langer dan 9 weken geleden geboren. Een verwacht nest blijft actueel. */
    public static function isCurrent(array $l, string $today): bool
    {
        if (empty($l['current'])) {
            return false;
        }
        $day = $l['born'] ? Dates::dayNumber($l['born'], $today) : null;
        return $day === null || $day <= self::CURRENT_DAYS;
    }

    /** @return array[] alle actuele nesten, nieuwste eerst */
    public function currents(): array
    {
        $today = Dates::today();
        return array_values(array_filter($this->all(), fn($l) => self::isCurrent($l, $today)));
    }

    public function current(): ?array
    {
        return $this->currents()[0] ?? null;
    }

    /** @return array<int, array> year => litters (newest year first) */
    public function byYear(bool $includeHidden = false): array
    {
        $out = [];
        foreach ($this->all($includeHidden) as $l) {
            $out[(int) substr(self::sortDate($l), 0, 4)][] = $l;
        }
        krsort($out);
        return $out;
    }

    public function find(string $slug): ?array
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            return null;
        }
        $d = $this->store->read(self::DIR . "/$slug.json");
        return $d ? self::normalize($d) + ['slug' => $slug] : null;
    }

    public function validate(array $in): array
    {
        $e = [];
        if (!isset(Breeds::BREEDS[$in['breed'] ?? ''])) {
            $e[] = 'Kies een ras.';
        }
        $born = trim((string) ($in['born'] ?? ''));
        $exp = trim((string) ($in['expected'] ?? ''));
        if ($born === '' && $exp === '') {
            $e[] = 'Vul een geboortedatum of een verwachte datum in.';
        }
        if ($born !== '' && !Dates::isValid($born)) {
            $e[] = 'De geboortedatum klopt niet.';
        }
        if ($exp !== '' && !Dates::isValid($exp)) {
            $e[] = 'De verwachte datum klopt niet.';
        }
        foreach (['males' => 'reutjes', 'females' => 'teefjes'] as $k => $word) {
            $v = $in[$k] ?? 0;
            if ($v === '' || $v === null) {
                $v = 0;
            }
            if (filter_var($v, FILTER_VALIDATE_INT) === false || (int) $v < 0 || (int) $v > 20) {
                $e[] = "Het aantal $word moet tussen 0 en 20 liggen.";
            }
        }
        if (!isset(Breeds::STATUSES[$in['status'] ?? ''])) {
            $e[] = 'Kies een status.';
        }
        return $e;
    }

    public function create(array $in): array
    {
        // Een nieuw nest is standaard het actuele nest.
        $l = self::normalize($in + ['current' => true]);
        $base = $l['name'] !== '' ? $l['name'] : $l['breed'] . '-nest-' . substr((string) ($l['born'] ?? $l['expected']), 0, 7);
        $l['slug'] = Slug::unique($base, fn($s) => $s === 'nieuw' || $this->find($s) !== null);
        $this->save($l);
        return $l;
    }

    public function save(array $l): void
    {
        $this->store->write(self::DIR . "/{$l['slug']}.json", self::normalize($l) + ['slug' => $l['slug']]);
    }

    /** Updates an existing record; returns null (and writes nothing) when it does not exist. @param callable(array):array $fn */
    public function update(string $slug, callable $fn): ?array
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            return null;
        }
        return $this->store->update(self::DIR . "/$slug.json", fn($d) => $d === [] ? null : self::normalize($fn(self::normalize($d) + ['slug' => $slug])) + ['slug' => $slug]);
    }

    public function addPhoto(string $slug, string $date, string $id): void
    {
        $this->update($slug, function (array $l) use ($date, $id) {
            $l['days'][$date][] = $id;
            return $l;
        });
    }

    /** Moves a photo to another day; it goes last on that day. */
    public function movePhoto(string $slug, string $id, string $date): void
    {
        $this->update($slug, function (array $l) use ($id, $date) {
            if ($this->dateOfPhoto($l, $id) === null) {
                return $l;
            }
            foreach ($l['days'] as $d => $ids) {
                $ids = array_values(array_filter($ids, fn($x) => $x !== $id));
                if ($ids) {
                    $l['days'][$d] = $ids;
                } else {
                    unset($l['days'][$d]);
                }
            }
            $l['days'][$date][] = $id;
            return $l;
        });
    }

    public function removePhoto(string $slug, string $id): void
    {
        $this->update($slug, function (array $l) use ($id) {
            foreach ($l['days'] as $date => $ids) {
                $ids = array_values(array_filter($ids, fn($x) => $x !== $id));
                if ($ids) {
                    $l['days'][$date] = $ids;
                } else {
                    unset($l['days'][$date]);
                }
            }
            if ($l['cover'] === $id) {
                $l['cover'] = null;
            }
            return $l;
        });
    }

    /** Vervangt een foto door een andere (bijv. na bijsnijden), op dezelfde plek en als omslag. */
    public function replacePhoto(string $slug, string $old, string $new): void
    {
        $this->update($slug, function (array $l) use ($old, $new) {
            foreach ($l['days'] as $date => $ids) {
                $l['days'][$date] = array_map(fn($i) => $i === $old ? $new : $i, $ids);
            }
            if ($l['cover'] === $old) {
                $l['cover'] = $new;
            }
            return $l;
        });
    }

    public function dateOfPhoto(array $litter, string $id): ?string
    {
        foreach ($litter['days'] as $date => $ids) {
            if (in_array($id, $ids, true)) {
                return (string) $date;
            }
        }
        return null;
    }

    /** @return array<int, array{date:string,label:string,photos:string[]}> newest first */
    public function orderedDays(array $litter): array
    {
        $days = $litter['days'];
        krsort($days, SORT_STRING);
        $out = [];
        foreach ($days as $date => $ids) {
            $date = (string) $date;
            $born = $litter['born'];
            $out[] = [
                'date' => $date,
                'label' => $born ? Dates::dayLabel($born, $date) : 'Voor de geboorte',
                'day' => $born ? Dates::dayNumber($born, $date) : null,
                'week' => $born ? Dates::weekNumber($born, $date) : null,
                'photos' => array_values($ids),
            ];
        }
        return $out;
    }

    public function photoCount(array $litter): int
    {
        return array_sum(array_map('count', $litter['days']));
    }

    /** Newest photo ids across all days. */
    public function latestPhotos(array $litter, int $n): array
    {
        $out = [];
        foreach ($this->orderedDays($litter) as $d) {
            foreach (array_reverse($d['photos']) as $id) {
                $out[] = $id;
                if (count($out) >= $n) {
                    return $out;
                }
            }
        }
        return $out;
    }

    /** Pad van het document in de opslag, bijv. content/litters/saar.json. */
    public function relPath(string $slug): string
    {
        return self::DIR . "/$slug.json";
    }

    public function filePath(string $slug): string
    {
        return $this->store->baseDir() . '/' . self::DIR . "/$slug.json";
    }

    public static function sortDate(array $l): string
    {
        return (string) ($l['born'] ?? $l['expected'] ?? '0000-00-00');
    }

    public static function normalize(array $in): array
    {
        $parent = static function ($p): array {
            $p = is_array($p) ? $p : [];
            $dog = isset($p['dog']) && is_string($p['dog']) && preg_match('/^[a-z0-9-]+$/', $p['dog']) ? $p['dog'] : null;
            return ['dog' => $dog, 'name' => trim((string) ($p['name'] ?? ''))];
        };
        // De vader is (bijna) altijd een reu van elders: ook zijn stamboomnaam en gezondheidsuitslagen.
        $father = function ($p) use ($parent): array {
            $p = is_array($p) ? $p : [];
            $health = [];
            foreach ((array) ($p['health'] ?? []) as $row) {
                $label = trim((string) ($row['label'] ?? ''));
                $value = trim((string) ($row['value'] ?? ''));
                if ($value !== '') {
                    $health[] = ['label' => $label, 'value' => $value];
                }
            }
            return $parent($p) + ['registered_name' => DogRepo::spellKennel(trim((string) ($p['registered_name'] ?? ''))), 'health' => $health];
        };
        $born = trim((string) ($in['born'] ?? ''));
        $exp = trim((string) ($in['expected'] ?? ''));
        $days = [];
        foreach (($in['days'] ?? []) as $date => $ids) {
            if (Dates::isValid((string) $date) && is_array($ids) && $ids) {
                $days[(string) $date] = array_values(array_map('strval', $ids));
            }
        }
        return [
            'name' => DogRepo::spellKennel(trim((string) ($in['name'] ?? ''))),
            'breed' => (string) ($in['breed'] ?? ''),
            'mother' => $parent($in['mother'] ?? []),
            'father' => $father($in['father'] ?? []),
            'born' => Dates::isValid($born) ? $born : null,
            'expected' => Dates::isValid($exp) ? $exp : null,
            'males' => max(0, min(20, (int) ($in['males'] ?? 0))),
            'females' => max(0, min(20, (int) ($in['females'] ?? 0))),
            'status' => isset(Breeds::STATUSES[$in['status'] ?? '']) ? $in['status'] : 'geboren',
            'text' => DogRepo::spellKennel(trim((string) ($in['text'] ?? ''))),
            'cover' => $in['cover'] ?? null,
            'hidden' => !empty($in['hidden']),
            'current' => !empty($in['current']),
            'days' => $days,
        ];
    }
}
