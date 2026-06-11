<?php
/**
 * File-based cache driver.
 *
 * Layout on disk:
 *   <root>/<key>/index.html
 *   <root>/<key>/meta.json
 *
 * The `index.html` is the actual response body served on a hit.
 * The `meta.json` carries headers, the cache-time meta bag,
 * creation time, and expiration time. Splitting them like this
 * lets the advanced-cache.php drop-in serve the HTML file
 * directly via nginx try_files (or Apache mod_rewrite) without
 * parsing JSON at request time.
 *
 * Concurrency: we use flock() on the meta file during write,
 * so two simultaneous writes to the same key do not corrupt
 * the entry. The index.html write is the last step — on hit
 * in the middle of a write we'd serve a partial body, but
 * since we're in the PHP request path that does the write,
 * this race only matters across separate processes, and
 * flock() serializes them.
 *
 * Stats are kept in a single counter file at the root
 * (<root>/.stats.json). This is good enough for a debugging
 * dashboard — a high-traffic site would push this to APCu
 * later. We deliberately avoid shared memory for portability.
 *
 * @package HyperCache\Cache\Driver
 */

declare( strict_types=1 );

namespace HyperCache\Cache\Driver;

use HyperCache\Utils\Logger;

defined( 'ABSPATH' ) || exit;

final class FileDriver implements DriverInterface {

	/** @var string */
	private string $root;

	/** @var int */
	private int $default_ttl;

	/** @var int */
	private int $max_size_mb;

	/** @var Logger */
	private Logger $logger;

	public function __construct( string $root = '', int $default_ttl = 86400, int $max_size_mb = 1024, ?Logger $logger = null ) {
		$this->root         = '' !== $root ? rtrim( $root, '/' ) : $this->default_root();
		$this->default_ttl  = $default_ttl;
		$this->max_size_mb  = $max_size_mb;
		$this->logger       = $logger ?? new Logger( false );
	}

	private function default_root(): string {
		if ( defined( 'WP_CONTENT_DIR' ) ) {
			return rtrim( WP_CONTENT_DIR, '/' ) . '/cache/hypercache';
		}
		return sys_get_temp_dir() . '/hypercache';
	}

	/**
	 * Validate a cache key. We allow alphanumerics, dashes,
	 * underscores, and dots only. The KeyBuilder already hashes
	 * keys, so the ones that reach this method are hex/hex-like,
	 * but we still defend against path traversal in case a
	 * future caller forgets to go through KeyBuilder.
	 */
	private function is_valid_key( string $key ): bool {
		return '' !== $key
			&& strlen( $key ) <= 200
			&& 1 === preg_match( '/^[A-Za-z0-9_.-]+$/', $key )
			&& false === strpos( $key, '..' )
			&& false === strpos( $key, '/' )
			&& false === strpos( $key, '\\' );
	}

	private function entry_path( string $key ): string {
		return $this->root . '/' . $key;
	}

	private function meta_path( string $key ): string {
		return $this->entry_path( $key ) . '/meta.json';
	}

	private function body_path( string $key ): string {
		return $this->entry_path( $key ) . '/index.html';
	}

	private function stats_path(): string {
		return $this->root . '/.stats.json';
	}

	private function ensure_root(): bool {
		if ( is_dir( $this->root ) ) {
			return true;
		}
		return mkdir( $this->root, 0755, true ) || is_dir( $this->root );
	}

	public function get( string $key ): ?array {
		if ( ! $this->is_valid_key( $key ) ) {
			$this->bump_stat( 'misses' );
			return null;
		}

		$meta_file = $this->meta_path( $key );
		$body_file = $this->body_path( $key );

		if ( ! is_file( $meta_file ) || ! is_file( $body_file ) ) {
			$this->bump_stat( 'misses' );
			return null;
		}

		$raw = (string) file_get_contents( $meta_file );
		$meta = json_decode( $raw, true );
		if ( ! is_array( $meta ) || ! isset( $meta['expires_at'] ) ) {
			$this->bump_stat( 'misses' );
			return null;
		}

		if ( time() >= (int) $meta['expires_at'] ) {
			// Expired. Best-effort cleanup; ignore failures.
			$this->delete( $key );
			$this->bump_stat( 'misses' );
			return null;
		}

		$body = (string) file_get_contents( $body_file );

		$this->bump_stat( 'hits' );

		return [
			'body'    => $body,
			'headers' => is_array( $meta['headers'] ?? null ) ? $meta['headers'] : [],
			'meta'    => is_array( $meta['meta'] ?? null ) ? $meta['meta'] : [],
		];
	}

	public function set( string $key, string $body, array $headers = [], array $meta = [], int $ttl = 0 ): bool {
		if ( ! $this->is_valid_key( $key ) ) {
			$this->logger->warning( "FileDriver: rejected key (invalid): {$key}" );
			return false;
		}

		$ttl = $ttl > 0 ? $ttl : $this->default_ttl;
		if ( $ttl <= 0 ) {
			// A TTL of 0 means "immediately expired" — a valid
			// semantic for "do not cache", so respect it.
			$this->logger->info( "FileDriver: skip write, ttl=0 for key {$key}" );
			return false;
		}

		if ( $this->max_size_mb > 0 && strlen( $body ) > $this->max_size_mb * 1024 * 1024 ) {
			$this->logger->warning( "FileDriver: rejected key (size cap): {$key} (body=" . strlen( $body ) . " bytes, cap={$this->max_size_mb}MB)" );
			return false;
		}

		if ( ! $this->ensure_root() ) {
			$this->logger->error( "FileDriver: cannot create root: {$this->root}" );
			return false;
		}

		$dir  = $this->entry_path( $key );
		$body_file = $this->body_path( $key );
		$meta_file = $this->meta_path( $key );

		// We lock on the meta file. flock is per-FD, so we
		// open it fresh here. This is the only cross-process
		// coordination we need.
		$lock_fp = @fopen( $meta_file, 'c' );
		if ( false === $lock_fp ) {
			$this->logger->error( "FileDriver: cannot open meta for locking: {$meta_file}" );
			return false;
		}

		if ( ! flock( $lock_fp, LOCK_EX ) ) {
			fclose( $lock_fp );
			return false;
		}

		try {
			if ( ! is_dir( $dir ) && ! mkdir( $dir, 0755, true ) && ! is_dir( $dir ) ) {
				return false;
			}

			$payload = [
				'headers'    => $headers,
				'meta'       => $meta,
				'created_at' => time(),
				'expires_at' => time() + $ttl,
			];

			// Write meta first, then body. If we crash between
			// the two, the next get() sees no body and counts
			// a miss — no partial serves.
			$json = (string) wp_json_encode( $payload );
			if ( false === file_put_contents( $meta_file, $json, LOCK_EX ) ) {
				return false;
			}
			if ( false === file_put_contents( $body_file, $body, LOCK_EX ) ) {
				// Roll back meta so we don't leave a dangling
				// meta with no body.
				@unlink( $meta_file );
				return false;
			}
			return true;
		} finally {
			flock( $lock_fp, LOCK_UN );
			fclose( $lock_fp );
		}
	}

	public function delete( string $key ): bool {
		if ( ! $this->is_valid_key( $key ) ) {
			return true; // idempotent
		}
		$dir = $this->entry_path( $key );
		if ( ! is_dir( $dir ) ) {
			return true;
		}
		foreach ( scandir( $dir ) as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			@unlink( $dir . DIRECTORY_SEPARATOR . $entry );
		}
		@rmdir( $dir );
		return true;
	}

	public function purge_url( string $url ): int {
		// The Engine layer turns URLs into keys via KeyBuilder
		// before calling the driver. This driver doesn't know
		// how to reverse a URL into a key, so we accept a key
		// directly. Method is kept for the interface contract;
		// implementations that know how to map URLs to keys
		// (e.g. a future Redis driver with a registry) override
		// this.
		unset( $url );
		return 0;
	}

	public function purge_all(): int {
		if ( ! is_dir( $this->root ) ) {
			return 0;
		}
		$count = 0;
		foreach ( scandir( $this->root ) as $entry ) {
			if ( '.' === $entry || '..' === $entry || '.stats.json' === $entry ) {
				continue;
			}
			$path = $this->root . DIRECTORY_SEPARATOR . $entry;
			if ( is_dir( $path ) && $this->is_valid_key( $entry ) ) {
				// delete() is idempotent; count whether anything
				// actually existed before removal.
				$count++;
				$this->delete( $entry );
			}
		}
		return $count;
	}

	public function stats(): array {
		$stats = $this->read_stats();
		$entries = 0;
		$size    = 0;

		if ( is_dir( $this->root ) ) {
			foreach ( scandir( $this->root ) as $entry ) {
				if ( '.' === $entry || '..' === $entry || '.stats.json' === $entry ) {
					continue;
				}
				$path = $this->root . DIRECTORY_SEPARATOR . $entry;
				if ( is_dir( $path ) && $this->is_valid_key( $entry ) ) {
					$entries++;
					foreach ( scandir( $path ) as $f ) {
						if ( '.' === $f || '..' === $f ) {
							continue;
						}
						$fp = $path . DIRECTORY_SEPARATOR . $f;
						if ( is_file( $fp ) ) {
							$size += (int) filesize( $fp );
						}
					}
				}
			}
		}

		return [
			'entries'    => $entries,
			'size_bytes' => $size,
			'hits'       => (int) ( $stats['hits'] ?? 0 ),
			'misses'     => (int) ( $stats['misses'] ?? 0 ),
		];
	}

	/**
	 * @return array{hits:int,misses:int}
	 */
	private function read_stats(): array {
		$path = $this->stats_path();
		if ( ! is_file( $path ) ) {
			return [ 'hits' => 0, 'misses' => 0 ];
		}
		$raw  = (string) file_get_contents( $path );
		$data = json_decode( $raw, true );
		return [
			'hits'   => (int) ( $data['hits'] ?? 0 ),
			'misses' => (int) ( $data['misses'] ?? 0 ),
		];
	}

	private function bump_stat( string $field ): void {
		$path = $this->stats_path();
		$lock_fp = @fopen( $path, 'c+' );
		if ( false === $lock_fp ) {
			return;
		}
		if ( ! flock( $lock_fp, LOCK_EX ) ) {
			fclose( $lock_fp );
			return;
		}
		try {
			rewind( $lock_fp );
			$raw = stream_get_contents( $lock_fp );
			$data = '' === $raw ? [] : json_decode( $raw, true );
			if ( ! is_array( $data ) ) {
				$data = [];
			}
			$data[ $field ] = (int) ( $data[ $field ] ?? 0 ) + 1;
			ftruncate( $lock_fp, 0 );
			rewind( $lock_fp );
			fwrite( $lock_fp, (string) wp_json_encode( $data ) );
			fflush( $lock_fp );
		} finally {
			flock( $lock_fp, LOCK_UN );
			fclose( $lock_fp );
		}
	}
}
