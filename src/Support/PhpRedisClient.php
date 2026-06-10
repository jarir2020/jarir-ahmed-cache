<?php

namespace JarirAhmed\Cache\Support;

use Redis;
use JarirAhmed\Cache\Exception\CacheException;

/** RedisClient backed by the ext-redis (phpredis) extension. */
class PhpRedisClient implements RedisClient
{
    public function __construct(
        protected Redis $redis,
    ) {}

    public static function supported(): bool
    {
        return extension_loaded('redis');
    }

    /** Connect a fresh phpredis instance. */
    public static function connect(
        string $host = '127.0.0.1',
        int $port = 6379,
        float $timeout = 2.0,
        ?string $password = null,
        int $database = 0,
    ): self {
        if (! static::supported()) {
            throw new CacheException('ext-redis is not loaded.');
        }

        $redis = new Redis;
        if (! $redis->connect($host, $port, $timeout)) {
            throw new CacheException("Redis connect failed ({$host}:{$port}).");
        }
        if ($password !== null && $password !== '') {
            $redis->auth($password);
        }
        if ($database !== 0) {
            $redis->select($database);
        }

        return new self($redis);
    }

    public function get(string $key): ?string
    {
        $value = $this->redis->get($key);

        return $value === false ? null : $value;
    }

    public function mget(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $values = $this->redis->mget($keys);
        $out = [];
        foreach (array_values($keys) as $i => $key) {
            $out[$key] = ($values[$i] === false) ? null : $values[$i];
        }

        return $out;
    }

    public function set(string $key, string $value, ?int $ttl = null, bool $nx = false): bool
    {
        $options = [];
        if ($nx) {
            $options[] = 'nx';
        }
        if ($ttl !== null && $ttl > 0) {
            $options['ex'] = $ttl;
        }

        return (bool) $this->redis->set($key, $value, $options ?: null);
    }

    public function mset(array $values, ?int $ttl = null): bool
    {
        if ($ttl !== null && $ttl > 0) {
            $ok = true;
            foreach ($values as $k => $v) {
                $ok = $this->set($k, $v, $ttl) && $ok;
            }
            return $ok;
        }

        return (bool) $this->redis->mset($values);
    }

    public function incrby(string $key, int $by): int
    {
        return $this->redis->incrBy($key, $by);
    }

    public function decrby(string $key, int $by): int
    {
        return $this->redis->decrBy($key, $by);
    }

    public function del(string $key): bool
    {
        return $this->redis->del($key) > 0;
    }

    public function flushdb(): bool
    {
        return (bool) $this->redis->flushDB();
    }
}
