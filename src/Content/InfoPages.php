<?php
declare(strict_types=1);

namespace Kennel\Content;

/**
 * De informatiepagina's als boom: Rasinformatie (per ras) en Gezondheid (per ras; bij de dalmatiër HD en doofheid).
 * Een onderdeel met 'pages' is een overzicht met kaarten; een pagina met 'key' heeft één tekst in site.json
 * (info.<key>), aan te passen bij Beheer › Teksten.
 */
final class InfoPages
{
    public const SECTIONS = [
        'rasinformatie' => [
            'title' => 'Rasinformatie',
            'intro' => 'Wat voor honden zijn de dalmatiër en de whippet? Lees hier meer over hun karakter, verzorging en beweging.',
            'pages' => [
                'dalmatier' => ['title' => 'Dalmatiër', 'key' => 'dalmatier', 'file' => 'rasinfo-dalmatier'],
                'whippet' => ['title' => 'Whippet', 'key' => 'whippet', 'file' => 'rasinfo-whippet'],
            ],
        ],
        'gezondheid' => [
            'title' => 'Gezondheid',
            'intro' => 'Een gezonde hond begint bij verantwoord fokken. Hier leest u per ras meer over de onderzoeken die bij onze honden en pups horen.',
            'pages' => [
                'dalmatier' => [
                    'title' => 'Dalmatiër', 'long' => 'Gezondheid van de dalmatiër',
                    'intro' => 'Bij de dalmatiër letten we vooral op de heupen (HD) en het gehoor (doofheid).',
                    'pages' => [
                        'hd' => ['title' => 'HD', 'long' => 'HD (heupdysplasie)', 'key' => 'hd', 'file' => 'gezondheid-hd'],
                        'doofheid' => ['title' => 'Doofheid', 'key' => 'doofheid', 'file' => 'gezondheid-doofheid'],
                    ],
                ],
                'whippet' => ['title' => 'Whippet', 'long' => 'Gezondheid van de whippet', 'key' => 'gezondheid_whippet', 'file' => 'gezondheid-whippet'],
            ],
        ],
    ];

    /** Oude adressen die nu ergens anders staan. */
    public const MOVED = ['/gezondheid/hd' => '/gezondheid/dalmatier/hd', '/gezondheid/doofheid' => '/gezondheid/dalmatier/doofheid'];

    /**
     * Alle pagina's en overzichten op adres, met het kruimelpad (adres => titel, zonder de pagina zelf),
     * en de adressen waar de knoppen bovenaan naar wijzen.
     * @return array<string, array>
     */
    public static function nodes(): array
    {
        $out = [];
        $walk = function (array $node, string $url, array $trail, ?string $parent, int $depth) use (&$walk, &$out) {
            $node += ['long' => $node['title']];
            $out[$url] = $node + ['url' => $url, 'trail' => $trail, 'parent' => $parent, 'depth' => $depth];
            foreach ($node['pages'] ?? [] as $slug => $child) {
                $walk($child, "$url/$slug", $trail + [$url => $node['title']], $url, $depth + 1);
            }
        };
        foreach (self::SECTIONS as $section => $sec) {
            $walk($sec, "/$section", [], null, 0);
        }
        return $out;
    }

    /** De knoppen bovenaan: bij een overzicht het overzicht en zijn pagina's, bij een pagina die van zijn overzicht. */
    public static function tabs(string $url): array
    {
        $nodes = self::nodes();
        $group = isset($nodes[$url]['pages']) ? $url : $nodes[$url]['parent'];
        $tabs = [$group => 'Overzicht'];
        foreach (array_keys($nodes[$group]['pages']) as $slug) {
            $tabs["$group/$slug"] = $nodes["$group/$slug"]['title'];
        }
        return $tabs;
    }

    /** Pagina's met een tekst: sleutel in site.json => pagina (met adres en kruimelpad). */
    public static function texts(): array
    {
        $out = [];
        foreach (self::nodes() as $node) {
            if (isset($node['key'])) {
                $out[$node['key']] = $node;
            }
        }
        return $out;
    }
}
