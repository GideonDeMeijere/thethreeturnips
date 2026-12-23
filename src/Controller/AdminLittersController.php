<?php
declare(strict_types=1);

namespace Kennel\Controller;

use Kennel\Http\Response;
use Kennel\Util\Dates;
use Kennel\Http\Router;

final class AdminLittersController extends AdminBase
{
    public function register(Router $r): void
    {
        $r->get('/beheer/nesten', $this->guard(fn() => $this->index()));
        $r->get('/beheer/nesten/nieuw', $this->guard(fn() => $this->form(null, ['status' => 'geboren', 'breed' => 'dalmatier'])));
        $r->post('/beheer/nesten/nieuw', $this->guard(fn() => $this->create()));
        $r->get('/beheer/nesten/{slug}', $this->guard(fn(array $p) => $this->edit($p['slug'])));
        $r->post('/beheer/nesten/{slug}', $this->guard(fn(array $p) => $this->update($p['slug'])));
        $r->get('/beheer/nesten/{slug}/fotos', $this->guard(fn(array $p) => $this->photos($p['slug'])));
        $r->post('/beheer/nesten/{slug}/foto/{id}/omslag', $this->guard(fn(array $p) => $this->cover($p['slug'], $p['id'])));
        $r->post('/beheer/nesten/{slug}/foto/{id}/datum', $this->guard(fn(array $p) => $this->movePhoto($p['slug'], $p['id'])));
        $r->post('/beheer/nesten/{slug}/foto/{id}/verwijder', $this->guard(fn(array $p) => $this->removePhoto($p['slug'], $p['id'])));
        $r->post('/beheer/nesten/{slug}/verbergen', $this->guard(fn(array $p) => $this->toggleHidden($p['slug'])));
        $r->get('/beheer/nesten/{slug}/verwijder', $this->guard(fn(array $p) => $this->confirmDelete($p['slug'])));
        $r->post('/beheer/nesten/{slug}/verwijder', $this->guard(fn(array $p) => $this->delete($p['slug'])));
        $r->get('/beheer/prullenbak', $this->guard(fn() => $this->trash()));
        $r->post('/beheer/prullenbak/{entry}/terugzetten', $this->guard(fn(array $p) => $this->restore($p['entry'])));
    }

    private function index(): Response
    {
        $litters = $this->app->litters()->all(true);
        $names = [];
        foreach ($this->app->dogs()->all() as $d) {
            $names[$d['slug']] = $d['call_name'];
        }
        return $this->render('admin/litters', ['litters' => $litters, 'dogNames' => $names], 'Nesten');
    }

    private function form(?array $litter, array $v, array $errors = [], int $status = 200): Response
    {
        $dogs = $this->app->dogs()->all();
        return $this->render('admin/litter-form', ['litter' => $litter, 'v' => $v, 'errors' => $errors,
            'mothers' => array_values(array_filter($dogs, fn($d) => $d['sex'] === 'teef')), 'scripts' => ['/assets/js/litter-form.js', '/assets/js/health-rows.js']],
            $litter ? PublicController::litterTitle($litter) : 'Nieuw nest', $status);
    }

    private function input(): array
    {
        $parent = function (string $k): array {
            $slug = $this->post($k . '_dog');
            $dog = $slug !== '' ? $this->app->dogs()->find($slug) : null;
            // Alleen een live koppeling met een eigen teef; anders onbekend.
            return $dog ? ['dog' => $dog['slug'], 'name' => $dog['call_name']] : ['dog' => null, 'name' => ''];
        };
        $health = [];
        $labels = (array) ($_POST['father_health_label'] ?? []);
        $vals = (array) ($_POST['father_health_value'] ?? []);
        foreach ($labels as $i => $label) {
            $health[] = ['label' => (string) $label, 'value' => (string) ($vals[$i] ?? '')];
        }
        // De vader wordt altijd ingevuld (de kennel heeft alleen teven).
        $father = ['dog' => null, 'name' => trim($this->post('father_name')), 'registered_name' => trim($this->post('father_registered')), 'health' => $health];
        return ['name' => $this->post('name'), 'breed' => $this->post('breed'), 'mother' => $parent('mother'), 'father' => $father,
            'born' => $this->post('born'), 'expected' => $this->post('expected'), 'males' => $this->post('males', '0'), 'females' => $this->post('females', '0'),
            'status' => $this->post('status'), 'text' => $this->post('text'), 'current' => $this->post('current') === '1'];
    }

    private function create(): Response
    {
        $in = $this->input();
        $errors = $this->app->litters()->validate($in);
        if ($errors) {
            return $this->form(null, $in, $errors, 422);
        }
        $l = $this->app->litters()->create($in);
        $this->flash('✔ Nest opgeslagen. U kunt nu foto\'s toevoegen.');
        return Response::redirect('/beheer/nesten/' . $l['slug']);
    }

    private function edit(string $slug): Response
    {
        $l = $this->app->litters()->find($slug);
        return $l ? $this->form($l, $l) : $this->app->notFound();
    }

    private function update(string $slug): Response
    {
        $l = $this->app->litters()->find($slug);
        if (!$l) {
            return $this->app->notFound();
        }
        $in = $this->input();
        $errors = $this->app->litters()->validate($in);
        if ($errors) {
            return $this->form($l, $in + $l, $errors, 422);
        }
        $this->app->litters()->update($slug, fn(array $x) => array_merge($x, $in));
        $this->flash('✔ Nest opgeslagen');
        return Response::redirect('/beheer/nesten/' . $slug);
    }

    private function photos(string $slug, string $error = '', int $status = 200): Response
    {
        $l = $this->app->litters()->find($slug);
        return $l ? $this->render('admin/litter-photos', ['litter' => $l, 'days' => $this->app->litters()->orderedDays($l), 'error' => $error, 'today' => Dates::today(),
            // Zonder gekozen omslag toont de site de nieuwste foto (zie de nestenpagina).
            'cover' => $l['cover'] ?? ($this->app->litters()->latestPhotos($l, 1)[0] ?? null)], "Foto's: " . PublicController::litterTitle($l), $status) : $this->app->notFound();
    }

    private function cover(string $slug, string $id): Response
    {
        $this->app->litters()->update($slug, function (array $l) use ($id) {
            if ($this->app->litters()->dateOfPhoto($l, $id) !== null) {
                $l['cover'] = $id;
            }
            return $l;
        });
        $this->flash('✔ Omslagfoto ingesteld');
        return Response::redirect("/beheer/nesten/$slug/fotos");
    }

    private function movePhoto(string $slug, string $id): Response
    {
        $l = $this->app->litters()->find($slug);
        if (!$l || $this->app->litters()->dateOfPhoto($l, $id) === null) {
            return $this->app->notFound();
        }
        $date = $this->post('date');
        if (!Dates::isValid($date) || Dates::isFuture($date)) {
            return $this->photos($slug, 'Deze datum klopt niet. Kies vandaag of een dag in het verleden.', 422);
        }
        $this->app->litters()->movePhoto($slug, $id, $date);
        $born = $l['born'];
        $day = $born ? Dates::dayNumber($born, $date) : null;
        $this->flash('✔ Datum gewijzigd naar ' . Dates::dutch($date) . ($day ? ' (dag ' . $day . ')' : ''));
        return Response::redirect("/beheer/nesten/$slug/fotos#dag-$date");
    }

    private function removePhoto(string $slug, string $id): Response
    {
        $l = $this->app->litters()->find($slug);
        $date = $l ? $this->app->litters()->dateOfPhoto($l, $id) : null;
        if ($date !== null) {
            $this->app->media()->remove('litters', $slug, $id, $this->app->trash(), ['date' => $date, 'title' => 'Foto van ' . PublicController::litterTitle($l)]);
            $this->app->litters()->removePhoto($slug, $id);
            $this->flash('✔ Foto verwijderd. U kunt hem 30 dagen terugzetten via de prullenbak.');
        }
        return Response::redirect("/beheer/nesten/$slug/fotos#dag-" . ($date ?? ''));
    }

    private function toggleHidden(string $slug): Response
    {
        $l = $this->app->litters()->update($slug, function (array $l) {
            $l['hidden'] = !$l['hidden'];
            return $l;
        });
        if ($l === null) {
            return Response::redirect('/beheer/nesten');
        }
        $this->flash($l['hidden'] ? '✔ Het nest is nu verborgen voor bezoekers' : '✔ Het nest is weer zichtbaar op de website');
        return Response::redirect('/beheer/nesten/' . $slug);
    }

    private function confirmDelete(string $slug): Response
    {
        $l = $this->app->litters()->find($slug);
        return $l ? $this->confirm('Weet u zeker dat u ' . PublicController::litterTitle($l) . ' met alle foto\'s wilt verwijderen?', "/beheer/nesten/$slug/verwijder", "/beheer/nesten/$slug") : $this->app->notFound();
    }

    private function delete(string $slug): Response
    {
        $l = $this->app->litters()->find($slug);
        if ($l) {
            $this->app->store()->detach($this->app->litters()->relPath($slug));
            $this->app->trash()->move('litter', $slug, [$this->app->litters()->filePath($slug), $this->app->media()->dir('litters', $slug)], ['title' => 'Nest: ' . PublicController::litterTitle($l)]);
            @unlink($this->app->litters()->filePath($slug) . '.lock');
            $this->flash('✔ Het nest is verwijderd. U kunt dit 30 dagen terugzetten via de prullenbak.');
        }
        return Response::redirect('/beheer/nesten');
    }

    private function trash(): Response
    {
        $this->app->trash()->purge();
        return $this->render('admin/trash', ['items' => $this->app->trash()->list()], 'Prullenbak');
    }

    private function restore(string $entry): Response
    {
        $peek = $this->app->trash()->get($entry);
        if ($peek === null) {
            return Response::redirect('/beheer/prullenbak');
        }
        if (($peek['kind'] ?? '') === 'photo') {
            $owner = match ($peek['owner_kind'] ?? '') {
                'litters' => $this->app->litters()->find((string) $peek['slug']),
                'dogs' => $this->app->dogs()->find((string) $peek['slug']),
                default => ['site'],
            };
            if ($owner === null) {
                $this->flash(($peek['owner_kind'] === 'dogs' ? 'De hond' : 'Het nest') . ' van deze foto staat zelf ook in de prullenbak. Zet dat eerst terug, daarna deze foto.');
                return Response::redirect('/beheer/prullenbak');
            }
        }
        try {
            $m = $this->app->trash()->restore($entry);
            foreach ($m['files'] ?? [] as $rel) {
                if (preg_match('#^content/[a-z]+/[a-z0-9-]+\.json$#', (string) $rel)) {
                    $this->app->store()->attach((string) $rel); // terug in MySQL (bij bestanden: niets te doen)
                }
            }
        } catch (\RuntimeException) {
            $this->flash('Terugzetten lukt niet. Er staat al iets met dezelfde naam. Geef het nieuwe nest of de nieuwe hond eerst een andere naam, of verwijder die.');
            return Response::redirect('/beheer/prullenbak');
        }
        $note = '';
        if (($m['kind'] ?? '') === 'photo') {
            $id = (string) ($m['id'] ?? '');
            $slug = (string) ($m['slug'] ?? '');
            switch ($m['owner_kind'] ?? '') {
                case 'litters':
                    if ($this->app->litters()->find($slug) && !empty($m['date'])) {
                        $this->app->litters()->addPhoto($slug, (string) $m['date'], $id);
                    } else {
                        $note = ' Het nest bestaat niet meer; zet eerst het nest terug.';
                    }
                    break;
                case 'dogs':
                    if ($this->app->dogs()->find($slug)) {
                        $this->app->dogs()->update($slug, function (array $d) use ($id) {
                            if (!in_array($id, $d['photos'], true)) {
                                $d['photos'][] = $id;
                            }
                            $d['profile_photo'] ??= $id;
                            return $d;
                        });
                    } else {
                        $note = ' De hond bestaat niet meer; zet eerst de hond terug.';
                    }
                    break;
                case 'site':
                    $site = $this->app->site()->get();
                    if (!empty($m['hero'])) {
                        $this->app->site()->save(['home' => ['hero' => $id]]);
                    } elseif (!empty($m['about'])) {
                        $this->app->site()->save(['about' => ['photos' => array_values(array_unique([...$site['about']['photos'], $id]))]]);
                    }
                    break;
            }
        }
        $this->flash('✔ Teruggezet: ' . ($m['title'] ?? 'item') . '.' . $note);
        return Response::redirect('/beheer/prullenbak');
    }
}
