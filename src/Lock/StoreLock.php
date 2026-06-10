<?php

namespace JarirAhmed\Cache\Lock;

use JarirAhmed\Cache\Exception\LockTimeoutException;
use JarirAhmed\Cache\Store\Store;

/**
 * Lock built on a Store's atomic add() (SET NX on Redis, add on Memcached/APCu,
 * create-if-absent on File/PDO/Array). The lock value is a random owner token so
 * release() only deletes a lock we still hold.
 *
 * Operates on the raw store (no serialization): the owner token is the payload.
 */
class StoreLock implements Lock
{
    protected string $owner;

    protected string $key;

    public function __construct(
        protected Store $store,
        string $name,
        protected int $seconds = 10,
        ?string $owner = null,
        protected int $sleepMs = 100,
    ) {
        $this->key = 'lock:'.$name;
        $this->owner = $owner ?? bin2hex(random_bytes(16));
    }

    public function acquire(): bool
    {
        return $this->store->add($this->key, $this->owner, $this->seconds > 0 ? $this->seconds : null);
    }

    public function release(): bool
    {
        if ($this->store->get($this->key) === $this->owner) {
            return $this->store->forget($this->key);
        }

        return false;
    }

    public function forceRelease(): void
    {
        $this->store->forget($this->key);
    }

    public function get(?callable $callback = null): mixed
    {
        if (! $this->acquire()) {
            return false;
        }

        if ($callback === null) {
            return true;
        }

        try {
            return $callback();
        } finally {
            $this->release();
        }
    }

    public function block(int $seconds, ?callable $callback = null): mixed
    {
        $deadline = microtime(true) + $seconds;

        while (! $this->acquire()) {
            if (microtime(true) >= $deadline) {
                throw new LockTimeoutException("Timed out acquiring lock '{$this->key}' after {$seconds}s.");
            }
            usleep($this->sleepMs * 1000);
        }

        if ($callback === null) {
            return true;
        }

        try {
            return $callback();
        } finally {
            $this->release();
        }
    }

    public function owner(): string
    {
        return $this->owner;
    }
}
