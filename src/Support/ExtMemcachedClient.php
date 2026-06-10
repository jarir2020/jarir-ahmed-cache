<?php

namespace JarirAhmed\Cache\Support;

use Memcached;
use JarirAhmed\Cache\Exception\CacheException;

/** MemcachedClient backed by the ext-memcached extension. */
class ExtMemcachedClient implements MemcachedClient
{
    public function __construct(
        protected Memcached $memcached,
    ) {}

    public static function supported(): bool
    {
        return extension_loaded('memcached');
    }

    public static function connect(string $host = '127.0.0.1', int $port = 11211): self
    {
        if (! static::supported()) {
            throw new CacheException('ext-memcached is not loaded.');
        }

        $memcached = new Memcached;
        $memcached->addServer($host, $port);

        return new self($memcached);
    }

    public function get(string $key): ?string
    {
        $value = $this->memcached->get($key);

        if ($value === false && $this->memcached->getResultCode() === Memcached::RES_NOTFOUND) {
            return null;
        }

        return (string) $value;
    }

    public function getMany(array $keys): array
    {
        $found = $this->memcached->getMulti($keys) ?: [];
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = array_key_exists($key, $found) ? (string) $found[$key] : null;
        }

        return $out;
    }

    public function set(string $key, string $value, int $ttl = 0): bool
    {
        return $this->memcached->set($key, $value, $ttl);
    }

    public function add(string $key, string $value, int $ttl = 0): bool
    {
        return $this->memcached->add($key, $value, $ttl);
    }

    public function increment(string $key, int $by, int $initial = 0): int|false
    {
        // increment_with_initial needs the binary protocol; under the default text
        // protocol increment on a missing key returns false, so emulate the seed.
        $new = $this->memcached->increment($key, $by);

        if ($new === false && $this->memcached->getResultCode() === Memcached::RES_NOTFOUND) {
            return $this->set($key, (string) max(0, $initial)) ? max(0, $initial) : false;
        }

        return $new;
    }

    public function decrement(string $key, int $by, int $initial = 0): int|false
    {
        $new = $this->memcached->decrement($key, $by);

        if ($new === false && $this->memcached->getResultCode() === Memcached::RES_NOTFOUND) {
            return $this->set($key, (string) max(0, $initial)) ? max(0, $initial) : false;
        }

        return $new;
    }

    public function delete(string $key): bool
    {
        return $this->memcached->delete($key);
    }

    public function flush(): bool
    {
        return $this->memcached->flush();
    }
}
