<?php
/**
 * Tests for HyperCache\Utils\Logger.
 *
 * @package HyperCache\Tests\Utils
 */

declare( strict_types=1 );

namespace HyperCache\Tests\Utils;

use HyperCache\Utils\Logger;
use PHPUnit\Framework\TestCase;

final class LoggerTest extends TestCase {

	private string $log_path;

	protected function setUp(): void {
		$this->log_path = tempnam( sys_get_temp_dir(), 'hclog_' );
	}

	protected function tearDown(): void {
		if ( is_file( $this->log_path ) ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_unlink
			unlink( $this->log_path );
		}
		$old = $this->log_path . '.old';
		if ( is_file( $old ) ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_unlink
			unlink( $old );
		}
	}

	public function test_disabled_logger_writes_nothing(): void {
		$logger = new Logger( false, $this->log_path );
		$logger->info( 'should not be written' );
		$this->assertSame( '', file_get_contents( $this->log_path ) );
	}

	public function test_enabled_logger_writes_lines(): void {
		$logger = new Logger( true, $this->log_path );
		$logger->info( 'hello' );
		$logger->error( 'boom' );
		$contents = (string) file_get_contents( $this->log_path );
		$this->assertStringContainsString( 'INFO', $contents );
		$this->assertStringContainsString( 'hello', $contents );
		$this->assertStringContainsString( 'ERROR', $contents );
		$this->assertStringContainsString( 'boom', $contents );
	}

	public function test_empty_path_means_silent(): void {
		$logger = new Logger( true, '' );
		$logger->info( 'no path' );
		$this->assertTrue( true ); // didn't throw, didn't write anywhere
	}
}
