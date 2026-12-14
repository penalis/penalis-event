<?php
/**
 * REST API endpoints for public event registration and staff QR check-in.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers `/wp-json/penalis-event/v1/*` endpoints.
 */
final class Penalis_Event_Rest_Api {

	public const NAMESPACE = 'penalis-event/v1';

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'add_nocache_headers' ), 10, 3 );
	}

	/**
	 * Register plugin REST routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/register',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_register' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/checkin',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_checkin' ),
				'permission_callback' => array( __CLASS__, 'can_checkin' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/checkin/manual',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_manual_checkin' ),
				'permission_callback' => array( __CLASS__, 'can_checkin' ),
			)
		);
	}

	/**
	 * Ensure every Penalis Event REST response bypasses page/proxy caches.
	 *
	 * @param WP_HTTP_Response $result  Response object.
	 * @param WP_REST_Server   $server  Server instance.
	 * @param WP_REST_Request  $request Request object.
	 * @return WP_HTTP_Response
	 */
	public static function add_nocache_headers( $result, $server, $request ) {
		if ( $request instanceof WP_REST_Request && 0 === strpos( (string) $request->get_route(), '/' . self::NAMESPACE . '/' ) ) {
			if ( $result instanceof WP_HTTP_Response ) {
				$result->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, private' );
				$result->header( 'Pragma', 'no-cache' );
			}
		}

		return $result;
	}

	/**
	 * Permission callback for venue QR check-in endpoint.
	 *
	 * @return bool|WP_Error
	 */
	public static function can_checkin() {
		if ( ! is_user_logged_in() || ! current_user_can( 'edit_others_posts' ) ) {
			return new WP_Error(
				'penalis_event_forbidden',
				'Hanya tim panitia (Editor atau Administrator) yang dapat melakukan check-in.',
				array( 'status' => is_user_logged_in() ? 403 : 401 )
			);
		}

		return true;
	}

	/**
	 * Handle `POST /penalis-event/v1/register`.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_register( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_body_params();
		}
		if ( ! is_array( $params ) ) {
			$params = array();
		}

		// Silent honeypot rejection for automated bots.
		$honeypot = trim( (string) ( $params['website'] ?? '' ) );
		if ( '' !== $honeypot ) {
			return new WP_Error(
				'penalis_event_blocked',
				'Permintaan tidak dapat diproses. Silakan muat ulang halaman dan coba lagi.',
				array( 'status' => 400 )
			);
		}

		// IP rate limit configured in Penalis Event -> Pengaturan -> Keamanan & Data.
		$settings   = Penalis_Event_Schema::settings();
		$reg_limit  = (int) $settings['register_rate_limit'];
		$reg_window = (int) $settings['register_rate_window'] * 60;
		if ( ! Penalis_Event_Rate_Limiter::hit( 'register', $reg_limit, $reg_window ) ) {
			return new WP_Error(
				'penalis_event_rate_limited',
				'Terlalu banyak percobaan pendaftaran dari jaringan ini. Silakan tunggu beberapa menit lalu coba lagi.',
				array( 'status' => 429 )
			);
		}

		$edition_id = isset( $params['edition_id'] ) ? absint( $params['edition_id'] ) : 0;
		$result     = Penalis_Event_Repository::register_participant( $edition_id, $params );

		if ( is_wp_error( $result ) ) {
			$data   = $result->get_error_data();
			$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
			$body   = array(
				'ok'      => false,
				'code'    => $result->get_error_code(),
				'message' => $result->get_error_message(),
			);

			if ( is_array( $data ) && isset( $data['field'] ) ) {
				$body['field'] = (string) $data['field'];
			}
			if ( is_array( $data ) && isset( $data['ticketCode'] ) ) {
				$body['ticketCode'] = (string) $data['ticketCode'];
			}

			return new WP_REST_Response( $body, $status );
		}

		return new WP_REST_Response(
			array(
				'ok'         => true,
				'ticketCode' => $result['ticketCode'],
				'ticketUrl'  => $result['ticketUrl'],
			),
			201
		);
	}

	/**
	 * Handle `POST /penalis-event/v1/checkin`.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_checkin( WP_REST_Request $request ) {
		$rate_error = self::checkin_rate_error();
		if ( $rate_error ) {
			return $rate_error;
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_body_params();
		}

		$raw_input = isset( $params['token'] ) ? (string) $params['token'] : '';
		$result    = Penalis_Event_Repository::checkin_by_token( $raw_input, get_current_user_id() );

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Look up a ticket code or confirm a lookup made by the same staff user.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_manual_checkin( WP_REST_Request $request ) {
		$rate_error = self::checkin_rate_error();
		if ( $rate_error ) {
			return $rate_error;
		}

		$params      = $request->get_json_params();
		$ticket_code = Penalis_Event_Policy::normalize_ticket_code( $params['ticket_code'] ?? null );
		if ( '' === $ticket_code ) {
			return new WP_Error( 'penalis_event_invalid_ticket_code', 'Masukkan ID Tiket yang valid, misalnya PENA-HRT3-0002.', array( 'status' => 400 ) );
		}

		$nonce_action = 'penalis_event_confirm_ticket_' . $ticket_code;
		$confirm      = array_key_exists( 'confirmation', $params );
		if ( $confirm && ( ! is_string( $params['confirmation'] ) || ! wp_verify_nonce( $params['confirmation'], $nonce_action ) ) ) {
			return new WP_Error( 'penalis_event_invalid_confirmation', 'Konfirmasi tidak berlaku. Cari tiket lagi sebelum check-in.', array( 'status' => 403 ) );
		}

		$result = Penalis_Event_Repository::checkin_by_ticket_code( $ticket_code, get_current_user_id(), $confirm );
		if ( 'ready' === $result['code'] ) {
			$result['confirmation'] = wp_create_nonce( $nonce_action );
		}

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Enforce per-IP check-in rate limiting and return HTTP 429 on excess requests.
	 *
	 * @return WP_Error|null
	 */
	private static function checkin_rate_error() {
		$settings    = Penalis_Event_Schema::settings();
		$scan_limit  = (int) $settings['checkin_rate_limit'];
		$scan_window = (int) $settings['checkin_rate_window'] * 60;
		if ( Penalis_Event_Rate_Limiter::hit( 'checkin', $scan_limit, $scan_window ) ) {
			return null;
		}

		return new WP_Error(
			'penalis_event_rate_limited',
			'Terlalu banyak permintaan check-in dalam satu menit. Tunggu sebentar lalu lanjutkan.',
			array( 'status' => 429 )
		);
	}
}
