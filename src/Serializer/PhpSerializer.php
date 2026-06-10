<?php

namespace JarirAhmed\Cache\Serializer;

/** Default serializer using native serialize()/unserialize(). Handles any value. */
class PhpSerializer implements Serializer
{
    public function serialize(mixed $value): string
    {
        return \serialize($value);
    }

    public function unserialize(string $payload): mixed
    {
        // Suppress the native warning on malformed input; callers treat false as
        // "not a serialized payload" (e.g. raw integer counters from increment()).
        return @\unserialize($payload);
    }
}
