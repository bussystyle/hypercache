<?php
/**
 * Pure function: turn a request into a cache key.
 *
 * The key is hashed. We never use the URL directly as a filename —
 * that's a path-traversal vector and a length limit waiting to
 * happen.
 *
 * @package HyperCache\Cache
 */

declare( strict_types=1 );

namespace HyperCache\Cache;

defined( 'ABSPATH' ) || exit;

final class KeyBuilder {

	/**
	 * Build a cache key for a request.
	 *
	 * The key is composed of:
	 *   - host (normalized: lowercased, no port)
	 *   - path (with trailing slash normalization)
	 *   - normalized query string (tracking params stripped)
	 *   - optional mobile flag (if `separate_mobile` is on)
	 *
	 * Cookies that match an exclusion pattern force a "no-cache"
	 * decision upstream; we never see them here. If the engine ever
	 * DOES get a request with an excluded cookie, it should bail
	 * before calling us.
	 *
	 * @param array{
	 *   host: string,
	 *   path: string,
	 *   query: array<string, string>,
	 *   user_agent: string,
	 *   is_mobile: bool,
	 *   ignore_query: string[],
	 *   separate_mobile: bool,
	 * } $request Normalized request descriptor.
	 * @return string Opaque cache key.
	 */
	public static function build( array $request ): string {
		$host = strtolower( preg_replace( '/:\d+$/', '', $request['host'] ) );
		$path = '/' . ltrim( $request['path'], '/' );

		// Strip tracking params. The default list covers GA, G Ads,
		// FB Ads, Mailchimp. Users can extend via config.
		$query = $request['query'];
		foreach ( $request['ignore_query'] as $param ) {
			unset( $query[ $param ] );
		}
		ksort( $query );

		$parts = [
			'host'  => $host,
			'path'  => $path,
			'query' => $query,
		];

		if ( $request['separate_mobile'] && $request['is_mobile'] ) {
			$parts['variant'] = 'mobile';
		}

		// md5 is fine here — we're not signing, just bucketing into
		// a fixed-length, filesystem-safe identifier.
		return md5( wp_json_encode( $parts ) ?: '' );
	}

	/**
	 * Compute a host hash. Used to fan cached entries into per-host
	 * subdirectories so a multisite install with hundreds of mapped
	 * domains doesn't end up with a single huge cache dir.
	 *
	 * @param string $host Hostname.
	 * @return string 8-char hex hash.
	 */
	public static function host_hash( string $host ): string {
		return substr( md5( strtolower( $host ) ), 0, 8 );
	}
}
