<?php
/**
 * Media Cleanup Class
 *
 * Deletes images that people uploaded in the forms of this plugin and that
 * nothing uses any more. It never touches other images of the site.
 *
 * @package FanfictionManager
 * @since 2.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Media_Cleanup
 *
 * Schedules and runs media cleanup tasks.
 *
 * @since 2.0.0
 */
class Fanfic_Media_Cleanup {

	/**
	 * Cron hook name
	 *
	 * @var string
	 */
	const CRON_HOOK = 'fanfic_cleanup_orphaned_media';

	/**
	 * Continuation hook name.
	 *
	 * @var string
	 */
	const CONTINUATION_HOOK = 'fanfic_cleanup_orphaned_media_continue';

	/**
	 * Daily start offset from cron_hour (minutes).
	 *
	 * @var int
	 */
	const CRON_OFFSET_MINUTES = 20;

	/**
	 * Post meta of the images uploaded in the forms of this plugin.
	 *
	 * Images without it, such as logos and images of blog posts, are never deleted.
	 */
	const UPLOAD_META = '_fanfic_upload';

	/**
	 * Seconds before an unused image is deleted, because its form may not be saved yet.
	 */
	const MIN_AGE = DAY_IN_SECONDS;

	/**
	 * Batch size per query.
	 *
	 * @var int
	 */
	const BATCH_SIZE = 200;

	/**
	 * Max runtime per request.
	 *
	 * @var int
	 */
	const MAX_RUNTIME_SECONDS = 45;

	/**
	 * Lock transient key.
	 *
	 * @var string
	 */
	const LOCK_KEY = 'fanfic_lock_media_cleanup';

	/**
	 * State option key.
	 *
	 * @var string
	 */
	const STATE_OPTION = 'fanfic_media_cleanup_state';

	/**
	 * Initialize media cleanup hooks
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'start_cleanup_run' ) );
		add_action( self::CONTINUATION_HOOK, array( __CLASS__, 'run_cleanup_batch' ) );
		add_action( 'fanfic_daily_maintenance', array( __CLASS__, 'start_cleanup_run' ) );
		add_action( 'update_option_fanfic_settings', array( __CLASS__, 'reschedule_on_settings_change' ), 10, 2 );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			self::schedule_cron();
		}
	}

	/**
	 * Schedule daily cleanup
	 *
	 * @since 2.0.0
	 * @return bool True if scheduled, false otherwise.
	 */
	public static function schedule_cron() {
		$cron_hour = Fanfic_Settings::get_setting( 'cron_hour', 3 );
		$next_run = self::calculate_next_run_time( $cron_hour, self::CRON_OFFSET_MINUTES );
		return wp_schedule_event( $next_run, 'daily', self::CRON_HOOK );
	}

	/**
	 * Unschedule daily cleanup
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function unschedule_cron() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
		wp_clear_scheduled_hook( self::CONTINUATION_HOOK );
	}

	/**
	 * Re-schedule cron when settings change
	 *
	 * @since 2.0.0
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

		self::unschedule_cron();
		self::schedule_cron();
	}

	/**
	 * Calculate next run time based on the cron hour setting.
	 *
	 * @since 2.0.0
	 * @param int $cron_hour Hour (0-23).
	 * @return int Timestamp for next run.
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
	 * Delete the uploaded images that nothing uses.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function cleanup_orphaned_media() {
		return self::start_cleanup_run();
	}

	/**
	 * Start a new cleanup cycle.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public static function start_cleanup_run() {
		wp_clear_scheduled_hook( self::CONTINUATION_HOOK );
		update_option(
			self::STATE_OPTION,
			array(
				'last_attachment_id' => 0,
			),
			false
		);

		return self::run_cleanup_batch();
	}

	/**
	 * Run one resumable cleanup worker batch.
	 *
	 * @since 2.0.0
	 * @return array{processed:int,deleted:int}
	 */
	public static function run_cleanup_batch() {
		$result = array(
			'processed' => 0,
			'deleted'   => 0,
		);

		if ( ! self::acquire_lock() ) {
			return $result;
		}

		$state = get_option( self::STATE_OPTION, array( 'last_attachment_id' => 0 ) );
		$last_attachment_id = isset( $state['last_attachment_id'] ) ? max( 0, absint( $state['last_attachment_id'] ) ) : 0;
		$start = microtime( true );
		$time_budget = self::get_time_budget_seconds();
		$has_more = false;
		$timed_out = false;

		do {
			$attachments = self::get_attachment_batch( $last_attachment_id, self::BATCH_SIZE );
			if ( empty( $attachments ) ) {
				$has_more = false;
				break;
			}

			foreach ( $attachments as $attachment_id ) {
				$attachment_id = absint( $attachment_id );
				if ( ! $attachment_id ) {
					continue;
				}

				$last_attachment_id = max( $last_attachment_id, $attachment_id );
				$result['processed']++;

				if ( ! self::is_attachment_used( $attachment_id ) ) {
					if ( wp_delete_attachment( $attachment_id, true ) ) {
						$result['deleted']++;
					}
				}

				if ( microtime( true ) - $start >= $time_budget ) {
					$timed_out = true;
					break;
				}
			}

			if ( $timed_out ) {
				$has_more = true;
				break;
			}

			$has_more = count( $attachments ) === self::BATCH_SIZE;
		} while ( $has_more );

		if ( $has_more ) {
			update_option( self::STATE_OPTION, array( 'last_attachment_id' => $last_attachment_id ), false );
			self::schedule_continuation();
		} else {
			delete_option( self::STATE_OPTION );
			wp_clear_scheduled_hook( self::CONTINUATION_HOOK );
		}

		self::release_lock();

		if ( $result['deleted'] > 0 ) {
			error_log( sprintf( 'Fanfic Cleanup: Deleted %d unreferenced image attachments.', $result['deleted'] ) );
		}

		return $result;
	}

	/**
	 * Get one attachment batch by ascending ID.
	 *
	 * @since 2.0.0
	 * @param int $after_id Last processed attachment ID.
	 * @param int $limit Batch size.
	 * @return int[] Attachment IDs.
	 */
	private static function get_attachment_batch( $after_id, $limit ) {
		global $wpdb;

		$after_id = max( 0, absint( $after_id ) );
		$limit = max( 1, absint( $limit ) );

		$sql = $wpdb->prepare(
			"SELECT DISTINCT p.ID
			FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
			WHERE p.ID > %d
				AND p.post_type = 'attachment'
				AND p.post_mime_type LIKE %s
				AND p.post_date_gmt < %s
			ORDER BY p.ID ASC
			LIMIT %d",
			self::UPLOAD_META,
			$after_id,
			'image/%',
			gmdate( 'Y-m-d H:i:s', time() - self::MIN_AGE ),
			$limit
		);

		$rows = $wpdb->get_col( $sql );
		return is_array( $rows ) ? array_map( 'absint', $rows ) : array();
	}

	/**
	 * Check whether anything on the site uses an image.
	 *
	 * @since 2.15.0
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	private static function is_attachment_used( $attachment_id ) {
		global $wpdb;

		$file = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
		if ( '' === $file ) {
			return true;
		}

		// Covers and chapter images are most of the cases, and this query is fast.
		$is_used = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->postmeta}
				WHERE ( meta_key IN ( '_fanfic_featured_image', '_fanfic_chapter_image_url' ) AND meta_value = %s )
					OR ( meta_key = '_thumbnail_id' AND meta_value = %s )
				LIMIT 1",
				(string) wp_get_attachment_url( $attachment_id ),
				(string) $attachment_id
			)
		);
		if ( $is_used ) {
			return true;
		}

		// Without the extension, so that it also finds the smaller sizes, such as cover-150x150.webp.
		$path = '%' . $wpdb->esc_like( '/' . preg_replace( '/\.[^.\/]+$/', '', $file ) ) . '%';

		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->posts} WHERE ID <> %d AND ( post_content LIKE %s OR post_excerpt LIKE %s )
				UNION ALL SELECT 1 FROM {$wpdb->postmeta} WHERE post_id <> %d AND meta_value LIKE %s
				UNION ALL SELECT 1 FROM {$wpdb->usermeta} WHERE meta_value LIKE %s
				LIMIT 1",
				$attachment_id,
				$path,
				$path,
				$attachment_id,
				$path,
				$path
			)
		);
	}

	/**
	 * Schedule continuation soon.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	private static function schedule_continuation() {
		if ( ! wp_next_scheduled( self::CONTINUATION_HOOK ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CONTINUATION_HOOK );
		}
	}

	/**
	 * Acquire run lock.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	private static function acquire_lock() {
		if ( get_transient( self::LOCK_KEY ) ) {
			return false;
		}

		set_transient( self::LOCK_KEY, 1, self::MAX_RUNTIME_SECONDS + 120 );
		return true;
	}

	/**
	 * Release run lock.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	private static function release_lock() {
		delete_transient( self::LOCK_KEY );
	}

	/**
	 * Get safe worker budget based on server max_execution_time.
	 *
	 * @since 2.0.0
	 * @return int Seconds.
	 */
	private static function get_time_budget_seconds() {
		$budget = self::MAX_RUNTIME_SECONDS;
		$max_exec = (int) ini_get( 'max_execution_time' );
		if ( $max_exec > 0 ) {
			$budget = max( 10, min( $budget, $max_exec - 5 ) );
		}
		return $budget;
	}
}
