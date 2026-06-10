<?php

require __DIR__ . '/../vendor/autoload.php';

use JarirAhmed\Cache\Cache;
use JarirAhmed\Cache\Store\ArrayStore;
use JarirAhmed\Cache\Store\RedisStore;

// --- 1. Quick in-memory repository ---
$cache = Cache::repository(new ArrayStore);
$cache->set('greeting', 'hello', 60);
echo $cache->get('greeting') . PHP_EOL;            // hello

// --- 2. remember(): compute once, cache the result ---
$value = $cache->remember('expensive', 300, function () {
    return ['computed' => true, 'at' => time()];
});
echo json_encode($value) . PHP_EOL;

// --- 3. Manager with named stores (config-driven) ---
$manager = Cache::create([
    'default'    => 'mem',
    'prefix'     => 'app:',
    'serializer' => 'php',
    'stores'     => [
        'mem'   => ['driver' => 'array'],
        'files' => ['driver' => 'file', 'path' => sys_get_temp_dir() . '/jarir-cache'],
        'redis' => ['driver' => 'redis', 'host' => '127.0.0.1', 'port' => 6379],
    ],
]);
$manager->store('files')->set('k', 'on disk', 120);
echo $manager->store('files')->get('k') . PHP_EOL;

// --- 4. Counters, add, pull ---
$cache->increment('hits');
$cache->increment('hits', 4);
echo 'hits=' . $cache->get('hits') . PHP_EOL;       // 5

// --- 5. Tags: invalidate a whole group ---
$cache->tags(['users'])->put('u:1', ['name' => 'Sam'], 3600);
$cache->tags(['users'])->flush();                   // drops every users-tagged entry
var_dump($cache->tags(['users'])->get('u:1'));      // NULL

// --- 6. Stampede-protected remember (single-flight) ---
$cache->rememberLocked('report', 600, fn () => 'heavy result');

// --- 7. Redis directly (raw socket OR ext-redis, automatic) ---
if (@fsockopen('127.0.0.1', 6379, $e, $s, 0.3)) {
    $redis = Cache::repository(RedisStore::connect('127.0.0.1', 6379));
    $redis->set('via-redis', 'works', 60);
    echo $redis->get('via-redis') . PHP_EOL;
}
