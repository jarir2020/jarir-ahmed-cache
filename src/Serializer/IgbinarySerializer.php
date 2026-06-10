<?php

namespace JarirAhmed\Cache\Serializer;

use JarirAhmed\Cache\Exception\CacheException;

/** Compact, fast binary serializer. Requires ext-igbinary. */
class IgbinarySerializer implements Serializer
{
    public function __construct()
    {
        if (! function_exists('igbinary_serialize')) {
            throw new CacheException('ext-igbinary is not loaded.');
        }
    }

    public static function supported(): bool
    {
        return function_exists('igbinary_serialize');
    }

    public function serialize(mixed $value): string
    {
        return igbinary_serialize($value);
    }

    public function unserialize(string $payload): mixed
    {
        return igbinary_unserialize($payload);
    }
}
