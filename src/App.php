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

    /** Inhoud in MySQL als de configuratie 'db' heeft, anders als bestanden in de datamap. */
    public function store(): Store
    {
        return $this->services['store'] ??= !empty($this->config['db'])
            ? new DbStore((array) $this->config['db'], $this->dataDir())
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
        return $this->services['media'] ??= new MediaStore($this->dataDir());
    }

    public function trash(): Trash
    {
        return $this->services['trash'] ??= new Trash($this->dataDir());
    }

    public function auth(): Auth
    {
        $config = $this->config;
        $store = $this->store();
        if ($store instanceof DbStore) {
            // Met MySQL staat het beheeraccount in de database, niet in config.php.
            $admin = $store->admin();
            $config['admin_user'] = $admin['user'] ?? '';
            $config['admin_password_hash'] = $admin['hash'] ?? '';
        }
        return $this->services['auth'] ??= new Auth(
            $config,
            new RateLimiter($this->dataDir() . '/state/ratelimit.json'),
            $this->dataDir() . '/state/auth.log'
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
