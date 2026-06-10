<?php

namespace JarirAhmed\Cache\Tests\Stores;

use JarirAhmed\Cache\Store\RedisStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Support\RespClient;
use JarirAhmed\Cache\Tests\StoreContractTestCase;

/** Forces the dependency-free raw-socket RESP client (no extension). */
class RedisRespStoreTest extends StoreContractTestCase
{
    protected function createStore(): Store
    {
        if (! @fsockopen('127.0.0.1', 6379, $e, $s, 0.3)) {
            $this->markTestSkipped('Redis not reachable on 127.0.0.1:6379.');
        }

        return new RedisStore(new RespClient('127.0.0.1', 6379, 2.0, null, 14));
    }
}
