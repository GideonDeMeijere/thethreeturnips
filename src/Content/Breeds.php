<?php
declare(strict_types=1);

namespace Kennel\Content;

final class Breeds
{
    public const BREEDS = ['dalmatier' => 'Dalmatiër', 'whippet' => 'Whippet', 'basset' => 'Basset'];
    public const PLURAL = ['dalmatier' => 'Dalmatiërs', 'whippet' => 'Whippets', 'basset' => 'Bassets'];
    public const STATUSES = ['verwacht' => 'Verwacht', 'geboren' => 'Geboren', 'geplaatst' => 'Alle pups geplaatst'];
    public const SEXES = ['reu' => 'Reu', 'teef' => 'Teef'];
    /** Eigen pagina per ras onder "Onze honden": adres => ras. */
    public const PAGES = ['dalmatiers' => 'dalmatier', 'whippets' => 'whippet'];

    /** Rassen die nu gefokt worden: alleen deze staan in de formulieren. Bassets blijven zichtbaar bij oude nesten en honden. */
    public const CHOICES = ['dalmatier' => 'Dalmatiër', 'whippet' => 'Whippet'];

    /** Rassen voor een formulier: de huidige rassen, plus het ras dat al was gekozen (bijv. een oud bassetnest). */
    public static function choices(?string $current): array
    {
        $c = self::CHOICES;
        if ($current !== null && !isset($c[$current]) && isset(self::BREEDS[$current])) {
            $c[$current] = self::BREEDS[$current];
        }
        return $c;
    }

    /** Alleen voor herplaatsers: een ander ras dan de onze. */
    public const OTHER = 'anders';

    public static function label(?string $breed): string
    {
        return self::BREEDS[$breed ?? ''] ?? ($breed === self::OTHER ? 'Ander ras' : '');
    }
}
