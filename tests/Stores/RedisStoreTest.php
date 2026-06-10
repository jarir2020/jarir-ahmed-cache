<?php

namespace JarirAhmed\Cache\Tests\Stores;

use JarirAhmed\Cache\Store\RedisStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Tests\StoreContractTestCase;

/** Default Redis driver: uses ext-redis if loaded, else raw socket. */
class RedisStoreTest extends StoreContractTestCase
{
    protected function createStore(): Store
    {
        if (! @fsockopen('127.0.0.1', 6379, $e, $s, 0.3)) {
            $this->markTestSkipped('Redis not reachable on 127.0.0.1:6379.');
        }

        // dedicated DB index so flush() in tests never touches real data
        return RedisStore::connect('127.0.0.1', 6379, 2.0, null, 15);
    }
}
