<?php
/**
 * Tests for HyperCache\Core\Config.
 *
 * @package HyperCache\Tests\Core
 */

declare( strict_types=1 );

namespace HyperCache\Tests\Core;

use HyperCache\Core\Config;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['__hypercache_test_options'] = [];
	}

	public function test_load_returns_defaults_when_option_missing(): void {
		$config = Config::load();
		$this->assertFalse( $config->get( 'cache.enabled' ) );
		$this->assertSame( 'file', $config->get( 'cache.driver' ) );
		$this->assertSame( 86400, $config->get( 'cache.file.ttl' ) );
	}

	public function test_get_returns_default_for_unknown_key(): void {
		$config = Config::load();
		$this->assertNull( $config->get( 'nope.nope.nope' ) );
		$this->assertSame( 'fallback', $config->get( 'nope.nope.nope', 'fallback' ) );
	}

	public function test_stored_options_overlay_defaults(): void {
		$GLOBALS['__hypercache_test_options'][ Config::OPTION_KEY ] = [
			'cache.enabled' => true,
		];
		$config = Config::load();
		$this->assertTrue( $config->get( 'cache.enabled' ) );
		// Untouched key still gets the default.
		$this->assertSame( 'file', $config->get( 'cache.driver' ) );
	}

	public function test_constant_override_wins_over_stored_value(): void {
		$GLOBALS['__hypercache_test_options'][ Config::OPTION_KEY ] = [
			'cache.enabled' => false,
		];
		// Define the constant after the option is set, to prove the
		// override applies on top of stored settings, not instead.
		if ( ! defined( 'HYPERCACHE_CACHE_ENABLED' ) ) {
			define( 'HYPERCACHE_CACHE_ENABLED', true );
		}
		$config = Config::load();
		$this->assertTrue( $config->get( 'cache.enabled' ) );
	}

	public function test_all_returns_merged_settings(): void {
		$config = Config::load();
		$all = $config->all();
		$this->assertIsArray( $all );
		$this->assertArrayHasKey( 'cache.enabled', $all );
		$this->assertArrayHasKey( 'cache.driver', $all );
		$this->assertArrayHasKey( 'cache.file.ttl', $all );
	}
}
