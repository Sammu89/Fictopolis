<?php
/**
 * Notifications Core System Class
 *
 * Handles all notification functionality including creating, reading,
 * marking as read, and deleting notifications.
 *
 * @package FanfictionManager
 * @subpackage Notifications
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Notifications
 *
 * Core notification system for in-app and email notifications.
 *
 * @since 1.0.0
 */
class Fanfic_Notifications {

	/**
	 * Notification type constants
	 */
	const TYPE_NEW_COMMENT = 'new_comment';
	const TYPE_NEW_CHAPTER = 'new_chapter';
	const TYPE_NEW_STORY = 'new_story';
	const TYPE_COMMENT_REPLY = 'comment_reply';
	const TYPE_STORY_UPDATE = 'story_update';
	const TYPE_COAUTHOR_INVITE = 'coauthor_invite';
	const TYPE_COAUTHOR_ACCEPTED = 'coauthor_accepted';
	const TYPE_COAUTHOR_REFUSED = 'coauthor_refused';
	const TYPE_COAUTHOR_REMOVED = 'coauthor_removed';
	const TYPE_COAUTHOR_DISABLED = 'coauthor_disabled';
	const TYPE_COAUTHOR_ENABLED = 'coauthor_enabled';
	const TYPE_SERIES_INVITE = 'series_invite';
	const TYPE_SERIES_UPDATE = 'series_update';
	const TYPE_SERIES_STORY = 'series_story';
	const TYPE_CHAPTER_UPDATE = 'chapter_update';
	const TYPE_STORY_STATUS_CHANGE = 'story_status_change';
	const TYPE_USER_BANNED = 'user_banned';
	const TYPE_USER_UNBANNED = 'user_unbanned';
	const TYPE_MOD_CONTENT_BLOCKED = 'mod_content_blocked';
	const TYPE_MOD_MESSAGE_UNBLOCKED = 'mod_message_unblocked';
	const TYPE_MOD_MESSAGE_IGNORED = 'mod_message_ignored';
	const TYPE_MOD_MESSAGE_DELETED = 'mod_message_deleted';
	const TYPE_MOD_MESSAGE_REPLY = 'mod_message_reply';

	/**
	 * Cron hook that announces a story or chapter to its followers.
	 *
	 * @var string
	 */
	const ANNOUNCE_HOOK = 'fanfic_announce_to_followers';

	/**
	 * Post meta set once followers know about a story or chapter.
	 *
	 * Hiding and publishing it again does not announce it twice.
	 *
	 * @var string
	 */
	const ANNOUNCED_META = '_fanfic_announced';

	/**
	 * Post meta with the last story status followers know about.
	 *
	 * @var string
	 */
	const ANNOUNCED_STATUS_META = '_fanfic_announced_status';

	/**
	 * Cron continuation hook for old-notification cleanup.
	 *
	 * @var string
	 */
	const CLEANUP_CONTINUATION_HOOK = 'fanfic_cleanup_old_notifications_continue';

	/**
	 * Maximum number of rows allowed in the notifications table.
	 * When exceeded, the oldest rows are pruned during the daily cleanup.
	 *
	 * @var int
	 */
	const CLEANUP_MAX_ROWS = 50000;

	/**
	 * Cleanup batch size.
	 *
	 * @var int
	 */
	const CLEANUP_BATCH_SIZE = 200;

	/**
	 * Cleanup worker time limit.
	 *
	 * @var int
	 */
	const CLEANUP_MAX_RUNTIME_SECONDS = 45;

	/**
	 * Cleanup lock key.
	 *
	 * @var string
	 */
	const CLEANUP_LOCK_KEY = 'fanfic_lock_cleanup_old_notifications';

	/**
	 * Daily start offset from cron_hour (minutes).
	 *
	 * @var int
	 */
	const CLEANUP_CRON_OFFSET_MINUTES = 40;

	/**
	 * Initialize the notifications class
	 *
	 * Sets up WordPress hooks for notification functionality.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		// Register cron hooks
		add_action( 'fanfic_cleanup_old_notifications', array( __CLASS__, 'delete_old_notifications' ) );
		add_action( self::CLEANUP_CONTINUATION_HOOK, array( __CLASS__, 'delete_old_notifications' ) );
		add_action( 'update_option_fanfic_settings', array( __CLASS__, 'reschedule_on_settings_change' ), 10, 2 );

		// Schedule cron job on init if not already scheduled
		if ( ! wp_next_scheduled( 'fanfic_cleanup_old_notifications' ) ) {
			self::schedule_cleanup_cron();
		}

		// Hook into WordPress comment system
		add_action( 'wp_insert_comment', array( __CLASS__, 'handle_new_comment' ), 10, 2 );
		add_action( 'comment_unapproved_to_approved', array( __CLASS__, 'handle_approved_comment' ) );

		// Announce new and changed content to followers through WP-Cron
		add_action( self::ANNOUNCE_HOOK, array( __CLASS__, 'process_announcement' ), 10, 2 );
		add_action( 'fanfic_chapter_content_updated', array( __CLASS__, 'handle_chapter_content_updated' ) );

		// Hook into story and chapter publish
		add_action( 'transition_post_status', array( __CLASS__, 'handle_post_transition' ), 10, 3 );

		// Hook into story status changes
		add_action( 'set_object_terms', array( __CLASS__, 'handle_taxonomy_change' ), 10, 6 );
	}

	/**
	 * Create a new notification
	 *
	 * @since 1.0.0
	 * @param int    $user_id User ID to receive notification.
	 * @param string $type         Notification type (use class constants).
	 * @param string $message      Notification message.
	 * @param array  $data         Additional data (stored as JSON).
	 * @param bool   $persistent   Whether the notification is protected from automatic cleanup.
	 * @return int|false Notification ID on success, false on failure.
	 */
	public static function create_notification( $user_id, $type, $message, $data = array(), $persistent = false ) {
		global $wpdb;

		// Validate inputs
		$user_id = absint( $user_id );
		if ( ! $user_id || ! get_user_by( 'ID', $user_id ) ) {
			return false;
		}

		if ( ! array_key_exists( $type, self::get_notification_types() ) ) {
			return false;
		}

		$message     = sanitize_text_field( $message );
		$persistent  = ! empty( $persistent ) ? 1 : 0;

		// Encode data as JSON
		$data_json = ! empty( $data ) ? wp_json_encode( $data ) : null;

		// Insert notification
		$table_name = $wpdb->prefix . 'fanfic_notifications';
		$result = $wpdb->insert(
			$table_name,
			array(
				'user_id'       => $user_id,
				'type'          => $type,
				'message'       => $message,
				'data'          => $data_json,
				'is_read'       => 0,
				'is_persistent' => $persistent,
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%d', '%s' )
		);

		if ( ! $result ) {
			return false;
		}

		$notification_id = $wpdb->insert_id;

		// Fire action hook for extensibility
		do_action( 'fanfic_notification_created', $notification_id, $user_id, $type );

		return $notification_id;
	}

	/**
	 * Get user notifications
	 *
	 * @since 1.0.0
	 * @param int  $user_id      User ID.
	 * @param bool $unread_only  Only get unread notifications.
	 * @param int  $limit        Number of notifications to retrieve.
	 * @param int  $offset       Offset for pagination.
	 * @return array Array of notification objects.
	 */
	public static function get_user_notifications( $user_id, $unread_only = false, $limit = 20, $offset = 0 ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return array();
		}

		$table_name = $wpdb->prefix . 'fanfic_notifications';

		$sql = "SELECT * FROM {$table_name} WHERE user_id = %d";
		$params = array( $user_id );

		if ( $unread_only ) {
			$sql .= ' AND is_read = 0';
		}

		$sql .= ' ORDER BY created_at DESC';

		if ( $limit > 0 ) {
			$sql .= ' LIMIT %d OFFSET %d';
			$params[] = absint( $limit );
			$params[] = absint( $offset );
		}

		$notifications = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

		return $notifications ? $notifications : array();
	}

	/**
	 * Get unread notification count for user
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @return int Unread notification count.
	 */
	public static function get_unread_count( $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return 0;
		}

		$table_name = $wpdb->prefix . 'fanfic_notifications';

		$count = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$table_name} WHERE user_id = %d AND is_read = 0",
			$user_id
		) );

		return absint( $count );
	}

	/**
	 * Get total notification count for user
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @return int Total notification count.
	 */
	public static function get_total_count( $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return 0;
		}

		$table_name = $wpdb->prefix . 'fanfic_notifications';

		$count = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$table_name} WHERE user_id = %d",
			$user_id
		) );

		return absint( $count );
	}

	/**
	 * Mark a notification as read
	 *
	 * @since 1.0.0
	 * @param int $notification_id Notification ID.
	 * @param int $user_id         User ID (for verification).
	 * @return bool True on success, false on failure.
	 */
	public static function mark_as_read( $notification_id, $user_id ) {
		global $wpdb;

		$notification_id = absint( $notification_id );
		$user_id = absint( $user_id );

		if ( ! $notification_id || ! $user_id ) {
			return false;
		}

		$table_name = $wpdb->prefix . 'fanfic_notifications';

		// Verify notification belongs to user
		$notification = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table_name} WHERE id = %d AND user_id = %d",
			$notification_id,
			$user_id
		) );

		if ( ! $notification ) {
			return false;
		}

		// Update notification
		$result = $wpdb->update(
			$table_name,
			array( 'is_read' => 1 ),
			array( 'id' => $notification_id ),
			array( '%d' ),
			array( '%d' )
		);

		if ( false !== $result ) {
			// Fire action hook
			do_action( 'fanfic_notification_marked_read', $notification_id, $user_id );
			return true;
		}

		return false;
	}

	/**
	 * Mark all user notifications as read
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @return bool True on success, false on failure.
	 */
	public static function mark_all_as_read( $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return false;
		}

		$table_name = $wpdb->prefix . 'fanfic_notifications';

		$result = $wpdb->update(
			$table_name,
			array( 'is_read' => 1 ),
			array( 'user_id' => $user_id, 'is_read' => 0 ),
			array( '%d' ),
			array( '%d', '%d' )
		);

		if ( false !== $result ) {
			// Fire action hook
			do_action( 'fanfic_all_notifications_marked_read', $user_id );
			return true;
		}

		return false;
	}

	/**
	 * Delete a notification
	 *
	 * @since 1.0.0
	 * @param int $notification_id Notification ID.
	 * @param int $user_id         User ID (for verification).
	 * @return bool True on success, false on failure.
	 */
	public static function delete_notification( $notification_id, $user_id ) {
		global $wpdb;

		$notification_id = absint( $notification_id );
		$user_id = absint( $user_id );

		if ( ! $notification_id || ! $user_id ) {
			return false;
		}

		$table_name = $wpdb->prefix . 'fanfic_notifications';

		// Verify notification belongs to user
		$notification = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table_name} WHERE id = %d AND user_id = %d",
			$notification_id,
			$user_id
		) );

		if ( ! $notification ) {
			return false;
		}

		// Delete notification
		$result = $wpdb->delete(
			$table_name,
			array( 'id' => $notification_id ),
			array( '%d' )
		);

		if ( false !== $result ) {
			// Fire action hook
			do_action( 'fanfic_notification_deleted', $notification_id, $user_id );
			return true;
		}

		return false;
	}

	/**
	 * Delete all notifications of a given type that reference a specific story, for a specific user.
	 *
	 * Used to remove stale invite notifications after the user has responded.
	 *
	 * @since 1.0.0
	 * @param int    $user_id  User ID.
	 * @param string $type     Notification type constant value.
	 * @param int    $story_id Story ID to match inside the JSON data column.
	 * @return void
	 */
	public static function delete_notifications_by_type_and_story( $user_id, $type, $story_id ) {
		global $wpdb;

		$user_id  = absint( $user_id );
		$story_id = absint( $story_id );

		if ( ! $user_id || ! $story_id ) {
			return;
		}

		$table_name   = $wpdb->prefix . 'fanfic_notifications';
		$story_pattern = '%' . $wpdb->esc_like( '"story_id":' . $story_id ) . '%';

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE user_id = %d AND type = %s AND data LIKE %s",
				$user_id,
				$type,
				$story_pattern
			)
		);
	}

	/**
	 * Delete all user notifications
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @return bool True on success, false on failure.
	 */
	public static function delete_all_notifications( $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return false;
		}

		$table_name = $wpdb->prefix . 'fanfic_notifications';

		$result = $wpdb->delete(
			$table_name,
			array( 'user_id' => $user_id ),
			array( '%d' )
		);

		if ( false !== $result ) {
			// Fire action hook
			do_action( 'fanfic_all_notifications_deleted', $user_id );
			return true;
		}

		return false;
	}

	/**
	 * Delete all notifications for a user except invites.
	 *
	 * Used by the "Clear all" dashboard action. Preserves co-author and
	 * series invites because they require an explicit response from the user.
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @return int|false Number of rows deleted, or false on failure.
	 */
	public static function delete_clearable_notifications( $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return false;
		}

		$table_name = $wpdb->prefix . 'fanfic_notifications';

		$result = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE user_id = %d AND type NOT IN (%s, %s)",
				$user_id,
				self::TYPE_COAUTHOR_INVITE,
				self::TYPE_SERIES_INVITE
			)
		);

		return $result;
	}

	/**
	 * Delete oldest notifications when the table exceeds CLEANUP_MAX_ROWS.
	 *
	 * Called by cron job. Does nothing if the row count is within the limit.
	 *
	 * @since 1.0.0
	 * @return int Number of notifications deleted.
	 */
	public static function delete_old_notifications() {
		if ( ! self::acquire_cleanup_lock() ) {
			return 0;
		}

		global $wpdb;
		$table_name  = $wpdb->prefix . 'fanfic_notifications';
		$total_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" );

		if ( $total_count <= self::CLEANUP_MAX_ROWS ) {
			self::release_cleanup_lock();
			return 0;
		}

		$excess        = $total_count - self::CLEANUP_MAX_ROWS;
		$total_deleted = 0;
		$start         = microtime( true );
		$time_budget   = self::get_cleanup_time_budget_seconds();

		while ( $excess > 0 && ( microtime( true ) - $start ) < $time_budget ) {
			$batch         = min( self::CLEANUP_BATCH_SIZE, $excess );
			$deleted       = self::delete_oldest_notifications_batch( $batch );
			$total_deleted += $deleted;
			$excess        -= $deleted;

			if ( $deleted < $batch ) {
				// Fewer rows deleted than requested — nothing more to prune.
				$excess = 0;
			}
		}

		if ( $excess > 0 ) {
			// Ran out of time budget — schedule a continuation run.
			self::schedule_cleanup_continuation();
		} else {
			wp_clear_scheduled_hook( self::CLEANUP_CONTINUATION_HOOK );
		}

		self::release_cleanup_lock();

		if ( $total_deleted > 0 ) {
			error_log( sprintf( 'Fanfiction Manager: Pruned %d notifications (table exceeded %d row limit)', $total_deleted, self::CLEANUP_MAX_ROWS ) );
		}

		return $total_deleted;
	}

	/**
	 * Delete the oldest N notification rows by primary key order.
	 *
	 * @since 2.0.0
	 * @param int $limit Number of rows to delete.
	 * @return int Deleted row count.
	 */
	private static function delete_oldest_notifications_batch( $limit ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'fanfic_notifications';
		$limit      = max( 1, absint( $limit ) );

		$result = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE is_persistent = 0 ORDER BY id ASC LIMIT %d",
				$limit
			)
		);

		return $result ? $result : 0;
	}

	/**
	 * Schedule cleanup cron job
	 *
	 * Schedules daily cron job to delete old notifications.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function schedule_cleanup_cron() {
		// Get configured cron hour from settings (default: 3 AM)
		$settings = get_option( 'fanfic_settings', array() );
		$cron_hour = isset( $settings['cron_hour'] ) ? absint( $settings['cron_hour'] ) : 3;
		$cron_hour = min( 23, max( 0, $cron_hour ) );

		// Calculate next run time
		$next_run = self::calculate_next_run_time( $cron_hour, self::CLEANUP_CRON_OFFSET_MINUTES );

		// Schedule event
		wp_schedule_event( $next_run, 'daily', 'fanfic_cleanup_old_notifications' );
	}

	/**
	 * Unschedule cleanup cron job.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function unschedule_cleanup_cron() {
		wp_clear_scheduled_hook( 'fanfic_cleanup_old_notifications' );
		wp_clear_scheduled_hook( self::CLEANUP_CONTINUATION_HOOK );
	}

	/**
	 * Re-schedule cleanup cron when cron hour setting changes.
	 *
	 * @since 1.0.0
	 * @param array $old_value Previous settings.
	 * @param array $new_value New settings.
	 * @return void
	 */
	public static function reschedule_on_settings_change( $old_value, $new_value ) {
		$old_hour = isset( $old_value['cron_hour'] ) ? absint( $old_value['cron_hour'] ) : 3;
		$new_hour = isset( $new_value['cron_hour'] ) ? absint( $new_value['cron_hour'] ) : 3;

		if ( $old_hour === $new_hour ) {
			return;
		}

		self::unschedule_cleanup_cron();
		self::schedule_cleanup_cron();
	}

	/**
	 * Calculate next run time based on cron hour and offset.
	 *
	 * @since 2.0.0
	 * @param int $cron_hour Hour (0-23).
	 * @param int $offset_minutes Offset in minutes.
	 * @return int Timestamp.
	 */
	private static function calculate_next_run_time( $cron_hour, $offset_minutes = 0 ) {
		$cron_hour = min( 23, max( 0, absint( $cron_hour ) ) );
		$offset_minutes = max( 0, absint( $offset_minutes ) );

		$current_time = current_time( 'timestamp' );
		$today = date_i18n( 'Y-m-d', $current_time );
		$scheduled_time = strtotime( sprintf( '%s %02d:00:00', $today, $cron_hour ) );
		$scheduled_time = strtotime( '+' . $offset_minutes . ' minutes', $scheduled_time );

		if ( $scheduled_time <= $current_time ) {
			$scheduled_time = strtotime( '+1 day', $scheduled_time );
		}

		return $scheduled_time;
	}

	/**
	 * Schedule continuation worker.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	private static function schedule_cleanup_continuation() {
		if ( ! wp_next_scheduled( self::CLEANUP_CONTINUATION_HOOK ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CLEANUP_CONTINUATION_HOOK );
		}
	}

	/**
	 * Acquire cleanup lock.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	private static function acquire_cleanup_lock() {
		if ( get_transient( self::CLEANUP_LOCK_KEY ) ) {
			return false;
		}

		set_transient( self::CLEANUP_LOCK_KEY, 1, self::CLEANUP_MAX_RUNTIME_SECONDS + 120 );
		return true;
	}

	/**
	 * Release cleanup lock.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	private static function release_cleanup_lock() {
		delete_transient( self::CLEANUP_LOCK_KEY );
	}

	/**
	 * Get safe cleanup budget based on server max_execution_time.
	 *
	 * @since 2.0.0
	 * @return int Seconds.
	 */
	private static function get_cleanup_time_budget_seconds() {
		$budget = self::CLEANUP_MAX_RUNTIME_SECONDS;
		$max_exec = (int) ini_get( 'max_execution_time' );
		if ( $max_exec > 0 ) {
			$budget = max( 10, min( $budget, $max_exec - 5 ) );
		}
		return $budget;
	}

	/**
	 * Get notification types
	 *
	 * Returns array of all notification types with labels.
	 *
	 * @since 1.0.0
	 * @return array Notification types array.
	 */
	public static function get_notification_types() {
		return array(
			self::TYPE_NEW_COMMENT => __( 'New Comment', 'fanfiction-manager' ),
			self::TYPE_NEW_CHAPTER => __( 'New Chapter', 'fanfiction-manager' ),
			self::TYPE_NEW_STORY => __( 'New Story', 'fanfiction-manager' ),
			self::TYPE_COMMENT_REPLY => __( 'Comment Reply', 'fanfiction-manager' ),
			self::TYPE_STORY_UPDATE => __( 'Story Update', 'fanfiction-manager' ),
			self::TYPE_COAUTHOR_INVITE => __( 'Co-Author Invite', 'fanfiction-manager' ),
			self::TYPE_COAUTHOR_ACCEPTED => __( 'Co-Author Accepted', 'fanfiction-manager' ),
			self::TYPE_COAUTHOR_REFUSED => __( 'Co-Author Refused', 'fanfiction-manager' ),
			self::TYPE_COAUTHOR_REMOVED => __( 'Co-Author Removed', 'fanfiction-manager' ),
			self::TYPE_COAUTHOR_DISABLED => __( 'Co-Authors Disabled', 'fanfiction-manager' ),
			self::TYPE_COAUTHOR_ENABLED => __( 'Co-Authors Enabled', 'fanfiction-manager' ),
			self::TYPE_SERIES_INVITE => __( 'Series Invite', 'fanfiction-manager' ),
			self::TYPE_SERIES_UPDATE => __( 'Series Update', 'fanfiction-manager' ),
			self::TYPE_SERIES_STORY => __( 'New Story in a Series', 'fanfiction-manager' ),
			self::TYPE_CHAPTER_UPDATE => __( 'Chapter Update', 'fanfiction-manager' ),
			self::TYPE_STORY_STATUS_CHANGE => __( 'Story Status Change', 'fanfiction-manager' ),
			self::TYPE_USER_BANNED => __( 'Account Suspended', 'fanfiction-manager' ),
			self::TYPE_USER_UNBANNED => __( 'Account Reinstated', 'fanfiction-manager' ),
			self::TYPE_MOD_CONTENT_BLOCKED => __( 'Content Blocked', 'fanfiction-manager' ),
			self::TYPE_MOD_MESSAGE_UNBLOCKED => __( 'Content Unblocked', 'fanfiction-manager' ),
			self::TYPE_MOD_MESSAGE_IGNORED => __( 'Moderation Message Closed', 'fanfiction-manager' ),
			self::TYPE_MOD_MESSAGE_DELETED => __( 'Moderation Message Deleted', 'fanfiction-manager' ),
			self::TYPE_MOD_MESSAGE_REPLY => __( 'Moderation Reply', 'fanfiction-manager' ),
		);
	}

	/**
	 * Get relative time string
	 *
	 * Converts timestamp to relative time (e.g., "2 hours ago").
	 *
	 * @since 1.0.0
	 * @param string $timestamp MySQL timestamp.
	 * @return string Relative time string.
	 */
	public static function get_relative_time( $timestamp ) {
		$time_diff = current_time( 'timestamp' ) - strtotime( $timestamp );

		if ( $time_diff < 60 ) {
			return __( 'Just now', 'fanfiction-manager' );
		} elseif ( $time_diff < 3600 ) {
			$minutes = floor( $time_diff / 60 );
			return sprintf( _n( '%d minute ago', '%d minutes ago', $minutes, 'fanfiction-manager' ), $minutes );
		} elseif ( $time_diff < 86400 ) {
			$hours = floor( $time_diff / 3600 );
			return sprintf( _n( '%d hour ago', '%d hours ago', $hours, 'fanfiction-manager' ), $hours );
		} elseif ( $time_diff < 604800 ) {
			$days = floor( $time_diff / 86400 );
			return sprintf( _n( '%d day ago', '%d days ago', $days, 'fanfiction-manager' ), $days );
		} else {
			return date_i18n( get_option( 'date_format' ), strtotime( $timestamp ) );
		}
	}

	/**
	 * Batch create notifications for multiple users
	 *
	 * More efficient than looping create_notification() - uses single multi-row INSERT.
	 *
	 * @since 1.0.0
	 * @param array  $user_ids Array of user IDs to notify.
	 * @param string $type     Notification type.
	 * @param string $message  Notification message.
	 * @param array  $data     Additional data (stored as JSON).
	 * @return int Count of created notifications.
	 */
	public static function batch_create_notifications( $user_ids, $type, $message, $data = array() ) {
		global $wpdb;

		if ( empty( $user_ids ) || ! is_array( $user_ids ) ) {
			return 0;
		}

		// Validate type
		if ( ! array_key_exists( $type, self::get_notification_types() ) ) {
			return 0;
		}

		$message = sanitize_text_field( $message );
		$data_json = ! empty( $data ) ? wp_json_encode( $data ) : null;
		$created_at = current_time( 'mysql' );

		// Build multi-row INSERT query
		$table_name = $wpdb->prefix . 'fanfic_notifications';
		$values = array();
		$placeholders = array();

		foreach ( $user_ids as $user_id ) {
			$user_id = absint( $user_id );
			if ( ! $user_id || ! get_user_by( 'ID', $user_id ) || ! Fanfic_Notification_Preferences::should_create_inapp( $user_id, $type ) ) {
				continue;
			}

			$placeholders[] = '(%d, %s, %s, %s, 0, %s)';
			$values[] = $user_id;
			$values[] = $type;
			$values[] = $message;
			$values[] = $data_json;
			$values[] = $created_at;
		}

		if ( empty( $placeholders ) ) {
			return 0;
		}

		// Execute multi-row INSERT
		$sql = "INSERT INTO {$table_name} (user_id, type, message, data, is_read, created_at) VALUES " . implode( ', ', $placeholders );
		$result = $wpdb->query( $wpdb->prepare( $sql, $values ) );

		// Fire action hook
		do_action( 'fanfic_batch_notifications_created', $user_ids, $type );

		return $result ? $result : 0;
	}

	/**
	 * Check whether followers may be told about a story or chapter
	 *
	 * @since 2.7.0
	 * @param int $post_id Story or chapter ID.
	 * @return bool
	 */
	public static function can_announce( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status || fanfic_is_post_blocked( $post->ID ) ) {
			return false;
		}

		if ( 'fanfiction_story' === $post->post_type ) {
			return true;
		}

		return 'fanfiction_chapter' === $post->post_type && self::can_announce( $post->post_parent );
	}

	/**
	 * Schedule an announcement
	 *
	 * WP-Cron ignores a repeated announcement within 10 minutes.
	 *
	 * @since 2.7.0
	 * @param string $type    Notification type.
	 * @param int    $post_id Story or chapter ID.
	 * @return void
	 */
	private static function schedule_announcement( $type, $post_id ) {
		if ( self::can_announce( $post_id ) ) {
			wp_schedule_single_event( time(), self::ANNOUNCE_HOOK, array( $type, (int) $post_id ) );
		}
	}

	/**
	 * Notify and email the followers of a story or chapter
	 *
	 * WP-Cron action handler.
	 *
	 * @since 2.7.0
	 * @param string $type    Notification type.
	 * @param int    $post_id Story or chapter ID.
	 * @return void
	 */
	public static function process_announcement( $type, $post_id ) {
		if ( ! self::can_announce( $post_id ) ) {
			return;
		}

		$is_new = in_array( $type, array( self::TYPE_NEW_STORY, self::TYPE_NEW_CHAPTER ), true );
		if ( $is_new && get_post_meta( $post_id, self::ANNOUNCED_META, true ) ) {
			return;
		}

		$post      = get_post( $post_id );
		$story_id  = 'fanfiction_chapter' === $post->post_type ? (int) $post->post_parent : $post->ID;
		$author_id = (int) get_post_field( 'post_author', $story_id );
		$variables = Fanfic_Email_Queue::get_post_variables( $post );
		$user_ids  = Fanfic_Follows::get_author_follower_user_ids( $author_id );
		$data      = array(
			'story_id' => $story_id,
			'post_url' => $variables['chapter_url'],
		);

		if ( self::TYPE_NEW_STORY !== $type ) {
			$user_ids = array_merge( $user_ids, Fanfic_Follows::get_post_follower_user_ids( $story_id, $author_id ) );
		}

		switch ( $type ) {
			case self::TYPE_NEW_STORY:
				/* translators: 1: author name, 2: story title */
				$message = sprintf( __( '%1$s published a new story: "%2$s"', 'fanfiction-manager' ), $variables['author_name'], $variables['story_title'] );

				// The announcement covers the chapters the story already has.
				foreach ( self::get_unannounced_chapter_ids( $story_id ) as $chapter_id ) {
					update_post_meta( $chapter_id, self::ANNOUNCED_META, 1 );
				}
				break;

			case self::TYPE_NEW_CHAPTER:
				/* translators: 1: author name, 2: chapter label, 3: story title */
				$message = sprintf( __( '%1$s published %2$s in "%3$s"', 'fanfiction-manager' ), $variables['author_name'], $variables['chapter_title'], $variables['story_title'] );
				$data['chapter_id'] = $post_id;
				break;

			case self::TYPE_CHAPTER_UPDATE:
				/* translators: 1: chapter label, 2: story title */
				$message  = sprintf( __( '%1$s of "%2$s" has been updated', 'fanfiction-manager' ), $variables['chapter_title'], $variables['story_title'] );
				$user_ids = array_merge( $user_ids, Fanfic_Follows::get_post_follower_user_ids( $post_id, $author_id ) );
				$data['chapter_id'] = $post_id;
				break;

			case self::TYPE_STORY_STATUS_CHANGE:
				// The author may have put the previous status back.
				if ( get_post_meta( $post_id, self::ANNOUNCED_STATUS_META, true ) === $variables['story_status'] ) {
					return;
				}
				update_post_meta( $post_id, self::ANNOUNCED_STATUS_META, $variables['story_status'] );

				/* translators: 1: story title, 2: new status */
				$message = sprintf( __( '"%1$s" is now %2$s', 'fanfiction-manager' ), $variables['story_title'], $variables['story_status'] );
				break;

			default:
				return;
		}

		if ( $is_new ) {
			update_post_meta( $post_id, self::ANNOUNCED_META, 1 );
		}

		self::batch_create_notifications( array_unique( $user_ids ), $type, $message, $data );
		Fanfic_Email_Queue::schedule_announcement( $type, $post_id );
	}

	/**
	 * Get the published chapters of a story that followers do not know about
	 *
	 * @since 2.7.0
	 * @param int $story_id Story ID.
	 * @return array<int>
	 */
	private static function get_unannounced_chapter_ids( $story_id ) {
		return get_posts(
			array(
				'post_type'      => 'fanfiction_chapter',
				'post_parent'    => $story_id,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'meta_query'     => array(
					array(
						'key'     => self::ANNOUNCED_META,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
	}

	/**
	 * Create comment notification
	 *
	 * Notifies post author when comment is posted.
	 *
	 * @since 1.0.0
	 * @param int $comment_id Comment ID.
	 * @return int|false Notification ID on success, false on failure.
	 */
	public static function create_comment_notification( $comment_id ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment ) {
			return false;
		}

		$post = get_post( $comment->comment_post_ID );
		if ( ! $post ) {
			return false;
		}

		$post_title = wp_specialchars_decode( $post->post_title, ENT_QUOTES );

		$commenter = get_userdata( $comment->user_id );
		$commenter_name = $commenter ? $commenter->display_name : $comment->comment_author;

		$data = array(
			'comment_id'     => $comment_id,
			'post_id'        => $post->ID,
			'post_title'     => $post->post_title,
			'commenter_name' => $commenter_name,
			'comment_text'   => wp_trim_words( $comment->comment_content, 20 ),
			'post_url'       => get_comment_link( $comment ),
		);

		$email_variables                 = Fanfic_Email_Queue::get_post_variables( $post );
		$email_variables['author_name']  = $commenter_name;
		$email_variables['comment_text'] = wp_trim_words( $comment->comment_content, 50 );
		$email_variables['chapter_url']  = $data['post_url'];

		$notified_users = array();

		// 1. If this is a reply to another comment, notify the parent comment author
		if ( $comment->comment_parent > 0 ) {
			$parent_comment = get_comment( $comment->comment_parent );
			if ( $parent_comment && $parent_comment->user_id > 0 ) {
				// Don't notify if replying to own comment
				if ( $parent_comment->user_id != $comment->user_id ) {
					$reply_message = sprintf(
						/* translators: 1: commenter name, 2: post title */
						__( '%1$s replied to your comment on "%2$s"', 'fanfiction-manager' ),
						$commenter_name,
						$post_title
					);

					self::notify_about_comment( (int) $parent_comment->user_id, self::TYPE_COMMENT_REPLY, $reply_message, $data, $email_variables );

					$notified_users[] = (int) $parent_comment->user_id;
				}
			}
		}

		// 2. Notify the post author (story/chapter author) of ALL comments on their content
		// Don't notify author of their own comments
		// Don't notify if already notified as parent comment author
		if ( $post->post_author > 0 && $post->post_author != $comment->user_id && ! in_array( (int) $post->post_author, $notified_users, true ) ) {
			$author_message = sprintf(
				/* translators: 1: commenter name, 2: post title */
				__( '%1$s commented on "%2$s"', 'fanfiction-manager' ),
				$commenter_name,
				$post_title
			);

			self::notify_about_comment( (int) $post->post_author, self::TYPE_NEW_COMMENT, $author_message, $data, $email_variables );
		}

		return true;
	}

	/**
	 * Notify and email one user about a comment, as their settings allow
	 *
	 * @since 2.7.0
	 * @param int    $user_id         User ID.
	 * @param string $type            Notification type.
	 * @param string $message         Notification message.
	 * @param array  $data            Notification data.
	 * @param array  $email_variables Email template variables.
	 * @return void
	 */
	private static function notify_about_comment( $user_id, $type, $message, $data, $email_variables ) {
		if ( Fanfic_Notification_Preferences::should_create_inapp( $user_id, $type ) ) {
			self::create_notification( $user_id, $type, $message, $data );
		}

		if ( Fanfic_Notification_Preferences::should_send_comment_email( $user_id ) ) {
			Fanfic_Email_Sender::queue_email( $user_id, $type, $email_variables );
		}
	}

	/**
	 * Handle new comment
	 *
	 * WordPress hook handler for wp_insert_comment. A comment that waits for
	 * moderation is notified when it is approved.
	 *
	 * @since 1.0.0
	 * @param int        $comment_id Comment ID.
	 * @param WP_Comment $comment    Comment object.
	 * @return void
	 */
	public static function handle_new_comment( $comment_id, $comment ) {
		if ( '1' === (string) $comment->comment_approved ) {
			self::handle_approved_comment( $comment );
		}
	}

	/**
	 * Handle a comment that became public
	 *
	 * @since 2.7.0
	 * @param WP_Comment $comment Comment object.
	 * @return void
	 */
	public static function handle_approved_comment( $comment ) {
		$post = get_post( $comment->comment_post_ID );
		if ( $post && in_array( $post->post_type, array( 'fanfiction_story', 'fanfiction_chapter' ), true ) ) {
			self::create_comment_notification( $comment->comment_ID );
		}
	}

	/**
	 * Handle post status transition
	 *
	 * Announces stories and chapters the first time readers can see them.
	 *
	 * @since 1.0.0
	 * @param string  $new_status New post status.
	 * @param string  $old_status Old post status.
	 * @param WP_Post $post       Post object.
	 * @return void
	 */
	public static function handle_post_transition( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}

		if ( 'fanfiction_chapter' === $post->post_type ) {
			self::schedule_announcement( self::TYPE_NEW_CHAPTER, $post->ID );
			return;
		}

		if ( 'fanfiction_story' !== $post->post_type ) {
			return;
		}

		if ( ! get_post_meta( $post->ID, self::ANNOUNCED_META, true ) ) {
			self::schedule_announcement( self::TYPE_NEW_STORY, $post->ID );
			return;
		}

		// Chapters published while the story was hidden.
		foreach ( self::get_unannounced_chapter_ids( $post->ID ) as $chapter_id ) {
			self::schedule_announcement( self::TYPE_NEW_CHAPTER, $chapter_id );
		}
	}

	/**
	 * Handle a significant change to a chapter's text
	 *
	 * @since 2.7.0
	 * @param int $chapter_id Chapter ID.
	 * @return void
	 */
	public static function handle_chapter_content_updated( $chapter_id ) {
		if ( get_post_meta( $chapter_id, self::ANNOUNCED_META, true ) ) {
			self::schedule_announcement( self::TYPE_CHAPTER_UPDATE, $chapter_id );
		}
	}

	/**
	 * Handle story status changes
	 *
	 * @since 1.0.16
	 * @param int    $object_id  Object ID (post ID).
	 * @param array  $terms      Term IDs being set.
	 * @param array  $tt_ids     Term taxonomy IDs.
	 * @param string $taxonomy   Taxonomy slug.
	 * @param bool   $append     Whether to append or replace terms.
	 * @param array  $old_tt_ids Old term taxonomy IDs.
	 * @return void
	 */
	public static function handle_taxonomy_change( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
		if ( 'fanfiction_status' !== $taxonomy || empty( $old_tt_ids ) || empty( $tt_ids ) ) {
			return;
		}

		if ( array_map( 'intval', $tt_ids ) === array_map( 'intval', $old_tt_ids ) || ! get_post_meta( $object_id, self::ANNOUNCED_META, true ) ) {
			return;
		}

		if ( metadata_exists( 'post', $object_id, self::ANNOUNCED_STATUS_META ) ) {
			self::schedule_announcement( self::TYPE_STORY_STATUS_CHANGE, $object_id );
			return;
		}

		$old_names = array();
		foreach ( $old_tt_ids as $tt_id ) {
			$term = get_term_by( 'term_taxonomy_id', $tt_id );
			if ( $term ) {
				$old_names[] = $term->name;
			}
		}

		update_post_meta( $object_id, self::ANNOUNCED_STATUS_META, implode( ', ', $old_names ) );
		self::schedule_announcement( self::TYPE_STORY_STATUS_CHANGE, $object_id );
	}
}
