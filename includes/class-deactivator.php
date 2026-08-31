<?php
/**
 * Deactivation routines.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin deactivation.
 */
final class Deactivator {

	/**
	 * Deactivate: clear the maintenance cron.
	 *
	 * @param bool $network_wide Whether this is a network deactivation.
	 * @return void
	 */
	public static function deactivate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			$sites = get_sites( array( 'number' => 0 ) );
			foreach ( $sites as $site ) {
				switch_to_blog( (int) $site->blog_id );
				wp_clear_scheduled_hook( 'opsrc_daily_maintenance' );
				restore_current_blog();
			}
			return;
		}

		wp_clear_scheduled_hook( 'opsrc_daily_maintenance' );
	}
}
