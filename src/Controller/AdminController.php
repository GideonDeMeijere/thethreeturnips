<?php
declare(strict_types=1);

namespace Kennel\Controller;

use Kennel\Auth\Csrf;
use Kennel\Http\Response;
use Kennel\Http\Router;
use Kennel\Media\MediaStore;

/** Login, dashboard, texts. */
final class AdminController extends AdminBase
{
    public function register(Router $r): void
    {
        $r->get('/beheer/inloggen', fn() => $this->loginForm());
        $r->post('/beheer/inloggen', fn() => $this->login());
        $r->post('/beheer/uitloggen', $this->guard(fn() => $this->logout()));
        $r->get('/beheer', $this->guard(fn() => $this->dashboard()));
        $r->get('/beheer/teksten', $this->guard(fn() => $this->texts()));
        $r->post('/beheer/teksten', $this->guard(fn() => $this->saveTexts()));
        $r->post('/beheer/teksten/hero', $this->guard(fn() => $this->uploadSite('hero')));
        $r->post('/beheer/teksten/fotos', $this->guard(fn() => $this->uploadSite('about')));
        $r->get('/beheer/backup', $this->guard(fn() => $this->backup()));
        $r->post('/beheer/teksten/foto/{id}/verwijder', $this->guard(fn(array $p) => $this->removeAboutPhoto($p['id'])));
    }

    private function loginForm(string $error = '', int $status = 200): Response
    {
        $this->boot();
        if ($this->app->auth()->check()) {
            return Response::redirect('/beheer');
        }
        return $this->render('admin/login', ['error' => $error, 'user' => $this->post('user')], 'Inloggen', $status);
    }

    private function login(): Response
    {
        $this->boot();
        if (!Csrf::verify($_POST['csrf'] ?? null)) {
            return $this->loginForm('Deze pagina was verlopen. Probeer het nog eens.', 400);
        }
        $result = $this->app->auth()->attempt($this->post('user'), $this->post('pass'), $this->ip());
        return match ($result) {
            'ok' => Response::redirect('/beheer'),
            'blocked' => $this->loginForm('Te veel pogingen. Probeer het over 15 minuten opnieuw.', 429),
            default => $this->loginForm('Gebruikersnaam of wachtwoord klopt niet.', 401),
        };
    }

    private function logout(): Response
    {
        $this->app->auth()->logout();
        return Response::redirect('/beheer/inloggen');
    }

    private function dashboard(): Response
    {
        $this->app->trash()->purge();
        return $this->render('admin/dashboard', ['currents' => $this->app->litters()->currents()], 'Beheer');
    }

    private function texts(array $errors = []): Response
    {
        return $this->render('admin/texts', ['site' => $this->app->site()->get(), 'errors' => $errors], 'Teksten');
    }

    private function saveTexts(): Response
    {
        $email = trim($this->post('email'));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->texts(['Het e-mailadres klopt niet.']);
        }
        $this->app->site()->save([
            'home' => ['intro' => $this->post('intro')],
            'about' => ['text' => $this->post('about')],
            'contact' => ['phone' => trim($this->post('phone')), 'email' => $email, 'place' => trim($this->post('place')), 'puppy_text' => $this->post('puppy_text')],
        ] + $this->infoTexts());
        $this->flash('✔ Teksten opgeslagen');
        return Response::redirect('/beheer/teksten');
    }

    /** Teksten van Rasinformatie, Gezondheid en Herplaatsers; alleen wat in het formulier stond (niets wordt per ongeluk leeggemaakt). */
    private function infoTexts(): array
    {
        $out = [];
        foreach (array_keys(\Kennel\Content\InfoPages::texts()) as $key) {
            if (isset($_POST["info_$key"])) {
                $out['info'][$key] = $this->post("info_$key");
            }
        }
        if (isset($_POST['rehome_text'])) {
            $out['rehome']['text'] = $this->post('rehome_text');
        }
        return $out;
    }

    /** Hero (replaces the old one) or an extra 'Over ons' photo; JSON when ajax=1. */
    private function uploadSite(string $which): Response
    {
        [$ids, $errors] = $this->storeUploads('photo', 'site', 'site');
        if ($ids) {
            $site = $this->app->site()->get();
            if ($which === 'hero') {
                $new = $ids[count($ids) - 1];
                foreach (array_merge($site['home']['hero'] ? [$site['home']['hero']] : [], array_slice($ids, 0, -1)) as $old) {
                    $this->app->media()->remove('site', 'site', $old, $this->app->trash(), ['title' => 'Grote foto homepage', 'hero' => true]);
                }
                $this->app->site()->save(['home' => ['hero' => $new]]);
            } else {
                $this->app->site()->save(['about' => ['photos' => array_merge($site['about']['photos'], $ids)]]);
            }
        }
        if ($this->isAjax()) {
            return $ids ? Response::json(['ok' => true, 'id' => $ids[0], 'thumb' => MediaStore::url('site', 'site', $ids[0], 's')])
                : Response::json(['error' => $errors ? preg_replace('/^.*?: /', '', $errors[0]) : 'Er is geen foto gekozen.'], 400);
        }
        $this->flash($errors ? 'Niet gelukt: ' . implode(' · ', $errors) : '✔ Foto opgeslagen');
        return Response::redirect('/beheer/teksten');
    }

    private function removeAboutPhoto(string $id): Response
    {
        $site = $this->app->site()->get();
        $this->app->media()->remove('site', 'site', $id, $this->app->trash(), ['title' => 'Foto bij Over ons', 'about' => true]);
        $this->app->site()->save(['about' => ['photos' => array_values(array_filter($site['about']['photos'], fn($x) => $x !== $id))]]);
        $this->flash('✔ Foto verwijderd. U kunt hem 30 dagen terugzetten via de prullenbak.');
        return Response::redirect('/beheer/teksten');
    }

    private function backup(): Response
    {
        if (!class_exists(\ZipArchive::class)) {
            $this->flash('Back-up maken is op deze server niet mogelijk; vraag uw helper.');
            return Response::redirect('/beheer');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'ktb');
        \Kennel\Backup::zip($this->app->dataDir(), $tmp, false, $this->app->store());
        register_shutdown_function(static fn() => @unlink($tmp));
        return new Response(200, '', [
            'Content-Type: application/zip',
            'Content-Length: ' . filesize($tmp),
            'Content-Disposition: attachment; filename="threeturnips-backup-' . date('Y-m-d') . '.zip"',
            'Cache-Control: no-store',
        ], $tmp);
    }
}
