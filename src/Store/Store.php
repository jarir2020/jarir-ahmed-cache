<?php

namespace JarirAhmed\Cache\Store;

/**
 * A cache storage backend.
 *
 * Stores operate on already-serialized **string payloads** and raw TTLs. Higher
 * concerns (serialization, prefixing, default TTL, remember/tags) live in the
 * Repository so every backend stays small and uniform.
 *
 * MISS convention: a store returns `null` for a missing/expired key. Because the
 * Repository never hands a store a raw PHP null (a cached null serializes to a
 * non-null string), `null` unambiguously means "not found".
 *
 * TTL convention: seconds. `null` or `0` = store forever; a negative TTL means
 * "already expired" and the implementation should treat it as a delete.
 */
interface Store
{
    /** Fetch a payload, or null on miss. */
    public function get(string $key): ?string;

    /**
     * Fetch many payloads at once.
     *
     * @param  string[] $keys
     * @return array<string,?string> key => payload|null
     */
    public function many(array $keys): array;

    /** Store a payload with an optional TTL (seconds). */
    public function put(string $key, string $value, ?int $ttl = null): bool;

    /**
     * Store many payloads with one TTL.
     *
     * @param array<string,string> $values
     */
    public function putMany(array $values, ?int $ttl = null): bool;

    /** Store only if the key is absent. Atomic where the backend supports it. */
    public function add(string $key, string $value, ?int $ttl = null): bool;

    /** Atomically increment an integer counter; returns the new value or false. */
    public function increment(string $key, int $by = 1): int|false;

    /** Atomically decrement an integer counter; returns the new value or false. */
    public function decrement(string $key, int $by = 1): int|false;

    /** Remove a key. Returns true if it existed (best-effort across backends). */
    public function forget(string $key): bool;

    /** Remove every key this store owns. */
    public function flush(): bool;
}
