<?php

namespace JarirAhmed\Cache\Store;

use JarirAhmed\Cache\Exception\CacheException;

/**
 * Filesystem store. One file per key, sharded into sub-directories to avoid huge
 * flat folders. Each file begins with a 10-digit expiry timestamp (0 = forever)
 * followed by the payload. Writes are atomic (temp file + rename).
 */
class FileStore implements Store
{
    public function __construct(
        protected string $directory,
        protected int $dirPermission = 0775,
    ) {
        $this->directory = rtrim($directory, '/\\');
        $this->ensureDirectory($this->directory);
    }

    public function get(string $key): ?string
    {
        $path = $this->path($key);

        if (! is_file($path)) {
            return null;
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return null;
        }

        try {
            $expires = (int) fread($handle, 10);

            if ($expires !== 0 && $expires <= time()) {
                fclose($handle);
                @unlink($path);
                return null;
            }

            $payload = stream_get_contents($handle);
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }

        return $payload === false ? null : $payload;
    }

    public function many(array $keys): array
    {
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = $this->get($key);
        }

        return $out;
    }

    public function put(string $key, string $value, ?int $ttl = null): bool
    {
        if ($ttl !== null && $ttl < 0) {
            return $this->forget($key);
        }

        $path = $this->path($key);
        $this->ensureDirectory(dirname($path));

        $expires = ($ttl === null || $ttl === 0) ? 0 : time() + $ttl;
        $contents = str_pad((string) $expires, 10, '0', STR_PAD_LEFT).$value;

        $tmp = $path.'.'.bin2hex(random_bytes(6)).'.tmp';

        if (@file_put_contents($tmp, $contents, LOCK_EX) === false) {
            throw new CacheException("Unable to write cache file for key '{$key}'.");
        }

        if (! @rename($tmp, $path)) {
            @unlink($tmp);
            return false;
        }

        return true;
    }

    public function putMany(array $values, ?int $ttl = null): bool
    {
        $ok = true;
        foreach ($values as $key => $value) {
            $ok = $this->put($key, $value, $ttl) && $ok;
        }

        return $ok;
    }

    public function add(string $key, string $value, ?int $ttl = null): bool
    {
        // Not perfectly atomic across processes, but the existence check + the
        // rename keeps the window tiny. Use Redis/Memcached for hard atomicity.
        if ($this->get($key) !== null) {
            return false;
        }

        return $this->put($key, $value, $ttl);
    }

    public function increment(string $key, int $by = 1): int|false
    {
        $current = $this->get($key);
        $value = ($current === null ? 0 : (int) $current) + $by;
        $this->put($key, (string) $value, $this->remainingTtl($key));

        return $value;
    }

    public function decrement(string $key, int $by = 1): int|false
    {
        return $this->increment($key, -$by);
    }

    public function forget(string $key): bool
    {
        $path = $this->path($key);

        return is_file($path) ? @unlink($path) : false;
    }

    public function flush(): bool
    {
        if (! is_dir($this->directory)) {
            return true;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        return true;
    }

    protected function remainingTtl(string $key): ?int
    {
        $path = $this->path($key);
        if (! is_file($path)) {
            return null;
        }
        $expires = (int) file_get_contents($path, false, null, 0, 10);

        return $expires === 0 ? null : max(0, $expires - time());
    }

    protected function path(string $key): string
    {
        $hash = sha1($key);

        return $this->directory.'/'.substr($hash, 0, 2).'/'.substr($hash, 2, 2).'/'.$hash;
    }

    protected function ensureDirectory(string $dir): void
    {
        if (! is_dir($dir) && ! @mkdir($dir, $this->dirPermission, true) && ! is_dir($dir)) {
            throw new CacheException("Unable to create cache directory '{$dir}'.");
        }
    }
}
