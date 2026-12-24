<?php
/**
 * Input Validation Utility Class
 *
 * Centralized validation for all user inputs across interaction systems.
 * Returns WP_Error objects on validation failures for consistent error handling.
 *
 * @package FanfictionManager
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Input_Validation
 *
 * Provides centralized input validation with consistent error reporting.
 * All validation methods return validated value or WP_Error on failure.
 *
 * @since 1.0.0
 */
class Fanfic_Input_Validation {

	/**
	 * Validate subscription target type.
	 *
	 * Checks that subscription type is valid enum value.
	 *
	 * @since 1.0.0
	 * @param string $type Subscription type to validate.
	 * @return string|WP_Error Subscription type on success, WP_Error on failure.
	 */
	public static function validate_subscription_type( $type ) {
		$type = sanitize_text_field( $type );

		if ( ! in_array( $type, array( 'story', 'author', 'series' ), true ) ) {
			return new WP_Error( 'invalid_subscription_type', __( 'Invalid subscription type. Must be "story", "author" or "series".', 'fanfiction-manager' ) );
		}

		return $type;
	}

	/**
	 * Sanitize and validate email for subscriptions
	 *
	 * Checks that email is valid and not empty.
	 *
	 * @since 1.0.0
	 * @param string $email Email address to validate.
	 * @return string|WP_Error Email address on success, WP_Error on failure.
	 */
	public static function sanitize_email_for_subscription( $email ) {
		$email = sanitize_email( $email );

		if ( empty( $email ) ) {
			return new WP_Error( 'empty_email', __( 'Email address is required.', 'fanfiction-manager' ) );
		}

		if ( ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'Invalid email address.', 'fanfiction-manager' ) );
		}

		return $email;
	}

	/**
	 * Generate secure unsubscribe token
	 *
	 * Creates a unique, secure token for email unsubscribe links.
	 *
	 * @since 1.0.0
	 * @return string 64-character secure token.
	 */
	public static function generate_unsubscribe_token() {
		// Use WordPress UUID function for uniqueness
		$uuid = wp_generate_uuid4();

		// Add additional entropy with hash
		$token = hash( 'sha256', $uuid . time() . wp_rand() );

		return $token;
	}

	/**
	 * Verify unsubscribe token
	 *
	 * Validates that token exists and matches the provided parameters.
	 *
	 * @since 1.0.0
	 * @param string $token             Unsubscribe token to verify.
	 * @param string $email             Email address.
	 * @param int    $target_id         Target ID (story, author or series).
	 * @param string $subscription_type Subscription type ('story', 'author' or 'series').
	 * @return true|WP_Error True on success, WP_Error on failure.
	 */
	public static function verify_unsubscribe_token( $token, $email, $target_id, $subscription_type ) {
		global $wpdb;

		// Validate inputs
		$token = sanitize_text_field( $token );
		$email = sanitize_email( $email );
		$target_id = absint( $target_id );
		$subscription_type = sanitize_text_field( $subscription_type );

		if ( empty( $token ) || empty( $email ) || ! $target_id ) {
			return new WP_Error( 'missing_parameters', __( 'Missing required parameters.', 'fanfiction-manager' ) );
		}

		// Validate subscription type
		if ( ! in_array( $subscription_type, array( 'story', 'author', 'series' ), true ) ) {
			return new WP_Error( 'invalid_subscription_type', __( 'Invalid subscription type.', 'fanfiction-manager' ) );
		}

		$table_name = $wpdb->prefix . 'fanfic_email_subscriptions';

		// Check if token exists and matches
		$subscription = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table_name}
			WHERE token = %s
			AND email = %s
			AND target_id = %d
			AND subscription_type = %s
			LIMIT 1",
			$token,
			$email,
			$target_id,
			$subscription_type
		) );

		if ( ! $subscription ) {
			return new WP_Error( 'invalid_token', __( 'Invalid or expired unsubscribe token.', 'fanfiction-manager' ) );
		}

		return true;
	}
}
