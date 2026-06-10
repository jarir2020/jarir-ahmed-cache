<?php

namespace JarirAhmed\Cache\Serializer;

/** Turns arbitrary PHP values into storable strings and back. */
interface Serializer
{
    public function serialize(mixed $value): string;

    public function unserialize(string $payload): mixed;
}
