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
