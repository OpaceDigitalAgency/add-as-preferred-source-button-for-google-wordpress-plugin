<?php
/**
 * Main plugin singleton wiring every component together.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap singleton.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings model.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Get (and build on first call) the singleton.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Wire up all components.
	 */
	private function __construct() {
		$this->settings = new Settings();

		add_action( 'init', array( $this, 'load_textdomain' ) );

		if ( is_admin() ) {
			new Admin\Admin( $this->settings );
			new Admin\Settings_Page( $this->settings );
			new Admin\Analytics_Page( $this->settings );
			new Admin\Onboarding( $this->settings );
			new Admin\Meta_Box();
		}

		$renderer = new Frontend\Renderer( $this->settings );

		new Frontend\Frontend( $this->settings, $renderer );
		new Frontend\Auto_Placement( $this->settings, $renderer );
		new Frontend\Shortcode( $this->settings, $renderer );
		new Frontend\Block( $this->settings, $renderer );

		new Analytics\Analytics( $this->settings );
		new Analytics\Rest_Controller( $this->settings );

		add_action( 'init', array( $this, 'register_post_meta' ) );
		add_action( 'widgets_init', array( $this, 'register_widget' ) );
		add_action( 'wp_initialize_site', array( Activator::class, 'initialize_new_site' ), 100 );
	}

	/**
	 * Load bundled translations from /languages. WordPress.org language packs,
	 * when present, take precedence automatically.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'opace-preferred-source-button-for-google',
			false,
			dirname( plugin_basename( OPSRC_PLUGIN_FILE ) ) . '/languages'
		);
	}

	/**
	 * Register the per-post hide meta.
	 *
	 * @return void
	 */
	public function register_post_meta() {
		register_post_meta(
			'',
			'_opsrc_hide',
			array(
				'type'          => 'boolean',
				'single'        => true,
				'default'       => false,
				'show_in_rest'  => true,
				'auth_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Register the classic widget.
	 *
	 * @return void
	 */
	public function register_widget() {
		register_widget( Frontend\Widget::class );
	}

	/**
	 * Expose the settings model.
	 *
	 * @return Settings
	 */
	public function settings() {
		return $this->settings;
	}
}
