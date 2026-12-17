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

    /** Foutpagina zonder inline stijl (die blokkeert de Content-Security-Policy). */
    public static function errorPage(): string
    {
        return '<!doctype html><html lang="nl"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Fout</title><link rel="stylesheet" href="/assets/css/site.css">'
            . '<main class="wrap"><h1>Er ging iets mis</h1><p>Er ging iets mis. Probeer het later opnieuw.</p><p><a href="/">Naar de voorpagina</a></p></main></html>';
    }
}
