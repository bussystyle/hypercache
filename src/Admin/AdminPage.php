<?php
/**
 * Settings page.
 *
 * Phase 1 STUB. Phase 2 renders the actual settings form
 * (enable/disable, driver choice, TTL, size cap, excluded
 * cookies, etc.) and handles the form submission.
 *
 * @package HyperCache\Admin
 */

declare( strict_types=1 );

namespace HyperCache\Admin;

use HyperCache\Core\Plugin;

defined( 'ABSPATH' ) || exit;

final class AdminPage {

	public function __construct( Plugin $plugin ) {
		unset( $plugin );
	}

	/**
	 * @return void
	 */
	public function boot(): void {
		// Phase 2: add_action( 'admin_menu', ... )
	}
}
