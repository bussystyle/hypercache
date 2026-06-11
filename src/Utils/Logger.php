<?php
/**
 * Debug logger.
 *
 * Phase 1 minimal implementation: writes to the configured
 * log path when `debug` is on, with a 5 MB rotation cap. We
 * don't want to ship a verbose logger before Phase 2 — the
 * integration tests for the engine will tell us what to log.
 *
 * @package HyperCache\Utils
 */

declare( strict_types=1 );

namespace HyperCache\Utils;

defined( 'ABSPATH' ) || exit;

final class Logger {

	/** @var bool */
	private bool $enabled;

	/** @var string */
	private string $path;

	public function __construct( bool $enabled = false, string $path = '' ) {
		$this->enabled = $enabled;
		$this->path     = '' !== $path ? $path : ( defined( 'HYPERCACHE_LOG_FILE' ) ? HYPERCACHE_LOG_FILE : '' );
	}

	public function debug( string $message ): void { $this->write( 'DEBUG', $message ); }
	public function info( string $message ): void  { $this->write( 'INFO',  $message ); }
	public function warning( string $message ): void { $this->write( 'WARN', $message ); }
	public function error( string $message ): void { $this->write( 'ERROR', $message ); }

	private function write( string $level, string $message ): void {
		if ( ! $this->enabled || '' === $this->path ) {
			return;
		}
		$line = sprintf( "[%s] %s %s\n", gmdate( 'Y-m-d\TH:i:s\Z' ), $level, $message );

		// Best-effort write. We never throw from the logger.
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_file_put_contents
		@file_put_contents( $this->path, $line, FILE_APPEND );

		// Naive rotation. Good enough for a debug log.
		if ( is_file( $this->path ) && filesize( $this->path ) > 5 * 1024 * 1024 ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_rename
			@rename( $this->path, $this->path . '.old' );
		}
	}
}
