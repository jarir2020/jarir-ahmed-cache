<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Store\Store;
use PHPUnit\Framework\TestCase;

/**
 * One behavioural contract every Store must satisfy. Each backend subclasses this
 * and only implements createStore(); the test bodies are shared.
 */
abstract class StoreContractTestCase extends TestCase
{
    abstract protected function createStore(): Store;

    protected Store $store;

    protected function setUp(): void
    {
        $this->store = $this->createStore();
        $this->store->flush();
    }

    protected function tearDown(): void
    {
        if (isset($this->store)) {
            $this->store->flush();
        }
    }

    public function test_put_and_get(): void
    {
        $this->assertTrue($this->store->put('a', 'hello'));
        $this->assertSame('hello', $this->store->get('a'));
    }

    public function test_miss_returns_null(): void
    {
        $this->assertNull($this->store->get('does-not-exist'));
    }

    public function test_forget(): void
    {
        $this->store->put('a', 'x');
        $this->assertTrue($this->store->forget('a'));
        $this->assertNull($this->store->get('a'));
    }

    public function test_flush(): void
    {
        $this->store->put('a', '1');
        $this->store->put('b', '2');
        $this->store->flush();
        $this->assertNull($this->store->get('a'));
        $this->assertNull($this->store->get('b'));
    }

    public function test_many(): void
    {
        $this->store->put('a', '1');
        $this->store->put('c', '3');

        $result = $this->store->many(['a', 'b', 'c']);

        $this->assertSame('1', $result['a']);
        $this->assertNull($result['b']);
        $this->assertSame('3', $result['c']);
    }

    public function test_put_many(): void
    {
        $this->assertTrue($this->store->putMany(['x' => '10', 'y' => '20']));
        $this->assertSame('10', $this->store->get('x'));
        $this->assertSame('20', $this->store->get('y'));
    }

    public function test_add_only_when_absent(): void
    {
        $this->assertTrue($this->store->add('k', 'first'));
        $this->assertFalse($this->store->add('k', 'second'));
        $this->assertSame('first', $this->store->get('k'));
    }

    public function test_increment_decrement(): void
    {
        $this->assertSame(5, $this->store->increment('counter', 5));
        $this->assertSame(8, $this->store->increment('counter', 3));
        $this->assertSame(6, $this->store->decrement('counter', 2));
    }

    public function test_negative_ttl_deletes(): void
    {
        $this->store->put('a', 'x');
        $this->store->put('a', 'x', -1);
        $this->assertNull($this->store->get('a'));
    }

    public function test_ttl_value_is_readable_immediately(): void
    {
        $this->assertTrue($this->store->put('t', 'v', 60));
        $this->assertSame('v', $this->store->get('t'));
    }
}
