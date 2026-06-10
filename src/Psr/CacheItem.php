<?php

namespace JarirAhmed\Cache\Psr;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use Psr\Cache\CacheItemInterface;

/** PSR-6 cache item. Created by Psr6Pool; carries value, hit flag and expiry. */
class CacheItem implements CacheItemInterface
{
    protected mixed $value = null;

    protected bool $hit = false;

    /** Absolute expiry timestamp, or null for "forever". */
    protected ?int $expiresAt = null;

    public function __construct(
        protected string $key,
    ) {}

    public function getKey(): string
    {
        return $this->key;
    }

    public function get(): mixed
    {
        return $this->isHit() ? $this->value : null;
    }

    public function isHit(): bool
    {
        return $this->hit;
    }

    public function set(mixed $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function expiresAt(?DateTimeInterface $expiration): static
    {
        $this->expiresAt = $expiration?->getTimestamp();

        return $this;
    }

    public function expiresAfter(int|DateInterval|null $time): static
    {
        if ($time === null) {
            $this->expiresAt = null;
        } elseif ($time instanceof DateInterval) {
            $this->expiresAt = (new DateTimeImmutable)->add($time)->getTimestamp();
        } else {
            $this->expiresAt = time() + $time;
        }

        return $this;
    }

    // ---- helpers for the pool (not part of PSR-6) ----

    /** @internal */
    public function setHitValue(mixed $value): void
    {
        $this->value = $value;
        $this->hit = true;
    }

    /** @internal Remaining TTL in seconds, or null for forever. */
    public function ttlSeconds(): ?int
    {
        if ($this->expiresAt === null) {
            return null;
        }

        return $this->expiresAt - time();
    }

    /** @internal */
    public function rawValue(): mixed
    {
        return $this->value;
    }
}
