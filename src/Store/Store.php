<?php
declare(strict_types=1);

namespace Kennel\Store;

/**
 * Opslag van de inhoud (teksten, honden, nesten) als JSON-documenten met een pad,
 * bijvoorbeeld content/dogs/saar.json. Twee soorten: bestanden (JsonStore) of MySQL (DbStore).
 */
interface Store
{
    public function read(string $rel, array $default = []): array;

    public function write(string $rel, array $data): void;

    /** @param callable(array):?array $fn  return null to abort without writing */
    public function update(string $rel, callable $fn, array $default = []): ?array;

    /** @return string[] slugs of *.json documents directly in $relDir, sorted */
    public function list(string $relDir): array;

    public function delete(string $rel): void;

    /** De datamap (foto's, prullenbak, sessies staan altijd als bestanden hier). */
    public function baseDir(): string;

    /** Voor de prullenbak: zet het document als bestand in de datamap (daarna kan het worden verplaatst). */
    public function detach(string $rel): void;

    /** Na terugzetten uit de prullenbak: neem het bestand weer op in de opslag. */
    public function attach(string $rel): void;

    /** @return array<string, array> alle documenten (pad => inhoud), voor back-ups */
    public function all(): array;
}
