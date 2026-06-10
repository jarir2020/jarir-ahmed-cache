<?php

namespace JarirAhmed\Cache;

use PDO;
use JarirAhmed\Cache\Exception\CacheException;
use JarirAhmed\Cache\Serializer\IgbinarySerializer;
use JarirAhmed\Cache\Serializer\JsonSerializer;
use JarirAhmed\Cache\Serializer\PhpSerializer;
use JarirAhmed\Cache\Serializer\Serializer;
use JarirAhmed\Cache\Store\ApcuStore;
use JarirAhmed\Cache\Store\ArrayStore;
use JarirAhmed\Cache\Store\FileStore;
use JarirAhmed\Cache\Store\MemcachedStore;
use JarirAhmed\Cache\Store\NullStore;
use JarirAhmed\Cache\Store\PdoStore;
use JarirAhmed\Cache\Store\RedisStore;
use JarirAhmed\Cache\Store\Store;
use JarirAhmed\Cache\Store\TieredStore;

/**
 * Resolves named cache stores from a config array and wraps each in a Repository.
 *
 *   $cache = new CacheManager([
 *       'default' => 'redis',
 *       'prefix'  => 'app:',
 *       'serializer' => 'php',
 *       'stores' => [
 *           'redis' => ['driver' => 'redis', 'host' => '127.0.0.1'],
 *           'file'  => ['driver' => 'file', 'path' => sys_get_temp_dir().'/cache'],
 *       ],
 *   ]);
 *   $cache->store()->remember('k', 60, fn () => compute());
 */
class CacheManager
{
    /** @var array<string,Repository> */
    protected array $resolved = [];

    public function __construct(
        protected array $config = [],
    ) {}

    /** Get a Repository for a named store (or the default). */
    public function store(?string $name = null): Repository
    {
        $name ??= $this->config['default'] ?? 'array';

        return $this->resolved[$name] ??= $this->build($name);
    }

    /** Build a bare Store (no Repository wrapper) for a config name. */
    public function makeStore(?string $name = null): Store
    {
        $name ??= $this->config['default'] ?? 'array';
        $config = $this->config['stores'][$name] ?? ($name === 'array' ? ['driver' => 'array'] : null);

        if ($config === null) {
            throw new CacheException("Cache store '{$name}' is not configured.");
        }

        return $this->driver($config['driver'] ?? $name, $config);
    }

    protected function build(string $name): Repository
    {
        return new Repository(
            $this->makeStore($name),
            $this->serializer(),
            (string) ($this->config['prefix'] ?? ''),
            $this->config['default_ttl'] ?? null,
        );
    }

    protected function driver(string $driver, array $config): Store
    {
        return match ($driver) {
            'array'     => new ArrayStore,
            'null'      => new NullStore,
            'file'      => new FileStore($config['path'] ?? (sys_get_temp_dir().'/jarir-cache')),
            'apcu'      => new ApcuStore,
            'redis'     => RedisStore::connect(
                $config['host'] ?? '127.0.0.1',
                (int) ($config['port'] ?? 6379),
                (float) ($config['timeout'] ?? 2.0),
                $config['password'] ?? null,
                (int) ($config['database'] ?? 0),
                (bool) ($config['prefer_extension'] ?? true),
            ),
            'memcached' => MemcachedStore::connect(
                $config['host'] ?? '127.0.0.1',
                (int) ($config['port'] ?? 11211),
                (float) ($config['timeout'] ?? 2.0),
                (bool) ($config['prefer_extension'] ?? true),
            ),
            'pdo'       => new PdoStore($this->pdo($config), $config['table'] ?? 'cache'),
            'tiered'    => new TieredStore(array_map(
                fn (string $layer) => $this->makeStore($layer),
                $config['layers'] ?? ['array'],
            )),
            default     => throw new CacheException("Unknown cache driver '{$driver}'."),
        };
    }

    protected function pdo(array $config): PDO
    {
        if (isset($config['pdo']) && $config['pdo'] instanceof PDO) {
            return $config['pdo'];
        }

        if (empty($config['dsn'])) {
            throw new CacheException("PDO cache store needs a 'pdo' instance or a 'dsn'.");
        }

        return new PDO($config['dsn'], $config['username'] ?? null, $config['password'] ?? null);
    }

    protected function serializer(): Serializer
    {
        $s = $this->config['serializer'] ?? 'php';

        if ($s instanceof Serializer) {
            return $s;
        }

        return match ($s) {
            'json'     => new JsonSerializer,
            'igbinary' => new IgbinarySerializer,
            default    => new PhpSerializer,
        };
    }
}
