<?php
/**
 * Gutenberg block registration.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Frontend;

use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the opsrc/preferred-source-button dynamic block.
 */
final class Block {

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
	 * Register the block from block.json with a PHP render callback.
	 *
	 * @return void
	 */
	public function register() {
		register_block_type(
			OPSRC_PLUGIN_DIR . 'blocks/preferred-source-button',
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);

		wp_set_script_translations( 'opsrc-preferred-source-button-editor-script', 'add-as-preferred-source-button-for-google' );

		// Expose the global style to the editor script so it can hide the
		// Google native option when the page is in manual mode.
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_data' ) );
	}

	/**
	 * Inline data for the editor script.
	 *
	 * @return void
	 */
	public function editor_data() {
		$data = array(
			'globalStyle'  => $this->settings->get( 'style', 'google-colours' ),
			'defaultLabel' => $this->settings->get( 'button_label', __( 'Prefer us on Google', 'add-as-preferred-source-button-for-google' ) ),
		);
		wp_add_inline_script(
			'opsrc-preferred-source-button-editor-script',
			'window.opsrcBlockData = ' . wp_json_encode( $data ) . ';',
			'before'
		);
	}

	/**
	 * Server-side render.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		$attributes = wp_parse_args(
			(array) $attributes,
			array(
				'style' => '',
				'label' => '',
				'theme' => '',
				'align' => '',
			)
		);

		$style = in_array( $attributes['style'], array( 'google-native', 'google-colours', 'neutral' ), true ) ? $attributes['style'] : '';
		$theme = in_array( $attributes['theme'], array( 'light', 'dark', 'auto' ), true ) ? $attributes['theme'] : '';
		$align = in_array( $attributes['align'], array( 'left', 'center', 'right' ), true ) ? $attributes['align'] : 'none';

		return $this->renderer->render_button(
			array(
				'style'     => $style,
				'label'     => sanitize_text_field( $attributes['label'] ),
				'theme'     => $theme,
				'align'     => $align,
				'placement' => 'block',
			)
		);
	}
}
