<?php
/**
 * Apache .htaccess config helper.
 *
 * Phase 1 STUB. Phase 2 returns the rewrite rules that
 * serve cached HTML directly and only fall through to PHP
 * on a miss.
 *
 * @package HyperCache\Htaccess
 */

declare( strict_types=1 );

namespace HyperCache\Htaccess;

use HyperCache\Core\Config;

defined( 'ABSPATH' ) || exit;

final class Apache {

	public function __construct( Config $config ) {
		unset( $config );
	}

	/**
	 * Render the .htaccess snippet as a string.
	 *
	 * Phase 2 will produce a mod_rewrite block that checks
	 * for a cache file and serves it; on miss, falls through
	 * to index.php.
	 *
	 * @return string
	 */
	public function snippet(): string {
		return '';
	}
}
