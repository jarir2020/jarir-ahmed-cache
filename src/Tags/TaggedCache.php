<?php

namespace JarirAhmed\Cache\Tags;

use JarirAhmed\Cache\Repository;

/**
 * A cache view scoped to a set of tags. Keys are namespaced by the tags' current
 * versions, so flush() invalidates the whole group at once:
 *
 *   $cache->tags(['users', 'profiles'])->put('u:1', $data, 3600);
 *   $cache->tags(['users'])->flush();   // drops every 'users'-tagged entry
 */
class TaggedCache
{
    protected TagSet $tagSet;

    public function __construct(
        protected Repository $repository,
        TagSet $tagSet,
    ) {
        $this->tagSet = $tagSet;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->repository->get($this->itemKey($key), $default);
    }

    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        return $this->repository->set($this->itemKey($key), $value, $ttl);
    }

    public function put(string $key, mixed $value, ?int $ttl = null): bool
    {
        return $this->set($key, $value, $ttl);
    }

    public function forever(string $key, mixed $value): bool
    {
        return $this->repository->forever($this->itemKey($key), $value);
    }

    public function add(string $key, mixed $value, ?int $ttl = null): bool
    {
        return $this->repository->add($this->itemKey($key), $value, $ttl);
    }

    public function has(string $key): bool
    {
        return $this->repository->has($this->itemKey($key));
    }

    public function delete(string $key): bool
    {
        return $this->repository->delete($this->itemKey($key));
    }

    public function remember(string $key, ?int $ttl, callable $callback): mixed
    {
        return $this->repository->remember($this->itemKey($key), $ttl, $callback);
    }

    public function rememberForever(string $key, callable $callback): mixed
    {
        return $this->repository->rememberForever($this->itemKey($key), $callback);
    }

    /** Invalidate every entry tagged with any of this set's tags. */
    public function flush(): void
    {
        $this->tagSet->reset();
    }

    public function tagSet(): TagSet
    {
        return $this->tagSet;
    }

    protected function itemKey(string $key): string
    {
        return 'tag:'.$this->tagSet->namespace().':'.$key;
    }
}
