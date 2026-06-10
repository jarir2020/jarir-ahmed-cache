<?php

namespace JarirAhmed\Cache\Support;

/**
 * Minimal Redis client surface the RedisStore needs. Two implementations:
 * RespClient (raw TCP, zero dependencies) and PhpRedisClient (ext-redis).
 */
interface RedisClient
{
    public function get(string $key): ?string;

    /** @param string[] $keys @return array<string,?string> */
    public function mget(array $keys): array;

    /** SET with optional TTL (seconds) and NX (only-if-absent). Returns success. */
    public function set(string $key, string $value, ?int $ttl = null, bool $nx = false): bool;

    /** @param array<string,string> $values */
    public function mset(array $values, ?int $ttl = null): bool;

    public function incrby(string $key, int $by): int;

    public function decrby(string $key, int $by): int;

    public function del(string $key): bool;

    public function flushdb(): bool;
}
