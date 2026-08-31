<?php
/**
 * Shortcode registration.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Frontend;

use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * [opace_preferred_source] (canonical) with aliases
 * [opace_preferred_source_button] and [opsrc_button].
 */
final class Shortcode {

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
	 * Constructor.
	 *
	 * @param Settings $settings Settings model.
	 * @param Renderer $renderer Renderer.
	 */
	public function __construct( Settings $settings, Renderer $renderer ) {
		$this->settings = $settings;
		$this->renderer = $renderer;

		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register both shortcode tags.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'opace_preferred_source', array( $this, 'render' ) );
		add_shortcode( 'opace_preferred_source_button', array( $this, 'render' ) );
		add_shortcode( 'opsrc_button', array( $this, 'render' ) );
	}

	/**
	 * Shortcode handler. Empty attributes inherit the saved settings; unknown
	 * values fall back to saved settings rather than erroring.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'style' => '',
				'label' => '',
				'theme' => '',
				'lang'  => '',
				'align' => 'none',
			),
			$atts,
			'opace_preferred_source'
		);

		$style = in_array( $atts['style'], array( 'google-native', 'google-colours', 'neutral' ), true ) ? $atts['style'] : '';
		$theme = in_array( $atts['theme'], array( 'light', 'dark', 'auto' ), true ) ? $atts['theme'] : '';
		$align = in_array( $atts['align'], array( 'none', 'left', 'center', 'right' ), true ) ? $atts['align'] : 'none';
		$label = sanitize_text_field( $atts['label'] );
		$lang  = preg_match( '/^[a-z]{2}(-[A-Za-z]{2,4})?$/', $atts['lang'] ) ? $atts['lang'] : '';

		return $this->renderer->render_button(
			array(
				'style'     => $style,
				'label'     => $label,
				'theme'     => $theme,
				'lang'      => $lang,
				'align'     => $align,
				'placement' => 'shortcode',
			)
		);
	}
}
