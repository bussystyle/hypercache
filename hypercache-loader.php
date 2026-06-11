<?php
/**
 * Plugin Name: HyperCache
 * Plugin URI:  https://github.com/REPLACE_ME/hypercache
 * Description: Lightning-fast page cache for WordPress. No SaaS, no upsells, no telemetry.
 * Version:     0.1.0
 * Author:      Adrien
 * License:     GPL-2.0-or-later
 *
 * Bootstrap shim for the real entry point. We split this from
 * `hypercache.php` so the plugin header is a separate file (and
 * so stub-loading is possible from tests without invoking
 * WordPress hooks).
 *
 * Real entry: hypercache.php
 */

declare( strict_types=1 );
