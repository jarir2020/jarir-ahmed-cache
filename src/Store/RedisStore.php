<?php

namespace JarirAhmed\Cache\Store;

use JarirAhmed\Cache\Support\PhpRedisClient;
use JarirAhmed\Cache\Support\RedisClient;
use JarirAhmed\Cache\Support\RespClient;

/**
 * Redis store. Backed by a RedisClient — ext-redis when available (faster),
 * otherwise a built-in raw-socket RESP client (zero dependencies).
 *
 * Note: flush() issues FLUSHDB (clears the selected database). Point the store at
 * a dedicated Redis DB index if you don't want a flush to affect other keys.
 */
class RedisStore implements Store
{
    public function __construct(
        protected RedisClient $client,
    ) {}

    /** Convenience constructor: phpredis if loaded, else the raw RESP client. */
    public static function connect(
        string $host = '127.0.0.1',
        int $port = 6379,
        float $timeout = 2.0,
        ?string $password = null,
        int $database = 0,
        bool $preferExtension = true,
    ): self {
        $client = ($preferExtension && PhpRedisClient::supported())
            ? PhpRedisClient::connect($host, $port, $timeout, $password, $database)
            : new RespClient($host, $port, $timeout, $password, $database);

        return new self($client);
    }

    public function get(string $key): ?string
    {
        return $this->client->get($key);
    }

    public function many(array $keys): array
    {
        return $this->client->mget($keys);
    }

    public function put(string $key, string $value, ?int $ttl = null): bool
    {
        if ($ttl !== null && $ttl < 0) {
            return $this->forget($key);
        }

        return $this->client->set($key, $value, $this->normalizeTtl($ttl));
    }

    public function putMany(array $values, ?int $ttl = null): bool
    {
        return $this->client->mset($values, $this->normalizeTtl($ttl));
    }

    public function add(string $key, string $value, ?int $ttl = null): bool
    {
        return $this->client->set($key, $value, $this->normalizeTtl($ttl), nx: true);
    }

    public function increment(string $key, int $by = 1): int|false
    {
        return $this->client->incrby($key, $by);
    }

    public function decrement(string $key, int $by = 1): int|false
    {
        return $this->client->decrby($key, $by);
    }

    public function forget(string $key): bool
    {
        return $this->client->del($key);
    }

    public function flush(): bool
    {
        return $this->client->flushdb();
    }

    protected function normalizeTtl(?int $ttl): ?int
    {
        return ($ttl === null || $ttl === 0) ? null : $ttl;
    }
}
