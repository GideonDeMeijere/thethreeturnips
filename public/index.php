<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Kennel\App;
use Kennel\Http\Response;
use Kennel\Http\SecurityHeaders;

$config = kennel_config();
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

if (!empty($config['force_https']) && !$https) {
    $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
    header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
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
    $response = Response::html('<!doctype html><meta charset="utf-8"><title>Fout</title><p style="font:18px sans-serif;padding:2rem">Er ging iets mis. Probeer het later opnieuw.</p>', 500);
}
foreach (SecurityHeaders::apply($https) as $h) {
    header($h);
}
$response->send($method === 'HEAD');
