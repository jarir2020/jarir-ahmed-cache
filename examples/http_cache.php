<?php

require __DIR__ . '/../vendor/autoload.php';

use JarirAhmed\Cache\Cache;
use JarirAhmed\Cache\Http\CacheControl;
use JarirAhmed\Cache\Http\HttpCache;
use JarirAhmed\Cache\Http\PageCache;
use JarirAhmed\Cache\Store\ArrayStore;

// --- A. Conditional response with ETag (raw PHP) ---
// In a real request, HttpCache::serve() reads $_SERVER and emits headers + 304.
$body = '{"user":1}';
$result = HttpCache::prepare($body, [
    'etag'          => true,
    'cache_control' => CacheControl::make()->public()->maxAge(60),
], [
    // simulate the browser re-validating with the tag it got last time
    'If-None-Match' => HttpCache::etag($body),
]);

echo "status: {$result['status']}\n";              // 304
echo 'headers: ' . json_encode($result['headers']) . PHP_EOL;

// --- B. Full-page cache ---
$page = new PageCache(Cache::repository(new ArrayStore), ttl: 120);

$render = function () {
    // pretend this is an expensive template render
    return "<html><body>Generated at " . date('H:i:s') . "</body></html>";
};

$first  = $page->handle('home', $render);            // miss -> renders
$second = $page->handle('home', $render);            // hit  -> cached
echo 'first hit? ' . var_export($first['hit'], true) . PHP_EOL;   // false
echo 'second hit? ' . var_export($second['hit'], true) . PHP_EOL; // true

// Output-buffer style (drop into any PHP page):
//   if (($html = $page->start('home')) !== null) { echo $html; return; }
//   ... render your page ...
//   echo $page->end('home');
