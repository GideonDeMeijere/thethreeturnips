<?php
declare(strict_types=1);

namespace Kennel\Auth;

final class Auth
{
    public const LIFETIME = 30 * 86400;
    /** Lax: opening /beheer from an e-mail link keeps you logged in; CSRF tokens protect the forms. */
    public const COOKIE_SAMESITE = 'Lax';
    public const COOKIE = 'ttsess';

    public function __construct(private array $config, private RateLimiter $limiter, private string $logFile)
    {
    }

    public function startSession(bool $https): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // Own session directory so shared-hosting garbage collection does not log people out early.
        $dir = $this->sessionDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0770, true);
        }
        session_save_path($dir);
        ini_set('session.gc_maxlifetime', (string) self::LIFETIME);
        // Verlopen sessies zelf opruimen: de hosting doet dat niet in onze eigen map.
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name(self::COOKIE);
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
    public function attempt(string $user, #[\SensitiveParameter] string $pass, string $ip): string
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
        $_SESSION['auth'] = ['user' => $expectedUser, 'at' => time(), 'key' => $this->accountKey()];
        $this->log($ip, $user, 'ok');
        $this->removeAnonymousSessions();
        return 'ok';
    }

    /** Bezoekers (vooral bots) die de inlogpagina openen maar niet inloggen, laten een sessiebestand achter: na een dag weg. */
    private function removeAnonymousSessions(): void
    {
        foreach (glob($this->sessionDir() . '/sess_*') ?: [] as $f) {
            if (@filemtime($f) < time() - 86400) {
                $data = @file_get_contents($f);
                if (is_string($data) && !str_contains($data, 'auth|') && !str_contains($data, '"auth"')) {
                    @unlink($f);
                }
            }
        }
    }

    private function sessionDir(): string
    {
        return rtrim((string) $this->config['data_dir'], '/') . '/state/sessions';
    }

    public function check(): bool
    {
        $a = $_SESSION['auth'] ?? null;
        $key = $this->accountKey();
        return is_array($a) && ($a['at'] ?? 0) > time() - self::LIFETIME
            && $key !== '' && hash_equals($key, (string) ($a['key'] ?? ''));
    }

    /**
     * Kenmerk van gebruikersnaam en wachtwoord samen. Verandert een van beide, dan klopt het kenmerk in
     * oude sessies niet meer: iedereen die nog was ingelogd, moet opnieuw inloggen.
     */
    public function accountKey(): string
    {
        $hash = (string) ($this->config['admin_password_hash'] ?? '');
        return $hash === '' ? '' : hash('sha256', ($this->config['admin_user'] ?? '') . "\0" . $hash);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /** Het logboek bevat IP-adressen: houd het klein (dit logboek en één ouder). */
    private const MAX_LOG = 256 * 1024;

    private function log(string $ip, string $user, string $result): void
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0770, true);
        }
        if (is_file($this->logFile) && filesize($this->logFile) > self::MAX_LOG) {
            @rename($this->logFile, $this->logFile . '.1');
        }
        $user = preg_replace('/[^\p{L}\p{N}._@-]/u', '?', mb_substr($user, 0, 40));
        file_put_contents($this->logFile, date('c') . " $ip user=$user result=$result\n", FILE_APPEND | LOCK_EX);
    }
}
