<?php

namespace JarirAhmed\Cache\Psr;

use DateInterval;
use DateTimeImmutable;
use JarirAhmed\Cache\Exception\InvalidArgumentException;
use JarirAhmed\Cache\Repository;
use Psr\SimpleCache\CacheInterface;

/**
 * PSR-16 (SimpleCache) adapter over a Repository. This is what makes the package
 * drop into any PSR-16-aware framework or library.
 */
class Psr16Cache implements CacheInterface
{
    public function __construct(
        protected Repository $repository,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->repository->get($this->valid($key), $default);
    }

    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        return $this->repository->set($this->valid($key), $value, $this->ttlToSeconds($ttl));
    }

    public function delete(string $key): bool
    {
        return $this->repository->delete($this->valid($key));
    }

    public function clear(): bool
    {
        return $this->repository->clear();
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        return $this->repository->getMany($this->validList($keys), $default);
    }

    public function setMultiple(iterable $values, null|int|DateInterval $ttl = null): bool
    {
        $normalized = [];
        foreach ($values as $key => $value) {
            $normalized[$this->valid((string) $key)] = $value;
        }

        return $this->repository->setMany($normalized, $this->ttlToSeconds($ttl));
    }

    public function deleteMultiple(iterable $keys): bool
    {
        return $this->repository->deleteMany($this->validList($keys));
    }

    public function has(string $key): bool
    {
        return $this->repository->has($this->valid($key));
    }

    // ---- PSR-16 validation rules ----

    protected function valid(string $key): string
    {
        if ($key === '') {
            throw new InvalidArgumentException('Cache key must not be empty.');
        }

        if (preg_match('#[{}()/\\\\@:]#', $key)) {
            throw new InvalidArgumentException("Cache key '{$key}' contains reserved characters {}()/\\@:");
        }

        return $key;
    }

    /** @return string[] */
    protected function validList(iterable $keys): array
    {
        $out = [];
        foreach ($keys as $key) {
            $out[] = $this->valid((string) $key);
        }

        return $out;
    }

    protected function ttlToSeconds(null|int|DateInterval $ttl): ?int
    {
        if ($ttl === null) {
            return null;
        }

        if ($ttl instanceof DateInterval) {
            $now = new DateTimeImmutable;
            return $now->add($ttl)->getTimestamp() - $now->getTimestamp();
        }

        return $ttl;
    }
}
