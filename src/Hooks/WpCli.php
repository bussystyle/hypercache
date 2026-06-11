<?php
/**
 * WP-CLI command surface.
 *
 * Phase 1 STUB. Phase 2 implements:
 *   wp hypercache purge [url]
 *   wp hypercache status
 *   wp hypercache config show
 *
 * The class is only registered when `WP_CLI` is defined
 * (see Plugin::boot), so it's a no-op on hosts without the
 * CLI.
 *
 * @package HyperCache\Hooks
 */

declare( strict_types=1 );

namespace HyperCache\Hooks;

use HyperCache\Core\Plugin;

defined( 'ABSPATH' ) || exit;

final class WpCli {

	public function __construct( Plugin $plugin ) {
		unset( $plugin );
	}

	/**
	 * @return void
	 */
	public function boot(): void {
		// Phase 2: WP_CLI::add_command( ... )
	}
}
