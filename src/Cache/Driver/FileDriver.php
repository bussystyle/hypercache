<?php
/**
 * File-based cache driver — STUB.
 *
 * Phase 1 ships the interface and a typed no-op. Phase 2 fills
 * in the body. The reason for shipping the interface now (and
 * not the implementation) is that the *interface* is the
 * architectural commitment, and committing to it before the
 * body lets us move fast on Phase 2 without revisiting the
 * contract.
 *
 * @package HyperCache\Cache\Driver
 */

declare( strict_types=1 );

namespace HyperCache\Cache\Driver;

defined( 'ABSPATH' ) || exit;

final class FileDriver implements DriverInterface {

	public function __construct( string $root = '', int $default_ttl = 86400, int $max_size_mb = 1024 ) {
		unset( $root, $default_ttl, $max_size_mb );
		// Phase 1: do nothing. Phase 2 will create the directory
		// structure described in docs/ARCHITECTURE.md.
	}

	public function get( string $key ): ?array {
		unset( $key );
		return null;
	}

	public function set( string $key, string $body, array $headers, array $meta, int $ttl ): bool {
		unset( $key, $body, $headers, $meta, $ttl );
		return false;
	}

	public function delete( string $key ): bool {
		unset( $key );
		return true;
	}

	public function purge_all(): int {
		return 0;
	}

	public function purge_url( string $url ): int {
		unset( $url );
		return 0;
	}

	public function stats(): array {
		return [
			'entries'    => 0,
			'size_bytes' => 0,
			'hits'       => 0,
			'misses'     => 0,
		];
	}
}
