<?php
/**
 * WooCommerce integration.
 *
 * Phase 1 STUB. Phase 2 excludes cart, checkout, and account
 * pages from the cache, and purges product pages on stock
 * change.
 *
 * @package HyperCache\Integrations
 */

declare( strict_types=1 );

namespace HyperCache\Integrations;

defined( 'ABSPATH' ) || exit;

final class WooCommerce extends Integration {

	public function boot(): void {
		// Phase 2: check class_exists( 'WooCommerce' ), then exclude
		// cart/checkout/my-account URLs and hook stock change events.
	}
}
