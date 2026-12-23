<?php
declare(strict_types=1);

namespace Kennel\Store;

/**
 * Maakt een .sql-bestand voor MySQL/MariaDB (bijvoorbeeld om in phpMyAdmin te importeren)
 * met de tabellen en alle documenten. Het beheeraccount staat er bewust NIET in.
 * Teksten worden als hex geschreven: geen enkel teken kan de SQL breken.
 */
final class SqlExport
{
    /** @param array<string, array> $docs pad => inhoud */
    public static function sql(array $docs, string $prefix = 'kennel_', ?string $when = null): string
    {
        $when ??= date('Y-m-d H:i:s');
        if (!preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $when)) {
            throw new \InvalidArgumentException('Ongeldige datum');
        }
        ksort($docs);
        $out = [
            "-- Kennel Of the Three Turnip's: inhoud voor MySQL/MariaDB",
            '-- Importeer in een lege database (bijv. via phpMyAdmin). Bestaande documenten met hetzelfde pad worden bijgewerkt.',
            '-- Het beheeraccount staat hier niet in: dat maakt de installatiepagina of php bin/set-password.php.',
            '-- De foto\'s horen in de map data/media (zie seed/media).',
            'SET NAMES utf8mb4;',
        ];
        foreach (DbStore::mysqlSchema($prefix) as $ddl) {
            $out[] = "$ddl;";
        }
        foreach ($docs as $path => $data) {
            $out[] = "INSERT INTO `{$prefix}documents` (path, data, updated_at) VALUES ("
                . self::hex((string) $path) . ', ' . self::hex(DbStore::encode($data)) . ", '$when')"
                . ' ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at);';
        }
        return implode("\n", $out) . "\n";
    }

    private static function hex(string $s): string
    {
        return $s === '' ? "''" : 'CONVERT(0x' . bin2hex($s) . ' USING utf8mb4)';
    }
}
