<?php
/**
 * Rate Limiting Class
 *
 * Prevents spam and abuse via rate limiting on AJAX endpoints and user actions.
 * Uses WordPress transients for storage with fallback to database.
 *
 * @package Fictopolis
 * @since 1.0.15
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Rate_Limit
 *
 * Provides comprehensive rate limiting functionality including:
 * - Per-user and per-IP rate limiting
 * - Configurable limits per action
 * - Suspicious activity detection
 * - Automatic cleanup of expired limits
 *
 * @since 1.0.15
 */
class Fictop_Rate_Limit {

	/**
	 * How many times the per-visitor limit one network may use.
	 *
	 * @since 2.6.0
	 */
	const NETWORK_LIMIT_FACTOR = 5;

	/**
	 * Default rate limits per action (requests per window)
	 *
	 * @var array
	 */
	private static $default_limits = array(
		'rate'                      => array(
			'limit'  => 10,
			'window' => 60,
		),      // 10 ratings per minute
		'like'                      => array(
			'limit'  => 10,
			'window' => 60,
		),      // 10 likes per minute
		'follow'                    => array(
			'limit'  => 5,
			'window' => 60,
		),       // 5 follows per minute
		'subscribe'                 => array(
			'limit'  => 2,
			'window' => 60,
		),       // 2 subscriptions per minute
		'comment'                   => array(
			'limit'  => 5,
			'window' => 300,
		),      // 5 comments per 5 minutes
		'view'                      => array(
			'limit'  => 100,
			'window' => 60,
		),     // 100 views per minute
		'search'                    => array(
			'limit'  => 30,
			'window' => 60,
		),      // 30 searches per minute
		'ajax'                      => array(
			'limit'  => 60,
			'window' => 60,
		),      // 60 AJAX calls per minute
		'fictop_record_interaction' => array(
			'limit'  => 120,
			'window' => 60,
		), // 120 interaction writes per minute
	);

	/**
	 * Suspicious activity thresholds
	 *
	 * @var array
	 */
	private static $suspicious_thresholds = array(
		'rapid_actions'   => 20,  // More than 20 actions in 10 seconds
		'unique_actions'  => 5,   // More than 5 different action types in 10 seconds
		'failed_attempts' => 10,  // More than 10 rate-limited attempts in 5 minutes
	);

	/**
	 * Initialize rate limiting
	 *
	 * @since 1.0.15
	 * @return void
	 */
	public static function init() {
		// No initialization needed - uses transients
	}

	/**
	 * Check if identifier is rate limited for action
	 *
	 * @since 1.0.15
	 * @param string $identifier User ID or IP address.
	 * @param string $action     Action name (rate, like, follow, etc.).
	 * @param int    $limit      Optional. Override default limit.
	 * @param int    $window     Optional. Override default window (seconds).
	 * @return bool True if rate limited, false if allowed.
	 */
	public static function is_rate_limited( $identifier, $action, $limit = null, $window = null ) {
		// Get limits for action
		$limits = self::get_action_limits( $action );

		// Override with custom values if provided
		if ( null !== $limit ) {
			$limits['limit'] = absint( $limit );
		}
		if ( null !== $window ) {
			$limits['window'] = absint( $window );
		}

		// Get current counter
		$transient_key = self::get_transient_key( $identifier, $action );
		$counter       = get_transient( $transient_key );

		// If no counter exists, not limited
		if ( false === $counter ) {
			return false;
		}

		// Check if over limit
		return ( absint( $counter ) >= $limits['limit'] );
	}

	/**
	 * Increment rate limit counter
	 *
	 * @since 1.0.15
	 * @param string $identifier User ID or IP address.
	 * @param string $action     Action name.
	 * @param int    $window     Optional. Override default window (seconds).
	 * @return int New counter value.
	 */
	public static function increment_counter( $identifier, $action, $window = null ) {
		// Get window for action
		$limits = self::get_action_limits( $action );
		$window = ( null !== $window ) ? absint( $window ) : $limits['window'];

		// Get or create counter
		$transient_key = self::get_transient_key( $identifier, $action );
		$counter       = get_transient( $transient_key );

		if ( false === $counter ) {
			// Initialize counter
			$counter = 1;
		} else {
			// Increment counter
			$counter = absint( $counter ) + 1;
		}

		// Set transient with window expiration
		set_transient( $transient_key, $counter, $window );

		return $counter;
	}

	/**
	 * Get wait time until rate limit resets
	 *
	 * @since 1.0.15
	 * @param string $identifier User ID or IP address.
	 * @param string $action     Action name.
	 * @return int Seconds until reset (0 if not limited).
	 */
	public static function get_wait_time( $identifier, $action ) {
		$transient_key = self::get_transient_key( $identifier, $action );
		$timeout_key   = '_transient_timeout_' . $transient_key;

		$timeout = get_option( $timeout_key );

		if ( ! $timeout ) {
			return 0;
		}

		$wait_time = absint( $timeout ) - time();

		return max( 0, $wait_time );
	}

	/**
	 * Check for suspicious activity patterns
	 *
	 * @since 1.0.15
	 * @param string $identifier User ID or IP address.
	 * @param string $action     Current action.
	 * @return bool True if suspicious, false otherwise.
	 */
	public static function is_suspicious_activity( $identifier, $action ) {
		if ( ! self::should_track_suspicious_action( $action ) ) {
			return false;
		}

		// Track rapid actions (10 second window)
		$rapid_key   = self::get_transient_key( $identifier, 'rapid_check' );
		$rapid_count = get_transient( $rapid_key );

		if ( false === $rapid_count ) {
			set_transient( $rapid_key, 1, 10 );
			$rapid_count = 1;
		} else {
			$rapid_count = absint( $rapid_count ) + 1;
			set_transient( $rapid_key, $rapid_count, 10 );
		}

		// Check if too many rapid actions
		if ( $rapid_count > self::$suspicious_thresholds['rapid_actions'] ) {
			self::log_suspicious_activity( $identifier, 'rapid_actions', $rapid_count );
			return true;
		}

		// Track unique action types
		$actions_key  = self::get_transient_key( $identifier, 'action_types' );
		$action_types = get_transient( $actions_key );

		if ( false === $action_types ) {
			$action_types = array( $action );
		} elseif ( ! in_array( $action, $action_types, true ) ) {
				$action_types[] = $action;
		}

		set_transient( $actions_key, $action_types, 10 );

		// Check if too many unique actions
		if ( count( $action_types ) > self::$suspicious_thresholds['unique_actions'] ) {
			self::log_suspicious_activity( $identifier, 'unique_actions', count( $action_types ) );
			return true;
		}

		// Track failed rate limit attempts
		$failed_key   = self::get_transient_key( $identifier, 'failed_attempts' );
		$failed_count = get_transient( $failed_key );

		if ( self::is_rate_limited( $identifier, $action ) ) {
			if ( false === $failed_count ) {
				set_transient( $failed_key, 1, 300 ); // 5 minutes
				$failed_count = 1;
			} else {
				$failed_count = absint( $failed_count ) + 1;
				set_transient( $failed_key, $failed_count, 300 );

				if ( $failed_count > self::$suspicious_thresholds['failed_attempts'] ) {
					self::log_suspicious_activity( $identifier, 'failed_attempts', $failed_count );
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Determine whether an action should participate in suspicious-activity checks.
	 *
	 * Suspicious heuristics should focus on mutation/high-risk actions. Read-only
	 * and background fetch actions are rate-limited separately, but excluded here
	 * to avoid false positives during normal page activity.
	 *
	 * @since 2.2.1
	 * @param string $action Action name.
	 * @return bool
	 */
	private static function should_track_suspicious_action( $action ) {
		$action = sanitize_key( $action );

		$tracked_actions = array(
			// Canonical short action names.
			'rate',
			'like',
			'follow',
			'subscribe',
			'comment',
			'ajax',

			// AJAX endpoint names that mutate state.
			'fictop_toggle_follow',
			'fictop_subscribe_email',
			'fictop_record_interaction',
			'fictop_sync_interactions',
			'fictop_report_content',
			'fictop_delete_notification',
			'fictop_clear_all_notifications',
			'fictop_toggle_featured',
			'fictop_ajax_image_upload',
			'fictop_bulk_change_author',
			'fictop_bulk_apply_genre',
			'fictop_bulk_change_status',
		);

		return in_array( $action, $tracked_actions, true );
	}

	/**
	 * Log suspicious activity
	 *
	 * @since 1.0.15
	 * @param string $identifier User ID or IP address.
	 * @param string $type       Type of suspicious activity.
	 * @param int    $count      Count of suspicious actions.
	 * @return void
	 */
	private static function log_suspicious_activity( $identifier, $type, $count ) {
		$log = get_option( 'fictop_suspicious_activity', array() );

		$entry = array(
			'identifier' => $identifier,
			'type'       => $type,
			'count'      => $count,
			'timestamp'  => current_time( 'mysql' ),
			'ip'         => self::get_ip_address(),
			'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
		);

		array_unshift( $log, $entry );

		// Keep only last 100 entries
		if ( count( $log ) > 100 ) {
			$log = array_slice( $log, 0, 100 );
		}

		update_option( 'fictop_suspicious_activity', $log, false );

		/**
		 * Fires when suspicious activity is detected
		 *
		 * @since 1.0.15
		 *
		 * @param string $identifier Identifier (user ID or IP).
		 * @param string $type       Type of suspicious activity.
		 * @param int    $count      Count of actions.
		 */
		do_action( 'fictop_suspicious_activity_detected', $identifier, $type, $count );
	}

	/**
	 * Get action limits
	 *
	 * @since 1.0.15
	 * @param string $action Action name.
	 * @return array Limit and window.
	 */
	private static function get_action_limits( $action ) {
		// Check if custom limits are set
		$custom_limits = get_option( 'fictop_rate_limits', array() );

		if ( isset( $custom_limits[ $action ] ) ) {
			return $custom_limits[ $action ];
		}

		// Return default limits
		if ( isset( self::$default_limits[ $action ] ) ) {
			return self::$default_limits[ $action ];
		}

		// Fallback to generic limit
		return array(
			'limit'  => 10,
			'window' => 60,
		);
	}

	/**
	 * Generate transient key
	 *
	 * @since 1.0.15
	 * @param string $identifier User ID or IP address.
	 * @param string $action     Action name.
	 * @return string Transient key.
	 */
	private static function get_transient_key( $identifier, $action ) {
		$identifier = sanitize_key( $identifier );
		$action     = sanitize_key( $action );

		return 'fictop_rl_' . md5( $identifier . '_' . $action );
	}

	/**
	 * Get IP address
	 *
	 * Visitors can send any forwarding header, so those are only read when the
	 * connection comes from a proxy on the server's own network. Sites behind an
	 * external proxy that does not restore the address can use the filter.
	 *
	 * @since 1.0.15
	 * @return string IP address.
	 */
	public static function get_ip_address() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			$forwarded = '';
			if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
				// The last entry is the one the local proxy added itself.
				$entries   = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
				$forwarded = trim( end( $entries ) );
			} elseif ( ! empty( $_SERVER['HTTP_X_REAL_IP'] ) ) {
				$forwarded = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REAL_IP'] ) );
			}

			if ( filter_var( $forwarded, FILTER_VALIDATE_IP ) ) {
				$ip = $forwarded;
			}
		}

		/**
		 * Filters the visitor IP address.
		 *
		 * @since 2.6.0
		 *
		 * @param string $ip IP address.
		 */
		return (string) apply_filters( 'fictop_client_ip', $ip );
	}

	/**
	 * Get a key for the network an anonymous visitor connects from.
	 *
	 * IPv6 visitors control a whole /64 block, so it counts as one network.
	 *
	 * @since 2.6.0
	 * @return string Network key.
	 */
	private static function get_network_key() {
		$ip     = self::get_ip_address();
		$packed = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : $ip;
		if ( 16 === strlen( $packed ) ) {
			$packed = substr( $packed, 0, 8 );
		}

		return 'net_' . md5( $packed );
	}

	/**
	 * Count an anonymous request against its network.
	 *
	 * The anonymous ID comes from the browser and can be changed at will, so it
	 * cannot be the only limit. The allowance is larger because people share networks.
	 *
	 * @since 2.6.0
	 * @param string $action Action name.
	 * @return bool True when the network is over its limit.
	 */
	public static function is_network_rate_limited( $action ) {
		$limits  = self::get_action_limits( $action );
		$network = self::get_network_key();
		$bucket  = $action . '_' . floor( time() / max( 1, $limits['window'] ) );

		if ( self::is_rate_limited( $network, $bucket, $limits['limit'] * self::NETWORK_LIMIT_FACTOR ) ) {
			return true;
		}

		self::increment_counter( $network, $bucket, $limits['window'] );
		return false;
	}

	/**
	 * Whether reCAPTCHA said, in the last day, that a visitor is not a robot.
	 *
	 * @param string $anonymous_uuid Anonymous ID sent by the browser.
	 * @return bool
	 */
	public static function is_known_person( $anonymous_uuid ) {
		return '' !== $anonymous_uuid && (bool) get_transient( self::get_transient_key( self::get_network_key(), 'person_' . md5( $anonymous_uuid ) ) );
	}

	/**
	 * Remember for a day that a visitor is not a robot.
	 *
	 * @param string $anonymous_uuid Anonymous ID sent by the browser.
	 * @return void
	 */
	public static function remember_person( $anonymous_uuid ) {
		set_transient( self::get_transient_key( self::get_network_key(), 'person_' . md5( $anonymous_uuid ) ), 1, DAY_IN_SECONDS );
	}

	/**
	 * Check whether an anonymous visitor may vote on a chapter.
	 *
	 * The anonymous_votes_per_network setting caps how many different anonymous IDs
	 * per network can vote on the same chapter each day. An ID that already voted
	 * can still change its vote.
	 *
	 * @since 2.6.0
	 * @param int    $chapter_id     Chapter ID.
	 * @param string $anonymous_uuid Anonymous ID sent by the browser.
	 * @return bool
	 */
	public static function can_anonymous_vote( $chapter_id, $anonymous_uuid ) {
		$max_voters = absint( Fictop_Settings::get_setting( 'anonymous_votes_per_network', 3 ) );
		if ( 0 === $max_voters ) {
			return true;
		}

		$key    = self::get_transient_key( self::get_network_key(), 'vote_' . absint( $chapter_id ) );
		$voters = get_transient( $key );
		$voters = is_array( $voters ) ? $voters : array();
		$voter  = md5( $anonymous_uuid );

		if ( in_array( $voter, $voters, true ) ) {
			return true;
		}

		if ( count( $voters ) >= $max_voters ) {
			return false;
		}

		$voters[] = $voter;
		set_transient( $key, $voters, DAY_IN_SECONDS );
		return true;
	}
}
