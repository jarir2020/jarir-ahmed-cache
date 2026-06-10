<?php

namespace JarirAhmed\Cache\Http;

use JarirAhmed\Cache\Repository;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 middleware that caches safe (GET/HEAD) responses and serves conditional
 * 304s. Drops into Slim, Mezzio, Laminas, Laravel (via adapter), etc.
 *
 * Requires a PSR-17 ResponseFactory to rebuild responses on a cache hit.
 */
class CacheMiddleware implements MiddlewareInterface
{
    public function __construct(
        protected Repository $repository,
        protected ResponseFactoryInterface $responseFactory,
        protected int $ttl = 60,
        protected string $prefix = 'http:',
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $handler->handle($request);
        }

        $key = $this->prefix.sha1($request->getMethod().' '.(string) $request->getUri());
        $requestHeaders = $this->flattenHeaders($request);

        $cached = $this->repository->get($key);

        if (is_array($cached)) {
            return $this->respond($cached, $requestHeaders);
        }

        $response = $handler->handle($request);

        if ($response->getStatusCode() === 200) {
            $body = (string) $response->getBody();
            if ($response->getBody()->isSeekable()) {
                $response->getBody()->rewind();
            }

            $this->repository->set($key, [
                'status'  => 200,
                'headers' => $response->getHeaders(),
                'body'    => $body,
            ], $this->ttl);

            return $this->respond(['status' => 200, 'headers' => $response->getHeaders(), 'body' => $body], $requestHeaders);
        }

        return $response;
    }

    /**
     * @param array{status:int, headers:array, body:string} $cached
     * @param array<string,string> $requestHeaders
     */
    protected function respond(array $cached, array $requestHeaders): ResponseInterface
    {
        $prepared = HttpCache::prepare($cached['body'], ['etag' => true], $requestHeaders);

        $response = $this->responseFactory->createResponse($prepared['status']);

        // replay the origin headers (flattened) ...
        foreach ($cached['headers'] as $name => $value) {
            $response = $response->withHeader($name, $value);
        }
        // ... then the cache validators (ETag, etc.)
        foreach ($prepared['headers'] as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        if ($prepared['status'] !== 304) {
            $response->getBody()->write($prepared['body']);
        }

        return $response;
    }

    /** @return array<string,string> */
    protected function flattenHeaders(ServerRequestInterface $request): array
    {
        $out = [];
        foreach ($request->getHeaders() as $name => $values) {
            $out[$name] = implode(', ', $values);
        }

        return $out;
    }
}
