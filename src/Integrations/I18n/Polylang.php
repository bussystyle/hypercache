<?php
/**
 * Polylang integration.
 *
 * Phase 1 STUB. Phase 2 makes the cache key language-aware so
 * each locale gets its own cache entry.
 *
 * @package HyperCache\Integrations\I18n
 */

declare( strict_types=1 );

namespace HyperCache\Integrations\I18n;

use HyperCache\Integrations\Integration;

defined( 'ABSPATH' ) || exit;

final class Polylang extends Integration {

	public function boot(): void {
		// Phase 2: check function_exists( 'pll_current_language' ).
	}
}
