<?php

namespace JarirAhmed\Cache\Store;

use JarirAhmed\Cache\Exception\CacheException;

/**
 * APCu shared-memory store (single server, very fast). Requires ext-apcu.
 * Payloads are stored as strings; APCu handles its own TTL atomically.
 */
class ApcuStore implements Store
{
    public function __construct()
    {
        if (! static::supported()) {
            throw new CacheException('ext-apcu is not loaded/enabled.');
        }
    }

    public static function supported(): bool
    {
        return function_exists('apcu_fetch')
            && (PHP_SAPI !== 'cli' || filter_var(ini_get('apc.enable_cli'), FILTER_VALIDATE_BOOL));
    }

    public function get(string $key): ?string
    {
        $ok = false;
        $value = apcu_fetch($key, $ok);

        return $ok ? (string) $value : null;
    }

    public function many(array $keys): array
    {
        $found = apcu_fetch($keys);
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = array_key_exists($key, $found) ? (string) $found[$key] : null;
        }

        return $out;
    }

    public function put(string $key, string $value, ?int $ttl = null): bool
    {
        if ($ttl !== null && $ttl < 0) {
            return $this->forget($key);
        }

        return apcu_store($key, $value, $ttl ?? 0);
    }

    public function putMany(array $values, ?int $ttl = null): bool
    {
        $result = apcu_store($values, null, $ttl ?? 0);

        return $result === [] || $result === true;
    }

    public function add(string $key, string $value, ?int $ttl = null): bool
    {
        return apcu_add($key, $value, $ttl ?? 0);
    }

    public function increment(string $key, int $by = 1): int|false
    {
        return apcu_inc($key, $by);
    }

    public function decrement(string $key, int $by = 1): int|false
    {
        return apcu_dec($key, $by);
    }

    public function forget(string $key): bool
    {
        return apcu_delete($key);
    }

    public function flush(): bool
    {
        return apcu_clear_cache();
    }
}
