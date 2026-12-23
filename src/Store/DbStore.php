<?php
declare(strict_types=1);

namespace Kennel\Store;

use InvalidArgumentException;
use PDO;
use RuntimeException;

/**
 * Inhoud in MySQL/MariaDB (of SQLite in de tests): één tabel met documenten, en één tabel
 * met het beheeraccount. Foto's, prullenbak, sessies en logboeken blijven bestanden in de datamap.
 */
final class DbStore implements Store
{
    private ?PDO $pdo = null;

    /** @param array{dsn:string,user?:string,pass?:string,prefix?:string} $db */
    public function __construct(private array $db, private string $baseDir)
    {
        $this->baseDir = rtrim($baseDir, '/');
        $prefix = (string) ($db['prefix'] ?? 'kennel_');
        if (!preg_match('/^[a-z][a-z0-9_]{0,20}$/', $prefix)) {
            throw new InvalidArgumentException('Ongeldig voorvoegsel voor de tabellen');
        }
    }

    /** Maakt verbinding volgens de instellingen; gooit een fout als dat niet lukt. */
    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = new PDO((string) $this->db['dsn'], $this->db['user'] ?? null, $this->db['pass'] ?? null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            if ($this->isMysql()) {
                $this->pdo->exec("SET NAMES utf8mb4");
            } else {
                $this->pdo->exec('PRAGMA busy_timeout = 5000');
            }
        }
        return $this->pdo;
    }

    /** Maakt de tabellen aan als ze er nog niet zijn (veilig om vaker te doen). */
    public function createTables(): void
    {
        $d = $this->table('documents');
        $u = $this->table('users');
        if ($this->isMysql()) {
            foreach (self::mysqlSchema((string) ($this->db['prefix'] ?? 'kennel_')) as $sql) {
                $this->pdo()->exec($sql);
            }
        } else {
            $this->pdo()->exec("CREATE TABLE IF NOT EXISTS \"$d\" (path TEXT NOT NULL PRIMARY KEY, data TEXT NOT NULL, updated_at TEXT NOT NULL)");
            $this->pdo()->exec("CREATE TABLE IF NOT EXISTS \"$u\" (username TEXT NOT NULL PRIMARY KEY, password_hash TEXT NOT NULL, updated_at TEXT NOT NULL)");
        }
    }

    /** @return string[] CREATE TABLE-opdrachten voor MySQL (ook gebruikt door bin/export-sql.php) */
    public static function mysqlSchema(string $prefix = 'kennel_'): array
    {
        if (!preg_match('/^[a-z][a-z0-9_]{0,20}$/', $prefix)) {
            throw new InvalidArgumentException('Ongeldig voorvoegsel voor de tabellen');
        }
        return [
            "CREATE TABLE IF NOT EXISTS `{$prefix}documents` (path VARCHAR(191) NOT NULL PRIMARY KEY, data MEDIUMTEXT NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin",
            "CREATE TABLE IF NOT EXISTS `{$prefix}users` (username VARCHAR(40) NOT NULL PRIMARY KEY, password_hash VARCHAR(255) NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin",
        ];
    }

    /** Hetzelfde JSON-formaat als write(), zodat een SQL-export precies gelijk is. */
    public static function encode(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function read(string $rel, array $default = []): array
    {
        $this->check($rel);
        $st = $this->pdo()->prepare('SELECT data FROM ' . $this->q('documents') . ' WHERE path = ?');
        $st->execute([$rel]);
        $raw = $st->fetchColumn();
        $data = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($data) ? $data : $default;
    }

    public function write(string $rel, array $data): void
    {
        $this->check($rel);
        $json = self::encode($data);
        $t = $this->q('documents');
        $sql = $this->isMysql()
            ? "INSERT INTO $t (path, data, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)"
            : "INSERT INTO $t (path, data, updated_at) VALUES (?, ?, ?) ON CONFLICT(path) DO UPDATE SET data = excluded.data, updated_at = excluded.updated_at";
        $this->pdo()->prepare($sql)->execute([$rel, $json, date('Y-m-d H:i:s')]);
    }

    public function update(string $rel, callable $fn, array $default = []): ?array
    {
        $this->check($rel);
        // Een nieuwe rij die door twee verzoeken tegelijk wordt gemaakt, kan in MySQL een "deadlock"
        // geven; dan gewoon opnieuw proberen.
        for ($try = 1; ; $try++) {
            try {
                return $this->updateOnce($rel, $fn, $default);
            } catch (\PDOException $e) {
                $deadlock = in_array((string) ($e->errorInfo[1] ?? ''), ['1213', '1205'], true) || ($e->errorInfo[0] ?? '') === '40001';
                if (!$deadlock || $try >= 5) {
                    throw $e;
                }
                usleep(random_int(5000, 40000));
            }
        }
    }

    private function updateOnce(string $rel, callable $fn, array $default): ?array
    {
        $pdo = $this->pdo();
        $t = $this->q('documents');
        if ($this->isMysql()) {
            $pdo->beginTransaction();
            // Rij vastzetten (of het gat ervoor), zodat twee gelijktijdige wijzigingen elkaar niet overschrijven.
            $st = $pdo->prepare("SELECT data FROM $t WHERE path = ? FOR UPDATE");
        } else {
            $pdo->exec('BEGIN IMMEDIATE');
            $st = $pdo->prepare("SELECT data FROM $t WHERE path = ?");
        }
        try {
            $st->execute([$rel]);
            $raw = $st->fetchColumn();
            $st->closeCursor();
            $cur = is_string($raw) ? json_decode($raw, true) : null;
            $data = $fn(is_array($cur) ? $cur : $default);
            if ($data !== null) {
                $this->write($rel, $data);
            }
            $this->isMysql() ? $pdo->commit() : $pdo->exec('COMMIT');
            return $data;
        } catch (\Throwable $e) {
            $this->isMysql() ? $pdo->rollBack() : $pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    public function list(string $relDir): array
    {
        $this->check($relDir);
        $prefix = rtrim($relDir, '/') . '/';
        $st = $this->pdo()->prepare('SELECT path FROM ' . $this->q('documents') . " WHERE path LIKE ? ESCAPE '!'");
        $st->execute([str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $prefix) . '%']);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $path) {
            $rest = substr((string) $path, strlen($prefix));
            if (!str_contains($rest, '/') && str_ends_with($rest, '.json')) {
                $out[] = substr($rest, 0, -5);
            }
        }
        sort($out);
        return $out;
    }

    public function delete(string $rel): void
    {
        $this->check($rel);
        $this->pdo()->prepare('DELETE FROM ' . $this->q('documents') . ' WHERE path = ?')->execute([$rel]);
    }

    public function baseDir(): string
    {
        return $this->baseDir;
    }

    public function detach(string $rel): void
    {
        $this->check($rel);
        $st = $this->pdo()->prepare('SELECT data FROM ' . $this->q('documents') . ' WHERE path = ?');
        $st->execute([$rel]);
        $raw = $st->fetchColumn();
        if (!is_string($raw)) {
            return;
        }
        $file = "{$this->baseDir}/$rel";
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0775, true);
        }
        if (file_put_contents($file, $raw, LOCK_EX) === false) {
            throw new RuntimeException("Kan bestand niet opslaan: $rel");
        }
        $this->delete($rel);
    }

    public function attach(string $rel): void
    {
        $this->check($rel);
        $file = "{$this->baseDir}/$rel";
        if (!is_file($file)) {
            return;
        }
        $data = json_decode((string) file_get_contents($file), true);
        if (is_array($data)) {
            $this->write($rel, $data);
            unlink($file);
        }
    }

    /** Neemt alle inhoudsbestanden (content/...) uit de datamap over in de database. @return int aantal */
    public function importFiles(): int
    {
        $n = 0;
        foreach ([...(glob("{$this->baseDir}/content/*.json") ?: []), ...(glob("{$this->baseDir}/content/*/*.json") ?: [])] as $f) {
            $rel = substr($f, strlen($this->baseDir) + 1);
            if ($this->read($rel) === []) {
                $this->attach($rel);
                $n++;
            }
        }
        return $n;
    }

    public function all(): array
    {
        $out = [];
        foreach ($this->pdo()->query('SELECT path, data FROM ' . $this->q('documents') . ' ORDER BY path') as $row) {
            $out[(string) $row['path']] = json_decode((string) $row['data'], true) ?: [];
        }
        return $out;
    }

    /** @return array{user:string,hash:string}|null het beheeraccount */
    public function admin(): ?array
    {
        $row = $this->pdo()->query('SELECT username, password_hash FROM ' . $this->q('users') . ' ORDER BY username LIMIT 1')->fetch();
        return $row ? ['user' => (string) $row['username'], 'hash' => (string) $row['password_hash']] : null;
    }

    /** Eén beheeraccount: vervangt het bestaande. */
    public function setAdmin(string $user, string $hash): void
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $pdo->exec('DELETE FROM ' . $this->q('users'));
            $pdo->prepare('INSERT INTO ' . $this->q('users') . ' (username, password_hash, updated_at) VALUES (?, ?, ?)')
                ->execute([$user, $hash, date('Y-m-d H:i:s')]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private function isMysql(): bool
    {
        return str_starts_with((string) $this->db['dsn'], 'mysql:');
    }

    private function table(string $name): string
    {
        return ($this->db['prefix'] ?? 'kennel_') . $name;
    }

    private function q(string $name): string
    {
        return $this->isMysql() ? '`' . $this->table($name) . '`' : '"' . $this->table($name) . '"';
    }

    private function check(string $rel): void
    {
        if ($rel === '' || str_starts_with($rel, '/') || str_contains($rel, '..') || str_contains($rel, "\0") || str_contains($rel, '\\') || strlen($rel) > 191) {
            throw new InvalidArgumentException('Ongeldig pad');
        }
    }
}
