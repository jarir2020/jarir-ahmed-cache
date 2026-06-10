<?php

namespace JarirAhmed\Cache\Tests\Stores;

use JarirAhmed\Cache\Store\MemcachedStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Support\SocketMemcachedClient;
use JarirAhmed\Cache\Tests\StoreContractTestCase;

/** Forces the dependency-free raw-socket text-protocol client (no extension). */
class MemcachedSocketStoreTest extends StoreContractTestCase
{
    protected function createStore(): Store
    {
        if (! @fsockopen('127.0.0.1', 11211, $e, $s, 0.3)) {
            $this->markTestSkipped('Memcached not reachable on 127.0.0.1:11211.');
        }

        return new MemcachedStore(new SocketMemcachedClient('127.0.0.1', 11211));
    }
}
