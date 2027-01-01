<?php
/**
 * Privacy Class
 *
 * Adds the plugin's data to the WordPress tools that export and erase
 * personal data, and removes it when a user is deleted.
 *
 * @package Fictopolis
 * @since 2.7.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Privacy
 *
 * @since 2.7.0
 */
class Fictop_Privacy {

	/**
	 * Rows read from each table per export page.
	 */
	const EXPORT_BATCH_SIZE = 200;

	/**
	 * User meta that only serves the person it belongs to.
	 */
	const PERSONAL_META = array(
		'_fictop_avatar_url',
		'fictop_notification_settings',
		'fictop_frontend_preview_mode',
		'fictop_last_login',
	);

	/**
	 * Initialize privacy hooks
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_policy_content' ) );
		add_action( 'delete_user', array( __CLASS__, 'on_delete_user' ), 10, 2 );
		add_action( 'deleted_user', array( __CLASS__, 'on_deleted_user' ), 10, 3 );
	}

	/**
	 * Register the exporter
	 *
	 * @since 2.7.0
	 * @param array $exporters Registered exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['fictopolis'] = array(
			'exporter_friendly_name' => __( 'Fictopolis', 'fictopolis' ),
			'callback'               => array( __CLASS__, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Register the eraser
	 *
	 * @since 2.7.0
	 * @param array $erasers Registered erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['fictopolis'] = array(
			'eraser_friendly_name' => __( 'Fictopolis', 'fictopolis' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * Export the personal data of an email address
	 *
	 * @since 2.7.0
	 * @param string $email Email address.
	 * @param int    $page  Page, from 1.
	 * @return array{data:array,done:bool}
	 */
	public static function export( $email, $page = 1 ) {
		global $wpdb;

		$user    = get_user_by( 'email', $email );
		$user_id = $user ? (int) $user->ID : 0;
		$page    = max( 1, (int) $page );
		$data    = array();
		$done    = true;

		foreach ( self::get_export_queries( $email, $user_id ) as $group_id => $group ) {
			$sql    = $group['sql'] . ' ORDER BY id LIMIT %d OFFSET %d';
			$values = array_merge( $group['values'], array( self::EXPORT_BATCH_SIZE, ( $page - 1 ) * self::EXPORT_BATCH_SIZE ) );
			$rows   = $wpdb->get_results( $wpdb->prepare( $sql, $values ), ARRAY_A ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- The queries are fixed, in get_export_queries(), and their values go through prepare().

			foreach ( (array) $rows as $row ) {
				$data[] = self::get_export_item( $group_id, $group['label'], $row['id'], call_user_func( $group['format'], $row ) );
			}

			if ( count( (array) $rows ) === self::EXPORT_BATCH_SIZE ) {
				$done = false;
			}
		}

		if ( $user && 1 === $page ) {
			$data = array_merge( $data, self::export_account( $user ) );
		}

		return array(
			'data' => $data,
			'done' => $done,
		);
	}

	/**
	 * Get the queries that read the exported tables
	 *
	 * @since 2.7.0
	 * @param string $email   Email address.
	 * @param int    $user_id User ID, 0 when the address has no account.
	 * @return array<string,array{label:string,sql:string,values:array,format:callable}>
	 */
	private static function get_export_queries( $email, $user_id ) {
		global $wpdb;

		$queries = array(
			'fictop-subscriptions' => array(
				'label'  => __( 'Email subscriptions', 'fictopolis' ),
				'sql'    => "SELECT id, target_id, subscription_type, created_at FROM {$wpdb->prefix}fictop_email_subscriptions WHERE email = %s",
				'values' => array( $email ),
				'format' => function ( $row ) {
					return array(
						__( 'Subscribed to', 'fictopolis' ) => 'author' === $row['subscription_type'] ? self::get_user_name( $row['target_id'] ) : self::get_post_name( $row['target_id'] ),
						__( 'Date', 'fictopolis' ) => $row['created_at'],
					);
				},
			),
		);

		if ( ! $user_id ) {
			return $queries;
		}

		return $queries + array(
			'fictop-interactions'  => array(
				'label'  => __( 'Follows, likes, ratings and views', 'fictopolis' ),
				'sql'    => "SELECT id, chapter_id, interaction_type, value, created_at FROM {$wpdb->prefix}fictop_interactions WHERE user_id = %d",
				'values' => array( $user_id ),
				'format' => function ( $row ) {
					return array(
						__( 'Type', 'fictopolis' )    => $row['interaction_type'],
						__( 'Content', 'fictopolis' ) => 'follow_author' === $row['interaction_type'] ? self::get_user_name( $row['chapter_id'] ) : self::get_post_name( $row['chapter_id'] ),
						__( 'Rating', 'fictopolis' )  => 'rating' === $row['interaction_type'] ? $row['value'] : '',
						__( 'Date', 'fictopolis' )    => $row['created_at'],
					);
				},
			),
			'fictop-reading'       => array(
				'label'  => __( 'Chapters read', 'fictopolis' ),
				'sql'    => "SELECT id, story_id, chapter_number, marked_at FROM {$wpdb->prefix}fictop_reading_progress WHERE user_id = %d",
				'values' => array( $user_id ),
				'format' => function ( $row ) {
					return array(
						__( 'Story', 'fictopolis' ) => self::get_post_name( $row['story_id'] ),
						__( 'Chapter Number', 'fictopolis' ) => $row['chapter_number'],
						__( 'Date', 'fictopolis' )  => $row['marked_at'],
					);
				},
			),
			'fictop-notifications' => array(
				'label'  => __( 'Notifications', 'fictopolis' ),
				'sql'    => "SELECT id, message, created_at FROM {$wpdb->prefix}fictop_notifications WHERE user_id = %d",
				'values' => array( $user_id ),
				'format' => function ( $row ) {
					return array(
						__( 'Message', 'fictopolis' ) => $row['message'],
						__( 'Date', 'fictopolis' )    => $row['created_at'],
					);
				},
			),
			'fictop-coauthor'      => array(
				'label'  => __( 'Co-author invitations', 'fictopolis' ),
				'sql'    => "SELECT id, story_id, status, created_at FROM {$wpdb->prefix}fictop_coauthors WHERE user_id = %d",
				'values' => array( $user_id ),
				'format' => function ( $row ) {
					return array(
						__( 'Story', 'fictopolis' )  => self::get_post_name( $row['story_id'] ),
						__( 'Status', 'fictopolis' ) => $row['status'],
						__( 'Date', 'fictopolis' )   => $row['created_at'],
					);
				},
			),
			'fictop-collections'   => array(
				'label'  => __( 'Collections', 'fictopolis' ),
				'sql'    => "SELECT ID AS id, post_title, post_content, post_status, post_date FROM {$wpdb->posts} WHERE post_type = 'fictop_collection' AND post_author = %d",
				'values' => array( $user_id ),
				'format' => function ( $row ) {
					return array(
						__( 'Title', 'fictopolis' )       => $row['post_title'],
						__( 'Description', 'fictopolis' ) => $row['post_content'],
						__( 'Private', 'fictopolis' )     => 'private' === $row['post_status'] ? __( 'Yes', 'fictopolis' ) : __( 'No', 'fictopolis' ),
						__( 'Stories', 'fictopolis' )     => implode( ', ', array_map( array( __CLASS__, 'get_post_name' ), Fictop_Collections::get_visible_story_ids( $row['id'] ) ) ),
						__( 'Date', 'fictopolis' )        => $row['post_date'],
					);
				},
			),
			'fictop-reports'       => array(
				'label'  => __( 'Reports sent', 'fictopolis' ),
				'sql'    => "SELECT id, reported_item_id, reported_item_type, reporter_ip, reason, details, created_at FROM {$wpdb->prefix}fictop_reports WHERE reporter_id = %d",
				'values' => array( $user_id ),
				'format' => function ( $row ) {
					return array(
						__( 'Content', 'fictopolis' )    => $row['reported_item_type'] . ' ' . $row['reported_item_id'],
						__( 'Reason', 'fictopolis' )     => fictop_get_block_reason_label( $row['reason'] ),
						__( 'Details', 'fictopolis' )    => $row['details'],
						__( 'IP address', 'fictopolis' ) => $row['reporter_ip'],
						__( 'Date', 'fictopolis' )       => $row['created_at'],
					);
				},
			),
			'fictop-messages'      => array(
				'label'  => __( 'Messages with moderators', 'fictopolis' ),
				'sql'    => "SELECT id, sender_id, message, created_at FROM {$wpdb->prefix}fictop_moderation_message_entries WHERE is_internal = 0 AND message_id IN ( SELECT id FROM {$wpdb->prefix}fictop_moderation_messages WHERE author_id = %d )",
				'values' => array( $user_id ),
				'format' => function ( $row ) use ( $user_id ) {
					return array(
						__( 'From', 'fictopolis' )    => (int) $row['sender_id'] === $user_id ? self::get_user_name( $user_id ) : __( 'Moderator', 'fictopolis' ),
						__( 'Message', 'fictopolis' ) => $row['message'],
						__( 'Date', 'fictopolis' )    => $row['created_at'],
					);
				},
			),
			'fictop-moderation'    => array(
				'label'  => __( 'Moderation actions', 'fictopolis' ),
				'sql'    => "SELECT id, action, reason, created_at FROM {$wpdb->prefix}fictop_moderation_log WHERE target_type = 'user' AND target_id = %d",
				'values' => array( $user_id ),
				'format' => function ( $row ) {
					return array(
						__( 'Action', 'fictopolis' ) => $row['action'],
						__( 'Reason', 'fictopolis' ) => $row['reason'],
						__( 'Date', 'fictopolis' )   => $row['created_at'],
					);
				},
			),
		);
	}

	/**
	 * Export the data kept in the user account and in the logs
	 *
	 * @since 2.7.0
	 * @param WP_User $user User.
	 * @return array Export items.
	 */
	private static function export_account( $user ) {
		$last_login = (int) get_user_meta( $user->ID, 'fictop_last_login', true );
		$settings   = get_user_meta( $user->ID, 'fictop_notification_settings', true );
		$items      = array(
			self::get_export_item(
				'fictop-account',
				__( 'Fanfiction account', 'fictopolis' ),
				$user->ID,
				array(
					__( 'Avatar', 'fictopolis' )     => get_user_meta( $user->ID, '_fictop_avatar_url', true ),
					__( 'Last login', 'fictopolis' ) => $last_login ? wp_date( 'Y-m-d H:i:s', $last_login ) : '',
					__( 'Notification settings', 'fictopolis' ) => $settings ? wp_json_encode( $settings ) : '',
					__( 'Stories not allowed in collections', 'fictopolis' ) => get_user_meta( $user->ID, Fictop_Collections::OPT_OUT_META, true ) ? __( 'Yes', 'fictopolis' ) : '',
					__( 'Favorites shown on the profile', 'fictopolis' ) => get_user_meta( $user->ID, Fictop_Follows::PUBLIC_META, true ) ? __( 'Yes', 'fictopolis' ) : '',
					__( 'Where you stopped reading', 'fictopolis' ) => Fictop_Reading_Position::get_all( $user->ID ) ? wp_json_encode( Fictop_Reading_Position::get_all( $user->ID ) ) : '',
					__( 'Suspension reason', 'fictopolis' ) => trim( get_user_meta( $user->ID, 'fictop_suspension_reason', true ) . ' ' . get_user_meta( $user->ID, 'fictop_suspension_reason_text', true ) ),
				)
			),
		);

		foreach ( (array) get_option( Fictop_Security::SECURITY_LOG_OPTION, array() ) as $index => $entry ) {
			if ( is_array( $entry ) && (int) $entry['user_id'] === $user->ID ) {
				$items[] = self::get_export_item(
					'fictop-security',
					__( 'Security events', 'fictopolis' ),
					$index,
					array(
						__( 'Event', 'fictopolis' )      => $entry['event_type'],
						__( 'IP address', 'fictopolis' ) => $entry['ip'],
						__( 'Browser', 'fictopolis' )    => $entry['user_agent'],
						__( 'Date', 'fictopolis' )       => $entry['timestamp'],
					)
				);
			}
		}

		return $items;
	}

	/**
	 * Build an export item, without the empty values
	 *
	 * @since 2.7.0
	 * @param string     $group_id Group ID.
	 * @param string     $label    Group label.
	 * @param int|string $id       Item ID.
	 * @param array      $values   Values by name.
	 * @return array
	 */
	private static function get_export_item( $group_id, $label, $id, $values ) {
		$data = array();
		foreach ( $values as $name => $value ) {
			if ( '' !== (string) $value ) {
				$data[] = array(
					'name'  => $name,
					'value' => esc_html( $value ),
				);
			}
		}

		return array(
			'group_id'    => $group_id,
			'group_label' => $label,
			'item_id'     => $group_id . '-' . $id,
			'data'        => $data,
		);
	}

	/**
	 * Erase the personal data of an email address
	 *
	 * @since 2.7.0
	 * @param string $email Email address.
	 * @return array{items_removed:bool,items_retained:bool,messages:array,done:bool}
	 */
	public static function erase( $email ) {
		$user     = get_user_by( 'email', $email );
		$removed  = self::erase_subscriptions( $email );
		$messages = array();

		if ( $user ) {
			$is_banned = '1' === (string) get_user_meta( $user->ID, 'fictop_banned', true );
			$removed  += self::erase_user_data( $user->ID, ! $is_banned );

			if ( $is_banned ) {
				$messages[] = __( 'This user is suspended, so the messages with moderators were kept.', 'fictopolis' );
			}
			if ( count_user_posts( $user->ID, array( 'fictopolis_story', 'fictopolis_chapter' ) ) || Fictop_Coauthors::get_user_coauthored_stories( $user->ID ) ) {
				$messages[] = __( 'Stories and chapters were kept. Deleting the user removes the stories that are only theirs. Stories with a co-author pass to the co-author.', 'fictopolis' );
			}
			if ( count_user_posts( $user->ID, Fictop_Series::POST_TYPE ) ) {
				$messages[] = __( 'Series were kept. They stay without an owner when the user is deleted.', 'fictopolis' );
			}
			if ( self::has_moderation_records( $user->ID ) ) {
				$messages[] = __( 'The history of moderation actions was kept.', 'fictopolis' );
			}
		}

		return array(
			'items_removed'  => $removed > 0,
			'items_retained' => (bool) $messages,
			'messages'       => $messages,
			'done'           => true,
		);
	}

	/**
	 * Delete the stories of a user whose account is about to be deleted
	 *
	 * A story with a co-author passes to the co-author instead.
	 *
	 * @since 2.8.0
	 * @param int      $user_id  User ID.
	 * @param int|null $reassign User who receives the posts.
	 * @return void
	 */
	public static function on_delete_user( $user_id, $reassign ) {
		global $wpdb;

		$user_id   = (int) $user_id;
		$story_ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'fictopolis_story' AND post_author = %d", $user_id ) ) );

		foreach ( $story_ids as $story_id ) {
			$new_author_id = $reassign ? (int) $reassign : self::get_next_author( $story_id );
			if ( $new_author_id ) {
				self::give_post( $story_id, $user_id, $new_author_id );
				// The author of a story is not also its co-author.
				$wpdb->delete(
					$wpdb->prefix . 'fictop_coauthors',
					array(
						'story_id' => $story_id,
						'user_id'  => $new_author_id,
					),
					array( '%d', '%d' )
				);
				Fictop_Search_Index::update_index( $story_id );
				continue;
			}

			$chapter_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'fictopolis_chapter' AND post_parent = %d", $story_id ) );
			foreach ( $chapter_ids as $chapter_id ) {
				$wpdb->delete( $wpdb->prefix . 'fictop_interactions', array( 'chapter_id' => $chapter_id ), array( '%d' ) );
				wp_delete_post( (int) $chapter_id, true );
			}
			$wpdb->delete(
				$wpdb->prefix . 'fictop_interactions',
				array(
					'chapter_id'       => $story_id,
					'interaction_type' => 'follow',
				),
				array( '%d', '%s' )
			);
			wp_delete_post( $story_id, true );
		}

		if ( $reassign ) {
			return;
		}

		// What is left are chapters in stories that stay. They go with the story.
		$chapters = $wpdb->get_results( $wpdb->prepare( "SELECT c.ID, s.post_author FROM {$wpdb->posts} c INNER JOIN {$wpdb->posts} s ON s.ID = c.post_parent WHERE c.post_type = 'fictopolis_chapter' AND c.post_author = %d", $user_id ) );
		foreach ( $chapters as $chapter ) {
			self::give_post( (int) $chapter->ID, $user_id, (int) $chapter->post_author );
		}
	}

	/**
	 * Get the co-author who receives a story, the oldest one who is not suspended if possible
	 *
	 * @since 2.8.0
	 * @param int $story_id Story ID.
	 * @return int User ID, 0 when the story has no co-author.
	 */
	private static function get_next_author( $story_id ) {
		$coauthor_ids = array_map( 'intval', wp_list_pluck( Fictop_Coauthors::get_story_coauthors( $story_id ), 'ID' ) );
		foreach ( $coauthor_ids as $coauthor_id ) {
			if ( '1' !== (string) get_user_meta( $coauthor_id, 'fictop_banned', true ) ) {
				return $coauthor_id;
			}
		}

		return $coauthor_ids ? $coauthor_ids[0] : 0;
	}

	/**
	 * Give a story or chapter to another user, with its images
	 *
	 * WordPress deletes the uploads of a deleted user, so the images change owner too.
	 *
	 * @since 2.8.0
	 * @param int $post_id       Story or chapter ID.
	 * @param int $user_id       Current author.
	 * @param int $new_author_id New author.
	 * @return void
	 */
	private static function give_post( $post_id, $user_id, $new_author_id ) {
		global $wpdb;

		$urls = array(
			get_post_meta( $post_id, '_fictop_featured_image', true ),
			get_post_meta( $post_id, '_fictop_chapter_image_url', true ),
		);
		if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)/i', get_post_field( 'post_content', $post_id, 'raw' ), $matches ) ) {
			$urls = array_merge( $urls, $matches[1] );
		}
		$image_ids   = array_map( 'attachment_url_to_postid', array_filter( $urls ) );
		$image_ids[] = (int) get_post_thumbnail_id( $post_id );

		foreach ( array_filter( array_merge( array( $post_id ), $image_ids ) ) as $id ) {
			$wpdb->update(
				$wpdb->posts,
				array( 'post_author' => $new_author_id ),
				array(
					'ID'          => $id,
					'post_author' => $user_id,
				),
				array( '%d' ),
				array( '%d', '%d' )
			);
			clean_post_cache( $id );
		}
	}

	/**
	 * Remove the data of a deleted user
	 *
	 * @since 2.7.0
	 * @param int      $user_id  User ID.
	 * @param int|null $reassign User who receives the posts.
	 * @param WP_User  $user     Deleted user.
	 * @return void
	 */
	public static function on_deleted_user( $user_id, $reassign, $user ) {
		global $wpdb;

		self::erase_subscriptions( $user->user_email );
		self::erase_user_data( $user_id, true );

		$story_ids = $wpdb->get_col( $wpdb->prepare( "SELECT story_id FROM {$wpdb->prefix}fictop_coauthors WHERE user_id = %d", $user_id ) );
		$wpdb->delete( $wpdb->prefix . 'fictop_coauthors', array( 'user_id' => $user_id ), array( '%d' ) );
		foreach ( $story_ids as $story_id ) {
			Fictop_Search_Index::update_index( (int) $story_id );
		}

		// Nobody can follow or subscribe to a user who no longer exists.
		$wpdb->delete(
			$wpdb->prefix . 'fictop_interactions',
			array(
				'chapter_id'       => $user_id,
				'interaction_type' => 'follow_author',
			),
			array( '%d', '%s' )
		);
		$wpdb->delete(
			$wpdb->prefix . 'fictop_email_subscriptions',
			array(
				'target_id'         => $user_id,
				'subscription_type' => 'author',
			),
			array( '%d', '%s' )
		);
		$wpdb->delete( $wpdb->prefix . 'fictop_blacklist', array( 'user_id' => $user_id ), array( '%d' ) );
	}

	/**
	 * Erase the email subscriptions of an address
	 *
	 * @since 2.7.0
	 * @param string $email Email address.
	 * @return int Rows removed.
	 */
	private static function erase_subscriptions( $email ) {
		global $wpdb;

		return (int) $wpdb->delete( $wpdb->prefix . 'fictop_email_subscriptions', array( 'email' => $email ), array( '%s' ) );
	}

	/**
	 * Erase the data of a user
	 *
	 * @since 2.7.0
	 * @param int  $user_id        User ID.
	 * @param bool $erase_messages Whether to erase the messages with moderators.
	 * @return int Items removed.
	 */
	private static function erase_user_data( $user_id, $erase_messages ) {
		global $wpdb;

		delete_user_meta( $user_id, Fictop_Reading_Position::META_KEY );

		$prefix  = $wpdb->prefix . 'fictop_';
		$removed = 0;

		// Unfollow one by one, so the follow counters stay right.
		$follows = $wpdb->get_results( $wpdb->prepare( "SELECT chapter_id, interaction_type FROM {$wpdb->prefix}fictop_interactions WHERE user_id = %d AND interaction_type IN ('follow', 'follow_author')", $user_id ) );
		foreach ( $follows as $follow ) {
			if ( 'follow' === $follow->interaction_type ) {
				Fictop_Interactions::toggle_follow( $follow->chapter_id, $user_id );
			} else {
				Fictop_Interactions::remove_author_follow( $follow->chapter_id, $user_id );
			}
			++$removed;
		}
		$removed += (int) $wpdb->delete(
			$wpdb->prefix . 'fictop_interactions',
			array(
				'user_id'          => $user_id,
				'interaction_type' => 'read',
			),
			array( '%d', '%s' )
		);

		// Likes, ratings and views stay as anonymous numbers. Each row gets its own
		// random hash, so they cannot be linked to the user or to each other.
		$removed += (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}fictop_interactions SET user_id = NULL, anon_hash = UNHEX( SHA2( CONCAT( id, RAND(), %s ), 256 ) ), updated_at = updated_at WHERE user_id = %d",
				wp_generate_password( 64 ),
				$user_id
			)
		);

		foreach ( array( 'reading_progress', 'notifications' ) as $table ) {
			$removed += (int) $wpdb->delete( $prefix . $table, array( 'user_id' => $user_id ), array( '%d' ) );
		}

		$removed += Fictop_Collections::delete_user_collections( $user_id );

		// Moderators still need the report, but not who sent it.
		$removed += (int) $wpdb->update(
			$prefix . 'reports',
			array(
				'reporter_id'    => 0,
				'anonymous_uuid' => '',
				'reporter_ip'    => '',
			),
			array( 'reporter_id' => $user_id ),
			array( '%d', '%s', '%s' ),
			array( '%d' )
		);

		if ( $erase_messages ) {
			// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}fictop_moderation_message_entries WHERE message_id IN ( SELECT id FROM {$wpdb->prefix}fictop_moderation_messages WHERE author_id = %d )", $user_id ) );
			$removed += (int) $wpdb->delete( $prefix . 'moderation_messages', array( 'author_id' => $user_id ), array( '%d' ) );
		}

		$avatar_id = (int) get_user_meta( $user_id, '_fictop_avatar_attachment_id', true );
		if ( $avatar_id && (int) get_post_field( 'post_author', $avatar_id ) === $user_id ) {
			wp_delete_attachment( $avatar_id, true );
		}
		delete_user_meta( $user_id, '_fictop_avatar_attachment_id' );
		foreach ( self::PERSONAL_META as $key ) {
			$removed += (int) delete_user_meta( $user_id, $key );
		}

		$removed += self::erase_log_entries( Fictop_Security::SECURITY_LOG_OPTION, 'user_id', $user_id );
		$removed += self::erase_log_entries( Fictop_Email_Sender::LOG_OPTION, 'user_id', $user_id );
		$removed += self::erase_log_entries( 'fictop_suspicious_activity', 'identifier', $user_id );

		return $removed;
	}

	/**
	 * Remove a user's entries from a log
	 *
	 * @since 2.7.0
	 * @param string $option  Option with the log.
	 * @param string $field   Field with the user ID.
	 * @param int    $user_id User ID.
	 * @return int Entries removed.
	 */
	private static function erase_log_entries( $option, $field, $user_id ) {
		$log = get_option( $option );
		if ( ! is_array( $log ) ) {
			return 0;
		}

		$kept = array_values(
			array_filter(
				$log,
				function ( $entry ) use ( $field, $user_id ) {
					return (string) $entry[ $field ] !== (string) $user_id;
				}
			)
		);

		$removed = count( $log ) - count( $kept );
		if ( $removed ) {
			update_option( $option, $kept, false );
		}

		return $removed;
	}

	/**
	 * Check whether moderators acted on a user
	 *
	 * @since 2.7.0
	 * @param int $user_id User ID.
	 * @return bool
	 */
	private static function has_moderation_records( $user_id ) {
		global $wpdb;

		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->prefix}fictop_moderation_log WHERE target_type = 'user' AND target_id = %d
				UNION SELECT 1 FROM {$wpdb->prefix}fictop_blacklist WHERE user_id = %d LIMIT 1",
				$user_id,
				$user_id
			)
		);
	}

	/**
	 * Get the name of a story or chapter
	 *
	 * @since 2.7.0
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private static function get_post_name( $post_id ) {
		$title = wp_specialchars_decode( get_the_title( (int) $post_id ), ENT_QUOTES );

		return '' !== $title ? $title : '#' . $post_id;
	}

	/**
	 * Get the name of a user
	 *
	 * @since 2.7.0
	 * @param int $user_id User ID.
	 * @return string
	 */
	private static function get_user_name( $user_id ) {
		$user = get_userdata( (int) $user_id );

		return $user ? $user->display_name : '#' . $user_id;
	}

	/**
	 * Suggest text for the site's privacy policy
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public static function add_policy_content() {
		$paragraphs = array(
			__( 'When you follow, like, rate, read or view stories, we store that activity with your account. If you are not logged in, we store it with a random identifier that your browser keeps.', 'fictopolis' ),
			__( 'When you follow a story or an author, the author sees your name in the list of followers.', 'fictopolis' ),
			__( 'If you subscribe to a story or an author, we store your email address to send you news. Every email has a link to unsubscribe.', 'fictopolis' ),
			__( 'If you report content, we store your report and your IP address, so that moderators can handle it and stop abuse. We also log the IP address and browser of suspicious requests.', 'fictopolis' ),
			__( 'We store the messages you exchange with moderators and the moderation actions on your account and content.', 'fictopolis' ),
			__( 'If this site uses Google reCAPTCHA in its forms, Google receives your IP address and data about your browser.', 'fictopolis' ),
			__( 'When you ask us to erase your data, your likes, ratings and views remain as anonymous numbers.', 'fictopolis' ),
		);

		wp_add_privacy_policy_content( __( 'Fictopolis', 'fictopolis' ), '<p>' . implode( '</p><p>', array_map( 'esc_html', $paragraphs ) ) . '</p>' );
	}
}
