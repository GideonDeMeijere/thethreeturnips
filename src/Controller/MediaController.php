<?php
declare(strict_types=1);

namespace Kennel\Controller;

use Kennel\App;
use Kennel\Http\Router;
use Kennel\Http\Response;

final class MediaController
{
    public function __construct(private App $app)
    {
    }

    public function register(Router $r): void
    {
        $r->get('/media/{kind}/{slug}/{file}', fn(array $p) => $this->serve($p));
    }

    private function serve(array $p): Response
    {
        if (!preg_match('/^([0-9a-f]{16})-(l|s)\.jpg$/', $p['file'], $m)) {
            return $this->app->notFound();
        }
        $path = $this->app->media()->path($p['kind'], $p['slug'], $m[1], $m[2]);
        return $path ? Response::file($path, 'image/jpeg') : $this->app->notFound();
    }
}
