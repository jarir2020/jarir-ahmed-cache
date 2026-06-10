<?php

namespace JarirAhmed\Cache;

use JarirAhmed\Cache\Psr\Psr16Cache;
use JarirAhmed\Cache\Psr\Psr6Pool;
use JarirAhmed\Cache\Serializer\PhpSerializer;
use JarirAhmed\Cache\Serializer\Serializer;
use JarirAhmed\Cache\Store\ArrayStore;
use JarirAhmed\Cache\Store\Store;

/**
 * Entry point / facade for the cache toolkit.
 *
 *   $cache = Cache::create($config);          // CacheManager (named stores)
 *   $repo  = Cache::repository(new ArrayStore);
 *   $psr16 = Cache::psr16(new RedisStore(...));   // any PSR-16 consumer
 *   $psr6  = Cache::psr6(new FileStore('/tmp'));  // any PSR-6 consumer
 */
class Cache
{
    /** Build a CacheManager from a config array. */
    public static function create(array $config = []): CacheManager
    {
        return new CacheManager($config);
    }

    /** Wrap a Store in the rich Repository API. */
    public static function repository(Store $store, ?Serializer $serializer = null, string $prefix = '', ?int $defaultTtl = null): Repository
    {
        return new Repository($store, $serializer ?? new PhpSerializer, $prefix, $defaultTtl);
    }

    /** Quick in-memory repository (per request). */
    public static function array(): Repository
    {
        return static::repository(new ArrayStore);
    }

    /** PSR-16 SimpleCache over a store. */
    public static function psr16(Store $store, ?Serializer $serializer = null, string $prefix = ''): Psr16Cache
    {
        return new Psr16Cache(static::repository($store, $serializer, $prefix));
    }

    /** PSR-6 CacheItemPool over a store. */
    public static function psr6(Store $store, ?Serializer $serializer = null, string $prefix = ''): Psr6Pool
    {
        return new Psr6Pool($store, $serializer ?? new PhpSerializer, $prefix);
    }
}
