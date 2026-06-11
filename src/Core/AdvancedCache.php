<?php
/**
 * advanced-cache.php drop-in.
 *
 * Writes the early-bailout PHP file that WP loads BEFORE its
 * own bootstrap when `WP_CACHE` is true in wp-config.php.
 *
 * Phase 1 STUB. Phase 2 generates the actual file content,
 * writes it to wp-content/advanced-cache.php, and provides
 * a clean way to remove it on uninstall.
 *
 * @package HyperCache\Core
 */

declare( strict_types=1 );

namespace HyperCache\Core;

defined( 'ABSPATH' ) || exit;

final class AdvancedCache {

	/**
	 * Render the PHP source of the drop-in file.
	 *
	 * Phase 2 will produce a self-contained PHP file that:
	 *   - reads the request URI
	 *   - checks for a cache hit at the expected file path
	 *   - if hit: readfile() + exit
	 *   - if miss: starts a normal WP request
	 *
	 * @return string
	 */
	public static function render(): string {
		return '<?php' . "\n" . '// HyperCache advanced-cache.php — Phase 1 stub. Phase 2 generates the real drop-in.' . "\n";
	}

	/**
	 * Write the drop-in file to wp-content/. Returns true on
	 * success, false on any write error.
	 *
	 * @return bool
	 */
	public static function install(): bool {
		// Phase 2: write the file. Phase 1 = no-op.
		return true;
	}
}
