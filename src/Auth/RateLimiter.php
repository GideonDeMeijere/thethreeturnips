<?php
declare(strict_types=1);

namespace Kennel\Auth;

/** Counts failed logins per IP in a JSON file; blocks after $max failures within $windowSec. */
final class RateLimiter
{
    public function __construct(private string $stateFile, private int $max = 5, private int $windowSec = 900)
    {
    }

    public function isBlocked(string $ip, ?int $now = null): bool
    {
        $now ??= time();
        return count($this->recent($this->load(), $ip, $now)) >= $this->max;
    }

    /**
     * Atomically: refuse when blocked, otherwise count this attempt (before the password is checked,
     * so parallel requests cannot slip past the limit). Call reset() after a successful login.
     */
    public function hit(string $ip, ?int $now = null): bool
    {
        $now ??= time();
        $allowed = false;
        $this->mutate(function (array $data) use ($ip, $now, &$allowed) {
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
        $this->mutate(function (array $data) use ($ip, $now) {
            $data[$ip] = [...$this->recent($data, $ip, $now), $now];
            // drop stale IPs
            foreach ($data as $k => $times) {
                if (!$this->recent($data, (string) $k, $now)) {
                    unset($data[$k]);
                }
            }
            return $data;
        });
    }

    public function reset(string $ip): void
    {
        $this->mutate(function (array $data) use ($ip) {
            unset($data[$ip]);
            return $data;
        });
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
        $fh = fopen($this->stateFile, 'c+');
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh);
        $data = json_decode((string) $raw, true);
        $data = $fn(is_array($data) ? $data : []);
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, (string) json_encode($data));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}
