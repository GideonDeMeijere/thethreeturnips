<?php
declare(strict_types=1);

namespace Kennel\Content;

use Kennel\Store\JsonStore;

final class SiteRepo
{
    private const FILE = 'content/site.json';
    public const DEFAULTS = [
        'home' => ['intro' => '', 'hero' => null],
        'about' => ['text' => '', 'photos' => []],
        'contact' => ['phone' => '', 'email' => '', 'place' => '', 'puppy_text' => ''],
    ];

    public function __construct(private JsonStore $store)
    {
    }

    public function get(): array
    {
        return self::merge(self::DEFAULTS, $this->store->read(self::FILE));
    }

    public function save(array $partial): void
    {
        $this->store->update(self::FILE, fn(array $cur) => self::merge(self::merge(self::DEFAULTS, $cur), $partial));
    }

    /** Vervangt een foto door een andere (bijv. na bijsnijden): de grote foto of een foto bij Over ons. */
    public function replacePhoto(string $old, string $new): void
    {
        $site = $this->get();
        $this->save([
            'home' => ['hero' => $site['home']['hero'] === $old ? $new : $site['home']['hero']],
            'about' => ['photos' => array_map(fn($i) => $i === $old ? $new : $i, $site['about']['photos'])],
        ]);
    }

    private static function merge(array $base, array $over): array
    {
        foreach ($base as $k => $v) {
            if (!array_key_exists($k, $over)) {
                continue;
            }
            $base[$k] = (is_array($v) && is_array($over[$k]) && !array_is_list($v)) ? self::merge($v, $over[$k]) : $over[$k];
        }
        return $base;
    }
}
