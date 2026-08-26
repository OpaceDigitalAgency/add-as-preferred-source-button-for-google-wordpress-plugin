<?php
/**
 * Smart placement engine ("Auto-optimise").
 *
 * Chooses one placement per pageview from a candidate set, learns from the
 * aggregate stats table (epsilon-greedy), and provides the content-aware
 * insertion helpers for the mid-content and after-the-banger candidates.
 *
 * Caching note: the choice is made server-side. Under full-page caching one
 * variant is pinned per cached page until the cache expires — that is
 * acceptable sampling, because the learning phase rotates deterministically
 * by post ID and ISO week, so different posts (and the same post in
 * different weeks) still cover every candidate.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Frontend;

use Opace\PreferredSourcePopup\Analytics\Analytics;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic-rotation, epsilon-greedy placement selection.
 */
final class Smart_Placement {

	/**
	 * Candidate placements, in rotation order.
	 *
	 * @var array
	 */
	const CANDIDATES = array( 'inline_h2', 'inline_mid', 'inline_banger', 'inline_end', 'banner' );

	/**
	 * Impressions each candidate needs before the engine exploits a winner.
	 *
	 * @var int
	 */
	const MIN_IMPRESSIONS = 200;

	/**
	 * Percentage of pageviews used for exploration once a winner exists.
	 *
	 * @var int
	 */
	const EXPLORE_PERCENT = 10;

	/**
	 * Minimum paragraph count for the mid-content candidate.
	 *
	 * @var int
	 */
	const MIN_PARAGRAPHS = 6;

	/**
	 * Per-request choice cache, keyed by post ID.
	 *
	 * @var array
	 */
	private static $chosen = array();

	/**
	 * Choose the placement for this pageview of a post.
	 *
	 * Learning phase (any candidate under MIN_IMPRESSIONS): deterministic
	 * even rotation seeded by post ID + ISO week + candidate count, so a
	 * given post serves one stable candidate per week and the candidate
	 * set is covered across posts and weeks without per-URL cache busting.
	 * Exploit phase: best-CTR candidate on 90% of pageviews, a uniformly
	 * random other candidate on the remaining 10%.
	 *
	 * @param int $post_id Post ID (0 falls back to deterministic rotation).
	 * @return string One of self::CANDIDATES.
	 */
	public static function choose( $post_id ) {
		$post_id = (int) $post_id;

		if ( isset( self::$chosen[ $post_id ] ) ) {
			return self::$chosen[ $post_id ];
		}

		$candidates = self::CANDIDATES;
		$count      = count( $candidates );
		$stats      = Analytics::get_placement_stats();

		$learning = false;
		foreach ( $candidates as $candidate ) {
			$impressions = isset( $stats[ $candidate ]['impressions'] ) ? (int) $stats[ $candidate ]['impressions'] : 0;
			if ( $impressions < self::MIN_IMPRESSIONS ) {
				$learning = true;
				break;
			}
		}

		if ( $learning ) {
			$seed   = crc32( $post_id . ':' . gmdate( 'o\WW' ) . ':' . $count );
			$choice = $candidates[ absint( $seed ) % $count ];
		} elseif ( wp_rand( 1, 100 ) <= self::EXPLORE_PERCENT ) {
			$choice = $candidates[ wp_rand( 0, $count - 1 ) ];
		} else {
			$choice = self::winner( $stats );
		}

		self::$chosen[ $post_id ] = $choice;

		return $choice;
	}

	/**
	 * The best-CTR candidate among those past the impression threshold.
	 *
	 * @param array $stats Per-placement stats from Analytics.
	 * @return string
	 */
	public static function winner( array $stats ) {
		$best     = 'inline_end';
		$best_ctr = -1.0;

		foreach ( self::CANDIDATES as $candidate ) {
			$impressions = isset( $stats[ $candidate ]['impressions'] ) ? (int) $stats[ $candidate ]['impressions'] : 0;
			$ctr         = isset( $stats[ $candidate ]['ctr'] ) ? (float) $stats[ $candidate ]['ctr'] : 0.0;
			if ( $impressions >= self::MIN_IMPRESSIONS && $ctr > $best_ctr ) {
				$best     = $candidate;
				$best_ctr = $ctr;
			}
		}

		return $best;
	}

	/**
	 * Parse rendered content into paragraph candidates.
	 *
	 * Each entry: end offset of the closing tag, word count of the
	 * paragraph text, and whether insertion after it is allowed (never
	 * inside a blockquote, table, pre/code or figure).
	 *
	 * @param string $content Rendered post content.
	 * @return array
	 */
	private static function paragraphs( $content ) {
		if ( ! preg_match_all( '/<p(?:\s[^>]*)?>(.*?)<\/p>/is', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return array();
		}

		$paragraphs = array();

		foreach ( $matches[0] as $i => $match ) {
			$offset = $match[1];
			$end    = $offset + strlen( $match[0] );
			$text   = trim( wp_strip_all_tags( $matches[1][ $i ][0] ) );
			$words  = str_word_count( $text );

			$before  = substr( $content, 0, $offset );
			$allowed = true;
			foreach ( array( 'blockquote', 'table', 'pre', 'code', 'figure' ) as $tag ) {
				$open  = preg_match_all( '/<' . $tag . '(\s|>)/i', $before );
				$close = preg_match_all( '/<\/' . $tag . '>/i', $before );
				if ( $open > $close ) {
					$allowed = false;
					break;
				}
			}

			$paragraphs[] = array(
				'end'     => $end,
				'words'   => $words,
				'allowed' => $allowed,
			);
		}

		return $paragraphs;
	}

	/**
	 * Insert HTML after the paragraph closest to the 50% word-count
	 * midpoint. Requires MIN_PARAGRAPHS; returns null to signal fallback.
	 *
	 * @param string $content Rendered content.
	 * @param string $html    HTML to insert.
	 * @return string|null
	 */
	public static function insert_mid( $content, $html ) {
		$paragraphs = self::paragraphs( $content );

		if ( count( $paragraphs ) < self::MIN_PARAGRAPHS ) {
			return null;
		}

		$total = 0;
		foreach ( $paragraphs as $p ) {
			$total += $p['words'];
		}
		if ( $total < 1 ) {
			return null;
		}

		$target     = $total / 2;
		$cumulative = 0;
		$best_index = -1;
		$best_delta = PHP_INT_MAX;

		foreach ( $paragraphs as $i => $p ) {
			$cumulative += $p['words'];
			if ( ! $p['allowed'] ) {
				continue;
			}
			$delta = abs( $cumulative - $target );
			if ( $delta < $best_delta ) {
				$best_delta = $delta;
				$best_index = $i;
			}
		}

		if ( $best_index < 0 ) {
			return null;
		}

		$pos = $paragraphs[ $best_index ]['end'];

		return substr( $content, 0, $pos ) . $html . substr( $content, $pos );
	}

	/**
	 * Insert HTML after the longest paragraph within the first 60% of the
	 * content ("after the banger"). Returns null to signal fallback.
	 *
	 * @param string $content Rendered content.
	 * @param string $html    HTML to insert.
	 * @return string|null
	 */
	public static function insert_after_banger( $content, $html ) {
		$paragraphs = self::paragraphs( $content );

		if ( count( $paragraphs ) < self::MIN_PARAGRAPHS ) {
			return null;
		}

		$limit      = (int) ( strlen( $content ) * 0.6 );
		$best_index = -1;
		$best_words = 0;

		foreach ( $paragraphs as $i => $p ) {
			if ( ! $p['allowed'] || $p['end'] > $limit ) {
				continue;
			}
			if ( $p['words'] > $best_words ) {
				$best_words = $p['words'];
				$best_index = $i;
			}
		}

		if ( $best_index < 0 ) {
			return null;
		}

		$pos = $paragraphs[ $best_index ]['end'];

		return substr( $content, 0, $pos ) . $html . substr( $content, $pos );
	}
}
