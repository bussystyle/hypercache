<?php
/**
 * Dashboard widget.
 *
 * Phase 1 STUB. Phase 2 shows cache stats: entries, size,
 * hits, misses, last purge time. All values come from
 * Engine::stats() — no separate counter store.
 *
 * @package HyperCache\Admin
 */

declare( strict_types=1 );

namespace HyperCache\Admin;

use HyperCache\Core\Plugin;

defined( 'ABSPATH' ) || exit;

final class DashboardWidget {

	public function __construct( Plugin $plugin ) {
		unset( $plugin );
	}

	/**
	 * @return void
	 */
	public function boot(): void {
		// Phase 2: add_action( 'wp_dashboard_setup', ... )
	}
}
