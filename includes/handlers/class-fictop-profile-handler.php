<?php
/**
 * Profile Handler Class
 *
 * Handles all user profile-related operations including editing and updating.
 *
 * @package Fictopolis
 * @subpackage Handlers
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Profile_Handler
 *
 * Profile management operations.
 *
 * @since 1.0.0
 */
class Fictop_Profile_Handler {

	/**
	 * Registration flag to prevent duplicate registration
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Register profile handlers
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		// Prevent duplicate registration
		if ( self::$registered ) {
			return;
		}
		self::$registered = true;

		// Register form submission handlers
		add_action( 'template_redirect', array( __CLASS__, 'handle_edit_profile_submission' ) );
	}

	/**
	 * Handle edit profile form submission
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_edit_profile_submission() {
		if ( ! isset( $_POST['fictop_edit_profile_submit'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['fictop_edit_profile_nonce'] ) ) {
			if ( is_user_logged_in() ) {
				$current_user = wp_get_current_user();
				set_transient( 'fictop_profile_errors_' . $current_user->ID, array( __( 'Security verification failed (missing nonce). Please try again.', 'fictopolis' ) ), 60 );
			}
			wp_safe_redirect( self::get_return_url() );
			exit;
		}

		if ( ! wp_verify_nonce( sanitize_key( $_POST['fictop_edit_profile_nonce'] ), 'fictop_edit_profile_action' ) ) {
			// Nonce verification failed - add error
			if ( is_user_logged_in() ) {
				$current_user = wp_get_current_user();
				set_transient( 'fictop_profile_errors_' . $current_user->ID, array( __( 'Security verification failed. Please try again.', 'fictopolis' ) ), 60 );
			}
			wp_safe_redirect( self::get_return_url() );
			exit;
		}

		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		$current_user = wp_get_current_user();
		$errors       = array();

		// Get and sanitize form data
		$display_name         = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
		$user_email           = isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';
		$user_url             = isset( $_POST['user_url'] ) ? esc_url_raw( wp_unslash( $_POST['user_url'] ) ) : '';
		$description          = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		$avatar_url           = isset( $_POST['fictop_avatar_url'] ) ? esc_url_raw( wp_unslash( $_POST['fictop_avatar_url'] ) ) : '';
		$avatar_attachment_id = 0;

		if ( function_exists( 'fictop_handle_image_upload' ) ) {
			$upload = fictop_handle_image_upload( 'fictop_avatar_file', __( 'Avatar image', 'fictopolis' ), $errors );
			if ( $upload && ! empty( $upload['url'] ) ) {
				$avatar_attachment_id = (int) ( $upload['attachment_id'] ?? 0 );
				if ( $avatar_attachment_id ) {
					// Use the dedicated 80×80 thumbnail so we never load a full-size image
					// for a 20 px avatar slot. Falls back to full URL if the size wasn't generated.
					$thumb_src  = wp_get_attachment_image_src( $avatar_attachment_id, 'fictop_avatar_thumb' );
					$avatar_url = $thumb_src ? $thumb_src[0] : $upload['url'];
				} else {
					$avatar_url = $upload['url'];
				}
			}
		}

		// Validate required fields
		if ( empty( $display_name ) ) {
			$errors[] = __( 'Display name is required.', 'fictopolis' );
		}

		if ( empty( $user_email ) ) {
			$errors[] = __( 'Email address is required.', 'fictopolis' );
		}

		// Validate email format
		if ( ! empty( $user_email ) && ! is_email( $user_email ) ) {
			$errors[] = __( 'Please enter a valid email address.', 'fictopolis' );
		}

		// Check if email is already in use by another user
		if ( ! empty( $user_email ) && $user_email !== $current_user->user_email ) {
			$email_exists = email_exists( $user_email );
			if ( $email_exists && $email_exists !== $current_user->ID ) {
				$errors[] = __( 'This email address is already in use by another user.', 'fictopolis' );
			}
		}

		// Validate bio length
		if ( ! empty( $description ) && strlen( $description ) > 5000 ) {
			$errors[] = __( 'Biographical info must be less than 5000 characters.', 'fictopolis' );
		}

		// Change the password only when a new one was typed.
		// Not unslashed, because WordPress also saves and checks passwords with the slashes.
		$new_password = isset( $_POST['fictop_new_password'] ) ? (string) $_POST['fictop_new_password'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Cleaning a password would change it, and WordPress also saves it with the slashes.
		if ( '' !== $new_password ) {
			$current_password = isset( $_POST['fictop_current_password'] ) ? trim( (string) $_POST['fictop_current_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Cleaning a password would change it, and WordPress also saves it with the slashes.
			$repeated         = isset( $_POST['fictop_new_password_repeat'] ) ? (string) $_POST['fictop_new_password_repeat'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Cleaning a password would change it, and WordPress also saves it with the slashes.
			$password_error   = wp_check_password( $current_password, $current_user->user_pass, $current_user->ID )
				? Fictop_Account_Pages::get_password_error( $new_password, $repeated )
				: __( 'The current password is not correct.', 'fictopolis' );
			if ( '' !== $password_error ) {
				$errors[] = $password_error;
			}
		}

		// If errors, store and redirect back
		if ( ! empty( $errors ) ) {
			set_transient( 'fictop_profile_errors_' . $current_user->ID, $errors, 60 );

			// Check if AJAX request
			$is_ajax = ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && sanitize_key( $_SERVER['HTTP_X_REQUESTED_WITH'] ) === 'xmlhttprequest';

			if ( $is_ajax ) {
				wp_send_json_error(
					array(
						'message' => implode( ' ', $errors ),
					)
				);
			} else {
				wp_safe_redirect( self::get_return_url() );
				exit;
			}
		}

		// Update user using native WordPress function
		$user_data = array(
			'ID'           => $current_user->ID,
			'display_name' => $display_name,  // Native WP field
			'user_email'   => $user_email,    // Native WP field
			'user_url'     => $user_url,      // Native WP field
			'description'  => $description,   // Native WP field (bio)
		);

		// Update user profile
		$user_data = wp_slash( $user_data );
		if ( '' !== $new_password ) {
			$user_data['user_pass'] = $new_password;
		}
		$updated = wp_update_user( $user_data );

		if ( is_wp_error( $updated ) ) {
			$errors[] = $updated->get_error_message();
			set_transient( 'fictop_profile_errors_' . $current_user->ID, $errors, 60 );

			// Check if AJAX request
			$is_ajax = ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && sanitize_key( $_SERVER['HTTP_X_REQUESTED_WITH'] ) === 'xmlhttprequest';

			if ( $is_ajax ) {
				wp_send_json_error(
					array(
						'message' => $updated->get_error_message(),
					)
				);
			} else {
				wp_safe_redirect( self::get_return_url() );
				exit;
			}
		}

		// Update custom avatar URL (non-native field)
		if ( ! empty( $avatar_url ) ) {
			update_user_meta( $current_user->ID, '_fictop_avatar_url', $avatar_url );
			if ( $avatar_attachment_id ) {
				update_user_meta( $current_user->ID, '_fictop_avatar_attachment_id', $avatar_attachment_id );
			}
		} else {
			delete_user_meta( $current_user->ID, '_fictop_avatar_url' );
			delete_user_meta( $current_user->ID, '_fictop_avatar_attachment_id' );
		}

		// Whether other people may put the stories of this user in collections.
		if ( isset( $_POST['fictop_collections_choice'] ) ) {
			if ( empty( $_POST['fictop_no_collections'] ) ) {
				delete_user_meta( $current_user->ID, Fictop_Collections::OPT_OUT_META );
			} else {
				update_user_meta( $current_user->ID, Fictop_Collections::OPT_OUT_META, 1 );
			}
		}

		// Whether others see what this user follows and their favorites.
		if ( empty( $_POST['fictop_public_favorites'] ) ) {
			delete_user_meta( $current_user->ID, Fictop_Follows::PUBLIC_META );
		} else {
			update_user_meta( $current_user->ID, Fictop_Follows::PUBLIC_META, 1 );
		}

		// Clear any cached user data
		clean_user_cache( $current_user->ID );

		// Check if this is an AJAX request
		$is_ajax = ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && sanitize_key( $_SERVER['HTTP_X_REQUESTED_WITH'] ) === 'xmlhttprequest';

		if ( $is_ajax ) {
			wp_send_json_success(
				array(
					'message' => __( 'Profile updated successfully!', 'fictopolis' ),
				)
			);
		} else {
			// Regular form submission - redirect to profile view page.
			// Do NOT use wp_get_referer() here: the referer is the edit URL (?action=edit)
			// and WordPress may not resolve the rewrite rules for that URL after a POST
			// redirect, causing it to fall back to the native WP author archive.
			Fictop_Flash_Messages::add_message( 'success', __( 'Profile updated successfully!', 'fictopolis' ) );
			$profile_url = function_exists( 'fictop_get_user_profile_url' )
				? fictop_get_user_profile_url( $current_user->ID )
				: home_url();
			wp_safe_redirect( $profile_url );
			exit;
		}
	}

	/**
	 * Get the page to go back to after a request
	 *
	 * @return string
	 */
	private static function get_return_url() {
		$referer = wp_get_raw_referer();

		return $referer ? $referer : home_url();
	}
}
