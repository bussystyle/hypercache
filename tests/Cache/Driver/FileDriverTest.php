<?php
/**
 * Behavioral tests for HyperCache\Cache\Driver\FileDriver.
 *
 * These tests describe the contract the FileDriver must satisfy.
 * They are written BEFORE the implementation (RED phase of TDD)
 * and must FAIL against the Phase 1 stub.
 *
 * The implementation will be written in the next commit, and the
 * tests should pass (GREEN), after which we refactor (REFACTOR).
 *
 * @package HyperCache\Tests\Cache
 */

declare( strict_types=1 );

namespace HyperCache\Tests\Cache\Driver;

use HyperCache\Cache\Driver\FileDriver;
use PHPUnit\Framework\TestCase;

final class FileDriverTest extends TestCase {

	private string $root;

	protected function setUp(): void {
		$this->root = sys_get_temp_dir() . '/hypercache-test-' . bin2hex( random_bytes( 6 ) );
		mkdir( $this->root, 0755, true );
	}

	protected function tearDown(): void {
		$this->rmdir_recursive( $this->root );
	}

	private function rmdir_recursive( string $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( scandir( $dir ) as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$path = $dir . DIRECTORY_SEPARATOR . $entry;
			is_dir( $path ) ? $this->rmdir_recursive( $path ) : unlink( $path );
		}
		rmdir( $dir );
	}

	public function test_set_writes_an_index_html_file(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$ok = $driver->set( 'abc12345', '<html>hello</html>', [ 'content-type' => 'text/html' ], [ 'is_404' => false ], 60 );
		$this->assertTrue( $ok );
		$path = $this->root . '/abc12345';
		$this->assertDirectoryExists( $path );
		$this->assertFileExists( $path . '/index.html' );
		$this->assertSame( '<html>hello</html>', (string) file_get_contents( $path . '/index.html' ) );
	}

	public function test_set_writes_a_meta_file(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$driver->set( 'abc12345', '<html>x</html>', [ 'content-type' => 'text/html' ], [ 'is_404' => false ], 60 );
		$path = $this->root . '/abc12345';
		$this->assertFileExists( $path . '/meta.json' );
		$meta = json_decode( (string) file_get_contents( $path . '/meta.json' ), true );
		$this->assertIsArray( $meta );
		$this->assertArrayHasKey( 'headers', $meta );
		$this->assertArrayHasKey( 'meta', $meta );
		$this->assertArrayHasKey( 'expires_at', $meta );
		$this->assertArrayHasKey( 'created_at', $meta );
	}

	public function test_get_returns_null_on_miss(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$this->assertNull( $driver->get( 'nothere' ) );
	}

	public function test_get_returns_payload_on_hit(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$driver->set( 'kk', '<html>k</html>', [ 'content-type' => 'text/html' ], [], 60 );
		$payload = $driver->get( 'kk' );
		$this->assertIsArray( $payload );
		$this->assertSame( '<html>k</html>', $payload['body'] );
		$this->assertSame( [ 'content-type' => 'text/html' ], $payload['headers'] );
	}

	public function test_get_returns_null_when_expired(): void {
		$driver = new FileDriver( $this->root, 0, 10 ); // ttl=0 means already expired
		$driver->set( 'kk', '<html>k</html>', [ 'content-type' => 'text/html' ], [], 0 );
		$this->assertNull( $driver->get( 'kk' ) );
	}

	public function test_get_increments_hit_counter(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$driver->set( 'kk', '<html>k</html>', [ 'content-type' => 'text/html' ], [], 60 );
		$driver->get( 'kk' );
		$driver->get( 'kk' );
		$stats = $driver->stats();
		$this->assertSame( 2, $stats['hits'] );
		$this->assertSame( 0, $stats['misses'] );
	}

	public function test_get_increments_miss_counter(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$driver->get( 'never-written' );
		$stats = $driver->stats();
		$this->assertSame( 0, $stats['hits'] );
		$this->assertSame( 1, $stats['misses'] );
	}

	public function test_delete_removes_entry(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$driver->set( 'kk', '<html>k</html>', [ 'content-type' => 'text/html' ], [], 60 );
		$this->assertTrue( $driver->delete( 'kk' ) );
		$this->assertNull( $driver->get( 'kk' ) );
	}

	public function test_delete_is_idempotent_on_missing_key(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$this->assertTrue( $driver->delete( 'never' ) );
	}

	public function test_purge_all_removes_everything(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$driver->set( 'a', 'A', [], [], 60 );
		$driver->set( 'b', 'B', [], [], 60 );
		$n = $driver->purge_all();
		$this->assertSame( 2, $n );
		$this->assertNull( $driver->get( 'a' ) );
		$this->assertNull( $driver->get( 'b' ) );
	}

	public function test_stats_entries_count(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$driver->set( 'a', 'A', [], [], 60 );
		$driver->set( 'b', 'B', [], [], 60 );
		$stats = $driver->stats();
		$this->assertSame( 2, $stats['entries'] );
		$this->assertGreaterThan( 0, $stats['size_bytes'] );
	}

	public function test_set_refuses_path_traversal_key(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$this->assertFalse( $driver->set( '../../etc/passwd', 'x', [], [], 60 ) );
		$this->assertFalse( $driver->set( '../escape', 'x', [], [], 60 ) );
		$this->assertFalse( $driver->set( 'sub/dir', 'x', [], [], 60 ) );
	}

	public function test_set_refuses_keys_with_invalid_chars(): void {
		$driver = new FileDriver( $this->root, 60, 10 );
		$this->assertFalse( $driver->set( 'with space', 'x', [], [], 60 ) );
		$this->assertFalse( $driver->set( 'with/slash', 'x', [], [], 60 ) );
		$this->assertFalse( $driver->set( '', 'x', [], [], 60 ) );
	}

	public function test_set_enforces_size_cap(): void {
		$driver = new FileDriver( $this->root, 60, 0 ); // 0 MB cap = nothing fits
		$ok = $driver->set( 'kk', str_repeat( 'a', 100 ), [], [], 60 );
		$this->assertFalse( $ok );
	}
}
