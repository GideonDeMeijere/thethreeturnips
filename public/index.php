<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Kennel\App;
use Kennel\Http\HttpsRedirect;
use Kennel\Http\Response;
use Kennel\Http\SecurityHeaders;

$config = kennel_config();
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

if (!empty($config['force_https']) && !$https) {
    header('Location: ' . HttpsRedirect::target($config, (string) ($_SERVER['REQUEST_URI'] ?? '/'), (string) ($_SERVER['HTTP_HOST'] ?? '')), true, 301);
    exit;
}

$path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Static files when running with the PHP built-in server.
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path) && !str_ends_with($path, '.php')) {
    return false;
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
