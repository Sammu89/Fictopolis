<?php
/**
 * Moderation Log Class
 *
 * Handles logging of all moderation actions (bans, unbans, blocks, unblocks).
 *
 * @package Fictopolis
 * @since 1.2.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Moderation_Log
 *
 * @since 1.2.0
 */
class Fictop_Moderation_Log {

	/**
	 * Initialize moderation log hooks
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function init() {
		// User ban/unban hooks
		add_action( 'fictop_user_banned', array( __CLASS__, 'log_user_banned' ), 10, 2 );
		add_action( 'fictop_user_unbanned', array( __CLASS__, 'log_user_unbanned' ), 10, 2 );

		// Story block/unblock hooks
		add_action( 'fictop_story_blocked', array( __CLASS__, 'log_story_blocked' ), 10, 4 );
		add_action( 'fictop_story_unblocked', array( __CLASS__, 'log_story_unblocked' ), 10, 2 );
		add_action( 'fictop_chapter_blocked', array( __CLASS__, 'log_chapter_blocked' ), 10, 4 );
		add_action( 'fictop_chapter_unblocked', array( __CLASS__, 'log_chapter_unblocked' ), 10, 2 );
	}

	/**
	 * Check if moderation log table exists
	 *
	 * @since 1.2.0
	 * @return bool
	 */
	private static function table_ready() {
		global $wpdb;
		$table = $wpdb->prefix . 'fictop_moderation_log';
		return Fictop_Database_Setup::table_exists( $table );
	}

	/**
	 * Insert a log entry
	 *
	 * @since 1.2.0
	 * @param int    $actor_id    User ID who performed the action.
	 * @param string $action      Action type (ban, unban, block, unblock).
	 * @param string $target_type Target type (user, story).
	 * @param int    $target_id   Target ID.
	 * @param string $reason      Optional reason.
	 * @return bool|int Log ID on success, false on failure
	 */
	public static function insert( $actor_id, $action, $target_type, $target_id, $reason = '' ) {
		if ( ! self::table_ready() ) {
			return false;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'fictop_moderation_log';

		$result = $wpdb->insert(
			$table,
			array(
				'actor_id'    => (int) $actor_id,
				'action'      => sanitize_key( $action ),
				'target_type' => sanitize_key( $target_type ),
				'target_id'   => (int) $target_id,
				'reason'      => sanitize_text_field( $reason ),
			),
			array( '%d', '%s', '%s', '%d', '%s' )
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Update the latest matching log entry reason.
	 *
	 * @since 2.3.2
	 * @param int          $actor_id    Moderator user ID.
	 * @param string|array $action      Action name or list of action names.
	 * @param string       $target_type Target type.
	 * @param int          $target_id   Target ID.
	 * @param string       $reason      Replacement reason text.
	 * @return bool
	 */
	public static function update_latest_reason( $actor_id, $action, $target_type, $target_id, $reason ) {
		if ( ! self::table_ready() ) {
			return false;
		}

		$logs = self::get_logs(
			array(
				'actor_id'    => absint( $actor_id ),
				'action'      => $action,
				'target_type' => sanitize_key( $target_type ),
				'target_id'   => absint( $target_id ),
				'limit'       => 1,
			)
		);

		if ( empty( $logs[0]['id'] ) ) {
			return false;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'fictop_moderation_log';

		$result = $wpdb->update(
			$table,
			array(
				'reason' => sanitize_text_field( $reason ),
			),
			array(
				'id' => absint( $logs[0]['id'] ),
			),
			array( '%s' ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Get log entries
	 *
	 * @since 1.2.0
	 * @param array $args Query arguments.
	 * @return array Array of log entries
	 */
	public static function get_logs( $args = array() ) {
		if ( ! self::table_ready() ) {
			return array();
		}

		global $wpdb;

		$defaults = array(
			'limit'       => 50,
			'offset'      => 0,
			'actor_id'    => null,
			'action'      => null,
			'target_type' => null,
			'target_id'   => null,
			'orderby'     => 'created_at',
			'order'       => 'DESC',
		);

		$args = wp_parse_args( $args, $defaults );

		// Build WHERE clause
		$where_clauses = array();
		$prepare_args  = array();

		if ( $args['actor_id'] ) {
			$where_clauses[] = 'actor_id = %d';
			$prepare_args[]  = $args['actor_id'];
		}

		if ( $args['action'] ) {
			if ( is_array( $args['action'] ) ) {
				$actions = array_values( array_filter( array_map( 'sanitize_key', $args['action'] ) ) );
				if ( ! empty( $actions ) ) {
					$placeholders    = implode( ', ', array_fill( 0, count( $actions ), '%s' ) );
					$where_clauses[] = "action IN ({$placeholders})";
					$prepare_args    = array_merge( $prepare_args, $actions );
				}
			} else {
				$where_clauses[] = 'action = %s';
				$prepare_args[]  = $args['action'];
			}
		}

		if ( $args['target_type'] ) {
			$where_clauses[] = 'target_type = %s';
			$prepare_args[]  = $args['target_type'];
		}

		if ( $args['target_id'] ) {
			$where_clauses[] = 'target_id = %d';
			$prepare_args[]  = $args['target_id'];
		}

		$where = ! empty( $where_clauses ) ? 'WHERE ' . implode( ' AND ', $where_clauses ) : '';

		// Build ORDER BY clause
		$allowed_orderby = array( 'id', 'created_at', 'action', 'actor_id' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
		$order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		// Build query
		$prepare_args[] = (int) $args['limit'];
		$prepare_args[] = (int) $args['offset'];

		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- The values of the conditions are in the same array.
		$query = $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}fictop_moderation_log {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The conditions and the order are built above from fixed texts.
			$prepare_args
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
		$results = $wpdb->get_results( $query, ARRAY_A );

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Get log entry by ID
	 *
	 * @since 1.2.0
	 * @param int $log_id Log entry ID.
	 * @return array|null Log entry or null
	 */
	public static function get_by_id( $log_id ) {
		if ( ! self::table_ready() ) {
			return null;
		}

		global $wpdb;

		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}fictop_moderation_log WHERE id = %d", $log_id ),
			ARRAY_A
		);
	}

	/**
	 * Count total log entries
	 *
	 * @since 1.2.0
	 * @param array $args Query arguments (same as get_logs).
	 * @return int Total count
	 */
	public static function count( $args = array() ) {
		if ( ! self::table_ready() ) {
			return 0;
		}

		global $wpdb;

		// Build WHERE clause (same logic as get_logs)
		$where_clauses = array();
		$prepare_args  = array();

		if ( isset( $args['actor_id'] ) && $args['actor_id'] ) {
			$where_clauses[] = 'actor_id = %d';
			$prepare_args[]  = $args['actor_id'];
		}

		if ( isset( $args['action'] ) && $args['action'] ) {
			if ( is_array( $args['action'] ) ) {
				$actions = array_values( array_filter( array_map( 'sanitize_key', $args['action'] ) ) );
				if ( ! empty( $actions ) ) {
					$placeholders    = implode( ', ', array_fill( 0, count( $actions ), '%s' ) );
					$where_clauses[] = "action IN ({$placeholders})";
					$prepare_args    = array_merge( $prepare_args, $actions );
				}
			} else {
				$where_clauses[] = 'action = %s';
				$prepare_args[]  = $args['action'];
			}
		}

		if ( isset( $args['target_type'] ) && $args['target_type'] ) {
			$where_clauses[] = 'target_type = %s';
			$prepare_args[]  = $args['target_type'];
		}

		if ( isset( $args['target_id'] ) && $args['target_id'] ) {
			$where_clauses[] = 'target_id = %d';
			$prepare_args[]  = $args['target_id'];
		}

		$where = ! empty( $where_clauses ) ? 'WHERE ' . implode( ' AND ', $where_clauses ) : '';

		if ( ! empty( $prepare_args ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- The conditions, with their placeholders, are built above from fixed texts.
			$query = $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_moderation_log {$where}", $prepare_args );
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
			$count = (int) $wpdb->get_var( $query );
		} else {
			$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_moderation_log" );
		}

		return $count;
	}

	/**
	 * Log that the current user deletes a story or chapter of someone else.
	 *
	 * Call it before the deletion. The entry keeps the title, because the post no longer exists later.
	 *
	 * @since 1.0.52
	 * @param int $post_id Story or chapter ID.
	 * @return void
	 */
	public static function log_content_deleted( $post_id ) {
		if ( ! current_user_can( 'moderate_fictopolis' ) || fictop_current_user_is_content_owner( $post_id ) ) {
			return;
		}

		$type   = 'fictopolis_chapter' === get_post_type( $post_id ) ? 'chapter' : 'story';
		$author = get_userdata( (int) get_post_field( 'post_author', $post_id ) );
		$title  = get_post_field( 'post_title', $post_id );
		self::insert( get_current_user_id(), $type . '_deleted', $type, $post_id, $author ? $title . ' (' . $author->display_name . ')' : $title );
	}

	// ========================================================================
	// Hook Handlers
	// ========================================================================

	/**
	 * Hook: Log user banned
	 *
	 * @since 1.2.0
	 * @param int $user_id User ID.
	 * @param int $moderator_id Moderator ID.
	 * @return void
	 */
	public static function log_user_banned( $user_id, $moderator_id ) {
		if ( ! $moderator_id ) {
			$moderator_id = get_current_user_id();
		}

		$reason = get_user_meta( $user_id, 'fictop_suspension_reason', true );
		if ( ! $reason ) {
			$reason = __( 'No reason provided', 'fictopolis' );
		}

		self::insert( $moderator_id, 'ban', 'user', $user_id, $reason );
	}

	/**
	 * Hook: Log user unbanned
	 *
	 * @since 1.2.0
	 * @param int $user_id User ID.
	 * @param int $moderator_id Moderator ID.
	 * @return void
	 */
	public static function log_user_unbanned( $user_id, $moderator_id ) {
		if ( ! $moderator_id ) {
			$moderator_id = get_current_user_id();
		}

		self::insert( $moderator_id, 'unban', 'user', $user_id, __( 'User unbanned', 'fictopolis' ) );
	}

	/**
	 * Hook: Log story blocked
	 *
	 * @since 1.2.0
	 * @param int    $story_id Story ID.
	 * @param int    $actor_id Actor ID.
	 * @param string $block_type Block type (manual, ban, rule).
	 * @param string $reason Reason.
	 * @return void
	 */
	public static function log_story_blocked( $story_id, $actor_id, $block_type, $reason ) {
		if ( ! $actor_id ) {
			$actor_id = get_current_user_id();
		}

		$action = 'block_' . $block_type;
		self::insert( $actor_id, $action, 'story', $story_id, $reason );
	}

	/**
	 * Hook: Log story unblocked
	 *
	 * @since 1.2.0
	 * @param int $story_id Story ID.
	 * @param int $actor_id Actor ID.
	 * @return void
	 */
	public static function log_story_unblocked( $story_id, $actor_id ) {
		if ( ! $actor_id ) {
			$actor_id = get_current_user_id();
		}

		self::insert( $actor_id, 'unblock', 'story', $story_id, __( 'Story unblocked', 'fictopolis' ) );
	}

	/**
	 * Hook: Log chapter blocked.
	 *
	 * @since 1.0.0
	 * @param int    $chapter_id  Chapter ID.
	 * @param int    $actor_id    Actor ID.
	 * @param string $block_type  Block type.
	 * @param string $reason      Reason.
	 * @return void
	 */
	public static function log_chapter_blocked( $chapter_id, $actor_id, $block_type, $reason ) {
		if ( ! $actor_id ) {
			$actor_id = get_current_user_id();
		}

		self::insert( $actor_id, 'chapter_block_' . $block_type, 'chapter', $chapter_id, $reason );
	}

	/**
	 * Hook: Log chapter unblocked.
	 *
	 * @since 1.0.0
	 * @param int $chapter_id Chapter ID.
	 * @param int $actor_id   Actor ID.
	 * @return void
	 */
	public static function log_chapter_unblocked( $chapter_id, $actor_id ) {
		if ( ! $actor_id ) {
			$actor_id = get_current_user_id();
		}

		self::insert( $actor_id, 'chapter_unblock', 'chapter', $chapter_id, __( 'Chapter unblocked', 'fictopolis' ) );
	}
}
