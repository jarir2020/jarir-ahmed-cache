# jarir-ahmed/cache — build plan & progress

Framework-agnostic PHP caching toolkit. Namespace `JarirAhmed\Cache`. PHP 8.1+.

## Architecture

```
Store (contract, works on serialized string payloads + ttl)
 ├ ArrayStore      per-request memory
 ├ FileStore       filesystem, expiry header per file
 ├ ApcuStore       ext-apcu shared memory (optional)
 ├ RedisStore      raw-socket RESP client + phpredis fast-path
 ├ MemcachedStore  raw-socket text protocol + ext-memcached fast-path
 ├ PdoStore        sqlite/mysql table, self-healing
 ├ NullStore       black hole
 └ TieredStore     L1 + L2 (e.g. Array + Redis), read-through/write-through

Serializer (php | json | igbinary)

Repository  (rich API over a Store)
  get/set/has/delete/clear, getMultiple/setMultiple/deleteMultiple,
  remember/rememberForever, add/pull/forever, increment/decrement,
  prefix/namespace, default ttl, serializer, stale-while-revalidate

Psr16Cache  implements Psr\SimpleCache\CacheInterface  (wraps Repository)
Psr6Pool    implements Psr\Cache\CacheItemPoolInterface (wraps Store)

Lock        atomic acquire/release/block; single-flight for remember()
TaggedCache tag-version invalidation (flush groups)

Http\HttpCache   ETag, Last-Modified, Cache-Control, 304 conditional
Http\PageCache   full-page output-buffer cache + PSR-15 middleware

Bridge      Laravel Store adapter, Symfony=PSR-6 native, raw helpers

CacheManager / Cache::create($config)  named stores + factory
```

## Phases (confirm after each)

- [x] **P0** scaffold: composer.json, dirs, PLAN
- [x] **P1** stores + serializers + Repository + PSR-16 + PSR-6
- [x] **P1 test** contract across every store; live Redis(6379)+Memcached(11211) — 108 pass, 10 skip (apcu)
- [x] **P2** tags + locks + stampede single-flight — 119 pass
- [x] **P3** HTTP caching (ETag/304, Cache-Control, PageCache, PSR-15) — 135 pass
- [x] **P4** bridges + README + CI + examples; git pushed + v1.0.0 tagged (Packagist submit pending)
      repo: https://github.com/jarir2020/jarir-ahmed-cache

## Runtime (this machine)
ext-redis ✓, ext-memcached ✓ (just installed), Redis :6379 ✓, Memcached :11211 ✓.
No apcu/igbinary — those stores/serializers degrade gracefully (skip tests if absent).

## Design notes
- Store payloads are serialized **strings**; Store-level `null` always means MISS
  (stored null serializes to "N;"), so no miss/null ambiguity.
- ttl: null/0 = forever; negative = expired-now (delete). Native ttl on redis/memcached/apcu;
  timestamp-tracked on file/array/pdo.
- increment/decrement operate on raw integers (native where possible; emulated+locked else).
- prefix applied in Repository, stores stay prefix-agnostic.
