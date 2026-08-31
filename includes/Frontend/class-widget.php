<?php
/**
 * Classic widget.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Frontend;

use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Preferred Source Button widget. Works in classic sidebars and as a
 * Legacy Widget on the block widgets screen.
 */
final class Widget extends \WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'opsrc_button',
			__( 'Preferred Source Button', 'add-as-preferred-source-button-for-google' ),
			array(
				'description' => __( 'A button inviting readers to add your site as a preferred source on Google.', 'add-as-preferred-source-button-for-google' ),
			)
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Widget instance.
	 * @return void
	 */
	public function widget( $args, $instance ) {
		$settings = new Settings();
		$renderer = new Renderer( $settings );

		$title = ! empty( $instance['title'] ) ? $instance['title'] : '';
		$title = apply_filters( 'widget_title', $title, $instance, $this->id_base );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme-supplied sidebar markup.
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme-supplied sidebar markup.
		}

		$button_args = array(
			'style'     => isset( $instance['style'] ) ? sanitize_key( $instance['style'] ) : '',
			'label'     => isset( $instance['label'] ) ? sanitize_text_field( $instance['label'] ) : '',
			'placement' => 'widget',
		);

		echo $renderer->render_button( $button_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes at build time.

		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme-supplied sidebar markup.
	}

	/**
	 * Admin form.
	 *
	 * @param array $instance Widget instance.
	 * @return void
	 */
	public function form( $instance ) {
		$instance = wp_parse_args(
			(array) $instance,
			array(
				'title' => '',
				'style' => '',
				'label' => '',
			)
		);
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>"><?php esc_html_e( 'Style:', 'add-as-preferred-source-button-for-google' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'style' ) ); ?>">
				<option value="" <?php selected( $instance['style'], '' ); ?>><?php esc_html_e( 'Inherit from settings', 'add-as-preferred-source-button-for-google' ); ?></option>
				<option value="google-colours" <?php selected( $instance['style'], 'google-colours' ); ?>><?php esc_html_e( 'Google colours preset', 'add-as-preferred-source-button-for-google' ); ?></option>
				<option value="neutral" <?php selected( $instance['style'], 'neutral' ); ?>><?php esc_html_e( 'Neutral preset', 'add-as-preferred-source-button-for-google' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'label' ) ); ?>"><?php esc_html_e( 'Label (leave blank to inherit):', 'add-as-preferred-source-button-for-google' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'label' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'label' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['label'] ); ?>">
		</p>
		<?php
	}

	/**
	 * Sanitise saved instance values.
	 *
	 * @param array $new_instance New values.
	 * @param array $old_instance Old values.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$instance          = array();
		$instance['title'] = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		$instance['label'] = isset( $new_instance['label'] ) ? sanitize_text_field( $new_instance['label'] ) : '';
		$style             = isset( $new_instance['style'] ) ? $new_instance['style'] : '';
		$instance['style'] = in_array( $style, array( '', 'google-colours', 'neutral' ), true ) ? $style : '';
		return $instance;
	}
}
