<?php

namespace JarirAhmed\Cache\Tests\Stores;

use JarirAhmed\Cache\Store\MemcachedStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Tests\StoreContractTestCase;

/** Default Memcached driver: uses ext-memcached if loaded, else raw socket. */
class MemcachedStoreTest extends StoreContractTestCase
{
    protected function createStore(): Store
    {
        if (! @fsockopen('127.0.0.1', 11211, $e, $s, 0.3)) {
            $this->markTestSkipped('Memcached not reachable on 127.0.0.1:11211.');
        }

        return MemcachedStore::connect('127.0.0.1', 11211);
    }
}
