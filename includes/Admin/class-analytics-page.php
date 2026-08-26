<?php
/**
 * Analytics dashboard screen.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Admin;

use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the analytics dashboard. Data is fetched client-side from
 * psp/v1/stats (capability-gated) and drawn as a hand-rolled SVG chart.
 */
final class Analytics_Page {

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
	 * Menu callback for the Analytics screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'add-as-preferred-source-button-for-google' ) );
		}

		$branding = Admin::branding();
		?>
		<div class="wrap psp-wrap">
			<h1><?php echo esc_html( $branding['page_title'] ); ?> — <?php esc_html_e( 'Analytics', 'add-as-preferred-source-button-for-google' ); ?></h1>
			<?php self::render_dashboard(); ?>
			<?php Admin::render_footer_block(); ?>
		</div>
		<?php
	}

	/**
	 * The dashboard body (also embedded under the Analytics settings tab).
	 *
	 * @return void
	 */
	public static function render_dashboard() {
		?>
		<div class="psp-card psp-card--gradient-top psp-analytics" id="psp-analytics-app">
			<div class="psp-analytics__toolbar" role="group" aria-label="<?php esc_attr_e( 'Reporting period', 'add-as-preferred-source-button-for-google' ); ?>">
				<button type="button" class="button button-primary psp-period" data-days="30" aria-pressed="true"><?php esc_html_e( 'Last 30 days', 'add-as-preferred-source-button-for-google' ); ?></button>
				<button type="button" class="button psp-period" data-days="90" aria-pressed="false"><?php esc_html_e( 'Last 90 days', 'add-as-preferred-source-button-for-google' ); ?></button>
			</div>

			<div class="psp-tiles">
				<div class="psp-tile">
					<span class="psp-tile__label"><?php esc_html_e( 'Impressions', 'add-as-preferred-source-button-for-google' ); ?></span>
					<span class="psp-tile__value" id="psp-tile-impressions">–</span>
				</div>
				<div class="psp-tile">
					<span class="psp-tile__label"><?php esc_html_e( 'Button clicks', 'add-as-preferred-source-button-for-google' ); ?></span>
					<span class="psp-tile__value" id="psp-tile-clicks">–</span>
				</div>
				<div class="psp-tile">
					<span class="psp-tile__label"><?php esc_html_e( 'Click-through rate', 'add-as-preferred-source-button-for-google' ); ?></span>
					<span class="psp-tile__value" id="psp-tile-ctr">–</span>
				</div>
			</div>

			<p class="description psp-honesty">
				<?php esc_html_e( "Google's SDK does not report whether a reader completed the popup, so these figures count clicks on the trigger — not confirmed additions.", 'add-as-preferred-source-button-for-google' ); ?>
			</p>

			<div class="psp-chart-wrap">
				<div id="psp-chart" class="psp-chart" role="img" aria-label="<?php esc_attr_e( 'Daily impressions and clicks chart', 'add-as-preferred-source-button-for-google' ); ?>"></div>
				<p class="psp-chart-legend">
					<span class="psp-legend psp-legend--impressions"><?php esc_html_e( 'Impressions', 'add-as-preferred-source-button-for-google' ); ?></span>
					<span class="psp-legend psp-legend--clicks"><?php esc_html_e( 'Button clicks', 'add-as-preferred-source-button-for-google' ); ?></span>
				</p>
			</div>

			<div class="psp-placement-report">
				<h3><?php esc_html_e( 'Performance by placement (last 90 days)', 'add-as-preferred-source-button-for-google' ); ?></h3>
				<p class="psp-winner" id="psp-winner" hidden></p>
				<table class="widefat striped" id="psp-placement-table" hidden>
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Placement', 'add-as-preferred-source-button-for-google' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Impressions', 'add-as-preferred-source-button-for-google' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Button clicks', 'add-as-preferred-source-button-for-google' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Click-through rate', 'add-as-preferred-source-button-for-google' ); ?></th>
						</tr>
					</thead>
					<tbody id="psp-placement-rows"></tbody>
				</table>
				<p class="description">
					<?php esc_html_e( "Google's SDK does not report whether a reader completed the popup, so these figures count clicks on the trigger — not confirmed additions.", 'add-as-preferred-source-button-for-google' ); ?>
				</p>
			</div>

			<p class="psp-analytics__empty" id="psp-analytics-empty" hidden>
				<?php esc_html_e( 'No data yet. Stats appear once your button is live and visitors see it.', 'add-as-preferred-source-button-for-google' ); ?>
			</p>
		</div>
		<?php
	}
}
