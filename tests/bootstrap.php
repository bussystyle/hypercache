<?php
/**
 * PHPUnit bootstrap.
 *
 * Phase 1: minimal — defines ABSPATH and loads Composer autoloader.
 * Phase 2: will spin up a real WP test suite via the WP testing
 * framework (wp-cli scaffold plugin-tests), so the bootstrap will
 * be updated when the engine lands.
 *
 * @package HyperCache\Tests
 */

declare( strict_types=1 );

// Mimic the WP guard. Allows us to load classes that check
// `defined( 'ABSPATH' )` without standing up a full WP install.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

if ( ! defined( 'WP_CONTENT_DIR' ) ) {
	define( 'WP_CONTENT_DIR', sys_get_temp_dir() . '/hypercache-test-wp-content/' );
}

// Stub a few WP functions used by classes under test.
// We stub the minimum needed for Phase 1 tests; Phase 2
// will switch to the real WP test framework.

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ): string {
		return (string) json_encode( $data, $options, $depth );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
	}
}

if ( ! function_exists( 'get_option' ) ) {
	$GLOBALS['__hypercache_test_options'] = [];
	function get_option( string $key, $default = false ) {
		return $GLOBALS['__hypercache_test_options'][ $key ] ?? $default;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( string $key, $value, $autoload = null ): bool {
		$GLOBALS['__hypercache_test_options'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	function add_option( string $key, $value, $deprecated = '', $autoload = 'yes' ): bool {
		if ( isset( $GLOBALS['__hypercache_test_options'][ $key ] ) ) {
			return false;
		}
		$GLOBALS['__hypercache_test_options'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'wp_mkdir_p' ) ) {
	function wp_mkdir_p( string $dir ): bool {
		return is_dir( $dir ) || @mkdir( $dir, 0755, true );
	}
}

if ( ! function_exists( 'wp_generate_password' ) ) {
	function wp_generate_password( int $length = 12, bool $special = true, bool $extra = false ): string {
		$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
		return substr( str_shuffle( str_repeat( $chars, (int) ceil( $length / strlen( $chars ) ) ) ), 0, $length );
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	function is_admin(): bool { return false; }
}

if ( ! function_exists( 'is_ssl' ) ) {
	function is_ssl(): bool { return false; }
}

require_once __DIR__ . '/../vendor/autoload.php';
