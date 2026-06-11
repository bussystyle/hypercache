<?php
/**
 * Admin bar quick-purge menu.
 *
 * Phase 1 STUB. Phase 2 adds a "HyperCache" item to the WP
 * admin bar with "Purge this URL" and "Purge all" actions.
 *
 * @package HyperCache\Admin
 */

declare( strict_types=1 );

namespace HyperCache\Admin;

use HyperCache\Core\Plugin;

defined( 'ABSPATH' ) || exit;

final class AdminBar {

	public function __construct( Plugin $plugin ) {
		unset( $plugin );
	}

	/**
	 * @return void
	 */
	public function boot(): void {
		// Phase 2: add_action( 'admin_bar_menu', ... )
	}
}
