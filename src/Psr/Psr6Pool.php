<?php

namespace JarirAhmed\Cache\Psr;

use JarirAhmed\Cache\Exception\InvalidArgumentException;
use JarirAhmed\Cache\Serializer\PhpSerializer;
use JarirAhmed\Cache\Serializer\Serializer;
use JarirAhmed\Cache\Store\Store;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;

/**
 * PSR-6 (CacheItemPool) adapter over a Store. For libraries that expect the
 * heavier item-based interface (e.g. Doctrine). Most apps want Psr16Cache.
 */
class Psr6Pool implements CacheItemPoolInterface
{
    /** @var array<string,CacheItem> deferred items awaiting commit() */
    protected array $deferred = [];

    public function __construct(
        protected Store $store,
        protected Serializer $serializer = new PhpSerializer,
        protected string $prefix = '',
    ) {}

    public function getItem(string $key): CacheItemInterface
    {
        $this->validate($key);
        $item = new CacheItem($key);

        $payload = $this->store->get($this->prefix.$key);
        if ($payload !== null) {
            $item->setHitValue($this->serializer->unserialize($payload));
        }

        return $item;
    }

    public function getItems(array $keys = []): iterable
    {
        $items = [];
        foreach ($keys as $key) {
            $items[$key] = $this->getItem($key);
        }

        return $items;
    }

    public function hasItem(string $key): bool
    {
        $this->validate($key);

        return $this->store->get($this->prefix.$key) !== null;
    }

    public function clear(): bool
    {
        $this->deferred = [];

        return $this->store->flush();
    }

    public function deleteItem(string $key): bool
    {
        $this->validate($key);
        unset($this->deferred[$key]);

        return $this->store->forget($this->prefix.$key);
    }

    public function deleteItems(array $keys): bool
    {
        $ok = true;
        foreach ($keys as $key) {
            $ok = $this->deleteItem($key) && $ok;
        }

        return $ok;
    }

    public function save(CacheItemInterface $item): bool
    {
        if (! $item instanceof CacheItem) {
            throw new InvalidArgumentException('Item must be created by this pool.');
        }

        $ttl = $item->ttlSeconds();
        if ($ttl !== null && $ttl <= 0) {
            // already expired => treat as delete
            return $this->store->forget($this->prefix.$item->getKey());
        }

        return $this->store->put(
            $this->prefix.$item->getKey(),
            $this->serializer->serialize($item->rawValue()),
            $ttl,
        );
    }

    public function saveDeferred(CacheItemInterface $item): bool
    {
        if (! $item instanceof CacheItem) {
            throw new InvalidArgumentException('Item must be created by this pool.');
        }

        $this->deferred[$item->getKey()] = $item;

        return true;
    }

    public function commit(): bool
    {
        $ok = true;
        foreach ($this->deferred as $item) {
            $ok = $this->save($item) && $ok;
        }
        $this->deferred = [];

        return $ok;
    }

    protected function validate(string $key): void
    {
        if ($key === '' || preg_match('#[{}()/\\\\@:]#', $key)) {
            throw new InvalidArgumentException("Invalid PSR-6 cache key: '{$key}'.");
        }
    }
}
