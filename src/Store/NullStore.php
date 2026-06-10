<?php

namespace JarirAhmed\Cache\Store;

/** No-op store: everything misses. Useful to disable caching without code changes. */
class NullStore implements Store
{
    public function get(string $key): ?string
    {
        return null;
    }

    public function many(array $keys): array
    {
        return array_fill_keys($keys, null);
    }

    public function put(string $key, string $value, ?int $ttl = null): bool
    {
        return true;
    }

    public function putMany(array $values, ?int $ttl = null): bool
    {
        return true;
    }

    public function add(string $key, string $value, ?int $ttl = null): bool
    {
        return true;
    }

    public function increment(string $key, int $by = 1): int|false
    {
        return $by;
    }

    public function decrement(string $key, int $by = 1): int|false
    {
        return -$by;
    }

    public function forget(string $key): bool
    {
        return true;
    }

    public function flush(): bool
    {
        return true;
    }
}
