<?php
/**
 * Analytics recording, querying and retention.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Analytics;

use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Record and query aggregated stats; retention cron.
 */
final class Analytics {

	/**
	 * Allowed event types. `dismiss` is stored but not charted in v1.0.
	 *
	 * @var array
	 */
	const EVENT_TYPES = array( 'impression', 'click', 'dismiss' );

	/**
	 * Retention window in days.
	 *
	 * @var int
	 */
	const RETENTION_DAYS = 400;

	/**
	 * Settings model.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Hook the maintenance cron.
	 *
	 * @param Settings $settings Settings model.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
		add_action( 'opsrc_daily_maintenance', array( $this, 'purge_old_rows' ) );
	}

	/**
	 * Allowed placement tags.
	 *
	 * @return array
	 */
	public static function placements() {
		$placements = array( 'banner', 'inline_h2', 'inline_mid', 'inline_banger', 'inline_end', 'footer', 'block', 'shortcode', 'widget' );

		/**
		 * Filter the placement whitelist.
		 *
		 * @param array $placements Placement tags.
		 */
		return apply_filters( 'add_as_preferred_source_event_placements', $placements );
	}

	/**
	 * Record one event increment for today.
	 *
	 * @param string $placement Placement tag.
	 * @param string $type      Event type.
	 * @return bool Whether the event was recorded.
	 */
	public static function record( $placement, $type ) {
		global $wpdb;

		if ( ! in_array( $placement, self::placements(), true ) || ! in_array( $type, self::EVENT_TYPES, true ) ) {
			return false;
		}

		$table = Schema::table_name();
		$date  = current_time( 'Y-m-d' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom aggregate table; identifier via %i placeholder.
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (stat_date, placement, event_type, event_count) VALUES (%s, %s, %s, 1) ON DUPLICATE KEY UPDATE event_count = event_count + 1',
				$table,
				$date,
				$placement,
				$type
			)
		);

		return true;
	}

	/**
	 * Aggregated stats for a period.
	 *
	 * @param int $days Period, 30 or 90.
	 * @return array { impressions, clicks, ctr, daily }
	 */
	public static function get_stats( $days ) {
		global $wpdb;

		$days = in_array( (int) $days, array( 30, 90 ), true ) ? (int) $days : 30;

		$cache_key = 'opsrc_stats_' . $days;
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$table = Schema::table_name();
		$from  = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) ) - ( $days - 1 ) * DAY_IN_SECONDS );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom aggregate table; result cached in a transient below.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT stat_date, event_type, SUM(event_count) AS total FROM %i WHERE stat_date >= %s AND event_type IN ('impression','click') GROUP BY stat_date, event_type ORDER BY stat_date ASC",
				$table,
				$from
			),
			ARRAY_A
		);

		$by_date = array();
		foreach ( (array) $rows as $row ) {
			$date = $row['stat_date'];
			if ( ! isset( $by_date[ $date ] ) ) {
				$by_date[ $date ] = array(
					'impressions' => 0,
					'clicks'      => 0,
				);
			}
			if ( 'impression' === $row['event_type'] ) {
				$by_date[ $date ]['impressions'] = (int) $row['total'];
			} elseif ( 'click' === $row['event_type'] ) {
				$by_date[ $date ]['clicks'] = (int) $row['total'];
			}
		}

		$daily       = array();
		$impressions = 0;
		$clicks      = 0;

		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$date  = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) ) - $i * DAY_IN_SECONDS );
			$entry = isset( $by_date[ $date ] ) ? $by_date[ $date ] : array(
				'impressions' => 0,
				'clicks'      => 0,
			);

			$impressions += $entry['impressions'];
			$clicks      += $entry['clicks'];

			$daily[] = array(
				'date'        => $date,
				'impressions' => $entry['impressions'],
				'clicks'      => $entry['clicks'],
			);
		}

		$placement_stats = self::get_placement_stats();
		$winner          = \Opace\PreferredSourcePopup\Frontend\Smart_Placement::winner( $placement_stats );
		$winner_ready    = isset( $placement_stats[ $winner ] )
			&& $placement_stats[ $winner ]['impressions'] >= \Opace\PreferredSourcePopup\Frontend\Smart_Placement::MIN_IMPRESSIONS;

		$stats = array(
			'impressions' => $impressions,
			'clicks'      => $clicks,
			'ctr'         => $impressions > 0 ? round( ( $clicks / $impressions ) * 100, 2 ) : 0.0,
			'daily'       => $daily,
			'placements'  => $placement_stats,
			'winner'      => $winner_ready ? $winner : '',
		);

		set_transient( $cache_key, $stats, 5 * MINUTE_IN_SECONDS );

		return $stats;
	}

	/**
	 * Per-placement aggregates over the last 90 days, cached daily.
	 *
	 * Used by the smart placement engine and the dashboard. The daily
	 * transient keeps the epsilon-greedy selection free of per-request
	 * heavy queries.
	 *
	 * @return array placement => [ impressions, clicks, ctr ].
	 */
	public static function get_placement_stats() {
		global $wpdb;

		$cached = get_transient( 'opsrc_smart_stats' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$table = Schema::table_name();
		$from  = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) ) - 89 * DAY_IN_SECONDS );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom aggregate table; result cached in a daily transient below.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT placement, event_type, SUM(event_count) AS total FROM %i WHERE stat_date >= %s AND event_type IN ('impression','click') GROUP BY placement, event_type",
				$table,
				$from
			),
			ARRAY_A
		);

		$stats = array();
		foreach ( self::placements() as $placement ) {
			$stats[ $placement ] = array(
				'impressions' => 0,
				'clicks'      => 0,
				'ctr'         => 0.0,
			);
		}

		foreach ( (array) $rows as $row ) {
			$placement = $row['placement'];
			if ( ! isset( $stats[ $placement ] ) ) {
				continue;
			}
			if ( 'impression' === $row['event_type'] ) {
				$stats[ $placement ]['impressions'] = (int) $row['total'];
			} elseif ( 'click' === $row['event_type'] ) {
				$stats[ $placement ]['clicks'] = (int) $row['total'];
			}
		}

		foreach ( $stats as $placement => $entry ) {
			$stats[ $placement ]['ctr'] = $entry['impressions'] > 0
				? round( ( $entry['clicks'] / $entry['impressions'] ) * 100, 2 )
				: 0.0;
		}

		set_transient( 'opsrc_smart_stats', $stats, DAY_IN_SECONDS );

		return $stats;
	}

	/**
	 * Delete rows older than the retention window.
	 *
	 * @return void
	 */
	public function purge_old_rows() {
		global $wpdb;

		$table  = Schema::table_name();
		$cutoff = gmdate( 'Y-m-d', time() - self::RETENTION_DAYS * DAY_IN_SECONDS );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- retention purge on our own aggregate table.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE stat_date < %s', $table, $cutoff ) );
	}
}
