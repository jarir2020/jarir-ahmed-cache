<?php

namespace JarirAhmed\Cache\Store;

use PDO;

/**
 * Database-backed cache (sqlite / mysql / pgsql) over a raw PDO connection.
 * Self-healing: creates its table on first use. Good when you have a DB but no
 * Redis/Memcached, or need cache to survive deploys.
 */
class PdoStore implements Store
{
    protected bool $ensured = false;

    public function __construct(
        protected PDO $pdo,
        protected string $table = 'cache',
    ) {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function get(string $key): ?string
    {
        $this->ensureTable();

        $stmt = $this->pdo->prepare("SELECT v, expires FROM {$this->table} WHERE k = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        if ($row['expires'] !== null && (int) $row['expires'] <= time()) {
            $this->forget($key);
            return null;
        }

        return $row['v'];
    }

    public function many(array $keys): array
    {
        $out = array_fill_keys($keys, null);
        foreach ($keys as $key) {
            $out[$key] = $this->get($key);
        }

        return $out;
    }

    public function put(string $key, string $value, ?int $ttl = null): bool
    {
        if ($ttl !== null && $ttl < 0) {
            return $this->forget($key);
        }

        $this->ensureTable();
        $expires = ($ttl === null || $ttl === 0) ? null : time() + $ttl;

        // upsert: delete-then-insert keeps it portable across drivers.
        $this->forget($key);
        $stmt = $this->pdo->prepare("INSERT INTO {$this->table} (k, v, expires) VALUES (?, ?, ?)");

        return $stmt->execute([$key, $value, $expires]);
    }

    public function putMany(array $values, ?int $ttl = null): bool
    {
        $this->ensureTable();
        $ok = true;
        $this->pdo->beginTransaction();
        try {
            foreach ($values as $key => $value) {
                $ok = $this->put($key, $value, $ttl) && $ok;
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $ok;
    }

    public function add(string $key, string $value, ?int $ttl = null): bool
    {
        if ($this->get($key) !== null) {
            return false;
        }

        return $this->put($key, $value, $ttl);
    }

    public function increment(string $key, int $by = 1): int|false
    {
        $current = $this->get($key);
        $value = ($current === null ? 0 : (int) $current) + $by;

        return $this->put($key, (string) $value, $this->remainingTtl($key)) ? $value : false;
    }

    public function decrement(string $key, int $by = 1): int|false
    {
        return $this->increment($key, -$by);
    }

    public function forget(string $key): bool
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE k = ?");
        $stmt->execute([$key]);

        return $stmt->rowCount() > 0;
    }

    public function flush(): bool
    {
        $this->ensureTable();

        return $this->pdo->exec("DELETE FROM {$this->table}") !== false;
    }

    protected function remainingTtl(string $key): ?int
    {
        $stmt = $this->pdo->prepare("SELECT expires FROM {$this->table} WHERE k = ?");
        $stmt->execute([$key]);
        $expires = $stmt->fetchColumn();

        return ($expires === false || $expires === null) ? null : max(0, (int) $expires - time());
    }

    protected function ensureTable(): void
    {
        if ($this->ensured) {
            return;
        }

        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $textType = $driver === 'mysql' ? 'LONGTEXT' : 'TEXT';

        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS {$this->table} (
                k VARCHAR(255) NOT NULL PRIMARY KEY,
                v {$textType} NOT NULL,
                expires INTEGER NULL
            )"
        );
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS {$this->table}_expires_idx ON {$this->table} (expires)");

        $this->ensured = true;
    }
}
