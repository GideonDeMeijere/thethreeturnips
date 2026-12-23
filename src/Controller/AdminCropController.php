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
    /** Vorm van elk vak op de website (zie site.css): fotorijen 3:2, kaarten 4:3, grote foto homepagina 3:2. */
    public const RATIOS = ['3:2' => 1.5, '4:3' => 4 / 3];

    public function register(Router $r): void
    {
        $r->get('/beheer/bijsnijden/{kind}/{slug}/{id}', $this->guard(fn(array $p) => $this->form($p['kind'], $p['slug'], $p['id'])));
        $r->post('/beheer/bijsnijden/{kind}/{slug}/{id}', $this->guard(fn(array $p) => $this->crop($p['kind'], $p['slug'], $p['id'])));
    }

    /**
     * Waar hoort deze foto bij, en in welk vak op de website staat hij? Alleen foto's die echt bij een nest,
     * hond of de site horen kunnen worden bijgesneden. De vorm van het kader volgt uit dat vak.
     * @return ?array{back:string, ratio:string, what:string, where:string}
     */
    private function locate(string $kind, string $slug, string $id): ?array
    {
        if ($this->app->media()->path($kind, $slug, $id, 'l') === null) {
            return null;
        }
        if ($kind === 'litters' && ($l = $this->app->litters()->find($slug)) && ($date = $this->app->litters()->dateOfPhoto($l, $id))) {
            // Zonder gekozen omslagfoto toont de site de nieuwste foto als omslag (templates/public/litters.php).
            $cover = $l['cover'] ?? ($this->app->litters()->latestPhotos($l, 1)[0] ?? null);
            return ['back' => "/beheer/nesten/$slug/fotos#dag-$date", 'what' => PublicController::litterTitle($l)]
                + ($cover === $id
                    ? ['ratio' => '4:3', 'where' => 'Dit is de omslagfoto: zo staat hij op de kaart van het nest in het overzicht van de nesten.']
                    : ['ratio' => '3:2', 'where' => 'Zo staat de foto in de fotorij op de pagina van het nest.']);
        }
        if ($kind === 'dogs' && ($d = $this->app->dogs()->find($slug)) && in_array($id, $d['photos'], true)) {
            // Zonder gekozen profielfoto toont de site de eerste foto (templates/public/dog.php).
            $profile = $d['profile_photo'] ?? ($d['photos'][0] ?? null);
            return ['back' => "/beheer/honden/$slug#fotos", 'what' => $d['call_name']]
                + ($profile === $id
                    ? ['ratio' => '4:3', 'where' => 'Dit is de profielfoto: zo staat hij op de kaart van de hond en bovenaan zijn pagina.']
                    : ['ratio' => '3:2', 'where' => 'Zo staat de foto in de fotorij op de pagina van de hond.']);
        }
        if ($kind === 'site' && $slug === 'site') {
            $site = $this->app->site()->get();
            if ($site['home']['hero'] === $id) {
                return ['back' => '/beheer/teksten', 'ratio' => '3:2', 'what' => 'Grote foto op de homepagina', 'where' => 'Zo staat de foto bovenaan de homepagina.'];
            }
            if (in_array($id, $site['about']['photos'], true)) {
                return ['back' => '/beheer/teksten/over-ons', 'ratio' => '3:2', 'what' => 'Over ons', 'where' => 'Zo staat de foto in de fotorij op de pagina Over ons.'];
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
            'where' => $at['where'],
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
            $new = $this->app->media()->crop($kind, $slug, $id, $num('x'), $num('y'), $num('w'), $num('h'), self::RATIOS[$at['ratio']]);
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
