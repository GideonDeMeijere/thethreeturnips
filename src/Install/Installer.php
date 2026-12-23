<?php
declare(strict_types=1);

namespace Kennel\Install;

use Kennel\Auth\RateLimiter;
use Kennel\Http\Response;
use Kennel\Seed;
use Kennel\Store\JsonStore;
use Kennel\View\View;

/**
 * Installatie op een nieuwe hosting (bijvoorbeeld na het koppelen van Git): alleen bereikbaar
 * zolang config/config.php nog niet bestaat. Beveiliging:
 * - een eenmalige installatiecode die alleen in een bestand op de server staat
 *   (data/state/installatiecode.txt, niet via het web bereikbaar): wie hem kan lezen, beheert de hosting;
 * - maximaal 10 foute pogingen per 15 minuten per IP-adres;
 * - na installeren bestaat deze pagina niet meer (de site toont dan een gewone 404).
 */
final class Installer
{
    public const PATH = '/installeren';
    public const CODE_FILE = 'state/installatiecode.txt';
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // geen 0/O en 1/I: goed over te nemen

    public function __construct(
        private string $root,
        private string $configFile,
        private string $dataDir,
    ) {
        $this->root = realpath($root) ?: rtrim($root, '/');
        $this->dataDir = self::clean($dataDir);
        $this->configFile = self::clean(dirname($configFile)) . '/' . basename($configFile);
    }

    public function handle(string $method, string $path, array $post, array $server): Response
    {
        $method = strtoupper($method);
        if (is_file($this->configFile)) {
            return Response::html('Niet gevonden', 404);
        }
        if ($path !== self::PATH) {
            return $method === 'GET' || $method === 'HEAD'
                ? Response::redirect(self::PATH, 302)
                : Response::html('De website is nog niet geïnstalleerd.', 503);
        }
        $this->ensureCode();
        $form = self::defaults($server);
        $errors = [];
        if ($method === 'POST') {
            $form = $this->formFrom($post, $form);
            $ip = (string) ($server['REMOTE_ADDR'] ?? '');
            $limiter = new RateLimiter($this->dataDir . '/state/install-attempts.json', 10, 900);
            if (!$limiter->hit($ip)) {
                $errors[] = 'Te veel pogingen. Probeer het over een kwartier opnieuw.';
            } elseif (!hash_equals($this->code(), self::normalizeCode((string) ($post['code'] ?? '')))) {
                $errors[] = 'De installatiecode klopt niet. Kijk nog eens in het bestand op de server.';
            } else {
                $errors = $this->validate($form, (string) ($post['pass'] ?? ''), (string) ($post['pass2'] ?? ''));
                if (!$errors) {
                    $limiter->reset($ip);
                    return $this->install($form, (string) $post['pass']);
                }
            }
        }
        return $this->page('install/form', [
            'title' => 'Website installeren',
            'errors' => $errors,
            'form' => $form,
            'checks' => $this->checks($server),
            'codeFile' => $this->relative($this->dataDir . '/' . self::CODE_FILE),
            'https' => self::isHttps($server),
        ]);
    }

    /** De code staat alleen op de server; wordt één keer aangemaakt. */
    public function code(): string
    {
        $this->ensureCode();
        $text = (string) @file_get_contents($this->dataDir . '/' . self::CODE_FILE);
        // Zonder leesbare code kan niemand installeren (een lege code wordt nooit geaccepteerd).
        return preg_match('/\b([A-Z2-9]{5}(?:-[A-Z2-9]{5}){3})\b/', $text, $m) ? self::normalizeCode($m[1]) : bin2hex(random_bytes(16));
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    private function ensureCode(): void
    {
        $file = $this->dataDir . '/' . self::CODE_FILE;
        if (is_file($file)) {
            return;
        }
        if (!is_dir(dirname($file))) {
            @mkdir(dirname($file), 0770, true);
        }
        $this->protect($this->dataDir);
        $chars = '';
        for ($i = 0; $i < 20; $i++) {
            $chars .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        $code = implode('-', str_split($chars, 5)); // 20 tekens, ruim 100 bits
        $text = "Installatiecode voor de website: $code\n"
            . "Vul deze code in op de pagina /installeren. Na het installeren wordt dit bestand verwijderd.\n";
        if (@file_put_contents($file, $text, LOCK_EX) !== false) {
            @chmod($file, 0600);
        }
    }

    private static function defaults(array $server): array
    {
        $host = strtolower((string) preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string) ($server['HTTP_HOST'] ?? 'localhost')));
        return [
            'user' => '',
            'base_url' => (self::isHttps($server) ? 'https' : 'http') . '://' . $host,
            'force_https' => self::isHttps($server),
            'content' => 'huidig',
        ];
    }

    private function formFrom(array $post, array $form): array
    {
        return [
            'user' => trim((string) ($post['user'] ?? '')),
            'base_url' => rtrim(trim((string) ($post['base_url'] ?? $form['base_url'])), '/'),
            'force_https' => !empty($post['force_https']),
            'content' => ($post['content'] ?? '') === 'leeg' ? 'leeg' : 'huidig',
        ];
    }

    /** @return string[] */
    private function validate(array $form, string $pass, string $pass2): array
    {
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $form['user'])) {
            $errors[] = 'Kies een gebruikersnaam van 3 tot 40 letters of cijfers (zonder spaties).';
        }
        if (mb_strlen($pass) < 12) {
            $errors[] = 'Kies een wachtwoord van minstens 12 tekens.';
        } elseif ($pass !== $pass2) {
            $errors[] = 'De twee wachtwoorden zijn niet gelijk.';
        }
        $u = parse_url($form['base_url']);
        if (!is_array($u) || !in_array($u['scheme'] ?? '', ['http', 'https'], true) || empty($u['host'])
            || isset($u['user']) || isset($u['query']) || isset($u['fragment']) || (($u['path'] ?? '') !== '')) {
            $errors[] = 'Vul het webadres in zoals https://www.thethreeturnips.nl (zonder iets erachter).';
        } elseif ($form['force_https'] && $u['scheme'] !== 'https') {
            $errors[] = 'Met "altijd https" moet het webadres met https:// beginnen.';
        }
        if (!$this->writableDir($this->dataDir)) {
            $errors[] = 'De map voor inhoud en foto\'s (' . $this->relative($this->dataDir) . ') is niet schrijfbaar.';
        }
        return $errors;
    }

    private function install(array $form, string $pass): Response
    {
        // Inhoud: alleen als de datamap nog leeg is; bestaande inhoud blijft altijd staan.
        $hadContent = is_file($this->dataDir . '/content/site.json') || glob($this->dataDir . '/content/*/*.json');
        if (!$hadContent) {
            if ($form['content'] === 'leeg') {
                (new JsonStore($this->dataDir))->write('content/site.json', [
                    'home' => ['intro' => '', 'hero' => null],
                    'about' => ['text' => '', 'photos' => []],
                    'contact' => ['phone' => '', 'email' => '', 'place' => '', 'puppy_text' => ''],
                ]);
            } else {
                Seed::install($this->dataDir);
            }
        }
        $config = $this->configCode([
            'admin_user' => $form['user'],
            'admin_password_hash' => password_hash($pass, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT),
            'base_url' => $form['base_url'],
            'force_https' => $form['force_https'],
        ]);
        $written = $this->writeConfig($config);
        if ($written) {
            @unlink($this->dataDir . '/' . self::CODE_FILE);
            @unlink($this->dataDir . '/state/install-attempts.json');
        }
        return $this->page('install/done', [
            'title' => $written ? 'Website geïnstalleerd' : 'Nog één stap',
            'written' => $written,
            'config' => $written ? '' : $config,
            'configFile' => $this->relative($this->configFile),
            'kept' => (bool) $hadContent,
            'choice' => $form['content'],
        ]);
    }

    /** PHP-code voor config/config.php; de datamap relatief aan de configmap als die in de site staat. */
    public function configCode(array $values): string
    {
        $configDir = dirname($this->configFile);
        $dataExpr = var_export($this->dataDir, true);
        if (realpath($this->dataDir) !== false && realpath($this->dataDir) === realpath($configDir . '/../data')) {
            $dataExpr = "__DIR__ . '/../data'";
        }
        $lines = [
            '<?php',
            '// Aangemaakt door de installatiepagina op ' . date('Y-m-d H:i') . '. Staat NIET in Git.',
            '// Wachtwoord wijzigen: php bin/set-password.php <gebruikersnaam>',
            'return [',
            "    'data_dir' => $dataExpr,",
        ];
        foreach ($values as $k => $v) {
            $lines[] = '    ' . var_export($k, true) . ' => ' . var_export($v, true) . ',';
        }
        $lines[] = '];';
        return implode("\n", $lines) . "\n";
    }

    private function writeConfig(string $code): bool
    {
        $dir = dirname($this->configFile);
        if (!is_dir($dir) || !is_writable($dir)) {
            return false;
        }
        $tmp = $this->configFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $code, LOCK_EX) === false) {
            return false;
        }
        @chmod($tmp, 0640);
        // Niet overschrijven als iemand anders net klaar was.
        if (is_file($this->configFile) || !@rename($tmp, $this->configFile)) {
            @unlink($tmp);
            return false;
        }
        return true;
    }

    /** @return array<int, array{0:bool|null,1:string}>  [goed (null = waarschuwing), tekst] */
    private function checks(array $server): array
    {
        $c = [];
        $c[] = [PHP_VERSION_ID >= 80100, 'PHP ' . PHP_VERSION . (PHP_VERSION_ID >= 80100 ? '' : ' (8.1 of hoger nodig)')];
        foreach (['gd' => 'foto\'s verwerken', 'fileinfo' => 'soort bestand herkennen', 'zip' => 'back-ups maken'] as $ext => $why) {
            $c[] = [extension_loaded($ext), "PHP-extensie $ext ($why)"];
        }
        $c[] = [extension_loaded('exif') ? true : null, 'PHP-extensie exif (foto\'s rechtop zetten, aanbevolen)'];
        $c[] = [$this->writableDir($this->dataDir), 'Map voor inhoud en foto\'s is schrijfbaar: ' . $this->relative($this->dataDir)];
        $cd = dirname($this->configFile);
        $c[] = [is_dir($cd) && is_writable($cd) ? true : null, 'Instellingen kunnen worden opgeslagen in ' . $this->relative($this->configFile)
            . (is_dir($cd) && is_writable($cd) ? '' : ' (anders toont de pagina wat u er zelf in zet)')];
        $c[] = [$this->protectedWebroot($server) ? true : null, $this->protectedWebroot($server)
            ? 'Alleen de map public/ is via het web bereikbaar'
            : 'Let op: laat de webmap van het domein naar de map public/ wijzen (zie README)'];
        $c[] = [self::isHttps($server) ? true : null, self::isHttps($server) ? 'Beveiligde verbinding (https)' : 'Geen https: zet eerst een certificaat (Let\'s Encrypt) aan in het hostingpaneel'];
        return $c;
    }

    /**
     * Veilig als de webmap public/ is, of als de hele site in de webmap staat en de
     * .htaccess in de hoofdmap werkt (dan komt dit verzoek binnen via een herschreven adres).
     */
    private function protectedWebroot(array $server): bool
    {
        $doc = realpath((string) ($server['DOCUMENT_ROOT'] ?? '')) ?: '';
        if ($doc === '' || PHP_SAPI === 'cli-server') {
            return true;
        }
        if ($doc === realpath($this->root . '/public')) {
            return true;
        }
        $uri = (string) ($server['REQUEST_URI'] ?? '');
        return $doc === realpath($this->root) && !str_starts_with($uri, '/public/');
    }

    private static function isHttps(array $server): bool
    {
        return (!empty($server['HTTPS']) && $server['HTTPS'] !== 'off') || ($server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    private function writableDir(string $dir): bool
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return is_dir($dir) && is_writable($dir);
    }

    private function protect(string $dir): void
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_file("$dir/.htaccess")) {
            @file_put_contents("$dir/.htaccess", "Require all denied\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n");
        }
    }

    /** Pad zonder "..", ook als de map nog niet bestaat. */
    private static function clean(string $path): string
    {
        $real = realpath($path);
        if ($real !== false) {
            return $real;
        }
        $out = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '..') {
                array_pop($out);
            } elseif ($part !== '.' && ($part !== '' || !$out)) {
                $out[] = $part;
            }
        }
        return rtrim(implode('/', $out), '/') ?: '/';
    }

    private function relative(string $path): string
    {
        $root = (realpath($this->root) ?: $this->root) . '/';
        $real = realpath($path) ?: $path;
        return str_starts_with($real, $root) ? substr($real, strlen($root)) : $real;
    }

    private function page(string $template, array $vars): Response
    {
        $view = new View($this->root . '/templates');
        $r = Response::html($view->render($template, $vars, 'layout-admin'));
        return $r->withHeader('Cache-Control: no-store');
    }
}
