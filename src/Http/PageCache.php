<?php

namespace JarirAhmed\Cache\Http;

use JarirAhmed\Cache\Repository;

/**
 * Full-page (output) cache. Stores rendered HTML in a Repository and serves it on
 * later requests, layering ETag + conditional-GET on top so repeat visitors get a
 * cheap 304.
 *
 * Pure entry point — handle() — returns {status, headers, body} and is fully
 * testable. render()/start()/end() are raw-PHP conveniences around it.
 */
class PageCache
{
    public function __construct(
        protected Repository $repository,
        protected int $ttl = 60,
        protected string $prefix = 'page:',
    ) {}

    /**
     * Return a cached page or produce+cache it, with validators applied.
     *
     * @param array<string,string> $requestHeaders
     * @return array{status:int, headers:array<string,string>, body:string, hit:bool}
     */
    public function handle(string $key, callable $producer, array $requestHeaders = [], array $options = []): array
    {
        $body = $this->repository->get($this->prefix.$key);
        $hit = $body !== null;

        if (! $hit) {
            $body = (string) $producer();
            $this->repository->set($this->prefix.$key, $body, $this->ttl);
        }

        $options += [
            'etag' => true,
            'cache_control' => (string) CacheControl::make()->public()->maxAge($this->ttl),
        ];

        return HttpCache::prepare($body, $options, $requestHeaders) + ['hit' => $hit];
    }

    /** Raw-PHP: produce/serve the page, emit headers + status, return body to echo. */
    public function render(string $key, callable $producer, array $options = []): string
    {
        $result = $this->handle($key, $producer, HttpCache::headersFromGlobals(), $options);

        if (! headers_sent()) {
            http_response_code($result['status']);
            foreach ($result['headers'] as $name => $value) {
                header("{$name}: {$value}");
            }
        }

        return $result['body'];
    }

    /**
     * Output-buffer style. Returns the cached HTML (echo it and stop) on a hit, or
     * null on a miss — in which case it starts an output buffer; call end($key)
     * after rendering to capture and store it.
     */
    public function start(string $key): ?string
    {
        $body = $this->repository->get($this->prefix.$key);

        if ($body !== null) {
            return $body;
        }

        ob_start();

        return null;
    }

    /** Capture the active output buffer, cache it, and return the HTML. */
    public function end(string $key): string
    {
        $body = (string) ob_get_clean();
        $this->repository->set($this->prefix.$key, $body, $this->ttl);

        return $body;
    }

    public function forget(string $key): bool
    {
        return $this->repository->delete($this->prefix.$key);
    }
}
