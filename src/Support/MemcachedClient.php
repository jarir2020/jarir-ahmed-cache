<?php

namespace JarirAhmed\Cache\Support;

/**
 * Minimal Memcached client surface. Two implementations: SocketMemcachedClient
 * (raw text protocol, zero deps) and ExtMemcachedClient (ext-memcached).
 */
interface MemcachedClient
{
    public function get(string $key): ?string;

    /** @param string[] $keys @return array<string,?string> */
    public function getMany(array $keys): array;

    public function set(string $key, string $value, int $ttl = 0): bool;

    /** Store only if absent. */
    public function add(string $key, string $value, int $ttl = 0): bool;

    public function increment(string $key, int $by, int $initial = 0): int|false;

    public function decrement(string $key, int $by, int $initial = 0): int|false;

    public function delete(string $key): bool;

    public function flush(): bool;
}
