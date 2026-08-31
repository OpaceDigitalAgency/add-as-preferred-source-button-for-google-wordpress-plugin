<?php
/**
 * Activation routines.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin activation.
 */
final class Activator {

	/**
	 * Activate the plugin.
	 *
	 * @param bool $network_wide Whether this is a network activation.
	 * @return void
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			$sites = get_sites( array( 'number' => 0 ) );
			foreach ( $sites as $site ) {
				switch_to_blog( (int) $site->blog_id );
				self::activate_single();
				restore_current_blog();
			}
			return;
		}

		self::activate_single();

		if ( ! ( isset( $_GET['activate-multi'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only bulk-activation detection.
			set_transient( 'opsrc_activation_redirect', 1, 30 );
		}
	}

	/**
	 * Per-site activation: table, defaults, cron, eligibility snapshot.
	 *
	 * @return void
	 */
	public static function activate_single() {
		Analytics\Schema::install();

		if ( false === get_option( Settings::OPTION, false ) ) {
			add_option( Settings::OPTION, Settings::defaults() );
		}

		if ( false === get_option( 'opsrc_install_time', false ) ) {
			add_option( 'opsrc_install_time', time() );
		}

		if ( ! wp_next_scheduled( 'opsrc_daily_maintenance' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'opsrc_daily_maintenance' );
		}

		$analysis = Eligibility::analyse( home_url() );
		$stored   = get_option( Settings::OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();

		$stored['eligibility'] = array(
			'domain'          => $analysis['domain'],
			'is_subdirectory' => $analysis['is_subdirectory'] ? '1' : '',
			'is_subdomain'    => $analysis['is_subdomain'] ? '1' : '',
			'is_localhost'    => $analysis['is_localhost'] ? '1' : '',
			'status'          => $analysis['status'],
		);
		update_option( Settings::OPTION, $stored );
	}

	/**
	 * Create the stats table for a newly initialised site when network-active.
	 *
	 * @param \WP_Site $new_site The new site object.
	 * @return void
	 */
	public static function initialize_new_site( $new_site ) {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! is_plugin_active_for_network( plugin_basename( OPSRC_PLUGIN_FILE ) ) ) {
			return;
		}
		switch_to_blog( (int) $new_site->blog_id );
		self::activate_single();
		restore_current_blog();
	}
}
