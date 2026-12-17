<?php
declare(strict_types=1);

namespace Kennel\Util;

use DateTimeImmutable;

final class Dates
{
    private const MONTHS = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli',
        'augustus', 'september', 'oktober', 'november', 'december'];

    public static function isValid(?string $ymd): bool
    {
        if ($ymd === null || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** Birth date is "Dag 1"; dates before birth are "Voor de geboorte". */
    public static function dayLabel(string $born, string $date): string
    {
        $diff = self::diffDays($born, $date);
        return $diff < 0 ? 'Voor de geboorte' : 'Dag ' . ($diff + 1);
    }

    /** Birth date is day 1; null before birth. */
    public static function dayNumber(string $born, string $date): ?int
    {
        $diff = self::diffDays($born, $date);
        return $diff < 0 ? null : $diff + 1;
    }

    /** Days 1-7 are week 1, days 8-14 week 2; null before birth. */
    public static function weekNumber(string $born, string $date): ?int
    {
        $diff = self::diffDays($born, $date);
        return $diff < 0 ? null : intdiv($diff, 7) + 1;
    }

    /** Completed age, e.g. "6 dagen", "1 week", "5 weken en 1 dag". */
    public static function ageText(string $born, string $today): string
    {
        $diff = max(0, self::diffDays($born, $today));
        $w = intdiv($diff, 7);
        $d = $diff % 7;
        $days = $d . ' ' . ($d === 1 ? 'dag' : 'dagen');
        if ($w === 0) {
            return $days;
        }
        $weeks = $w . ' ' . ($w === 1 ? 'week' : 'weken');
        return $d === 0 ? $weeks : $weeks . ' en ' . $days;
    }

    public static function isFuture(string $ymd): bool
    {
        return $ymd > self::today();
    }

    public static function dutch(string $ymd): string
    {
        $d = new DateTimeImmutable($ymd);
        return (int) $d->format('j') . ' ' . self::MONTHS[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
    }

    public static function ageInWeeks(string $born, string $today): int
    {
        return intdiv(max(0, self::diffDays($born, $today)), 7);
    }

    public static function today(): string
    {
        return (new DateTimeImmutable('now'))->format('Y-m-d');
    }

    private static function diffDays(string $from, string $to): int
    {
        $a = new DateTimeImmutable($from . ' 00:00:00');
        $b = new DateTimeImmutable($to . ' 00:00:00');
        return (int) $a->diff($b)->format('%r%a');
    }
}
