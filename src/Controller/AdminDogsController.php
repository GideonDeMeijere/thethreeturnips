<?php
declare(strict_types=1);

namespace Kennel\Controller;

use Kennel\Content\Breeds;
use Kennel\Content\DogRepo;
use Kennel\Http\Response;
use Kennel\Http\Router;
use Kennel\Media\MediaStore;

final class AdminDogsController extends AdminBase
{
    /** Gezondheid bij een nieuwe hond of een nieuw nest (vader); meer regels kunnen erbij met "+ Regel toevoegen". */
    public const HEALTH_DEFAULTS = [['label' => 'HD', 'value' => 'A'], ['label' => 'Gehoor (BAER)', 'value' => 'Tweezijdig horend']];

    public function register(Router $r): void
    {
        $r->get('/beheer/honden', $this->guard(fn() => $this->index()));
        $r->get('/beheer/herplaatsers', $this->guard(fn() => $this->render('admin/rehomes',
            ['dogs' => $this->app->dogs()->rehomes(), 'text' => $this->app->site()->get()['rehome']['text']], 'Herplaatsers')));
        $r->post('/beheer/herplaatsers/tekst', $this->guard(function () {
            $this->app->site()->save(['rehome' => ['text' => $this->post('rehome_text')]]);
            $this->flash('✔ Tekst opgeslagen');
            return Response::redirect('/beheer/herplaatsers');
        }));
        $r->get('/beheer/honden/nieuw', $this->guard(fn() => $this->form(null, self::blank($_GET['ras'] ?? 'dalmatier', ($_GET['soort'] ?? '') === 'herplaatser'))));
        $r->post('/beheer/honden/nieuw', $this->guard(fn() => $this->create()));
        $r->get('/beheer/honden/{slug}', $this->guard(fn(array $p) => $this->edit($p['slug'])));
        $r->post('/beheer/honden/{slug}', $this->guard(fn(array $p) => $this->update($p['slug'])));
        $r->post('/beheer/honden/{slug}/foto', $this->guard(fn(array $p) => $this->upload($p['slug'])));
        $r->post('/beheer/honden/{slug}/foto/{id}/profiel', $this->guard(fn(array $p) => $this->setProfile($p['slug'], $p['id'])));
        $r->post('/beheer/honden/{slug}/foto/{id}/verwijder', $this->guard(fn(array $p) => $this->removePhoto($p['slug'], $p['id'])));
        $r->post('/beheer/honden/{slug}/nest', $this->guard(fn(array $p) => $this->linkLitter($p['slug'])));
        $r->post('/beheer/honden/{slug}/nest/{litter}/los', $this->guard(fn(array $p) => $this->unlinkLitter($p['slug'], $p['litter'])));
        $r->get('/beheer/honden/{slug}/verwijder', $this->guard(fn(array $p) => $this->confirmDelete($p['slug'])));
        $r->post('/beheer/honden/{slug}/verwijder', $this->guard(fn(array $p) => $this->delete($p['slug'])));
    }

    private function index(): Response
    {
        return $this->render('admin/dogs', ['dogs' => $this->app->dogs()->all()], 'Honden');
    }

    private function form(?array $dog, array $values, array $errors = [], int $status = 200): Response
    {
        $linked = $others = [];
        $names = [];
        foreach ($this->app->dogs()->all() as $d) {
            $names[$d['slug']] = $d['call_name'];
        }
        if ($dog) {
            foreach ($this->app->litters()->all(true) as $l) {
                if ($l['mother']['dog'] === $dog['slug'] || $l['father']['dog'] === $dog['slug']) {
                    $linked[] = $l;
                } else {
                    $others[] = $l;
                }
            }
        }
        return $this->render('admin/dog-form', ['dog' => $dog, 'v' => $values, 'errors' => $errors, 'linked' => $linked, 'others' => $others, 'dogNames' => $names,
            'scripts' => empty($values['rehome']) ? ['/assets/js/dog-form.js', '/assets/js/health-rows.js'] : ['/assets/js/health-rows.js']],
            $dog ? $dog['call_name'] : 'Nieuwe hond', $status);
    }

    private function input(): array
    {
        $health = [];
        $labels = (array) ($_POST['health_label'] ?? []);
        $vals = (array) ($_POST['health_value'] ?? []);
        foreach ($labels as $i => $label) {
            $health[] = ['label' => (string) $label, 'value' => (string) ($vals[$i] ?? '')];
        }
        // Onze eigen honden zijn teven met de kennelnaam; een herplaatser kan reu of teef zijn, met zijn eigen stamboomnaam.
        $rehome = $this->post('rehome') === '1';
        return [
            'call_name' => $this->post('call_name'),
            'registered_name' => $rehome ? $this->post('registered_name') : DogRepo::registeredName($this->post('registered_name'), 'teef'),
            'breed' => $this->post('breed'), 'sex' => $rehome ? $this->post('sex') : 'teef', 'born' => $this->post('born'),
            'color' => $this->post('color'), 'health' => $health, 'text' => $this->post('text'), 'past' => $this->post('past') === '1',
            'rehome' => $rehome,
        ];
    }

    /** Maak deze hond de moeder van een bestaand nest (zo komt het nest op de pagina van de hond). */
    private function linkLitter(string $slug): Response
    {
        $dog = $this->app->dogs()->find($slug);
        $litter = $dog ? $this->app->litters()->find($this->post('litter')) : null;
        if (!$dog || !$litter) {
            return $this->app->notFound();
        }
        $this->app->litters()->update($litter['slug'], fn($l) => ['mother' => ['dog' => $dog['slug'], 'name' => $dog['call_name']]] + $l);
        $this->flash('✔ Nest gekoppeld: ' . PublicController::litterTitle($litter) . '.');
        return Response::redirect("/beheer/honden/$slug#nesten");
    }

    /** Haal de koppeling weg; de naam van de hond blijft bij het nest staan. */
    private function unlinkLitter(string $slug, string $litterSlug): Response
    {
        $dog = $this->app->dogs()->find($slug);
        $litter = $dog ? $this->app->litters()->find($litterSlug) : null;
        if (!$dog || !$litter) {
            return $this->app->notFound();
        }
        $this->app->litters()->update($litter['slug'], function ($l) use ($slug, $dog) {
            foreach (['mother', 'father'] as $k) {
                if ($l[$k]['dog'] === $slug) {
                    // Live koppeling: los is los; de website toont dan "Onbekend".
                    $l[$k] = ['dog' => null, 'name' => ''] + $l[$k];
                }
            }
            return $l;
        });
        $this->flash('✔ Nest losgekoppeld.');
        return Response::redirect("/beheer/honden/$slug#nesten");
    }

    private function create(): Response
    {
        $in = $this->input();
        $errors = $this->app->dogs()->validate($in);
        if ($errors) {
            return $this->form(null, $in, $errors, 422);
        }
        $dog = $this->app->dogs()->create($in);
        $this->flash(($dog['rehome'] ? '✔ Herplaatser' : '✔ Hond') . ' opgeslagen. U kunt nu foto\'s toevoegen.');
        return Response::redirect('/beheer/honden/' . $dog['slug']);
    }

    private function edit(string $slug): Response
    {
        $dog = $this->app->dogs()->find($slug);
        return $dog ? $this->form($dog, $dog) : $this->app->notFound();
    }

    private function update(string $slug): Response
    {
        $dog = $this->app->dogs()->find($slug);
        if (!$dog) {
            return $this->app->notFound();
        }
        $in = $this->input();
        $errors = $this->app->dogs()->validate($in);
        if ($errors) {
            return $this->form($dog, $in + $dog, $errors, 422);
        }
        $in['rehome'] = $dog['rehome']; // een hond wordt niet stilletjes herplaatser (of andersom)
        if (!$dog['rehome']) {
            $in['sex'] = 'teef';
        }
        $this->app->dogs()->update($slug, fn(array $d) => array_merge($d, $in));
        $this->flash($dog['rehome'] ? '✔ Herplaatser opgeslagen' : '✔ Hond opgeslagen');
        return Response::redirect('/beheer/honden/' . $slug);
    }

    private function upload(string $slug): Response
    {
        if (!$this->app->dogs()->find($slug)) {
            return $this->isAjax() ? Response::json(['error' => 'Deze hond bestaat niet meer.'], 404) : $this->app->notFound();
        }
        [$ids, $errors] = $this->storeUploads('photo', 'dogs', $slug);
        if ($ids) {
            $this->app->dogs()->update($slug, function (array $d) use ($ids) {
                $d['photos'] = array_merge($d['photos'], $ids);
                $d['profile_photo'] ??= $ids[0];
                return $d;
            });
        }
        if ($this->isAjax()) {
            return $ids ? Response::json(['ok' => true, 'id' => $ids[0], 'thumb' => MediaStore::url('dogs', $slug, $ids[0], 's')])
                : Response::json(['error' => $errors ? preg_replace('/^.*?: /', '', $errors[0]) : 'Er is geen foto gekozen.'], 400);
        }
        if ($errors) {
            $this->flash(($ids ? '✔ ' . count($ids) . " foto('s) toegevoegd. " : '') . 'Niet gelukt: ' . implode(' · ', $errors));
        } else {
            $this->flash($ids ? '✔ ' . count($ids) . ' ' . (count($ids) === 1 ? 'foto' : "foto's") . ' toegevoegd' : 'Kies eerst één of meer foto\'s.');
        }
        return Response::redirect("/beheer/honden/$slug#fotos");
    }

    private function setProfile(string $slug, string $id): Response
    {
        $this->app->dogs()->update($slug, function (array $d) use ($id) {
            if (in_array($id, $d['photos'], true)) {
                $d['profile_photo'] = $id;
            }
            return $d;
        });
        $this->flash('✔ Profielfoto ingesteld');
        return Response::redirect("/beheer/honden/$slug#fotos");
    }

    private function removePhoto(string $slug, string $id): Response
    {
        $dog = $this->app->dogs()->find($slug);
        if (!$dog || !in_array($id, $dog['photos'], true)) {
            return Response::redirect("/beheer/honden/$slug#fotos");
        }
        $this->app->media()->remove('dogs', $slug, $id, $this->app->trash(), ['title' => 'Foto van ' . $dog['call_name']]);
        $this->app->dogs()->update($slug, function (array $d) use ($id) {
            $d['photos'] = array_values(array_filter($d['photos'], fn($x) => $x !== $id));
            if ($d['profile_photo'] === $id) {
                $d['profile_photo'] = $d['photos'][0] ?? null;
            }
            return $d;
        });
        $this->flash('✔ Foto verwijderd. U kunt hem 30 dagen terugzetten via de prullenbak.');
        return Response::redirect("/beheer/honden/$slug#fotos");
    }

    private function confirmDelete(string $slug): Response
    {
        $dog = $this->app->dogs()->find($slug);
        return $dog ? $this->confirm('Weet u zeker dat u ' . $dog['call_name'] . ' met alle foto\'s wilt verwijderen?', "/beheer/honden/$slug/verwijder", "/beheer/honden/$slug") : $this->app->notFound();
    }

    private function delete(string $slug): Response
    {
        $dog = $this->app->dogs()->find($slug);
        if ($dog) {
            $this->app->store()->detach($this->app->dogs()->relPath($slug));
            $this->app->trash()->move('dog', $slug, [$this->app->dogs()->filePath($slug), $this->app->media()->dir('dogs', $slug)], ['title' => 'Hond: ' . $dog['call_name']]);
            @unlink($this->app->dogs()->filePath($slug) . '.lock');
            $this->flash('✔ ' . $dog['call_name'] . ' is verwijderd. U kunt dit 30 dagen terugzetten via de prullenbak.');
        }
        return Response::redirect($dog && $dog['rehome'] ? '/beheer/herplaatsers' : '/beheer/honden');
    }

    public static function blank(string $breed, bool $rehome = false): array
    {
        $breed = isset(Breeds::BREEDS[$breed]) ? $breed : 'dalmatier';
        return DogRepo::normalize(['breed' => $breed, 'sex' => $rehome ? '' : 'teef', 'rehome' => $rehome,
            'health' => self::HEALTH_DEFAULTS]);
    }
}
