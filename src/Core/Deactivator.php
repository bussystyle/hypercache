<?php
/**
 * Deactivation handler.
 *
 * Runs when the plugin is deactivated (but NOT deleted — that's
 * uninstall.php). We:
 *   - Unschedule the maintenance cron
 *   - Leave the on-disk cache and options intact (re-activation restores
 *     everything)
 *
 * This matches the "principle of least surprise": a deactivated plugin
 * shouldn't silently nuke your cache.
 *
 * @package HyperCache\Core
 */

declare( strict_types=1 );

namespace HyperCache\Core;

defined( 'ABSPATH' ) || exit;

final class Deactivator {

	/**
	 * @return void
	 */
	public static function handle(): void {
		$timestamp = wp_next_scheduled( 'hypercache_maintenance' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'hypercache_maintenance' );
		}

		// Flush rewrite rules — some hosts cache the config-helper URL
		// patterns and need a kick to forget them.
		flush_rewrite_rules();
	}
}
