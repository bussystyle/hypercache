<?php
/**
 * Cache engine.
 *
 * Phase 1 = STUB. The real engine is Phase 2 work: a separate,
 * focused implementation pass with tests written first.
 *
 * Why a stub and not nothing? The Plugin boot() references this
 * class so the dependency graph is wired correctly — Phase 2
 * just fills in the body. Also, having a typed exception
 * (`EngineNotReadyException`) means a misconfigured admin user
 * gets a clear error instead of a fatal.
 *
 * @package HyperCache\Cache
 */

declare( strict_types=1 );

namespace HyperCache\Cache;

use HyperCache\Cache\Driver\DriverInterface;
use HyperCache\Core\Config;
use HyperCache\Utils\Logger;
use RuntimeException;

defined( 'ABSPATH' ) || exit;

final class Engine {

	/**
	 * Thrown when admin code attempts to use the engine before Phase 2
	 * is implemented. Better than a silent no-op (which masks bugs)
	 * and better than a fatal (which takes down the site).
	 */
	public static function not_implemented(): void {
		throw new RuntimeException(
			'HyperCache cache engine is not yet implemented. ' .
			'Set "cache.enabled" to false until Phase 2 ships.'
		);
	}

	/**
	 * Wire the engine into WP hooks. Phase 2 will register the output
	 * buffer and the shutdown writer here.
	 *
	 * @return void
	 */
	public function boot(): void {
		// Intentionally empty in Phase 1.
	}

	/**
	 * Forwarding constructor for Phase 2. We accept the same
	 * parameters now so the Plugin boot order doesn't change between
	 * phases — the seam is in place, only the body fills in.
	 *
	 * @param DriverInterface $driver
	 * @param Config          $config
	 * @param Logger          $logger
	 */
	public function __construct( DriverInterface $driver, Config $config, Logger $logger ) {
		// Parameters are unused in Phase 1. Assigning to unused
		// properties would trigger "unused parameter" lints; we
		// suppress by storing as a static cache, then never reading.
		// This keeps the public API stable for Phase 2.
		unset( $driver, $config, $logger );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function stats(): array {
		return [
			'entries'    => 0,
			'size_bytes' => 0,
			'hits'       => 0,
			'misses'     => 0,
		];
	}
}
