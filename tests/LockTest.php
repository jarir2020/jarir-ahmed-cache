<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Exception\LockTimeoutException;
use JarirAhmed\Cache\Lock\StoreLock;
use JarirAhmed\Cache\Store\ArrayStore;
use PHPUnit\Framework\TestCase;

class LockTest extends TestCase
{
    public function test_only_one_holder_at_a_time(): void
    {
        $store = new ArrayStore;
        $a = new StoreLock($store, 'job', 30);
        $b = new StoreLock($store, 'job', 30);

        $this->assertTrue($a->acquire());
        $this->assertFalse($b->acquire());   // already held by $a

        $this->assertTrue($a->release());
        $this->assertTrue($b->acquire());    // now free
    }

    public function test_release_only_by_owner(): void
    {
        $store = new ArrayStore;
        $a = new StoreLock($store, 'job', 30);
        $b = new StoreLock($store, 'job', 30);

        $a->acquire();
        $this->assertFalse($b->release()); // b doesn't own it
        $this->assertTrue($a->release());
    }

    public function test_get_runs_callback_then_releases(): void
    {
        $store = new ArrayStore;
        $lock = new StoreLock($store, 'job', 30);

        $result = $lock->get(fn () => 'done');
        $this->assertSame('done', $result);

        // released afterwards => can re-acquire
        $this->assertTrue($lock->acquire());
    }

    public function test_block_times_out_when_held(): void
    {
        $store = new ArrayStore;
        (new StoreLock($store, 'job', 30))->acquire(); // held, never released

        $this->expectException(LockTimeoutException::class);
        (new StoreLock($store, 'job', 30))->block(0, fn () => 'never');
    }
}
