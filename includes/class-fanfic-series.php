<?php
/**
 * Series System Class
 *
 * A series is a list of different stories that are read in order.
 *
 * @package FanfictionManager
 * @since 2.8.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Series
 *
 * The creator of a series picks its stories and their order. A story of another
 * author enters only after that author accepts. A series whose creator deletes
 * the account stays online without an owner, and moderators can manage it.
 *
 * @since 2.8.0
 */
class Fanfic_Series {

	const POST_TYPE       = 'fanfiction_series';
	const COVER_META      = '_fanfic_featured_image';
	const STATUS_PENDING  = 'pending';
	const STATUS_ACCEPTED = 'accepted';
	const STATUS_REFUSED  = 'refused';

	/**
	 * Post meta with the IDs of the stories that followers of the series know about.
	 *
	 * A story that leaves the series and returns is not announced twice.
	 *
	 * @var string
	 */
	const ANNOUNCED_META = '_fanfic_announced_story';

	/**
	 * Cron hook that announces a new story in a series to its followers.
	 *
	 * @var string
	 */
	const ANNOUNCE_HOOK = 'fanfic_announce_series_story';

	/**
	 * Initialize hooks.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public static function init() {
		// Data is kept in order even when the feature is disabled.
		add_action( 'before_delete_post', array( __CLASS__, 'on_post_deleted' ) );
		add_action( 'delete_user', array( __CLASS__, 'on_delete_user' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'restrict_access' ), 5 );

		if ( ! self::is_enabled() ) {
			return;
		}

		add_action( 'template_redirect', array( __CLASS__, 'handle_request' ), 4 );
		add_action( 'transition_post_status', array( __CLASS__, 'on_story_status_change' ), 10, 3 );
		add_action( 'fanfic_story_unblocked', array( __CLASS__, 'announce_story' ) );
		add_action( self::ANNOUNCE_HOOK, array( __CLASS__, 'process_announcement' ), 10, 2 );
	}

	/**
	 * Whether the series feature is enabled.
	 *
	 * @since 2.8.0
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) Fanfic_Settings::get_setting( 'enable_series', true );
	}

	/**
	 * Get the stories table name.
	 *
	 * @since 2.8.0
	 * @return string
	 */
	private static function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'fanfic_series_stories';
	}

	// ========================================================================
	// PERMISSIONS
	// ========================================================================

	/**
	 * Whether a user can create series.
	 *
	 * @since 2.8.0
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function can_create( $user_id ) {
		return $user_id && user_can( $user_id, 'edit_fanfiction_stories' ) && ! fanfic_is_user_suspended( $user_id );
	}

	/**
	 * Whether a user can manage a series.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @param int $user_id   User ID.
	 * @return bool
	 */
	public static function can_manage( $series_id, $user_id ) {
		if ( ! $user_id || self::POST_TYPE !== get_post_type( $series_id ) ) {
			return false;
		}

		if ( user_can( $user_id, 'moderate_fanfiction' ) ) {
			return true;
		}

		return (int) get_post_field( 'post_author', $series_id ) === (int) $user_id && self::can_create( $user_id );
	}

	/**
	 * Whether a user decides if a story may be in a series.
	 *
	 * @since 2.8.0
	 * @param int $story_id Story ID.
	 * @param int $user_id  User ID.
	 * @return bool
	 */
	private static function is_story_author( $story_id, $user_id ) {
		return $user_id && (int) get_post_field( 'post_author', $story_id ) === (int) $user_id;
	}

	// ========================================================================
	// READING
	// ========================================================================

	/**
	 * Get the accepted and pending stories of a series, in order.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @return array<int,object> Rows with story_id and status.
	 */
	public static function get_entries( $series_id ) {
		global $wpdb;

		$table = self::get_table_name();

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT story_id, status FROM {$table} WHERE series_id = %d AND status != %s ORDER BY position ASC, id ASC",
				$series_id,
				self::STATUS_REFUSED
			)
		);
	}

	/**
	 * Get the stories of a series that readers can see, in order.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @return array<int>
	 */
	public static function get_visible_story_ids( $series_id ) {
		$story_ids = array();
		foreach ( self::get_entries( $series_id ) as $entry ) {
			if ( self::STATUS_ACCEPTED === $entry->status ) {
				$story_ids[] = (int) $entry->story_id;
			}
		}

		_prime_post_caches( $story_ids, false );

		return array_values( array_filter( $story_ids, 'fanfic_is_story_publicly_visible' ) );
	}

	/**
	 * Get the IDs of the series that have at least one story readers can see.
	 *
	 * @since 2.8.0
	 * @return array<int>
	 */
	public static function get_public_series_ids() {
		global $wpdb;

		$table = self::get_table_name();
		$ids   = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT s.series_id FROM {$table} s
				INNER JOIN {$wpdb->posts} p ON p.ID = s.story_id AND p.post_status = 'publish'
				LEFT JOIN {$wpdb->postmeta} b ON b.post_id = p.ID AND b.meta_key = '_fanfic_story_blocked'
				WHERE s.status = %s AND b.meta_id IS NULL",
				self::STATUS_ACCEPTED
			)
		);

		return array_map( 'intval', $ids );
	}

	/**
	 * Get the place of a story in each of its series.
	 *
	 * Counts only the stories that readers can see.
	 *
	 * @since 2.8.0
	 * @param int $story_id Story ID.
	 * @return array<int,array{series_id:int,part:int,previous:int,next:int}>
	 */
	public static function get_story_places( $story_id ) {
		$places = array();
		foreach ( self::get_story_series_ids( $story_id ) as $series_id ) {
			$story_ids = self::get_visible_story_ids( $series_id );
			$index     = array_search( (int) $story_id, $story_ids, true );
			if ( false === $index ) {
				continue;
			}

			$places[] = array(
				'series_id' => $series_id,
				'part'      => $index + 1,
				'previous'  => $index > 0 ? $story_ids[ $index - 1 ] : 0,
				'next'      => isset( $story_ids[ $index + 1 ] ) ? $story_ids[ $index + 1 ] : 0,
			);
		}

		return $places;
	}

	/**
	 * Get the series that a story is in.
	 *
	 * @since 2.8.0
	 * @param int $story_id Story ID.
	 * @return array<int>
	 */
	private static function get_story_series_ids( $story_id ) {
		global $wpdb;

		$table = self::get_table_name();
		$ids   = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT series_id FROM {$table} WHERE story_id = %d AND status = %s ORDER BY id ASC",
				$story_id,
				self::STATUS_ACCEPTED
			)
		);

		return array_map( 'intval', $ids );
	}

	/**
	 * Get the series of a creator, newest first.
	 *
	 * @since 2.8.0
	 * @param int $user_id User ID.
	 * @return array<int,WP_Post>
	 */
	public static function get_user_series( $user_id ) {
		return get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'author'         => $user_id,
				'posts_per_page' => -1,
			)
		);
	}

	/**
	 * Get the series of other people that ask for, or have, stories of an author.
	 *
	 * @since 2.8.0
	 * @param int    $user_id Story author ID.
	 * @param string $status  Pending or accepted.
	 * @return array<int,object> Rows with series_id, story_id and invited_by.
	 */
	public static function get_author_entries( $user_id, $status ) {
		global $wpdb;

		$table = self::get_table_name();

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.series_id, s.story_id, s.invited_by FROM {$table} s
				INNER JOIN {$wpdb->posts} p ON p.ID = s.story_id AND p.post_author = %d
				INNER JOIN {$wpdb->posts} sp ON sp.ID = s.series_id AND sp.post_author != %d
				WHERE s.status = %s
				ORDER BY s.id DESC",
				$user_id,
				$user_id,
				$status
			)
		);
	}

	/**
	 * Get the stories of an author that are not in a series yet.
	 *
	 * @since 2.8.0
	 * @param int $user_id   Author ID.
	 * @param int $series_id Series ID.
	 * @return array<int,WP_Post>
	 */
	public static function get_available_stories( $user_id, $series_id ) {
		return get_posts(
			array(
				'post_type'      => 'fanfiction_story',
				'post_status'    => array( 'publish', 'draft' ),
				'author'         => $user_id,
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'post__not_in'   => wp_list_pluck( self::get_entries( $series_id ), 'story_id' ),
			)
		);
	}

	/**
	 * Find a story by the address of its page or of one of its chapters.
	 *
	 * @since 2.8.0
	 * @param string $url Story URL.
	 * @return int Story ID, 0 when there is none.
	 */
	public static function find_story_by_url( $url ) {
		$manager = Fanfic_URL_Manager::get_instance();
		$base    = wp_parse_url( $manager->build_url( array( $manager->get_base_slug(), $manager->get_story_path() ) ) );
		$url     = wp_parse_url( trim( $url ) );

		if ( empty( $url['host'] ) || empty( $url['path'] ) ) {
			return 0;
		}

		$same_host = preg_replace( '/^www\./i', '', strtolower( $url['host'] ) ) === preg_replace( '/^www\./i', '', strtolower( $base['host'] ) );
		if ( ! $same_host || 0 !== strpos( $url['path'], $base['path'] ) ) {
			return 0;
		}

		$slug  = strtok( substr( $url['path'], strlen( $base['path'] ) ), '/' );
		$story = $slug ? get_page_by_path( $slug, OBJECT, 'fanfiction_story' ) : null;

		return $story ? (int) $story->ID : 0;
	}

	// ========================================================================
	// CHANGING
	// ========================================================================

	/**
	 * Create a series.
	 *
	 * @since 2.8.0
	 * @param int    $user_id Creator ID.
	 * @param string $title   Title.
	 * @return int|WP_Error Series ID.
	 */
	public static function create( $user_id, $title ) {
		if ( ! self::can_create( $user_id ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to create a series.', 'fanfiction-manager' ) );
		}

		$title = sanitize_text_field( $title );
		if ( '' === $title ) {
			return new WP_Error( 'empty_title', __( 'Give the series a title.', 'fanfiction-manager' ) );
		}

		$max = absint( Fanfic_Settings::get_setting( 'max_series_per_author', 50 ) );
		if ( $max && count( self::get_user_series( $user_id ) ) >= $max ) {
			/* translators: %d: maximum number of series */
			return new WP_Error( 'limit', sprintf( __( 'You reached the maximum of %d series.', 'fanfiction-manager' ), $max ) );
		}

		return wp_insert_post(
			wp_slash(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => 'publish',
					'post_author' => $user_id,
					'post_title'  => $title,
				)
			),
			true
		);
	}

	/**
	 * Put a story at the end of a series, or invite its author.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @param int $story_id  Story ID.
	 * @param int $user_id   User who adds the story, and can manage the series.
	 * @return string|WP_Error New status of the story in the series.
	 */
	public static function add_story( $series_id, $story_id, $user_id ) {
		global $wpdb;

		$story     = get_post( $story_id );
		$author_id = $story ? (int) $story->post_author : 0;
		$is_story  = $story && 'fanfiction_story' === $story->post_type;

		// Nobody learns about hidden stories of other authors.
		if ( ! $is_story || ( $author_id !== (int) $user_id && ! fanfic_is_story_publicly_visible( $story_id ) ) ) {
			return new WP_Error( 'not_found', __( 'Story not found.', 'fanfiction-manager' ) );
		}

		$table  = self::get_table_name();
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table} WHERE series_id = %d AND story_id = %d", $series_id, $story_id ) );
		if ( self::STATUS_REFUSED === $status ) {
			return new WP_Error( 'refused', __( 'The author does not want this story in this series.', 'fanfiction-manager' ) );
		}
		if ( $status ) {
			return new WP_Error( 'duplicate', __( 'This story is already in the series.', 'fanfiction-manager' ) );
		}

		$entries = self::get_entries( $series_id );
		$max     = absint( Fanfic_Settings::get_setting( 'max_stories_per_series', 50 ) );
		if ( $max && count( $entries ) >= $max ) {
			/* translators: %d: maximum number of stories */
			return new WP_Error( 'limit', sprintf( __( 'A series can have a maximum of %d stories.', 'fanfiction-manager' ), $max ) );
		}

		// The creator of the series does not have to accept their own story.
		$needs_consent = $author_id !== (int) $user_id && $author_id !== (int) get_post_field( 'post_author', $series_id );
		if ( $needs_consent && ! get_userdata( $author_id ) ) {
			return new WP_Error( 'no_author', __( 'This story has no author who can accept the invitation.', 'fanfiction-manager' ) );
		}

		$status   = $needs_consent ? self::STATUS_PENDING : self::STATUS_ACCEPTED;
		$position = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(position) FROM {$table} WHERE series_id = %d", $series_id ) );
		$inserted = $wpdb->insert(
			$table,
			array(
				'series_id'  => $series_id,
				'story_id'   => $story_id,
				'position'   => $position,
				'status'     => $status,
				'invited_by' => $user_id,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%d', '%s', '%d', '%s' )
		);
		if ( ! $inserted ) {
			return new WP_Error( 'database', __( 'The story could not be added.', 'fanfiction-manager' ) );
		}

		if ( $needs_consent ) {
			/* translators: 1: user name, 2: story title, 3: series title */
			self::notify( $author_id, Fanfic_Notifications::TYPE_SERIES_INVITE, __( '%1$s is asking to add "%2$s" to the series "%3$s".', 'fanfiction-manager' ), $user_id, $series_id, $story_id, true );
		} else {
			self::schedule_announcement( $series_id, $story_id );
		}

		return $status;
	}

	/**
	 * Accept, refuse or block the invitation of a story.
	 *
	 * @since 2.8.0
	 * @param int    $series_id Series ID.
	 * @param int    $story_id  Story ID.
	 * @param int    $user_id   User who answers.
	 * @param string $response  'accept', 'refuse' or 'block'. Blocking stops new invitations of this story to this series.
	 * @return bool
	 */
	public static function respond( $series_id, $story_id, $user_id, $response ) {
		global $wpdb;

		if ( ! self::is_story_author( $story_id, $user_id ) || fanfic_is_user_suspended( $user_id ) ) {
			return false;
		}

		$where      = array(
			'series_id' => $series_id,
			'story_id'  => $story_id,
			'status'    => self::STATUS_PENDING,
		);
		$inviter_id = (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT invited_by FROM ' . self::get_table_name() . ' WHERE series_id = %d AND story_id = %d', $series_id, $story_id )
		);

		if ( 'refuse' === $response ) {
			$changed = $wpdb->delete( self::get_table_name(), $where, array( '%d', '%d', '%s' ) );
		} else {
			$changed = $wpdb->update(
				self::get_table_name(),
				array(
					'status'       => 'accept' === $response ? self::STATUS_ACCEPTED : self::STATUS_REFUSED,
					'responded_at' => current_time( 'mysql' ),
				),
				$where,
				array( '%s', '%s' ),
				array( '%d', '%d', '%s' )
			);
		}
		if ( ! $changed ) {
			return false;
		}

		self::delete_invite_notification( $series_id, $story_id );

		if ( 'accept' === $response ) {
			/* translators: 1: user name, 2: story title, 3: series title */
			$message = __( '%1$s accepted to have "%2$s" in the series "%3$s".', 'fanfiction-manager' );
			self::schedule_announcement( $series_id, $story_id );
		} else {
			/* translators: 1: user name, 2: story title, 3: series title */
			$message = __( '%1$s refused to have "%2$s" in the series "%3$s".', 'fanfiction-manager' );
		}
		self::notify( $inviter_id, Fanfic_Notifications::TYPE_SERIES_UPDATE, $message, $user_id, $series_id, $story_id );

		return true;
	}

	/**
	 * Take a story, or its invitation, out of a series.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @param int $story_id  Story ID.
	 * @param int $user_id   Manager of the series or author of the story.
	 * @return bool
	 */
	public static function remove_story( $series_id, $story_id, $user_id ) {
		global $wpdb;

		$is_story_author = self::is_story_author( $story_id, $user_id );
		if ( ! $is_story_author && ! self::can_manage( $series_id, $user_id ) ) {
			return false;
		}

		$table  = self::get_table_name();
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table} WHERE series_id = %d AND story_id = %d", $series_id, $story_id ) );
		if ( ! $status || self::STATUS_REFUSED === $status ) {
			return false;
		}

		$wpdb->delete(
			$table,
			array(
				'series_id' => $series_id,
				'story_id'  => $story_id,
			),
			array( '%d', '%d' )
		);

		if ( self::STATUS_PENDING === $status ) {
			self::delete_invite_notification( $series_id, $story_id );
			return true;
		}

		$recipient_id = (int) get_post_field( 'post_author', $is_story_author ? $series_id : $story_id );
		/* translators: 1: user name, 2: story title, 3: series title */
		self::notify( $recipient_id, Fanfic_Notifications::TYPE_SERIES_UPDATE, __( '%1$s removed "%2$s" from the series "%3$s".', 'fanfiction-manager' ), $user_id, $series_id, $story_id );

		return true;
	}

	/**
	 * Move a story one place up or down.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @param int $story_id  Story ID.
	 * @param int $offset    -1 for up, 1 for down.
	 * @return void
	 */
	public static function move_story( $series_id, $story_id, $offset ) {
		global $wpdb;

		$story_ids = array_map( 'intval', wp_list_pluck( self::get_entries( $series_id ), 'story_id' ) );
		$from      = array_search( (int) $story_id, $story_ids, true );
		if ( false === $from || ! isset( $story_ids[ $from + $offset ] ) ) {
			return;
		}

		$story_ids[ $from ]           = $story_ids[ $from + $offset ];
		$story_ids[ $from + $offset ] = (int) $story_id;

		foreach ( $story_ids as $index => $id ) {
			$wpdb->update(
				self::get_table_name(),
				array( 'position' => $index + 1 ),
				array(
					'series_id' => $series_id,
					'story_id'  => $id,
				),
				array( '%d' ),
				array( '%d', '%d' )
			);
		}
	}

	// ========================================================================
	// REQUESTS
	// ========================================================================

	/**
	 * Hide series pages from visitors when there is nothing to read in them.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public static function restrict_access() {
		if ( ! is_singular( self::POST_TYPE ) ) {
			return;
		}

		$series_id = get_queried_object_id();
		if ( self::is_enabled() && ( self::get_visible_story_ids( $series_id ) || self::can_manage( $series_id, fanfic_get_effective_current_user_id() ) ) ) {
			return;
		}

		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_404_template();
		exit;
	}

	/**
	 * Print the hidden fields that identify a series form.
	 *
	 * The button that sends the form names the action.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID, 0 for a new series.
	 * @param int $story_id  Story ID, 0 when the form is not about one story.
	 * @return void
	 */
	public static function render_form_fields( $series_id = 0, $story_id = 0 ) {
		// The same nonce appears in many forms of a page, so the field has no ID.
		printf( '<input type="hidden" name="fanfic_series_nonce" value="%s">', esc_attr( wp_create_nonce( 'fanfic_series_' . $series_id ) ) );
		printf( '<input type="hidden" name="fanfic_series_id" value="%d">', absint( $series_id ) );
		if ( $story_id ) {
			printf( '<input type="hidden" name="fanfic_series_story_id" value="%d">', absint( $story_id ) );
		}
	}

	/**
	 * Print a button that sends a series form.
	 *
	 * @since 2.8.0
	 * @param string $action   Action name.
	 * @param string $label    Label.
	 * @param string $icon     Dashicon class.
	 * @param string $classes  Extra button classes.
	 * @param bool   $disabled Whether the button does nothing.
	 * @return void
	 */
	public static function render_form_button( $action, $label, $icon, $classes = '', $disabled = false ) {
		printf(
			'<button type="submit" name="fanfic_series_action" value="%1$s" class="fanfic-button %2$s"%3$s>%4$s</button>',
			esc_attr( $action ),
			esc_attr( $classes ),
			disabled( $disabled, true, false ),
			fanfic_get_button_content_markup( $label, $icon ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}

	/**
	 * Handle the forms of the dashboard and of the series edit page.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	public static function handle_request() {
		if ( ! isset( $_POST['fanfic_series_action'], $_POST['fanfic_series_nonce'] ) || ! is_user_logged_in() ) {
			return;
		}

		$action    = sanitize_key( wp_unslash( $_POST['fanfic_series_action'] ) );
		$series_id = isset( $_POST['fanfic_series_id'] ) ? absint( $_POST['fanfic_series_id'] ) : 0;
		$story_id  = isset( $_POST['fanfic_series_story_id'] ) ? absint( $_POST['fanfic_series_story_id'] ) : 0;
		$user_id   = get_current_user_id();

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fanfic_series_nonce'] ) ), 'fanfic_series_' . $series_id ) ) {
			Fanfic_Flash_Messages::add_message( 'error', __( 'Security check failed. Please try again.', 'fanfiction-manager' ) );
			self::redirect( $series_id && self::can_manage( $series_id, $user_id ) ? $series_id : 0 );
		}

		if ( 'create' === $action ) {
			$result = self::create( $user_id, isset( $_POST['fanfic_series_title'] ) ? wp_unslash( $_POST['fanfic_series_title'] ) : '' );
			self::add_result_message( $result, __( 'Series created. Now add its stories.', 'fanfiction-manager' ) );
			self::redirect( is_wp_error( $result ) ? 0 : $result );
		}

		if ( in_array( $action, array( 'accept', 'refuse', 'block', 'withdraw' ), true ) ) {
			$messages = array(
				'accept'   => __( 'Your story is now in the series.', 'fanfiction-manager' ),
				'refuse'   => __( 'You refused the invitation.', 'fanfiction-manager' ),
				'block'    => __( 'You refused the invitation and will not get another one for this story and series.', 'fanfiction-manager' ),
				'withdraw' => __( 'Your story is no longer in the series.', 'fanfiction-manager' ),
			);
			$done     = 'withdraw' === $action
				? self::is_story_author( $story_id, $user_id ) && self::remove_story( $series_id, $story_id, $user_id )
				: self::respond( $series_id, $story_id, $user_id, $action );

			self::add_result_message( $done ? true : new WP_Error( 'failed', __( 'This invitation is no longer available.', 'fanfiction-manager' ) ), $messages[ $action ] );
			self::redirect();
		}

		if ( ! self::can_manage( $series_id, $user_id ) ) {
			Fanfic_Flash_Messages::add_message( 'error', __( 'You do not have permission to edit this series.', 'fanfiction-manager' ) );
			self::redirect();
		}

		switch ( $action ) {
			case 'save':
				self::add_result_message( self::save_details( $series_id ), __( 'Series saved.', 'fanfiction-manager' ) );
				self::redirect( $series_id );

			case 'add':
				if ( ! $story_id && isset( $_POST['fanfic_series_story_url'] ) ) {
					$story_id = self::find_story_by_url( esc_url_raw( wp_unslash( $_POST['fanfic_series_story_url'] ) ) );
				}
				$result = self::add_story( $series_id, $story_id, $user_id );
				self::add_result_message(
					$result,
					self::STATUS_PENDING === $result
						? __( 'Invitation sent. The story enters the series when its author accepts.', 'fanfiction-manager' )
						: __( 'Story added to the series.', 'fanfiction-manager' )
				);
				break;

			case 'move_up':
				self::move_story( $series_id, $story_id, -1 );
				break;

			case 'move_down':
				self::move_story( $series_id, $story_id, 1 );
				break;

			case 'remove':
				if ( self::remove_story( $series_id, $story_id, $user_id ) ) {
					Fanfic_Flash_Messages::add_message( 'success', __( 'Story removed from the series.', 'fanfiction-manager' ) );
				}
				break;

			case 'delete':
				wp_delete_post( $series_id, true );
				Fanfic_Flash_Messages::add_message( 'success', __( 'Series deleted. Its stories were kept.', 'fanfiction-manager' ) );
				self::redirect();
		}

		self::redirect( $series_id, '#series-stories' );
	}

	/**
	 * Save the title, description and cover sent by the edit form.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @return true|WP_Error
	 */
	private static function save_details( $series_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- handle_request() verifies it.
		$title = isset( $_POST['fanfic_series_title'] ) ? sanitize_text_field( wp_unslash( $_POST['fanfic_series_title'] ) ) : '';
		$text  = isset( $_POST['fanfic_series_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['fanfic_series_description'] ) ) : '';
		$cover = isset( $_POST['fanfic_series_cover'] ) ? esc_url_raw( trim( wp_unslash( $_POST['fanfic_series_cover'] ) ) ) : '';
		// phpcs:enable

		if ( '' === $title ) {
			return new WP_Error( 'empty_title', __( 'Give the series a title.', 'fanfiction-manager' ) );
		}

		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $series_id,
					'post_title'   => $title,
					'post_content' => $text,
				)
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( $cover ) {
			update_post_meta( $series_id, self::COVER_META, wp_slash( $cover ) );
		} else {
			delete_post_meta( $series_id, self::COVER_META );
		}

		return true;
	}

	/**
	 * Show the outcome of a form on the next page.
	 *
	 * @since 2.8.0
	 * @param mixed  $result  WP_Error on failure.
	 * @param string $success Message for success.
	 * @return void
	 */
	private static function add_result_message( $result, $success ) {
		if ( is_wp_error( $result ) ) {
			Fanfic_Flash_Messages::add_message( 'error', $result->get_error_message() );
		} else {
			Fanfic_Flash_Messages::add_message( 'success', $success );
		}
	}

	/**
	 * Go to the edit page of a series, or to the series in the dashboard.
	 *
	 * @since 2.8.0
	 * @param int    $series_id Series ID, 0 for the dashboard.
	 * @param string $fragment  Part of the edit page to show.
	 * @return void
	 */
	private static function redirect( $series_id = 0, $fragment = '' ) {
		$url = $series_id
			? Fanfic_URL_Manager::get_instance()->get_edit_url( 'series', $series_id ) . $fragment
			: fanfic_get_dashboard_url() . '#my-series';

		wp_safe_redirect( $url );
		exit;
	}

	// ========================================================================
	// NOTIFICATIONS
	// ========================================================================

	/**
	 * Notify a user about a story and a series.
	 *
	 * @since 2.8.0
	 * @param int    $user_id    Recipient ID.
	 * @param string $type       Notification type.
	 * @param string $message    Message with places for the actor name, story title and series title.
	 * @param int    $actor_id   User who did the action.
	 * @param int    $series_id  Series ID.
	 * @param int    $story_id   Story ID.
	 * @param bool   $persistent Whether to keep it until the user answers.
	 * @return void
	 */
	private static function notify( $user_id, $type, $message, $actor_id, $series_id, $story_id, $persistent = false ) {
		if ( ! $user_id || (int) $user_id === (int) $actor_id ) {
			return;
		}

		$actor = get_userdata( $actor_id );

		Fanfic_Notifications::create_notification(
			$user_id,
			$type,
			sprintf(
				$message,
				$actor ? $actor->display_name : __( 'Someone', 'fanfiction-manager' ),
				self::get_plain_title( $story_id ),
				self::get_plain_title( $series_id )
			),
			array(
				'story_id'  => (int) $story_id,
				'series_id' => (int) $series_id,
				'post_url'  => $persistent ? fanfic_get_dashboard_url() . '#series-invitations' : get_permalink( $series_id ),
			),
			$persistent
		);
	}

	/**
	 * Delete the notification of an invitation that was answered or cancelled.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @param int $story_id  Story ID.
	 * @return void
	 */
	private static function delete_invite_notification( $series_id, $story_id ) {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}fanfic_notifications WHERE type = %s AND data LIKE %s",
				Fanfic_Notifications::TYPE_SERIES_INVITE,
				'%' . $wpdb->esc_like( sprintf( '"story_id":%d,"series_id":%d,', $story_id, $series_id ) ) . '%'
			)
		);
	}

	/**
	 * Get a title as plain text.
	 *
	 * @since 2.8.0
	 * @param int $post_id Story or series ID.
	 * @return string
	 */
	private static function get_plain_title( $post_id ) {
		return wp_specialchars_decode( get_post_field( 'post_title', $post_id ), ENT_QUOTES );
	}

	/**
	 * Announce a story that readers can see for the first time.
	 *
	 * @since 2.8.0
	 * @param string  $new_status New post status.
	 * @param string  $old_status Old post status.
	 * @param WP_Post $post       Post object.
	 * @return void
	 */
	public static function on_story_status_change( $new_status, $old_status, $post ) {
		if ( 'fanfiction_story' === $post->post_type && 'publish' === $new_status && 'publish' !== $old_status ) {
			self::announce_story( $post->ID );
		}
	}

	/**
	 * Announce a story in all its series.
	 *
	 * @since 2.8.0
	 * @param int $story_id Story ID.
	 * @return void
	 */
	public static function announce_story( $story_id ) {
		foreach ( self::get_story_series_ids( $story_id ) as $series_id ) {
			self::schedule_announcement( $series_id, $story_id );
		}
	}

	/**
	 * Whether the followers of a series may be told about a story.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @param int $story_id  Story ID.
	 * @return bool
	 */
	public static function can_announce( $series_id, $story_id ) {
		return self::is_enabled() && in_array( (int) $story_id, self::get_visible_story_ids( $series_id ), true );
	}

	/**
	 * Schedule the announcement of a story in a series.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @param int $story_id  Story ID.
	 * @return void
	 */
	private static function schedule_announcement( $series_id, $story_id ) {
		if ( self::can_announce( $series_id, $story_id ) ) {
			wp_schedule_single_event( time(), self::ANNOUNCE_HOOK, array( (int) $series_id, (int) $story_id ) );
		}
	}

	/**
	 * Notify and email the followers of a series about a new story in it.
	 *
	 * WP-Cron action handler.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @param int $story_id  Story ID.
	 * @return void
	 */
	public static function process_announcement( $series_id, $story_id ) {
		if ( ! self::can_announce( $series_id, $story_id ) || in_array( (string) $story_id, get_post_meta( $series_id, self::ANNOUNCED_META ), true ) ) {
			return;
		}
		add_post_meta( $series_id, self::ANNOUNCED_META, $story_id );

		Fanfic_Notifications::batch_create_notifications(
			self::get_follower_user_ids( $series_id, $story_id ),
			Fanfic_Notifications::TYPE_SERIES_STORY,
			sprintf(
				/* translators: 1: story title, 2: series title */
				__( '"%1$s" is now in the series "%2$s"', 'fanfiction-manager' ),
				self::get_plain_title( $story_id ),
				self::get_plain_title( $series_id )
			),
			array(
				'story_id'  => (int) $story_id,
				'series_id' => (int) $series_id,
				'post_url'  => get_permalink( $story_id ),
			)
		);
		Fanfic_Email_Queue::schedule_announcement( Fanfic_Notifications::TYPE_SERIES_STORY, $story_id, $series_id );
	}

	/**
	 * Get the followers of a series, without the author of the story and the creator of the series.
	 *
	 * @since 2.8.0
	 * @param int $series_id Series ID.
	 * @param int $story_id  Story ID.
	 * @return array<int>
	 */
	public static function get_follower_user_ids( $series_id, $story_id ) {
		return array_values(
			array_diff(
				Fanfic_Follows::get_post_follower_user_ids( $series_id, get_post_field( 'post_author', $series_id ) ),
				array( (int) get_post_field( 'post_author', $story_id ) )
			)
		);
	}

	// ========================================================================
	// CLEANUP
	// ========================================================================

	/**
	 * Remove what depends on a deleted story or series.
	 *
	 * @since 2.8.0
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function on_post_deleted( $post_id ) {
		global $wpdb;

		$post_type = get_post_type( $post_id );
		if ( ! in_array( $post_type, array( 'fanfiction_story', self::POST_TYPE ), true ) ) {
			return;
		}

		$table  = self::get_table_name();
		$column = self::POST_TYPE === $post_type ? 'series_id' : 'story_id';
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT series_id, story_id FROM {$table} WHERE {$column} = %d AND status = %s", $post_id, self::STATUS_PENDING ) );
		foreach ( $rows as $row ) {
			self::delete_invite_notification( $row->series_id, $row->story_id );
		}
		$wpdb->delete( $table, array( $column => $post_id ), array( '%d' ) );

		if ( self::POST_TYPE === $post_type ) {
			$wpdb->delete( $wpdb->prefix . 'fanfic_interactions', array( 'chapter_id' => $post_id, 'interaction_type' => 'follow' ), array( '%d', '%s' ) );
			$wpdb->delete( $wpdb->prefix . 'fanfic_email_subscriptions', array( 'target_id' => $post_id, 'subscription_type' => 'series' ), array( '%d', '%s' ) );
		}
	}

	/**
	 * Keep the series of a user whose account is deleted, without an owner.
	 *
	 * @since 2.8.0
	 * @param int      $user_id  User ID.
	 * @param int|null $reassign User who receives the posts.
	 * @return void
	 */
	public static function on_delete_user( $user_id, $reassign ) {
		global $wpdb;

		$wpdb->update( self::get_table_name(), array( 'invited_by' => 0 ), array( 'invited_by' => $user_id ), array( '%d' ), array( '%d' ) );

		if ( $reassign ) {
			return;
		}

		foreach ( self::get_user_series( $user_id ) as $series ) {
			// WordPress deletes the uploads of the user, so the cover also loses its owner.
			$cover    = get_post_meta( $series->ID, self::COVER_META, true );
			$cover_id = $cover ? attachment_url_to_postid( $cover ) : 0;

			foreach ( array_filter( array( $series->ID, $cover_id ) ) as $post_id ) {
				$wpdb->update( $wpdb->posts, array( 'post_author' => 0 ), array( 'ID' => $post_id, 'post_author' => $user_id ), array( '%d' ), array( '%d', '%d' ) );
				clean_post_cache( $post_id );
			}
		}
	}
}
