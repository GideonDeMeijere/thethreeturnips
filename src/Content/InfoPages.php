<?php
declare(strict_types=1);

namespace Kennel\Content;

/**
 * De informatiepagina's als boom: Rasinformatie, per ras, met daaronder de gezondheid (bij de dalmatiër HD en doofheid).
 * Een onderdeel met alleen 'pages' is een overzicht met kaarten; een pagina met 'key' heeft één tekst in site.json
 * (info.<key>), aan te passen bij Beheer › Teksten.
 */
final class InfoPages
{
    public const SECTIONS = [
        'rasinformatie' => [
            'title' => 'Rasinformatie',
            'intro' => 'Wat voor honden zijn de dalmatiër en de whippet? Lees hier meer over hun karakter, verzorging, beweging en gezondheid.',
            'pages' => [
                // Per ras: de rasinformatie (de pagina zelf) en de gezondheid eronder.
                'dalmatier' => ['title' => 'Dalmatiër', 'tab' => 'Rasinformatie', 'key' => 'dalmatier', 'file' => 'rasinfo-dalmatier',
                    'pages' => [
                        'gezondheid' => ['title' => 'Gezondheid', 'long' => 'Gezondheid van de dalmatiër',
                            'intro' => 'Bij de dalmatiër letten we vooral op de heupen (HD) en het gehoor (doofheid).',
                            'pages' => [
                                'hd' => ['title' => 'HD', 'long' => 'HD (heupdysplasie)', 'key' => 'hd', 'file' => 'gezondheid-hd'],
                                'doofheid' => ['title' => 'Doofheid', 'key' => 'doofheid', 'file' => 'gezondheid-doofheid'],
                            ]],
                    ]],
                'whippet' => ['title' => 'Whippet', 'tab' => 'Rasinformatie', 'key' => 'whippet', 'file' => 'rasinfo-whippet',
                    'pages' => [
                        'gezondheid' => ['title' => 'Gezondheid', 'long' => 'Gezondheid van de whippet', 'key' => 'gezondheid_whippet', 'file' => 'gezondheid-whippet'],
                    ]],
            ],
        ],
    ];

    /** Oude adressen die nu ergens anders staan (Gezondheid was eerst een eigen menukop). */
    public const MOVED = [
        '/gezondheid' => '/rasinformatie',
        '/gezondheid/dalmatier' => '/rasinformatie/dalmatier/gezondheid',
        '/gezondheid/hd' => '/rasinformatie/dalmatier/gezondheid/hd',
        '/gezondheid/doofheid' => '/rasinformatie/dalmatier/gezondheid/doofheid',
        '/gezondheid/dalmatier/hd' => '/rasinformatie/dalmatier/gezondheid/hd',
        '/gezondheid/dalmatier/doofheid' => '/rasinformatie/dalmatier/gezondheid/doofheid',
        '/gezondheid/whippet' => '/rasinformatie/whippet/gezondheid',
        '/rasinformatie/dalmatier/hd' => '/rasinformatie/dalmatier/gezondheid/hd',
        '/rasinformatie/dalmatier/doofheid' => '/rasinformatie/dalmatier/gezondheid/doofheid',
    ];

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
        $tabs = [$group => $nodes[$group]['tab'] ?? 'Overzicht'];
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
