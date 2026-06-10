# Changelog

All notable changes to `jarir-ahmed/cache` are documented here. Follows
[Keep a Changelog](https://keepachangelog.com/) and [SemVer](https://semver.org/).

## [1.0.0] - 2026-06-08

### Added
- Framework-agnostic `Store` contract with 8 backends: Array, File, APCu, Redis,
  Memcached, PDO, Null, Tiered (multi-layer L1/L2).
- Dependency-free **raw-socket** Redis (RESP) and Memcached (text protocol)
  clients, with automatic `ext-redis` / `ext-memcached` fast-paths.
- `Repository` rich API: `get/set/has/delete/clear`, `getMany/setMany`,
  `remember/rememberForever`, `add/pull/forever`, `increment/decrement`,
  prefix/namespace, default TTL, pluggable serializers (php/json/igbinary).
- **PSR-16** (`Psr16Cache`) and **PSR-6** (`Psr6Pool`/`CacheItem`) adapters.
- **Tags** (`TaggedCache`/`TagSet`) with group invalidation.
- **Atomic locks** (`Lock`/`StoreLock`) and **stampede-protected** single-flight
  `rememberLocked()`.
- **HTTP caching**: `CacheControl` builder, `HttpCache` (ETag/Last-Modified, 304
  conditional requests), `PageCache` (full-page output cache), and a PSR-15
  `CacheMiddleware`.
- `Cache` facade + `CacheManager` (config-driven named stores).
- Laravel `Bridge\LaravelStore` adapter.
- 135 tests (shared store contract across all backends; live Redis/Memcached).
