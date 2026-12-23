<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Amsterdam');
mb_internal_encoding('UTF-8');

spl_autoload_register(static function (string $class): void {
    $prefix = 'Kennel\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

const KENNEL_NAME = 'Kennel Of The Three Turnip\'s';
const KENNEL_ROOT = __DIR__ . '/..';

/** Load configuration (config/config.php; example config only when running tests). */
function kennel_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $file = kennel_config_file();
    if (!is_file($file)) {
        if (defined('KENNEL_TESTING') || PHP_SAPI === 'cli') {
            $file = KENNEL_ROOT . '/config/config.example.php';
        } else {
            http_response_code(500);
            exit('Configuratie ontbreekt: kopieer config/config.example.php naar config/config.php.');
        }
    }
    $config = require $file;
    return $config;
}

/** Het instellingenbestand: config/config.php, of het pad in KENNEL_CONFIG (tests, bijzondere hostings). */
function kennel_config_file(): string
{
    $env = getenv('KENNEL_CONFIG');
    return is_string($env) && $env !== '' ? $env : KENNEL_ROOT . '/config/config.php';
}

/** Ingesteld? Zo niet, dan toont de site de installatiepagina (bijv. direct na een Git-koppeling). */
function kennel_is_installed(): bool
{
    return is_file(kennel_config_file());
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tel_href(string $phone): string
{
    $p = preg_replace('/[^0-9+]/', '', $phone) ?? '';
    return 'tel:' . $p;
}
