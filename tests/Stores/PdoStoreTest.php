<?php

namespace JarirAhmed\Cache\Tests\Stores;

use PDO;
use JarirAhmed\Cache\Store\PdoStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Tests\StoreContractTestCase;

class PdoStoreTest extends StoreContractTestCase
{
    protected function createStore(): Store
    {
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('pdo_sqlite not available.');
        }

        return new PdoStore(new PDO('sqlite::memory:'));
    }
}
