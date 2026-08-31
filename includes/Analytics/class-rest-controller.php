<?php
/**
 * REST endpoints under opsrc/v1.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup\Analytics;

use Opace\PreferredSourcePopup\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * REST controller for event logging, nonce recovery and stats.
 */
final class Rest_Controller {

	/**
	 * REST namespace.
	 *
	 * @var string
	 */
	const REST_NAMESPACE = 'opsrc/v1';

	/**
	 * Max events per batch call.
	 *
	 * @var int
	 */
	const MAX_EVENTS = 10;

	/**
	 * Rate limit: max requests per window per anonymised IP.
	 *
	 * @var int
	 */
	const RATE_LIMIT = 30;

	/**
	 * Rate limit window in seconds.
	 *
	 * @var int
	 */
	const RATE_WINDOW = 300;

	/**
	 * Settings model.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Hook route registration.
	 *
	 * @param Settings $settings Settings model.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the opsrc/v1 routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/event',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_event' ),
				'permission_callback' => array( $this, 'verify_event_nonce' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/nonce',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'handle_nonce' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/stats',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'handle_stats' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'days' => array(
						'type'    => 'integer',
						'default' => 30,
						'enum'    => array( 30, 90 ),
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/dismiss-notice',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_dismiss_notice' ),
				'permission_callback' => static function ( \WP_REST_Request $request ) {
					$nonce = $request->get_header( 'X-WP-Nonce' );
					return current_user_can( 'manage_options' ) && wp_verify_nonce( $nonce, 'wp_rest' );
				},
			)
		);
	}

	/**
	 * Permission callback for /event: verify the wp_rest nonce.
	 *
	 * Logged-out nonces (user 0) verify too, which is what we need — both
	 * logged-in and logged-out visitors send events.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public function verify_event_nonce( \WP_REST_Request $request ) {
		$nonce  = (string) $request->get_header( 'X-WP-Nonce' );
		$result = wp_verify_nonce( $nonce, 'wp_rest' );
		return ( 1 === $result || 2 === $result );
	}

	/**
	 * POST /event — record a batch of aggregated events.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle_event( \WP_REST_Request $request ) {
		if ( ! $this->settings->get( 'analytics_enabled', true ) ) {
			return rest_ensure_response( array( 'recorded' => 0 ) );
		}

		if ( $this->is_rate_limited() ) {
			return new \WP_Error(
				'opsrc_rate_limited',
				__( 'Too many requests. Try again shortly.', 'add-as-preferred-source-button-for-google' ),
				array( 'status' => 429 )
			);
		}

		$body   = $request->get_json_params();
		$events = isset( $body['events'] ) && is_array( $body['events'] ) ? $body['events'] : array();
		$events = array_slice( $events, 0, self::MAX_EVENTS );

		$recorded = 0;
		foreach ( $events as $event ) {
			if ( ! is_array( $event ) ) {
				continue;
			}
			$placement = isset( $event['placement'] ) ? sanitize_key( $event['placement'] ) : '';
			$type      = isset( $event['type'] ) ? sanitize_key( $event['type'] ) : '';
			if ( Analytics::record( $placement, $type ) ) {
				$recorded++;
			}
		}

		return rest_ensure_response( array( 'recorded' => $recorded ) );
	}

	/**
	 * GET /nonce — fresh nonce for page-cache recovery.
	 *
	 * @return \WP_REST_Response
	 */
	public function handle_nonce() {
		$response = rest_ensure_response( array( 'nonce' => wp_create_nonce( 'wp_rest' ) ) );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * GET /stats — dashboard payload.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function handle_stats( \WP_REST_Request $request ) {
		$days = (int) $request->get_param( 'days' );
		return rest_ensure_response( Analytics::get_stats( $days ) );
	}

	/**
	 * POST /dismiss-notice — store per-user dismissal.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle_dismiss_notice( \WP_REST_Request $request ) {
		$body = $request->get_json_params();
		$key  = isset( $body['key'] ) ? sanitize_key( $body['key'] ) : '';

		$allowed = array( 'activation', 'eligibility' );
		if ( ! in_array( $key, $allowed, true ) ) {
			return new \WP_Error( 'opsrc_bad_notice', __( 'Unknown notice.', 'add-as-preferred-source-button-for-google' ), array( 'status' => 400 ) );
		}

		update_user_meta( get_current_user_id(), 'opsrc_notice_dismissed_' . $key, 1 );

		return rest_ensure_response( array( 'dismissed' => $key ) );
	}

	/**
	 * Anonymised-IP rate limiting for /event.
	 *
	 * The IP is anonymised before hashing and never stored raw.
	 *
	 * @return bool True when over the limit.
	 */
	private function is_rate_limited() {
		$raw_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( '' === $raw_ip ) {
			return false;
		}

		$anonymised = function_exists( 'wp_privacy_anonymize_ip' ) ? wp_privacy_anonymize_ip( $raw_ip ) : $raw_ip;
		$key        = 'opsrc_rl_' . md5( $anonymised );

		$count = (int) get_transient( $key );
		if ( $count >= self::RATE_LIMIT ) {
			return true;
		}

		set_transient( $key, $count + 1, self::RATE_WINDOW );

		return false;
	}
}
