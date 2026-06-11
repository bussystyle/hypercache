<?php
/**
 * Storage driver contract.
 *
 * Everything in the file layout, key strategy, TTL, and size cap is
 * driver-specific. The Engine talks to drivers through this interface
 * only, which means:
 *   - We can ship FileDriver, RedisDriver, and MemcachedDriver in
 *     parallel without changing the engine.
 *   - We can ship a test double for unit tests.
 *
 * Implementations MUST be safe under concurrent access. WordPress is a
 * shared-nothing per-request process model, but background cron and
 * WP-CLI commands may hit the driver while HTTP workers are writing.
 *
 * @package HyperCache\Cache
 */

declare( strict_types=1 );

namespace HyperCache\Cache\Driver;

defined( 'ABSPATH' ) || exit;

interface DriverInterface {

	/**
	 * Read a cached entry by key. Returns null on miss or on any
	 * driver-level error (corrupt file, network timeout, etc.). Errors
	 * are logged but never thrown — a cache driver that throws on
	 * read is a cache that takes down the site.
	 *
	 * @param string $key Cache key (opaque to driver).
	 * @return array{body: string, headers: array<string, string>, meta: array<string, mixed>}|null
	 */
	public function get( string $key ): ?array;

	/**
	 * Store an entry. Atomic: a reader must never observe a partial
	 * write. Filesystem drivers do this with temp+rename; Redis
	 * drivers with SET. TTL is enforced by the driver, not by the
	 * caller.
	 *
	 * @param string $key   Cache key.
	 * @param string $body  Response body.
	 * @param array<string, string> $headers Response headers to replay.
	 * @param array<string, mixed>  $meta   Driver-defined metadata (mtime, size, etc.).
	 * @param int $ttl Seconds until expiry.
	 * @return bool True on success, false on any failure.
	 */
	public function set( string $key, string $body, array $headers, array $meta, int $ttl ): bool;

	/**
	 * Delete a single entry. Idempotent: deleting a non-existent key
	 * is success, not error.
	 *
	 * @param string $key Cache key.
	 * @return bool
	 */
	public function delete( string $key ): bool;

	/**
	 * Purge all entries. Used for "Purge All Cache" admin action and
	 * on theme switch. Implementations should be efficient — Redis
	 * FLUSHDB is fine; the file driver should walk the tree and unlink,
	 * not `rm -rf` the whole directory (that races with active writes).
	 *
	 * @return int Number of entries purged (best-effort).
	 */
	public function purge_all(): int;

	/**
	 * Purge entries matching a URL pattern. Used for "purge this post".
	 * Pattern is a URL prefix or exact URL — drivers decide how to
	 * match. Implementations should be efficient (indexed scan, not
	 * O(n) over all entries).
	 *
	 * @param string $url URL or URL prefix.
	 * @return int Number of entries purged.
	 */
	public function purge_url( string $url ): int;

	/**
	 * Driver-level stats for the admin dashboard. Cheap to call.
	 *
	 * @return array{entries: int, size_bytes: int, hits: int, misses: int}
	 */
	public function stats(): array;
}
