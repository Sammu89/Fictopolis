<?php
/**
 * AJAX Security Wrapper Class
 *
 * Provides standardized security checks and error handling for all AJAX endpoints.
 * Wraps AJAX handlers with automatic nonce verification, capability checks,
 * rate limiting, and consistent response formatting.
 *
 * @package Fictopolis
 * @since 1.0.15
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_AJAX_Security
 *
 * Provides comprehensive AJAX security including:
 * - Automatic nonce verification
 * - Capability checks
 * - Rate limiting
 * - Request logging
 * - Standardized responses
 *
 * @since 1.0.15
 */
class Fictop_AJAX_Security {

	/**
	 * Registered AJAX handlers
	 *
	 * @var array
	 */
	private static $handlers = array();

	/**
	 * Request log option name
	 *
	 * @var string
	 */
	const REQUEST_LOG_OPTION = 'fictop_ajax_request_log';

	/**
	 * Register AJAX handler with security wrapper
	 *
	 * @since 1.0.15
	 * @param string   $action        AJAX action name.
	 * @param callable $callback      Callback function.
	 * @param bool     $require_login Whether login is required. Default true.
	 * @param array    $options       Optional. Additional options.
	 * @return void
	 */
	public static function register_ajax_handler( $action, $callback, $require_login = true, $options = array() ) {
		if ( ! is_callable( $callback ) ) {
			return;
		}

		// Store handler info
		self::$handlers[ $action ] = array(
			'callback'      => $callback,
			'require_login' => $require_login,
			'options'       => wp_parse_args(
				$options,
				array(
					'rate_limit'    => true,
					'log_requests'  => true,
					'check_referer' => true,
					'capability'    => 'read',
				)
			),
		);

		// Register WordPress AJAX hooks
		if ( $require_login ) {
			add_action(
				'wp_ajax_' . $action,
				function () use ( $action ) {
					self::execute_ajax_action( $action );
				}
			);
		} else {
			add_action(
				'wp_ajax_' . $action,
				function () use ( $action ) {
					self::execute_ajax_action( $action );
				}
			);
			add_action(
				'wp_ajax_nopriv_' . $action,
				function () use ( $action ) {
					self::execute_ajax_action( $action );
				}
			);
		}
	}

	/**
	 * Execute AJAX action with security wrapper
	 *
	 * @since 1.0.15
	 * @param string $action      AJAX action name.
	 * @param bool   $require_login Optional. Override require_login setting.
	 * @return void
	 */
	public static function execute_ajax_action( $action, $require_login = null ) {
		// Check if handler is registered
		if ( ! isset( self::$handlers[ $action ] ) ) {
			self::send_error_response(
				'unregistered_action',
				__( 'Invalid AJAX action.', 'fictopolis' ),
				400
			);
		}

		$handler = self::$handlers[ $action ];
		$options = $handler['options'];

		// Override require_login if specified
		if ( null !== $require_login ) {
			$handler['require_login'] = $require_login;
		}

		// 1. Verify nonce
		$nonce_check = Fictop_Security::verify_ajax_request( $action, 'nonce' );

		if ( is_wp_error( $nonce_check ) ) {
			self::send_error_response(
				$nonce_check->get_error_code(),
				$nonce_check->get_error_message(),
				403
			);
		}

		// 2. Check if login required
		if ( $handler['require_login'] && ! is_user_logged_in() ) {
			self::send_error_response(
				'login_required',
				__( 'You must be logged in to perform this action.', 'fictopolis' ),
				401
			);
		}

		// 3. Check capabilities
		if ( is_user_logged_in() && isset( $options['capability'] ) ) {
			$capability_check = Fictop_Security::verify_capabilities(
				get_current_user_id(),
				$options['capability'],
				in_array( $action, Fictop_Security::SUSPENDED_USER_ACTIONS, true )
			);

			if ( is_wp_error( $capability_check ) ) {
				self::send_error_response(
					$capability_check->get_error_code(),
					$capability_check->get_error_message(),
					403
				);
			}
		}

		// 4. Check rate limiting
		if ( $options['rate_limit'] ) {
			$identifier = self::get_rate_limit_identifier();

			if ( Fictop_Rate_Limit::is_rate_limited( $identifier, $action ) || ( ! is_user_logged_in() && Fictop_Rate_Limit::is_network_rate_limited( $action ) ) ) {
				$wait_time = Fictop_Rate_Limit::get_wait_time( $identifier, $action );
				$wait_time = $wait_time ? $wait_time : MINUTE_IN_SECONDS;

				self::send_error_response(
					'rate_limited',
					sprintf(
						/* translators: %d: seconds to wait */
						__( 'Too many requests. Please wait %d seconds and try again.', 'fictopolis' ),
						$wait_time
					),
					429
				);
			}

			// Increment rate limit counter
			Fictop_Rate_Limit::increment_counter( $identifier, $action );

			// Check for suspicious activity
			if ( Fictop_Rate_Limit::is_suspicious_activity( $identifier, $action ) ) {
				self::send_error_response(
					'suspicious_activity',
					__( 'Suspicious activity detected. Please try again later.', 'fictopolis' ),
					429
				);
			}
		}

		// 5. Execute callback
		try {
			$result = call_user_func( $handler['callback'] );

			// If callback didn't send response, send success
			if ( ! empty( $result ) ) {
				self::send_success_response( $result );
			}
		} catch ( Exception $e ) {
			// Log error
			Fictop_Security::log_security_event(
				'ajax_exception',
				array(
					'action'  => $action,
					'message' => $e->getMessage(),
					'trace'   => $e->getTraceAsString(),
				)
			);

			self::send_error_response(
				'execution_error',
				__( 'An error occurred while processing your request.', 'fictopolis' ),
				500
			);
		}
	}

	/**
	 * Send standardized success response
	 *
	 * @since 1.0.15
	 * @param mixed  $data    Response data.
	 * @param string $message Optional. Success message.
	 * @return void
	 */
	public static function send_success_response( $data = array(), $message = '' ) {
		wp_send_json_success(
			array(
				'data'      => $data,
				'message'   => $message ? $message : __( 'Success', 'fictopolis' ),
				'timestamp' => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Send standardized error response
	 *
	 * @since 1.0.15
	 * @param string $error_code Error code.
	 * @param string $message    Error message.
	 * @param int    $http_code  Optional. HTTP status code. Default 400.
	 * @return void
	 */
	public static function send_error_response( $error_code, $message, $http_code = 400 ) {
		status_header( $http_code );

		wp_send_json_error(
			array(
				'error_code' => $error_code,
				'message'    => $message,
				'timestamp'  => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Get and validate AJAX parameters
	 *
	 * @since 1.0.15
	 * @param array $required_keys Required POST keys.
	 * @param array $optional_keys Optional POST keys.
	 * @return array|WP_Error Sanitized data or WP_Error on failure.
	 */
	public static function get_ajax_parameters( $required_keys = array(), $optional_keys = array() ) {
		$data = array();

		// Check required keys
		foreach ( $required_keys as $key ) {
			if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- execute_ajax_action() verifies it before.
				return new WP_Error(
					'missing_parameter',
					sprintf(
						/* translators: %s: parameter name */
						__( 'Missing required parameter: %s', 'fictopolis' ),
						$key
					)
				);
			}

			$data[ $key ] = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Sanitized below. execute_ajax_action() verifies it before.
		}

		// Get optional keys
		foreach ( $optional_keys as $key ) {
			if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- execute_ajax_action() verifies it before.
				$data[ $key ] = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Sanitized below. execute_ajax_action() verifies it before.
			}
		}

		// Sanitize all data
		return Fictop_Security::sanitize_ajax_post_data( $data );
	}

	/**
	 * Build a stable identifier for anonymous and authenticated requests.
	 *
	 * Uses user ID for authenticated users. For anonymous users, prefers the
	 * client-provided anonymous UUID when present to avoid IP-level collisions.
	 *
	 * @since 2.2.1
	 * @return string
	 */
	private static function get_rate_limit_identifier() {
		if ( is_user_logged_in() ) {
			return (string) get_current_user_id();
		}

		$anonymous_uuid = '';

		if ( isset( $_POST['anonymous_uuid'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- execute_ajax_action() verifies it before.
			$anonymous_uuid = sanitize_text_field( wp_unslash( $_POST['anonymous_uuid'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- execute_ajax_action() verifies it before.
		}

		if ( ! empty( $anonymous_uuid ) && preg_match( '/^[a-zA-Z0-9-]{16,128}$/', $anonymous_uuid ) ) {
			return 'anon_' . md5( strtolower( $anonymous_uuid ) );
		}

		return Fictop_Rate_Limit::get_ip_address();
	}
}
