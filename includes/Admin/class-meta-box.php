<?php
/**
 * Per-post hide meta box.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * "Hide the button and banner on this content" checkbox.
 */
final class Meta_Box {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register' ) );
		add_action( 'save_post', array( $this, 'save' ) );
	}

	/**
	 * Register the meta box on public post types.
	 *
	 * @return void
	 */
	public function register() {
		$post_types = get_post_types( array( 'public' => true ) );
		unset( $post_types['attachment'] );

		add_meta_box(
			'opsrc_meta_box',
			__( 'Preferred Source', 'add-as-preferred-source-button-for-google' ),
			array( $this, 'render' ),
			array_keys( $post_types ),
			'side',
			'default'
		);
	}

	/**
	 * Render the checkbox.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	public function render( $post ) {
		wp_nonce_field( 'opsrc_meta', 'opsrc_meta_nonce' );
		$hidden = (bool) get_post_meta( $post->ID, '_opsrc_hide', true );
		?>
		<label>
			<input type="checkbox" name="opsrc_hide" value="1" <?php checked( $hidden ); ?>>
			<?php esc_html_e( 'Hide the button and banner on this content', 'add-as-preferred-source-button-for-google' ); ?>
		</label>
		<?php
	}

	/**
	 * Save the meta value.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function save( $post_id ) {
		if ( ! isset( $_POST['opsrc_meta_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['opsrc_meta_nonce'] ) ), 'opsrc_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! empty( $_POST['opsrc_hide'] ) ) {
			update_post_meta( $post_id, '_opsrc_hide', 1 );
		} else {
			delete_post_meta( $post_id, '_opsrc_hide' );
		}
	}
}
