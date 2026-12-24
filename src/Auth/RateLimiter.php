<?php
declare(strict_types=1);

namespace Kennel\Auth;

/**
 * Counts failed logins per IP in a JSON file; blocks after $max failures within $windowSec.
 * Een IPv6-aansluiting heeft ontelbaar veel adressen, daarom telt het hele /64-netwerk als één bezoeker.
 */
final class RateLimiter
{
    public function __construct(private string $stateFile, private int $max = 5, private int $windowSec = 900)
    {
    }

    public function isBlocked(string $ip, ?int $now = null): bool
    {
        $now ??= time();
        return count($this->recent($this->load(), self::key($ip), $now)) >= $this->max;
    }

    /**
     * Atomically: refuse when blocked, otherwise count this attempt (before the password is checked,
     * so parallel requests cannot slip past the limit). Call reset() after a successful login.
     */
    public function hit(string $ip, ?int $now = null): bool
    {
        $now ??= time();
        $ip = self::key($ip);
        $allowed = false;
        $this->mutate(function (array $data) use ($ip, $now, &$allowed) {
            $data = $this->withoutStale($data, $now);
            $recent = $this->recent($data, $ip, $now);
            if (count($recent) >= $this->max) {
                return $data;
            }
            $allowed = true;
            $data[$ip] = [...$recent, $now];
            return $data;
        });
        return $allowed;
    }

    public function fail(string $ip, ?int $now = null): void
    {
        $now ??= time();
        $ip = self::key($ip);
        $this->mutate(function (array $data) use ($ip, $now) {
            $data = $this->withoutStale($data, $now);
            $data[$ip] = [...$this->recent($data, $ip, $now), $now];
            return $data;
        });
    }

    public function reset(string $ip): void
    {
        $ip = self::key($ip);
        $this->mutate(function (array $data) use ($ip) {
            unset($data[$ip]);
            return $data;
        });
    }

    /** Waar we op tellen: het IPv4-adres, of het /64-netwerk van een IPv6-adres. */
    private static function key(string $ip): string
    {
        $bin = @inet_pton($ip);
        if ($bin === false || strlen($bin) !== 16) {
            return $ip;
        }
        if (str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) {
            return (string) inet_ntop(substr($bin, 12)); // IPv4 in IPv6-schrijfwijze
        }
        return inet_ntop(substr($bin, 0, 8) . str_repeat("\0", 8)) . '/64';
    }

    /** Adressen zonder recente pogingen worden niet bewaard. */
    private function withoutStale(array $data, int $now): array
    {
        return array_filter($data, fn($ip) => $this->recent($data, (string) $ip, $now) !== [], ARRAY_FILTER_USE_KEY);
    }

    private function recent(array $data, string $ip, int $now): array
    {
        return array_values(array_filter($data[$ip] ?? [], fn($t) => $t > $now - $this->windowSec));
    }

    private function load(): array
    {
        if (!is_file($this->stateFile)) {
            return [];
        }
        $fh = fopen($this->stateFile, 'r');
        if ($fh === false) {
            return [];
        }
        flock($fh, LOCK_SH);
        $d = json_decode((string) stream_get_contents($fh), true);
        flock($fh, LOCK_UN);
        fclose($fh);
        return is_array($d) ? $d : [];
    }

    private function mutate(callable $fn): void
    {
        $dir = dirname($this->stateFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0770, true);
        }
        $fh = @fopen($this->stateFile, 'c+');
        if ($fh === false) {
            // Zonder teller geen inlogpoging: anders kon iemand onbeperkt raden.
            throw new \RuntimeException('Kan de inlogteller niet bijwerken: ' . $this->stateFile);
        }
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh);
        $data = json_decode((string) $raw, true);
        $data = $fn(is_array($data) ? $data : []);
        ftruncate($fh, 0);
        rewind($fh);
        $json = (string) json_encode($data);
        $saved = @fwrite($fh, $json) === strlen($json) && fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
        if (!$saved) {
            throw new \RuntimeException('Kan de inlogteller niet opslaan (schijf vol?): ' . $this->stateFile);
        }
    }
}
