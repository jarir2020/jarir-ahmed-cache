<?php

namespace JarirAhmed\Cache\Exception;

use Psr\SimpleCache\CacheException as SimpleCacheException;
use Psr\Cache\CacheException as Psr6CacheException;

/** General cache failure. Implements both PSR cache exception markers. */
class CacheException extends \RuntimeException implements SimpleCacheException, Psr6CacheException
{
}
