<?php

namespace JarirAhmed\Cache\Tests\Stores;

use JarirAhmed\Cache\Store\ArrayStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Tests\StoreContractTestCase;

class ArrayStoreTest extends StoreContractTestCase
{
    protected function createStore(): Store
    {
        return new ArrayStore;
    }
}
