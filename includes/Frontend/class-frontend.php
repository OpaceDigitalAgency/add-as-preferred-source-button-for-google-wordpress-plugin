<?php
/**
 * Front-end asset handling, SDK script enqueue and settings output.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Frontend;

use Opace\PreferredSourcePopup\Eligibility;
use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers assets, enqueues them lazily when something renders, and loads
 * Google's SDK through the enqueue API with the required custom attributes
 * added via the script_loader_tag filter.
 */
final class Frontend {

	/**
	 * Official SDK URL.
	 *
	 * @var string
	 */
	const SDK_URL = 'https://news.google.com/swg/js/v1/publisher.js';

	/**
	 * SDK script handle.
	 *
	 * @var string
	 */
	const SDK_HANDLE = 'opsrc-google-sdk';

	/**
	 * Whether a plugin element rendered on this request.
	 *
	 * @var bool
	 */
	private static $needed = false;

	/**
	 * Whether assets have been enqueued.
	 *
	 * @var bool
	 */
	private static $enqueued = false;

	/**
	 * Singleton-ish reference so static mark_needed() can reach settings.
	 *
	 * @var Frontend|null
	 */
	private static $current = null;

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
		self::$current  = $this;

		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 10 );
		add_action( 'wp_footer', array( $this, 'footer_flush' ), 20 );
		add_filter( 'script_loader_tag', array( $this, 'sdk_script_attributes' ), 10, 2 );
	}

	/**
	 * Called by Renderer whenever markup is produced: flags that assets and
	 * the SDK are needed, enqueueing immediately when registration has run.
	 * Late enqueues (block, shortcode, widget) print in the footer, which is
	 * functionally identical for an async on-click SDK.
	 *
	 * @return void
	 */
	public static function mark_needed() {
		self::$needed = true;
		if ( ! is_admin() && did_action( 'wp_enqueue_scripts' ) && ! self::$enqueued ) {
			self::enqueue_now();
		}
	}

	/**
	 * Whether anything rendered this request.
	 *
	 * @return bool
	 */
	public static function is_needed() {
		return self::$needed;
	}

	/**
	 * Register (never enqueue yet) the front-end assets, then pre-enqueue
	 * for placements that are known before render.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style( 'opsrc-frontend', OPSRC_PLUGIN_URL . 'assets/css/opsrc-frontend.css', array(), OPSRC_VERSION );
		wp_register_script( 'opsrc-frontend', OPSRC_PLUGIN_URL . 'assets/js/opsrc-frontend.js', array(), OPSRC_VERSION, true );
		wp_register_script( self::SDK_HANDLE, esc_url_raw( $this->sdk_src() ), array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- external CDN script; a version query string is not applicable.

		wp_add_inline_script( 'opsrc-frontend', 'window.opsrcSettings = ' . wp_json_encode( $this->js_settings() ) . ';', 'before' );

		if ( $this->banner_expected() || $this->head_need_known() ) {
			self::mark_needed();
		}
	}

	/**
	 * Enqueue the registered assets and, when consent allows, the SDK.
	 *
	 * @return void
	 */
	private static function enqueue_now() {
		self::$enqueued = true;
		wp_enqueue_style( 'opsrc-frontend' );
		wp_enqueue_script( 'opsrc-frontend' );

		if ( self::$current && 'two_click' !== self::$current->settings->get( 'consent_mode', 'off' ) ) {
			wp_enqueue_script( self::SDK_HANDLE );
		}
	}

	/**
	 * Add async, the mode attribute and the CMP-targetable marker to the
	 * SDK script tag via the loader filter (never echoed raw).
	 *
	 * @param string $tag    The script tag HTML.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public function sdk_script_attributes( $tag, $handle ) {
		if ( self::SDK_HANDLE !== $handle ) {
			return $tag;
		}

		$attributes = 'async data-opsrc-sdk="1"';
		if ( $this->renderer->is_manual_mode() ) {
			$attributes .= ' preferred-sources-control="manual"';
		}

		return str_replace( '<script ', '<script ' . $attributes . ' ', $tag );
	}

	/**
	 * The settings object handed to opsrc-frontend.js.
	 *
	 * @return array
	 */
	private function js_settings() {
		$analysis = Eligibility::analyse( home_url() );

		return array(
			'restUrl'      => esc_url_raw( rest_url( 'opsrc/v1' ) ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'deeplink'     => esc_url_raw( Eligibility::deeplink() ),
			'domain'       => $analysis['domain'],
			'theme'        => $this->settings->get( 'theme', 'auto' ),
			'lang'         => $this->settings->effective_lang(),
			'style'        => $this->settings->get( 'style', 'google-colours' ),
			'consentMode'  => $this->settings->get( 'consent_mode', 'off' ),
			'manualMode'   => $this->renderer->is_manual_mode(),
			'sdkSrc'       => esc_url_raw( $this->sdk_src() ),
			'ga4Enabled'   => (bool) $this->settings->get( 'ga4_events', false ),
			'analytics'    => (bool) $this->settings->get( 'analytics_enabled', true ),
			'suppressDays' => (int) $this->settings->get( 'suppress_days', 30 ),
			'postId'       => is_singular() ? get_queried_object_id() : 0,
			'banner'       => array(
				'enabled'       => $this->banner_expected(),
				'position'      => $this->settings->get( 'banner_position', 'bottom' ),
				'trigger'       => $this->settings->get( 'banner_trigger', 'scroll' ),
				'scrollPercent' => (int) $this->settings->get( 'banner_scroll_percent', 50 ),
				'delaySeconds'  => (int) $this->settings->get( 'banner_delay_seconds', 10 ),
				'exitIntent'    => (bool) $this->settings->get( 'banner_exit_intent', false ),
				'returningOnly' => (bool) $this->settings->get( 'banner_returning_only', false ),
				'suppressDays'  => (int) $this->settings->get( 'suppress_days', 30 ),
				'mobile'        => (bool) $this->settings->get( 'banner_mobile', true ),
				'desktop'       => (bool) $this->settings->get( 'banner_desktop', true ),
			),
			'i18n'         => array(
				'consentHeading'  => __( 'Connect to Google?', 'add-as-preferred-source-button-for-google' ),
				'consentBody'     => __( 'This loads a script from Google (news.google.com) so you can add us as a preferred source without leaving this page. Google may process your IP address. Alternatively, use the direct link below.', 'add-as-preferred-source-button-for-google' ),
				'consentAccept'   => __( 'Load Google button', 'add-as-preferred-source-button-for-google' ),
				'consentDecline'  => __( 'No thanks', 'add-as-preferred-source-button-for-google' ),
				'consentDeeplink' => __( 'Open Google preferences instead', 'add-as-preferred-source-button-for-google' ),
			),
		);
	}

	/**
	 * The (filterable) SDK source URL.
	 *
	 * @return string
	 */
	private function sdk_src() {
		/**
		 * Filter the SDK URL. Change at your own risk.
		 *
		 * @param string $url SDK URL.
		 */
		return apply_filters( 'add_as_preferred_source_sdk_src', self::SDK_URL );
	}

	/**
	 * Whether the banner should render for the current request.
	 *
	 * @return bool
	 */
	public function banner_expected() {
		if ( ! $this->settings->get( 'banner_enabled', true ) ) {
			return false;
		}

		if ( is_admin() || is_feed() || is_embed() || is_404() ) {
			return false;
		}

		if ( is_front_page() ) {
			return (bool) $this->settings->get( 'show_front_page', true );
		}

		if ( is_singular() ) {
			$post_types = (array) $this->settings->get( 'post_types', array( 'post' ) );
			if ( ! in_array( get_post_type(), $post_types, true ) ) {
				return false;
			}
			$post_id  = get_queried_object_id();
			$excluded = array_map( 'absint', (array) $this->settings->get( 'excluded_ids', array() ) );
			if ( in_array( $post_id, $excluded, true ) ) {
				return false;
			}
			if ( get_post_meta( $post_id, '_opsrc_hide', true ) ) {
				return false;
			}
			if ( $this->settings->get( 'smart_placement', false ) ) {
				// Smart mode: the banner is one candidate among five and
				// only shows on pageviews where the engine picked it.
				return 'banner' === Smart_Placement::choose( $post_id );
			}
			return true;
		}

		return false;
	}

	/**
	 * Whether the SDK need is determinable before render (settings + query).
	 *
	 * @return bool
	 */
	private function head_need_known() {
		if ( $this->settings->get( 'auto_footer', false ) && $this->footer_button_allowed() ) {
			return true;
		}

		if ( is_singular() && ( $this->settings->get( 'smart_placement', false ) || $this->settings->get( 'auto_after_h2', false ) || $this->settings->get( 'auto_end_content', true ) ) ) {
			$post_types = (array) $this->settings->get( 'post_types', array( 'post' ) );
			if ( in_array( get_post_type(), $post_types, true )
				&& ! get_post_meta( get_queried_object_id(), '_opsrc_hide', true )
				&& ! in_array( get_queried_object_id(), array_map( 'absint', (array) $this->settings->get( 'excluded_ids', array() ) ), true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Footer: banner and footer button output, plus late enqueue flush for
	 * block/shortcode/widget renders that happened after wp_enqueue_scripts.
	 *
	 * @return void
	 */
	public function footer_flush() {
		if ( $this->banner_expected() ) {
			echo $this->renderer->render_banner(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes at build time.
		}

		if ( $this->settings->get( 'auto_footer', false ) && $this->footer_button_allowed() ) {
			echo '<div class="opsrc-footer-slot">' . $this->renderer->render_button( array( 'placement' => 'footer' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes at build time.
		}

		if ( self::$needed && ! self::$enqueued ) {
			self::enqueue_now();
		}
	}

	/**
	 * Whether the footer button may render on this view.
	 *
	 * @return bool
	 */
	private function footer_button_allowed() {
		if ( is_admin() || is_feed() || is_embed() || is_404() ) {
			return false;
		}
		if ( is_singular() ) {
			$post_id = get_queried_object_id();
			if ( get_post_meta( $post_id, '_opsrc_hide', true ) ) {
				return false;
			}
			if ( in_array( $post_id, array_map( 'absint', (array) $this->settings->get( 'excluded_ids', array() ) ), true ) ) {
				return false;
			}
			$post_types = (array) $this->settings->get( 'post_types', array( 'post' ) );
			return in_array( get_post_type(), $post_types, true );
		}
		if ( is_front_page() ) {
			return (bool) $this->settings->get( 'show_front_page', true );
		}
		return false;
	}
}
