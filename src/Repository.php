<?php

namespace JarirAhmed\Cache;

use JarirAhmed\Cache\Exception\LockTimeoutException;
use JarirAhmed\Cache\Lock\Lock;
use JarirAhmed\Cache\Lock\StoreLock;
use JarirAhmed\Cache\Serializer\PhpSerializer;
use JarirAhmed\Cache\Serializer\Serializer;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Tags\TaggedCache;
use JarirAhmed\Cache\Tags\TagSet;

/**
 * The friendly, high-level cache API over any Store.
 *
 * Handles (de)serialization, key prefixing, a default TTL, and ergonomic helpers
 * like remember()/add()/pull(). Values of any type are serialized; counters
 * written via increment()/decrement() are stored as raw integers and read back
 * tolerantly.
 *
 * Not a PSR interface itself — wrap it with Psr16Cache / Psr6Pool for that. TTLs
 * are in seconds; null/0 means "forever".
 */
class Repository
{
    public function __construct(
        protected Store $store,
        protected Serializer $serializer = new PhpSerializer,
        protected string $prefix = '',
        protected ?int $defaultTtl = null,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $payload = $this->store->get($this->k($key));

        return $payload === null ? $default : $this->decode($payload);
    }

    /**
     * @param string[] $keys
     * @return array<string,mixed>
     */
    public function getMany(array $keys, mixed $default = null): array
    {
        $prefixed = [];
        foreach ($keys as $key) {
            $prefixed[$this->k($key)] = $key;
        }

        $raw = $this->store->many(array_keys($prefixed));
        $out = [];
        foreach ($raw as $pk => $payload) {
            $out[$prefixed[$pk]] = $payload === null ? $default : $this->decode($payload);
        }

        return $out;
    }

    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        return $this->store->put($this->k($key), $this->serializer->serialize($value), $this->ttl($ttl));
    }

    /** Alias for set() that reads better. */
    public function put(string $key, mixed $value, ?int $ttl = null): bool
    {
        return $this->set($key, $value, $ttl);
    }

    public function forever(string $key, mixed $value): bool
    {
        return $this->store->put($this->k($key), $this->serializer->serialize($value), null);
    }

    /**
     * @param array<string,mixed> $values
     */
    public function setMany(array $values, ?int $ttl = null): bool
    {
        $payloads = [];
        foreach ($values as $key => $value) {
            $payloads[$this->k($key)] = $this->serializer->serialize($value);
        }

        return $this->store->putMany($payloads, $this->ttl($ttl));
    }

    /** Store only if the key is absent. Atomic where the backend supports it. */
    public function add(string $key, mixed $value, ?int $ttl = null): bool
    {
        return $this->store->add($this->k($key), $this->serializer->serialize($value), $this->ttl($ttl));
    }

    public function has(string $key): bool
    {
        return $this->store->get($this->k($key)) !== null;
    }

    public function delete(string $key): bool
    {
        return $this->store->forget($this->k($key));
    }

    /** @param string[] $keys */
    public function deleteMany(array $keys): bool
    {
        $ok = true;
        foreach ($keys as $key) {
            $ok = $this->delete($key) && $ok;
        }

        return $ok;
    }

    public function clear(): bool
    {
        return $this->store->flush();
    }

    /** Get and delete in one call. */
    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->delete($key);

        return $value;
    }

    /** Atomic counter increment (raw integer). */
    public function increment(string $key, int $by = 1): int|false
    {
        return $this->store->increment($this->k($key), $by);
    }

    public function decrement(string $key, int $by = 1): int|false
    {
        return $this->store->decrement($this->k($key), $by);
    }

    /**
     * Return the cached value, or compute it with $callback, cache it, return it.
     * (Stampede-protected single-flight is added by the Locked repository in P2.)
     */
    public function remember(string $key, ?int $ttl, callable $callback): mixed
    {
        $payload = $this->store->get($this->k($key));
        if ($payload !== null) {
            return $this->decode($payload);
        }

        $value = $callback();
        $this->set($key, $value, $ttl);

        return $value;
    }

    public function rememberForever(string $key, callable $callback): mixed
    {
        return $this->remember($key, null, $callback);
    }

    /** Get an atomic lock backed by this repository's store. */
    public function lock(string $name, int $seconds = 10, ?string $owner = null): Lock
    {
        return new StoreLock($this->store, $this->prefix.$name, $seconds, $owner);
    }

    /** A tag-scoped cache view. Flushing the tags invalidates the whole group. */
    public function tags(string|array $tags): TaggedCache
    {
        $tags = is_array($tags) ? $tags : func_get_args();

        return new TaggedCache($this, new TagSet($this, $tags));
    }

    /**
     * Stampede-protected remember(): on a miss, exactly one caller computes the
     * value while others block until it's ready (single-flight). If the lock
     * can't be won within $wait seconds, the caller computes anyway rather than
     * blocking forever.
     */
    public function rememberLocked(
        string $key,
        ?int $ttl,
        callable $callback,
        int $lockSeconds = 10,
        int $wait = 10,
    ): mixed {
        $miss = self::miss();

        $hit = $this->get($key, $miss);
        if ($hit !== $miss) {
            return $hit;
        }

        $lock = $this->lock('sf:'.$key, $lockSeconds);

        try {
            return $lock->block($wait, function () use ($key, $ttl, $callback, $miss) {
                // double-check: the lock holder may have already filled it
                $hit = $this->get($key, $miss);
                if ($hit !== $miss) {
                    return $hit;
                }

                $value = $callback();
                $this->set($key, $value, $ttl);

                return $value;
            });
        } catch (LockTimeoutException) {
            $value = $callback();
            $this->set($key, $value, $ttl);

            return $value;
        }
    }

    public function store(): Store
    {
        return $this->store;
    }

    public function serializer(): Serializer
    {
        return $this->serializer;
    }

    /** Derive a new repository sharing the store but with a different prefix. */
    public function withPrefix(string $prefix): static
    {
        return new static($this->store, $this->serializer, $prefix, $this->defaultTtl);
    }

    // ---- internals ----

    /** Shared sentinel so callers can distinguish a real null from a miss. */
    protected static function miss(): object
    {
        static $miss;

        return $miss ??= new \stdClass;
    }

    protected function k(string $key): string
    {
        return $this->prefix.$key;
    }

    protected function ttl(?int $ttl): ?int
    {
        return $ttl ?? $this->defaultTtl;
    }

    /** Decode a payload, tolerating raw integer counters written by increment(). */
    protected function decode(string $payload): mixed
    {
        try {
            $value = $this->serializer->unserialize($payload);
        } catch (\Throwable) {
            $value = false;
            $failed = true;
        }

        // PhpSerializer returns false both for the value `false` and on failure.
        if (($value === false) && $payload !== $this->serializer->serialize(false)) {
            return is_numeric($payload) ? (int) $payload : $payload;
        }

        return $value;
    }
}
