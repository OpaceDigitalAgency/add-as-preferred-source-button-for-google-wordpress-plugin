<?php
/**
 * Uninstall cleanup. No class loading; direct $wpdb.
 *
 * Honours the delete_on_uninstall setting: when false, settings and stats
 * survive but cron and transients are still cleared.
 *
 * @package Opace\PreferredSourcePopup
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Clean one site.
 *
 * @return void
 */
function add_as_preferred_source_uninstall_site() {
	global $wpdb;

	$settings    = get_option( 'opsrc_settings', array() );
	$delete_data = ! is_array( $settings ) || ! array_key_exists( 'delete_on_uninstall', $settings ) || ! empty( $settings['delete_on_uninstall'] );

	wp_clear_scheduled_hook( 'opsrc_daily_maintenance' );

	// Transients (stats caches and rate-limit buckets), always cleared.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_opsrc_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_opsrc_' ) . '%'
		)
	);

	if ( ! $delete_data ) {
		return;
	}

	delete_option( 'opsrc_settings' );
	delete_option( 'opsrc_db_version' );
	delete_option( 'opsrc_install_time' );
	delete_option( 'opsrc_activation_redirect' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- dropping only this plugin's own table at uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'opsrc_stats' ) );

	delete_post_meta_by_key( '_opsrc_hide' );

	foreach ( array( 'activation', 'eligibility' ) as $opsrc_notice_key ) {
		delete_metadata( 'user', 0, 'opsrc_notice_dismissed_' . $opsrc_notice_key, '', true );
	}
}

if ( is_multisite() ) {
	$add_as_preferred_source_sites = get_sites( array( 'number' => 0 ) );
	foreach ( $add_as_preferred_source_sites as $add_as_preferred_source_site ) {
		switch_to_blog( (int) $add_as_preferred_source_site->blog_id );
		add_as_preferred_source_uninstall_site();
		restore_current_blog();
	}
	delete_site_option( 'opsrc_network_defaults' );
} else {
	add_as_preferred_source_uninstall_site();
}
