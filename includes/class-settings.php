<?php
/**
 * Settings model: defaults, retrieval, sanitisation.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup;

defined( 'ABSPATH' ) || exit;

/**
 * Settings model. Single option `opsrc_settings`, flat keys.
 */
final class Settings {

	/**
	 * Option name.
	 *
	 * @var string
	 */
	const OPTION = 'opsrc_settings';

	/**
	 * Boolean setting keys, grouped by the settings tab that submits them.
	 * Used so unchecked checkboxes on a submitted tab become false while
	 * other tabs' values are preserved.
	 *
	 * @var array
	 */
	const TAB_BOOLEANS = array(
		'placement' => array( 'smart_placement', 'auto_after_h2', 'auto_end_content', 'auto_footer', 'banner_enabled', 'show_front_page' ),
		'design'    => array( 'gradient_border' ),
		'triggers'  => array( 'banner_exit_intent', 'banner_returning_only', 'banner_mobile', 'banner_desktop' ),
		'analytics' => array( 'analytics_enabled', 'ga4_events' ),
		'advanced'  => array( 'delete_on_uninstall' ),
	);

	/**
	 * Hard-coded defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'smart_placement'       => false,
			'auto_after_h2'         => false,
			'auto_end_content'      => true,
			'auto_footer'           => false,
			'banner_enabled'        => true,
			'banner_position'       => 'bottom',
			'post_types'            => array( 'post' ),
			'show_front_page'       => true,
			'excluded_ids'          => array(),
			'style'                 => 'google-colours',
			'button_label'          => __( 'Prefer us on Google', 'add-as-preferred-source-button-for-google' ),
			'theme'                 => 'auto',
			'gradient_border'       => false,
			'banner_heading'        => __( 'Enjoying our content?', 'add-as-preferred-source-button-for-google' ),
			'banner_message'        => __( 'Add us as a preferred source and Google will show you more of our stories.', 'add-as-preferred-source-button-for-google' ),
			'banner_cta'            => __( 'Prefer us on Google', 'add-as-preferred-source-button-for-google' ),
			'banner_trigger'        => 'scroll',
			'banner_scroll_percent' => 50,
			'banner_delay_seconds'  => 10,
			'banner_exit_intent'    => false,
			'banner_returning_only' => false,
			'suppress_days'         => 30,
			'banner_mobile'         => true,
			'banner_desktop'        => true,
			'analytics_enabled'     => true,
			'ga4_events'            => false,
			'consent_mode'          => 'off',
			'lang'                  => '',
			'lang_custom'           => '',
			'delete_on_uninstall'   => true,
			'wizard_done'           => false,
			'eligibility'           => array(),
		);
	}

	/**
	 * Allowed enum values per key.
	 *
	 * @return array
	 */
	public static function enums() {
		return array(
			'banner_position' => array( 'top', 'bottom' ),
			'style'           => array( 'google-native', 'google-colours', 'neutral' ),
			'theme'           => array( 'light', 'dark', 'auto' ),
			'banner_trigger'  => array( 'immediate', 'scroll', 'time' ),
			'consent_mode'    => array( 'off', 'two_click' ),
		);
	}

	/**
	 * Language codes offered in the Advanced tab dropdown.
	 *
	 * @return array
	 */
	public static function language_codes() {
		return array( 'en', 'en-GB', 'de', 'fr', 'es', 'it', 'nl', 'pt', 'pt-BR', 'pl', 'sv', 'da', 'no', 'fi', 'cs', 'tr', 'ja', 'ko', 'hi', 'ar' );
	}

	/**
	 * Full, merged settings array.
	 *
	 * On multisite the per-site option is merged over the network defaults,
	 * both over the hard-coded defaults. When the network locks settings the
	 * per-site option is ignored.
	 *
	 * @return array
	 */
	public function all() {
		$defaults = self::defaults();
		$site     = get_option( self::OPTION, array() );
		$site     = is_array( $site ) ? $site : array();

		if ( is_multisite() ) {
			$network = get_site_option( 'opsrc_network_defaults', array() );
			$network = is_array( $network ) ? $network : array();
			$locked  = ! empty( $network['lock_settings'] );
			unset( $network['lock_settings'] );

			$merged = wp_parse_args( $network, $defaults );
			if ( ! $locked ) {
				$merged = wp_parse_args( $site, $merged );
			} else {
				// Keep non-display bookkeeping keys from the site option.
				foreach ( array( 'wizard_done', 'eligibility' ) as $keep ) {
					if ( isset( $site[ $keep ] ) ) {
						$merged[ $keep ] = $site[ $keep ];
					}
				}
			}
		} else {
			$merged = wp_parse_args( $site, $defaults );
		}

		/**
		 * Filter the final merged settings array.
		 *
		 * @param array $merged Settings.
		 */
		return apply_filters( 'add_as_preferred_source_settings', $merged );
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Fallback when the key is unknown.
	 * @return mixed
	 */
	public function get( $key, $fallback = null ) {
		$all = $this->all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Whether the network has locked per-site settings.
	 *
	 * @return bool
	 */
	public function is_network_locked() {
		if ( ! is_multisite() ) {
			return false;
		}
		$network = get_site_option( 'opsrc_network_defaults', array() );
		return is_array( $network ) && ! empty( $network['lock_settings'] );
	}

	/**
	 * Persist a partial update (already-sanitised values).
	 *
	 * @param array $values Key => value pairs.
	 * @return void
	 */
	public function update( array $values ) {
		$current = get_option( self::OPTION, array() );
		$current = is_array( $current ) ? $current : array();
		update_option( self::OPTION, array_merge( $current, $values ) );
	}

	/**
	 * Sanitise raw settings input. Registered as the Settings API
	 * sanitize_callback for option `opsrc_settings`.
	 *
	 * Merges the submitted values over the stored option so a single-tab
	 * form post never wipes the other tabs. The hidden `_tab` marker tells
	 * us which tab submitted, so that tab's absent checkboxes become false.
	 *
	 * @param array $raw Raw input.
	 * @return array
	 */
	public function sanitize( $raw ) {
		$raw      = is_array( $raw ) ? $raw : array();
		$stored   = get_option( self::OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$defaults = self::defaults();
		$clean    = wp_parse_args( $stored, array() );

		$tab = isset( $raw['_tab'] ) ? sanitize_key( $raw['_tab'] ) : '';
		if ( $tab && isset( self::TAB_BOOLEANS[ $tab ] ) ) {
			foreach ( self::TAB_BOOLEANS[ $tab ] as $bool_key ) {
				$clean[ $bool_key ] = ! empty( $raw[ $bool_key ] );
			}
		}
		unset( $raw['_tab'] );

		foreach ( $raw as $key => $value ) {
			if ( ! array_key_exists( $key, $defaults ) ) {
				continue;
			}
			$clean[ $key ] = $this->sanitize_field( $key, $value, $defaults );
		}

		return $clean;
	}

	/**
	 * Sanitise one field against its whitelist.
	 *
	 * @param string $key      Field key.
	 * @param mixed  $value    Raw value.
	 * @param array  $defaults Defaults table.
	 * @return mixed
	 */
	public function sanitize_field( $key, $value, array $defaults ) {
		$enums = self::enums();

		if ( isset( $enums[ $key ] ) ) {
			return in_array( $value, $enums[ $key ], true ) ? $value : $defaults[ $key ];
		}

		switch ( $key ) {
			case 'smart_placement':
			case 'auto_after_h2':
			case 'auto_end_content':
			case 'auto_footer':
			case 'banner_enabled':
			case 'show_front_page':
			case 'gradient_border':
			case 'banner_exit_intent':
			case 'banner_returning_only':
			case 'banner_mobile':
			case 'banner_desktop':
			case 'analytics_enabled':
			case 'ga4_events':
			case 'delete_on_uninstall':
			case 'wizard_done':
				return (bool) $value;

			case 'banner_scroll_percent':
				return min( 100, max( 10, absint( $value ) ) );

			case 'banner_delay_seconds':
				return min( 120, max( 1, absint( $value ) ) );

			case 'suppress_days':
				return min( 365, max( 1, absint( $value ) ) );

			case 'post_types':
				$value  = is_array( $value ) ? $value : array();
				$public = get_post_types( array( 'public' => true ) );
				unset( $public['attachment'] );
				return array_values( array_intersect( array_map( 'sanitize_key', $value ), array_keys( $public ) ) );

			case 'excluded_ids':
				if ( is_string( $value ) ) {
					$value = explode( ',', $value );
				}
				$value = is_array( $value ) ? $value : array();
				$ids   = array_filter( array_map( 'absint', $value ) );
				return array_values( array_unique( $ids ) );

			case 'banner_message':
				return wp_kses(
					(string) $value,
					array(
						'strong' => array(),
						'em'     => array(),
					)
				);

			case 'lang':
				$value = sanitize_text_field( (string) $value );
				return ( '' === $value || in_array( $value, self::language_codes(), true ) ) ? $value : '';

			case 'lang_custom':
				$value = sanitize_text_field( (string) $value );
				return preg_match( '/^[a-z]{2}(-[A-Za-z]{2,4})?$/', $value ) ? $value : '';

			case 'button_label':
				$value = sanitize_text_field( (string) $value );
				if ( function_exists( 'mb_substr' ) ) {
					return mb_substr( $value, 0, 40 );
				}
				return substr( $value, 0, 40 );

			case 'eligibility':
				return is_array( $value ) ? array_map( 'sanitize_text_field', $value ) : array();

			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * The effective SDK language: custom code overrides the dropdown.
	 *
	 * @return string Empty string means browser default.
	 */
	public function effective_lang() {
		$custom = $this->get( 'lang_custom', '' );
		return '' !== $custom ? $custom : (string) $this->get( 'lang', '' );
	}
}
