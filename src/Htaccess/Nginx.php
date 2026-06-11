<?php
/**
 * nginx config helper.
 *
 * Phase 1 STUB. Phase 2 returns the nginx `location` block
 * that bypasses PHP-FPM on a cache hit by checking for a
 * sentinel header set by the advanced-cache.php drop-in.
 *
 * @package HyperCache\Htaccess
 */

declare( strict_types=1 );

namespace HyperCache\Htaccess;

use HyperCache\Core\Config;

defined( 'ABSPATH' ) || exit;

final class Nginx {

	public function __construct( Config $config ) {
		unset( $config );
	}

	/**
	 * Render the nginx config helper snippet as a string.
	 *
	 * Phase 2 will produce something like:
	 *
	 *   set $cache_bypass 0;
	 *   if ($request_method != "GET") { set $cache_bypass 1; }
	 *   if ($http_cookie ~* "wordpress_logged_in_|wp-postpass_") { set $cache_bypass 1; }
	 *   if ($args ~* "utm_|gclid|fbclid") { set $cache_bypass 0; } # tracked
	 *   location / { try_files /wp-content/cache/hypercache/$key/index.html $uri $uri/ /index.php?$args; }
	 *
	 * @return string
	 */
	public function snippet(): string {
		return '';
	}
}
