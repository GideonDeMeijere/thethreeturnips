<?php
declare(strict_types=1);

namespace Kennel\Controller;

use Kennel\App;
use Kennel\Auth\Csrf;
use Kennel\Http\Response;
use Kennel\Media\ImageRejected;

/** Shared helpers for the /beheer controllers. */
abstract class AdminBase
{
    public function __construct(protected App $app)
    {
    }

    protected function boot(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
            $this->app->auth()->startSession($https);
        }
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
    }

    /** Wraps a handler: requires login; POST requests also require a valid CSRF token. */
    protected function guard(callable $handler, bool $json = false): callable
    {
        return function (array $params) use ($handler, $json): Response {
            $this->boot();
            if (!$this->app->auth()->check()) {
                return $json ? Response::json(['error' => 'uitgelogd'], 401) : Response::redirect('/beheer/inloggen');
            }
            if ($this->isPost() && $_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                $msg = 'De gekozen foto\'s waren samen te groot om in één keer te versturen. Kies er minder tegelijk.';
                return $json ? Response::json(['error' => $msg], 413)
                    : $this->render('admin/message', ['heading' => 'Te groot', 'message' => $msg, 'back' => '/beheer'], 'Te groot', 413);
            }
            if ($this->isPost() && !Csrf::verify($_POST['csrf'] ?? null)) {
                return $json ? Response::json(['error' => 'Deze pagina was verlopen. Herlaad de pagina en probeer het nog eens.'], 400) : $this->expired();
            }
            return $handler($params);
        };
    }

    protected function expired(): Response
    {
        return $this->render('admin/message', ['heading' => 'Even opnieuw', 'message' => 'Deze pagina was verlopen. Probeer het nog eens.', 'back' => '/beheer'], 'Even opnieuw', 400);
    }

    protected function render(string $tpl, array $vars, string $title, int $status = 200): Response
    {
        $vars += ['app' => $this->app, 'title' => $title, 'flash' => $this->takeFlash(), 'loggedIn' => $this->app->auth()->check()];
        $r = Response::html($this->app->view()->render($tpl, $vars, 'layout-admin'), $status);
        $r->withHeader('X-Robots-Tag: noindex, nofollow');
        $r->withHeader('Cache-Control: no-store');
        return $r;
    }

    protected function flash(string $msg): void
    {
        $_SESSION['flash'] = $msg;
    }

    protected function takeFlash(): ?string
    {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return is_string($f) ? $f : null;
    }

    protected function isPost(): bool
    {
        return $this->app->method === 'POST';
    }

    protected function post(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $default;
        return is_string($v) ? $v : $default;
    }

    protected function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /** @return array<int, array{name:string, tmp:string, error:int}> */
    protected function files(string $field): array
    {
        $f = $_FILES[$field] ?? null;
        if (!is_array($f) || !isset($f['tmp_name'])) {
            return [];
        }
        $out = [];
        foreach ((array) $f['tmp_name'] as $i => $tmp) {
            $err = (int) ((array) $f['error'])[$i];
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => (string) ((array) $f['name'])[$i], 'tmp' => (string) $tmp, 'error' => $err];
        }
        return $out;
    }

    protected static function uploadError(array $file): ?string
    {
        return match (true) {
            in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) => 'Deze foto is te groot.',
            $file['error'] !== UPLOAD_ERR_OK => 'Het uploaden is mislukt. Probeer het nog eens.',
            !(is_uploaded_file($file['tmp']) || (defined('KENNEL_TESTING') && is_file($file['tmp']))) => 'Het uploaden is mislukt. Probeer het nog eens.',
            default => null,
        };
    }

    /**
     * Stores every uploaded file of $field as a photo.
     * @return array{0: string[], 1: string[]} [stored ids, Dutch error lines]
     */
    protected function storeUploads(string $field, string $kind, string $slug): array
    {
        $ids = [];
        $errors = [];
        foreach ($this->files($field) as $f) {
            try {
                $err = self::uploadError($f);
                if ($err !== null) {
                    throw new ImageRejected($err);
                }
                $ids[] = $this->app->media()->store($kind, $slug, $f['tmp']);
            } catch (ImageRejected $e) {
                $errors[] = $f['name'] . ': ' . $e->getMessage();
            }
        }
        return [$ids, $errors];
    }

    protected function isAjax(): bool
    {
        return ($_POST['ajax'] ?? '') === '1';
    }

    protected function confirm(string $question, string $action, string $back): Response
    {
        return $this->render('admin/confirm', ['question' => $question, 'action' => $action, 'back' => $back], 'Weet u het zeker?');
    }
}
