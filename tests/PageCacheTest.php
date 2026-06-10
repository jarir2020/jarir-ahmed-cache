<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Http\HttpCache;
use JarirAhmed\Cache\Http\PageCache;
use JarirAhmed\Cache\Repository;
use JarirAhmed\Cache\Store\ArrayStore;
use PHPUnit\Framework\TestCase;

class PageCacheTest extends TestCase
{
    protected function page(): PageCache
    {
        return new PageCache(new Repository(new ArrayStore), ttl: 60);
    }

    public function test_miss_then_hit(): void
    {
        $page = $this->page();
        $calls = 0;
        $producer = function () use (&$calls) { $calls++; return '<h1>Hi</h1>'; };

        $first = $page->handle('home', $producer);
        $this->assertFalse($first['hit']);
        $this->assertSame('<h1>Hi</h1>', $first['body']);
        $this->assertSame(200, $first['status']);
        $this->assertArrayHasKey('ETag', $first['headers']);

        $second = $page->handle('home', $producer);
        $this->assertTrue($second['hit']);
        $this->assertSame(1, $calls); // producer not called again
    }

    public function test_conditional_304_on_repeat_visit(): void
    {
        $page = $this->page();
        $first = $page->handle('home', fn () => 'BODY');
        $etag = $first['headers']['ETag'];

        $second = $page->handle('home', fn () => 'BODY', ['If-None-Match' => $etag]);
        $this->assertSame(304, $second['status']);
        $this->assertSame('', $second['body']);
    }

    public function test_default_cache_control_present(): void
    {
        $r = $this->page()->handle('home', fn () => 'x');
        $this->assertSame('public, max-age=60', $r['headers']['Cache-Control']);
    }

    public function test_output_buffer_helpers(): void
    {
        $page = $this->page();

        // miss => start() returns null and opens a buffer
        $this->assertNull($page->start('p'));
        echo 'rendered-output';
        $body = $page->end('p');
        $this->assertSame('rendered-output', $body);

        // hit => start() returns the cached body
        $this->assertSame('rendered-output', $page->start('p'));
    }

    public function test_forget(): void
    {
        $page = $this->page();
        $page->handle('home', fn () => 'x');
        $this->assertTrue($page->forget('home'));

        $calls = 0;
        $page->handle('home', function () use (&$calls) { $calls++; return 'y'; });
        $this->assertSame(1, $calls); // produced again after forget
    }
}
