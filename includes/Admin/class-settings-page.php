<?php
/**
 * Tabbed settings screen (Settings API).
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Admin;

use Opace\PreferredSourcePopup\Eligibility;
use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Renders and registers the five-tab settings screen.
 */
final class Settings_Page {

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
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register the option with the Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'opsrc_settings_group',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( new Settings(), 'sanitize' ),
			)
		);
	}

	/**
	 * Valid tab slugs.
	 *
	 * @return array
	 */
	private static function tabs() {
		return array(
			'placement' => __( 'Placement', 'add-as-preferred-source-button-for-google' ),
			'design'    => __( 'Design', 'add-as-preferred-source-button-for-google' ),
			'triggers'  => __( 'Triggers', 'add-as-preferred-source-button-for-google' ),
			'analytics' => __( 'Analytics', 'add-as-preferred-source-button-for-google' ),
			'advanced'  => __( 'Advanced', 'add-as-preferred-source-button-for-google' ),
		);
	}

	/**
	 * Render the settings screen (menu callback).
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'add-as-preferred-source-button-for-google' ) );
		}

		$settings = new Settings();
		$values   = $settings->all();
		$locked   = $settings->is_network_locked();
		$branding = Admin::branding();

		$tabs   = self::tabs();
		$active = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'placement'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab state.
		if ( ! isset( $tabs[ $active ] ) ) {
			$active = 'placement';
		}
		?>
		<div class="wrap opsrc-wrap">
			<div class="opsrc-header">
				<h1><?php echo esc_html( $branding['page_title'] ); ?></h1>
			</div>

			<?php if ( $locked ) : ?>
				<div class="notice notice-info"><p><?php esc_html_e( 'These settings are managed by your network administrator.', 'add-as-preferred-source-button-for-google' ); ?></p></div>
			<?php endif; ?>

			<nav class="opsrc-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'add-as-preferred-source-button-for-google' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a class="opsrc-tab <?php echo $slug === $active ? 'opsrc-tab--active' : ''; ?>"
						<?php echo $slug === $active ? 'aria-current="page"' : ''; ?>
						href="<?php echo esc_url( admin_url( 'admin.php?page=opsrc-settings&tab=' . $slug ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="opsrc-form">
				<?php settings_fields( 'opsrc_settings_group' ); ?>
				<input type="hidden" name="<?php echo esc_attr( Settings::OPTION ); ?>[_tab]" value="<?php echo esc_attr( $active ); ?>">
				<fieldset <?php disabled( $locked ); ?> class="opsrc-fieldset">
					<?php
					switch ( $active ) {
						case 'design':
							self::tab_design( $values );
							break;
						case 'triggers':
							self::tab_triggers( $values );
							break;
						case 'analytics':
							self::tab_analytics( $values );
							break;
						case 'advanced':
							self::tab_advanced( $values );
							break;
						default:
							self::tab_placement( $values );
					}
					?>
				</fieldset>
				<?php
				if ( ! $locked ) {
					submit_button( __( 'Save changes', 'add-as-preferred-source-button-for-google' ), 'primary opsrc-save' );
				}
				?>
			</form>

			<?php
			if ( 'analytics' === $active ) {
				Analytics_Page::render_dashboard();
			}
			?>

			<?php Admin::render_footer_block(); ?>
		</div>
		<?php
	}

	/**
	 * Field-name helper.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function name( $key ) {
		return Settings::OPTION . '[' . $key . ']';
	}

	/**
	 * Open a section card.
	 *
	 * @param string $title Section heading.
	 * @param string $desc  Optional muted description under the heading.
	 * @return void
	 */
	private static function section_open( $title, $desc = '' ) {
		?>
		<section class="opsrc-section opsrc-card opsrc-card--gradient-top">
			<h2 class="opsrc-section__title"><?php echo esc_html( $title ); ?></h2>
			<?php if ( '' !== $desc ) : ?>
				<p class="opsrc-section__desc"><?php echo esc_html( $desc ); ?></p>
			<?php endif; ?>
			<div class="opsrc-section__body">
		<?php
	}

	/**
	 * Close a section card.
	 *
	 * @return void
	 */
	private static function section_close() {
		?>
			</div>
		</section>
		<?php
	}

	/**
	 * A toggle-switch row for an on/off feature. CSS-only: the real
	 * checkbox stays in the accessibility tree and posts as before.
	 *
	 * @param string $key     Setting key.
	 * @param string $label   Visible label.
	 * @param bool   $checked Current state.
	 * @param string $desc    Optional description.
	 * @param string $extra   Optional extra class on the input (e.g. preview hook).
	 * @return void
	 */
	private static function toggle( $key, $label, $checked, $desc = '', $extra = '' ) {
		?>
		<div class="opsrc-field opsrc-field--toggle">
			<label class="opsrc-toggle">
				<input type="checkbox" class="opsrc-toggle__input <?php echo esc_attr( $extra ); ?>" name="<?php echo esc_attr( self::name( $key ) ); ?>" value="1" <?php checked( $checked ); ?>>
				<span class="opsrc-toggle__track" aria-hidden="true"></span>
				<span class="opsrc-toggle__label"><?php echo esc_html( $label ); ?></span>
			</label>
			<?php if ( '' !== $desc ) : ?>
				<p class="opsrc-field__desc"><?php echo esc_html( $desc ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * A pill-style radio group. Real radios stay focusable and post as before.
	 *
	 * @param string $key     Setting key.
	 * @param array  $options value => label pairs.
	 * @param string $current Current value.
	 * @param string $legend  Group label for assistive tech.
	 * @param string $extra   Optional extra class on each input.
	 * @return void
	 */
	private static function pills( $key, array $options, $current, $legend, $extra = '' ) {
		?>
		<div class="opsrc-pills" role="radiogroup" aria-label="<?php echo esc_attr( $legend ); ?>">
			<?php foreach ( $options as $value => $label ) : ?>
				<label class="opsrc-pill">
					<input type="radio" class="opsrc-pill__input <?php echo esc_attr( $extra ); ?>" name="<?php echo esc_attr( self::name( $key ) ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?>>
					<span class="opsrc-pill__face"><?php echo esc_html( $label ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Tab 1 — Placement.
	 *
	 * @param array $v Current values.
	 * @return void
	 */
	private static function tab_placement( array $v ) {
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'] );

		self::section_open(
			__( 'Smart placement', 'add-as-preferred-source-button-for-google' ),
			__( 'Let the plugin find your best-converting spot automatically.', 'add-as-preferred-source-button-for-google' )
		);
		self::toggle(
			'smart_placement',
			__( 'Smart (auto-optimise)', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['smart_placement'] ),
			__( 'Shows one placement per pageview, learns from your own click stats, then favours the winner. Manual placement options below are ignored while this is on.', 'add-as-preferred-source-button-for-google' )
		);
		?>
		<details class="opsrc-details">
			<summary><?php esc_html_e( 'How smart placement works', 'add-as-preferred-source-button-for-google' ); ?></summary>
			<p><?php esc_html_e( 'Five candidates are rotated: after the first H2, mid-content (the paragraph closest to the halfway point by word count, skipping quotes, tables, code and images), after your longest early paragraph, at the end of content, and the floating banner. Rotation is even until each candidate has around 200 impressions, then the best click-through rate is served on 9 in 10 pageviews, with 1 in 10 kept for exploration. Performance is measured as clicks per impression from your own aggregated stats; no visitor is tracked. Posts with fewer than six paragraphs fall back to end of content.', 'add-as-preferred-source-button-for-google' ); ?></p>
		</details>
		<?php
		self::section_close();

		self::section_open(
			__( 'Automatic placement', 'add-as-preferred-source-button-for-google' ),
			__( 'Fixed spots where the button is inserted for you.', 'add-as-preferred-source-button-for-google' )
		);
		self::toggle(
			'auto_after_h2',
			__( 'Insert button after the first H2', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['auto_after_h2'] ),
			__( 'Ask for the preference right after your strongest section.', 'add-as-preferred-source-button-for-google' )
		);
		self::toggle(
			'auto_end_content',
			__( 'Insert button at the end of content', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['auto_end_content'] )
		);
		self::toggle(
			'auto_footer',
			__( 'Show button in the site footer', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['auto_footer'] )
		);
		self::section_close();

		self::section_open(
			__( 'Floating banner', 'add-as-preferred-source-button-for-google' ),
			__( 'A dismissible bar with the button, shown per your trigger rules.', 'add-as-preferred-source-button-for-google' )
		);
		self::toggle(
			'banner_enabled',
			__( 'Enable floating banner', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['banner_enabled'] )
		);
		?>
		<div class="opsrc-field">
			<span class="opsrc-field__label"><?php esc_html_e( 'Position', 'add-as-preferred-source-button-for-google' ); ?></span>
			<?php
			self::pills(
				'banner_position',
				array(
					'top'    => __( 'Top', 'add-as-preferred-source-button-for-google' ),
					'bottom' => __( 'Bottom', 'add-as-preferred-source-button-for-google' ),
				),
				$v['banner_position'],
				__( 'Banner position', 'add-as-preferred-source-button-for-google' )
			);
			?>
		</div>
		<?php
		self::section_close();

		self::section_open(
			__( 'Targeting', 'add-as-preferred-source-button-for-google' ),
			__( 'Where auto-placement and the banner are allowed to appear.', 'add-as-preferred-source-button-for-google' )
		);
		?>
		<div class="opsrc-field">
			<span class="opsrc-field__label"><?php esc_html_e( 'Post types', 'add-as-preferred-source-button-for-google' ); ?></span>
			<div class="opsrc-checks">
				<?php foreach ( $post_types as $slug => $object ) : ?>
					<label class="opsrc-check"><input type="checkbox" name="<?php echo esc_attr( self::name( 'post_types' ) ); ?>[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, (array) $v['post_types'], true ) ); ?>> <?php echo esc_html( $object->labels->name ); ?></label>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		self::toggle(
			'show_front_page',
			__( 'Also show the banner on the front page', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['show_front_page'] )
		);
		?>
		<div class="opsrc-field">
			<label class="opsrc-field__label" for="opsrc-excluded-ids"><?php esc_html_e( 'Excluded post/page IDs (comma-separated)', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input type="text" id="opsrc-excluded-ids" class="opsrc-input regular-text" name="<?php echo esc_attr( self::name( 'excluded_ids' ) ); ?>" value="<?php echo esc_attr( implode( ',', (array) $v['excluded_ids'] ) ); ?>">
		</div>
		<p class="opsrc-field__desc">
			<?php
			printf(
				/* translators: %s: link to the Help & shortcodes page */
				esc_html__( 'Prefer manual control? See %s for the shortcode and block reference.', 'add-as-preferred-source-button-for-google' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=opsrc-help' ) ) . '">' . esc_html__( 'Help & shortcodes', 'add-as-preferred-source-button-for-google' ) . '</a>'
			);
			?>
		</p>
		<?php
		self::section_close();
	}

	/**
	 * Tab 2 — Design.
	 *
	 * @param array $v Current values.
	 * @return void
	 */
	private static function tab_design( array $v ) {
		self::section_open(
			__( 'Button', 'add-as-preferred-source-button-for-google' ),
			__( 'Choose how the Add as Preferred Source button looks.', 'add-as-preferred-source-button-for-google' )
		);
		?>
		<div class="opsrc-design-grid">
			<div class="opsrc-design-fields">
				<div class="opsrc-field">
					<span class="opsrc-field__label"><?php esc_html_e( 'Button style', 'add-as-preferred-source-button-for-google' ); ?></span>
					<div class="opsrc-radio-stack">
						<label class="opsrc-check"><input type="radio" name="<?php echo esc_attr( self::name( 'style' ) ); ?>" value="google-native" <?php checked( $v['style'], 'google-native' ); ?> class="opsrc-style-radio"> <?php esc_html_e( "Google's own button (rendered by Google)", 'add-as-preferred-source-button-for-google' ); ?></label>
						<label class="opsrc-check"><input type="radio" name="<?php echo esc_attr( self::name( 'style' ) ); ?>" value="google-colours" <?php checked( $v['style'], 'google-colours' ); ?> class="opsrc-style-radio"> <?php esc_html_e( 'Google colours preset (recommended)', 'add-as-preferred-source-button-for-google' ); ?></label>
						<label class="opsrc-check"><input type="radio" name="<?php echo esc_attr( self::name( 'style' ) ); ?>" value="neutral" <?php checked( $v['style'], 'neutral' ); ?> class="opsrc-style-radio"> <?php esc_html_e( 'Neutral preset', 'add-as-preferred-source-button-for-google' ); ?></label>
					</div>
				</div>
				<div class="opsrc-field">
					<label class="opsrc-field__label" for="opsrc-button-label"><?php esc_html_e( 'Button label', 'add-as-preferred-source-button-for-google' ); ?></label>
					<input type="text" id="opsrc-button-label" class="opsrc-input regular-text opsrc-preview-input" name="<?php echo esc_attr( self::name( 'button_label' ) ); ?>" value="<?php echo esc_attr( $v['button_label'] ); ?>" maxlength="40">
					<p class="opsrc-field__desc"><?php esc_html_e( 'Custom presets only. Maximum 40 characters.', 'add-as-preferred-source-button-for-google' ); ?></p>
				</div>
				<div class="opsrc-field">
					<label class="opsrc-field__label" for="opsrc-theme"><?php esc_html_e( 'Theme', 'add-as-preferred-source-button-for-google' ); ?></label>
					<select id="opsrc-theme" class="opsrc-input" name="<?php echo esc_attr( self::name( 'theme' ) ); ?>">
						<option value="light" <?php selected( $v['theme'], 'light' ); ?>><?php esc_html_e( 'Light', 'add-as-preferred-source-button-for-google' ); ?></option>
						<option value="dark" <?php selected( $v['theme'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'add-as-preferred-source-button-for-google' ); ?></option>
						<option value="auto" <?php selected( $v['theme'], 'auto' ); ?>><?php esc_html_e( 'Auto', 'add-as-preferred-source-button-for-google' ); ?></option>
					</select>
					<p class="opsrc-field__desc"><?php esc_html_e( "'Auto' follows the reader's system setting. Google's native button treats Auto as Light.", 'add-as-preferred-source-button-for-google' ); ?></p>
				</div>
				<?php
				self::toggle(
					'gradient_border',
					__( 'Animated Google-gradient border', 'add-as-preferred-source-button-for-google' ),
					! empty( $v['gradient_border'] ),
					__( 'Google colours preset only.', 'add-as-preferred-source-button-for-google' ),
					'opsrc-preview-input'
				);
				?>
			</div>

			<div class="opsrc-preview-panel" aria-live="polite">
				<h3><?php esc_html_e( 'Live preview', 'add-as-preferred-source-button-for-google' ); ?></h3>
				<div class="opsrc-preview-stage" id="opsrc-preview-stage" data-style="<?php echo esc_attr( $v['style'] ); ?>" data-gradient="<?php echo ! empty( $v['gradient_border'] ) ? '1' : ''; ?>" data-label="<?php echo esc_attr( $v['button_label'] ); ?>"></div>
				<p class="opsrc-field__desc"><?php esc_html_e( "Google's own button is rendered by Google on your live site; the preview shows a placeholder for it.", 'add-as-preferred-source-button-for-google' ); ?></p>
			</div>
		</div>
		<?php
		self::section_close();

		self::section_open(
			__( 'Banner copy', 'add-as-preferred-source-button-for-google' ),
			__( 'The words on the floating banner.', 'add-as-preferred-source-button-for-google' )
		);
		?>
		<div class="opsrc-field">
			<label class="opsrc-field__label" for="opsrc-banner-heading"><?php esc_html_e( 'Banner heading', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input type="text" id="opsrc-banner-heading" class="opsrc-input regular-text" name="<?php echo esc_attr( self::name( 'banner_heading' ) ); ?>" value="<?php echo esc_attr( $v['banner_heading'] ); ?>">
		</div>
		<div class="opsrc-field">
			<label class="opsrc-field__label" for="opsrc-banner-message"><?php esc_html_e( 'Banner message', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input type="text" id="opsrc-banner-message" class="opsrc-input large-text" name="<?php echo esc_attr( self::name( 'banner_message' ) ); ?>" value="<?php echo esc_attr( $v['banner_message'] ); ?>">
		</div>
		<div class="opsrc-field">
			<label class="opsrc-field__label" for="opsrc-banner-cta"><?php esc_html_e( 'Banner call to action', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input type="text" id="opsrc-banner-cta" class="opsrc-input regular-text" name="<?php echo esc_attr( self::name( 'banner_cta' ) ); ?>" value="<?php echo esc_attr( $v['banner_cta'] ); ?>">
		</div>
		<?php
		self::section_close();
	}

	/**
	 * Tab 3 — Triggers.
	 *
	 * @param array $v Current values.
	 * @return void
	 */
	private static function tab_triggers( array $v ) {
		self::section_open(
			__( 'Banner trigger', 'add-as-preferred-source-button-for-google' ),
			__( 'When the floating banner slides in.', 'add-as-preferred-source-button-for-google' )
		);
		?>
		<div class="opsrc-field">
			<?php
			self::pills(
				'banner_trigger',
				array(
					'immediate' => __( 'Immediately', 'add-as-preferred-source-button-for-google' ),
					'scroll'    => __( 'At a scroll depth', 'add-as-preferred-source-button-for-google' ),
					'time'      => __( 'After a time delay', 'add-as-preferred-source-button-for-google' ),
				),
				$v['banner_trigger'],
				__( 'Banner trigger', 'add-as-preferred-source-button-for-google' ),
				'opsrc-trigger-radio'
			);
			?>
		</div>
		<div class="opsrc-field opsrc-row-scroll">
			<label class="opsrc-field__label" for="opsrc-scroll-percent"><?php esc_html_e( 'Scroll depth (%)', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input type="number" id="opsrc-scroll-percent" class="opsrc-input small-text" min="10" max="100" step="5" name="<?php echo esc_attr( self::name( 'banner_scroll_percent' ) ); ?>" value="<?php echo esc_attr( $v['banner_scroll_percent'] ); ?>">
		</div>
		<div class="opsrc-field opsrc-row-time">
			<label class="opsrc-field__label" for="opsrc-delay-seconds"><?php esc_html_e( 'Time delay (seconds)', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input type="number" id="opsrc-delay-seconds" class="opsrc-input small-text" min="1" max="120" name="<?php echo esc_attr( self::name( 'banner_delay_seconds' ) ); ?>" value="<?php echo esc_attr( $v['banner_delay_seconds'] ); ?>">
		</div>
		<?php
		self::section_close();

		self::section_open(
			__( 'Audience & frequency', 'add-as-preferred-source-button-for-google' ),
			__( 'Who sees the banner, and how often it comes back.', 'add-as-preferred-source-button-for-google' )
		);
		self::toggle(
			'banner_exit_intent',
			__( 'Also show on exit intent (desktop only)', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['banner_exit_intent'] )
		);
		self::toggle(
			'banner_returning_only',
			__( 'Only show to returning visitors', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['banner_returning_only'] ),
			__( "The banner stays hidden on a visitor's first ever pageview.", 'add-as-preferred-source-button-for-google' )
		);
		?>
		<div class="opsrc-field">
			<label class="opsrc-field__label" for="opsrc-suppress-days"><?php esc_html_e( 'Hide the banner for this many days after a click or dismissal', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input type="number" id="opsrc-suppress-days" class="opsrc-input small-text" min="1" max="365" name="<?php echo esc_attr( self::name( 'suppress_days' ) ); ?>" value="<?php echo esc_attr( $v['suppress_days'] ); ?>">
		</div>
		<?php
		self::toggle(
			'banner_mobile',
			__( 'Show banner on mobile', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['banner_mobile'] )
		);
		self::toggle(
			'banner_desktop',
			__( 'Show banner on desktop', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['banner_desktop'] )
		);
		self::section_close();
	}

	/**
	 * Tab 4 — Analytics settings (dashboard rendered separately below).
	 *
	 * @param array $v Current values.
	 * @return void
	 */
	private static function tab_analytics( array $v ) {
		self::section_open(
			__( 'Measurement', 'add-as-preferred-source-button-for-google' ),
			__( 'Anonymous, aggregated counts stored in your own database.', 'add-as-preferred-source-button-for-google' )
		);
		self::toggle(
			'analytics_enabled',
			__( 'Record impressions and clicks (anonymous, aggregated)', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['analytics_enabled'] )
		);
		self::toggle(
			'ga4_events',
			__( 'Push a opsrc_preferred_source_click event to dataLayer / gtag', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['ga4_events'] )
		);
		self::section_close();
	}

	/**
	 * Tab 5 — Advanced.
	 *
	 * @param array $v Current values.
	 * @return void
	 */
	private static function tab_advanced( array $v ) {
		$codes = Settings::language_codes();

		self::section_open(
			__( 'Consent', 'add-as-preferred-source-button-for-google' ),
			__( 'Control when the Google script is allowed to load.', 'add-as-preferred-source-button-for-google' )
		);
		?>
		<div class="opsrc-field">
			<?php
			self::pills(
				'consent_mode',
				array(
					'off'       => __( "Load Google's script normally", 'add-as-preferred-source-button-for-google' ),
					'two_click' => __( 'GDPR two-click: ask before contacting Google', 'add-as-preferred-source-button-for-google' ),
				),
				$v['consent_mode'],
				__( 'Consent mode', 'add-as-preferred-source-button-for-google' )
			);
			?>
		</div>
		<?php
		self::section_close();

		self::section_open(
			__( 'Language', 'add-as-preferred-source-button-for-google' ),
			__( "The language of Google's own button and popup, not the plugin.", 'add-as-preferred-source-button-for-google' )
		);
		?>
		<div class="opsrc-field">
			<label class="opsrc-field__label" for="opsrc-lang"><?php esc_html_e( 'Google button language', 'add-as-preferred-source-button-for-google' ); ?></label>
			<select id="opsrc-lang" class="opsrc-input" name="<?php echo esc_attr( self::name( 'lang' ) ); ?>">
				<option value="" <?php selected( $v['lang'], '' ); ?>><?php esc_html_e( 'Browser language (default)', 'add-as-preferred-source-button-for-google' ); ?></option>
				<?php foreach ( $codes as $code ) : ?>
					<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $v['lang'], $code ); ?>><?php echo esc_html( $code ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="opsrc-field">
			<label class="opsrc-field__label" for="opsrc-lang-custom"><?php esc_html_e( 'Custom ISO code', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input type="text" id="opsrc-lang-custom" class="opsrc-input small-text" name="<?php echo esc_attr( self::name( 'lang_custom' ) ); ?>" value="<?php echo esc_attr( $v['lang_custom'] ); ?>">
			<p class="opsrc-field__desc">
				<?php
				printf(
					/* translators: %s: linked CSV of supported language codes */
					esc_html__( 'Overrides the dropdown. See %s.', 'add-as-preferred-source-button-for-google' ),
					'<a href="https://developers.google.com/static/search/docs/appearance/preferred-sources-languages.csv" target="_blank" rel="noopener">' . esc_html__( "Google's supported languages CSV", 'add-as-preferred-source-button-for-google' ) . '</a>'
				);
				?>
			</p>
		</div>
		<?php
		self::section_close();

		self::section_open( __( 'Uninstall', 'add-as-preferred-source-button-for-google' ) );
		self::toggle(
			'delete_on_uninstall',
			__( 'Remove all settings and analytics data when the plugin is deleted', 'add-as-preferred-source-button-for-google' ),
			! empty( $v['delete_on_uninstall'] )
		);
		self::section_close();

		self::section_open( __( 'Eligibility', 'add-as-preferred-source-button-for-google' ) );
		self::render_eligibility_panel();
		self::section_close();
	}

	/**
	 * Eligibility checker panel (shared with wizard step 1).
	 *
	 * @return void
	 */
	public static function render_eligibility_panel() {
		$analysis = Eligibility::analyse( home_url() );
		?>
		<div class="opsrc-eligibility">
			<p>
				<?php esc_html_e( 'Detected address:', 'add-as-preferred-source-button-for-google' ); ?>
				<code><?php echo esc_html( home_url() ); ?></code>
				&nbsp;
				<?php esc_html_e( 'Extracted domain:', 'add-as-preferred-source-button-for-google' ); ?>
				<code><?php echo esc_html( $analysis['domain'] ); ?></code>
			</p>

			<?php if ( 'warn_subdirectory' === $analysis['status'] ) : ?>
				<p class="opsrc-eligibility__status opsrc-eligibility__status--warn">
					<?php
					printf(
						/* translators: %s: site address */
						esc_html__( 'Your WordPress address includes a subdirectory (%s). Google\'s Preferred Sources works for domains and subdomains only, so this site cannot be added as a preferred source at this address. Consider a subdomain instead.', 'add-as-preferred-source-button-for-google' ),
						esc_html( home_url() )
					);
					?>
				</p>
			<?php elseif ( 'warn_local' === $analysis['status'] ) : ?>
				<p class="opsrc-eligibility__status opsrc-eligibility__status--warn">
					<?php
					printf(
						/* translators: %s: site address */
						esc_html__( 'This looks like a local or staging environment (%s). Google will not recognise it as a source. The plugin will work, but test eligibility on your live domain.', 'add-as-preferred-source-button-for-google' ),
						esc_html( home_url() )
					);
					?>
				</p>
			<?php else : ?>
				<p class="opsrc-eligibility__status opsrc-eligibility__status--ok">
					<?php
					printf(
						/* translators: %s: extracted domain */
						esc_html__( 'Good news: %s is a domain-level or subdomain-level address, which is the format Google supports.', 'add-as-preferred-source-button-for-google' ),
						esc_html( $analysis['domain'] )
					);
					?>
				</p>
			<?php endif; ?>

			<p>
				<?php esc_html_e( "Google does not provide an automated eligibility API, so confirm your site appears in Google's tool:", 'add-as-preferred-source-button-for-google' ); ?>
				<a href="<?php echo esc_url( $analysis['tool_url'] ); ?>" target="_blank" rel="noopener">
					<?php
					printf(
						/* translators: %s: extracted domain */
						esc_html__( "Check %s in Google's source preferences tool", 'add-as-preferred-source-button-for-google' ),
						esc_html( $analysis['domain'] )
					);
					?>
				</a>
			</p>
		</div>
		<?php
	}
}
