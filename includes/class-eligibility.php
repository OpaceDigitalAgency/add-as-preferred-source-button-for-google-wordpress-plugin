<?php
/**
 * Eligibility analysis: domain and subdirectory checks, Google tool links.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup;

defined( 'ABSPATH' ) || exit;

/**
 * Pure eligibility analysis. No HTTP calls: Google's preferences tool is an
 * authenticated consumer page with no public API, so the checker deep-links
 * the admin to confirm by eye instead of pretending to verify.
 */
final class Eligibility {

	/**
	 * Analyse a site URL for Preferred Sources eligibility.
	 *
	 * @param string $site_url Site URL, typically home_url().
	 * @return array {
	 *     @type string $domain          Host with a leading www. stripped.
	 *     @type bool   $is_subdirectory Whether the URL includes a path.
	 *     @type bool   $is_subdomain    Whether the host is a subdomain.
	 *     @type bool   $is_localhost    Whether the host looks local.
	 *     @type string $tool_url        Google preferences tool deep link.
	 *     @type string $deeplink        Same URL, used as the reader deeplink.
	 *     @type string $status          ok|warn_subdirectory|warn_local.
	 * }
	 */
	public static function analyse( $site_url ) {
		$parts = wp_parse_url( $site_url );
		$host  = isset( $parts['host'] ) ? strtolower( $parts['host'] ) : '';
		$path  = isset( $parts['path'] ) ? $parts['path'] : '';

		$is_subdirectory = ( '' !== $path && '/' !== $path );

		$is_localhost = (
			'localhost' === $host
			|| preg_match( '/\.(local|test|example|invalid|localhost)$/', $host )
			|| filter_var( $host, FILTER_VALIDATE_IP )
		);

		$domain = preg_replace( '/^www\./', '', $host );

		$label_count  = count( array_filter( explode( '.', $domain ) ) );
		$is_subdomain = ( $label_count > 2 );

		if ( $is_subdirectory ) {
			$status = 'warn_subdirectory';
		} elseif ( $is_localhost ) {
			$status = 'warn_local';
		} else {
			$status = 'ok';
		}

		$tool_url = 'https://www.google.com/preferences/source?q=' . rawurlencode( $domain );

		return array(
			'domain'          => $domain,
			'is_subdirectory' => $is_subdirectory,
			'is_subdomain'    => $is_subdomain,
			'is_localhost'    => (bool) $is_localhost,
			'tool_url'        => $tool_url,
			'deeplink'        => $tool_url,
			'status'          => $status,
		);
	}

	/**
	 * The reader-facing deeplink for the current site.
	 *
	 * @return string
	 */
	public static function deeplink() {
		$analysis = self::analyse( home_url() );

		/**
		 * Filter the deeplink URL, e.g. to force a bare domain.
		 *
		 * @param string $deeplink Deeplink URL.
		 * @param array  $analysis Full analysis array.
		 */
		return apply_filters( 'add_as_preferred_source_deeplink_url', $analysis['deeplink'], $analysis );
	}
}
