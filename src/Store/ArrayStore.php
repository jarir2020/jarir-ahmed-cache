<?php

namespace JarirAhmed\Cache\Store;

/**
 * In-process memory store. Lives for one PHP request/CLI run. Ideal as the L1
 * layer of a TieredStore, or for tests.
 */
class ArrayStore implements Store
{
    /** @var array<string, array{value:string, expires:?int}> */
    protected array $items = [];

    public function get(string $key): ?string
    {
        $item = $this->items[$key] ?? null;

        if ($item === null) {
            return null;
        }

        if ($item['expires'] !== null && $item['expires'] <= time()) {
            unset($this->items[$key]);
            return null;
        }

        return $item['value'];
    }

    public function many(array $keys): array
    {
        $out = [];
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

        $this->items[$key] = [
            'value'   => $value,
            'expires' => ($ttl === null || $ttl === 0) ? null : time() + $ttl,
        ];

        return true;
    }

    public function putMany(array $values, ?int $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            $this->put($key, $value, $ttl);
        }

        return true;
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
        $this->put($key, (string) $value, $this->ttlOf($key));

        return $value;
    }

    public function decrement(string $key, int $by = 1): int|false
    {
        return $this->increment($key, -$by);
    }

    public function forget(string $key): bool
    {
        $existed = isset($this->items[$key]);
        unset($this->items[$key]);

        return $existed;
    }

    public function flush(): bool
    {
        $this->items = [];

        return true;
    }

    /** Preserve remaining TTL across increment writes. */
    protected function ttlOf(string $key): ?int
    {
        $expires = $this->items[$key]['expires'] ?? null;

        return $expires === null ? null : max(0, $expires - time());
    }
}
