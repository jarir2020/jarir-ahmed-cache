<?php

namespace JarirAhmed\Cache\Tests;

use JarirAhmed\Cache\Http\CacheMiddleware;
use JarirAhmed\Cache\Http\HttpCache;
use JarirAhmed\Cache\Repository;
use JarirAhmed\Cache\Store\ArrayStore;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class CacheMiddlewareTest extends TestCase
{
    protected Psr17Factory $factory;

    protected function setUp(): void
    {
        $this->factory = new Psr17Factory;
    }

    /** A handler that records hits and returns a fixed body. */
    protected function handler(string $body, int &$calls): RequestHandlerInterface
    {
        $factory = $this->factory;

        return new class($factory, $body, $calls) implements RequestHandlerInterface {
            public function __construct(
                private Psr17Factory $factory,
                private string $body,
                private int &$calls,
            ) {}

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->calls++;
                $response = $this->factory->createResponse(200);
                $response->getBody()->write($this->body);

                return $response;
            }
        };
    }

    protected function middleware(Repository $repo): CacheMiddleware
    {
        return new CacheMiddleware($repo, $this->factory, ttl: 60);
    }

    public function test_caches_get_response_and_skips_handler_second_time(): void
    {
        $repo = new Repository(new ArrayStore);
        $calls = 0;
        $mw = $this->middleware($repo);
        $handler = $this->handler('<p>cached</p>', $calls);

        $req = new ServerRequest('GET', 'https://x.test/page');

        $r1 = $mw->process($req, $handler);
        $r1->getBody()->rewind();
        $this->assertSame('<p>cached</p>', (string) $r1->getBody());
        $this->assertSame(1, $calls);

        $r2 = $mw->process($req, $handler);
        $r2->getBody()->rewind();
        $this->assertSame('<p>cached</p>', (string) $r2->getBody());
        $this->assertSame(1, $calls); // served from cache, handler not called
        $this->assertNotEmpty($r2->getHeaderLine('ETag'));
    }

    public function test_conditional_request_gets_304(): void
    {
        $repo = new Repository(new ArrayStore);
        $calls = 0;
        $mw = $this->middleware($repo);
        $handler = $this->handler('BODY', $calls);

        $req = new ServerRequest('GET', 'https://x.test/page');
        $first = $mw->process($req, $handler);
        $etag = $first->getHeaderLine('ETag');
        $this->assertSame($etag, HttpCache::etag('BODY'));

        $conditional = (new ServerRequest('GET', 'https://x.test/page'))->withHeader('If-None-Match', $etag);
        $r = $mw->process($conditional, $handler);

        $this->assertSame(304, $r->getStatusCode());
        $r->getBody()->rewind();
        $this->assertSame('', (string) $r->getBody());
    }

    public function test_non_get_bypasses_cache(): void
    {
        $repo = new Repository(new ArrayStore);
        $calls = 0;
        $mw = $this->middleware($repo);
        $handler = $this->handler('x', $calls);

        $post = new ServerRequest('POST', 'https://x.test/page');
        $mw->process($post, $handler);
        $mw->process($post, $handler);

        $this->assertSame(2, $calls); // never cached
    }
}
