<?php

namespace JarirAhmed\Cache\Exception;

/** Thrown when a blocking lock acquire exceeds its wait timeout. */
class LockTimeoutException extends CacheException
{
}
