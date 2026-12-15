<?php
declare(strict_types=1);

namespace Kennel\Util;

final class Slug
{
    private const MAP = [
        'ä' => 'a', 'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a', 'æ' => 'ae',
        'ë' => 'e', 'é' => 'e', 'è' => 'e', 'ê' => 'e',
        'ï' => 'i', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ĳ' => 'ij',
        'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o', 'œ' => 'oe',
        'ü' => 'u', 'ú' => 'u', 'ù' => 'u', 'û' => 'u',
        'ç' => 'c', 'ñ' => 'n', 'ß' => 'ss', 'ÿ' => 'y', 'ý' => 'y', '&' => ' en ',
    ];

    public static function make(string $text): string
    {
        $s = mb_strtolower($text, 'UTF-8');
        $s = strtr($s, self::MAP);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
        $s = trim($s, '-');
        $s = substr($s, 0, 60);
        $s = trim($s, '-');
        return $s === '' ? 'item' : $s;
    }

    /** @param callable(string):bool $exists */
    public static function unique(string $text, callable $exists): string
    {
        $base = self::make($text);
        $slug = $base;
        for ($i = 2; $exists($slug); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }
}
