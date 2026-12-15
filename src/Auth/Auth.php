<?php
declare(strict_types=1);

namespace Kennel\Auth;

final class Auth
{
    public const LIFETIME = 30 * 86400;
    /** Lax: opening /beheer from an e-mail link keeps you logged in; CSRF tokens protect the forms. */
    public const COOKIE_SAMESITE = 'Lax';

    public function __construct(private array $config, private RateLimiter $limiter, private string $logFile)
    {
    }

    public function startSession(bool $https): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // Own session directory so shared-hosting garbage collection does not log people out early.
        $dir = rtrim((string) $this->config['data_dir'], '/') . '/state/sessions';
        if (!is_dir($dir)) {
            mkdir($dir, 0770, true);
        }
        session_save_path($dir);
        ini_set('session.gc_maxlifetime', (string) self::LIFETIME);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('ttsess');
        session_set_cookie_params([
            'lifetime' => self::LIFETIME,
            'path' => '/',
            'secure' => $https || !empty($this->config['force_https']),
            'httponly' => true,
            'samesite' => self::COOKIE_SAMESITE,
        ]);
        session_start();
    }

    /** @return 'ok'|'invalid'|'blocked' */
    public function attempt(string $user, string $pass, string $ip): string
    {
        if (!$this->limiter->hit($ip)) {
            $this->log($ip, $user, 'blocked');
            return 'blocked';
        }
        $hash = (string) ($this->config['admin_password_hash'] ?? '');
        $expectedUser = (string) ($this->config['admin_user'] ?? '');
        $userOk = $expectedUser !== '' && hash_equals(mb_strtolower($expectedUser), mb_strtolower(trim($user)));
        // Always run password_verify to keep timing similar.
        $passOk = password_verify($pass, $hash !== '' ? $hash : '$2y$10$invalidinvalidinvalidinvalidinvalidinvalidinvalidinv');
        if ($hash === '' || !$userOk || !$passOk) {
            $this->log($ip, $user, 'invalid');
            return 'invalid';
        }
        $this->limiter->reset($ip);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['auth'] = ['user' => $expectedUser, 'at' => time()];
        $this->log($ip, $user, 'ok');
        return 'ok';
    }

    public function check(): bool
    {
        $a = $_SESSION['auth'] ?? null;
        return is_array($a) && ($a['at'] ?? 0) > time() - self::LIFETIME;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    private function log(string $ip, string $user, string $result): void
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0770, true);
        }
        $user = preg_replace('/[^\p{L}\p{N}._@-]/u', '?', mb_substr($user, 0, 40));
        file_put_contents($this->logFile, date('c') . " $ip user=$user result=$result\n", FILE_APPEND | LOCK_EX);
    }
}
