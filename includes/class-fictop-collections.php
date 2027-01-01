<?php
/**
 * Collections System Class
 *
 * A collection is a list of stories that a reader recommends or keeps.
 *
 * @package Fictopolis
 * @since 2.9.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Collections
 *
 * Any logged-in user creates collections and adds any story they can read. The
 * author of a story is not asked, but can take the story out for good, or keep
 * all their stories out of the collections of other people.
 *
 * A private collection is a post with the status "private". Collections are
 * deleted with the account of their owner.
 *
 * @since 2.9.0
 */
class Fictop_Collections extends Fictop_Story_List {

	// WordPress allows 20 characters, so "fictopolis_collection" does not fit.
	const POST_TYPE      = 'fictop_collection';
	const TABLE          = 'fictop_collection_stories';
	const LIST_COLUMN    = 'collection_id';
	const FORM_PREFIX    = 'fictop_collection';
	const EDIT_TYPE      = 'collection';
	const ORDERED_META   = '_fictop_collection_ordered';
	const STATUS_LISTED  = 'listed';
	const STATUS_REMOVED = 'removed';

	/**
	 * User meta of authors who do not allow their stories in the collections of other people.
	 *
	 * @var string
	 */
	const OPT_OUT_META = 'fictop_no_collections';

	/**
	 * Initialize hooks.
	 *
	 * @since 2.9.0
	 * @return void
	 */
	public static function init() {
		// Data is kept in order even when the feature is disabled.
		add_action( 'before_delete_post', array( __CLASS__, 'on_post_deleted' ) );
		add_action( 'delete_user', array( __CLASS__, 'delete_user_collections' ) );
		add_action( 'template_redirect', array( __CLASS__, 'restrict_access' ), 5 );

		if ( self::is_enabled() ) {
			add_action( 'template_redirect', array( __CLASS__, 'handle_request' ), 4 );
			add_action( 'rest_api_init', array( __CLASS__, 'register_search_route' ) );
		}
	}

	/**
	 * Whether the collections feature is enabled.
	 *
	 * @since 2.9.0
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) Fictop_Settings::get_setting( 'enable_collections', true );
	}

	// ========================================================================
	// PERMISSIONS
	// ========================================================================

	/**
	 * Whether a user can create collections.
	 *
	 * @since 2.9.0
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function can_create( $user_id ) {
		return $user_id && get_userdata( $user_id ) && ! fictop_is_user_suspended( $user_id );
	}

	/**
	 * Whether a user can manage a collection.
	 *
	 * @since 2.9.0
	 * @param int $collection_id Collection ID.
	 * @param int $user_id       User ID.
	 * @return bool
	 */
	public static function can_manage( $collection_id, $user_id ) {
		if ( ! $user_id || self::POST_TYPE !== get_post_type( $collection_id ) ) {
			return false;
		}

		if ( user_can( $user_id, 'moderate_fictopolis' ) ) {
			return true;
		}

		return self::is_owner( $collection_id, $user_id ) && self::can_create( $user_id );
	}

	/**
	 * Whether a user can open the page of a collection.
	 *
	 * @since 2.9.0
	 * @param int $collection_id Collection ID.
	 * @param int $user_id       User ID, 0 for a visitor.
	 * @return bool
	 */
	public static function can_view( $collection_id, $user_id ) {
		if ( ! self::is_enabled() || self::POST_TYPE !== get_post_type( $collection_id ) ) {
			return false;
		}

		return self::is_owner( $collection_id, $user_id )
			|| self::can_manage( $collection_id, $user_id )
			|| ( self::is_public( $collection_id ) && self::get_visible_story_ids( $collection_id ) );
	}

	/**
	 * Whether a user owns a collection.
	 *
	 * @since 2.9.0
	 * @param int $collection_id Collection ID.
	 * @param int $user_id       User ID.
	 * @return bool
	 */
	private static function is_owner( $collection_id, $user_id ) {
		return $user_id && (int) get_post_field( 'post_author', $collection_id ) === (int) $user_id;
	}

	/**
	 * Whether a collection is public and its owner is not suspended.
	 *
	 * @since 2.9.0
	 * @param int $collection_id Collection ID.
	 * @return bool
	 */
	private static function is_public( $collection_id ) {
		return 'publish' === get_post_status( $collection_id )
			&& ! fictop_is_user_suspended( get_post_field( 'post_author', $collection_id ) );
	}

	/**
	 * Whether the author of a story allows it in the collections of a user.
	 *
	 * @since 2.9.0
	 * @param int $story_id Story ID.
	 * @param int $owner_id Owner of the collection.
	 * @return bool
	 */
	public static function is_story_allowed( $story_id, $owner_id ) {
		$author_id = (int) get_post_field( 'post_author', $story_id );

		return $author_id === (int) $owner_id || ! get_user_meta( $author_id, self::OPT_OUT_META, true );
	}

	// ========================================================================
	// READING
	// ========================================================================

	/**
	 * Whether a collection has an order.
	 *
	 * @since 2.9.0
	 * @param int $collection_id Collection ID.
	 * @return bool
	 */
	public static function is_ordered( $collection_id ) {
		return (bool) get_post_meta( $collection_id, self::ORDERED_META, true );
	}

	/**
	 * Get the stories of a collection: in its order, or the newest addition first.
	 *
	 * @since 2.9.0
	 * @param int $collection_id Collection ID.
	 * @return array<int,object> Rows with story_id.
	 */
	public static function get_entries( $collection_id ) {
		global $wpdb;

		$table = self::get_table_name();
		$order = self::is_ordered( $collection_id ) ? 'position ASC, id ASC' : 'id DESC';

		return $wpdb->get_results( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- $order is one of the two fixed texts above.
			$wpdb->prepare(
				"SELECT story_id FROM {$wpdb->prefix}fictop_collection_stories WHERE collection_id = %d AND status = %s ORDER BY {$order}", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $order is one of the two fixed texts above.
				$collection_id,
				self::STATUS_LISTED
			)
		);
	}

	/**
	 * Get the stories of a collection that readers can see.
	 *
	 * @since 2.9.0
	 * @param int $collection_id Collection ID.
	 * @return array<int>
	 */
	public static function get_visible_story_ids( $collection_id ) {
		$owner_id  = (int) get_post_field( 'post_author', $collection_id );
		$story_ids = array_map( 'intval', wp_list_pluck( self::get_entries( $collection_id ), 'story_id' ) );

		_prime_post_caches( $story_ids, false );

		return array_values(
			array_filter(
				$story_ids,
				function ( $story_id ) use ( $owner_id ) {
					return fictop_is_story_publicly_visible( $story_id ) && self::is_story_allowed( $story_id, $owner_id );
				}
			)
		);
	}

	/**
	 * Get the public collections that a story is in, the newest addition first.
	 *
	 * @since 2.9.0
	 * @param int $story_id Story ID.
	 * @return array<int>
	 */
	public static function get_story_collection_ids( $story_id ) {
		global $wpdb;

		if ( ! fictop_is_story_publicly_visible( $story_id ) ) {
			return array();
		}

		$table = self::get_table_name();
		$ids   = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT s.collection_id FROM {$wpdb->prefix}fictop_collection_stories s
				INNER JOIN {$wpdb->posts} p ON p.ID = s.collection_id AND p.post_status = 'publish'
				WHERE s.story_id = %d AND s.status = %s
				ORDER BY s.id DESC",
				$story_id,
				self::STATUS_LISTED
			)
		);
		$ids   = array_map( 'intval', $ids );

		_prime_post_caches( $ids, false );
		cache_users( wp_list_pluck( array_filter( array_map( 'get_post', $ids ) ), 'post_author' ) );

		return array_values(
			array_filter(
				$ids,
				function ( $collection_id ) use ( $story_id ) {
					return self::is_public( $collection_id )
						&& self::is_story_allowed( $story_id, get_post_field( 'post_author', $collection_id ) );
				}
			)
		);
	}

	/**
	 * Get the IDs of the public collections that have at least one story readers can see.
	 *
	 * @since 2.9.0
	 * @return array<int>
	 */
	public static function get_public_collection_ids() {
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		return array_values(
			array_filter(
				$ids,
				function ( $collection_id ) {
					return self::can_view( $collection_id, 0 );
				}
			)
		);
	}

	/**
	 * Get the collections of a user, public and private, newest first.
	 *
	 * @since 2.9.0
	 * @param int $user_id User ID.
	 * @return array<int,WP_Post>
	 */
	public static function get_user_collections( $user_id ) {
		return get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'publish', 'private' ),
				'author'         => $user_id,
				'posts_per_page' => -1,
			)
		);
	}

	/**
	 * Get the collections of a user that a story can enter.
	 *
	 * @since 2.9.0
	 * @param int $user_id  User ID.
	 * @param int $story_id Story ID.
	 * @return array<int,WP_Post>
	 */
	public static function get_available_collections( $user_id, $story_id ) {
		global $wpdb;

		// A story that its author took out cannot return, so every row counts.
		$table = self::get_table_name();
		$used  = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT collection_id FROM {$wpdb->prefix}fictop_collection_stories WHERE story_id = %d", $story_id ) ) );

		return array_values(
			array_filter(
				self::get_user_collections( $user_id ),
				function ( $collection ) use ( $used ) {
					return ! in_array( $collection->ID, $used, true );
				}
			)
		);
	}

	/**
	 * Leave out the stories whose author does not want them in this collection.
	 *
	 * @since 1.0.98
	 * @param int $collection_id Collection ID.
	 * @return string Prepared SQL.
	 */
	protected static function get_search_condition( $collection_id ) {
		global $wpdb;

		$table = self::get_table_name();

		return $wpdb->prepare(
			" AND p.ID NOT IN ( SELECT story_id FROM {$wpdb->prefix}fictop_collection_stories WHERE collection_id = %d AND status = %s )
			AND ( p.post_author = %d OR NOT EXISTS ( SELECT 1 FROM {$wpdb->usermeta} o WHERE o.user_id = p.post_author AND o.meta_key = %s AND o.meta_value NOT IN ( '', '0' ) ) )",
			$collection_id,
			self::STATUS_REMOVED,
			get_post_field( 'post_author', $collection_id ),
			self::OPT_OUT_META
		);
	}

	/**
	 * Get what the person can do with a story found in the search.
	 *
	 * @since 1.0.98
	 * @param int     $collection_id Collection ID.
	 * @param WP_Post $story         Story.
	 * @return array{status:string,button:string,added:string}
	 */
	protected static function get_search_action( $collection_id, $story ) {
		$listed = in_array( $story->ID, array_map( 'intval', wp_list_pluck( self::get_entries( $collection_id ), 'story_id' ) ), true );
		$added  = __( 'Already in the collection', 'fictopolis' );

		return array(
			'status' => $listed ? $added : '',
			'button' => __( 'Add', 'fictopolis' ),
			'added'  => $added,
		);
	}

	// ========================================================================
	// CHANGING
	// ========================================================================

	/**
	 * Create a collection.
	 *
	 * @since 2.9.0
	 * @param int    $user_id    Owner ID.
	 * @param string $title      Title.
	 * @param bool   $is_private Whether only the owner sees it.
	 * @return int|WP_Error Collection ID.
	 */
	public static function create( $user_id, $title, $is_private = false ) {
		if ( ! self::can_create( $user_id ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to create a collection.', 'fictopolis' ) );
		}

		$title = sanitize_text_field( $title );
		if ( '' === $title ) {
			return new WP_Error( 'empty_title', __( 'Give the collection a title.', 'fictopolis' ) );
		}

		$max = absint( Fictop_Settings::get_setting( 'max_collections_per_user', 20 ) );
		if ( $max && count( self::get_user_collections( $user_id ) ) >= $max ) {
			/* translators: %d: maximum number of collections */
			return new WP_Error( 'limit', sprintf( __( 'You reached the maximum of %d collections.', 'fictopolis' ), $max ) );
		}

		return wp_insert_post(
			wp_slash(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => $is_private ? 'private' : 'publish',
					'post_author' => $user_id,
					'post_title'  => $title,
				)
			),
			true
		);
	}

	/**
	 * Put a story in a collection.
	 *
	 * @since 2.9.0
	 * @param int $collection_id Collection ID.
	 * @param int $story_id      Story ID.
	 * @return true|WP_Error
	 */
	public static function add_story( $collection_id, $story_id ) {
		global $wpdb;

		if ( ! fictop_is_story_publicly_visible( $story_id ) ) {
			return new WP_Error( 'not_found', __( 'Story not found.', 'fictopolis' ) );
		}
		if ( ! self::is_story_allowed( $story_id, get_post_field( 'post_author', $collection_id ) ) ) {
			return new WP_Error( 'not_allowed', __( 'The author of this story does not allow it in collections.', 'fictopolis' ) );
		}

		$table  = self::get_table_name();
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->prefix}fictop_collection_stories WHERE collection_id = %d AND story_id = %d", $collection_id, $story_id ) );
		if ( self::STATUS_REMOVED === $status ) {
			return new WP_Error( 'removed', __( 'The author of this story took it out of this collection.', 'fictopolis' ) );
		}
		if ( $status ) {
			return new WP_Error( 'duplicate', __( 'This story is already in the collection.', 'fictopolis' ) );
		}

		$max = absint( Fictop_Settings::get_setting( 'max_stories_per_collection', 100 ) );
		if ( $max && count( self::get_entries( $collection_id ) ) >= $max ) {
			/* translators: %d: maximum number of stories */
			return new WP_Error( 'limit', sprintf( __( 'A collection can have a maximum of %d stories.', 'fictopolis' ), $max ) );
		}

		$position = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(position) FROM {$wpdb->prefix}fictop_collection_stories WHERE collection_id = %d", $collection_id ) );
		$inserted = $wpdb->insert(
			$table,
			array(
				'collection_id' => $collection_id,
				'story_id'      => $story_id,
				'position'      => $position,
				'status'        => self::STATUS_LISTED,
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%d', '%s', '%s' )
		);

		return $inserted ? true : new WP_Error( 'database', __( 'The story could not be added.', 'fictopolis' ) );
	}

	/**
	 * Take a story out of a collection.
	 *
	 * When the author of the story does it, the story cannot be added again.
	 *
	 * @since 2.9.0
	 * @param int $collection_id Collection ID.
	 * @param int $story_id      Story ID.
	 * @param int $user_id       Manager of the collection or author of the story.
	 * @return bool
	 */
	public static function remove_story( $collection_id, $story_id, $user_id ) {
		global $wpdb;

		$where = array(
			'collection_id' => $collection_id,
			'story_id'      => $story_id,
			'status'        => self::STATUS_LISTED,
		);

		$is_story_author = $user_id && (int) get_post_field( 'post_author', $story_id ) === (int) $user_id;
		if ( $is_story_author && ! self::is_owner( $collection_id, $user_id ) ) {
			return (bool) $wpdb->update( self::get_table_name(), array( 'status' => self::STATUS_REMOVED ), $where, array( '%s' ), array( '%d', '%d', '%s' ) );
		}

		return self::can_manage( $collection_id, $user_id )
			&& $wpdb->delete( self::get_table_name(), $where, array( '%d', '%d', '%s' ) );
	}

	// ========================================================================
	// REQUESTS
	// ========================================================================

	/**
	 * Hide a collection from people who cannot view it.
	 *
	 * @since 2.9.0
	 * @return void
	 */
	public static function restrict_access() {
		if ( is_singular( self::POST_TYPE ) && ! self::can_view( get_queried_object_id(), fictop_get_effective_current_user_id() ) ) {
			self::show_not_found();
		}
	}

	/**
	 * Print the fields for a new collection.
	 *
	 * @since 2.9.0
	 * @return void
	 */
	public static function render_create_fields() {
		?>
		<label for="fictop_new_collection_title"><?php esc_html_e( 'Title of the new collection', 'fictopolis' ); ?></label>
		<input type="text" id="fictop_new_collection_title" name="fictop_collection_title" class="fictop-input" maxlength="200" required>
		<label for="fictop_new_collection_private" class="fictop-inline-option">
			<input type="checkbox" id="fictop_new_collection_private" name="fictop_collection_private" value="1">
			<?php esc_html_e( 'Private', 'fictopolis' ); ?>
		</label>
		<?php
	}

	/**
	 * Handle the forms of the dashboard, the story page and the collection edit page.
	 *
	 * @since 2.9.0
	 * @return void
	 */
	public static function handle_request() {
		if ( ! isset( $_POST['fictop_collection_action'], $_POST['fictop_collection_nonce'] ) || ! is_user_logged_in() ) {
			return;
		}

		$action        = sanitize_key( wp_unslash( $_POST['fictop_collection_action'] ) );
		$collection_id = isset( $_POST['fictop_collection_id'] ) ? absint( $_POST['fictop_collection_id'] ) : 0;
		$story_id      = isset( $_POST['fictop_collection_story_id'] ) ? absint( $_POST['fictop_collection_story_id'] ) : 0;
		$user_id       = get_current_user_id();
		$title         = isset( $_POST['fictop_collection_title'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_collection_title'] ) ) : '';
		$is_private    = ! empty( $_POST['fictop_collection_private'] );

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_collection_nonce'] ) ), 'fictop_collection_' . $collection_id ) ) {
			Fictop_Flash_Messages::add_message( 'error', __( 'Security check failed. Please try again.', 'fictopolis' ) );
			self::redirect( $collection_id && self::can_manage( $collection_id, $user_id ) ? $collection_id : 0 );
		}

		if ( 'create' === $action ) {
			$result = self::create( $user_id, $title, $is_private );
			self::add_result_message( $result, __( 'Collection created. Now add its stories.', 'fictopolis' ) );
			self::redirect( is_wp_error( $result ) ? 0 : $result );
		}

		if ( 'collect' === $action ) {
			$target_id = isset( $_POST['fictop_collection_target'] ) ? absint( $_POST['fictop_collection_target'] ) : 0;
			$result    = self::collect( $user_id, $story_id, $target_id, $title, $is_private );
			self::add_result_message( $result, __( 'Story added to the collection.', 'fictopolis' ) );
			self::redirect_to_story( $story_id );
		}

		if ( 'withdraw' === $action ) {
			$done = (int) get_post_field( 'post_author', $story_id ) === $user_id && self::remove_story( $collection_id, $story_id, $user_id );
			self::add_result_message(
				$done ? true : new WP_Error( 'failed', __( 'The story is no longer in this collection.', 'fictopolis' ) ),
				__( 'Your story is no longer in the collection and cannot be added to it again.', 'fictopolis' )
			);
			self::redirect_to_story( $story_id );
		}

		if ( ! self::can_manage( $collection_id, $user_id ) ) {
			Fictop_Flash_Messages::add_message( 'error', __( 'You do not have permission to edit this collection.', 'fictopolis' ) );
			self::redirect();
		}

		switch ( $action ) {
			case 'save':
				$description = isset( $_POST['fictop_collection_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['fictop_collection_description'] ) ) : '';
				$is_ordered  = ! empty( $_POST['fictop_collection_ordered'] );
				self::add_result_message(
					self::save_details( $collection_id, $title, $description, $is_ordered, $is_private ),
					__( 'Collection saved.', 'fictopolis' )
				);
				self::redirect( $collection_id );
				break;

			case 'add':
				self::add_result_message( self::add_story( $collection_id, $story_id ), __( 'Story added to the collection.', 'fictopolis' ) );
				break;

			case 'move_up':
			case 'move_down':
				if ( self::is_ordered( $collection_id ) ) {
					self::move_story( $collection_id, $story_id, 'move_up' === $action ? -1 : 1 );
				}
				break;

			case 'remove':
				if ( self::remove_story( $collection_id, $story_id, $user_id ) ) {
					Fictop_Flash_Messages::add_message( 'success', __( 'Story removed from the collection.', 'fictopolis' ) );
				}
				break;

			case 'delete':
				wp_delete_post( $collection_id, true );
				Fictop_Flash_Messages::add_message( 'success', __( 'Collection deleted. Its stories were kept.', 'fictopolis' ) );
				self::redirect();
		}

		self::redirect( $collection_id, '#collection-stories' );
	}

	/**
	 * Put a story in one of the collections of a user, or in a new one.
	 *
	 * @since 2.9.0
	 * @param int    $user_id       User ID.
	 * @param int    $story_id      Story ID.
	 * @param int    $collection_id Collection ID, 0 for a new collection.
	 * @param string $title         Title of the new collection.
	 * @param bool   $is_private    Whether the new collection is private.
	 * @return true|WP_Error
	 */
	public static function collect( $user_id, $story_id, $collection_id, $title = '', $is_private = false ) {
		if ( $collection_id ) {
			return self::can_manage( $collection_id, $user_id )
				? self::add_story( $collection_id, $story_id )
				: new WP_Error( 'forbidden', __( 'You do not have permission to edit this collection.', 'fictopolis' ) );
		}

		$collection_id = self::create( $user_id, $title, $is_private );
		if ( is_wp_error( $collection_id ) ) {
			return $collection_id;
		}

		$result = self::add_story( $collection_id, $story_id );
		if ( is_wp_error( $result ) ) {
			// Do not leave an empty collection behind.
			wp_delete_post( $collection_id, true );
		}

		return $result;
	}

	/**
	 * Save the title, description, order and visibility of a collection.
	 *
	 * @since 2.9.0
	 * @param int    $collection_id Collection ID.
	 * @param string $title         Title.
	 * @param string $description   Description.
	 * @param bool   $is_ordered    Whether the stories have an order.
	 * @param bool   $is_private    Whether only the owner sees it.
	 * @return true|WP_Error
	 */
	public static function save_details( $collection_id, $title, $description, $is_ordered, $is_private ) {
		if ( '' === $title ) {
			return new WP_Error( 'empty_title', __( 'Give the collection a title.', 'fictopolis' ) );
		}

		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $collection_id,
					'post_title'   => $title,
					'post_content' => $description,
					'post_status'  => $is_private ? 'private' : 'publish',
				)
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		update_post_meta( $collection_id, self::ORDERED_META, $is_ordered ? 1 : 0 );

		return true;
	}

	/**
	 * Go to the edit page of a collection, or to the collections in the dashboard.
	 *
	 * @since 2.9.0
	 * @param int    $collection_id Collection ID, 0 for the dashboard.
	 * @param string $fragment      Part of the edit page to show.
	 * @return void
	 */
	private static function redirect( $collection_id = 0, $fragment = '' ) {
		$url = $collection_id
			? Fictop_URL_Manager::get_instance()->get_edit_url( 'collection', $collection_id ) . $fragment
			: fictop_get_dashboard_url( 'read' ) . '#my-collections';

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Go back to the page of a story.
	 *
	 * @since 2.9.0
	 * @param int $story_id Story ID.
	 * @return void
	 */
	private static function redirect_to_story( $story_id ) {
		wp_safe_redirect( 'fictopolis_story' === get_post_type( $story_id ) ? get_permalink( $story_id ) : fictop_get_dashboard_url() );
		exit;
	}

	// ========================================================================
	// CLEANUP
	// ========================================================================

	/**
	 * Remove what depends on a deleted story or collection.
	 *
	 * @since 2.9.0
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function on_post_deleted( $post_id ) {
		global $wpdb;

		$post_type = get_post_type( $post_id );
		if ( in_array( $post_type, array( 'fictopolis_story', self::POST_TYPE ), true ) ) {
			$wpdb->delete( self::get_table_name(), array( self::POST_TYPE === $post_type ? 'collection_id' : 'story_id' => $post_id ), array( '%d' ) );
		}
	}

	/**
	 * Delete the collections of a user.
	 *
	 * This runs before WordPress gives the posts of a deleted user to somebody
	 * else, because a private collection must not get another owner.
	 *
	 * @since 2.9.0
	 * @param int $user_id User ID.
	 * @return int Collections deleted.
	 */
	public static function delete_user_collections( $user_id ) {
		$collections = self::get_user_collections( $user_id );
		foreach ( $collections as $collection ) {
			wp_delete_post( $collection->ID, true );
		}

		return count( $collections );
	}
}
