<?php
/**
 * Activation redirect and three-step setup wizard.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Admin;

use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Onboarding: redirect after activation, plus the wizard screens.
 */
final class Onboarding {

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
		add_action( 'admin_init', array( $this, 'maybe_redirect' ) );
		add_action( 'admin_init', array( $this, 'handle_wizard_post' ) );
	}

	/**
	 * One-off redirect to the wizard after single activation.
	 *
	 * @return void
	 */
	public function maybe_redirect() {
		if ( ! get_transient( 'opsrc_activation_redirect' ) ) {
			return;
		}

		delete_transient( 'opsrc_activation_redirect' );

		if ( ! current_user_can( 'manage_options' ) || is_network_admin() || wp_doing_ajax() ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=opsrc-wizard' ) );
		exit;
	}

	/**
	 * Handle wizard step submissions.
	 *
	 * @return void
	 */
	public function handle_wizard_post() {
		if ( ! isset( $_POST['opsrc_wizard_step'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'opace-preferred-source-button-for-google' ) );
		}

		check_admin_referer( 'opsrc_wizard' );

		$step     = absint( wp_unslash( $_POST['opsrc_wizard_step'] ) );
		$defaults = Settings::defaults();
		$update   = array();

		if ( 2 === $step ) {
			foreach ( array( 'style', 'theme', 'button_label' ) as $key ) {
				if ( isset( $_POST[ 'opsrc_' . $key ] ) ) {
					$update[ $key ] = $this->settings->sanitize_field( $key, sanitize_text_field( wp_unslash( $_POST[ 'opsrc_' . $key ] ) ), $defaults );
				}
			}
		}

		if ( 3 === $step ) {
			$update['banner_enabled']   = ! empty( $_POST['opsrc_banner_enabled'] );
			$update['auto_end_content'] = ! empty( $_POST['opsrc_auto_end_content'] );
			$update['auto_after_h2']    = ! empty( $_POST['opsrc_auto_after_h2'] );
			if ( isset( $_POST['opsrc_consent_mode'] ) ) {
				$update['consent_mode'] = $this->settings->sanitize_field( 'consent_mode', sanitize_text_field( wp_unslash( $_POST['opsrc_consent_mode'] ) ), $defaults );
			}
			$update['wizard_done'] = true;
		}

		if ( ! empty( $update ) ) {
			$this->settings->update( $update );
		}

		$next = ( 3 === $step ) ? 'done' : (string) ( $step + 1 );
		wp_safe_redirect( admin_url( 'admin.php?page=opsrc-wizard&step=' . rawurlencode( $next ) ) );
		exit;
	}

	/**
	 * Wizard screen (menu callback).
	 *
	 * @return void
	 */
	public static function render_wizard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'opace-preferred-source-button-for-google' ) );
		}

		$settings = new Settings();
		$values   = $settings->all();
		$step     = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '1'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only step state.
		if ( ! in_array( $step, array( '1', '2', '3', 'done' ), true ) ) {
			$step = '1';
		}
		?>
		<div class="wrap opsrc-wrap opsrc-wizard">
			<h1><?php echo esc_html( Admin::branding()['page_title'] ); ?></h1>

			<div class="opsrc-card opsrc-card--gradient-top">
				<?php if ( '1' === $step ) : ?>
					<h2><?php esc_html_e( 'Step 1 of 3 — Eligibility', 'opace-preferred-source-button-for-google' ); ?></h2>
					<p><?php esc_html_e( "Preferred Sources lets readers tell Google to show more of your site in Top Stories, Discover and AI Overviews. Let's get your button live.", 'opace-preferred-source-button-for-google' ); ?></p>
					<?php if ( is_multisite() ) : ?>
						<p class="description"><?php esc_html_e( "On subdirectory multisite networks, only the main site's domain is eligible.", 'opace-preferred-source-button-for-google' ); ?></p>
					<?php endif; ?>
					<?php Settings_Page::render_eligibility_panel(); ?>
					<form method="post">
						<?php wp_nonce_field( 'opsrc_wizard' ); ?>
						<input type="hidden" name="opsrc_wizard_step" value="1">
						<p>
							<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Continue', 'opace-preferred-source-button-for-google' ); ?></button>
							<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=opsrc-wizard&step=1' ), 'opsrc_wizard' ) ); ?>"><?php esc_html_e( 'Re-check', 'opace-preferred-source-button-for-google' ); ?></a>
						</p>
					</form>

				<?php elseif ( '2' === $step ) : ?>
					<h2><?php esc_html_e( 'Step 2 of 3 — Choose your button', 'opace-preferred-source-button-for-google' ); ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'opsrc_wizard' ); ?>
						<input type="hidden" name="opsrc_wizard_step" value="2">
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Button style', 'opace-preferred-source-button-for-google' ); ?></th>
								<td>
									<p><label><input type="radio" name="opsrc_style" value="google-colours" <?php checked( $values['style'], 'google-colours' ); ?>> <?php esc_html_e( 'Google colours preset (recommended)', 'opace-preferred-source-button-for-google' ); ?></label></p>
									<p><label><input type="radio" name="opsrc_style" value="neutral" <?php checked( $values['style'], 'neutral' ); ?>> <?php esc_html_e( 'Neutral preset', 'opace-preferred-source-button-for-google' ); ?></label></p>
									<p><label><input type="radio" name="opsrc_style" value="google-native" <?php checked( $values['style'], 'google-native' ); ?>> <?php esc_html_e( "Google's own button (rendered by Google)", 'opace-preferred-source-button-for-google' ); ?></label></p>
									<p class="description"><?php esc_html_e( "Clicks open Google's popup. If Google's script can't load, the reader gets a direct link instead.", 'opace-preferred-source-button-for-google' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="opsrc-wizard-theme"><?php esc_html_e( 'Theme', 'opace-preferred-source-button-for-google' ); ?></label></th>
								<td>
									<select id="opsrc-wizard-theme" name="opsrc_theme">
										<option value="auto" <?php selected( $values['theme'], 'auto' ); ?>><?php esc_html_e( 'Auto', 'opace-preferred-source-button-for-google' ); ?></option>
										<option value="light" <?php selected( $values['theme'], 'light' ); ?>><?php esc_html_e( 'Light', 'opace-preferred-source-button-for-google' ); ?></option>
										<option value="dark" <?php selected( $values['theme'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'opace-preferred-source-button-for-google' ); ?></option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="opsrc-wizard-label"><?php esc_html_e( 'Button label', 'opace-preferred-source-button-for-google' ); ?></label></th>
								<td><input type="text" id="opsrc-wizard-label" class="regular-text" name="opsrc_button_label" value="<?php echo esc_attr( $values['button_label'] ); ?>" maxlength="40"></td>
							</tr>
						</table>
						<p><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Continue', 'opace-preferred-source-button-for-google' ); ?></button></p>
					</form>

				<?php elseif ( '3' === $step ) : ?>
					<h2><?php esc_html_e( 'Step 3 of 3 — Placement & go live', 'opace-preferred-source-button-for-google' ); ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'opsrc_wizard' ); ?>
						<input type="hidden" name="opsrc_wizard_step" value="3">
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Placements', 'opace-preferred-source-button-for-google' ); ?></th>
								<td>
									<p><label><input type="checkbox" name="opsrc_banner_enabled" value="1" <?php checked( ! empty( $values['banner_enabled'] ) ); ?>> <?php esc_html_e( 'Enable floating banner', 'opace-preferred-source-button-for-google' ); ?></label></p>
									<p><label><input type="checkbox" name="opsrc_auto_end_content" value="1" <?php checked( ! empty( $values['auto_end_content'] ) ); ?>> <?php esc_html_e( 'Insert button at the end of content', 'opace-preferred-source-button-for-google' ); ?></label></p>
									<p><label><input type="checkbox" name="opsrc_auto_after_h2" value="1" <?php checked( ! empty( $values['auto_after_h2'] ) ); ?>> <?php esc_html_e( 'Insert button after the first H2', 'opace-preferred-source-button-for-google' ); ?></label></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Consent', 'opace-preferred-source-button-for-google' ); ?></th>
								<td>
									<p><label><input type="radio" name="opsrc_consent_mode" value="off" <?php checked( $values['consent_mode'], 'off' ); ?>> <?php esc_html_e( "Load Google's script normally", 'opace-preferred-source-button-for-google' ); ?></label></p>
									<p><label><input type="radio" name="opsrc_consent_mode" value="two_click" <?php checked( $values['consent_mode'], 'two_click' ); ?>> <?php esc_html_e( 'GDPR two-click: ask before contacting Google', 'opace-preferred-source-button-for-google' ); ?></label></p>
									<p class="description"><?php esc_html_e( 'Two-click mode makes no request to Google until the reader agrees; decliners get the direct link instead.', 'opace-preferred-source-button-for-google' ); ?></p>
								</td>
							</tr>
						</table>
						<p><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Finish', 'opace-preferred-source-button-for-google' ); ?></button></p>
					</form>

				<?php else : ?>
					<h2><?php esc_html_e( 'All done. Your button is live. Analytics will start collecting as soon as readers see it.', 'opace-preferred-source-button-for-google' ); ?></h2>
					<p>
						<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=opsrc-analytics' ) ); ?>"><?php esc_html_e( 'View analytics', 'opace-preferred-source-button-for-google' ); ?></a>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=opsrc-settings' ) ); ?>"><?php esc_html_e( 'Adjust settings', 'opace-preferred-source-button-for-google' ); ?></a>
					</p>
				<?php endif; ?>
			</div>

			<?php Admin::render_footer_block(); ?>
		</div>
		<?php
	}
}
