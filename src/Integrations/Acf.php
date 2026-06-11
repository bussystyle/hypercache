<?php
/**
 * Advanced Custom Fields integration.
 *
 * Phase 1 STUB. Phase 2 makes sure the cache key includes the
 * current field group context, so different field layouts don't
 * collide.
 *
 * @package HyperCache\Integrations
 */

declare( strict_types=1 );

namespace HyperCache\Integrations;

defined( 'ABSPATH' ) || exit;

final class Acf extends Integration {

	public function boot(): void {
		// Phase 2: check class_exists( 'ACF' ) or function_exists( 'acf_get_field_groups' ).
	}
}
