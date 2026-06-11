<?php
/**
 * Uninstall handler for HyperCache.
 *
 * Fired when the user deletes the plugin from the WordPress admin. This is
 * the ONLY reliable place to drop options, transients, custom tables, and
 * the on-disk cache directory — `deactivation` is not enough because the
 * plugin can be deactivated and reactivated without losing state.
 *
 * Honors a constant: if `HYPERCACHE_PRESERVE_DATA` is defined and truthy at
 * uninstall time (e.g. via wp-config.php), we keep the cache directory and
 * options intact. Useful for site migrations where you briefly deactivate
 * the plugin on the source server.
 *
 * @package HyperCache
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$preserve = defined( 'HYPERCACHE_PRESERVE_DATA' ) && HYPERCACHE_PRESERVE_DATA;

if ( ! $preserve ) {
	global $wpdb;

	// 1. Delete options (single-site + multisite).
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'hypercache\\_%' ESCAPE '\\\\'" );
	if ( is_multisite() ) {
		$wpdb->query( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE 'hypercache\\_%' ESCAPE '\\\\'" );
	}

	// 2. Drop the on-disk cache directory recursively.
	$cache_dir = WP_CONTENT_DIR . '/cache/hypercache/';
	if ( is_dir( $cache_dir ) ) {
		hypercache_uninstall_rmdir( $cache_dir );
	}

	// 3. Drop the debug log if it exists.
	$log_file = WP_CONTENT_DIR . '/hypercache-debug.log';
	if ( is_file( $log_file ) ) {
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_unlink
		unlink( $log_file );
	}
}

/**
 * Recursive rmdir. We avoid WP_Filesystem here to keep the uninstall
 * resilient even if the FS API is in a weird state during plugin deletion.
 *
 * @param string $dir Absolute path to directory.
 * @return bool
 */
function hypercache_uninstall_rmdir( string $dir ): bool {
	if ( ! is_dir( $dir ) ) {
		return false;
	}
	$items = scandir( $dir );
	if ( false === $items ) {
		return false;
	}
	foreach ( $items as $item ) {
		if ( '.' === $item || '..' === $item ) {
			continue;
		}
		$path = $dir . DIRECTORY_SEPARATOR . $item;
		if ( is_dir( $path ) ) {
			hypercache_uninstall_rmdir( $path );
		} else {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_unlink
			unlink( $path );
		}
	}
	return rmdir( $dir );
}
