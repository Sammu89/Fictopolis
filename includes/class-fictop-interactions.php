<?php
/**
 * Unified Interactions Class
 *
 * @package Fictopolis
 * @since 1.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Interactions
 *
 * Unified interaction service for likes, dislikes, ratings, views and read state.
 *
 * @since 1.6.0
 */
class Fictop_Interactions {

	/**
	 * Singleton instance.
	 *
	 * @var Fictop_Interactions|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @since 1.6.0
	 * @return Fictop_Interactions
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 */
	private function __construct() {
	}

	/**
	 * Init hooks.
	 *
	 * @since 1.6.0
	 * @return void
	 */
	public static function init() {
		self::get_instance();
		add_action( 'before_delete_post', array( __CLASS__, 'delete_post_interactions' ) );
	}

	/**
	 * Delete the likes, ratings, views and follows of a story or chapter that is deleted.
	 *
	 * @since 1.0.35
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function delete_post_interactions( $post_id ) {
		if ( ! in_array( get_post_type( $post_id ), array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
			return;
		}

		global $wpdb;

		// Author follows keep the ID of a user in the same column.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}fictop_interactions WHERE chapter_id = %d AND interaction_type <> 'follow_author'",
				$post_id
			)
		);
		$wpdb->delete(
			$wpdb->prefix . 'fictop_email_subscriptions',
			array(
				'target_id'         => $post_id,
				'subscription_type' => 'story',
			),
			array( '%d', '%s' )
		);
	}

	/**
	 * Record like.
	 *
	 * @since 1.6.0
	 * @param int         $chapter_id      Chapter ID.
	 * @param int         $user_id         User ID.
	 * @param string|null $anonymous_uuid  Anonymous UUID.
	 * @return array|WP_Error
	 */
	public static function record_like( $chapter_id, $user_id = 0, $anonymous_uuid = '' ) {
		return self::set_reaction_state( $chapter_id, $user_id, $anonymous_uuid, 'like' );
	}

	/**
	 * Remove like.
	 *
	 * @since 1.6.0
	 * @param int         $chapter_id      Chapter ID.
	 * @param int         $user_id         User ID.
	 * @param string|null $anonymous_uuid  Anonymous UUID.
	 * @return array|WP_Error
	 */
	public static function remove_like( $chapter_id, $user_id = 0, $anonymous_uuid = '' ) {
		return self::set_reaction_state( $chapter_id, $user_id, $anonymous_uuid, 'remove_like' );
	}

	/**
	 * Record dislike.
	 *
	 * @since 1.6.0
	 * @param int         $chapter_id      Chapter ID.
	 * @param int         $user_id         User ID.
	 * @param string|null $anonymous_uuid  Anonymous UUID.
	 * @return array|WP_Error
	 */
	public static function record_dislike( $chapter_id, $user_id = 0, $anonymous_uuid = '' ) {
		return self::set_reaction_state( $chapter_id, $user_id, $anonymous_uuid, 'dislike' );
	}

	/**
	 * Remove dislike.
	 *
	 * @since 1.6.0
	 * @param int         $chapter_id      Chapter ID.
	 * @param int         $user_id         User ID.
	 * @param string|null $anonymous_uuid  Anonymous UUID.
	 * @return array|WP_Error
	 */
	public static function remove_dislike( $chapter_id, $user_id = 0, $anonymous_uuid = '' ) {
		return self::set_reaction_state( $chapter_id, $user_id, $anonymous_uuid, 'remove_dislike' );
	}

	/**
	 * Set chapter reaction state in an atomic flow.
	 *
	 * Handles all like/dislike transitions:
	 * - like
	 * - dislike
	 * - remove_like
	 * - remove_dislike
	 *
	 * @since 2.1.0
	 * @param int         $chapter_id      Chapter ID.
	 * @param int         $user_id         User ID.
	 * @param string|null $anonymous_uuid  Anonymous UUID.
	 * @param string      $intent          Reaction intent.
	 * @return array|WP_Error
	 */
	private static function set_reaction_state( $chapter_id, $user_id, $anonymous_uuid, $intent ) {
		$chapter_id = absint( $chapter_id );
		$story_id   = self::get_story_id_from_chapter( $chapter_id );
		$actor      = self::resolve_interaction_actor( $user_id, $anonymous_uuid );
		if ( ! $chapter_id || ! $story_id || empty( $actor ) ) {
			return new WP_Error( 'invalid_reaction_payload', __( 'Invalid chapter or identity for reaction interaction.', 'fictopolis' ) );
		}

		$intent = sanitize_key( $intent );
		if ( ! in_array( $intent, array( 'like', 'dislike', 'remove_like', 'remove_dislike' ), true ) ) {
			return new WP_Error( 'invalid_reaction_intent', __( 'Invalid reaction operation.', 'fictopolis' ) );
		}

		$lock_name = self::build_reaction_lock_name( $actor, $chapter_id );
		if ( ! self::acquire_db_lock( $lock_name, 5 ) ) {
			return new WP_Error( 'reaction_lock_timeout', __( 'Could not acquire reaction lock. Please try again.', 'fictopolis' ) );
		}

		global $wpdb;
		$in_transaction = false;

		try {
			$table = $wpdb->prefix . 'fictop_interactions';
			if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
				return new WP_Error( 'reaction_table_missing', __( 'Reaction storage is unavailable.', 'fictopolis' ) );
			}

			$started = $wpdb->query( 'START TRANSACTION' );
			if ( false === $started ) {
				return new WP_Error( 'reaction_txn_start_failed', __( 'Could not start reaction transaction.', 'fictopolis' ) );
			}
			$in_transaction = true;

			$old_reaction = self::get_current_reaction_for_update( $actor, $chapter_id );
			if ( is_wp_error( $old_reaction ) ) {
				return $old_reaction;
			}

			$new_reaction = self::resolve_reaction_target( $old_reaction, $intent );
			if ( false === $new_reaction ) {
				return new WP_Error( 'invalid_reaction_target', __( 'Could not resolve reaction target.', 'fictopolis' ) );
			}

			if ( $old_reaction === $new_reaction ) {
				$committed      = $wpdb->query( 'COMMIT' );
				$in_transaction = false;
				if ( false === $committed ) {
					return new WP_Error( 'reaction_commit_nochange_failed', __( 'Could not finalize reaction transaction.', 'fictopolis' ) );
				}

				return array(
					'success' => true,
					'changed' => false,
					'stats'   => self::get_chapter_stats( $chapter_id ),
				);
			}

			$state_updated = self::apply_reaction_row_state( $actor, $chapter_id, $new_reaction );
			if ( ! $state_updated ) {
				return new WP_Error( 'reaction_write_failed', __( 'Could not persist reaction state.', 'fictopolis' ) );
			}

			self::apply_reaction_transition_counters( $chapter_id, $story_id, $old_reaction, $new_reaction );
			self::delete_stats_cache( $chapter_id, $story_id );

			$committed      = $wpdb->query( 'COMMIT' );
			$in_transaction = false;
			if ( false === $committed ) {
				return new WP_Error( 'reaction_commit_failed', __( 'Could not commit reaction changes.', 'fictopolis' ) );
			}

			return array(
				'success' => true,
				'changed' => true,
				'stats'   => self::get_chapter_stats( $chapter_id ),
			);
		} finally {
			if ( $in_transaction ) {
				$wpdb->query( 'ROLLBACK' );
			}
			self::release_db_lock( $lock_name );
		}
	}

	/**
	 * Build a short DB lock name for actor+chapter reaction writes.
	 *
	 * @since 2.1.0
	 * @param array $actor      Actor payload.
	 * @param int   $chapter_id Chapter ID.
	 * @return string
	 */
	private static function build_reaction_lock_name( $actor, $chapter_id ) {
		$chapter_id = absint( $chapter_id );
		$actor_key  = '';

		if ( ! empty( $actor['user_id'] ) ) {
			$actor_key = 'u:' . absint( $actor['user_id'] );
		} else {
			$actor_key = 'a:' . bin2hex( (string) ( $actor['anonymous_hash'] ?? '' ) );
		}

		return 'fictop_rxn_' . md5( $actor_key . ':' . $chapter_id );
	}

	/**
	 * Acquire MySQL advisory lock.
	 *
	 * @since 2.1.0
	 * @param string $lock_name Lock name.
	 * @param int    $timeout   Timeout in seconds.
	 * @return bool
	 */
	private static function acquire_db_lock( $lock_name, $timeout = 5 ) {
		global $wpdb;

		$lock_name = sanitize_key( (string) $lock_name );
		$timeout   = max( 1, absint( $timeout ) );
		if ( '' === $lock_name ) {
			return false;
		}

		$result = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT GET_LOCK(%s, %d)',
				$lock_name,
				$timeout
			)
		);

		return '1' === (string) $result;
	}

	/**
	 * Release MySQL advisory lock.
	 *
	 * @since 2.1.0
	 * @param string $lock_name Lock name.
	 * @return void
	 */
	private static function release_db_lock( $lock_name ) {
		global $wpdb;

		$lock_name = sanitize_key( (string) $lock_name );
		if ( '' === $lock_name ) {
			return;
		}

		$wpdb->get_var(
			$wpdb->prepare(
				'SELECT RELEASE_LOCK(%s)',
				$lock_name
			)
		);
	}

	/**
	 * Load current like/dislike reaction for actor with row lock.
	 *
	 * @since 2.1.0
	 * @param array $actor      Actor payload.
	 * @param int   $chapter_id Chapter ID.
	 * @return string|WP_Error
	 */
	private static function get_current_reaction_for_update( $actor, $chapter_id ) {
		global $wpdb;

		$chapter_id = absint( $chapter_id );
		if ( ! $chapter_id ) {
			return new WP_Error( 'invalid_reaction_chapter', __( 'Invalid chapter for reaction lookup.', 'fictopolis' ) );
		}

		if ( ! empty( $actor['user_id'] ) ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT interaction_type, updated_at, id
					FROM {$wpdb->prefix}fictop_interactions
					WHERE user_id = %d
					  AND chapter_id = %d
					  AND interaction_type IN ('like','dislike')
					ORDER BY updated_at DESC, id DESC
					FOR UPDATE",
					absint( $actor['user_id'] ),
					$chapter_id
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT interaction_type, updated_at, id
					FROM {$wpdb->prefix}fictop_interactions
					WHERE anon_hash = %s
					  AND user_id IS NULL
					  AND chapter_id = %d
					  AND interaction_type IN ('like','dislike')
					ORDER BY updated_at DESC, id DESC
					FOR UPDATE",
					(string) ( $actor['anonymous_hash'] ?? '' ),
					$chapter_id
				),
				ARRAY_A
			);
		}

		if ( null === $rows && ! empty( $wpdb->last_error ) ) {
			return new WP_Error( 'reaction_state_read_failed', __( 'Could not read current reaction state.', 'fictopolis' ) );
		}

		$has_like    = false;
		$has_dislike = false;
		foreach ( (array) $rows as $row ) {
			$type = sanitize_key( $row['interaction_type'] ?? '' );
			if ( 'like' === $type ) {
				$has_like = true;
			} elseif ( 'dislike' === $type ) {
				$has_dislike = true;
			}
		}

		if ( $has_like && ! $has_dislike ) {
			return 'like';
		}
		if ( $has_dislike && ! $has_like ) {
			return 'dislike';
		}
		if ( $has_like && $has_dislike ) {
			$latest_type = sanitize_key( $rows[0]['interaction_type'] ?? '' );
			return in_array( $latest_type, array( 'like', 'dislike' ), true ) ? $latest_type : 'like';
		}

		return 'none';
	}

	/**
	 * Resolve desired reaction from current state + intent.
	 *
	 * @since 2.1.0
	 * @param string $old_reaction Current reaction.
	 * @param string $intent       Intent action.
	 * @return string|false
	 */
	private static function resolve_reaction_target( $old_reaction, $intent ) {
		$old_reaction = sanitize_key( (string) $old_reaction );
		$intent       = sanitize_key( (string) $intent );

		if ( ! in_array( $old_reaction, array( 'none', 'like', 'dislike' ), true ) ) {
			return false;
		}

		switch ( $intent ) {
			case 'like':
				return 'like';
			case 'dislike':
				return 'dislike';
			case 'remove_like':
				return ( 'like' === $old_reaction ) ? 'none' : $old_reaction;
			case 'remove_dislike':
				return ( 'dislike' === $old_reaction ) ? 'none' : $old_reaction;
			default:
				return false;
		}
	}

	/**
	 * Persist target reaction rows for actor/chapter.
	 *
	 * @since 2.1.0
	 * @param array  $actor      Actor payload.
	 * @param int    $chapter_id Chapter ID.
	 * @param string $target     Target reaction.
	 * @return bool
	 */
	private static function apply_reaction_row_state( $actor, $chapter_id, $target ) {
		$chapter_id = absint( $chapter_id );
		$target     = sanitize_key( $target );
		if ( ! $chapter_id || ! in_array( $target, array( 'none', 'like', 'dislike' ), true ) ) {
			return false;
		}

		if ( 'none' === $target ) {
			global $wpdb;
			$table = $wpdb->prefix . 'fictop_interactions';
			if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
				return false;
			}

			if ( ! empty( $actor['user_id'] ) ) {
				$deleted = $wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$wpdb->prefix}fictop_interactions
						WHERE user_id = %d
						  AND chapter_id = %d
						  AND interaction_type IN ('like','dislike')",
						absint( $actor['user_id'] ),
						$chapter_id
					)
				);
			} else {
				$deleted = $wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$wpdb->prefix}fictop_interactions
						WHERE anon_hash = %s
						  AND user_id IS NULL
						  AND chapter_id = %d
						  AND interaction_type IN ('like','dislike')",
						(string) ( $actor['anonymous_hash'] ?? '' ),
						$chapter_id
					)
				);
			}

			return false !== $deleted;
		}

		$saved = self::upsert_interaction(
			absint( $actor['user_id'] ?? 0 ),
			$chapter_id,
			$target,
			null,
			(string) ( $actor['anonymous_hash'] ?? '' )
		);
		if ( ! $saved ) {
			return false;
		}

		$opposite = ( 'like' === $target ) ? 'dislike' : 'like';
		$removed  = self::delete_interaction_count(
			absint( $actor['user_id'] ?? 0 ),
			$chapter_id,
			$opposite,
			(string) ( $actor['anonymous_hash'] ?? '' )
		);

		return false !== $removed;
	}

	/**
	 * Apply rollup counter deltas based on reaction transition.
	 *
	 * @since 2.1.0
	 * @param int    $chapter_id    Chapter ID.
	 * @param int    $story_id      Story ID.
	 * @param string $old_reaction  Previous reaction.
	 * @param string $new_reaction  New reaction.
	 * @return void
	 */
	private static function apply_reaction_transition_counters( $chapter_id, $story_id, $old_reaction, $new_reaction ) {
		$old_reaction = sanitize_key( (string) $old_reaction );
		$new_reaction = sanitize_key( (string) $new_reaction );
		if ( $old_reaction === $new_reaction ) {
			return;
		}

		$like_delta = ( 'like' === $new_reaction ? 1 : 0 ) - ( 'like' === $old_reaction ? 1 : 0 );
		if ( 0 !== $like_delta ) {
			self::apply_like_increment( $chapter_id, $story_id, $like_delta );
		}

		$dislike_delta = ( 'dislike' === $new_reaction ? 1 : 0 ) - ( 'dislike' === $old_reaction ? 1 : 0 );
		if ( 0 !== $dislike_delta ) {
			self::apply_dislike_increment( $chapter_id, $story_id, $dislike_delta );
		}
	}

	/**
	 * Record rating.
	 *
	 * @since 1.6.0
	 * @param int         $chapter_id      Chapter ID.
	 * @param float       $rating          Rating value.
	 * @param int         $user_id         User ID.
	 * @param string|null $anonymous_uuid  Anonymous UUID.
	 * @return array|WP_Error
	 */
	public static function record_rating( $chapter_id, $rating, $user_id = 0, $anonymous_uuid = '' ) {
		$chapter_id = absint( $chapter_id );
		$story_id   = self::get_story_id_from_chapter( $chapter_id );
		$rating     = self::normalize_rating( $rating );
		$actor      = self::resolve_interaction_actor( $user_id, $anonymous_uuid );

		if ( ! $chapter_id || ! $story_id || false === $rating || empty( $actor ) ) {
			return new WP_Error( 'invalid_rating_payload', __( 'Invalid chapter, rating, or identity for rating interaction.', 'fictopolis' ) );
		}

		$current    = self::get_user_chapter_interactions_raw( $actor['user_id'], $chapter_id, $actor['anonymous_hash'] );
		$old_rating = isset( $current['rating']['value'] ) ? floatval( $current['rating']['value'] ) : null;
		if ( null !== $old_rating && abs( $old_rating - $rating ) < 0.001 ) {
			return array(
				'success' => true,
				'changed' => false,
				'stats'   => self::get_chapter_stats( $chapter_id ),
			);
		}

		$ok = self::upsert_interaction( $actor['user_id'], $chapter_id, 'rating', $rating, $actor['anonymous_hash'] );
		if ( ! $ok ) {
			return new WP_Error( 'rating_write_failed', __( 'Could not save rating interaction.', 'fictopolis' ) );
		}

		self::apply_rating_update(
			$chapter_id,
			$story_id,
			$rating,
			null === $old_rating ? 0.0 : $old_rating,
			null === $old_rating,
			false
		);

		self::delete_stats_cache( $chapter_id, $story_id );

		return array(
			'success' => true,
			'changed' => true,
			'stats'   => self::get_chapter_stats( $chapter_id ),
		);
	}

	/**
	 * Remove rating.
	 *
	 * @since 1.6.0
	 * @param int         $chapter_id      Chapter ID.
	 * @param int         $user_id         User ID.
	 * @param string|null $anonymous_uuid  Anonymous UUID.
	 * @return array|WP_Error
	 */
	public static function remove_rating( $chapter_id, $user_id = 0, $anonymous_uuid = '' ) {
		$chapter_id = absint( $chapter_id );
		$story_id   = self::get_story_id_from_chapter( $chapter_id );
		$actor      = self::resolve_interaction_actor( $user_id, $anonymous_uuid );
		if ( ! $chapter_id || ! $story_id || empty( $actor ) ) {
			return new WP_Error( 'invalid_rating_remove_payload', __( 'Invalid chapter or identity for rating removal.', 'fictopolis' ) );
		}

		$current = self::get_user_chapter_interactions_raw( $actor['user_id'], $chapter_id, $actor['anonymous_hash'] );
		if ( ! isset( $current['rating']['value'] ) ) {
			return array(
				'success' => true,
				'changed' => false,
				'stats'   => self::get_chapter_stats( $chapter_id ),
			);
		}

		$old_rating = floatval( $current['rating']['value'] );
		self::delete_interaction( $actor['user_id'], $chapter_id, 'rating', $actor['anonymous_hash'] );
		self::apply_rating_update( $chapter_id, $story_id, 0.0, $old_rating, false, true );
		self::delete_stats_cache( $chapter_id, $story_id );

		return array(
			'success' => true,
			'changed' => true,
			'stats'   => self::get_chapter_stats( $chapter_id ),
		);
	}

	/**
	 * Record view.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @param int $story_id   Story ID.
	 * @return array|WP_Error
	 */
	public static function record_view( $chapter_id, $story_id = 0 ) {
		$chapter_id = absint( $chapter_id );
		$story_id   = absint( $story_id );

		$chapter = get_post( $chapter_id );
		if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type || 'publish' !== $chapter->post_status ) {
			return new WP_Error( 'invalid_view_chapter', __( 'Invalid chapter for view interaction.', 'fictopolis' ) );
		}

		if ( ! $story_id ) {
			$story_id = absint( $chapter->post_parent );
		}

		if ( ! $story_id ) {
			return new WP_Error( 'invalid_view_story', __( 'Invalid story for view interaction.', 'fictopolis' ) );
		}

		if ( self::is_author_related_view( $story_id ) ) {
			return array(
				'success' => true,
				'skipped' => true,
			);
		}

		self::apply_view_increment( $chapter_id, $story_id );
		self::delete_stats_cache( $chapter_id, $story_id );

		return array(
			'success' => true,
			'skipped' => false,
		);
	}

	/**
	 * Record read.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @param int $user_id    User ID.
	 * @return array|WP_Error
	 */
	public static function record_read( $chapter_id, $user_id ) {
		$chapter_id = absint( $chapter_id );
		$user_id    = absint( $user_id );
		$story_id   = self::get_story_id_from_chapter( $chapter_id );
		if ( ! $chapter_id || ! $user_id || ! $story_id ) {
			return new WP_Error( 'invalid_read_payload', __( 'Invalid chapter or user for read interaction.', 'fictopolis' ) );
		}

		// Also when it was read before: the chapter can have changed since then.
		$ok = self::upsert_interaction( $user_id, $chapter_id, 'read', null );
		if ( ! $ok ) {
			return new WP_Error( 'read_write_failed', __( 'Could not save read interaction.', 'fictopolis' ) );
		}

		self::delete_stats_cache( $chapter_id, $story_id );

		return array(
			'success' => true,
			'changed' => true,
			'stats'   => self::get_chapter_stats( $chapter_id ),
		);
	}

	/**
	 * Check whether a chapter is read for its current content version.
	 *
	 * @since 2.2.2
	 * @param int $user_id    User ID.
	 * @param int $chapter_id Chapter ID.
	 * @return bool
	 */
	public static function is_chapter_read_current( $user_id, $chapter_id ) {
		$states = self::get_user_states( $user_id, array( $chapter_id ) );

		return ! empty( $states[ absint( $chapter_id ) ]['read'] );
	}

	/**
	 * Remove read.
	 *
	 * @since 1.6.0
	 * @param int         $chapter_id      Chapter ID.
	 * @param int         $user_id         User ID.
	 * @param string|null $anonymous_uuid  Anonymous UUID.
	 * @return array|WP_Error
	 */
	public static function remove_read( $chapter_id, $user_id = 0, $anonymous_uuid = '' ) {
		$chapter_id = absint( $chapter_id );
		$story_id   = self::get_story_id_from_chapter( $chapter_id );
		$actor      = self::resolve_interaction_actor( $user_id, $anonymous_uuid );
		if ( ! $chapter_id || ! $story_id || empty( $actor ) ) {
			return new WP_Error( 'invalid_read_remove_payload', __( 'Invalid chapter or identity for read removal.', 'fictopolis' ) );
		}

		if ( ! self::has_interaction( $actor['user_id'], $chapter_id, 'read', $actor['anonymous_hash'] ) ) {
			return array(
				'success' => true,
				'changed' => false,
				'stats'   => self::get_chapter_stats( $chapter_id ),
			);
		}

		self::delete_interaction( $actor['user_id'], $chapter_id, 'read', $actor['anonymous_hash'] );
		self::delete_stats_cache( $chapter_id, $story_id );

		return array(
			'success' => true,
			'changed' => true,
			'stats'   => self::get_chapter_stats( $chapter_id ),
		);
	}

	/**
	 * Follow a story or series, or save a chapter as a favorite. If it is already there, take it out.
	 *
	 * @since 1.8.0
	 * @param int $post_id Story, chapter or series ID.
	 * @param int $user_id User ID.
	 * @return array|WP_Error
	 */
	public static function toggle_follow( $post_id, $user_id ) {
		$post_id     = absint( $post_id );
		$user_id     = absint( $user_id );
		$is_followed = self::toggle_follow_row( $post_id, $user_id, 'follow' );
		if ( is_wp_error( $is_followed ) ) {
			return $is_followed;
		}

		self::apply_follow_increment( $post_id, $is_followed ? 1 : -1 );
		do_action( $is_followed ? 'fictop_follow_added' : 'fictop_follow_removed', $post_id, $user_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Two fixed names, both with the prefix.

		return array(
			'success'     => true,
			'is_followed' => $is_followed,
		);
	}

	/**
	 * Create the row of a follow, or delete it if it exists.
	 *
	 * @param int    $target_id Story, chapter, series or author ID.
	 * @param int    $user_id   User ID.
	 * @param string $type      Interaction type: 'follow' or 'follow_author'.
	 * @return bool|WP_Error Whether the user follows it now.
	 */
	private static function toggle_follow_row( $target_id, $user_id, $type ) {
		if ( ! $target_id || ! $user_id ) {
			return new WP_Error( 'invalid_follow', __( 'Invalid parameters', 'fictopolis' ) );
		}

		$deleted = self::delete_interaction_count( $user_id, $target_id, $type );
		if ( false === $deleted || ( ! $deleted && ! self::upsert_interaction( $user_id, $target_id, $type ) ) ) {
			return new WP_Error( 'follow_failed', __( 'Could not save follow.', 'fictopolis' ) );
		}

		return ! $deleted;
	}

	/**
	 * Toggle follow for an author profile.
	 *
	 * @since 2.2.0
	 * @param int $author_id Author user ID.
	 * @param int $user_id   User ID.
	 * @return array|WP_Error
	 */
	public static function toggle_author_follow( $author_id, $user_id ) {
		$author_id   = absint( $author_id );
		$user_id     = absint( $user_id );
		$is_followed = self::toggle_follow_row( $author_id, $user_id, 'follow_author' );
		if ( is_wp_error( $is_followed ) ) {
			return $is_followed;
		}

		do_action( $is_followed ? 'fictop_author_follow_added' : 'fictop_author_follow_removed', $author_id, $user_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Two fixed names, both with the prefix.

		return array(
			'success'     => true,
			'is_followed' => $is_followed,
		);
	}

	/**
	 * Check if a user follows a story or series, or has a chapter in the favorites.
	 *
	 * @since 1.8.0
	 * @param int $post_id Story, chapter or series ID.
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function has_follow( $post_id, $user_id ) {
		return self::has_interaction( $user_id, $post_id, 'follow' );
	}

	/**
	 * Check if a user follows an author.
	 *
	 * @since 2.2.0
	 * @param int $author_id Author user ID.
	 * @param int $user_id   User ID.
	 * @return bool
	 */
	public static function has_author_follow( $author_id, $user_id ) {
		return self::has_interaction( $user_id, $author_id, 'follow_author' );
	}

	/**
	 * Remove an author follow if it exists.
	 *
	 * @since 2.2.0
	 * @param int $author_id Author user ID.
	 * @param int $user_id   User ID.
	 * @return void
	 */
	public static function remove_author_follow( $author_id, $user_id ) {
		if ( self::delete_interaction_count( $user_id, $author_id, 'follow_author' ) ) {
			do_action( 'fictop_author_follow_removed', absint( $author_id ), absint( $user_id ) );
		}
	}

	/**
	 * Get chapter stats.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @return array{views:int,likes:int,dislikes:int,rating_avg:float,rating_count:int}
	 */
	public static function get_chapter_stats( $chapter_id ) {
		$chapter_id = absint( $chapter_id );
		$defaults   = array(
			'views'        => 0,
			'likes'        => 0,
			'dislikes'     => 0,
			'rating_avg'   => 0.0,
			'rating_count' => 0,
		);

		if ( ! $chapter_id ) {
			return $defaults;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'fictop_chapter_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
			return $defaults;
		}

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT views_total, likes_total, dislikes_total, rating_avg_total, rating_count_total
				FROM {$wpdb->prefix}fictop_chapter_search_index
				WHERE chapter_id = %d",
				$chapter_id
			),
			ARRAY_A
		);

		if ( empty( $row ) ) {
			return $defaults;
		}

		return array(
			'views'        => absint( $row['views_total'] ?? 0 ),
			'likes'        => absint( $row['likes_total'] ?? 0 ),
			'dislikes'     => absint( $row['dislikes_total'] ?? 0 ),
			'rating_avg'   => round( floatval( $row['rating_avg_total'] ?? 0 ), 2 ),
			'rating_count' => absint( $row['rating_count_total'] ?? 0 ),
		);
	}

	/**
	 * Get story stats.
	 *
	 * @since 1.6.0
	 * @param int $story_id Story ID.
	 * @return array{views:int,likes:int,dislikes:int,rating_avg:float,rating_count:int,follow_count:int}
	 */
	public static function get_story_stats( $story_id ) {
		$story_id = absint( $story_id );
		$defaults = array(
			'views'        => 0,
			'likes'        => 0,
			'dislikes'     => 0,
			'rating_avg'   => 0.0,
			'rating_count' => 0,
			'follow_count' => 0,
		);

		if ( ! $story_id ) {
			return $defaults;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
			return $defaults;
		}

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT view_count, likes_total, dislikes_total, rating_avg_total, rating_count_total, follow_count
				FROM {$wpdb->prefix}fictop_story_search_index
				WHERE story_id = %d",
				$story_id
			),
			ARRAY_A
		);

		if ( empty( $row ) ) {
			return $defaults;
		}

		return array(
			'views'        => absint( $row['view_count'] ?? 0 ),
			'likes'        => absint( $row['likes_total'] ?? 0 ),
			'dislikes'     => absint( $row['dislikes_total'] ?? 0 ),
			'rating_avg'   => round( floatval( $row['rating_avg_total'] ?? 0 ), 2 ),
			'rating_count' => absint( $row['rating_count_total'] ?? 0 ),
			'follow_count' => absint( $row['follow_count'] ?? 0 ),
		);
	}

	/**
	 * Batch get chapter stats.
	 *
	 * @since 1.6.0
	 * @param array<int> $chapter_ids Chapter IDs.
	 * @return array<int,array{views:int,likes:int,dislikes:int,rating_avg:float,rating_count:int}>
	 */
	public static function batch_get_chapter_stats( $chapter_ids ) {
		$chapter_ids = array_values( array_filter( array_map( 'absint', (array) $chapter_ids ) ) );
		if ( empty( $chapter_ids ) ) {
			return array();
		}

		$defaults = array(
			'views'        => 0,
			'likes'        => 0,
			'dislikes'     => 0,
			'rating_avg'   => 0.0,
			'rating_count' => 0,
		);

		$indexed = array();
		foreach ( $chapter_ids as $chapter_id ) {
			$indexed[ $chapter_id ] = $defaults;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'fictop_chapter_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
			return $indexed;
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT chapter_id, views_total, likes_total, dislikes_total, rating_avg_total, rating_count_total
				FROM {$wpdb->prefix}fictop_chapter_search_index
				WHERE chapter_id IN (" . implode( ',', array_fill( 0, count( $chapter_ids ), '%d' ) ) . ')',
				...$chapter_ids
			),
			ARRAY_A
		);

		foreach ( (array) $rows as $row ) {
			$chapter_id = absint( $row['chapter_id'] ?? 0 );
			if ( ! $chapter_id ) {
				continue;
			}

			$indexed[ $chapter_id ] = array(
				'views'        => absint( $row['views_total'] ?? 0 ),
				'likes'        => absint( $row['likes_total'] ?? 0 ),
				'dislikes'     => absint( $row['dislikes_total'] ?? 0 ),
				'rating_avg'   => round( floatval( $row['rating_avg_total'] ?? 0 ), 2 ),
				'rating_count' => absint( $row['rating_count_total'] ?? 0 ),
			);
		}

		return $indexed;
	}

	/**
	 * Get what a user did with some stories or chapters.
	 *
	 * @param int   $user_id  User ID.
	 * @param int[] $post_ids Story or chapter IDs.
	 * @return array<int,array<string,mixed>> By post ID: like, dislike, follow and read (true), rating (number)
	 *                                        and read_revision. What the user did not do is not there.
	 */
	public static function get_user_states( $user_id, $post_ids ) {
		global $wpdb;

		$user_id  = absint( $user_id );
		$post_ids = array_filter( array_map( 'absint', $post_ids ) );
		if ( ! $user_id || ! $post_ids ) {
			return array();
		}

		// The clock of the database and the time of the chapters can be in different time zones, so the age is compared.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT chapter_id, interaction_type, `value`, TIMESTAMPDIFF( SECOND, updated_at, NOW() ) AS age
				FROM {$wpdb->prefix}fictop_interactions
				WHERE user_id = %d AND chapter_id IN (" . implode( ',', array_fill( 0, count( $post_ids ), '%d' ) ) . ") AND interaction_type IN ( 'like', 'dislike', 'rating', 'read', 'follow' )",
				array_merge( array( $user_id ), $post_ids )
			)
		);

		$states = array();
		foreach ( $rows as $row ) {
			$post_id = (int) $row->chapter_id;
			$value   = true;
			if ( 'rating' === $row->interaction_type ) {
				$value = (float) $row->value;
			} elseif ( 'read' === $row->interaction_type ) {
				$revision = fictop_get_chapter_content_updated_date( $post_id );
				if ( '' === $revision || time() - (int) $row->age < (int) get_gmt_from_date( $revision, 'U' ) ) {
					continue;
				}
				$states[ $post_id ]['read_revision'] = $revision;
			}
			$states[ $post_id ][ $row->interaction_type ] = $value;
		}

		return $states;
	}

	/**
	 * Give an account what its reader did in this browser before logging in.
	 *
	 * What the account already has stays as it is.
	 *
	 * @param int                  $user_id        User ID.
	 * @param array<string,string> $read_revisions Version that the reader read, by chapter ID.
	 * @param string               $anonymous_uuid Anonymous UUID of the browser.
	 * @return void
	 */
	public static function receive_visitor_data( $user_id, $read_revisions, $anonymous_uuid ) {
		global $wpdb;

		$read_revisions = array_slice( $read_revisions, -500, null, true );
		$states         = self::get_user_states( $user_id, array_keys( $read_revisions ) );
		foreach ( $read_revisions as $chapter_id => $revision ) {
			if ( empty( $states[ $chapter_id ]['read'] ) && '' !== $revision && fictop_get_chapter_content_updated_date( $chapter_id ) === $revision ) {
				self::record_read( $chapter_id, $user_id );
			}
		}

		$anonymous_hash = self::hash_anonymous_uuid( $anonymous_uuid );
		if ( ! $anonymous_hash ) {
			return;
		}

		$votes = $wpdb->get_results( $wpdb->prepare( "SELECT chapter_id, interaction_type FROM {$wpdb->prefix}fictop_interactions WHERE anon_hash = %s", $anonymous_hash ) );
		foreach ( $votes as $vote ) {
			$current = self::get_user_chapter_interactions_raw( $user_id, $vote->chapter_id );
			if ( 'rating' === $vote->interaction_type && isset( $current['rating'] ) ) {
				self::remove_rating( $vote->chapter_id, 0, $anonymous_uuid );
			} elseif ( 'like' === $vote->interaction_type && ( isset( $current['like'] ) || isset( $current['dislike'] ) ) ) {
				self::remove_like( $vote->chapter_id, 0, $anonymous_uuid );
			} elseif ( 'dislike' === $vote->interaction_type && ( isset( $current['like'] ) || isset( $current['dislike'] ) ) ) {
				self::remove_dislike( $vote->chapter_id, 0, $anonymous_uuid );
			}
		}

		// The totals already count the votes that are left.
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}fictop_interactions SET user_id = %d, anon_hash = NULL WHERE anon_hash = %s", $user_id, $anonymous_hash ) );
	}

	/**
	 * Get story views.
	 *
	 * @since 1.6.0
	 * @param int $story_id Story ID.
	 * @return int
	 */
	public static function get_story_views( $story_id ) {
		$stats = self::get_story_stats( $story_id );
		return absint( $stats['views'] ?? 0 );
	}

	/**
	 * Get chapter views.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @return int
	 */
	public static function get_chapter_views( $chapter_id ) {
		$stats = self::get_chapter_stats( $chapter_id );
		return absint( $stats['views'] ?? 0 );
	}

	/**
	 * Get story likes.
	 *
	 * @since 1.6.0
	 * @param int $story_id Story ID.
	 * @return int
	 */
	public static function get_story_likes( $story_id ) {
		$stats = self::get_story_stats( $story_id );
		return absint( $stats['likes'] ?? 0 );
	}

	/**
	 * Get chapter likes.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @return int
	 */
	public static function get_chapter_likes( $chapter_id ) {
		$stats = self::get_chapter_stats( $chapter_id );
		return absint( $stats['likes'] ?? 0 );
	}

	/**
	 * Get story rating object.
	 *
	 * @since 1.6.0
	 * @param int $story_id Story ID.
	 * @return stdClass
	 */
	public static function get_story_rating( $story_id ) {
		$stats                = self::get_story_stats( $story_id );
		$data                 = new stdClass();
		$data->average_rating = round( floatval( $stats['rating_avg'] ?? 0 ), 2 );
		$data->total_votes    = absint( $stats['rating_count'] ?? 0 );
		return $data;
	}

	/** SVG path for a 5-pointed star, viewBox 0 0 24 24. */
	private static $star_path = 'M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z';

	/**
	 * Render one SVG star icon using the same star system classes.
	 *
	 * @since 1.6.0
	 * @param string $state Star state: empty|half|full.
	 * @return string
	 */
	public static function get_star_icon_html( $state = 'full' ) {
		$state = sanitize_key( $state );
		if ( ! in_array( $state, array( 'empty', 'half', 'full' ), true ) ) {
			$state = 'full';
		}

		$path  = self::$star_path;
		$html  = '<span class="fictop-rating-star-icon fictop-star-wrap" data-state="' . esc_attr( $state ) . '" aria-hidden="true">';
		$html .= '<svg class="fictop-star-svg" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">';
		$html .= '<path class="fictop-star-bg" d="' . esc_attr( $path ) . '"/>';
		$html .= '<path class="fictop-star-fg" d="' . esc_attr( $path ) . '"/>';
		$html .= '</svg>';
		$html .= '</span>';

		return $html;
	}

	public static function get_stars_html( $rating, $interactive = false, $size = 'medium' ) {
		$rating            = max( 0, min( 5, floatval( $rating ) ) );
		$interactive_class = $interactive ? 'fictop-rating-interactive' : 'fictop-rating-readonly';
		$size_class        = 'fictop-rating-' . sanitize_html_class( $size );
		$path              = self::$star_path;

		$html = '<div class="fictop-rating-stars fictop-rating-stars-half ' . esc_attr( $interactive_class ) . ' ' . esc_attr( $size_class ) . '" data-rating="' . esc_attr( $rating ) . '">';
		for ( $i = 1; $i <= 5; $i++ ) {
			$fill  = max( 0.0, min( 1.0, $rating - ( $i - 1 ) ) );
			$state = $fill < 0.25 ? 'empty' : ( $fill < 0.75 ? 'half' : 'full' );

			$html .= '<span class="fictop-star-wrap" data-star="' . esc_attr( $i ) . '" data-state="' . esc_attr( $state ) . '">';
			$html .= '<svg class="fictop-star-svg" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">';
			$html .= '<path class="fictop-star-bg" d="' . esc_attr( $path ) . '"/>';
			$html .= '<path class="fictop-star-fg" d="' . esc_attr( $path ) . '"/>';
			$html .= '</svg>';
			if ( $interactive ) {
				$left_value  = $i - 0.5;
				$right_value = $i;
				/* translators: %s: number of stars */
				$html .= '<button type="button" class="fictop-star-hit fictop-star-hit-left" data-value="' . esc_attr( $left_value ) . '" aria-label="' . esc_attr( sprintf( __( 'Rate %s stars', 'fictopolis' ), $left_value ) ) . '"></button>';
				/* translators: %s: number of stars */
				$html .= '<button type="button" class="fictop-star-hit fictop-star-hit-right" data-value="' . esc_attr( $right_value ) . '" aria-label="' . esc_attr( sprintf( __( 'Rate %s stars', 'fictopolis' ), $right_value ) ) . '"></button>';
			}
			$html .= '</span>';
		}
		$html .= '</div>';

		return $html;
	}

	/**
	 * Get top-rated stories.
	 *
	 * @since 1.6.0
	 * @param int    $limit       Limit.
	 * @param int    $min_ratings Minimum votes.
	 * @param string $period      total|week|month.
	 * @return array<int,array{story_id:int,rating:float,count:int}>
	 */
	public static function get_top_rated_stories( $limit = 10, $min_ratings = 5, $period = 'total' ) {
		$limit       = max( 1, absint( $limit ) );
		$min_ratings = max( 0, absint( $min_ratings ) );
		$period      = self::normalize_period( $period );

		$avg_col   = 'rating_avg_total';
		$count_col = 'rating_count_total';
		if ( 'week' === $period ) {
			$avg_col   = 'rating_avg_week';
			$count_col = 'rating_count_week';
		} elseif ( 'month' === $period ) {
			$avg_col   = 'rating_avg_month';
			$count_col = 'rating_count_month';
		}

		global $wpdb;
		$table_story = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $table_story ) ) {
			return array();
		}

		$sql = "SELECT idx.story_id, idx.{$avg_col} AS rating, idx.{$count_col} AS rating_count
			FROM {$wpdb->prefix}fictop_story_search_index idx
			INNER JOIN {$wpdb->posts} p ON p.ID = idx.story_id
			WHERE p.post_type = 'fictopolis_story'
			  AND p.post_status = 'publish'
			  AND idx.{$count_col} >= %d
			ORDER BY idx.{$avg_col} DESC, idx.{$count_col} DESC
			LIMIT %d";

		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				$sql, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The names of the columns are fixed, above.
				$min_ratings,
				$limit
			),
			ARRAY_A
		);

		$data = array();
		foreach ( (array) $rows as $row ) {
			$data[] = array(
				'story_id' => absint( $row['story_id'] ?? 0 ),
				'rating'   => round( floatval( $row['rating'] ?? 0 ), 2 ),
				'count'    => absint( $row['rating_count'] ?? 0 ),
			);
		}

		return $data;
	}

	/**
	 * Get most viewed stories by period.
	 *
	 * @since 1.6.0
	 * @param int    $limit  Limit.
	 * @param string $period total|week|month.
	 * @return array<int,array{story_id:int,views:int}>
	 */
	public static function get_most_viewed_stories( $limit = 10, $period = 'total' ) {
		$limit  = max( 1, absint( $limit ) );
		$period = self::normalize_period( $period );

		$views_col = 'view_count';
		if ( 'week' === $period ) {
			$views_col = 'views_week';
		} elseif ( 'month' === $period ) {
			$views_col = 'views_month';
		}

		global $wpdb;
		$table_story = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $table_story ) ) {
			return array();
		}

		$sql = "SELECT idx.story_id, idx.{$views_col} AS views
			FROM {$wpdb->prefix}fictop_story_search_index idx
			INNER JOIN {$wpdb->posts} p ON p.ID = idx.story_id
			WHERE p.post_type = 'fictopolis_story'
			  AND p.post_status = 'publish'
			ORDER BY idx.{$views_col} DESC
			LIMIT %d";

		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				$sql, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The names of the columns are fixed, above.
				$limit
			),
			ARRAY_A
		);

		$data = array();
		foreach ( (array) $rows as $row ) {
			$data[] = array(
				'story_id' => absint( $row['story_id'] ?? 0 ),
				'views'    => absint( $row['views'] ?? 0 ),
			);
		}

		return $data;
	}

	/**
	 * Get trending stories by period.
	 *
	 * @since 1.6.0
	 * @param int    $limit  Limit.
	 * @param string $period total|week|month.
	 * @return int[]
	 */
	public static function get_trending_stories( $limit = 10, $period = 'week' ) {
		$limit  = max( 1, absint( $limit ) );
		$period = self::normalize_period( $period );

		$order_col = 'trending_week';
		if ( 'month' === $period ) {
			$order_col = 'trending_month';
		} elseif ( 'total' === $period ) {
			$order_col = 'view_count';
		}

		global $wpdb;
		$table_story = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $table_story ) ) {
			return array();
		}

		$sql = "SELECT idx.story_id
			FROM {$wpdb->prefix}fictop_story_search_index idx
			INNER JOIN {$wpdb->posts} p ON p.ID = idx.story_id
			WHERE p.post_type = 'fictopolis_story'
			  AND p.post_status = 'publish'
			ORDER BY idx.{$order_col} DESC, idx.view_count DESC
			LIMIT %d";

		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				$sql, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The names of the columns are fixed, above.
				$limit
			)
		);

		return array_map( 'absint', (array) $ids );
	}

	/**
	 * Apply like increment/decrement to search index.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @param int $story_id   Story ID.
	 * @param int $delta      +1 or -1.
	 * @return void
	 */
	private static function apply_like_increment( $chapter_id, $story_id, $delta ) {
		global $wpdb;

		$chapter_id = absint( $chapter_id );
		$story_id   = absint( $story_id );
		$delta      = (int) $delta;
		if ( ! $chapter_id || ! $story_id || 0 === $delta ) {
			return;
		}

		$chapter_table = $wpdb->prefix . 'fictop_chapter_search_index';
		$story_table   = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $chapter_table ) || ! Fictop_Database_Setup::table_exists( $story_table ) ) {
			return;
		}

		$stamps      = self::get_period_stamps();
		$week_stamp  = $stamps['week'];
		$month_stamp = $stamps['month'];

		if ( $delta > 0 ) {
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}fictop_chapter_search_index
						(chapter_id, story_id, likes_total, likes_week, likes_month, likes_week_stamp, likes_month_stamp)
					VALUES (%d, %d, 1, 1, 1, %d, %d)
					ON DUPLICATE KEY UPDATE
						story_id = VALUES(story_id),
						likes_total = likes_total + 1,
						likes_week = IF(likes_week_stamp = %d, likes_week + 1, 1),
						likes_month = IF(likes_month_stamp = %d, likes_month + 1, 1),
						likes_week_stamp = %d,
						likes_month_stamp = %d",
					$chapter_id,
					$story_id,
					$week_stamp,
					$month_stamp,
					$week_stamp,
					$month_stamp,
					$week_stamp,
					$month_stamp
				)
			);

			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}fictop_story_search_index
						(story_id, indexed_text, likes_total, likes_week, likes_month, likes_week_stamp, likes_month_stamp)
					VALUES (%d, '', 1, 1, 1, %d, %d)
					ON DUPLICATE KEY UPDATE
						likes_total = likes_total + 1,
						likes_week = IF(likes_week_stamp = %d, likes_week + 1, 1),
						likes_month = IF(likes_month_stamp = %d, likes_month + 1, 1),
						likes_week_stamp = %d,
						likes_month_stamp = %d",
					$story_id,
					$week_stamp,
					$month_stamp,
					$week_stamp,
					$month_stamp,
					$week_stamp,
					$month_stamp
				)
			);
		} else {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}fictop_chapter_search_index
					SET likes_total = GREATEST(0, likes_total - 1),
						likes_week = IF(likes_week_stamp = %d, GREATEST(0, likes_week - 1), likes_week),
						likes_month = IF(likes_month_stamp = %d, GREATEST(0, likes_month - 1), likes_month)
					WHERE chapter_id = %d",
					$week_stamp,
					$month_stamp,
					$chapter_id
				)
			);

			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}fictop_story_search_index
					SET likes_total = GREATEST(0, likes_total - 1),
						likes_week = IF(likes_week_stamp = %d, GREATEST(0, likes_week - 1), likes_week),
						likes_month = IF(likes_month_stamp = %d, GREATEST(0, likes_month - 1), likes_month)
					WHERE story_id = %d",
					$week_stamp,
					$month_stamp,
					$story_id
				)
			);
		}
	}

	/**
	 * Apply dislike increment/decrement to search index.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @param int $story_id   Story ID.
	 * @param int $delta      +1 or -1.
	 * @return void
	 */
	private static function apply_dislike_increment( $chapter_id, $story_id, $delta ) {
		global $wpdb;

		$chapter_id = absint( $chapter_id );
		$story_id   = absint( $story_id );
		$delta      = (int) $delta;
		if ( ! $chapter_id || ! $story_id || 0 === $delta ) {
			return;
		}

		$chapter_table = $wpdb->prefix . 'fictop_chapter_search_index';
		$story_table   = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $chapter_table ) || ! Fictop_Database_Setup::table_exists( $story_table ) ) {
			return;
		}

		if ( $delta > 0 ) {
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}fictop_chapter_search_index (chapter_id, story_id, dislikes_total)
					VALUES (%d, %d, 1)
					ON DUPLICATE KEY UPDATE
						story_id = VALUES(story_id),
						dislikes_total = dislikes_total + 1",
					$chapter_id,
					$story_id
				)
			);

			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}fictop_story_search_index (story_id, indexed_text, dislikes_total)
					VALUES (%d, '', 1)
					ON DUPLICATE KEY UPDATE
						dislikes_total = dislikes_total + 1",
					$story_id
				)
			);
		} else {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}fictop_chapter_search_index
					SET dislikes_total = GREATEST(0, dislikes_total - 1)
					WHERE chapter_id = %d",
					$chapter_id
				)
			);

			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}fictop_story_search_index
					SET dislikes_total = GREATEST(0, dislikes_total - 1)
					WHERE story_id = %d",
					$story_id
				)
			);
		}
	}

	/**
	 * Apply follow increment/decrement to story search index.
	 *
	 * Chapters in the favorites and followed series do not count.
	 *
	 * @since 1.9.0
	 * @param int $post_id Story, chapter or series ID.
	 * @param int $delta   +1 to add, -1 to remove.
	 * @return void
	 */
	private static function apply_follow_increment( $post_id, $delta ) {
		global $wpdb;

		$post_id = absint( $post_id );
		$delta   = (int) $delta;
		if ( ! $post_id || 0 === $delta ) {
			return;
		}

		if ( 'fictopolis_story' !== get_post_type( $post_id ) ) {
			return;
		}

		$story_table = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $story_table ) ) {
			return;
		}

		if ( $delta > 0 ) {
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}fictop_story_search_index (story_id, indexed_text, follow_count)
					VALUES (%d, '', 1)
					ON DUPLICATE KEY UPDATE
						follow_count = follow_count + 1",
					$post_id
				)
			);
		} else {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}fictop_story_search_index
					SET follow_count = GREATEST(0, follow_count - 1)
					WHERE story_id = %d",
					$post_id
				)
			);
		}
	}

	/**
	 * Apply rating updates to chapter and story rollups.
	 *
	 * @since 1.6.0
	 * @param int   $chapter_id Chapter ID.
	 * @param int   $story_id   Story ID.
	 * @param float $new_value        New rating.
	 * @param float $old_value        Old rating.
	 * @param bool  $is_new     New vote.
	 * @param bool  $is_remove  Remove vote.
	 * @return void
	 */
	private static function apply_rating_update( $chapter_id, $story_id, $new_value, $old_value, $is_new, $is_remove ) {
		global $wpdb;

		$chapter_id = absint( $chapter_id );
		$story_id   = absint( $story_id );
		if ( ! $chapter_id || ! $story_id ) {
			return;
		}

		$chapter_table = $wpdb->prefix . 'fictop_chapter_search_index';
		$story_table   = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $chapter_table ) || ! Fictop_Database_Setup::table_exists( $story_table ) ) {
			return;
		}

		self::ensure_index_rows( $chapter_id, $story_id );
		$stamps      = self::get_period_stamps();
		$week_stamp  = $stamps['week'];
		$month_stamp = $stamps['month'];

		$chapter_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT rating_sum_total, rating_count_total, rating_avg_total,
						rating_sum_week, rating_count_week, rating_avg_week, rating_week_stamp,
						rating_sum_month, rating_count_month, rating_avg_month, rating_month_stamp
				FROM {$wpdb->prefix}fictop_chapter_search_index
				WHERE chapter_id = %d",
				$chapter_id
			),
			ARRAY_A
		);

		$chapter_values = self::compute_rating_rollup_values(
			$chapter_row,
			floatval( $new_value ),
			floatval( $old_value ),
			(bool) $is_new,
			(bool) $is_remove,
			$week_stamp,
			$month_stamp
		);

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}fictop_chapter_search_index
				SET story_id = %d,
					rating_sum_total = %f,
					rating_count_total = %d,
					rating_avg_total = %f,
					rating_sum_week = %f,
					rating_count_week = %d,
					rating_avg_week = %f,
					rating_week_stamp = %d,
					rating_sum_month = %f,
					rating_count_month = %d,
					rating_avg_month = %f,
					rating_month_stamp = %d
				WHERE chapter_id = %d",
				$story_id,
				$chapter_values['rating_sum_total'],
				$chapter_values['rating_count_total'],
				$chapter_values['rating_avg_total'],
				$chapter_values['rating_sum_week'],
				$chapter_values['rating_count_week'],
				$chapter_values['rating_avg_week'],
				$chapter_values['rating_week_stamp'],
				$chapter_values['rating_sum_month'],
				$chapter_values['rating_count_month'],
				$chapter_values['rating_avg_month'],
				$chapter_values['rating_month_stamp'],
				$chapter_id
			)
		);

		$story_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT rating_sum_total, rating_count_total, rating_avg_total,
						rating_sum_week, rating_count_week, rating_avg_week, rating_week_stamp,
						rating_sum_month, rating_count_month, rating_avg_month, rating_month_stamp
				FROM {$wpdb->prefix}fictop_story_search_index
				WHERE story_id = %d",
				$story_id
			),
			ARRAY_A
		);

		$story_values = self::compute_rating_rollup_values(
			$story_row,
			floatval( $new_value ),
			floatval( $old_value ),
			(bool) $is_new,
			(bool) $is_remove,
			$week_stamp,
			$month_stamp
		);

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}fictop_story_search_index
				SET rating_sum_total = %f,
					rating_count_total = %d,
					rating_avg_total = %f,
					rating_sum_week = %f,
					rating_count_week = %d,
					rating_avg_week = %f,
					rating_week_stamp = %d,
					rating_sum_month = %f,
					rating_count_month = %d,
					rating_avg_month = %f,
					rating_month_stamp = %d
				WHERE story_id = %d",
				$story_values['rating_sum_total'],
				$story_values['rating_count_total'],
				$story_values['rating_avg_total'],
				$story_values['rating_sum_week'],
				$story_values['rating_count_week'],
				$story_values['rating_avg_week'],
				$story_values['rating_week_stamp'],
				$story_values['rating_sum_month'],
				$story_values['rating_count_month'],
				$story_values['rating_avg_month'],
				$story_values['rating_month_stamp'],
				$story_id
			)
		);
	}

	/**
	 * Apply chapter view increment.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @param int $story_id   Story ID.
	 * @return void
	 */
	private static function apply_view_increment( $chapter_id, $story_id ) {
		global $wpdb;

		$chapter_table = $wpdb->prefix . 'fictop_chapter_search_index';
		$story_table   = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $chapter_table ) || ! Fictop_Database_Setup::table_exists( $story_table ) ) {
			return;
		}

		$stamps      = self::get_period_stamps();
		$week_stamp  = $stamps['week'];
		$month_stamp = $stamps['month'];

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}fictop_chapter_search_index
					(chapter_id, story_id, views_total, views_week, views_month, views_week_stamp, views_month_stamp, trending_week, trending_month)
				VALUES (%d, %d, 1, 1, 1, %d, %d, 1, 1)
				ON DUPLICATE KEY UPDATE
					story_id = VALUES(story_id),
					views_total = views_total + 1,
					trending_week = IF(views_week_stamp = %d, views_week + 1, 1),
					trending_month = IF(views_month_stamp = %d, views_month + 1, 1),
					views_week = IF(views_week_stamp = %d, views_week + 1, 1),
					views_month = IF(views_month_stamp = %d, views_month + 1, 1),
					views_week_stamp = %d,
					views_month_stamp = %d",
				$chapter_id,
				$story_id,
				$week_stamp,
				$month_stamp,
				$week_stamp,
				$month_stamp,
				$week_stamp,
				$month_stamp,
				$week_stamp,
				$month_stamp
			)
		);

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}fictop_story_search_index
					(story_id, indexed_text, view_count, views_week, views_month, views_week_stamp, views_month_stamp, trending_week, trending_month)
				VALUES (%d, '', 1, 1, 1, %d, %d, 1, 1)
				ON DUPLICATE KEY UPDATE
					view_count = view_count + 1,
					trending_week = IF(views_week_stamp = %d, views_week + 1, 1),
					trending_month = IF(views_month_stamp = %d, views_month + 1, 1),
					views_week = IF(views_week_stamp = %d, views_week + 1, 1),
					views_month = IF(views_month_stamp = %d, views_month + 1, 1),
					views_week_stamp = %d,
					views_month_stamp = %d",
				$story_id,
				$week_stamp,
				$month_stamp,
				$week_stamp,
				$month_stamp,
				$week_stamp,
				$month_stamp,
				$week_stamp,
				$month_stamp
			)
		);
	}

	/**
	 * Compute rating rollup values.
	 *
	 * @since 1.6.0
	 * @param array|null $row         Current row values.
	 * @param float      $new_value         New rating.
	 * @param float      $old_value         Old rating.
	 * @param bool       $is_new      New vote.
	 * @param bool       $is_remove   Removed vote.
	 * @param int        $week_stamp  Current week stamp.
	 * @param int        $month_stamp Current month stamp.
	 * @return array<string,float|int>
	 */
	private static function compute_rating_rollup_values( $row, $new_value, $old_value, $is_new, $is_remove, $week_stamp, $month_stamp ) {
		$row = is_array( $row ) ? $row : array();

		$total_sum   = floatval( $row['rating_sum_total'] ?? 0 );
		$total_count = absint( $row['rating_count_total'] ?? 0 );
		$week_sum    = floatval( $row['rating_sum_week'] ?? 0 );
		$week_count  = absint( $row['rating_count_week'] ?? 0 );
		$week_old    = absint( $row['rating_week_stamp'] ?? 0 );
		$month_sum   = floatval( $row['rating_sum_month'] ?? 0 );
		$month_count = absint( $row['rating_count_month'] ?? 0 );
		$month_old   = absint( $row['rating_month_stamp'] ?? 0 );

		if ( $is_new ) {
			$total_sum += $new_value;
			++$total_count;
		} elseif ( $is_remove ) {
			$total_sum   = max( 0, $total_sum - $old_value );
			$total_count = max( 0, $total_count - 1 );
		} else {
			$total_sum = max( 0, $total_sum + ( $new_value - $old_value ) );
		}

		if ( $week_old !== $week_stamp ) {
			if ( $is_remove ) {
				$week_sum   = 0;
				$week_count = 0;
			} else {
				$week_sum   = $new_value;
				$week_count = 1;
			}
		} elseif ( $is_new ) {
				$week_sum += $new_value;
				++$week_count;
		} elseif ( $is_remove ) {
			$week_sum   = max( 0, $week_sum - $old_value );
			$week_count = max( 0, $week_count - 1 );
		} else {
			$week_sum = max( 0, $week_sum + ( $new_value - $old_value ) );
		}

		if ( $month_old !== $month_stamp ) {
			if ( $is_remove ) {
				$month_sum   = 0;
				$month_count = 0;
			} else {
				$month_sum   = $new_value;
				$month_count = 1;
			}
		} elseif ( $is_new ) {
				$month_sum += $new_value;
				++$month_count;
		} elseif ( $is_remove ) {
			$month_sum   = max( 0, $month_sum - $old_value );
			$month_count = max( 0, $month_count - 1 );
		} else {
			$month_sum = max( 0, $month_sum + ( $new_value - $old_value ) );
		}

		$total_avg = $total_count > 0 ? ( $total_sum / $total_count ) : 0;
		$week_avg  = $week_count > 0 ? ( $week_sum / $week_count ) : 0;
		$month_avg = $month_count > 0 ? ( $month_sum / $month_count ) : 0;

		return array(
			'rating_sum_total'   => round( $total_sum, 4 ),
			'rating_count_total' => $total_count,
			'rating_avg_total'   => round( $total_avg, 4 ),
			'rating_sum_week'    => round( $week_sum, 4 ),
			'rating_count_week'  => $week_count,
			'rating_avg_week'    => round( $week_avg, 4 ),
			'rating_week_stamp'  => $week_stamp,
			'rating_sum_month'   => round( $month_sum, 4 ),
			'rating_count_month' => $month_count,
			'rating_avg_month'   => round( $month_avg, 4 ),
			'rating_month_stamp' => $month_stamp,
		);
	}

	/**
	 * Ensure chapter/story index rows exist.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @param int $story_id   Story ID.
	 * @return void
	 */
	private static function ensure_index_rows( $chapter_id, $story_id ) {
		global $wpdb;

		$chapter_table = $wpdb->prefix . 'fictop_chapter_search_index';
		$story_table   = $wpdb->prefix . 'fictop_story_search_index';
		if ( ! Fictop_Database_Setup::table_exists( $chapter_table ) || ! Fictop_Database_Setup::table_exists( $story_table ) ) {
			return;
		}

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}fictop_chapter_search_index (chapter_id, story_id)
				VALUES (%d, %d)
				ON DUPLICATE KEY UPDATE story_id = VALUES(story_id)",
				$chapter_id,
				$story_id
			)
		);

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}fictop_story_search_index (story_id, indexed_text)
				VALUES (%d, '')
				ON DUPLICATE KEY UPDATE story_id = VALUES(story_id)",
				$story_id
			)
		);
	}

	/**
	 * Check if current user is author/co-author of the story.
	 *
	 * @since 1.6.0
	 * @param int $story_id Story ID.
	 * @return bool
	 */
	private static function is_author_related_view( $story_id ) {
		$current_user_id = get_current_user_id();
		if ( ! $current_user_id ) {
			return false;
		}

		$story_author_id = absint( get_post_field( 'post_author', $story_id ) );
		if ( $story_author_id && $story_author_id === (int) $current_user_id ) {
			return true;
		}

		if (
			class_exists( 'Fictop_Coauthors' )
			&& method_exists( 'Fictop_Coauthors', 'is_enabled' )
			&& Fictop_Coauthors::is_enabled()
			&& method_exists( 'Fictop_Coauthors', 'is_coauthor' )
			&& Fictop_Coauthors::is_coauthor( $story_id, $current_user_id )
		) {
			return true;
		}

		return false;
	}

	/**
	 * Resolve interaction actor.
	 *
	 * @since 1.7.0
	 * @param int         $user_id        User ID.
	 * @param string|null $anonymous_uuid Anonymous UUID.
	 * @return array{user_id:int,anonymous_hash:string}|array{}
	 */
	private static function resolve_interaction_actor( $user_id, $anonymous_uuid = '' ) {
		$user_id = absint( $user_id );
		if ( $user_id > 0 ) {
			return array(
				'user_id'        => $user_id,
				'anonymous_hash' => '',
			);
		}

		$anonymous_hash = self::hash_anonymous_uuid( $anonymous_uuid );
		if ( empty( $anonymous_hash ) ) {
			return array();
		}

		return array(
			'user_id'        => 0,
			'anonymous_hash' => $anonymous_hash,
		);
	}

	/**
	 * Hash anonymous UUID for storage.
	 *
	 * @since 1.7.0
	 * @param string|null $anonymous_uuid Anonymous UUID.
	 * @return string Binary hash.
	 */
	private static function hash_anonymous_uuid( $anonymous_uuid ) {
		$anonymous_uuid = sanitize_text_field( (string) $anonymous_uuid );
		$anonymous_uuid = trim( $anonymous_uuid );
		if ( '' === $anonymous_uuid || strlen( $anonymous_uuid ) > 128 ) {
			return '';
		}

		return hash_hmac( 'sha256', $anonymous_uuid, wp_salt( 'auth' ), true );
	}

	/**
	 * Normalize period string.
	 *
	 * @since 1.6.0
	 * @param string $period Period.
	 * @return string
	 */
	private static function normalize_period( $period ) {
		$period = strtolower( trim( (string) $period ) );
		if ( ! in_array( $period, array( 'total', 'week', 'month' ), true ) ) {
			return 'total';
		}
		return $period;
	}

	/**
	 * Normalize rating to half-star.
	 *
	 * @since 1.6.0
	 * @param float|int|string $rating Rating input.
	 * @return float|false
	 */
	private static function normalize_rating( $rating ) {
		$rating = floatval( $rating );
		if ( $rating < 0.5 || $rating > 5 ) {
			return false;
		}
		$rating = round( $rating * 2 ) / 2;
		$rating = max( 0.5, min( 5.0, $rating ) );
		return floatval( $rating );
	}

	/**
	 * Upsert one interaction.
	 *
	 * @since 1.6.0
	 * @param int         $user_id         User ID.
	 * @param int         $chapter_id      Chapter ID.
	 * @param string      $type            Interaction type.
	 * @param float|null  $value           Optional value.
	 * @param string|null $anonymous_hash  Binary anonymous hash.
	 * @return bool
	 */
	private static function upsert_interaction( $user_id, $chapter_id, $type, $value = null, $anonymous_hash = '' ) {
		global $wpdb;

		$user_id        = absint( $user_id );
		$chapter_id     = absint( $chapter_id );
		$anonymous_hash = is_string( $anonymous_hash ) ? $anonymous_hash : '';

		$table = $wpdb->prefix . 'fictop_interactions';
		if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
			return false;
		}

		$type = sanitize_key( $type );
		if ( ! in_array( $type, array( 'like', 'dislike', 'rating', 'read', 'follow', 'follow_author' ), true ) ) {
			return false;
		}

		if ( ! $chapter_id || ( ! $user_id && empty( $anonymous_hash ) ) ) {
			return false;
		}

		if ( $user_id > 0 ) {
			if ( null === $value ) {
				$ok = $wpdb->query(
					$wpdb->prepare(
						"INSERT INTO {$wpdb->prefix}fictop_interactions
							(user_id, anon_hash, chapter_id, interaction_type, `value`, created_at, updated_at)
						VALUES (%d, NULL, %d, %s, NULL, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
						ON DUPLICATE KEY UPDATE
							anon_hash = NULL,
							`value` = NULL,
							updated_at = CURRENT_TIMESTAMP",
						$user_id,
						$chapter_id,
						$type
					)
				);
			} else {
				$ok = $wpdb->query(
					$wpdb->prepare(
						"INSERT INTO {$wpdb->prefix}fictop_interactions
							(user_id, anon_hash, chapter_id, interaction_type, `value`, created_at, updated_at)
						VALUES (%d, NULL, %d, %s, %f, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
						ON DUPLICATE KEY UPDATE
							anon_hash = NULL,
							`value` = VALUES(`value`),
							updated_at = CURRENT_TIMESTAMP",
						$user_id,
						$chapter_id,
						$type,
						floatval( $value )
					)
				);
			}
		} elseif ( null === $value ) {
				$ok = $wpdb->query(
					$wpdb->prepare(
						"INSERT INTO {$wpdb->prefix}fictop_interactions
							(user_id, anon_hash, chapter_id, interaction_type, `value`, created_at, updated_at)
						VALUES (NULL, %s, %d, %s, NULL, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
						ON DUPLICATE KEY UPDATE
							user_id = NULL,
							`value` = NULL,
							updated_at = CURRENT_TIMESTAMP",
						$anonymous_hash,
						$chapter_id,
						$type
					)
				);
		} else {
			$ok = $wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}fictop_interactions
							(user_id, anon_hash, chapter_id, interaction_type, `value`, created_at, updated_at)
						VALUES (NULL, %s, %d, %s, %f, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
						ON DUPLICATE KEY UPDATE
							user_id = NULL,
							`value` = VALUES(`value`),
							updated_at = CURRENT_TIMESTAMP",
					$anonymous_hash,
					$chapter_id,
					$type,
					floatval( $value )
				)
			);
		}

		return false !== $ok;
	}

	/**
	 * Delete interaction row and return affected row count.
	 *
	 * @since 1.6.0
	 * @param int         $user_id         User ID.
	 * @param int         $chapter_id      Chapter ID.
	 * @param string      $type            Interaction type.
	 * @param string|null $anonymous_hash  Binary anonymous hash.
	 * @return int|false Deleted rows count (0+), false on DB error.
	 */
	private static function delete_interaction_count( $user_id, $chapter_id, $type, $anonymous_hash = '' ) {
		global $wpdb;

		$user_id        = absint( $user_id );
		$chapter_id     = absint( $chapter_id );
		$anonymous_hash = is_string( $anonymous_hash ) ? $anonymous_hash : '';

		$table = $wpdb->prefix . 'fictop_interactions';
		if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
			return false;
		}

		if ( ! $chapter_id || ( ! $user_id && empty( $anonymous_hash ) ) ) {
			return false;
		}

		if ( $user_id > 0 ) {
			$deleted = $wpdb->delete(
				$table,
				array(
					'user_id'          => $user_id,
					'chapter_id'       => $chapter_id,
					'interaction_type' => sanitize_key( $type ),
				),
				array( '%d', '%d', '%s' )
			);
		} else {
			$deleted = $wpdb->delete(
				$table,
				array(
					'anon_hash'        => $anonymous_hash,
					'chapter_id'       => $chapter_id,
					'interaction_type' => sanitize_key( $type ),
				),
				array( '%s', '%d', '%s' )
			);
		}

		if ( false === $deleted ) {
			return false;
		}

		return absint( $deleted );
	}

	/**
	 * Delete interaction row.
	 *
	 * @since 1.6.0
	 * @param int         $user_id         User ID.
	 * @param int         $chapter_id      Chapter ID.
	 * @param string      $type            Interaction type.
	 * @param string|null $anonymous_hash  Binary anonymous hash.
	 * @return bool
	 */
	private static function delete_interaction( $user_id, $chapter_id, $type, $anonymous_hash = '' ) {
		$deleted = self::delete_interaction_count( $user_id, $chapter_id, $type, $anonymous_hash );
		return false !== $deleted;
	}

	/**
	 * Check interaction row exists.
	 *
	 * @since 1.6.0
	 * @param int         $user_id         User ID.
	 * @param int         $chapter_id      Chapter ID.
	 * @param string      $type            Type.
	 * @param string|null $anonymous_hash  Binary anonymous hash.
	 * @return bool
	 */
	private static function has_interaction( $user_id, $chapter_id, $type, $anonymous_hash = '' ) {
		global $wpdb;

		$user_id        = absint( $user_id );
		$chapter_id     = absint( $chapter_id );
		$anonymous_hash = is_string( $anonymous_hash ) ? $anonymous_hash : '';

		$table = $wpdb->prefix . 'fictop_interactions';
		if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
			return false;
		}

		if ( ! $chapter_id || ( ! $user_id && empty( $anonymous_hash ) ) ) {
			return false;
		}

		if ( $user_id > 0 ) {
			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT 1 FROM {$wpdb->prefix}fictop_interactions
					WHERE user_id = %d
					  AND chapter_id = %d
					  AND interaction_type = %s",
					$user_id,
					$chapter_id,
					sanitize_key( $type )
				)
			);
		} else {
			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT 1 FROM {$wpdb->prefix}fictop_interactions
					WHERE anon_hash = %s
					  AND chapter_id = %d
					  AND interaction_type = %s",
					$anonymous_hash,
					$chapter_id,
					sanitize_key( $type )
				)
			);
		}

		return ! empty( $exists );
	}

	/**
	 * Get raw interaction rows indexed by type.
	 *
	 * @since 1.6.0
	 * @param int         $user_id         User ID.
	 * @param int         $chapter_id      Chapter ID.
	 * @param string|null $anonymous_hash  Binary anonymous hash.
	 * @return array<string,array<string,mixed>>
	 */
	private static function get_user_chapter_interactions_raw( $user_id, $chapter_id, $anonymous_hash = '' ) {
		$user_id        = absint( $user_id );
		$chapter_id     = absint( $chapter_id );
		$anonymous_hash = is_string( $anonymous_hash ) ? $anonymous_hash : '';
		if ( ! $chapter_id || ( ! $user_id && empty( $anonymous_hash ) ) ) {
			return array();
		}

		global $wpdb;
		$table = $wpdb->prefix . 'fictop_interactions';
		if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
			return array();
		}

		if ( $user_id > 0 ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT interaction_type, `value`, updated_at
					FROM {$wpdb->prefix}fictop_interactions
					WHERE user_id = %d
					  AND chapter_id = %d",
					$user_id,
					$chapter_id
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT interaction_type, `value`, updated_at
					FROM {$wpdb->prefix}fictop_interactions
					WHERE anon_hash = %s
					  AND chapter_id = %d",
					$anonymous_hash,
					$chapter_id
				),
				ARRAY_A
			);
		}

		$indexed = array();
		foreach ( (array) $rows as $row ) {
			$type = sanitize_key( $row['interaction_type'] ?? '' );
			if ( '' === $type ) {
				continue;
			}
			$indexed[ $type ] = $row;
		}

		return $indexed;
	}

	/**
	 * Resolve story ID from chapter ID.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @return int
	 */
	private static function get_story_id_from_chapter( $chapter_id ) {
		$chapter_id = absint( $chapter_id );
		if ( ! $chapter_id ) {
			return 0;
		}

		$chapter = get_post( $chapter_id );
		if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type ) {
			return 0;
		}

		return absint( $chapter->post_parent );
	}

	/**
	 * Get current week/month stamp pair.
	 *
	 * @since 1.6.0
	 * @return array{week:int,month:int}
	 */
	private static function get_period_stamps() {
		$timestamp = time();
		return array(
			'week'  => (int) wp_date( 'oW', $timestamp ),
			'month' => (int) wp_date( 'Ym', $timestamp ),
		);
	}

	/**
	 * Delete known interaction/stats transients.
	 *
	 * @since 1.6.0
	 * @param int $chapter_id Chapter ID.
	 * @param int $story_id   Story ID.
	 * @return void
	 */
	private static function delete_stats_cache( $chapter_id, $story_id ) {
		$chapter_id = absint( $chapter_id );
		$story_id   = absint( $story_id );

		if ( $chapter_id > 0 ) {
			delete_transient( 'fictop_chapter_' . $chapter_id . '_likes' );
			delete_transient( 'fictop_chapter_' . $chapter_id . '_rating' );
			delete_transient( 'fictop_chapter_views_' . $chapter_id );
			delete_transient( 'fictop_chapter_stats_' . $chapter_id );

			Fictop_Cache::delete( Fictop_Cache::get_key( 'chapter', 'view_count', $chapter_id ) );
		}

		if ( $story_id > 0 ) {
			delete_transient( 'fictop_story_' . $story_id . '_likes' );
			delete_transient( 'fictop_story_' . $story_id . '_rating' );
			delete_transient( 'fictop_story_views_' . $story_id );
			delete_transient( 'fictop_story_stats_' . $story_id );

			Fictop_Cache::delete( Fictop_Cache::get_key( 'story', 'view_count', $story_id ) );
		}
	}
}
