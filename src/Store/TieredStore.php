<?php

namespace JarirAhmed\Cache\Store;

use JarirAhmed\Cache\Exception\CacheException;

/**
 * Multi-layer store. Reads hit the fastest layer first (e.g. ArrayStore), falling
 * back to slower layers (e.g. RedisStore) and back-filling the faster ones on the
 * way up. Writes go to every layer (write-through).
 *
 *   new TieredStore([new ArrayStore, RedisStore::connect()]);   // L1 mem + L2 redis
 *
 * The last (slowest) layer is treated as authoritative for add()/increment().
 */
class TieredStore implements Store
{
    /** @var Store[] */
    protected array $layers;

    /** @param Store[] $layers fastest first, authoritative last */
    public function __construct(array $layers)
    {
        if ($layers === []) {
            throw new CacheException('TieredStore needs at least one layer.');
        }
        $this->layers = array_values($layers);
    }

    public function get(string $key): ?string
    {
        $missedLayers = [];

        foreach ($this->layers as $layer) {
            $value = $layer->get($key);
            if ($value !== null) {
                // back-fill faster layers that missed
                foreach ($missedLayers as $miss) {
                    $miss->put($key, $value);
                }
                return $value;
            }
            $missedLayers[] = $layer;
        }

        return null;
    }

    public function many(array $keys): array
    {
        $out = array_fill_keys($keys, null);
        foreach ($keys as $key) {
            $out[$key] = $this->get($key);
        }

        return $out;
    }

    public function put(string $key, string $value, ?int $ttl = null): bool
    {
        $ok = true;
        foreach ($this->layers as $layer) {
            $ok = $layer->put($key, $value, $ttl) && $ok;
        }

        return $ok;
    }

    public function putMany(array $values, ?int $ttl = null): bool
    {
        $ok = true;
        foreach ($this->layers as $layer) {
            $ok = $layer->putMany($values, $ttl) && $ok;
        }

        return $ok;
    }

    public function add(string $key, string $value, ?int $ttl = null): bool
    {
        // Authoritative layer decides; mirror to faster layers on success.
        $authoritative = end($this->layers);
        if (! $authoritative->add($key, $value, $ttl)) {
            return false;
        }

        foreach ($this->layers as $layer) {
            if ($layer !== $authoritative) {
                $layer->put($key, $value, $ttl);
            }
        }

        return true;
    }

    public function increment(string $key, int $by = 1): int|false
    {
        $authoritative = end($this->layers);
        $value = $authoritative->increment($key, $by);

        // faster layers may be stale now — drop them so next read back-fills
        foreach ($this->layers as $layer) {
            if ($layer !== $authoritative) {
                $layer->forget($key);
            }
        }

        return $value;
    }

    public function decrement(string $key, int $by = 1): int|false
    {
        return $this->increment($key, -$by);
    }

    public function forget(string $key): bool
    {
        $ok = true;
        foreach ($this->layers as $layer) {
            $ok = $layer->forget($key) && $ok;
        }

        return $ok;
    }

    public function flush(): bool
    {
        $ok = true;
        foreach ($this->layers as $layer) {
            $ok = $layer->flush() && $ok;
        }

        return $ok;
    }
}
