<?php
/**
 * Single source of button and banner HTML.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Frontend;

use Opace\PreferredSourcePopup\Eligibility;
use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Renders every button and banner. Output is built exclusively from
 * escaped parts.
 */
final class Renderer {

	/**
	 * Settings model.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings model.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Whether the page-wide SDK mode is manual.
	 *
	 * One script tag can only be one mode, so the global style decides:
	 * google-native means auto mode; anything else means manual.
	 *
	 * @return bool
	 */
	public function is_manual_mode() {
		return 'google-native' !== $this->settings->get( 'style', 'google-colours' );
	}

	/**
	 * Render a button slot.
	 *
	 * @param array $args {
	 *     @type string $style     google-native|google-colours|neutral|'' (inherit).
	 *     @type string $label     Button label, '' inherits.
	 *     @type string $theme     light|dark|auto|'' (inherit).
	 *     @type string $lang      Language override, '' inherits.
	 *     @type string $placement Analytics placement tag.
	 *     @type string $align     none|left|center|right.
	 * }
	 * @return string Escaped HTML.
	 */
	public function render_button( array $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'style'     => '',
				'label'     => '',
				'theme'     => '',
				'lang'      => '',
				'placement' => 'inline_end',
				'align'     => 'none',
			)
		);

		$style = $args['style'] ? $args['style'] : $this->settings->get( 'style', 'google-colours' );
		if ( ! in_array( $style, array( 'google-native', 'google-colours', 'neutral' ), true ) ) {
			$style = 'google-colours';
		}

		// Downgrade native requests when the page is in manual mode.
		if ( 'google-native' === $style && $this->is_manual_mode() ) {
			$style = 'google-colours';
		}

		$label = $args['label'] ? $args['label'] : $this->settings->get( 'button_label', __( 'Prefer us on Google', 'add-as-preferred-source-button-for-google' ) );
		$theme = $args['theme'] ? $args['theme'] : $this->settings->get( 'theme', 'auto' );
		if ( ! in_array( $theme, array( 'light', 'dark', 'auto' ), true ) ) {
			$theme = 'auto';
		}
		$lang = $args['lang'] ? $args['lang'] : $this->settings->effective_lang();

		$placement = sanitize_key( $args['placement'] );
		$align     = in_array( $args['align'], array( 'left', 'center', 'right' ), true ) ? $args['align'] : 'none';
		$deeplink  = Eligibility::deeplink();

		Frontend::mark_needed();

		$slot_classes = 'opsrc-slot';
		if ( 'google-native' === $style ) {
			$slot_classes .= ' opsrc-slot--native';
		}
		if ( 'none' !== $align ) {
			$slot_classes .= ' opsrc-slot--align-' . $align;
		}

		$html  = '<div class="' . esc_attr( $slot_classes ) . '" data-opsrc-placement="' . esc_attr( $placement ) . '" data-opsrc-theme="' . esc_attr( $theme ) . '">';
		$html .= ( 'google-native' === $style )
			? $this->native_markup( $theme, $lang )
			: $this->custom_markup( $style, $label, $deeplink );
		$html .= $this->noscript_markup( $deeplink );
		$html .= '</div>';

		/**
		 * Filter the rendered button HTML.
		 *
		 * @param string $html Rendered HTML.
		 * @param array  $args Render arguments.
		 */
		return apply_filters( 'add_as_preferred_source_render_button_html', $html, $args );
	}

	/**
	 * Google-native (auto mode) inner markup.
	 *
	 * The SDK's auto mode treats theme "auto" as light; only light/dark are
	 * emitted. data-lang only when a language is set.
	 *
	 * @param string $theme Theme setting.
	 * @param string $lang  Language override.
	 * @return string
	 */
	private function native_markup( $theme, $lang ) {
		$data_theme = ( 'dark' === $theme ) ? 'dark' : 'light';
		$html       = '<div google-add-preferred-source-btn data-theme="' . esc_attr( $data_theme ) . '"';
		if ( '' !== $lang ) {
			$html .= ' data-lang="' . esc_attr( $lang ) . '"';
		}
		$html .= '></div>';
		return $html;
	}

	/**
	 * Custom-preset (manual mode) inner markup.
	 *
	 * @param string $style    google-colours|neutral.
	 * @param string $label    Button label.
	 * @param string $deeplink Deeplink URL.
	 * @return string
	 */
	private function custom_markup( $style, $label, $deeplink ) {
		$btn_class = 'opsrc-btn opsrc-btn--' . $style;
		$gradient  = ( 'google-colours' === $style && $this->settings->get( 'gradient_border', false ) );

		$button = '<button type="button" class="' . esc_attr( $btn_class ) . '" data-opsrc-trigger>';
		if ( 'google-colours' === $style ) {
			$button .= $this->rosette_svg();
		}
		$button .= '<span class="opsrc-btn__label">' . esc_html( $label ) . '</span>';
		$button .= '</button>';

		if ( $gradient ) {
			$button = '<span class="opsrc-btn-wrap--gradient">' . $button . '</span>';
		}

		$fallback = '<a class="opsrc-fallback" hidden rel="nofollow noopener" target="_blank" href="' . esc_url( $deeplink ) . '">'
			. esc_html__( 'Add us as a preferred source on Google', 'add-as-preferred-source-button-for-google' )
			. '</a>';

		return $button . $fallback;
	}

	/**
	 * Noscript deeplink anchor.
	 *
	 * @param string $deeplink Deeplink URL.
	 * @return string
	 */
	private function noscript_markup( $deeplink ) {
		return '<noscript><a class="opsrc-btn opsrc-btn--neutral" rel="nofollow noopener" target="_blank" href="' . esc_url( $deeplink ) . '">'
			. esc_html__( 'Add us as a preferred source on Google', 'add-as-preferred-source-button-for-google' )
			. '</a></noscript>';
	}

	/**
	 * Original four-colour rosette icon (not Google's logo).
	 *
	 * @return string
	 */
	private function rosette_svg() {
		return '<span class="opsrc-btn__icon" aria-hidden="true">'
			. '<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">'
			. '<circle cx="9" cy="9" r="9" fill="#ffffff"></circle>'
			. '<path d="M9 2a3.2 3.2 0 0 1 3.2 3.2L9 9 5.8 5.2A3.2 3.2 0 0 1 9 2Z" fill="#EA4335"></path>'
			. '<path d="M16 9a3.2 3.2 0 0 1-3.2 3.2L9 9l3.8-3.2A3.2 3.2 0 0 1 16 9Z" fill="#4285F4"></path>'
			. '<path d="M9 16a3.2 3.2 0 0 1-3.2-3.2L9 9l3.2 3.8A3.2 3.2 0 0 1 9 16Z" fill="#34A853"></path>'
			. '<path d="M2 9a3.2 3.2 0 0 1 3.2-3.2L9 9l-3.8 3.2A3.2 3.2 0 0 1 2 9Z" fill="#FBBC05"></path>'
			. '</svg></span>';
	}

	/**
	 * Render the floating banner (printed hidden; JS reveals per triggers).
	 *
	 * @return string Escaped HTML.
	 */
	public function render_banner() {
		$position = $this->settings->get( 'banner_position', 'bottom' );
		$position = in_array( $position, array( 'top', 'bottom' ), true ) ? $position : 'bottom';

		$classes = 'opsrc-banner opsrc-banner--' . $position;
		if ( $this->settings->get( 'banner_mobile', true ) ) {
			$classes .= ' opsrc-show-mobile';
		}
		if ( $this->settings->get( 'banner_desktop', true ) ) {
			$classes .= ' opsrc-show-desktop';
		}

		$heading = $this->settings->get( 'banner_heading', '' );
		$message = $this->settings->get( 'banner_message', '' );
		$cta     = $this->settings->get( 'banner_cta', __( 'Prefer us on Google', 'add-as-preferred-source-button-for-google' ) );
		$style   = $this->is_manual_mode() ? $this->settings->get( 'style', 'google-colours' ) : 'google-colours';
		if ( ! in_array( $style, array( 'google-colours', 'neutral' ), true ) ) {
			$style = 'google-colours';
		}

		Frontend::mark_needed();

		$html  = '<div class="' . esc_attr( $classes ) . '" role="region" aria-label="' . esc_attr__( 'Preferred source invitation', 'add-as-preferred-source-button-for-google' ) . '" hidden data-opsrc-placement="banner">';
		$html .= '<div class="opsrc-banner__inner">';
		$html .= '<p class="opsrc-banner__text"><strong class="opsrc-banner__heading">' . esc_html( $heading ) . '</strong> ';
		$html .= '<span class="opsrc-banner__message">' . wp_kses(
			$message,
			array(
				'strong' => array(),
				'em'     => array(),
			)
		) . '</span></p>';
		$html .= '<div class="opsrc-banner__actions">';
		$html .= '<button type="button" class="opsrc-btn opsrc-btn--' . esc_attr( $style ) . '" data-opsrc-trigger>';
		if ( 'google-colours' === $style ) {
			$html .= $this->rosette_svg();
		}
		$html .= '<span class="opsrc-btn__label">' . esc_html( $cta ) . '</span></button>';
		$html .= '<a class="opsrc-fallback" hidden rel="nofollow noopener" target="_blank" href="' . esc_url( Eligibility::deeplink() ) . '">' . esc_html__( 'Add us as a preferred source on Google', 'add-as-preferred-source-button-for-google' ) . '</a>';
		$html .= '<button type="button" class="opsrc-banner__close" aria-label="' . esc_attr__( 'Dismiss this message', 'add-as-preferred-source-button-for-google' ) . '">&times;</button>';
		$html .= '</div></div></div>';

		/**
		 * Filter the rendered banner HTML.
		 *
		 * @param string $html Rendered HTML.
		 */
		return apply_filters( 'add_as_preferred_source_render_banner_html', $html );
	}
}
