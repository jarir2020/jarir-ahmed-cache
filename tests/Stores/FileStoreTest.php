<?php

namespace JarirAhmed\Cache\Tests\Stores;

use JarirAhmed\Cache\Store\FileStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Tests\StoreContractTestCase;

class FileStoreTest extends StoreContractTestCase
{
    protected string $dir;

    protected function createStore(): Store
    {
        $this->dir = sys_get_temp_dir().'/jarir-cache-test-'.bin2hex(random_bytes(4));

        return new FileStore($this->dir);
    }
}
