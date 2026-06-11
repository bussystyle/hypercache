<?php
/**
 * Varnish integration.
 *
 * Phase 1 STUB. Phase 2 issues a BAN request to a configured
 * Varnish instance when content changes, complementing (not
 * replacing) the file cache.
 *
 * @package HyperCache\Integrations
 */

declare( strict_types=1 );

namespace HyperCache\Integrations;

defined( 'ABSPATH' ) || exit;

final class Varnish extends Integration {

	public function boot(): void {
		// Phase 2: read VARNISH_HOST / VARNISH_PORT constants,
		// register purge hooks, issue HTTP BAN on content update.
	}
}
