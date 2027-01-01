<?php
/**
 * Featured Stories Class
 *
 * Manages the featured stories system: manual featuring by admins/moderators,
 * automatic featuring via a daily cron scoring formula, or both simultaneously.
 *
 * @package Fictopolis
 * @since 2.3.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Featured_Stories
 *
 * @since 2.3.0
 */
class Fictop_Featured_Stories {

	/**
	 * Cron hook name for auto-featuring.
	 *
	 * @var string
	 */
	const CRON_HOOK = 'fictop_auto_feature_stories';

	/**
	 * Post meta keys.
	 *
	 * @var string
	 */
	const META_IS_FEATURED    = 'fictop_is_featured';
	const META_FEATURED_TYPE  = 'fictop_featured_type';
	const META_FEATURED_SCORE = 'fictop_featured_score';
	const META_FEATURED_AT    = 'fictop_featured_at';

	/**
	 * Daily start offset in minutes from cron_hour.
	 * 20 minutes to avoid collision with status automation (10 min offset).
	 *
	 * @var int
	 */
	const CRON_OFFSET_MINUTES = 20;

	/**
	 * Base weights for the scoring formula.
	 *
	 * @var array
	 */
	const BASE_WEIGHTS = array(
		'comments' => 5,
		'ratings'  => 4,
		'likes'    => 3,
		'follows'  => 1,
		'views'    => 0.5,
	);

	/**
	 * Days that count as recent, how much the total of a story weighs next to them,
	 * and how many stories of the same author can be featured.
	 */
	const RECENT_DAYS    = 30;
	const TOTAL_WEIGHT   = 0.1;
	const MAX_PER_AUTHOR = 2;

	/**
	 * Initialize hooks.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_auto_featuring' ) );
		add_action( 'update_option_fictop_settings', array( __CLASS__, 'reschedule_on_settings_change' ), 10, 2 );

		$mode = Fictop_Settings::get_setting( 'featured_mode', 'manual' );
		if ( in_array( $mode, array( 'automatic', 'both' ), true ) ) {
			if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
				self::schedule_cron();
			}
		}
	}

	/**
	 * Schedule daily auto-featuring at configured cron hour + offset.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public static function schedule_cron() {
		$cron_hour = Fictop_Settings::get_setting( 'cron_hour', 3 );
		$next_run  = Fictop_Settings::get_next_daily_run( $cron_hour, self::CRON_OFFSET_MINUTES );
		return wp_schedule_event( $next_run, 'daily', self::CRON_HOOK );
	}

	/**
	 * Unschedule auto-featuring cron.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function unschedule_cron() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Re-schedule when settings change (cron hour or featured mode).
	 *
	 * @since 2.3.0
	 * @param array $old_value Previous settings.
	 * @param array $new_value New settings.
	 * @return void
	 */
	public static function reschedule_on_settings_change( $old_value, $new_value ) {
		$old_hour = isset( $old_value['cron_hour'] ) ? absint( $old_value['cron_hour'] ) : 3;
		$new_hour = isset( $new_value['cron_hour'] ) ? absint( $new_value['cron_hour'] ) : 3;
		$old_mode = isset( $old_value['featured_mode'] ) ? $old_value['featured_mode'] : 'manual';
		$new_mode = isset( $new_value['featured_mode'] ) ? $new_value['featured_mode'] : 'manual';

		$needs_cron = in_array( $new_mode, array( 'automatic', 'both' ), true );

		if ( ! $needs_cron ) {
			self::unschedule_cron();
			return;
		}

		if ( $old_hour !== $new_hour || $old_mode !== $new_mode ) {
			self::unschedule_cron();
			self::schedule_cron();
		}
	}


	/**
	 * Main cron entry: calculate scores, select top stories, update meta.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function run_auto_featuring() {
		$mode = Fictop_Settings::get_setting( 'featured_mode', 'manual' );
		if ( ! in_array( $mode, array( 'automatic', 'both' ), true ) ) {
			return;
		}

		$max_count = absint( Fictop_Settings::get_setting( 'featured_max_count', 6 ) );
		if ( $max_count < 1 ) {
			$max_count = 6;
		}

		// Calculate scores for all published stories.
		$scores = self::calculate_scores();
		if ( empty( $scores ) ) {
			return;
		}

		// In 'both' mode, manual picks stay forever and don't count toward the cap.
		$manual_ids = array();
		if ( 'both' === $mode ) {
			$manual_ids = self::get_manual_featured_ids();
		}

		// Select top stories excluding manual picks.
		$auto_ids = self::select_top_stories( $scores, $max_count, $manual_ids );

		// Get current auto-featured IDs.
		$current_auto = self::get_auto_featured_ids();

		// Remove auto-featured status from stories no longer in top list.
		$to_remove = array_diff( $current_auto, $auto_ids );
		foreach ( $to_remove as $story_id ) {
			delete_post_meta( $story_id, self::META_IS_FEATURED );
			delete_post_meta( $story_id, self::META_FEATURED_TYPE );
			delete_post_meta( $story_id, self::META_FEATURED_SCORE );
			delete_post_meta( $story_id, self::META_FEATURED_AT );
		}

		// Add or update auto-featured stories.
		$now = current_time( 'mysql' );
		foreach ( $auto_ids as $story_id ) {
			$score = isset( $scores[ $story_id ] ) ? $scores[ $story_id ] : 0;
			update_post_meta( $story_id, self::META_IS_FEATURED, 1 );
			update_post_meta( $story_id, self::META_FEATURED_TYPE, 'automatic' );
			update_post_meta( $story_id, self::META_FEATURED_SCORE, round( $score, 4 ) );
			if ( ! in_array( $story_id, $current_auto, true ) ) {
				update_post_meta( $story_id, self::META_FEATURED_AT, $now );
			}
		}

		// In 'automatic' mode, remove any stale manual picks.
		if ( 'automatic' === $mode ) {
			$stale_manual = self::get_manual_featured_ids();
			foreach ( $stale_manual as $story_id ) {
				if ( ! in_array( $story_id, $auto_ids, true ) ) {
					delete_post_meta( $story_id, self::META_IS_FEATURED );
					delete_post_meta( $story_id, self::META_FEATURED_TYPE );
					delete_post_meta( $story_id, self::META_FEATURED_SCORE );
					delete_post_meta( $story_id, self::META_FEATURED_AT );
				}
			}
		}

		// Clear cached featured stories.
		self::clear_featured_cache();
	}

	/**
	 * Calculate the score of every published story: the last days, and a small part for all that it had before.
	 *
	 * @since 2.3.0
	 * @return array<int,float> Scores, by story.
	 */
	public static function calculate_scores() {
		global $wpdb;

		$totals = $wpdb->get_results(
			"SELECT story_id, comment_count AS comments, rating_avg_total AS average, rating_count_total AS ratings,
					likes_total AS likes, view_count AS views, follow_count AS follows, views_month, views_month_stamp
			 FROM {$wpdb->prefix}fictop_story_search_index
			 WHERE story_status = 'publish'",
			ARRAY_A
		);

		$weights = self::get_active_weights();
		$recent  = self::get_recent_numbers();
		$month   = (int) wp_date( 'Ym' );
		$scores  = array();
		foreach ( $totals as $total ) {
			$story_id = (int) $total['story_id'];
			$numbers  = isset( $recent[ $story_id ] ) ? $recent[ $story_id ] : array();
			// Views have no date. The plugin only counts them by month.
			$numbers['views'] = $month === (int) $total['views_month_stamp'] ? $total['views_month'] : 0;

			$scores[ $story_id ] = self::get_score( $numbers, $weights ) + self::TOTAL_WEIGHT * self::get_score( $total, $weights );
		}

		return $scores;
	}

	/**
	 * Get the comments, ratings, likes and followers of the last days.
	 *
	 * @return array<int,array<string,float>> Numbers, by story.
	 */
	private static function get_recent_numbers() {
		global $wpdb;

		$rows = array_merge(
			$wpdb->get_results(
				$wpdb->prepare(
					"SELECT IF( p.post_type = 'fictopolis_story', p.ID, p.post_parent ) AS story_id, i.interaction_type AS type, COUNT(*) AS number, AVG( i.value ) AS average
					 FROM {$wpdb->prefix}fictop_interactions i
					 INNER JOIN {$wpdb->posts} p ON p.ID = i.chapter_id
					 WHERE i.interaction_type IN ( 'like', 'rating', 'follow' ) AND i.created_at >= DATE_SUB( NOW(), INTERVAL %d DAY )
					 GROUP BY story_id, type",
					self::RECENT_DAYS
				),
				ARRAY_A
			),
			$wpdb->get_results(
				$wpdb->prepare(
					"SELECT IF( p.post_type = 'fictopolis_story', p.ID, p.post_parent ) AS story_id, 'comment' AS type, COUNT(*) AS number, 0 AS average
					 FROM {$wpdb->comments} c
					 INNER JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID
					 WHERE p.post_type IN ( 'fictopolis_story', 'fictopolis_chapter' ) AND c.comment_approved = '1' AND c.comment_date_gmt >= %s
					 GROUP BY story_id",
					gmdate( 'Y-m-d H:i:s', time() - self::RECENT_DAYS * DAY_IN_SECONDS )
				),
				ARRAY_A
			)
		);

		$numbers = array();
		foreach ( $rows as $row ) {
			$numbers[ (int) $row['story_id'] ][ $row['type'] . 's' ] = $row['number'];
			if ( 'rating' === $row['type'] ) {
				$numbers[ (int) $row['story_id'] ]['average'] = $row['average'];
			}
		}
		return $numbers;
	}

	/**
	 * Get the score of some numbers.
	 *
	 * @param array<string,float> $numbers Comments, ratings, average, likes, views and follows.
	 * @param array<string,float> $weights Weights.
	 * @return float
	 */
	private static function get_score( $numbers, $weights ) {
		$score = 0;
		foreach ( $weights as $key => $weight ) {
			$points = $weight * log( 1 + (float) ( $numbers[ $key ] ?? 0 ), 2 );
			$score += 'ratings' === $key ? $points * (float) ( $numbers['average'] ?? 0 ) : $points;
		}
		return $score;
	}

	/**
	 * Get active weights, scaling proportionally when features are disabled.
	 *
	 * @since 2.3.0
	 * @return array Weight map with only active features.
	 */
	public static function get_active_weights() {
		$active       = array();
		$total_all    = 0;
		$total_active = 0;

		// Comments can be disabled.
		$comments_enabled = (bool) Fictop_Settings::get_setting( 'enable_comments', true );
		// Likes can be disabled.
		$likes_enabled = (bool) Fictop_Settings::get_setting( 'enable_likes', true );

		// Ratings and views are always active (no settings toggle).
		$feature_active = array(
			'comments' => $comments_enabled,
			'ratings'  => true,
			'likes'    => $likes_enabled,
			'follows'  => true,
			'views'    => true,
		);

		foreach ( self::BASE_WEIGHTS as $feature => $weight ) {
			$total_all += $weight;
			if ( $feature_active[ $feature ] ) {
				$total_active += $weight;
			}
		}

		if ( $total_active <= 0 ) {
			return array( 'views' => 1.0 );
		}

		$scale = $total_all / $total_active;

		foreach ( self::BASE_WEIGHTS as $feature => $weight ) {
			if ( $feature_active[ $feature ] ) {
				$active[ $feature ] = $weight * $scale;
			}
		}

		return $active;
	}

	/**
	 * Choose the stories with the best score, with a limit for each author.
	 *
	 * The ones tied with the last also enter.
	 *
	 * @since 2.3.0
	 * @param array<int,float> $scores     Scores, by story.
	 * @param int              $max        How many.
	 * @param int[]            $manual_ids Stories that people chose. They count for the limit of their author.
	 * @return int[] Stories.
	 */
	public static function select_top_stories( $scores, $max, $manual_ids = array() ) {
		$scores = array_diff_key( $scores, array_flip( $manual_ids ) );
		arsort( $scores );
		_prime_post_caches( array_merge( array_keys( $scores ), $manual_ids ), false, false );

		$by_author = array_count_values( array_map( array( __CLASS__, 'get_author_id' ), $manual_ids ) );
		$selected  = array();
		$last      = 0;
		foreach ( $scores as $story_id => $score ) {
			if ( count( $selected ) >= $max && $last - $score >= 0.0001 ) {
				break;
			}
			$author_id = self::get_author_id( $story_id );
			$number    = isset( $by_author[ $author_id ] ) ? $by_author[ $author_id ] : 0;
			if ( $number >= self::MAX_PER_AUTHOR ) {
				continue;
			}
			$by_author[ $author_id ] = $number + 1;
			$selected[]              = $story_id;
			if ( count( $selected ) <= $max ) {
				$last = $score;
			}
		}

		return $selected;
	}

	/**
	 * Get the author of a story.
	 *
	 * @param int $story_id Story.
	 * @return int
	 */
	private static function get_author_id( $story_id ) {
		return (int) get_post_field( 'post_author', $story_id );
	}

	/**
	 * Toggle manual featured status on a story.
	 *
	 * @since 2.3.0
	 * @param int $story_id Story post ID.
	 * @return array {featured: bool, type: string}
	 */
	public static function toggle_featured( $story_id ) {
		$story_id = absint( $story_id );
		$current  = get_post_meta( $story_id, self::META_IS_FEATURED, true );

		if ( $current ) {
			// Unfeaturing.
			delete_post_meta( $story_id, self::META_IS_FEATURED );
			delete_post_meta( $story_id, self::META_FEATURED_TYPE );
			delete_post_meta( $story_id, self::META_FEATURED_SCORE );
			delete_post_meta( $story_id, self::META_FEATURED_AT );
			self::clear_featured_cache();

			return array(
				'featured' => false,
				'type'     => '',
			);
		}

		// Featuring.
		$now = current_time( 'mysql' );
		update_post_meta( $story_id, self::META_IS_FEATURED, 1 );
		update_post_meta( $story_id, self::META_FEATURED_TYPE, 'manual' );
		update_post_meta( $story_id, self::META_FEATURED_AT, $now );
		self::clear_featured_cache();

		return array(
			'featured' => true,
			'type'     => 'manual',
		);
	}

	/**
	 * Ensure a story is manually featured without toggling it off if already featured.
	 *
	 * @since 2.3.0
	 * @param int $story_id Story post ID.
	 * @return array {featured: bool, type: string}
	 */
	public static function set_manual_featured( $story_id ) {
		$story_id = absint( $story_id );
		if ( ! $story_id ) {
			return array(
				'featured' => false,
				'type'     => '',
			);
		}

		$now = current_time( 'mysql' );
		update_post_meta( $story_id, self::META_IS_FEATURED, 1 );
		update_post_meta( $story_id, self::META_FEATURED_TYPE, 'manual' );
		delete_post_meta( $story_id, self::META_FEATURED_SCORE );
		update_post_meta( $story_id, self::META_FEATURED_AT, $now );
		self::clear_featured_cache();

		return array(
			'featured' => true,
			'type'     => 'manual',
		);
	}

	/**
	 * Check if a story is featured.
	 *
	 * @since 2.3.0
	 * @param int $story_id Story post ID.
	 * @return bool
	 */
	public static function is_featured( $story_id ) {
		return (bool) get_post_meta( absint( $story_id ), self::META_IS_FEATURED, true );
	}

	/**
	 * Get featured stories via WP_Query.
	 *
	 * @since 2.3.0
	 * @param int $limit Max stories to return.
	 * @return WP_Post[] Array of story posts.
	 */
	public static function get_featured_stories( $limit = 6 ) {
		$cache_key = 'fictop_featured_stories_' . absint( $limit );
		$stories   = get_transient( $cache_key );

		if ( false !== $stories ) {
			return $stories;
		}

		$stories = get_posts(
			array(
				'post_type'      => 'fictopolis_story',
				'post_status'    => 'publish',
				'posts_per_page' => absint( $limit ),
				'no_found_rows'  => true,
				'meta_key'       => self::META_IS_FEATURED, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Few stories are featured, and only this meta says which.
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Few stories are featured, and only this meta says which.
				'orderby'        => 'meta_value_num',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Few stories are featured, and only this meta says which.
					array(
						'key'   => self::META_IS_FEATURED,
						'value' => '1',
					),
					fictop_get_unblocked_story_meta_clause(),
				),
			)
		);

		set_transient( $cache_key, $stories, 30 * MINUTE_IN_SECONDS );

		return $stories;
	}

	/**
	 * Render the star badge HTML for a story.
	 *
	 * @since 2.3.0
	 * @param int $story_id Story post ID.
	 * @return string HTML or empty string.
	 */
	public static function render_badge( $story_id ) {
		$is_featured = self::is_featured( $story_id );

		// The button to feature the story shows and hides it.
		return $is_featured || self::can_user_feature() ? fictop_get_state_html( 'featured', $story_id, $is_featured ) : '';
	}

	/**
	 * Render the feature/unfeature toggle button for authorized users.
	 *
	 * @since 2.3.0
	 * @param int $story_id Story post ID.
	 * @return string HTML or empty string.
	 */
	public static function render_feature_button( $story_id ) {
		if ( ! self::can_user_feature() ) {
			return '';
		}

		$mode = Fictop_Settings::get_setting( 'featured_mode', 'manual' );
		if ( 'automatic' === $mode ) {
			return '';
		}

		$is_featured = self::is_featured( $story_id );
		$class       = 'fictop-button fictop-feature-toggle-btn' . ( $is_featured ? ' is-featured' : '' );
		$label       = $is_featured
			? __( 'Unfeature story', 'fictopolis' )
			: __( 'Feature story', 'fictopolis' );

		return sprintf(
			'<button type="button" class="%s" data-story-id="%d" aria-label="%s" title="%s">%s</button>',
			esc_attr( $class ),
			absint( $story_id ),
			esc_attr( $label ),
			esc_attr( $label ),
			function_exists( 'fictop_get_button_content_markup' )
				? fictop_get_button_content_markup(
					$is_featured ? __( 'Featured', 'fictopolis' ) : __( 'Feature', 'fictopolis' ),
					'dashicons-awards'
				)
				: fictop_get_button_content_markup(
					$is_featured ? __( 'Featured', 'fictopolis' ) : __( 'Feature', 'fictopolis' ),
					'dashicons-awards'
				)
		);
	}

	/**
	 * Check if current user can feature/unfeature stories.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public static function can_user_feature() {
		return current_user_can( 'moderate_fictopolis' );
	}

	/**
	 * Get IDs of manually featured stories.
	 *
	 * @since 2.3.0
	 * @return int[]
	 */
	public static function get_manual_featured_ids() {
		$query = new WP_Query(
			array(
				'post_type'      => 'fictopolis_story',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Few stories are featured, and only this meta says which.
					array(
						'key'   => self::META_FEATURED_TYPE,
						'value' => 'manual',
					),
				),
			)
		);

		return array_map( 'intval', $query->posts );
	}

	/**
	 * Get IDs of auto-featured stories.
	 *
	 * @since 2.3.0
	 * @return int[]
	 */
	public static function get_auto_featured_ids() {
		$query = new WP_Query(
			array(
				'post_type'      => 'fictopolis_story',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Few stories are featured, and only this meta says which.
					array(
						'key'   => self::META_FEATURED_TYPE,
						'value' => 'automatic',
					),
				),
			)
		);

		return array_map( 'intval', $query->posts );
	}

	/**
	 * Clear all featured-related transient caches.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function clear_featured_cache() {
		global $wpdb;

		// Delete all featured stories transients (varying limits).
		$wpdb->query(
			"DELETE FROM {$wpdb->options}
			 WHERE option_name LIKE '_transient_fictop_featured_stories_%'
			    OR option_name LIKE '_transient_timeout_fictop_featured_stories_%'"
		);
	}
}
