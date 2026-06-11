<?php
/**
 * Plugin bootstrap.
 *
 * This is the only class that knows about the full list of services and
 * their wiring. Everything else hangs off this one — adding a new feature
 * means adding it here, instantiating it conditionally based on its
 * feature flag in `Config`, and registering its hooks.
 *
 * Why a single class and not a service container? A full DI container is
 * overkill for a cache plugin. We have ~10 services, all singletons, all
 * known at compile time. A static `instance()` accessor + a `boot()` method
 * is the minimum amount of magic that works, and WP contributors can read
 * it without learning Pimple/Symfony first.
 *
 * @package HyperCache\Core
 */

declare( strict_types=1 );

namespace HyperCache\Core;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	/**
	 * Singleton instance. WP doesn't have a real service container, so we
	 * hold one and let services register themselves on it.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Service registry. Each key is a service id (FQCN typically), each
	 * value is the instantiated object. We use this so features can pull
	 * collaborators without us hard-wiring them in their constructors.
	 *
	 * @var array<string, object>
	 */
	private array $services = [];

	/**
	 * Has boot() already run? Idempotency guard for tests and re-entry.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Reset for tests. Never call from production code.
	 *
	 * @return void
	 */
	public static function reset(): void {
		if ( self::$instance !== null ) {
			self::$instance->booted = false;
			self::$instance->services = [];
		}
		self::$instance = null;
	}

	private function __construct() {}

	/**
	 * Wire up and boot the plugin.
	 *
	 * Order matters:
	 *   1. Load config & feature flags — everything downstream depends on these.
	 *   2. Register services — pure instantiation, no side effects.
	 *   3. Boot services — register WP hooks, set up listeners.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		// 1. Config. Frozen here so services can read flags without
		// worrying about runtime mutation.
		$config = Config::load();
		$this->register( Config::class, $config );

		// 2. Logger. Other services may want to log; we want it ready
		// before any boot() runs that might fail.
		$this->register(
			Utils\Logger::class,
			new Utils\Logger( $config->get( 'debug', false ) )
		);

		// 3. Cache engine. The driver is selected by config; if none is
		// enabled, we skip the whole engine (so admin can install the
		// plugin and configure it before turning anything on).
		if ( $config->get( 'cache.enabled', false ) ) {
			$driver = $this->build_cache_driver( $config );
			if ( $driver !== null ) {
				$engine = new Cache\Engine( $driver, $config, $this->get( Utils\Logger::class ) );
				$this->register( Cache\Engine::class, $engine );
				$engine->boot();
			}
		}

		// 4. Purge coordinator. Watches WP lifecycle events and asks the
		// engine to drop relevant entries. Always boots — even with the
		// engine off, we keep a no-op purge handler so WP hooks are
		// always wired the same way (predictable behavior for tests).
		$this->register( Hooks\PurgeCoordinator::class, new Hooks\PurgeCoordinator( $this ) );
		$this->get( Hooks\PurgeCoordinator::class )->boot();

		// 5. Admin UI. Only loads on wp-admin — saves memory on the
		// front-end request path (the whole point of a cache plugin).
		if ( is_admin() ) {
			$this->register( Admin\AdminPage::class, new Admin\AdminPage( $this ) );
			$this->register( Admin\DashboardWidget::class, new Admin\DashboardWidget( $this ) );
			$this->get( Admin\AdminPage::class )->boot();
			$this->get( Admin\DashboardWidget::class )->boot();
		}

		// 6. Admin bar. Available on front-end too — site owners like
		// the "purge cache" button while logged in.
		$this->register( Admin\AdminBar::class, new Admin\AdminBar( $this ) );
		$this->get( Admin\AdminBar::class )->boot();

		// 7. Config-file generators (nginx / Apache). These are callable
		// from admin and from WP-CLI, so we register the service but
		// don't auto-execute.
		$this->register( Htaccess\Nginx::class, new Htaccess\Nginx( $config ) );
		$this->register( Htaccess\Apache::class, new Htaccess\Apache( $config ) );

		// 8. WP-CLI. Only boots when WP_CLI is defined, so it's a no-op
		// on hosts without the CLI.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$this->register( Hooks\WpCli::class, new Hooks\WpCli( $this ) );
			$this->get( Hooks\WpCli::class )->boot();
		}

		// 9. Integrations. Each one self-checks its dependencies and
		// bails silently if they're missing (e.g. WooCommerce is not
		// installed). Keeps the plugin working on vanilla WP.
		$this->boot_integrations();
	}

	/**
	 * Register a service. Idempotent on the same key.
	 *
	 * @param string $id Service id (usually FQCN).
	 * @param object $service Service instance.
	 * @return void
	 */
	public function register( string $id, object $service ): void {
		$this->services[ $id ] = $service;
	}

	/**
	 * Look up a registered service.
	 *
	 * @param string $id Service id.
	 * @return object|null Null if not registered.
	 */
	public function get( string $id ): ?object {
		return $this->services[ $id ] ?? null;
	}

	/**
	 * Build the cache driver based on config. Returns null if no driver
	 * is enabled — caller is responsible for treating that as "cache off".
	 *
	 * @param Config $config Frozen config.
	 * @return Cache\Driver\DriverInterface|null
	 */
	private function build_cache_driver( Config $config ): ?Cache\Driver\DriverInterface {
		$driver = $config->get( 'cache.driver', 'file' );

		switch ( $driver ) {
			case 'file':
				$path = $config->get( 'cache.file.path', WP_CONTENT_DIR . '/cache/hypercache/' );
				return new Cache\Driver\FileDriver(
					$path,
					$config->get( 'cache.file.ttl', 86400 ),
					$config->get( 'cache.file.max_size_mb', 1024 )
				);

			case 'redis':
				$host = $config->get( 'cache.redis.host', '127.0.0.1' );
				$port = (int) $config->get( 'cache.redis.port', 6379 );
				return new Cache\Driver\RedisDriver( $host, $port );

			default:
				$this->get( Utils\Logger::class )->warning(
					sprintf( 'Unknown cache driver "%s"; cache disabled.', $driver )
				);
				return null;
		}
	}

	/**
	 * Boot feature integrations. Each integration class is responsible
	 * for checking whether its target plugin/theme is active before
	 * registering hooks. Failures are logged, never fatal.
	 *
	 * @return void
	 */
	private function boot_integrations(): void {
		$logger = $this->get( Utils\Logger::class );

		$candidates = [
			Integrations\WooCommerce::class,
			Integrations\Acf::class,
			Integrations\I18n\Polylang::class,
			Integrations\I18n\Wpml::class,
			Integrations\Varnish::class,
		];

		foreach ( $candidates as $fqcn ) {
			if ( ! class_exists( $fqcn ) ) {
				continue;
			}
			try {
				$instance = new $fqcn( $this );
				$this->register( $fqcn, $instance );
				$instance->boot();
			} catch ( \Throwable $e ) {
				$logger->error(
					sprintf( 'Integration %s failed to boot: %s', $fqcn, $e->getMessage() )
				);
			}
		}
	}
}
