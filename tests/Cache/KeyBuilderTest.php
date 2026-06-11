<?php
/**
 * Tests for HyperCache\Cache\KeyBuilder.
 *
 * Phase 1 = core invariants. Phase 2 will add URL-parsing
 * edge cases (unicode paths, very long query strings, etc.).
 *
 * @package HyperCache\Tests\Cache
 */

declare( strict_types=1 );

namespace HyperCache\Tests\Cache;

use HyperCache\Cache\KeyBuilder;
use PHPUnit\Framework\TestCase;

final class KeyBuilderTest extends TestCase {

	public function test_deterministic_for_same_input(): void {
		$req = [
			'host'            => 'example.com',
			'path'            => '/hello',
			'query'           => [],
			'user_agent'      => 'Mozilla/5.0',
			'is_mobile'       => false,
			'ignore_query'    => [],
			'separate_mobile' => false,
		];
		$this->assertSame( KeyBuilder::build( $req ), KeyBuilder::build( $req ) );
	}

	public function test_strips_ignored_query_params(): void {
		$base = [
			'host'            => 'example.com',
			'path'            => '/p',
			'query'           => [ 'utm_source' => 'newsletter' ],
			'user_agent'      => 'Mozilla/5.0',
			'is_mobile'       => false,
			'ignore_query'    => [ 'utm_source' ],
			'separate_mobile' => false,
		];
		$with_param    = KeyBuilder::build( $base );
		$without_param = KeyBuilder::build( array_merge( $base, [ 'query' => [] ] ) );
		$this->assertSame( $with_param, $without_param );
	}

	public function test_different_path_yields_different_key(): void {
		$base = [
			'host'            => 'example.com',
			'path'            => '/a',
			'query'           => [],
			'user_agent'      => 'Mozilla/5.0',
			'is_mobile'       => false,
			'ignore_query'    => [],
			'separate_mobile' => false,
		];
		$a = KeyBuilder::build( $base );
		$b = KeyBuilder::build( array_merge( $base, [ 'path' => '/b' ] ) );
		$this->assertNotSame( $a, $b );
	}

	public function test_mobile_variant_differs_when_enabled(): void {
		$req = [
			'host'            => 'example.com',
			'path'            => '/p',
			'query'           => [],
			'user_agent'      => 'Mozilla/5.0 (iPhone)',
			'is_mobile'       => true,
			'ignore_query'    => [],
			'separate_mobile' => true,
		];
		$desktop = KeyBuilder::build( array_merge( $req, [ 'is_mobile' => false ] ) );
		$mobile  = KeyBuilder::build( $req );
		$this->assertNotSame( $desktop, $mobile );
	}

	public function test_host_normalization_strips_port(): void {
		$base = [
			'host'            => 'example.com',
			'path'            => '/p',
			'query'           => [],
			'user_agent'      => '',
			'is_mobile'       => false,
			'ignore_query'    => [],
			'separate_mobile' => false,
		];
		$with_port = KeyBuilder::build( array_merge( $base, [ 'host' => 'example.com:8080' ] ) );
		$no_port   = KeyBuilder::build( $base );
		$this->assertSame( $with_port, $no_port );
	}

	public function test_host_hash_is_eight_chars(): void {
		$this->assertSame( 8, strlen( KeyBuilder::host_hash( 'example.com' ) ) );
	}
}
