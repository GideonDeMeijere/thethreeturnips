<?php
declare(strict_types=1);

namespace Kennel\Content;

/**
 * De informatiepagina's: Rasinformatie (per ras) en Gezondheid (HD, doofheid).
 * Elke pagina heeft één tekst in site.json (info.<sleutel>), aan te passen bij Beheer › Teksten.
 */
final class InfoPages
{
    public const SECTIONS = [
        'rasinformatie' => [
            'title' => 'Rasinformatie',
            'intro' => 'Wat voor honden zijn de dalmatiër en de whippet? Lees hier meer over hun karakter, verzorging en beweging.',
            'pages' => [
                'dalmatier' => ['title' => 'Dalmatiër', 'file' => 'rasinfo-dalmatier'],
                'whippet' => ['title' => 'Whippet', 'file' => 'rasinfo-whippet'],
            ],
        ],
        'gezondheid' => [
            'title' => 'Gezondheid',
            'intro' => 'Een gezonde hond begint bij verantwoord fokken. Hier leest u meer over de onderzoeken die bij onze honden en pups horen.',
            'pages' => [
                'hd' => ['title' => 'HD', 'long' => 'HD (heupdysplasie)', 'file' => 'gezondheid-hd'],
                'doofheid' => ['title' => 'Doofheid', 'file' => 'gezondheid-doofheid'],
            ],
        ],
    ];

    /** Alle pagina's op sleutel, met hun onderdeel erbij. @return array<string, array> */
    public static function all(): array
    {
        $all = [];
        foreach (self::SECTIONS as $section => $s) {
            foreach ($s['pages'] as $key => $page) {
                $all[$key] = $page + ['section' => $section, 'long' => $page['title']];
            }
        }
        return $all;
    }
}
