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

const KENNEL_NAME = 'Kennel Of the Three Turnip\'s';
const KENNEL_ROOT = __DIR__ . '/..';

/** Load configuration (config/config.php; example config only when running tests). */
function kennel_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    // KENNEL_CONFIG lets tests (and unusual hostings) point to another config file.
    $env = getenv('KENNEL_CONFIG');
    $file = is_string($env) && $env !== '' && is_file($env) ? $env : KENNEL_ROOT . '/config/config.php';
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

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tel_href(string $phone): string
{
    $p = preg_replace('/[^0-9+]/', '', $phone) ?? '';
    return 'tel:' . $p;
}
