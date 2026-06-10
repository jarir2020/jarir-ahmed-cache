<?php

namespace JarirAhmed\Cache\Store;

use JarirAhmed\Cache\Support\ExtMemcachedClient;
use JarirAhmed\Cache\Support\MemcachedClient;
use JarirAhmed\Cache\Support\SocketMemcachedClient;

/**
 * Memcached store. Backed by a MemcachedClient — ext-memcached when available,
 * otherwise a built-in raw-socket text-protocol client (zero dependencies).
 */
class MemcachedStore implements Store
{
    public function __construct(
        protected MemcachedClient $client,
    ) {}

    /** Convenience constructor: ext-memcached if loaded, else the raw socket client. */
    public static function connect(
        string $host = '127.0.0.1',
        int $port = 11211,
        float $timeout = 2.0,
        bool $preferExtension = true,
    ): self {
        $client = ($preferExtension && ExtMemcachedClient::supported())
            ? ExtMemcachedClient::connect($host, $port)
            : new SocketMemcachedClient($host, $port, $timeout);

        return new self($client);
    }

    public function get(string $key): ?string
    {
        return $this->client->get($key);
    }

    public function many(array $keys): array
    {
        return $this->client->getMany($keys);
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
        $ok = true;
        foreach ($values as $key => $value) {
            $ok = $this->put($key, $value, $ttl) && $ok;
        }

        return $ok;
    }

    public function add(string $key, string $value, ?int $ttl = null): bool
    {
        return $this->client->add($key, $value, $this->normalizeTtl($ttl));
    }

    public function increment(string $key, int $by = 1): int|false
    {
        return $this->client->increment($key, $by, $by);
    }

    public function decrement(string $key, int $by = 1): int|false
    {
        return $this->client->decrement($key, $by, -$by);
    }

    public function forget(string $key): bool
    {
        return $this->client->delete($key);
    }

    public function flush(): bool
    {
        return $this->client->flush();
    }

    /** memcached exptime: 0 = forever, seconds otherwise (<=30 days). */
    protected function normalizeTtl(?int $ttl): int
    {
        return ($ttl === null || $ttl <= 0) ? 0 : $ttl;
    }
}
