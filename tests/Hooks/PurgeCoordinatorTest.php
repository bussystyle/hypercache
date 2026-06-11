<?php
/**
 * Tests for HyperCache\Hooks\PurgeCoordinator.
 *
 * Phase 3 RED coverage: lifecycle hook wiring plus explicit per-page
 * and whole-cache purge commands. The current production class is still
 * a stub, so these tests intentionally fail until Phase 3 implements the
 * coordinator.
 *
 * @package HyperCache\Tests\Hooks
 */

declare( strict_types=1 );

namespace {
	if ( ! function_exists( 'add_action' ) ) {
		/**
		 * Capture WP action registrations for unit tests.
		 *
		 * @param string   $hook          Hook name.
		 * @param callable $callback      Hook callback.
		 * @param int      $priority      Hook priority.
		 * @param int      $accepted_args Accepted arg count.
		 * @return true
		 */
		function add_action( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
			$GLOBALS['__hypercache_test_actions'][] = [
				'hook'          => $hook,
				'callback'      => $callback,
				'priority'      => $priority,
				'accepted_args' => $accepted_args,
			];
			return true;
		}
	}

	if ( ! function_exists( 'get_permalink' ) ) {
		/**
		 * Deterministic permalink stub for purge tests.
		 *
		 * @param int $post_id Post id.
		 * @return string|false
		 */
		function get_permalink( int $post_id ) {
			return $post_id > 0 ? 'https://example.test/post-' . $post_id . '/' : false;
		}
	}
}

namespace HyperCache\Tests\Hooks;

use HyperCache\Cache\Engine;
use HyperCache\Core\Plugin;
use HyperCache\Hooks\PurgeCoordinator;
use PHPUnit\Framework\TestCase;
use stdClass;

final class PurgeCoordinatorTest extends TestCase {

	private object $engine;

	private PurgeCoordinator $coordinator;

	protected function setUp(): void {
		Plugin::reset();
		$GLOBALS['__hypercache_test_actions'] = [];

		$this->engine = new class() {
			/** @var list<string> */
			public array $purged_urls = [];

			public int $purge_all_calls = 0;

			public function purge_url( string $url ): bool {
				$this->purged_urls[] = $url;
				return true;
			}

			public function purge_all(): bool {
				++$this->purge_all_calls;
				return true;
			}
		};

		$plugin = Plugin::instance();
		$plugin->register( Engine::class, $this->engine );

		$this->coordinator = new PurgeCoordinator( $plugin );
	}

	public function test_boot_registers_post_comment_and_term_invalidation_hooks(): void {
		$this->coordinator->boot();

		$this->assertRegisteredAction( 'save_post', 'purge_post', 10, 3 );
		$this->assertRegisteredAction( 'transition_comment_status', 'purge_comment_post', 10, 3 );
		$this->assertRegisteredAction( 'created_term', 'purge_term_change', 10, 3 );
		$this->assertRegisteredAction( 'edited_term', 'purge_term_change', 10, 3 );
		$this->assertRegisteredAction( 'delete_term', 'purge_term_change', 10, 4 );
	}

	public function test_save_post_purges_the_post_permalink(): void {
		$this->coordinator->purge_post( 123, new stdClass(), true );

		$this->assertSame( [ 'https://example.test/post-123/' ], $this->engine->purged_urls );
		$this->assertSame( 0, $this->engine->purge_all_calls );
	}

	public function test_comment_status_change_purges_the_related_post_permalink(): void {
		$comment                  = new stdClass();
		$comment->comment_post_ID = 456;

		$this->coordinator->purge_comment_post( 'approved', 'hold', $comment );

		$this->assertSame( [ 'https://example.test/post-456/' ], $this->engine->purged_urls );
		$this->assertSame( 0, $this->engine->purge_all_calls );
	}

	public function test_term_change_purges_the_whole_cache(): void {
		$this->coordinator->purge_term_change( 9, 11, 'category' );

		$this->assertSame( [], $this->engine->purged_urls );
		$this->assertSame( 1, $this->engine->purge_all_calls );
	}

	public function test_per_page_and_whole_cache_purge_commands_delegate_to_engine(): void {
		$this->assertTrue( $this->coordinator->purge_url( 'https://example.test/about/' ) );
		$this->assertTrue( $this->coordinator->purge_all() );

		$this->assertSame( [ 'https://example.test/about/' ], $this->engine->purged_urls );
		$this->assertSame( 1, $this->engine->purge_all_calls );
	}

	private function assertRegisteredAction( string $hook, string $method, int $priority, int $accepted_args ): void {
		foreach ( $GLOBALS['__hypercache_test_actions'] as $registration ) {
			if (
				$registration['hook'] === $hook
				&& is_array( $registration['callback'] )
				&& $registration['callback'][0] === $this->coordinator
				&& $registration['callback'][1] === $method
				&& $registration['priority'] === $priority
				&& $registration['accepted_args'] === $accepted_args
			) {
				$this->addToAssertionCount( 1 );
				return;
			}
		}

		$this->fail( sprintf( 'Action %s was not registered to %s with priority %d and %d accepted args.', $hook, $method, $priority, $accepted_args ) );
	}
}
