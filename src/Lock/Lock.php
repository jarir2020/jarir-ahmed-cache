<?php

namespace JarirAhmed\Cache\Lock;

/** A mutual-exclusion lock backed by a cache store. */
interface Lock
{
    /** Try to acquire once. Returns true on success. */
    public function acquire(): bool;

    /** Release the lock if (and only if) we still own it. */
    public function release(): bool;

    /** Force-release regardless of owner (use with care). */
    public function forceRelease(): void;

    /**
     * Acquire, run $callback, then release. Returns the callback's result, or
     * false if the lock could not be acquired. With no callback, returns whether
     * the lock was acquired (caller must release()).
     */
    public function get(?callable $callback = null): mixed;

    /**
     * Block up to $seconds waiting to acquire, then behave like get().
     * Throws LockTimeoutException if it can't acquire in time.
     */
    public function block(int $seconds, ?callable $callback = null): mixed;

    public function owner(): string;
}
