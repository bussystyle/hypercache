<?php
/**
 * Purge coordinator.
 *
 * Phase 1 STUB. Phase 2 wires up the WP lifecycle hooks that
 * trigger a purge when content changes (post save, comment,
 * nav menu update, theme switch, plugin activation...).
 *
 * The reason this ships as a stub in Phase 1: the Plugin boot
 * always registers this service, even with the cache engine
 * disabled. That way, turning the engine on later is just a
 * config flip — no boot order change.
 *
 * @package HyperCache\Hooks
 */

declare( strict_types=1 );

namespace HyperCache\Hooks;

use HyperCache\Core\Plugin;

defined( 'ABSPATH' ) || exit;

final class PurgeCoordinator {

	public function __construct( Plugin $plugin ) {
		unset( $plugin );
	}

	/**
	 * @return void
	 */
	public function boot(): void {
		// Phase 2: register hooks here.
	}
}
