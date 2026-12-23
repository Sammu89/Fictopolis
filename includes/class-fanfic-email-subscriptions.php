<?php
/**
 * Email Subscriptions System Class
 *
 * Manages email-only subscriptions for both logged-in and anonymous users.
 * Handles subscription creation, verification, unsubscribe, and token management.
 *
 * @package FanfictionManager
 * @subpackage EmailSubscriptions
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Email_Subscriptions
 *
 * Handles email subscription management for story, author and series updates.
 * Supports both anonymous users (email-only) and logged-in users.
 *
 * @since 1.0.0
 */
class Fanfic_Email_Subscriptions {

	/**
	 * How many confirmation emails one address may receive per day.
	 */
	const MAX_CONFIRMATIONS_PER_DAY = 10;

	/**
	 * Days until a subscription that nobody confirmed is deleted.
	 */
	const PENDING_DAYS = 7;

	/**
	 * Initialize the class
	 *
	 * Sets up WordPress hooks for email subscription functionality.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		// AJAX handlers are now registered in class-fanfic-ajax-handlers.php

		// Handle the links in the emails
		add_action( 'template_redirect', array( __CLASS__, 'handle_confirmation_link' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_unsubscribe_link' ) );

		add_action( Fanfic_Cron_Cleanup::CLEANUP_HOOK, array( __CLASS__, 'delete_expired_pending' ) );
	}

	/**
	 * Subscribe user to story, author or series
	 *
	 * The address receives an email with a link to confirm, because anyone can type
	 * the address of somebody else. Only a logged-in user's own address skips this.
	 * The answer never tells whether the address was already subscribed.
	 *
	 * @since 1.0.0
	 * @param string $email             Email address.
	 * @param int    $target_id         Story ID or Author ID.
	 * @param string $subscription_type Subscription type: 'story', 'author' or 'series'.
	 * @param string $source            Source of subscription: 'form', 'api', 'follow', etc.
	 * @return array|WP_Error Result array on success, WP_Error on failure.
	 */
	public static function subscribe( $email, $target_id, $subscription_type, $source = 'form' ) {
		global $wpdb;

		// Validate email
		$email = Fanfic_Input_Validation::sanitize_email_for_subscription( $email );
		if ( is_wp_error( $email ) ) {
			return $email;
		}

		// Validate target_id
		$target_id = absint( $target_id );
		if ( ! $target_id ) {
			return new WP_Error( 'invalid_target_id', __( 'Invalid target ID.', 'fanfiction-manager' ) );
		}

		// Validate subscription type
		$subscription_type = Fanfic_Input_Validation::validate_subscription_type( $subscription_type );
		if ( is_wp_error( $subscription_type ) ) {
			return $subscription_type;
		}

		$user         = wp_get_current_user();
		$is_own_email = $user->exists() && 0 === strcasecmp( $user->user_email, $email );
		$table_name   = $wpdb->prefix . 'fanfic_email_subscriptions';
		$existing     = self::get_subscription( $email, $target_id, $subscription_type );

		if ( ! $existing ) {
			$result = $wpdb->insert(
				$table_name,
				array(
					'email'             => $email,
					'target_id'         => $target_id,
					'subscription_type' => $subscription_type,
					'token'             => Fanfic_Input_Validation::generate_unsubscribe_token(),
					'verified'          => 0,
					'created_at'        => current_time( 'mysql' ),
				),
				array( '%s', '%d', '%s', '%s', '%d', '%s' )
			);

			if ( ! $result ) {
				return new WP_Error( 'subscription_failed', __( 'Failed to create subscription. Please try again.', 'fanfiction-manager' ) );
			}

			$existing = self::get_subscription( $email, $target_id, $subscription_type );
		}

		if ( $is_own_email ) {
			self::activate( $existing );

			return array(
				'status'  => 'success',
				'message' => __( 'You will now receive email updates.', 'fanfiction-manager' ),
			);
		}

		if ( ! $existing->verified ) {
			self::send_confirmation( $existing );
		}

		return array(
			'status'  => 'pending',
			'message' => __( 'If this address is not confirmed yet, we sent it an email. Open the link in it to receive the updates.', 'fanfiction-manager' ),
		);
	}

	/**
	 * Start sending updates to a subscription.
	 *
	 * @since 2.14.0
	 * @param object $subscription Subscription row.
	 * @return void
	 */
	private static function activate( $subscription ) {
		global $wpdb;

		if ( $subscription->verified ) {
			return;
		}

		$wpdb->update(
			$wpdb->prefix . 'fanfic_email_subscriptions',
			array( 'verified' => 1 ),
			array( 'id' => $subscription->id ),
			array( '%d' ),
			array( '%d' )
		);

		do_action( 'fanfic_email_subscribed', $subscription->email, (int) $subscription->target_id, $subscription->subscription_type );
	}

	/**
	 * Email the link that confirms a subscription.
	 *
	 * @since 2.14.0
	 * @param object $subscription Subscription row.
	 * @return bool Whether the email was sent.
	 */
	private static function send_confirmation( $subscription ) {
		// Nobody may use the site to fill the inbox of somebody else.
		$identifier = strtolower( $subscription->email );
		if ( Fanfic_Rate_Limit::is_rate_limited( $identifier, 'confirm_email', self::MAX_CONFIRMATIONS_PER_DAY, DAY_IN_SECONDS ) ) {
			return false;
		}
		Fanfic_Rate_Limit::increment_counter( $identifier, 'confirm_email', DAY_IN_SECONDS );

		$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$url       = add_query_arg(
			array(
				'action' => 'confirm_subscription',
				'email'  => rawurlencode( $subscription->email ),
				'token'  => $subscription->token,
			),
			home_url( '/' )
		);

		/* translators: %s: site name */
		$subject = sprintf( __( 'Confirm your email updates from %s', 'fanfiction-manager' ), $site_name );
		$body    = '<p>' . sprintf(
			/* translators: 1: story, series or author name, 2: site name */
			esc_html__( 'Someone, we hope you, asked for email updates about "%1$s" on %2$s.', 'fanfiction-manager' ),
			esc_html( self::get_target_name( $subscription ) ),
			esc_html( $site_name )
		) . '</p>';
		$body .= '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Yes, send me the updates', 'fanfiction-manager' ) . '</a></p>';
		$body .= '<p>' . esc_html__( 'If it was not you, ignore this email. You will not receive any updates.', 'fanfiction-manager' ) . '</p>';

		return Fanfic_Email_Sender::send_email( $subscription->email, $subject, $body );
	}

	/**
	 * Get the plain name of the story, series or author of a subscription.
	 *
	 * @since 2.14.0
	 * @param object $subscription Subscription row.
	 * @return string
	 */
	private static function get_target_name( $subscription ) {
		$name = 'author' === $subscription->subscription_type
			? get_the_author_meta( 'display_name', $subscription->target_id )
			: get_post_field( 'post_title', $subscription->target_id );

		return wp_specialchars_decode( (string) $name, ENT_QUOTES );
	}

	/**
	 * Handle the confirmation link from the email
	 *
	 * @since 2.14.0
	 * @return void
	 */
	public static function handle_confirmation_link() {
		global $wpdb;

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The token in the email is the proof.
		if ( ! isset( $_GET['action'], $_GET['email'], $_GET['token'] ) || 'confirm_subscription' !== $_GET['action'] ) {
			return;
		}

		$subscription = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}fanfic_email_subscriptions WHERE email = %s AND token = %s",
				sanitize_email( wp_unslash( $_GET['email'] ) ),
				sanitize_text_field( wp_unslash( $_GET['token'] ) )
			)
		);
		// phpcs:enable

		if ( ! $subscription ) {
			wp_die(
				esc_html__( 'This link is no longer valid. Follow the story again to receive a new one.', 'fanfiction-manager' ),
				esc_html__( 'Email updates', 'fanfiction-manager' ),
				array( 'response' => 404 )
			);
		}

		self::activate( $subscription );

		$is_author = 'author' === $subscription->subscription_type;
		wp_die(
			sprintf(
				/* translators: %s: story, series or author name */
				esc_html__( 'Confirmed. You will receive email updates about "%s".', 'fanfiction-manager' ),
				esc_html( self::get_target_name( $subscription ) )
			),
			esc_html__( 'Email updates', 'fanfiction-manager' ),
			array(
				'response'  => 200,
				'link_url'  => esc_url( $is_author ? fanfic_get_user_profile_url( (int) $subscription->target_id ) : get_permalink( $subscription->target_id ) ),
				'link_text' => esc_html__( 'Back to the site', 'fanfiction-manager' ),
			)
		);
	}

	/**
	 * Delete the subscriptions that nobody confirmed in time
	 *
	 * @since 2.14.0
	 * @return void
	 */
	public static function delete_expired_pending() {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}fanfic_email_subscriptions WHERE verified = 0 AND created_at < %s",
				gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - self::PENDING_DAYS * DAY_IN_SECONDS )
			)
		);
	}

	/**
	 * Subscribe from follow modal (streamlined for follow flow).
	 *
	 * Creates an email subscription from the follow modal.
	 *
	 * @since 1.8.0
	 * @param string $email    Email address.
	 * @param int    $target_id Target ID.
	 * @param string $subscription_type Subscription type: 'story', 'author' or 'series'.
	 * @return array|WP_Error Result array on success, WP_Error on failure.
	 */
	public static function subscribe_from_follow( $email, $target_id, $subscription_type = 'story' ) {
		return self::subscribe( $email, $target_id, $subscription_type, 'follow' );
	}

	/**
	 * Unsubscribe email from target
	 *
	 * @since 1.0.0
	 * @param string $email             Email address.
	 * @param int    $target_id         Story ID or Author ID.
	 * @param string $subscription_type Subscription type.
	 * @param string $token             Unsubscribe token for verification.
	 * @return true|WP_Error True on success, WP_Error on failure.
	 */
	public static function unsubscribe( $email, $target_id, $subscription_type, $token ) {
		global $wpdb;

		// Verify token
		$verification = Fanfic_Input_Validation::verify_unsubscribe_token( $token, $email, $target_id, $subscription_type );
		if ( is_wp_error( $verification ) ) {
			return $verification;
		}

		$table_name = $wpdb->prefix . 'fanfic_email_subscriptions';

		// Delete subscription
		$result = $wpdb->delete(
			$table_name,
			array(
				'email'             => $email,
				'target_id'         => $target_id,
				'subscription_type' => $subscription_type,
			),
			array( '%s', '%d', '%s' )
		);

		if ( false === $result ) {
			return new WP_Error( 'unsubscribe_failed', __( 'Failed to unsubscribe. Please try again.', 'fanfiction-manager' ) );
		}

		// Fire action hook
		do_action( 'fanfic_email_unsubscribed', $email, $target_id, $subscription_type );

		return true;
	}

	/**
	 * Unsubscribe email from a followed target during unfollow (no token required)
	 *
	 * Used when a user actively unfollows via the UI.
	 * Since this is an intentional user action (not an email link), no token is needed.
	 *
	 * @since 1.8.0
	 * @param string $email    Email address.
	 * @param int    $target_id Target ID.
	 * @param string $subscription_type Subscription type: 'story', 'author' or 'series'.
	 * @return bool True if a subscription was removed, false if none existed.
	 */
	public static function unsubscribe_on_unfollow( $email, $target_id, $subscription_type = 'story' ) {
		global $wpdb;

		$email             = sanitize_email( $email );
		$target_id         = absint( $target_id );
		$subscription_type = sanitize_key( $subscription_type );

		if ( ! is_email( $email ) || ! $target_id || ! in_array( $subscription_type, array( 'story', 'author', 'series' ), true ) ) {
			return false;
		}

		$table_name = $wpdb->prefix . 'fanfic_email_subscriptions';

		$result = $wpdb->delete(
			$table_name,
			array(
				'email'             => $email,
				'target_id'         => $target_id,
				'subscription_type' => $subscription_type,
			),
			array( '%s', '%d', '%s' )
		);

		if ( $result > 0 ) {
			do_action( 'fanfic_email_unsubscribed', $email, $target_id, $subscription_type );
			return true;
		}

		return false;
	}

	/**
	 * Unsubscribe all subscriptions for an email address
	 *
	 * @since 1.0.0
	 * @param string $email Email address.
	 * @param string $token Token for verification.
	 * @return int|WP_Error Count of deleted subscriptions on success, WP_Error on failure.
	 */
	public static function unsubscribe_all( $email, $token ) {
		global $wpdb;

		// Validate email
		$email = sanitize_email( $email );
		if ( empty( $email ) || ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'Invalid email address.', 'fanfiction-manager' ) );
		}

		// Validate token - check that at least one subscription exists with this token
		$token = sanitize_text_field( $token );
		if ( empty( $token ) ) {
			return new WP_Error( 'invalid_token', __( 'Invalid token.', 'fanfiction-manager' ) );
		}

		$table_name = $wpdb->prefix . 'fanfic_email_subscriptions';

		// Verify token matches any subscription for this email
		$valid_subscription = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$table_name} WHERE email = %s AND token = %s LIMIT 1",
			$email,
			$token
		) );

		if ( ! $valid_subscription ) {
			return new WP_Error( 'invalid_token', __( 'Invalid or expired token.', 'fanfiction-manager' ) );
		}

		// Delete all subscriptions for this email
		$result = $wpdb->delete(
			$table_name,
			array( 'email' => $email ),
			array( '%s' )
		);

		if ( false === $result ) {
			return new WP_Error( 'unsubscribe_all_failed', __( 'Failed to unsubscribe. Please try again.', 'fanfiction-manager' ) );
		}

		// Fire action hook
		do_action( 'fanfic_email_unsubscribed_all', $email, $result );

		return absint( $result );
	}

	/**
	 * Get subscriptions
	 *
	 * @since 1.0.0
	 * @param string $email             Email address (optional).
	 * @param int    $target_id         Target ID (optional).
	 * @param string $subscription_type Subscription type (optional).
	 * @return array Array of subscription objects.
	 */
	public static function get_subscriptions( $email = null, $target_id = null, $subscription_type = null ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'fanfic_email_subscriptions';
		$sql = "SELECT * FROM {$table_name} WHERE 1=1";
		$params = array();

		if ( $email ) {
			$sql .= ' AND email = %s';
			$params[] = sanitize_email( $email );
		}

		if ( $target_id ) {
			$sql .= ' AND target_id = %d';
			$params[] = absint( $target_id );
		}

		if ( $subscription_type ) {
			$sql .= ' AND subscription_type = %s';
			$params[] = sanitize_text_field( $subscription_type );
		}

		$sql .= ' ORDER BY created_at DESC';

		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}

		$subscriptions = $wpdb->get_results( $sql );

		return $subscriptions ? $subscriptions : array();
	}

	/**
	 * Get single subscription
	 *
	 * @since 1.0.0
	 * @param string $email             Email address.
	 * @param int    $target_id         Target ID.
	 * @param string $subscription_type Subscription type.
	 * @return object|null Subscription object or null.
	 */
	public static function get_subscription( $email, $target_id, $subscription_type ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'fanfic_email_subscriptions';

		$subscription = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table_name}
			WHERE email = %s AND target_id = %d AND subscription_type = %s
			LIMIT 1",
			sanitize_email( $email ),
			absint( $target_id ),
			sanitize_text_field( $subscription_type )
		) );

		return $subscription;
	}

	/**
	 * Get verified subscribers for a target
	 *
	 * @since 1.0.0
	 * @param int    $target_id         Target ID (story, author or series).
	 * @param string $subscription_type Subscription type: 'story', 'author' or 'series'.
	 * @return array Array of verified email addresses.
	 */
	public static function get_verified_subscribers( $target_id, $subscription_type = 'story' ) {
		global $wpdb;

		$target_id = absint( $target_id );
		if ( ! $target_id ) {
			return array();
		}

		$table_name = $wpdb->prefix . 'fanfic_email_subscriptions';

		$emails = $wpdb->get_col( $wpdb->prepare(
			"SELECT email FROM {$table_name}
			WHERE target_id = %d AND subscription_type = %s AND verified = 1
			ORDER BY created_at ASC",
			$target_id,
			sanitize_text_field( $subscription_type )
		) );

		return $emails ? $emails : array();
	}

	/**
	 * Handle unsubscribe link from email
	 *
	 * Processes unsubscribe actions from query parameters.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_unsubscribe_link() {
		// Check if unsubscribe action
		if ( ! isset( $_GET['action'] ) ) {
			return;
		}

		$action = sanitize_text_field( $_GET['action'] );

		// Handle global unsubscribe
		if ( 'unsubscribe_all' === $action ) {
			if ( ! isset( $_GET['email'] ) || ! isset( $_GET['token'] ) ) {
				wp_die( __( 'Invalid unsubscribe link.', 'fanfiction-manager' ) );
			}

			$email = sanitize_email( $_GET['email'] );
			$token = sanitize_text_field( $_GET['token'] );

			$result = self::unsubscribe_all( $email, $token );

			if ( is_wp_error( $result ) ) {
				wp_die( $result->get_error_message() );
			}

			wp_die( sprintf(
				/* translators: %d: number of subscriptions */
				__( 'Successfully unsubscribed from %d subscription(s).', 'fanfiction-manager' ),
				$result
			) );
		}

		// Handle single unsubscribe
		if ( 'unsubscribe' === $action ) {
			if ( ! isset( $_GET['email'] ) || ! isset( $_GET['token'] ) || ! isset( $_GET['target_id'] ) || ! isset( $_GET['type'] ) ) {
				wp_die( __( 'Invalid unsubscribe link.', 'fanfiction-manager' ) );
			}

			$email     = sanitize_email( $_GET['email'] );
			$token     = sanitize_text_field( $_GET['token'] );
			$target_id = absint( $_GET['target_id'] );
			$type      = sanitize_text_field( $_GET['type'] );

			$result = self::unsubscribe( $email, $target_id, $type, $token );

			if ( is_wp_error( $result ) ) {
				wp_die( $result->get_error_message() );
			}

			// Build a descriptive confirmation message.
			$story_name = '';
			if ( 'author' !== $type ) {
				$story = get_post( $target_id );
				if ( $story ) {
					$story_name = $story->post_title;
				}
			}

			if ( $story_name ) {
				$message = sprintf(
					/* translators: %s: story or series title */
					__( 'You will no longer receive email updates for "%s".', 'fanfiction-manager' ),
					$story_name
				);
			} else {
				$message = __( 'You have been successfully unsubscribed from email updates.', 'fanfiction-manager' );
			}

			wp_die( $message );
		}
	}

}
