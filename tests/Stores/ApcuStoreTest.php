<?php

namespace JarirAhmed\Cache\Tests\Stores;

use JarirAhmed\Cache\Store\ApcuStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Tests\StoreContractTestCase;

class ApcuStoreTest extends StoreContractTestCase
{
    protected function createStore(): Store
    {
        if (! ApcuStore::supported()) {
            $this->markTestSkipped('ext-apcu not loaded/enabled (set apc.enable_cli=1 for CLI tests).');
        }

        return new ApcuStore;
    }
}
