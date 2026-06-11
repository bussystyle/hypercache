<?php
/**
 * Plugin Name:       HyperCache
 * Plugin URI:        https://github.com/REPLACE_ME/hypercache
 * Description:       Lightning-fast page cache for WordPress. No SaaS, no upsells, no telemetry — just a cache that works.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Adrien
 * Author URI:        https://github.com/REPLACE_ME
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hypercache
 * Domain Path:       /languages
 * Network:           true
 *
 * @package HyperCache
 */

declare( strict_types=1 );

// Exit if accessed directly. Defensive — WordPress also guards this, but defense in depth.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants. Defined here (not in the bootstrap class) so they're available
// as early as possible — including from activation hooks and mu-plugins edge cases.
define( 'HYPERCACHE_VERSION', '0.1.0' );
define( 'HYPERCACHE_FILE', __FILE__ );
define( 'HYPERCACHE_PATH', plugin_dir_path( __FILE__ ) );
define( 'HYPERCACHE_URL', plugin_dir_url( __FILE__ ) );
define( 'HYPERCACHE_BASENAME', plugin_basename( __FILE__ ) );
define( 'HYPERCACHE_CACHE_DIR', WP_CONTENT_DIR . '/cache/hypercache/' );
define( 'HYPERCACHE_LOG_FILE', WP_CONTENT_DIR . '/hypercache-debug.log' );

// Minimum runtime guards. Bail early with an admin notice if the host is unfit.
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	add_action( 'admin_notices', static function (): void {
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'HyperCache requires PHP 7.4 or later.', 'hypercache' );
		echo '</p></div>';
	} );
	return;
}

// Composer autoloader. We ship one in the plugin (not relying on the host) so the
// plugin works as a standalone .zip upload on any WP install.
require_once __DIR__ . '/vendor/autoload.php';

// Boot the plugin. Everything else hangs off this entry point.
add_action( 'plugins_loaded', static function (): void {
	\HyperCache\Core\Plugin::instance()->boot();
} );

// Activation / deactivation / uninstall hooks. These fire outside the normal
// `plugins_loaded` flow, so they call the classes directly.
register_activation_hook( __FILE__, [ \HyperCache\Core\Activator::class, 'handle' ] );
register_deactivation_hook( __FILE__, [ \HyperCache\Core\Deactivator::class, 'handle' ] );
