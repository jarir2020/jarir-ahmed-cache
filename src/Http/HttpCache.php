<?php

namespace JarirAhmed\Cache\Http;

use DateTimeInterface;

/**
 * HTTP response caching helpers: ETag / Last-Modified validators and conditional
 * requests (If-None-Match / If-Modified-Since → 304 Not Modified).
 *
 * The core is pure and framework-agnostic: prepare() takes the body, options and
 * request headers, and returns {status, headers, body} — easy to test and to wire
 * into any framework. serve() is the raw-PHP convenience that reads globals and
 * emits the result.
 */
class HttpCache
{
    /** Strong or weak entity tag for a body. */
    public static function etag(string $content, bool $weak = false): string
    {
        return ($weak ? 'W/' : '').'"'.sha1($content).'"';
    }

    /**
     * Decide a response for a body + caching options against the request headers.
     *
     * Options:
     *   etag          bool|string   true => auto, or supply your own tag
     *   weak          bool          weak ETag when auto
     *   last_modified int|DateTimeInterface
     *   cache_control string|CacheControl
     *
     * @param array<string,string> $requestHeaders header name => value (any case)
     * @return array{status:int, headers:array<string,string>, body:string}
     */
    public static function prepare(string $content, array $options = [], array $requestHeaders = []): array
    {
        $headers = [];

        $etag = null;
        if (($options['etag'] ?? false) !== false) {
            $etag = is_string($options['etag'])
                ? $options['etag']
                : self::etag($content, (bool) ($options['weak'] ?? false));
            $headers['ETag'] = $etag;
        }

        $lastModified = null;
        if (isset($options['last_modified'])) {
            $lm = $options['last_modified'];
            $lastModified = $lm instanceof DateTimeInterface ? $lm->getTimestamp() : (int) $lm;
            $headers['Last-Modified'] = gmdate('D, d M Y H:i:s', $lastModified).' GMT';
        }

        if (isset($options['cache_control'])) {
            $headers['Cache-Control'] = (string) $options['cache_control'];
        }

        if (self::notModified($requestHeaders, $etag, $lastModified)) {
            return ['status' => 304, 'headers' => $headers, 'body' => ''];
        }

        return ['status' => 200, 'headers' => $headers, 'body' => $content];
    }

    /**
     * True when the request's validators say the client's copy is still fresh.
     * If-None-Match takes precedence over If-Modified-Since (per RFC 7232).
     *
     * @param array<string,string> $requestHeaders
     */
    public static function notModified(array $requestHeaders, ?string $etag, ?int $lastModified): bool
    {
        $headers = [];
        foreach ($requestHeaders as $name => $value) {
            $headers[strtolower($name)] = $value;
        }

        if (isset($headers['if-none-match'])) {
            return self::etagMatches($headers['if-none-match'], $etag);
        }

        if ($lastModified !== null && isset($headers['if-modified-since'])) {
            $since = strtotime($headers['if-modified-since']);

            return $since !== false && $lastModified <= $since;
        }

        return false;
    }

    /** Raw-PHP convenience: read globals, send headers + status, return body to echo. */
    public static function serve(string $content, array $options = []): string
    {
        $result = self::prepare($content, $options, self::headersFromGlobals());

        if (! headers_sent()) {
            http_response_code($result['status']);
            foreach ($result['headers'] as $name => $value) {
                header("{$name}: {$value}");
            }
        }

        return $result['body'];
    }

    /** @return array<string,string> request headers from $_SERVER */
    public static function headersFromGlobals(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$name] = $value;
            }
        }

        return $headers;
    }

    protected static function etagMatches(string $ifNoneMatch, ?string $etag): bool
    {
        if ($etag === null) {
            return false;
        }

        if (trim($ifNoneMatch) === '*') {
            return true;
        }

        // weak comparison: ignore the W/ prefix on both sides (fine for GET/HEAD)
        $normalize = fn (string $t): string => trim(preg_replace('/^W\//', '', trim($t)));
        $target = $normalize($etag);

        foreach (explode(',', $ifNoneMatch) as $candidate) {
            if ($normalize($candidate) === $target) {
                return true;
            }
        }

        return false;
    }
}
