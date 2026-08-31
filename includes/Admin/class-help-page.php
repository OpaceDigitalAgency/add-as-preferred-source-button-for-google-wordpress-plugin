<?php
/**
 * Help & shortcodes admin page. Static reference content only — no
 * external requests, no forms.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the Help & shortcodes screen.
 */
final class Help_Page {

	/**
	 * Menu callback.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'add-as-preferred-source-button-for-google' ) );
		}

		$branding = Admin::branding();
		?>
		<div class="wrap opsrc-wrap opsrc-help">
			<h1><?php echo esc_html( $branding['page_title'] ); ?> — <?php esc_html_e( 'Help & shortcodes', 'add-as-preferred-source-button-for-google' ); ?></h1>

			<div class="opsrc-card opsrc-card--gradient-top">
				<h2><?php esc_html_e( '01 — Quick start', 'add-as-preferred-source-button-for-google' ); ?></h2>
				<ol>
					<li><?php esc_html_e( 'Check eligibility: Preferred Sources works for domains and subdomains only, and your site must already appear in Google\'s source preferences tool. The Setup wizard and the Advanced tab both link you there.', 'add-as-preferred-source-button-for-google' ); ?></li>
					<li><?php esc_html_e( 'Pick a button style and label on the Design tab.', 'add-as-preferred-source-button-for-google' ); ?></li>
					<li><?php esc_html_e( 'Choose placements on the Placement tab — or turn on Smart (auto-optimise) and let the plugin find the best-performing spot from your own click stats.', 'add-as-preferred-source-button-for-google' ); ?></li>
					<li><?php esc_html_e( 'Watch impressions, clicks and CTR on the Analytics screen. All figures count clicks on the trigger, never confirmed additions — Google\'s SDK offers no completion signal.', 'add-as-preferred-source-button-for-google' ); ?></li>
				</ol>
			</div>

			<div class="opsrc-card">
				<h2><?php esc_html_e( '02 — Shortcode reference', 'add-as-preferred-source-button-for-google' ); ?></h2>
				<p><?php esc_html_e( 'Place a button anywhere shortcodes run — posts, pages, text widgets, theme templates via do_shortcode().', 'add-as-preferred-source-button-for-google' ); ?></p>
				<p><code>[opace_preferred_source]</code> — <?php esc_html_e( 'renders the button with your saved settings.', 'add-as-preferred-source-button-for-google' ); ?></p>
				<div class="opsrc-table-scroll"><table class="widefat striped opsrc-help-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Attribute', 'add-as-preferred-source-button-for-google' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Values', 'add-as-preferred-source-button-for-google' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Notes', 'add-as-preferred-source-button-for-google' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><code>style</code></td>
							<td><code>google-native</code> · <code>google-colours</code> · <code>neutral</code></td>
							<td><?php esc_html_e( 'Empty inherits the saved setting. google-native is downgraded to google-colours on pages where the custom presets run, because Google\'s script can only load in one mode per page.', 'add-as-preferred-source-button-for-google' ); ?></td>
						</tr>
						<tr>
							<td><code>label</code></td>
							<td><?php esc_html_e( 'Any text, 40 characters maximum', 'add-as-preferred-source-button-for-google' ); ?></td>
							<td><?php esc_html_e( 'Custom presets only; empty inherits.', 'add-as-preferred-source-button-for-google' ); ?></td>
						</tr>
						<tr>
							<td><code>theme</code></td>
							<td><code>light</code> · <code>dark</code> · <code>auto</code></td>
							<td><?php esc_html_e( 'Empty inherits. Auto follows the reader\'s system setting.', 'add-as-preferred-source-button-for-google' ); ?></td>
						</tr>
						<tr>
							<td><code>lang</code></td>
							<td><?php esc_html_e( 'ISO code, e.g. en-GB', 'add-as-preferred-source-button-for-google' ); ?></td>
							<td><?php esc_html_e( 'Controls Google\'s own button language; empty inherits.', 'add-as-preferred-source-button-for-google' ); ?></td>
						</tr>
						<tr>
							<td><code>align</code></td>
							<td><code>none</code> · <code>left</code> · <code>center</code> · <code>right</code></td>
							<td><?php esc_html_e( 'Horizontal alignment of the button slot.', 'add-as-preferred-source-button-for-google' ); ?></td>
						</tr>
					</tbody>
				</table></div>
				<p><?php esc_html_e( 'Examples:', 'add-as-preferred-source-button-for-google' ); ?></p>
				<p><code>[opace_preferred_source style="google-colours" align="center"]</code><br>
				<code>[opace_preferred_source style="neutral" label="Follow us on Google" theme="dark"]</code><br>
				<code>[opace_preferred_source lang="en-GB"]</code></p>
				<p>
					<?php esc_html_e( 'Aliases: ', 'add-as-preferred-source-button-for-google' ); ?><code>[opace_preferred_source_button]</code> <?php esc_html_e( 'and', 'add-as-preferred-source-button-for-google' ); ?> <code>[opsrc_button]</code>
					<?php esc_html_e( ' accept the same attributes and render identically to the canonical', 'add-as-preferred-source-button-for-google' ); ?> <code>[opace_preferred_source]</code>.
				</p>
				<p><?php esc_html_e( 'Unknown attribute values fall back to your saved settings rather than erroring. Shortcode clicks are recorded under the "shortcode" placement in Analytics.', 'add-as-preferred-source-button-for-google' ); ?></p>
			</div>

			<div class="opsrc-card">
				<h2><?php esc_html_e( '03 — Gutenberg block', 'add-as-preferred-source-button-for-google' ); ?></h2>
				<ol>
					<li><?php esc_html_e( 'In the editor, add the "Preferred Source Button" block (search "preferred" or "google").', 'add-as-preferred-source-button-for-google' ); ?></li>
					<li><?php esc_html_e( 'Use the sidebar controls for style, label and theme; empty values inherit your saved settings.', 'add-as-preferred-source-button-for-google' ); ?></li>
					<li><?php esc_html_e( 'The editor shows a static preview only — Google\'s script never loads in the editor. The live page renders the real button.', 'add-as-preferred-source-button-for-google' ); ?></li>
				</ol>
			</div>

			<div class="opsrc-card">
				<h2><?php esc_html_e( '04 — Widget', 'add-as-preferred-source-button-for-google' ); ?></h2>
				<p><?php esc_html_e( 'Appearance → Widgets → add "Preferred Source Button" to any sidebar or footer area. On the block-based widgets screen it appears as a Legacy Widget. Fields: optional title, style, and label (blank inherits).', 'add-as-preferred-source-button-for-google' ); ?></p>
			</div>

			<div class="opsrc-card">
				<h2><?php esc_html_e( '05 — Page builders (Divi, Elementor, Beaver Builder)', 'add-as-preferred-source-button-for-google' ); ?></h2>
				<p><?php esc_html_e( 'Every major page builder can render a shortcode, so use the shortcode above in the builder\'s text or code module:', 'add-as-preferred-source-button-for-google' ); ?></p>
				<ul>
					<li><strong>Elementor:</strong> <?php esc_html_e( 'add a Shortcode widget (or a Text Editor widget) and paste:', 'add-as-preferred-source-button-for-google' ); ?> <code>[opace_preferred_source align="center"]</code></li>
					<li><strong>Divi:</strong> <?php esc_html_e( 'add a Code module (or a Text module) and paste:', 'add-as-preferred-source-button-for-google' ); ?> <code>[opace_preferred_source style="google-colours"]</code></li>
					<li><strong>Beaver Builder:</strong> <?php esc_html_e( 'add an HTML or Text Editor module and paste:', 'add-as-preferred-source-button-for-google' ); ?> <code>[opace_preferred_source]</code></li>
				</ul>
				<p><?php esc_html_e( 'Builder-inserted buttons are counted under the "shortcode" placement. The floating banner and auto-placement work regardless of which builder renders the content.', 'add-as-preferred-source-button-for-google' ); ?></p>
			</div>

			<div class="opsrc-card">
				<h2><?php esc_html_e( '06 — Developer reference: filters', 'add-as-preferred-source-button-for-google' ); ?></h2>
				<div class="opsrc-table-scroll"><table class="widefat striped opsrc-help-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Filter', 'add-as-preferred-source-button-for-google' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Purpose and example', 'add-as-preferred-source-button-for-google' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><code>add_as_preferred_source_render_button_html</code></td>
							<td><?php esc_html_e( 'Change the full button markup.', 'add-as-preferred-source-button-for-google' ); ?><br><code>add_filter( 'add_as_preferred_source_render_button_html', fn( $html, $args ) =&gt; $html . '&lt;p&gt;Thanks!&lt;/p&gt;', 10, 2 );</code></td>
						</tr>
						<tr>
							<td><code>add_as_preferred_source_render_banner_html</code></td>
							<td><?php esc_html_e( 'Change the full banner markup.', 'add-as-preferred-source-button-for-google' ); ?><br><code>add_filter( 'add_as_preferred_source_render_banner_html', fn( $html ) =&gt; str_replace( 'opsrc-banner', 'opsrc-banner my-brand', $html ) );</code></td>
						</tr>
						<tr>
							<td><code>add_as_preferred_source_white_label</code></td>
							<td><?php esc_html_e( 'Rebrand the admin for clients.', 'add-as-preferred-source-button-for-google' ); ?><br><code>add_filter( 'add_as_preferred_source_white_label', fn( $b ) =&gt; array_merge( $b, [ 'menu_label' =&gt; 'Reader Loyalty', 'hide_credits' =&gt; true ] ) );</code></td>
						</tr>
						<tr>
							<td><code>add_as_preferred_source_deeplink_url</code></td>
							<td><?php esc_html_e( 'Override the Google preferences deeplink, e.g. to force the bare domain.', 'add-as-preferred-source-button-for-google' ); ?><br><code>add_filter( 'add_as_preferred_source_deeplink_url', fn() =&gt; 'https://www.google.com/preferences/source?q=example.com' );</code></td>
						</tr>
						<tr>
							<td><code>add_as_preferred_source_settings</code></td>
							<td><?php esc_html_e( 'Adjust the final merged settings array at runtime.', 'add-as-preferred-source-button-for-google' ); ?><br><code>add_filter( 'add_as_preferred_source_settings', fn( $s ) =&gt; array_merge( $s, [ 'banner_enabled' =&gt; false ] ) );</code></td>
						</tr>
						<tr>
							<td><code>add_as_preferred_source_sdk_src</code></td>
							<td><?php esc_html_e( 'Override the Google script URL — change at your own risk.', 'add-as-preferred-source-button-for-google' ); ?><br><code>add_filter( 'add_as_preferred_source_sdk_src', fn( $url ) =&gt; $url );</code></td>
						</tr>
						<tr>
							<td><code>add_as_preferred_source_event_placements</code></td>
							<td><?php esc_html_e( 'Extend the analytics placement whitelist for custom integrations.', 'add-as-preferred-source-button-for-google' ); ?><br><code>add_filter( 'add_as_preferred_source_event_placements', fn( $p ) =&gt; array_merge( $p, [ 'my_slot' ] ) );</code></td>
						</tr>
					</tbody>
				</table></div>
			</div>

			<div class="opsrc-card">
				<h2><?php esc_html_e( '07 — Troubleshooting', 'add-as-preferred-source-button-for-google' ); ?></h2>
				<h3><?php esc_html_e( 'The popup does not open on localhost or staging', 'add-as-preferred-source-button-for-google' ); ?></h3>
				<p><?php esc_html_e( 'Expected. Google\'s popup refuses origins it has not indexed, so on local and staging addresses the button falls back to the direct preferences link. Test the popup on your live domain — the eligibility panel on the Advanced tab tells you whether the current address is one Google can recognise.', 'add-as-preferred-source-button-for-google' ); ?></p>
				<h3><?php esc_html_e( 'The banner stopped appearing for me', 'add-as-preferred-source-button-for-google' ); ?></h3>
				<p><?php esc_html_e( 'After you click the button or dismiss the banner, your browser stores a suppression flag (opsrc_clicked or opsrc_dismissed in localStorage) and hides the banner for the number of days set on the Triggers tab. To reset for testing: open your browser dev tools, Application/Storage → Local Storage → your site, delete opsrc_clicked and opsrc_dismissed (and opsrc_visited if testing returning-visitor mode), then reload. A private window also starts clean.', 'add-as-preferred-source-button-for-google' ); ?></p>
				<h3><?php esc_html_e( 'GDPR two-click mode', 'add-as-preferred-source-button-for-google' ); ?></h3>
				<p><?php esc_html_e( 'In two-click mode nothing is requested from Google until the reader agrees, so the first click always shows the consent layer rather than the popup. Consent is remembered in the reader\'s browser (opsrc_consent). Decliners get the direct link. If your consent plugin manages script blocking instead, leave the mode off — the Google script tag carries data-opsrc-sdk="1" so a CMP can target it.', 'add-as-preferred-source-button-for-google' ); ?></p>
				<h3><?php esc_html_e( 'Smart placement and page caching', 'add-as-preferred-source-button-for-google' ); ?></h3>
				<p><?php esc_html_e( 'The placement is chosen when the page is generated, so a full-page cache pins one variant per cached page until the cache expires. That is acceptable sampling: rotation is seeded per post and per ISO week, so candidates are still covered across your posts and over time.', 'add-as-preferred-source-button-for-google' ); ?></p>
			</div>

			<?php Admin::render_footer_block(); ?>
		</div>
		<?php
	}
}
