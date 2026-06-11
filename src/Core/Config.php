<?php
/**
 * Frozen, immutable plugin config.
 *
 * Reads from a single option (`hypercache_settings`) and exposes typed
 * accessors. Everything is immutable after load() so a service that
 * reads a value at boot can rely on it not changing mid-request.
 *
 * Why not just use `get_option()` everywhere? Because:
 *   1. We want a single place that defines the schema, defaults, and
 *      validation. A typo in `cache.drivre` should be caught and fixed
 *      to `cache.driver`, not silently return null.
 *   2. We want to support the constant-overrides pattern: define
 *      `HYPERCACHE_CACHE_ENABLED` in wp-config.php and it wins over
 *      the database. Useful for staging/prod parity.
 *
 * @package HyperCache\Core
 */

declare( strict_types=1 );

namespace HyperCache\Core;

defined( 'ABSPATH' ) || exit;

final class Config {

	public const OPTION_KEY = 'hypercache_settings';

	/**
	 * Schema. Every key we know about, with its default. Order is
	 * preserved for nicer admin UI rendering.
	 *
	 * @var array<string, mixed>
	 */
	private const DEFAULTS = [
		// Master switch. Off by default in 0.1.x — we don't want a 0.1.0
		// release to silently cache content on production sites.
		'cache.enabled'              => false,
		'cache.driver'               => 'file',
		'cache.file.path'            => '',  // resolved at runtime against WP_CONTENT_DIR
		'cache.file.ttl'             => 86400,
		'cache.file.max_size_mb'     => 1024,

		// Cache key composition.
		'cache.key.ignore_query'     => [ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'mc_cid', 'mc_eid' ],
		'cache.key.separate_mobile'  => false,
		'cache.key.exclude_cookies'  => [ 'wordpress_logged_in_*', 'wp-postpass_*', 'woocommerce_cart_*' ],

		// Purge behavior.
		'purge.on_post_update'       => true,
		'purge.on_comment'           => true,
		'purge.home_on_post_update'  => true,
		'purge.archive_on_post'      => true,

		// Telemetry / logging.
		'debug'                      => false,
		'log_path'                   => '',  // resolved at runtime

		// Future: Cloudflare (Phase 3).
		'cloudflare.enabled'         => false,
		'cloudflare.api_key'         => '',
		'cloudflare.zone_id'         => '',
	];

	/**
	 * Resolved settings: defaults overlaid with stored values overlaid
	 * with constant overrides.
	 *
	 * @var array<string, mixed>
	 */
	private array $settings;

	private function __construct( array $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Load config from DB + constants. Static factory.
	 *
	 * @return self
	 */
	public static function load(): self {
		$stored = get_option( self::OPTION_KEY, [] );
		if ( ! is_array( $stored ) ) {
			$stored = [];
		}

		$merged = array_replace( self::DEFAULTS, $stored );
		$merged = self::apply_constant_overrides( $merged );
		$merged = self::resolve_runtime_paths( $merged );

		return new self( $merged );
	}

	/**
	 * Generic getter with default fallback.
	 *
	 * @param string $key Dotted key, e.g. 'cache.driver'.
	 * @param mixed  $default Returned if key is missing.
	 * @return mixed
	 */
	public function get( string $key, $default = null ) {
		return $this->settings[ $key ] ?? $default;
	}

	/**
	 * Snapshot of all settings. Used by the admin UI to render the form.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		return $this->settings;
	}

	/**
	 * Apply HYPERCACHE_* constant overrides. Convention:
	 *   HYPERCACHE_CACHE_ENABLED=1   → 'cache.enabled' => true
	 *   HYPERCACHE_CACHE_DRIVER=file → 'cache.driver'  => 'file'
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	private static function apply_constant_overrides( array $settings ): array {
		$map = [
			'HYPERCACHE_CACHE_ENABLED'     => 'cache.enabled',
			'HYPERCACHE_CACHE_DRIVER'      => 'cache.driver',
			'HYPERCACHE_DEBUG'             => 'debug',
			'HYPERCACHE_CLOUDFLARE_KEY'    => 'cloudflare.api_key',
			'HYPERCACHE_CLOUDFLARE_ZONE'   => 'cloudflare.zone_id',
		];

		foreach ( $map as $constant => $key ) {
			if ( defined( $constant ) ) {
				$value = constant( $constant );
				// Coerce booleans for known boolean keys.
				if ( in_array( $key, [ 'cache.enabled', 'debug' ], true ) ) {
					$value = (bool) $value;
				}
				$settings[ $key ] = $value;
			}
		}

		return $settings;
	}

	/**
	 * Resolve paths that depend on WP constants. We can't do this in
	 * DEFAULTS because WP_CONTENT_DIR isn't defined at class load time.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	private static function resolve_runtime_paths( array $settings ): array {
		if ( empty( $settings['cache.file.path'] ) ) {
			$settings['cache.file.path'] = WP_CONTENT_DIR . '/cache/hypercache/';
		}
		if ( empty( $settings['log_path'] ) ) {
			$settings['log_path'] = WP_CONTENT_DIR . '/hypercache-debug.log';
		}
		return $settings;
	}
}
