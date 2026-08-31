<?php
/**
 * Analytics table schema.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Analytics;

defined( 'ABSPATH' ) || exit;

/**
 * dbDelta table definition and version check.
 */
final class Schema {

	/**
	 * Current schema version.
	 *
	 * @var int
	 */
	const DB_VERSION = 1;

	/**
	 * Table name (per current blog).
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'opsrc_stats';
	}

	/**
	 * Create or upgrade the aggregate stats table.
	 *
	 * Aggregate-only: no IPs, no user agents, no per-visitor rows.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;

		$installed = (int) get_option( 'opsrc_db_version', 0 );
		if ( self::DB_VERSION === $installed && self::table_exists() ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table_name();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  stat_date DATE NOT NULL,
  placement VARCHAR(20) NOT NULL DEFAULT 'inline',
  event_type VARCHAR(12) NOT NULL DEFAULT 'impression',
  event_count INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY stat_key (stat_date, placement, event_type),
  KEY stat_date (stat_date)
) {$charset};";

		dbDelta( $sql );

		update_option( 'opsrc_db_version', self::DB_VERSION );
	}

	/**
	 * Whether the table exists.
	 *
	 * @return bool
	 */
	public static function table_exists() {
		global $wpdb;
		$table = self::table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
	}
}
