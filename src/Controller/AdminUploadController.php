<?php
declare(strict_types=1);

namespace Kennel\Controller;

use Kennel\Http\Response;
use Kennel\Http\Router;
use Kennel\Media\MediaStore;
use Kennel\Util\Dates;

/** "Foto's toevoegen": the bulk uploader for litters (one file per request). */
final class AdminUploadController extends AdminBase
{
    public function register(Router $r): void
    {
        $r->get('/beheer/fotos', $this->guard(fn() => $this->form()));
        $r->post('/beheer/fotos/upload', $this->guard(fn() => $this->upload(), true));
    }

    private function form(): Response
    {
        $litters = $this->app->litters()->all(true);
        $chosen = (string) ($_GET['nest'] ?? '');
        if ($chosen === '' || !$this->app->litters()->find($chosen)) {
            $chosen = $this->app->litters()->current()['slug'] ?? ($litters[0]['slug'] ?? '');
        }
        $r = $this->render('admin/upload', ['litters' => $litters, 'chosen' => $chosen, 'today' => Dates::today(), 'scripts' => ['/assets/js/uploader.js']], "Foto's toevoegen");
        return $r;
    }

    private function upload(): Response
    {
        $slug = $this->post('litter');
        $date = $this->post('date');
        if (!$this->app->litters()->find($slug)) {
            return Response::json(['error' => 'Kies eerst een nest.'], 400);
        }
        if (!Dates::isValid($date)) {
            return Response::json(['error' => 'Kies een geldige datum.'], 400);
        }
        if (Dates::isFuture($date)) {
            return Response::json(['error' => 'Deze datum ligt in de toekomst. Kies de dag waarop de foto is gemaakt.'], 400);
        }
        [$ids, $errors] = $this->storeUploads('photo', 'litters', $slug);
        if (!$ids) {
            $msg = $errors ? preg_replace('/^.*?: /', '', $errors[0]) : 'Er is geen foto ontvangen.';
            return Response::json(['error' => $msg], 400);
        }
        foreach ($ids as $id) {
            $this->app->litters()->addPhoto($slug, $date, $id);
        }
        return Response::json(['ok' => true, 'id' => $ids[0], 'thumb' => MediaStore::url('litters', $slug, $ids[0], 's')]);
    }
}
