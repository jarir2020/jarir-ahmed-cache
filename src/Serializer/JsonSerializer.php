<?php

namespace JarirAhmed\Cache\Serializer;

use JarirAhmed\Cache\Exception\CacheException;

/**
 * JSON serializer — human-readable payloads, portable across languages.
 * Note: only handles JSON-safe values (scalars/arrays, JsonSerializable). Objects
 * come back as arrays. Use PhpSerializer if you cache rich objects.
 */
class JsonSerializer implements Serializer
{
    public function __construct(
        protected int $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        protected bool $assoc = true,
    ) {}

    public function serialize(mixed $value): string
    {
        $json = json_encode($value, $this->flags);

        if ($json === false) {
            throw new CacheException('JSON serialize failed: '.json_last_error_msg());
        }

        return $json;
    }

    public function unserialize(string $payload): mixed
    {
        return json_decode($payload, $this->assoc);
    }
}
