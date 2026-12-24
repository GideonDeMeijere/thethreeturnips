<?php
declare(strict_types=1);

namespace Kennel\Http;

/** Hulpjes voor public/index.php, los zodat ze te testen zijn. */
final class HttpsRedirect
{
    /**
     * Adres voor de doorverwijzing naar https. De host komt uit base_url in de instellingen, zodat een
     * bezoeker met een eigen Host-header nooit naar een andere site wordt gestuurd. Alleen pad en query
     * van het verzoek gaan mee.
     */
    public static function target(array $config, string $requestUri, string $hostHeader): string
    {
        $base = parse_url((string) ($config['base_url'] ?? ''));
        $host = is_array($base) ? (string) ($base['host'] ?? '') : '';
        if ($host !== '' && isset($base['port'])) {
            $host .= ':' . (int) $base['port'];
        }
        if ($host === '') {
            $host = preg_match('/^[A-Za-z0-9.-]+(:\d{1,5})?/', $hostHeader, $m) ? $m[0] : 'localhost';
        }
        $path = (str_starts_with($requestUri, '/') && !str_starts_with($requestUri, '//')) ? $requestUri : '/';
        $path = preg_replace('/[\x00-\x20\x7f]/', '', $path) ?? '/';
        return 'https://' . $host . $path;
    }

    /**
     * Foutpagina ("De website ligt even in de mand"). Een vast bestand, zonder database of instellingen: die
     * kunnen juist de oorzaak zijn. Geen inline stijl, want die blokkeert de Content-Security-Policy.
     */
    public static function errorPage(): string
    {
        $page = @file_get_contents(__DIR__ . '/../../templates/public/storing.html');
        return is_string($page) && $page !== '' ? $page
            : '<!doctype html><html lang="nl"><meta charset="utf-8"><title>Fout</title><h1>Er ging iets mis</h1><p>Probeer het later opnieuw.</p></html>';
    }
}
