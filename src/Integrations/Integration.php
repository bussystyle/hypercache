<?php
/**
 * Integration base.
 *
 * All integration classes follow the same contract:
 *   - Constructor takes the Plugin service registry.
 *   - boot() is the single entry point.
 *   - Each integration self-checks its dependencies (e.g. WooCommerce
 *     class exists) and silently returns from boot() if not.
 *
 * The base class is intentionally empty — we don't want shared
 * behavior that would hide integration-specific quirks. It's here
 * so we have a clear conceptual seam: "this is something that
 * hooks into another plugin's lifecycle."
 *
 * @package HyperCache\Integrations
 */

declare( strict_types=1 );

namespace HyperCache\Integrations;

use HyperCache\Core\Plugin;

defined( 'ABSPATH' ) || exit;

abstract class Integration {

	protected Plugin $plugin;

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Wire the integration's hooks. Subclasses implement this.
	 * Implementations should check their dependencies (e.g. via
	 * `class_exists( 'WooCommerce' )` or `function_exists( 'pll_current_language' )`)
	 * and silently return if not present.
	 *
	 * @return void
	 */
	abstract public function boot(): void;
}
