<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Repository;
use JarirAhmed\Cache\Store\ArrayStore;
use PHPUnit\Framework\TestCase;

class StampedeTest extends TestCase
{
    protected function repo(): Repository
    {
        return new Repository(new ArrayStore);
    }

    public function test_remember_locked_computes_once_then_caches(): void
    {
        $repo = $this->repo();
        $calls = 0;
        $fn = function () use (&$calls) { $calls++; return 'value'; };

        $this->assertSame('value', $repo->rememberLocked('k', 60, $fn));
        $this->assertSame('value', $repo->rememberLocked('k', 60, $fn));
        $this->assertSame(1, $calls);
    }

    public function test_remember_locked_returns_existing_value_without_calling(): void
    {
        $repo = $this->repo();
        $repo->set('k', 'pre', 60);

        $called = false;
        $value = $repo->rememberLocked('k', 60, function () use (&$called) {
            $called = true;
            return 'fresh';
        });

        $this->assertSame('pre', $value);
        $this->assertFalse($called);
    }

    public function test_remember_locked_falls_back_to_compute_when_lock_unavailable(): void
    {
        $repo = $this->repo();

        // Pre-hold the single-flight lock so block() times out and we compute anyway.
        $held = $repo->lock('sf:busy', 30);
        $this->assertTrue($held->acquire());

        $value = $repo->rememberLocked('busy', 60, fn () => 'computed-anyway', lockSeconds: 30, wait: 0);
        $this->assertSame('computed-anyway', $value);
    }
}
