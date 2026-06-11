<?php
/**
 * Tests for the file driver stub.
 *
 * Phase 1: confirm the stub satisfies the DriverInterface
 * contract. Phase 2 will replace these with real behavioral
 * tests against the full implementation.
 *
 * @package HyperCache\Tests\Cache
 */

declare( strict_types=1 );

namespace HyperCache\Tests\Cache\Driver;

use HyperCache\Cache\Driver\DriverInterface;
use HyperCache\Cache\Driver\FileDriver;
use PHPUnit\Framework\TestCase;

final class FileDriverStubTest extends TestCase {

	public function test_implements_driver_interface(): void {
		$driver = new FileDriver();
		$this->assertInstanceOf( DriverInterface::class, $driver );
	}

	public function test_get_returns_null_in_phase_1(): void {
		$driver = new FileDriver();
		$this->assertNull( $driver->get( 'any-key' ) );
	}

	public function test_set_returns_false_in_phase_1(): void {
		$driver = new FileDriver();
		$this->assertFalse( $driver->set( 'k', 'body', [], [], 60 ) );
	}

	public function test_delete_is_idempotent_in_phase_1(): void {
		$driver = new FileDriver();
		$this->assertTrue( $driver->delete( 'k' ) );
	}

	public function test_purge_all_returns_zero_in_phase_1(): void {
		$driver = new FileDriver();
		$this->assertSame( 0, $driver->purge_all() );
	}

	public function test_stats_returns_zero_in_phase_1(): void {
		$driver = new FileDriver();
		$stats = $driver->stats();
		$this->assertSame( 0, $stats['entries'] );
		$this->assertSame( 0, $stats['size_bytes'] );
		$this->assertSame( 0, $stats['hits'] );
		$this->assertSame( 0, $stats['misses'] );
	}
}
