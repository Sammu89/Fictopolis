<?php
/**
 * Moderation Messages CRUD utility class.
 *
 * Provides static methods for creating, reading, and updating moderation
 * message threads and their chat entries.
 *
 * @package Fictopolis
 * @since   2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Moderation_Messages
 *
 * Static utility class for CRUD operations on moderation message threads.
 *
 * @package Fictopolis
 * @since   2.3.0
 */
class Fictop_Moderation_Messages {

	/**
	 * Valid target types for a moderation message.
	 *
	 * @since 2.3.0
	 * @var string[]
	 */
	private static $valid_target_types = array( 'story', 'chapter', 'user' );

	/**
	 * Valid status values for a moderation message thread.
	 *
	 * @since 2.3.0
	 * @var string[]
	 */
	private static $valid_statuses = array( 'unread', 'ignored', 'resolved', 'deleted' );

	/**
	 * Valid sender roles for thread entries.
	 *
	 * @since 2.4.0
	 * @var string[]
	 */
	private static $valid_sender_roles = array( 'author', 'moderator', 'system' );

	/**
	 * Valid thread contexts.
	 *
	 * restriction: author-initiated chat tied to blocked/suspended targets.
	 * direct_profile: moderator-initiated chat from profile moderation controls.
	 *
	 * @since 2.5.0
	 * @var string[]
	 */
	private static $valid_thread_contexts = array( 'restriction', 'direct_profile' );

	/**
	 * Normalize thread context to a known value.
	 *
	 * @since 2.5.0
	 * @param string $thread_context Context from input.
	 * @return string
	 */
	private static function normalize_thread_context( $thread_context ) {
		$thread_context = sanitize_key( (string) $thread_context );
		return in_array( $thread_context, self::$valid_thread_contexts, true ) ? $thread_context : 'restriction';
	}

	/**
	 * Get moderation messages table name.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	private static function get_messages_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'fictop_moderation_messages';
	}

	/**
	 * Get moderation message entries table name.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	private static function get_entries_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'fictop_moderation_message_entries';
	}

	/**
	 * Validate author and target context.
	 *
	 * @since 2.4.0
	 * @param int    $author_id   Author ID.
	 * @param string $target_type Target type.
	 * @param int    $target_id   Target ID.
	 * @return true|WP_Error
	 */
	private static function validate_author_target_context( $author_id, $target_type, $target_id ) {
		$author_id = (int) $author_id;
		if ( $author_id <= 0 ) {
			return new WP_Error(
				'invalid_author_id',
				__( 'Author ID must be a positive integer.', 'fictopolis' )
			);
		}

		if ( ! in_array( $target_type, self::$valid_target_types, true ) ) {
			return new WP_Error(
				'invalid_target_type',
				__( 'Target type must be one of: story, chapter, user.', 'fictopolis' )
			);
		}

		$target_id = (int) $target_id;
		if ( $target_id <= 0 ) {
			return new WP_Error(
				'invalid_target_id',
				__( 'Target ID must be a positive integer.', 'fictopolis' )
			);
		}

		if ( class_exists( 'Fictop_Blacklist' ) && Fictop_Blacklist::is_message_sender_blacklisted( $author_id ) ) {
			return new WP_Error(
				'author_blacklisted',
				__( 'You are unable to send messages at this time.', 'fictopolis' )
			);
		}

		if ( function_exists( 'fictop_get_restriction_context' ) ) {
			$context = fictop_get_restriction_context( $target_type, $target_id );
			if ( empty( $context['is_restricted'] ) ) {
				return new WP_Error(
					'target_not_restricted',
					__( 'This item is no longer restricted.', 'fictopolis' )
				);
			}

			if ( (int) $context['owner_id'] !== $author_id ) {
				return new WP_Error(
					'ownership_mismatch',
					__( 'Only the restricted author can message moderation about this item.', 'fictopolis' )
				);
			}
		}

		return true;
	}

	/**
	 * Insert a single entry in a moderation thread.
	 *
	 * @since 2.4.0
	 * @param int    $message_id   Thread ID.
	 * @param int    $sender_id    Sender user ID.
	 * @param string $sender_role  author|moderator|system.
	 * @param string $message_text Message body.
	 * @param bool   $is_internal  Internal-only note flag.
	 * @return int|false
	 */
	private static function insert_thread_entry( $message_id, $sender_id, $sender_role, $message_text, $is_internal = false ) {
		global $wpdb;

		$message_id = (int) $message_id;
		$sender_id  = (int) $sender_id;

		if ( $message_id <= 0 || $sender_id <= 0 ) {
			return false;
		}

		if ( ! in_array( $sender_role, self::$valid_sender_roles, true ) ) {
			return false;
		}

		$message_text = sanitize_textarea_field( $message_text );
		$length       = function_exists( 'mb_strlen' ) ? mb_strlen( $message_text ) : strlen( $message_text );
		if ( $length < 1 || $length > 1000 ) {
			return false;
		}

		$entries_table = self::get_entries_table_name();
		$result        = $wpdb->insert(
			$entries_table,
			array(
				'message_id'  => $message_id,
				'sender_id'   => $sender_id,
				'sender_role' => $sender_role,
				'message'     => $message_text,
				'is_internal' => $is_internal ? 1 : 0,
			),
			array( '%d', '%d', '%s', '%s', '%d' )
		);

		if ( false === $result ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Create a new moderation message thread with an initial author message.
	 *
	 * @since 2.3.0
	 * @param int    $author_id    Author ID.
	 * @param string $target_type  Target type.
	 * @param int    $target_id    Target ID.
	 * @param string $message_text Initial message body.
	 * @return int|WP_Error
	 */
	public static function create_message( $author_id, $target_type, $target_id, $message_text ) {
		global $wpdb;

		$validation = self::validate_author_target_context( $author_id, $target_type, $target_id );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$message_text = sanitize_textarea_field( $message_text );
		$length       = function_exists( 'mb_strlen' ) ? mb_strlen( $message_text ) : strlen( $message_text );
		if ( $length < 1 || $length > 1000 ) {
			return new WP_Error(
				'invalid_message_length',
				__( 'Message must be between 1 and 1000 characters.', 'fictopolis' )
			);
		}

		if ( self::has_active_message( $author_id, $target_type, $target_id ) ) {
			return new WP_Error(
				'already_messaged',
				__( 'An active moderation message from this author for this target already exists.', 'fictopolis' )
			);
		}

		$table       = self::get_messages_table_name();
		$current_sql = current_time( 'mysql' );

		$result = $wpdb->insert(
			$table,
			array(
				'author_id'            => (int) $author_id,
				'target_type'          => $target_type,
				'target_id'            => (int) $target_id,
				'thread_context'       => 'restriction',
				'message'              => $message_text,
				'status'               => 'unread',
				'unread_for_moderator' => 1,
				'unread_for_author'    => 0,
				'last_message_at'      => $current_sql,
			),
			array( '%d', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%s' )
		);

		if ( false === $result ) {
			return new WP_Error(
				'db_insert_failed',
				__( 'Failed to insert moderation message into the database.', 'fictopolis' )
			);
		}

		$message_id = (int) $wpdb->insert_id;
		$entry_id   = self::insert_thread_entry( $message_id, (int) $author_id, 'author', $message_text, false );

		if ( false === $entry_id ) {
			$wpdb->delete( $table, array( 'id' => $message_id ), array( '%d' ) );
			return new WP_Error(
				'db_entry_insert_failed',
				__( 'Failed to insert moderation thread entry.', 'fictopolis' )
			);
		}

		if ( function_exists( 'fictop_clear_restriction_reply_message' ) ) {
			fictop_clear_restriction_reply_message( $target_type, $target_id );
		}

		return $message_id;
	}

	/**
	 * Append an author message to an active thread or create a new thread.
	 *
	 * @since 2.4.0
	 * @param int    $author_id    Author ID.
	 * @param string $target_type  Target type.
	 * @param int    $target_id    Target ID.
	 * @param string $message_text Message body.
	 * @param string $thread_context Thread context ('restriction' or 'direct_profile').
	 * @return array|WP_Error {
	 *     @type int  $message_id Thread ID.
	 *     @type bool $created    True if a new thread was created.
	 * }
	 */
	public static function send_author_message( $author_id, $target_type, $target_id, $message_text, $thread_context = 'restriction' ) {
		global $wpdb;

		$thread_context = self::normalize_thread_context( $thread_context );

		$message_text = sanitize_textarea_field( $message_text );
		$length       = function_exists( 'mb_strlen' ) ? mb_strlen( $message_text ) : strlen( $message_text );
		if ( $length < 1 || $length > 1000 ) {
			return new WP_Error(
				'invalid_message_length',
				__( 'Message must be between 1 and 1000 characters.', 'fictopolis' )
			);
		}

		if ( class_exists( 'Fictop_Blacklist' ) && Fictop_Blacklist::is_message_sender_blacklisted( (int) $author_id ) ) {
			return new WP_Error(
				'author_blacklisted',
				__( 'You are unable to send messages at this time.', 'fictopolis' )
			);
		}

		if ( 'restriction' === $thread_context ) {
			$validation = self::validate_author_target_context( $author_id, $target_type, $target_id );
			if ( is_wp_error( $validation ) ) {
				return $validation;
			}
		} else {
			$target_type = sanitize_key( $target_type );
			$target_id   = absint( $target_id );
			$author_id   = absint( $author_id );
			if ( 'user' !== $target_type || $target_id !== $author_id ) {
				return new WP_Error(
					'invalid_direct_profile_target',
					__( 'Direct moderation chats must target the author profile.', 'fictopolis' )
				);
			}
		}

		$active = self::get_active_message( $author_id, $target_type, $target_id, $thread_context );
		if ( ! empty( $active['id'] ) ) {
			$message_id = (int) $active['id'];
			$entry_id   = self::insert_thread_entry( $message_id, (int) $author_id, 'author', $message_text, false );
			if ( false === $entry_id ) {
				return new WP_Error(
					'db_entry_insert_failed',
					__( 'Failed to send message. Please try again.', 'fictopolis' )
				);
			}

			$table       = self::get_messages_table_name();
			$current_sql = current_time( 'mysql' );
			$wpdb->update(
				$table,
				array(
					'message'              => $message_text,
					'updated_at'           => $current_sql,
					'last_message_at'      => $current_sql,
					'unread_for_moderator' => 1,
					'unread_for_author'    => 0,
				),
				array( 'id' => $message_id ),
				array( '%s', '%s', '%s', '%d', '%d' ),
				array( '%d' )
			);

			if ( 'restriction' === $thread_context && function_exists( 'fictop_clear_restriction_reply_message' ) ) {
				fictop_clear_restriction_reply_message( $target_type, $target_id );
			}

			return array(
				'message_id' => $message_id,
				'created'    => false,
			);
		}

		if ( 'direct_profile' === $thread_context ) {
			return new WP_Error(
				'thread_not_started',
				__( 'A moderator must start this conversation before you can reply.', 'fictopolis' )
			);
		}

		$new_thread_id = self::create_message( $author_id, $target_type, $target_id, $message_text );
		if ( is_wp_error( $new_thread_id ) ) {
			return $new_thread_id;
		}

		return array(
			'message_id' => (int) $new_thread_id,
			'created'    => true,
		);
	}

	/**
	 * Create or append a moderator-initiated direct profile thread.
	 *
	 * @since 2.5.0
	 * @param int    $author_id    Target author ID.
	 * @param int    $moderator_id Moderator ID.
	 * @param string $message_text Message body.
	 * @return array|WP_Error {
	 *     @type int  $message_id Thread ID.
	 *     @type bool $created    True if a new thread was created.
	 * }
	 */
	public static function send_direct_profile_message( $author_id, $moderator_id, $message_text ) {
		global $wpdb;

		$author_id    = absint( $author_id );
		$moderator_id = absint( $moderator_id );
		$message_text = sanitize_textarea_field( $message_text );
		$length       = function_exists( 'mb_strlen' ) ? mb_strlen( $message_text ) : strlen( $message_text );

		if ( $author_id <= 0 || $moderator_id <= 0 ) {
			return new WP_Error( 'invalid_participants', __( 'Invalid participants for direct moderation chat.', 'fictopolis' ) );
		}

		if ( $length < 1 || $length > 1000 ) {
			return new WP_Error(
				'invalid_message_length',
				__( 'Message must be between 1 and 1000 characters.', 'fictopolis' )
			);
		}

		$target_user = get_userdata( $author_id );
		if ( ! $target_user ) {
			return new WP_Error( 'invalid_author', __( 'Target user not found.', 'fictopolis' ) );
		}

		$active = self::get_active_message( $author_id, 'user', $author_id, 'direct_profile' );
		if ( ! empty( $active['id'] ) ) {
			$message_id = (int) $active['id'];
			$result     = self::send_moderator_message( $message_id, $moderator_id, $message_text );
			if ( is_wp_error( $result ) ) {
				return $result;
			}

			return array(
				'message_id' => $message_id,
				'created'    => false,
			);
		}

		$table       = self::get_messages_table_name();
		$current_sql = current_time( 'mysql' );

		$result = $wpdb->insert(
			$table,
			array(
				'author_id'            => $author_id,
				'target_type'          => 'user',
				'target_id'            => $author_id,
				'thread_context'       => 'direct_profile',
				'message'              => $message_text,
				'status'               => 'unread',
				'unread_for_moderator' => 0,
				'unread_for_author'    => 1,
				'moderator_id'         => $moderator_id,
				'author_reply'         => $message_text,
				'last_message_at'      => $current_sql,
			),
			array( '%d', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s' )
		);

		if ( false === $result ) {
			return new WP_Error(
				'db_insert_failed',
				__( 'Failed to start direct moderation chat.', 'fictopolis' )
			);
		}

		$message_id = (int) $wpdb->insert_id;
		$entry_id   = self::insert_thread_entry( $message_id, $moderator_id, 'moderator', $message_text, false );

		if ( false === $entry_id ) {
			$wpdb->delete( $table, array( 'id' => $message_id ), array( '%d' ) );
			return new WP_Error(
				'db_entry_insert_failed',
				__( 'Failed to insert moderation thread entry.', 'fictopolis' )
			);
		}

		return array(
			'message_id' => $message_id,
			'created'    => true,
		);
	}

	/**
	 * Append a moderator-visible message to a thread.
	 *
	 * @since 2.4.0
	 * @param int    $message_id   Thread ID.
	 * @param int    $moderator_id Moderator ID.
	 * @param string $message_text Message body.
	 * @return bool|WP_Error
	 */
	public static function send_moderator_message( $message_id, $moderator_id, $message_text ) {
		global $wpdb;

		$message_id   = (int) $message_id;
		$moderator_id = (int) $moderator_id;
		if ( $message_id <= 0 || $moderator_id <= 0 ) {
			return new WP_Error( 'invalid_message', __( 'Invalid message thread.', 'fictopolis' ) );
		}

		$thread = self::get_message( $message_id );
		if ( ! $thread ) {
			return new WP_Error( 'thread_not_found', __( 'Message thread not found.', 'fictopolis' ) );
		}

		if ( 'unread' !== $thread['status'] ) {
			return new WP_Error( 'thread_closed', __( 'This message thread is closed.', 'fictopolis' ) );
		}

		if (
			function_exists( 'fictop_is_mod_chat_closed' )
			&& ! empty( $thread['target_type'] )
			&& ! empty( $thread['target_id'] )
			&& fictop_is_mod_chat_closed( $thread['target_type'], (int) $thread['target_id'] )
		) {
			return new WP_Error( 'chat_closed', __( 'The moderation chat is closed for this item.', 'fictopolis' ) );
		}

		$message_text = sanitize_textarea_field( $message_text );
		$length       = function_exists( 'mb_strlen' ) ? mb_strlen( $message_text ) : strlen( $message_text );
		if ( $length < 1 || $length > 1000 ) {
			return new WP_Error(
				'invalid_message_length',
				__( 'Message must be between 1 and 1000 characters.', 'fictopolis' )
			);
		}

		$entry_id = self::insert_thread_entry( $message_id, $moderator_id, 'moderator', $message_text, false );
		if ( false === $entry_id ) {
			return new WP_Error(
				'db_entry_insert_failed',
				__( 'Failed to send moderator reply.', 'fictopolis' )
			);
		}

		$table       = self::get_messages_table_name();
		$current_sql = current_time( 'mysql' );
		$wpdb->update(
			$table,
			array(
				'moderator_id'         => $moderator_id,
				'author_reply'         => $message_text,
				'updated_at'           => $current_sql,
				'last_message_at'      => $current_sql,
				'unread_for_moderator' => 0,
				'unread_for_author'    => 1,
			),
			array( 'id' => $message_id ),
			array( '%d', '%s', '%s', '%s', '%d', '%d' ),
			array( '%d' )
		);

		return true;
	}

	/**
	 * Checks whether an active unread thread already exists from a given author
	 * for a given target.
	 *
	 * @since 2.3.0
	 * @param int    $author_id   Author ID.
	 * @param string $target_type Target type.
	 * @param int    $target_id   Target ID.
	 * @param string $thread_context Thread context.
	 * @return bool
	 */
	public static function has_active_message( $author_id, $target_type, $target_id, $thread_context = 'restriction' ) {
		global $wpdb;

		$thread_context = self::normalize_thread_context( $thread_context );
		$count          = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}fictop_moderation_messages
				WHERE author_id = %d
				  AND target_type = %s
				  AND target_id = %d
				  AND thread_context = %s
				  AND status = 'unread'",
				(int) $author_id,
				$target_type,
				(int) $target_id,
				$thread_context
			)
		);

		return ( (int) $count ) > 0;
	}

	/**
	 * Check if the active thread has unread moderator replies for author.
	 *
	 * @since 2.4.0
	 * @param int    $author_id   Author ID.
	 * @param string $target_type Target type.
	 * @param int    $target_id   Target ID.
	 * @param string $thread_context Thread context.
	 * @return bool
	 */
	public static function active_thread_has_unread_for_author( $author_id, $target_type, $target_id, $thread_context = 'restriction' ) {
		$active = self::get_active_message( $author_id, $target_type, $target_id, $thread_context );
		return ! empty( $active['unread_for_author'] );
	}

	/**
	 * Retrieve the current unread thread for an author/target pair.
	 *
	 * @since 2.3.0
	 * @param int    $author_id   Author ID.
	 * @param string $target_type Target type.
	 * @param int    $target_id   Target ID.
	 * @param string $thread_context Thread context.
	 * @return array|null
	 */
	public static function get_active_message( $author_id, $target_type, $target_id, $thread_context = 'restriction' ) {
		global $wpdb;

		$thread_context = self::normalize_thread_context( $thread_context );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}fictop_moderation_messages
				WHERE author_id = %d
				  AND target_type = %s
				  AND target_id = %d
				  AND thread_context = %s
				  AND status = 'unread'
				ORDER BY COALESCE(last_message_at, created_at) DESC, id DESC
				LIMIT 1",
				(int) $author_id,
				$target_type,
				(int) $target_id,
				$thread_context
			),
			ARRAY_A
		);

		return $row ? $row : null;
	}

	/**
	 * Retrieve a single moderation thread by ID.
	 *
	 * @since 2.3.0
	 * @param int $id Thread ID.
	 * @return array|null
	 */
	public static function get_message( $id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}fictop_moderation_messages WHERE id = %d",
				(int) $id
			),
			ARRAY_A
		);

		return $row ? $row : null;
	}

	/**
	 * Get thread entries (chat messages).
	 *
	 * @since 2.4.0
	 * @param int  $message_id       Thread ID.
	 * @param bool $include_internal Whether to include internal moderator notes.
	 * @return array
	 */
	public static function get_message_entries( $message_id, $include_internal = false ) {
		global $wpdb;

		$message_id = (int) $message_id;
		if ( $message_id <= 0 ) {
			return array();
		}

		$where_sql    = 'WHERE message_id = %d';
		$prepare_args = array( $message_id );

		if ( ! $include_internal ) {
			$where_sql     .= ' AND is_internal = %d';
			$prepare_args[] = 0;
		}

		$sql  = "SELECT * FROM {$wpdb->prefix}fictop_moderation_message_entries {$where_sql} ORDER BY id ASC";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $prepare_args ), ARRAY_A ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- The conditions are fixed texts with placeholders, and the order is from the list above.

		return $rows ? $rows : array();
	}

	/**
	 * Mark a thread as read for moderator.
	 *
	 * @since 2.4.0
	 * @param int $message_id Thread ID.
	 * @return bool
	 */
	public static function mark_thread_read_for_moderator( $message_id ) {
		global $wpdb;

		$message_id = (int) $message_id;
		if ( $message_id <= 0 ) {
			return false;
		}

		$table  = self::get_messages_table_name();
		$result = $wpdb->update(
			$table,
			array( 'unread_for_moderator' => 0 ),
			array( 'id' => $message_id ),
			array( '%d' ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Mark a thread as read for author.
	 *
	 * @since 2.4.0
	 * @param int $message_id Thread ID.
	 * @return bool
	 */
	public static function mark_thread_read_for_author( $message_id ) {
		global $wpdb;

		$message_id = (int) $message_id;
		if ( $message_id <= 0 ) {
			return false;
		}

		$table  = self::get_messages_table_name();
		$result = $wpdb->update(
			$table,
			array( 'unread_for_author' => 0 ),
			array( 'id' => $message_id ),
			array( '%d' ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Count open threads that need moderator attention.
	 *
	 * @since 2.4.0
	 * @return int
	 */
	public static function count_needing_moderator() {
		global $wpdb;

		$count = $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}fictop_moderation_messages WHERE status = 'unread' AND unread_for_moderator = 1"
		);

		return (int) $count;
	}

	/**
	 * Retrieve moderation threads based on filter arguments.
	 *
	 * @since 2.3.0
	 * @param array $args Query args.
	 * @return array
	 */
	public static function get_messages( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'               => '',
			'target_type'          => '',
			'author_id'            => 0,
			'thread_context'       => '',
			'unread_for_moderator' => null,
			'unread_for_author'    => null,
			'limit'                => 25,
			'offset'               => 0,
			'orderby'              => 'last_message_at',
			'order'                => 'DESC',
		);

		$args = wp_parse_args( $args, $defaults );

		$where_clauses = array();
		$prepare_args  = array();

		if ( ! empty( $args['status'] ) ) {
			if ( is_array( $args['status'] ) ) {
				$placeholders    = implode( ', ', array_fill( 0, count( $args['status'] ), '%s' ) );
				$where_clauses[] = "status IN ({$placeholders})";
				foreach ( $args['status'] as $s ) {
					$prepare_args[] = $s;
				}
			} else {
				$where_clauses[] = 'status = %s';
				$prepare_args[]  = $args['status'];
			}
		}

		if ( ! empty( $args['target_type'] ) ) {
			$where_clauses[] = 'target_type = %s';
			$prepare_args[]  = $args['target_type'];
		}

		if ( ! empty( $args['author_id'] ) ) {
			$where_clauses[] = 'author_id = %d';
			$prepare_args[]  = (int) $args['author_id'];
		}

		if ( ! empty( $args['thread_context'] ) ) {
			$where_clauses[] = 'thread_context = %s';
			$prepare_args[]  = self::normalize_thread_context( $args['thread_context'] );
		}

		if ( null !== $args['unread_for_moderator'] ) {
			$where_clauses[] = 'unread_for_moderator = %d';
			$prepare_args[]  = (int) ! empty( $args['unread_for_moderator'] );
		}

		if ( null !== $args['unread_for_author'] ) {
			$where_clauses[] = 'unread_for_author = %d';
			$prepare_args[]  = (int) ! empty( $args['unread_for_author'] );
		}

		$where_sql = $where_clauses ? 'WHERE ' . implode( ' AND ', $where_clauses ) : '';

		$allowed_orderby = array( 'id', 'author_id', 'target_type', 'target_id', 'status', 'created_at', 'updated_at', 'last_message_at' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'last_message_at';
		$order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		$limit  = max( 1, (int) $args['limit'] );
		$offset = max( 0, (int) $args['offset'] );

		$prepare_args[] = $limit;
		$prepare_args[] = $offset;

		if ( 'last_message_at' === $orderby ) {
			$sql = "SELECT * FROM {$wpdb->prefix}fictop_moderation_messages {$where_sql} ORDER BY COALESCE(last_message_at, created_at) {$order}, id {$order} LIMIT %d OFFSET %d";
		} else {
			$sql = "SELECT * FROM {$wpdb->prefix}fictop_moderation_messages {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		}

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $prepare_args ), ARRAY_A ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- The conditions are fixed texts with placeholders, and the order is from the list above.

		return $rows ? $rows : array();
	}

	/**
	 * Count moderation threads matching the given filter arguments.
	 *
	 * @since 2.3.0
	 * @param array $args Query args.
	 * @return int
	 */
	public static function count_messages( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'               => '',
			'target_type'          => '',
			'author_id'            => 0,
			'thread_context'       => '',
			'unread_for_moderator' => null,
			'unread_for_author'    => null,
		);

		$args = wp_parse_args( $args, $defaults );

		$where_clauses = array();
		$prepare_args  = array();

		if ( ! empty( $args['status'] ) ) {
			if ( is_array( $args['status'] ) ) {
				$placeholders    = implode( ', ', array_fill( 0, count( $args['status'] ), '%s' ) );
				$where_clauses[] = "status IN ({$placeholders})";
				foreach ( $args['status'] as $s ) {
					$prepare_args[] = $s;
				}
			} else {
				$where_clauses[] = 'status = %s';
				$prepare_args[]  = $args['status'];
			}
		}

		if ( ! empty( $args['target_type'] ) ) {
			$where_clauses[] = 'target_type = %s';
			$prepare_args[]  = $args['target_type'];
		}

		if ( ! empty( $args['author_id'] ) ) {
			$where_clauses[] = 'author_id = %d';
			$prepare_args[]  = (int) $args['author_id'];
		}

		if ( ! empty( $args['thread_context'] ) ) {
			$where_clauses[] = 'thread_context = %s';
			$prepare_args[]  = self::normalize_thread_context( $args['thread_context'] );
		}

		if ( null !== $args['unread_for_moderator'] ) {
			$where_clauses[] = 'unread_for_moderator = %d';
			$prepare_args[]  = (int) ! empty( $args['unread_for_moderator'] );
		}

		if ( null !== $args['unread_for_author'] ) {
			$where_clauses[] = 'unread_for_author = %d';
			$prepare_args[]  = (int) ! empty( $args['unread_for_author'] );
		}

		$where_sql = $where_clauses ? 'WHERE ' . implode( ' AND ', $where_clauses ) : '';
		$sql       = "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_moderation_messages {$where_sql}";

		if ( $prepare_args ) {
			$count = $wpdb->get_var( $wpdb->prepare( $sql, $prepare_args ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- The conditions are fixed texts with placeholders, and the order is from the list above.
		} else {
			$count = $wpdb->get_var( $sql ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- The conditions are fixed texts with placeholders, and the order is from the list above.
		}

		return (int) $count;
	}

	/**
	 * Returns a summary of thread counts grouped by status.
	 *
	 * @since 2.3.0
	 * @return array
	 */
	public static function get_status_counts() {
		global $wpdb;

		$rows = $wpdb->get_results(
			"SELECT status, COUNT(*) AS cnt FROM {$wpdb->prefix}fictop_moderation_messages GROUP BY status",
			ARRAY_A
		);

		$counts = array(
			'unread'   => 0,
			'ignored'  => 0,
			'resolved' => 0,
			'all'      => 0,
		);

		if ( $rows ) {
			foreach ( $rows as $row ) {
				$status = $row['status'];
				$n      = (int) $row['cnt'];

				if ( array_key_exists( $status, $counts ) ) {
					$counts[ $status ] = $n;
				}

				$counts['all'] += $n;
			}
		}

		return $counts;
	}

	/**
	 * Update thread status and optional metadata.
	 *
	 * @since 2.3.0
	 * @param int    $message_id   Thread ID.
	 * @param string $new_status   unread|ignored|resolved|deleted.
	 * @param int    $moderator_id Moderator ID.
	 * @param string $note         Internal note.
	 * @param string $author_reply Optional author-visible reply.
	 * @return bool
	 */
	public static function update_status( $message_id, $new_status, $moderator_id = 0, $note = '', $author_reply = '' ) {
		global $wpdb;

		$message_id = (int) $message_id;
		if ( $message_id <= 0 ) {
			return false;
		}

		if ( ! in_array( $new_status, self::$valid_statuses, true ) ) {
			return false;
		}

		$table       = self::get_messages_table_name();
		$current_sql = current_time( 'mysql' );

		$data   = array(
			'status'               => $new_status,
			'updated_at'           => $current_sql,
			'unread_for_moderator' => 'unread' === $new_status ? 1 : 0,
		);
		$format = array( '%s', '%s', '%d' );

		$moderator_id = (int) $moderator_id;
		if ( $moderator_id > 0 ) {
			$data['moderator_id'] = $moderator_id;
			$format[]             = '%d';
		}

		$note = sanitize_textarea_field( $note );
		if ( '' !== $note ) {
			$data['moderator_note'] = $note;
			$format[]               = '%s';
		}

		$author_reply = sanitize_textarea_field( $author_reply );
		if ( '' !== $author_reply ) {
			$data['author_reply']      = $author_reply;
			$data['unread_for_author'] = 1;
			$data['last_message_at']   = $current_sql;
			$format[]                  = '%s';
			$format[]                  = '%d';
			$format[]                  = '%s';

			if ( $moderator_id > 0 ) {
				self::insert_thread_entry( $message_id, $moderator_id, 'moderator', $author_reply, false );
			}
		} else {
			$data['unread_for_author'] = 0;
			$format[]                  = '%d';
		}

		$result = $wpdb->update(
			$table,
			$data,
			array( 'id' => $message_id ),
			$format,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete old resolved and deleted threads and their entries.
	 *
	 * @since 2.3.0
	 * @param int $days_old Minimum age in days.
	 * @return int Number of deleted thread rows.
	 */
	public static function cleanup_old_messages( $days_old = 90 ) {
		global $wpdb;

		$days_old = max( 1, (int) $days_old );

		$thread_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}fictop_moderation_messages
				WHERE status IN ('resolved', 'deleted')
				  AND created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
				$days_old
			)
		);

		if ( empty( $thread_ids ) ) {
			return 0;
		}

		$thread_ids = array_map( 'absint', $thread_ids );
		$thread_ids = array_filter( $thread_ids );
		if ( empty( $thread_ids ) ) {
			return 0;
		}

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}fictop_moderation_message_entries WHERE message_id IN (" . implode( ', ', array_fill( 0, count( $thread_ids ), '%d' ) ) . ')',
				$thread_ids
			)
		);

		$result = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}fictop_moderation_messages WHERE id IN (" . implode( ', ', array_fill( 0, count( $thread_ids ), '%d' ) ) . ')',
				$thread_ids
			)
		);

		return ( false === $result ) ? 0 : (int) $result;
	}
}
