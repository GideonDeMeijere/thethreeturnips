<?php
declare(strict_types=1);

namespace Kennel\Controller;

use Kennel\Auth\Csrf;
use Kennel\Http\Response;
use Kennel\Http\Router;
use Kennel\Install\Installer;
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
        $r->get('/beheer/teksten', $this->guard(fn() => $this->render('admin/texts', ['parts' => self::textParts()], 'Teksten')));
        foreach (array_keys(self::textParts()) as $part) {
            $r->get("/beheer/teksten/$part", $this->guard(fn() => $this->texts($part)));
        }
        $r->post('/beheer/teksten', $this->guard(fn() => $this->saveTexts()));
        $r->post('/beheer/teksten/hero', $this->guard(fn() => $this->uploadSite('hero')));
        $r->post('/beheer/teksten/fotos', $this->guard(fn() => $this->uploadSite('about')));
        $r->get('/beheer/backup', $this->guard(fn() => $this->backup()));
        $r->get('/beheer/controle', $this->guard(fn() => $this->render('admin/check', ['checks' => $this->systemChecks()], 'Controle')));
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

    /**
     * Wat de hosting toestaat voor foto's: zo is te zien waarom uploaden misgaat.
     * @return array<int, array{0:string, 1:bool, 2:string}> [onderdeel, in orde, uitleg]
     */
    private function systemChecks(): array
    {
        $data = $this->app->dataDir();
        $files = $this->app->filesDir();
        $out = [];
        $out[] = ['PHP-versie', PHP_VERSION_ID >= 80100, PHP_VERSION];
        $out[] = ['Fotobewerking (GD)', function_exists('imagecreatefromstring') && function_exists('imagejpeg'), function_exists('gd_info') ? (string) (gd_info()['GD Version'] ?? 'aanwezig') : 'ontbreekt: zet in Plesk bij PHP-instellingen de extensie "gd" aan'];
        $out[] = ['Datamap', is_dir($data) && is_writable($data), $data . (is_dir($data) ? (is_writable($data) ? ' (schrijfbaar)' : ' (niet schrijfbaar)') : ' (bestaat niet)')];
        $out[] = ['Map voor foto\'s', is_dir($files) && is_writable($files), $files . (is_dir($files) ? (is_writable($files) ? ' (schrijfbaar)' : ' (niet schrijfbaar)') : ' (bestaat niet)')];
        $doc = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        $public = Installer::webrootIsPublic(KENNEL_ROOT, $doc);
        $out[] = ['Webmap', $public, $doc . ($public ? ' (alleen public/ is bereikbaar)' : ' – veiliger is de map public/: in Plesk bij Hostinginstellingen › Documenthoofdmap')];
        foreach (['memory_limit', 'post_max_size', 'upload_max_filesize', 'open_basedir'] as $k) {
            $out[] = [$k, true, (string) ini_get($k) ?: '(niet ingesteld)'];
        }
        // Echte proef: een kleine foto maken, opslaan en weer weghalen.
        try {
            if (!function_exists('imagecreatetruecolor')) {
                throw new \RuntimeException('GD ontbreekt');
            }
            $im = imagecreatetruecolor(40, 30);
            ob_start();
            imagejpeg($im);
            $jpg = (string) ob_get_clean();
            $id = $this->app->media()->storeBytes('site', 'proef', $jpg);
            $dir = $this->app->media()->dir('site', 'proef');
            @unlink("$dir/$id-l.jpg");
            @unlink("$dir/$id-s.jpg");
            @rmdir($dir);
            $out[] = ['Proeffoto opslaan', true, 'gelukt'];
        } catch (\Throwable $e) {
            $out[] = ['Proeffoto opslaan', false, $e->getMessage()];
        }
        return $out;
    }

    private function dashboard(): Response
    {
        $this->app->trash()->purge();
        return $this->render('admin/dashboard', ['currents' => $this->app->litters()->currents()], 'Beheer');
    }

    /**
     * De onderdelen van Teksten: elk een eigen pagina met alleen zijn eigen vakken.
     * @return array<string, array{group:string, title:string, view:string, fields:array}>
     */
    public static function textParts(): array
    {
        $parts = [
            'home' => ['group' => "Pagina's", 'title' => 'Homepagina', 'view' => '/', 'fields' => [['intro', 'Welkomsttekst', 'home.intro', 8]]],
            'over-ons' => ['group' => "Pagina's", 'title' => 'Over ons', 'view' => '/over-ons', 'fields' => [['about', 'Tekst', 'about.text', 14]], 'photos' => true],
            'contact' => ['group' => "Pagina's", 'title' => 'Contact', 'view' => '/contact', 'fields' => [
                ['phone', 'Telefoonnummer', 'contact.phone', 0], ['email', 'E-mailadres', 'contact.email', 0], ['street', 'Straat en huisnummer', 'contact.street', 0], ['postcode', 'Postcode', 'contact.postcode', 0], ['place', 'Plaats', 'contact.place', 0],
                ['puppy_text', 'Tekst "Interesse in een pup?"', 'contact.puppy_text', 6]]],
        ];
        foreach (\Kennel\Content\InfoPages::texts() as $key => $page) {
            // Bijv. "Dalmatiër › Gezondheid › HD (heupdysplasie)", in de groep Rasinformatie.
            $trail = array_values($page['trail']);
            $trail = count($trail) > 1 ? $trail : array_merge($trail, [$page['title']]);
            // Laatste deel: "Rasinformatie" voor de pagina van het ras zelf, anders de korte naam (of "HD (heupdysplasie)").
            $last = $page['tab'] ?? (str_starts_with($page['long'], $page['title'] . ' (') ? $page['long'] : $page['title']);
            $parts[str_replace('_', '-', $key)] = ['group' => $trail[0], 'title' => implode(' › ', array_merge(array_slice($trail, 1), [$last])),
                'view' => $page['url'], 'fields' => [["info_$key", 'Tekst', "info.$key", 18]]];
        }
        return $parts;
    }

    private function texts(string $part, array $errors = []): Response
    {
        return $this->render('admin/text-form', ['part' => $part, 'p' => self::textParts()[$part], 'site' => $this->app->site()->get(), 'errors' => $errors],
            self::textParts()[$part]['title']);
    }

    /** Slaat op wat in het formulier stond (een onderdeel, of alles tegelijk); niets anders wordt leeggemaakt. */
    private function saveTexts(): Response
    {
        $part = $this->post('terug');
        $part = isset(self::textParts()[$part]) ? $part : null;
        $email = trim($this->post('email'));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $part ? $this->texts($part, ['Het e-mailadres klopt niet.']) : Response::redirect('/beheer/teksten/contact');
        }
        $save = [];
        foreach (['intro' => ['home', 'intro'], 'about' => ['about', 'text'], 'phone' => ['contact', 'phone'], 'email' => ['contact', 'email'],
            'street' => ['contact', 'street'], 'postcode' => ['contact', 'postcode'], 'place' => ['contact', 'place'], 'puppy_text' => ['contact', 'puppy_text']] as $field => [$group, $k]) {
            if (isset($_POST[$field])) {
                $save[$group][$k] = match ($field) {
                    'postcode' => \Kennel\Content\SiteRepo::postcode($this->post($field)),
                    'phone', 'email', 'street', 'place' => trim($this->post($field)),
                    default => $this->post($field),
                };
            }
        }
        $this->app->site()->save($save + $this->infoTexts());
        $this->flash($part ? '✔ Tekst opgeslagen' : '✔ Teksten opgeslagen');
        return Response::redirect($part ? "/beheer/teksten/$part" : '/beheer/teksten');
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
        return Response::redirect('/beheer/teksten/over-ons');
    }

    private function removeAboutPhoto(string $id): Response
    {
        $site = $this->app->site()->get();
        $this->app->media()->remove('site', 'site', $id, $this->app->trash(), ['title' => 'Foto bij Over ons', 'about' => true]);
        $this->app->site()->save(['about' => ['photos' => array_values(array_filter($site['about']['photos'], fn($x) => $x !== $id))]]);
        $this->flash('✔ Foto verwijderd. U kunt hem 30 dagen terugzetten via de prullenbak.');
        return Response::redirect('/beheer/teksten/over-ons');
    }

    private function backup(): Response
    {
        if (!class_exists(\ZipArchive::class)) {
            $this->flash('Back-up maken is op deze server niet mogelijk; vraag uw helper.');
            return Response::redirect('/beheer');
        }
        // Klaarzetten in de eigen map van de website: de tijdelijke map van de hosting kan gedeeld of afgesloten zijn.
        $dir = $this->app->filesDir() . '/state';
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        foreach (glob("$dir/backup-*.tmp") ?: [] as $old) {
            if (filemtime($old) < time() - 3600) {
                @unlink($old); // blijven liggen na een afgebroken download
            }
        }
        $tmp = "$dir/backup-" . bin2hex(random_bytes(8)) . '.tmp';
        \Kennel\Backup::zip($this->app->filesDir(), $tmp, false, $this->app->store());
        register_shutdown_function(static fn() => @unlink($tmp));
        return new Response(200, '', [
            'Content-Type: application/zip',
            'Content-Length: ' . filesize($tmp),
            'Content-Disposition: attachment; filename="threeturnips-backup-' . date('Y-m-d') . '.zip"',
            'Cache-Control: no-store',
        ], $tmp);
    }
}
