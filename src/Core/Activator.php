<?php
/**
 * Activation handler.
 *
 * Runs when the plugin is activated. Sets up the on-disk cache directory
 * with safe permissions, primes defaults into the option, and schedules
 * the maintenance cron (cache size cap enforcement, expired entry GC).
 *
 * Idempotent: re-running activation (e.g. via WP-CLI) should not error.
 *
 * @package HyperCache\Core
 */

declare( strict_types=1 );

namespace HyperCache\Core;

defined( 'ABSPATH' ) || exit;

final class Activator {

	/**
	 * @return void
	 */
	public static function handle(): void {
		self::ensure_cache_directory();
		self::ensure_default_options();
		self::schedule_cron();

		// Bump the activation counter — useful for telemetry-free
		// diagnostics. We never send this anywhere; it just appears in
		// the admin "info" panel so an admin can confirm install.
		update_option(
			'hypercache_activation_count',
			( (int) get_option( 'hypercache_activation_count', 0 ) ) + 1,
			false
		);
	}

	/**
	 * Create the cache directory with conservative perms. We use 0755
	 * (owner-write, group/other read+exec) which lets PHP write but
	 * doesn't expose the cache to arbitrary mutation by the web
	 * server user. On shared hosts where PHP runs as a different
	 * user than the FTP user, the FTP user may need to chmod this
	 * manually — we document that in the admin page.
	 *
	 * @return void
	 */
	private static function ensure_cache_directory(): void {
		$dir = WP_CONTENT_DIR . '/cache/hypercache/';
		if ( is_dir( $dir ) ) {
			return;
		}
		if ( ! is_dir( WP_CONTENT_DIR . '/cache/' ) ) {
			wp_mkdir_p( WP_CONTENT_DIR . '/cache/' );
		}
		wp_mkdir_p( $dir );

		// Drop a .htaccess denying direct HTTP access, in case the
		// server is Apache. nginx users get the same effect from
		// the config helper snippet.
		$deny = $dir . '.htaccess';
		if ( ! file_exists( $deny ) ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_file_put_contents
			file_put_contents( $deny, "Order deny,allow\nDeny from all\n" );
		}

		// And an index.html as belt-and-suspenders for any server
		// that serves directories without an index handler.
		$index = $dir . 'index.html';
		if ( ! file_exists( $index ) ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_file_put_contents
			file_put_contents( $index, '' );
		}
	}

	/**
	 * Persist defaults. We don't overwrite an existing option, so users
	 * who activated once, customized, and re-activated (some plugin
	 * managers do this on update) keep their settings.
	 *
	 * @return void
	 */
	private static function ensure_default_options(): void {
		if ( false === get_option( Config::OPTION_KEY ) ) {
			add_option( Config::OPTION_KEY, [], '', 'yes' );
		}
	}

	/**
	 * Schedule the maintenance cron. We use a single WP-Cron event with
	 * a custom hook; the actual work is in `Cron::run()`. Hourly is
	 * fine for GC; size cap checks can run at the same cadence.
	 *
	 * @return void
	 */
	private static function schedule_cron(): void {
		if ( ! wp_next_scheduled( 'hypercache_maintenance' ) ) {
			wp_schedule_event( time() + 60, 'hourly', 'hypercache_maintenance' );
		}
	}
}
