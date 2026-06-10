<?php

namespace JarirAhmed\Cache\Bridge;

use Illuminate\Contracts\Cache\Store as IlluminateStore;
use JarirAhmed\Cache\Repository;

/**
 * Adapts this package to Laravel's cache Store contract, so you can register it as
 * a custom cache driver:
 *
 *   Cache::extend('jarir', fn () =>
 *       Cache::repository(new LaravelStore(Cache::create($config)->store('redis'))));
 *
 * Requires illuminate/contracts only when actually used under Laravel — there is
 * no hard dependency (this class autoloads on demand).
 */
class LaravelStore implements IlluminateStore
{
    public function __construct(
        protected Repository $repository,
        protected string $prefix = '',
    ) {}

    public function get($key): mixed
    {
        return $this->repository->get($key);
    }

    public function many(array $keys): array
    {
        return $this->repository->getMany($keys);
    }

    public function put($key, $value, $seconds): bool
    {
        return $this->repository->set($key, $value, $seconds > 0 ? $seconds : null);
    }

    public function putMany(array $values, $seconds): bool
    {
        return $this->repository->setMany($values, $seconds > 0 ? $seconds : null);
    }

    public function increment($key, $value = 1): int|bool
    {
        return $this->repository->increment($key, $value);
    }

    public function decrement($key, $value = 1): int|bool
    {
        return $this->repository->decrement($key, $value);
    }

    public function forever($key, $value): bool
    {
        return $this->repository->forever($key, $value);
    }

    public function forget($key): bool
    {
        return $this->repository->delete($key);
    }

    public function flush(): bool
    {
        return $this->repository->clear();
    }

    public function getPrefix(): string
    {
        return $this->prefix;
    }
}
