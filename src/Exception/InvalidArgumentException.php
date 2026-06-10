<?php

namespace JarirAhmed\Cache\Exception;

use Psr\SimpleCache\InvalidArgumentException as SimpleCacheInvalidArgument;
use Psr\Cache\InvalidArgumentException as Psr6InvalidArgument;

/** Invalid key/argument. Satisfies both PSR-16 and PSR-6 invalid-argument types. */
class InvalidArgumentException extends \InvalidArgumentException implements SimpleCacheInvalidArgument, Psr6InvalidArgument
{
}
