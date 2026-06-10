<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Cache;
use JarirAhmed\Cache\Repository;
use JarirAhmed\Cache\Store\ArrayStore;
use JarirAhmed\Cache\Store\FileStore;
use JarirAhmed\Cache\Store\TieredStore;
use PHPUnit\Framework\TestCase;

class CacheManagerTest extends TestCase
{
    public function test_resolves_named_stores(): void
    {
        $manager = Cache::create([
            'default' => 'mem',
            'prefix'  => 'app:',
            'stores'  => [
                'mem'  => ['driver' => 'array'],
                'disk' => ['driver' => 'file', 'path' => sys_get_temp_dir().'/jarir-cache-mgr-'.bin2hex(random_bytes(3))],
                'two'  => ['driver' => 'tiered', 'layers' => ['mem', 'disk']],
            ],
        ]);

        $this->assertInstanceOf(Repository::class, $manager->store());
        $this->assertInstanceOf(ArrayStore::class, $manager->store('mem')->store());
        $this->assertInstanceOf(FileStore::class, $manager->store('disk')->store());
        $this->assertInstanceOf(TieredStore::class, $manager->store('two')->store());

        $manager->store('disk')->clear();
    }

    public function test_default_store_round_trip(): void
    {
        $manager = Cache::create(['default' => 'array', 'stores' => ['array' => ['driver' => 'array']]]);
        $manager->store()->set('k', 42, 60);
        $this->assertSame(42, $manager->store()->get('k'));
    }

    public function test_same_named_store_is_reused(): void
    {
        $manager = Cache::create(['stores' => ['array' => ['driver' => 'array']]]);
        $this->assertSame($manager->store('array'), $manager->store('array'));
    }
}
