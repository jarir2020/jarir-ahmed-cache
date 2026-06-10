<?php

namespace JarirAhmed\Cache\Bridge;

use JarirAhmed\Cache\Cache;
use JarirAhmed\Cache\CacheManager;
use JarirAhmed\Cache\Repository;
use Nemesis\Core\Config;
use Nemesis\Core\ServiceProvider;

/**
 * Auto-discovered service provider for the Nemesis framework.
 *
 * Nemesis finds this via the package's composer.json `extra.nemesis.providers`
 * (the same idea as Laravel's `extra.laravel`). It only registers lazy container
 * bindings — nothing is instantiated until the app actually resolves `cache`, so
 * the package sits dormant in vendor/ until used.
 *
 * This class only loads under Nemesis (it extends Nemesis\Core\ServiceProvider);
 * the package stays fully framework-agnostic everywhere else.
 *
 *   $cache = app('cache');                 // CacheManager, built on first use
 *   $cache->store()->remember('k', 60, fn () => compute());
 */
class NemesisServiceProvider extends ServiceProvider
{
    public function register()
    {
        // The configured manager (reads config/cache.php if present).
        $this->container->singleton(CacheManager::class, function () {
            $config = Config::get('cache');

            return Cache::create(is_array($config) ? $config : [
                'default' => 'array',
                'stores'  => ['array' => ['driver' => 'array']],
            ]);
        });

        // Friendly aliases: app('cache') => manager, app('cache.store') => default repo.
        $this->container->singleton('cache', fn ($c) => $c->make(CacheManager::class));
        $this->container->singleton('cache.store', fn ($c) => $c->make(CacheManager::class)->store());

        // Allow type-hinting the Repository directly.
        $this->container->bind(Repository::class, fn ($c) => $c->make(CacheManager::class)->store());
    }
}
