<?php
declare(strict_types=1);

// Technische meldingen horen in het foutenlogboek, nooit op de site. In dat logboek komen geen
// waarden van functies te staan (daar kan een wachtwoord tussen zitten), en de PHP-versie blijft binnen.
ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');
header_remove('X-Powered-By');

require __DIR__ . '/../src/bootstrap.php';

use Kennel\App;
use Kennel\Http\HttpsRedirect;
use Kennel\Install\Installer;
use Kennel\Http\Response;
use Kennel\Http\SecurityHeaders;

$path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

// Static files when running with the PHP built-in server.
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path) && !str_ends_with($path, '.php')) {
    return false;
}

// Nog niet ingesteld (bijvoorbeeld net via Git op de hosting gezet): de beveiligde installatiepagina.
if (!kennel_is_installed()) {
    $installer = new Installer(KENNEL_ROOT, kennel_config_file(), KENNEL_ROOT . '/data');
    try {
        $response = $installer->handle($method, $path, $_POST, $_SERVER);
    } catch (Throwable $e) {
        error_log((string) $e);
        $response = Response::html(HttpsRedirect::errorPage(), 500);
    }
    foreach (SecurityHeaders::apply($https) as $h) {
        header($h);
    }
    $response->send($method === 'HEAD');
    return;
}

$config = kennel_config();
if (!empty($config['force_https']) && !$https) {
    header('Location: ' . HttpsRedirect::target($config, (string) ($_SERVER['REQUEST_URI'] ?? '/'), (string) ($_SERVER['HTTP_HOST'] ?? '')), true, 301);
    exit;
}

$app = new App($config);
try {
    $response = $app->handle($method, $path);
} catch (Throwable $e) {
    error_log((string) $e);
    $response = Response::html(HttpsRedirect::errorPage(), 500);
}
foreach (SecurityHeaders::apply($https) as $h) {
    header($h);
}
$response->send($method === 'HEAD');
