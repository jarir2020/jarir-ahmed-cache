<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Repository;
use JarirAhmed\Cache\Serializer\JsonSerializer;
use JarirAhmed\Cache\Store\ArrayStore;
use PHPUnit\Framework\TestCase;

class RepositoryTest extends TestCase
{
    protected function repo(): Repository
    {
        return new Repository(new ArrayStore);
    }

    public function test_round_trips_complex_values(): void
    {
        $repo = $this->repo();
        $value = ['a' => 1, 'b' => [2, 3], 'c' => true, 'd' => null];

        $repo->set('x', $value);
        $this->assertSame($value, $repo->get('x'));
    }

    public function test_get_default_on_miss(): void
    {
        $this->assertSame('fallback', $this->repo()->get('nope', 'fallback'));
    }

    public function test_stores_null_distinctly_from_miss(): void
    {
        $repo = $this->repo();
        $repo->set('n', null);
        $this->assertTrue($repo->has('n'));
        $this->assertNull($repo->get('n', 'default-should-not-show'));
    }

    public function test_remember_computes_once(): void
    {
        $repo = $this->repo();
        $calls = 0;
        $fn = function () use (&$calls) { $calls++; return 'computed'; };

        $this->assertSame('computed', $repo->remember('k', 60, $fn));
        $this->assertSame('computed', $repo->remember('k', 60, $fn));
        $this->assertSame(1, $calls);
    }

    public function test_add_and_pull(): void
    {
        $repo = $this->repo();
        $this->assertTrue($repo->add('k', 'v'));
        $this->assertFalse($repo->add('k', 'v2'));
        $this->assertSame('v', $repo->pull('k'));
        $this->assertFalse($repo->has('k'));
    }

    public function test_increment_and_read_back(): void
    {
        $repo = $this->repo();
        $this->assertSame(3, $repo->increment('hits', 3));
        $this->assertSame(5, $repo->increment('hits', 2));
        $this->assertSame(5, $repo->get('hits')); // tolerant decode of raw counter
    }

    public function test_get_many(): void
    {
        $repo = $this->repo();
        $repo->setMany(['a' => 1, 'b' => 2]);
        $this->assertSame(['a' => 1, 'b' => 2, 'c' => null], $repo->getMany(['a', 'b', 'c']));
    }

    public function test_prefix_isolation(): void
    {
        $store = new ArrayStore;
        $r1 = new Repository($store, prefix: 'p1:');
        $r2 = new Repository($store, prefix: 'p2:');
        $r1->set('k', 'one');
        $r2->set('k', 'two');
        $this->assertSame('one', $r1->get('k'));
        $this->assertSame('two', $r2->get('k'));
    }

    public function test_json_serializer(): void
    {
        $repo = new Repository(new ArrayStore, new JsonSerializer);
        $repo->set('k', ['hello' => 'world']);
        $this->assertSame(['hello' => 'world'], $repo->get('k'));
    }
}
