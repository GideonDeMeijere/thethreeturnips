<?php
declare(strict_types=1);

namespace Kennel\Controller;

use Kennel\Http\Response;
use Kennel\Http\Router;
use Kennel\Media\ImageRejected;
use Kennel\Media\MediaStore;

/** Foto's bijsnijden na het uploaden: /beheer/bijsnijden/<litters|dogs|site>/<naam>/<id>. */
final class AdminCropController extends AdminBase
{
    public const RATIOS = ['3:2' => 'Nestfoto (3:2)', '4:3' => 'Hondenkaart (4:3)', '16:9' => 'Breed, homepagina (16:9)', '1:1' => 'Vierkant', 'vrij' => 'Vrij'];

    public function register(Router $r): void
    {
        $r->get('/beheer/bijsnijden/{kind}/{slug}/{id}', $this->guard(fn(array $p) => $this->form($p['kind'], $p['slug'], $p['id'])));
        $r->post('/beheer/bijsnijden/{kind}/{slug}/{id}', $this->guard(fn(array $p) => $this->crop($p['kind'], $p['slug'], $p['id'])));
    }

    /**
     * Waar hoort deze foto bij? Alleen foto's die echt bij een nest, hond of de site horen kunnen worden bijgesneden.
     * @return ?array{back:string, ratio:string, what:string}
     */
    private function locate(string $kind, string $slug, string $id): ?array
    {
        if ($this->app->media()->path($kind, $slug, $id, 'l') === null) {
            return null;
        }
        if ($kind === 'litters' && ($l = $this->app->litters()->find($slug)) && ($date = $this->app->litters()->dateOfPhoto($l, $id))) {
            return ['back' => "/beheer/nesten/$slug/fotos#dag-$date", 'ratio' => '3:2', 'what' => PublicController::litterTitle($l)];
        }
        if ($kind === 'dogs' && ($d = $this->app->dogs()->find($slug)) && in_array($id, $d['photos'], true)) {
            return ['back' => "/beheer/honden/$slug#fotos", 'ratio' => '4:3', 'what' => $d['call_name']];
        }
        if ($kind === 'site' && $slug === 'site') {
            $site = $this->app->site()->get();
            if ($site['home']['hero'] === $id) {
                return ['back' => '/beheer/teksten', 'ratio' => '16:9', 'what' => 'Grote foto op de homepagina'];
            }
            if (in_array($id, $site['about']['photos'], true)) {
                return ['back' => '/beheer/teksten', 'ratio' => 'vrij', 'what' => 'Over ons'];
            }
        }
        return null;
    }

    private function form(string $kind, string $slug, string $id, ?string $error = null, int $status = 200): Response
    {
        $at = $this->locate($kind, $slug, $id);
        if ($at === null) {
            return $this->app->notFound();
        }
        return $this->render('admin/crop', [
            'action' => "/beheer/bijsnijden/$kind/$slug/$id",
            'src' => MediaStore::url($kind, $slug, $id, 'l'),
            'back' => $at['back'],
            'what' => $at['what'],
            'ratio' => $at['ratio'],
            'error' => $error,
            'scripts' => ['/assets/js/crop.js'],
        ], 'Foto bijsnijden', $status);
    }

    private function crop(string $kind, string $slug, string $id): Response
    {
        $at = $this->locate($kind, $slug, $id);
        if ($at === null) {
            return $this->app->notFound();
        }
        $num = fn(string $k) => is_numeric($this->post($k)) ? (float) $this->post($k) : NAN;
        try {
            $new = $this->app->media()->crop($kind, $slug, $id, $num('x'), $num('y'), $num('w'), $num('h'));
        } catch (\InvalidArgumentException | ImageRejected $e) {
            return $this->form($kind, $slug, $id, $e->getMessage(), 422);
        }
        match ($kind) {
            'litters' => $this->app->litters()->replacePhoto($slug, $id, $new),
            'dogs' => $this->app->dogs()->replacePhoto($slug, $id, $new),
            'site' => $this->app->site()->replacePhoto($id, $new),
        };
        $this->flash('✔ Foto bijgesneden.');
        return Response::redirect($at['back']);
    }
}
