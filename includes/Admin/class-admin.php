<?php
/**
 * Admin menus, asset enqueues, notices and shared admin chrome.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Admin;

use Opace\PreferredSourcePopup\Eligibility;
use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Admin wiring: menu registration, enqueues, notices, action links,
 * white-label branding and the network defaults screen.
 */
final class Admin {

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

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'network_admin_menu', array( $this, 'register_network_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
		add_action( 'network_admin_notices', array( $this, 'notices' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( OPSRC_PLUGIN_FILE ), array( $this, 'action_links' ) );
		add_action( 'network_admin_edit_opsrc_network', array( $this, 'save_network_settings' ) );
	}

	/**
	 * White-label branding array, filterable by agencies.
	 *
	 * @return array
	 */
	public static function branding() {
		return apply_filters(
			'opsrc_white_label',
			array(
				'menu_label'   => __( 'Preferred Source', 'opace-preferred-source-button-for-google' ),
				'page_title'   => __( 'Opace Preferred Source Button & Analytics for Google', 'opace-preferred-source-button-for-google' ),
				'hide_credits' => false,
				'support_url'  => 'https://opace.agency/add-as-preferred-source-button-for-google/',
			)
		);
	}

	/**
	 * Admin menu icon: neutral bookmark-star mark, not Google's logo.
	 *
	 * @return string
	 */
	private function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#ffffff" d="M5 2h10a1 1 0 0 1 1 1v15l-6-4-6 4V3a1 1 0 0 1 1-1zm5 3.2 1.1 2.3 2.5.4-1.8 1.8.4 2.5-2.2-1.2-2.2 1.2.4-2.5-1.8-1.8 2.5-.4L10 5.2z"/></svg>';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Encodes a fixed, readable local SVG for the WordPress menu icon; no executable payload is decoded.
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Register the top-level menu and submenus.
	 *
	 * @return void
	 */
	public function register_menu() {
		$branding = self::branding();

		add_menu_page(
			$branding['page_title'],
			$branding['menu_label'],
			'manage_options',
			'opsrc-settings',
			array( Settings_Page::class, 'render' ),
			$this->menu_icon(),
			31
		);

		add_submenu_page(
			'opsrc-settings',
			__( 'Settings', 'opace-preferred-source-button-for-google' ),
			__( 'Settings', 'opace-preferred-source-button-for-google' ),
			'manage_options',
			'opsrc-settings',
			array( Settings_Page::class, 'render' )
		);

		add_submenu_page(
			'opsrc-settings',
			__( 'Analytics', 'opace-preferred-source-button-for-google' ),
			__( 'Analytics', 'opace-preferred-source-button-for-google' ),
			'manage_options',
			'opsrc-analytics',
			array( Analytics_Page::class, 'render' )
		);

		add_submenu_page(
			'opsrc-settings',
			__( 'Help & shortcodes', 'opace-preferred-source-button-for-google' ),
			__( 'Help & shortcodes', 'opace-preferred-source-button-for-google' ),
			'manage_options',
			'opsrc-help',
			array( Help_Page::class, 'render' )
		);

		add_submenu_page(
			'opsrc-settings',
			__( 'Setup wizard', 'opace-preferred-source-button-for-google' ),
			__( 'Setup wizard', 'opace-preferred-source-button-for-google' ),
			'manage_options',
			'opsrc-wizard',
			array( Onboarding::class, 'render_wizard' )
		);
	}

	/**
	 * Network defaults page.
	 *
	 * @return void
	 */
	public function register_network_menu() {
		add_menu_page(
			__( 'Preferred Source — Network defaults', 'opace-preferred-source-button-for-google' ),
			self::branding()['menu_label'],
			'manage_network_options',
			'opsrc-network',
			array( $this, 'render_network_page' ),
			$this->menu_icon(),
			31
		);
	}

	/**
	 * Enqueue admin assets only on our own screens.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		$own = array(
			'toplevel_page_opsrc-settings',
			'preferred-source_page_opsrc-analytics',
			'preferred-source_page_opsrc-wizard',
			'toplevel_page_opsrc-network',
		);

		$is_own = in_array( $hook_suffix, $own, true )
			|| ( false !== strpos( $hook_suffix, 'opsrc-settings' ) )
			|| ( false !== strpos( $hook_suffix, 'opsrc-analytics' ) )
			|| ( false !== strpos( $hook_suffix, 'opsrc-wizard' ) )
			|| ( false !== strpos( $hook_suffix, 'opsrc-help' ) )
			|| ( false !== strpos( $hook_suffix, 'opsrc-network' ) );

		if ( ! $is_own ) {
			return;
		}

		wp_enqueue_style( 'opsrc-admin', OPSRC_PLUGIN_URL . 'assets/css/opsrc-admin.css', array(), OPSRC_VERSION );
		wp_enqueue_script( 'opsrc-admin', OPSRC_PLUGIN_URL . 'assets/js/opsrc-admin.js', array(), OPSRC_VERSION, true );

		wp_add_inline_script(
			'opsrc-admin',
			'window.opsrcAdmin = ' . wp_json_encode(
				array(
					'restUrl' => esc_url_raw( rest_url( 'opsrc/v1' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'i18n'    => array(
						'impressions'   => __( 'Impressions', 'opace-preferred-source-button-for-google' ),
						'clicks'        => __( 'Button clicks', 'opace-preferred-source-button-for-google' ),
						'ctr'           => __( 'Click-through rate', 'opace-preferred-source-button-for-google' ),
						'empty'         => __( 'No data yet. Stats appear once your button is live and visitors see it.', 'opace-preferred-source-button-for-google' ),
						'loadError'     => __( 'Could not load stats. Refresh to try again.', 'opace-preferred-source-button-for-google' ),
						'winnerPrefix'  => __( 'Current winner:', 'opace-preferred-source-button-for-google' ),
						'winnerPending' => __( 'No winner yet — the engine is still gathering around 200 impressions per placement.', 'opace-preferred-source-button-for-google' ),
						'placements'    => array(
							'banner'        => __( 'Floating banner', 'opace-preferred-source-button-for-google' ),
							'inline_h2'     => __( 'After first H2', 'opace-preferred-source-button-for-google' ),
							'inline_mid'    => __( 'Mid-content', 'opace-preferred-source-button-for-google' ),
							'inline_banger' => __( 'After longest early paragraph', 'opace-preferred-source-button-for-google' ),
							'inline_end'    => __( 'End of content', 'opace-preferred-source-button-for-google' ),
							'footer'        => __( 'Footer', 'opace-preferred-source-button-for-google' ),
							'block'         => __( 'Block', 'opace-preferred-source-button-for-google' ),
							'shortcode'     => __( 'Shortcode', 'opace-preferred-source-button-for-google' ),
							'widget'        => __( 'Widget', 'opace-preferred-source-button-for-google' ),
						),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Onboarding and eligibility notices.
	 *
	 * @return void
	 */
	public function notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$id     = $screen ? $screen->id : '';

		$on_own_screen  = ( false !== strpos( $id, 'opsrc-' ) );
		$on_core_screen = in_array( $id, array( 'dashboard', 'plugins', 'plugins-network' ), true );

		// N1 — activation notice until the wizard completes or is skipped. Never on the wizard itself.
		$on_wizard = ( false !== strpos( $id, 'opsrc-wizard' ) );
		if ( ( $on_core_screen || ( $on_own_screen && ! $on_wizard ) )
			&& ! $this->settings->get( 'wizard_done', false )
			&& ! get_user_meta( get_current_user_id(), 'opsrc_notice_dismissed_activation', true ) ) {
			$wizard_url = admin_url( 'admin.php?page=opsrc-wizard' );
			echo '<div class="notice notice-info is-dismissible opsrc-notice" data-opsrc-notice="activation"><p>'
				. esc_html__( 'Opace Preferred Source Button & Analytics for Google is active. Run the 2-minute setup wizard to check your eligibility and place your first button.', 'opace-preferred-source-button-for-google' )
				. '</p><p><a class="button button-primary" href="' . esc_url( $wizard_url ) . '">' . esc_html__( 'Start setup', 'opace-preferred-source-button-for-google' ) . '</a> '
				. '<button type="button" class="button opsrc-notice-skip" data-opsrc-dismiss="activation">' . esc_html__( 'Skip for now', 'opace-preferred-source-button-for-google' ) . '</button></p></div>';
		}

		// N2/N3 — eligibility warnings, on the plugin's own screens only.
		if ( $on_own_screen && ! get_user_meta( get_current_user_id(), 'opsrc_notice_dismissed_eligibility', true ) ) {
			$analysis = Eligibility::analyse( home_url() );

			if ( 'warn_subdirectory' === $analysis['status'] ) {
				echo '<div class="notice notice-warning is-dismissible opsrc-notice" data-opsrc-notice="eligibility"><p>'
					. sprintf(
						/* translators: %s: site address */
						esc_html__( 'Your WordPress address includes a subdirectory (%s). Google\'s Preferred Sources works for domains and subdomains only, so this site cannot be added as a preferred source at this address. Consider a subdomain instead.', 'opace-preferred-source-button-for-google' ),
						esc_html( home_url() )
					)
					. '</p></div>';
			} elseif ( 'warn_local' === $analysis['status'] ) {
				echo '<div class="notice notice-warning is-dismissible opsrc-notice" data-opsrc-notice="eligibility"><p>'
					. sprintf(
						/* translators: %s: site address */
						esc_html__( 'This looks like a local or staging environment (%s). Google will not recognise it as a source. The plugin will work, but test eligibility on your live domain.', 'opace-preferred-source-button-for-google' ),
						esc_html( home_url() )
					)
					. '</p></div>';
			}
		}
	}

	/**
	 * Plugins-list action links.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$extra = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=opsrc-settings' ) ) . '">' . esc_html__( 'Settings', 'opace-preferred-source-button-for-google' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=opsrc-wizard' ) ) . '">' . esc_html__( 'Setup wizard', 'opace-preferred-source-button-for-google' ) . '</a>',
		);
		return array_merge( $extra, $links );
	}

	/**
	 * Shared admin footer block. Removed entirely when white-labelled.
	 *
	 * @return void
	 */
	public static function render_footer_block() {
		$branding = self::branding();
		if ( ! empty( $branding['hide_credits'] ) ) {
			return;
		}
		?>
		<div class="opsrc-admin-footer opsrc-card">
			<p class="opsrc-admin-footer__credit">
				<?php
				printf(
					/* translators: %s: linked agency name */
					esc_html__( 'Built and supported by %s, a UK digital agency.', 'opace-preferred-source-button-for-google' ),
					'<a href="https://opace.agency/" target="_blank" rel="noopener">Opace</a>'
				);
				?>
			</p>
			<h3><?php esc_html_e( 'More free Preferred Sources tools by Opace', 'opace-preferred-source-button-for-google' ); ?></h3>
			<ul>
				<li><a href="https://opace.agency/add-as-preferred-source-button-for-google/button-checker/" target="_blank" rel="noopener"><?php esc_html_e( 'Eligibility checker', 'opace-preferred-source-button-for-google' ); ?></a></li>
				<li><a href="https://opace.agency/add-as-preferred-source-button-for-google/button-generator/" target="_blank" rel="noopener"><?php esc_html_e( 'Button & code generator', 'opace-preferred-source-button-for-google' ); ?></a></li>
				<li><a href="<?php echo esc_url( $branding['support_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Plugin home & documentation', 'opace-preferred-source-button-for-google' ); ?></a></li>
			</ul>
		</div>
		<?php
	}

	/**
	 * Network defaults screen.
	 *
	 * @return void
	 */
	public function render_network_page() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'opace-preferred-source-button-for-google' ) );
		}

		$network = get_site_option( 'opsrc_network_defaults', array() );
		$network = is_array( $network ) ? $network : array();
		$values  = wp_parse_args( $network, Settings::defaults() );
		$updated = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only confirmation flag.
		?>
		<div class="wrap opsrc-wrap">
			<h1><?php esc_html_e( 'Preferred Source — Network defaults', 'opace-preferred-source-button-for-google' ); ?></h1>
			<?php if ( 'true' === $updated ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Network defaults saved.', 'opace-preferred-source-button-for-google' ); ?></p></div>
			<?php endif; ?>
			<div class="opsrc-card">
				<form method="post" action="<?php echo esc_url( network_admin_url( 'edit.php?action=opsrc_network' ) ); ?>">
					<?php wp_nonce_field( 'opsrc_network' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Default style', 'opace-preferred-source-button-for-google' ); ?></th>
							<td>
								<select name="opsrc_network[style]">
									<option value="google-colours" <?php selected( $values['style'], 'google-colours' ); ?>><?php esc_html_e( 'Google colours preset (recommended)', 'opace-preferred-source-button-for-google' ); ?></option>
									<option value="neutral" <?php selected( $values['style'], 'neutral' ); ?>><?php esc_html_e( 'Neutral preset', 'opace-preferred-source-button-for-google' ); ?></option>
									<option value="google-native" <?php selected( $values['style'], 'google-native' ); ?>><?php esc_html_e( "Google's own button (rendered by Google)", 'opace-preferred-source-button-for-google' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Default button label', 'opace-preferred-source-button-for-google' ); ?></th>
							<td><input type="text" class="regular-text" name="opsrc_network[button_label]" value="<?php echo esc_attr( $values['button_label'] ); ?>" maxlength="40"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Default theme', 'opace-preferred-source-button-for-google' ); ?></th>
							<td>
								<select name="opsrc_network[theme]">
									<option value="auto" <?php selected( $values['theme'], 'auto' ); ?>><?php esc_html_e( 'Auto', 'opace-preferred-source-button-for-google' ); ?></option>
									<option value="light" <?php selected( $values['theme'], 'light' ); ?>><?php esc_html_e( 'Light', 'opace-preferred-source-button-for-google' ); ?></option>
									<option value="dark" <?php selected( $values['theme'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'opace-preferred-source-button-for-google' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Floating banner', 'opace-preferred-source-button-for-google' ); ?></th>
							<td>
								<label><input type="checkbox" name="opsrc_network[banner_enabled]" value="1" <?php checked( ! empty( $values['banner_enabled'] ) ); ?>> <?php esc_html_e( 'Enable floating banner by default', 'opace-preferred-source-button-for-google' ); ?></label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Banner trigger', 'opace-preferred-source-button-for-google' ); ?></th>
							<td>
								<select name="opsrc_network[banner_trigger]">
									<option value="immediate" <?php selected( $values['banner_trigger'], 'immediate' ); ?>><?php esc_html_e( 'Immediately', 'opace-preferred-source-button-for-google' ); ?></option>
									<option value="scroll" <?php selected( $values['banner_trigger'], 'scroll' ); ?>><?php esc_html_e( 'At a scroll depth', 'opace-preferred-source-button-for-google' ); ?></option>
									<option value="time" <?php selected( $values['banner_trigger'], 'time' ); ?>><?php esc_html_e( 'After a time delay', 'opace-preferred-source-button-for-google' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Lock settings', 'opace-preferred-source-button-for-google' ); ?></th>
							<td>
								<label><input type="checkbox" name="opsrc_network[lock_settings]" value="1" <?php checked( ! empty( $network['lock_settings'] ) ); ?>> <?php esc_html_e( 'Prevent site administrators changing these settings', 'opace-preferred-source-button-for-google' ); ?></label>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Save network defaults', 'opace-preferred-source-button-for-google' ) ); ?>
				</form>
			</div>
			<?php self::render_footer_block(); ?>
		</div>
		<?php
	}

	/**
	 * Save handler for the network defaults form.
	 *
	 * @return void
	 */
	public function save_network_settings() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'opace-preferred-source-button-for-google' ) );
		}

		check_admin_referer( 'opsrc_network' );

		$raw = isset( $_POST['opsrc_network'] ) ? wp_unslash( (array) $_POST['opsrc_network'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised field-by-field below.

		$defaults = Settings::defaults();
		$clean    = array();

		foreach ( array( 'style', 'button_label', 'theme', 'banner_trigger' ) as $key ) {
			if ( isset( $raw[ $key ] ) ) {
				$clean[ $key ] = $this->settings->sanitize_field( $key, $raw[ $key ], $defaults );
			}
		}
		$clean['banner_enabled'] = ! empty( $raw['banner_enabled'] );
		$clean['lock_settings']  = ! empty( $raw['lock_settings'] );

		update_site_option( 'opsrc_network_defaults', $clean );

		wp_safe_redirect( add_query_arg( array( 'updated' => 'true' ), network_admin_url( 'admin.php?page=opsrc-network' ) ) );
		exit;
	}
}
