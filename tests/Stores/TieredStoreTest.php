<?php

namespace JarirAhmed\Cache\Tests\Stores;

use JarirAhmed\Cache\Store\ArrayStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Store\TieredStore;
use JarirAhmed\Cache\Tests\StoreContractTestCase;

class TieredStoreTest extends StoreContractTestCase
{
    protected function createStore(): Store
    {
        return new TieredStore([new ArrayStore, new ArrayStore]);
    }

    public function test_back_fills_faster_layer_on_hit(): void
    {
        $l1 = new ArrayStore;
        $l2 = new ArrayStore;
        $tiered = new TieredStore([$l1, $l2]);

        $l2->put('only-in-l2', 'deep');           // seed only the slow layer
        $this->assertSame('deep', $tiered->get('only-in-l2'));
        $this->assertSame('deep', $l1->get('only-in-l2')); // now back-filled into L1
    }
}
