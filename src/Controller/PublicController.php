<?php
declare(strict_types=1);

namespace Kennel\Controller;

use Kennel\App;
use Kennel\Content\Breeds;
use Kennel\Content\InfoPages;
use Kennel\Http\Response;
use Kennel\Http\Router;
use Kennel\Media\MediaStore;
use Kennel\View\Markup;

final class PublicController
{
    public function __construct(private App $app)
    {
    }

    public function register(Router $r): void
    {
        $r->get('/', fn() => $this->home());
        $r->get('/honden', fn() => $this->dogs(null));
        foreach (Breeds::PAGES as $page => $breed) {
            $r->get("/honden/$page", fn() => $this->dogs($page));
        }
        $r->get('/honden/{slug}', fn(array $p) => $this->dog($p['slug']));
        $r->get('/nesten', fn() => $this->litters());
        $r->get('/nesten/{slug}', fn(array $p) => $this->litter($p['slug']));
        $r->get('/over-ons', fn() => $this->about());
        $r->get('/over-ons/herplaatsers', fn() => $this->rehomes());
        $r->get('/over-ons/herplaatsers/{slug}', fn(array $p) => $this->dog($p['slug'], true));
        foreach (InfoPages::nodes() as $url => $node) {
            $r->get($url, fn() => isset($node['key']) ? $this->info($url) : $this->infoSection($url));
        }
        foreach (InfoPages::MOVED as $from => $to) {
            $r->get($from, fn() => Response::redirect($to, 301));
        }
        $r->get('/contact', fn() => $this->contact());
    }

    private function page(string $tpl, string $title, string $active, array $vars = [], string $description = '', ?string $ogImage = null): Response
    {
        $site = $this->app->site()->get();
        $vars += [
            'app' => $this->app,
            'site' => $site,
            'title' => $title,
            'active' => $active,
            'description' => $description !== '' ? $description : 'Kennel Of The Three Turnip\'s – fokker van dalmatiërs en whippets.',
            'ogImage' => $ogImage ?? '/assets/img/logo-1966b-delen.jpg',
        ];
        return Response::html($this->app->view()->render("public/$tpl", $vars, 'layout-public'));
    }

    private function home(): Response
    {
        $site = $this->app->site()->get();
        $currents = array_map(fn($l) => ['litter' => $l, 'latest' => $this->app->litters()->latestPhotos($l, 6), 'parents' => $this->parents($l)],
            $this->app->litters()->currents());
        return $this->page('home', 'Home', 'home', [
            'currents' => $currents,
            'dogs' => $this->app->dogs()->all(),
        ], self::summary($site['home']['intro']));
    }

    /** Onze honden: alle honden, of (met $page) alleen de dalmatiërs of de whippets. */
    private function dogs(?string $page): Response
    {
        $breed = $page ? Breeds::PAGES[$page] : null;
        $groups = ['Dalmatiërs' => [], 'Whippets' => [], 'Uit het verleden' => []];
        foreach ($this->app->dogs()->all() as $d) {
            if ($breed !== null && $d['breed'] !== $breed) {
                continue;
            }
            if ($d['past'] || $d['breed'] === 'basset') {
                $groups['Uit het verleden'][] = $d;
            } elseif ($d['breed'] === 'dalmatier') {
                $groups['Dalmatiërs'][] = $d;
            } else {
                $groups['Whippets'][] = $d;
            }
        }
        if ($breed !== null) {
            $plural = Breeds::PLURAL[$breed];
            return $this->page('dogs', $plural, 'honden', ['groups' => array_filter($groups), 'chosen' => $page],
                'Maak kennis met onze ' . strtolower($plural) . '.');
        }
        return $this->page('dogs', 'Onze honden', 'honden', ['groups' => array_filter($groups), 'chosen' => null], 'Maak kennis met onze dalmatiërs en whippets.');
    }

    /** Pagina van een eigen hond (/honden/…) of van een herplaatser (/over-ons/herplaatsers/…). */
    private function dog(string $slug, bool $rehome = false): Response
    {
        $dog = $this->app->dogs()->find($slug);
        if (!$dog) {
            return $this->app->notFound();
        }
        if ($dog['rehome'] !== $rehome) {
            return Response::redirect(($dog['rehome'] ? '/over-ons/herplaatsers/' : '/honden/') . $slug, 301);
        }
        if ($rehome) {
            $img = $dog['profile_photo'] ?? ($dog['photos'][0] ?? null);
            return $this->page('dog', $dog['call_name'], 'over-ons', ['dog' => $dog, 'litters' => []],
                trim('Herplaatser ' . $dog['call_name'] . ', ' . Breeds::label($dog['breed'])),
                $img ? MediaStore::url('dogs', $slug, $img, 'l') : null);
        }
        $img = $dog['profile_photo'] ?? ($dog['photos'][0] ?? null);
        $litters = array_values(array_filter($this->app->litters()->all(), fn($l) => $l['mother']['dog'] === $slug || $l['father']['dog'] === $slug));
        return $this->page('dog', $dog['call_name'], 'honden', ['dog' => $dog, 'litters' => $litters],
            trim(Breeds::label($dog['breed']) . ' ' . $dog['call_name'] . ' ' . $dog['registered_name']),
            $img ? MediaStore::url('dogs', $slug, $img, 'l') : null);
    }

    private function litters(): Response
    {
        $all = $this->app->litters()->all();
        $active = array_values(array_filter($all, fn($l) => $l['status'] !== 'geplaatst'));
        $archive = [];
        foreach ($this->app->litters()->byYear() as $year => $ls) {
            $ls = array_values(array_filter($ls, fn($l) => $l['status'] === 'geplaatst'));
            if ($ls) {
                $archive[$year] = $ls;
            }
        }
        return $this->page('litters', 'Nesten', 'nesten', ['current' => $active, 'archive' => $archive], 'Onze actuele en eerdere nesten.');
    }

    private function litter(string $slug): Response
    {
        $l = $this->app->litters()->find($slug);
        if (!$l || $l['hidden']) {
            return $this->app->notFound();
        }
        $days = $this->app->litters()->orderedDays($l);
        $all = ($_GET['dagen'] ?? '') === 'alle';
        $shown = $all ? $days : array_slice($days, 0, 5);
        $cover = $l['cover'] ?? ($this->app->litters()->latestPhotos($l, 1)[0] ?? null);
        $parents = $this->parents($l);
        return $this->page('litter', self::litterTitle($l), 'nesten', [
            'litter' => $l, 'days' => $shown, 'moreDays' => count($days) - count($shown), 'parents' => $parents,
            'photoCount' => $this->app->litters()->photoCount($l),
        ], self::summary($l['text']) ?: self::litterTitle($l), $cover ? MediaStore::url('litters', $slug, $cover, 'l') : null);
    }

    /**
     * Moeder en vader zoals de website ze toont. De moeder is een live koppeling met een eigen teef:
     * altijd haar huidige naam, en "Onbekend" als er geen (bestaande) teef aan het nest gekoppeld is.
     * De vader wordt ingevuld; leeg is ook "Onbekend".
     */
    private function parents(array $l): array
    {
        $dog = $l['mother']['dog'] ? $this->app->dogs()->find($l['mother']['dog']) : null;
        $f = $l['father'];
        return [
            'Moeder' => ['name' => $dog ? $dog['call_name'] : 'Onbekend', 'url' => $dog ? '/honden/' . $dog['slug'] : null, 'registered' => '', 'health' => []],
            'Vader' => ['name' => $f['name'] !== '' ? $f['name'] : 'Onbekend', 'url' => null,
                'registered' => $f['name'] !== '' ? ($f['registered_name'] ?? '') : '', 'health' => $f['name'] !== '' ? ($f['health'] ?? []) : []],
        ];
    }

    private function about(): Response
    {
        $site = $this->app->site()->get();
        return $this->page('about', 'Over ons', 'over-ons', [], self::summary($site['about']['text']));
    }

    private function rehomes(): Response
    {
        $site = $this->app->site()->get();
        $all = $this->app->dogs()->rehomes();
        return $this->page('rehomes', 'Herplaatsers', 'over-ons', [
            'looking' => array_values(array_filter($all, fn($d) => !$d['past'])),
            'placed' => array_values(array_filter($all, fn($d) => $d['past'])),
        ], self::summary($site['rehome']['text']) ?: 'Honden die via ons een nieuw thuis zoeken.');
    }

    /** Overzicht (Rasinformatie, Gezondheid, Gezondheid › Dalmatiër): een kaart per pagina. */
    private function infoSection(string $url): Response
    {
        $node = InfoPages::nodes()[$url];
        $site = $this->app->site()->get();
        $cards = [];
        foreach (array_keys($node['pages']) as $slug) {
            $child = InfoPages::nodes()["$url/$slug"];
            // Samenvatting van de lopende tekst, zonder de tussenkoppen; bij een overzicht zijn eigen inleiding.
            $summary = isset($child['key']) ? self::summary((string) preg_replace('/^##.*$/m', '', $site['info'][$child['key']])) : ($child['intro'] ?? '');
            $cards[] = ['url' => $child['url'], 'title' => $child['long'], 'summary' => $summary];
        }
        return $this->page('info-section', $node['long'], self::infoMenu($url), ['node' => $node, 'cards' => $cards, 'tabs' => InfoPages::tabs($url)], $node['intro'] ?? '');
    }

    private function info(string $url): Response
    {
        $node = InfoPages::nodes()[$url];
        $text = $this->app->site()->get()['info'][$node['key']];
        return $this->page('info', $node['long'], self::infoMenu($url), ['node' => $node, 'text' => $text, 'tabs' => InfoPages::tabs($url)],
            self::summary($text) ?: $node['long'] . ' – ' . reset($node['trail']));
    }

    /** Menu-item van een informatiepagina: het eerste deel van het adres. */
    private static function infoMenu(string $url): string
    {
        return explode('/', $url)[1];
    }

    private function contact(): Response
    {
        return $this->page('contact', 'Contact', 'contact', [], 'Contactgegevens van Kennel Of The Three Turnip\'s.');
    }

    public static function litterTitle(array $l): string
    {
        if ($l['name'] !== '') {
            return $l['name'];
        }
        $d = $l['born'] ?? $l['expected'];
        $months = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
        return Breeds::label($l['breed']) . 'nest ' . ($d ? $months[(int) substr($d, 5, 2) - 1] . ' ' . substr($d, 0, 4) : '');
    }

    private static function summary(string $text): string
    {
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags(Markup::toHtml($text))) ?? '');
        return mb_strlen($plain) > 155 ? mb_substr($plain, 0, 152) . '…' : $plain;
    }
}
