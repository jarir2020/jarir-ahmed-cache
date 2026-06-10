<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Http\CacheControl;
use JarirAhmed\Cache\Http\HttpCache;
use PHPUnit\Framework\TestCase;

class HttpCacheTest extends TestCase
{
    public function test_etag_strong_and_weak(): void
    {
        $this->assertSame('"'.sha1('body').'"', HttpCache::etag('body'));
        $this->assertSame('W/"'.sha1('body').'"', HttpCache::etag('body', weak: true));
    }

    public function test_cache_control_builder(): void
    {
        $cc = (string) CacheControl::make()->public()->maxAge(3600)->staleWhileRevalidate(60);
        $this->assertSame('public, max-age=3600, stale-while-revalidate=60', $cc);
    }

    public function test_prepare_200_sets_validators(): void
    {
        $r = HttpCache::prepare('hello', ['etag' => true, 'cache_control' => 'public, max-age=60']);

        $this->assertSame(200, $r['status']);
        $this->assertSame('hello', $r['body']);
        $this->assertSame(HttpCache::etag('hello'), $r['headers']['ETag']);
        $this->assertSame('public, max-age=60', $r['headers']['Cache-Control']);
    }

    public function test_if_none_match_yields_304(): void
    {
        $etag = HttpCache::etag('hello');
        $r = HttpCache::prepare('hello', ['etag' => true], ['If-None-Match' => $etag]);

        $this->assertSame(304, $r['status']);
        $this->assertSame('', $r['body']);
        $this->assertSame($etag, $r['headers']['ETag']);
    }

    public function test_if_none_match_wildcard(): void
    {
        $r = HttpCache::prepare('x', ['etag' => true], ['if-none-match' => '*']);
        $this->assertSame(304, $r['status']);
    }

    public function test_if_modified_since_yields_304(): void
    {
        $modified = strtotime('2020-01-01 00:00:00 GMT');
        $since = gmdate('D, d M Y H:i:s', $modified + 10).' GMT';

        $r = HttpCache::prepare('x', ['last_modified' => $modified], ['If-Modified-Since' => $since]);
        $this->assertSame(304, $r['status']);
    }

    public function test_if_modified_since_stale_yields_200(): void
    {
        $modified = strtotime('2020-01-01 00:00:00 GMT');
        $since = gmdate('D, d M Y H:i:s', $modified - 10).' GMT';

        $r = HttpCache::prepare('x', ['last_modified' => $modified], ['If-Modified-Since' => $since]);
        $this->assertSame(200, $r['status']);
    }

    public function test_none_match_takes_precedence_over_modified_since(): void
    {
        // ETag does NOT match => 200, even though IMS would say fresh
        $r = HttpCache::prepare('hello', [
            'etag' => true,
            'last_modified' => 100,
        ], [
            'If-None-Match' => '"different"',
            'If-Modified-Since' => gmdate('D, d M Y H:i:s', 1000).' GMT',
        ]);

        $this->assertSame(200, $r['status']);
    }
}
