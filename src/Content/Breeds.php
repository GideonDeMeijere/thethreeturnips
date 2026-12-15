<?php
declare(strict_types=1);

namespace Kennel\Content;

final class Breeds
{
    public const BREEDS = ['dalmatier' => 'Dalmatiër', 'whippet' => 'Whippet', 'basset' => 'Basset'];
    public const PLURAL = ['dalmatier' => 'Dalmatiërs', 'whippet' => 'Whippets', 'basset' => 'Bassets'];
    public const STATUSES = ['verwacht' => 'Verwacht', 'geboren' => 'Geboren', 'geplaatst' => 'Alle pups geplaatst'];
    public const SEXES = ['reu' => 'Reu', 'teef' => 'Teef'];

    public static function label(?string $breed): string
    {
        return self::BREEDS[$breed ?? ''] ?? '';
    }
}
