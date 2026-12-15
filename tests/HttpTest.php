<?php
declare(strict_types=1);

use Kennel\App;
use Kennel\Http\Response;
use Kennel\Http\Router;
use Kennel\Http\SecurityHeaders;

function test_router_params_and_404()
{
    $r = new Router(fn() => Response::html('niet gevonden', 404));
    $r->get('/nesten/{slug}', fn(array $p) => Response::html('nest ' . $p['slug']));
    $r->post('/x', fn() => Response::html('post'));
    assert_same('nest abc-2', $r->dispatch('GET', '/nesten/abc-2')->body);
    assert_same(404, $r->dispatch('GET', '/nesten/../x')->status);
    assert_same(404, $r->dispatch('GET', '/nesten/ABC')->status);
    assert_same(404, $r->dispatch('GET', '/onbekend')->status);
    assert_same(404, $r->dispatch('GET', '/x')->status, 'GET on POST route');
    assert_same('post', $r->dispatch('POST', '/x')->body);
    assert_same('nest abc', $r->dispatch('GET', '/nesten/abc/')->body, 'trailing slash');
    assert_same('nest abc', $r->dispatch('HEAD', '/nesten/abc')->body, 'HEAD acts as GET');
}

function test_security_headers()
{
    $h = SecurityHeaders::apply(false);
    assert_true(in_array("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'", $h, true));
    assert_true(in_array('X-Content-Type-Options: nosniff', $h, true));
    assert_true(in_array('Referrer-Policy: strict-origin-when-cross-origin', $h, true));
    assert_same(0, count(array_filter($h, fn($x) => str_starts_with($x, 'Strict-Transport-Security'))));
    assert_true(in_array('Strict-Transport-Security: max-age=31536000', SecurityHeaders::apply(true), true));
}

function test_media_route()
{
    $d = tmp_dir();
    $app = new App(['data_dir' => $d, 'admin_user' => '', 'admin_password_hash' => '', 'base_url' => 'http://x', 'force_https' => false]);
    mkdir("$d/media/litters/nest-a", 0775, true);
    file_put_contents("$d/media/litters/nest-a/0123456789abcdef-l.jpg", 'JPEG');
    $r = $app->handle('GET', '/media/litters/nest-a/0123456789abcdef-l.jpg');
    assert_same(200, $r->status);
    assert_same("$d/media/litters/nest-a/0123456789abcdef-l.jpg", $r->file);
    assert_true(in_array('Cache-Control: public, max-age=31536000, immutable', $r->headers, true));
    assert_same(404, $app->handle('GET', '/media/litters/nest-a/0123456789abcdef-x.jpg')->status);
    assert_same(404, $app->handle('GET', '/media/litters/nest-a/ffffffffffffffff-l.jpg')->status);
    assert_same(404, $app->handle('GET', '/media/state/nest-a/0123456789abcdef-l.jpg')->status);
}
