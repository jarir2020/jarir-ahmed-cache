<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Cache;
use JarirAhmed\Cache\Exception\InvalidArgumentException;
use JarirAhmed\Cache\Store\ArrayStore;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Psr\SimpleCache\CacheInterface;

class PsrTest extends TestCase
{
    public function test_psr16_is_a_psr16_cache(): void
    {
        $cache = Cache::psr16(new ArrayStore);
        $this->assertInstanceOf(CacheInterface::class, $cache);

        $cache->set('k', 'v', 60);
        $this->assertSame('v', $cache->get('k'));
        $this->assertTrue($cache->has('k'));
        $cache->delete('k');
        $this->assertSame('def', $cache->get('k', 'def'));
    }

    public function test_psr16_multiple(): void
    {
        $cache = Cache::psr16(new ArrayStore);
        $cache->setMultiple(['a' => 1, 'b' => 2]);
        $this->assertSame(['a' => 1, 'b' => 2], iterator_to_array((function () use ($cache) {
            yield from $cache->getMultiple(['a', 'b']);
        })()));
        $cache->deleteMultiple(['a', 'b']);
        $this->assertFalse($cache->has('a'));
    }

    public function test_psr16_rejects_reserved_key_chars(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Cache::psr16(new ArrayStore)->get('bad{key}');
    }

    public function test_psr6_is_a_pool(): void
    {
        $pool = Cache::psr6(new ArrayStore);
        $this->assertInstanceOf(CacheItemPoolInterface::class, $pool);

        $item = $pool->getItem('k');
        $this->assertFalse($item->isHit());

        $item->set(['data' => 1])->expiresAfter(60);
        $pool->save($item);

        $fetched = $pool->getItem('k');
        $this->assertTrue($fetched->isHit());
        $this->assertSame(['data' => 1], $fetched->get());
    }

    public function test_psr6_deferred_commit(): void
    {
        $pool = Cache::psr6(new ArrayStore);
        $item = $pool->getItem('d')->set('later');
        $pool->saveDeferred($item);

        // deferred writes land only after commit()
        $pool->commit();
        $this->assertTrue($pool->getItem('d')->isHit());
        $this->assertSame('later', $pool->getItem('d')->get());
    }
}
