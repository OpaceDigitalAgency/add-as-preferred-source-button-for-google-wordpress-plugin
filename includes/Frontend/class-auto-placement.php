<?php
/**
 * Automatic in-content placement.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Frontend;

use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Injects buttons after the first H2 and/or at the end of content.
 */
final class Auto_Placement {

	/**
	 * Settings model.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Per-request registry of post IDs already injected.
	 *
	 * @var array
	 */
	private static $injected = array();

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings model.
	 * @param Renderer $renderer Renderer.
	 */
	public function __construct( Settings $settings, Renderer $renderer ) {
		$this->settings = $settings;
		$this->renderer = $renderer;

		add_filter( 'the_content', array( $this, 'filter_content' ), 20 );
	}

	/**
	 * Inject buttons into singular main-query content.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function filter_content( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || is_feed() || is_embed() ) {
			return $content;
		}

		$post_id = get_the_ID();
		if ( ! $post_id || isset( self::$injected[ $post_id ] ) ) {
			return $content;
		}

		$post_types = (array) $this->settings->get( 'post_types', array( 'post' ) );
		if ( ! in_array( get_post_type( $post_id ), $post_types, true ) ) {
			return $content;
		}

		if ( get_post_meta( $post_id, '_opsrc_hide', true ) ) {
			return $content;
		}

		$excluded = array_map( 'absint', (array) $this->settings->get( 'excluded_ids', array() ) );
		if ( in_array( (int) $post_id, $excluded, true ) ) {
			return $content;
		}

		if ( $this->settings->get( 'smart_placement', false ) ) {
			self::$injected[ $post_id ] = true;
			return $this->smart_inject( $content, $post_id );
		}

		$after_h2 = (bool) $this->settings->get( 'auto_after_h2', false );
		$at_end   = (bool) $this->settings->get( 'auto_end_content', true );

		if ( ! $after_h2 && ! $at_end ) {
			return $content;
		}

		self::$injected[ $post_id ] = true;

		if ( $after_h2 && preg_match( '/<\/h2>/i', $content, $m, PREG_OFFSET_CAPTURE ) ) {
			$pos     = $m[0][1] + strlen( $m[0][0] );
			$button  = $this->renderer->render_button( array( 'placement' => 'inline_h2' ) );
			$content = substr( $content, 0, $pos ) . $button . substr( $content, $pos );
		}

		if ( $at_end ) {
			$content .= $this->renderer->render_button( array( 'placement' => 'inline_end' ) );
		}

		return $content;
	}

	/**
	 * Smart mode: inject the engine's chosen candidate, with content-aware
	 * fallbacks to end-of-content when the chosen spot does not exist.
	 *
	 * @param string $content Rendered content.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	private function smart_inject( $content, $post_id ) {
		$choice = Smart_Placement::choose( $post_id );

		if ( 'banner' === $choice ) {
			// The banner is output (and gated to this choice) by Frontend.
			return $content;
		}

		if ( 'inline_h2' === $choice && preg_match( '/<\/h2>/i', $content, $m, PREG_OFFSET_CAPTURE ) ) {
			$pos    = $m[0][1] + strlen( $m[0][0] );
			$button = $this->renderer->render_button( array( 'placement' => 'inline_h2' ) );
			return substr( $content, 0, $pos ) . $button . substr( $content, $pos );
		}

		if ( 'inline_mid' === $choice ) {
			$button = $this->renderer->render_button( array( 'placement' => 'inline_mid' ) );
			$result = Smart_Placement::insert_mid( $content, $button );
			if ( null !== $result ) {
				return $result;
			}
		}

		if ( 'inline_banger' === $choice ) {
			$button = $this->renderer->render_button( array( 'placement' => 'inline_banger' ) );
			$result = Smart_Placement::insert_after_banger( $content, $button );
			if ( null !== $result ) {
				return $result;
			}
		}

		// inline_end, or any candidate whose spot the content lacks.
		return $content . $this->renderer->render_button( array( 'placement' => 'inline_end' ) );
	}
}
