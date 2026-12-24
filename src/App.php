<?php
declare(strict_types=1);

namespace Kennel;

use Kennel\Auth\Auth;
use Kennel\Auth\RateLimiter;
use Kennel\Content\DogRepo;
use Kennel\Content\LitterRepo;
use Kennel\Content\SiteRepo;
use Kennel\Content\Trash;
use Kennel\Controller\MediaController;
use Kennel\Http\Response;
use Kennel\Http\Router;
use Kennel\Media\MediaStore;
use Kennel\Store\DbStore;
use Kennel\Store\JsonStore;
use Kennel\Store\Store;
use Kennel\View\View;

/** Small service container + request entry point. */
final class App
{
    private array $services = [];
    public string $method = 'GET';

    public function __construct(public readonly array $config)
    {
    }

    public function dataDir(): string
    {
        return rtrim((string) $this->config['data_dir'], '/');
    }

    /**
     * Map voor foto's, prullenbak en inlogtellers. Normaal de datamap. Kan de website daar niet
     * schrijven (zoals op sommige Plesk-hostings, waar data/ niet bestaat of niet van de website is),
     * dan de map uploads/ die met Git wordt meegeleverd, net als bij de Muggenburger-site.
     */
    public function filesDir(): string
    {
        if (isset($this->services['filesDir'])) {
            return $this->services['filesDir'];
        }
        if (!empty($this->config['files_dir'])) {
            return $this->services['filesDir'] = rtrim((string) $this->config['files_dir'], '/');
        }
        $data = $this->dataDir();
        if (!is_dir($data)) {
            @mkdir($data, 0775, true);
        }
        if (is_dir($data) && is_writable($data)) {
            return $this->services['filesDir'] = $data;
        }
        $fallback = rtrim((string) ($this->config['fallback_files_dir'] ?? dirname(__DIR__) . '/uploads'), '/');
        error_log("Datamap $data is niet schrijfbaar; foto's gaan naar $fallback");
        return $this->services['filesDir'] = $fallback;
    }

    /** Inhoud in MySQL als de configuratie 'db' heeft, anders als bestanden in de datamap. */
    public function store(): Store
    {
        return $this->services['store'] ??= !empty($this->config['db'])
            ? new DbStore((array) $this->config['db'], $this->filesDir()) // zelfde map als de prullenbak: verwijderen verplaatst het document daarheen
            : new JsonStore($this->dataDir());
    }

    public function site(): SiteRepo
    {
        return $this->services['site'] ??= new SiteRepo($this->store());
    }

    public function dogs(): DogRepo
    {
        return $this->services['dogs'] ??= new DogRepo($this->store());
    }

    public function litters(): LitterRepo
    {
        return $this->services['litters'] ??= new LitterRepo($this->store());
    }

    public function media(): MediaStore
    {
        return $this->services['media'] ??= new MediaStore($this->filesDir());
    }

    public function trash(): Trash
    {
        return $this->services['trash'] ??= new Trash($this->filesDir());
    }

    public function auth(): Auth
    {
        if (isset($this->services['auth'])) {
            return $this->services['auth'];
        }
        $config = ['data_dir' => $this->filesDir()] + $this->config; // sessies in de map die schrijfbaar is
        $store = $this->store();
        if ($store instanceof DbStore) {
            // Met MySQL staat het beheeraccount in de database, niet in config.php.
            $admin = $store->admin();
            $config['admin_user'] = $admin['user'] ?? '';
            $config['admin_password_hash'] = $admin['hash'] ?? '';
        }
        return $this->services['auth'] = new Auth(
            $config,
            new RateLimiter($this->filesDir() . '/state/ratelimit.json'),
            $this->filesDir() . '/state/auth.log'
        );
    }

    public function view(): View
    {
        return $this->services['view'] ??= new View(KENNEL_ROOT . '/templates');
    }

    public function notFound(): Response
    {
        $tpl = KENNEL_ROOT . '/templates/public/404.php';
        if (!is_file($tpl)) {
            return Response::html('<h1>Pagina niet gevonden</h1>', 404);
        }
        return Response::html($this->view()->render('public/404', ['app' => $this, 'title' => 'Pagina niet gevonden', 'active' => ''], 'layout-public'), 404);
    }

    public function router(): Router
    {
        if (isset($this->services['router'])) {
            return $this->services['router'];
        }
        $r = new Router(fn() => $this->notFound());
        foreach ($this->controllers() as $c) {
            $c->register($r);
        }
        return $this->services['router'] = $r;
    }

    /** @return object[] */
    private function controllers(): array
    {
        $list = [new MediaController($this)];
        foreach (['PublicController', 'AdminController', 'AdminDogsController', 'AdminLittersController', 'AdminUploadController', 'AdminCropController'] as $name) {
            $class = "Kennel\\Controller\\$name";
            if (class_exists($class)) {
                $list[] = new $class($this);
            }
        }
        return $list;
    }

    /** Writes a deny-all .htaccess into the data dir (protection if it ever ends up inside the web root). */
    public function protectDataDir(): void
    {
        $dir = $this->dataDir();
        if (is_file("$dir/.htaccess")) {
            return;
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents("$dir/.htaccess", "Require all denied\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n");
    }

    public function handle(string $method, string $path): Response
    {
        $this->protectDataDir();
        $this->method = strtoupper($method);
        return $this->router()->dispatch($method, $path);
    }
}
