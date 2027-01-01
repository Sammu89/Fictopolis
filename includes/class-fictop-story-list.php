<?php
/**
 * Story List Base Class
 *
 * What series and collections have in common: a post with a title and a
 * description, and a table with its stories and their order.
 *
 * @package Fictopolis
 * @since 2.9.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Story_List
 *
 * A child class defines these constants:
 * - TABLE: table with the stories, without the database prefix.
 * - LIST_COLUMN: column of that table with the ID of the list.
 * - FORM_PREFIX: start of the names of the form fields.
 * - EDIT_TYPE: name of the list in Fictop_URL_Manager::get_edit_url().
 *
 * It also defines get_entries(), with the stories in order, and can_manage().
 *
 * @since 2.9.0
 */
abstract class Fictop_Story_List {

	const REST_NAMESPACE   = 'fictopolis/v1';
	const SEARCH_PAGE_SIZE = 8;

	/**
	 * Get the stories table name.
	 *
	 * @since 2.9.0
	 * @return string
	 */
	protected static function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . static::TABLE;
	}

	/**
	 * Find a story by the address of its page or of one of its chapters.
	 *
	 * @since 2.9.0
	 * @param string $url Story URL.
	 * @return int Story ID, 0 when there is none.
	 */
	public static function find_story_by_url( $url ) {
		$manager = Fictop_URL_Manager::get_instance();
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
		$story = $slug ? get_page_by_path( $slug, OBJECT, 'fictopolis_story' ) : null;

		return $story ? (int) $story->ID : 0;
	}

	/**
	 * Move a story one place up or down.
	 *
	 * @since 2.9.0
	 * @param int $list_id  List ID.
	 * @param int $story_id Story ID.
	 * @param int $offset   -1 for up, 1 for down.
	 * @return void
	 */
	public static function move_story( $list_id, $story_id, $offset ) {
		global $wpdb;

		$story_ids = array_map( 'intval', wp_list_pluck( static::get_entries( $list_id ), 'story_id' ) );
		$from      = array_search( (int) $story_id, $story_ids, true );
		if ( false === $from || ! isset( $story_ids[ $from + $offset ] ) ) {
			return;
		}

		$story_ids[ $from ]           = $story_ids[ $from + $offset ];
		$story_ids[ $from + $offset ] = (int) $story_id;

		foreach ( $story_ids as $index => $id ) {
			$wpdb->update(
				static::get_table_name(),
				array( 'position' => $index + 1 ),
				array(
					static::LIST_COLUMN => $list_id,
					'story_id'          => $id,
				),
				array( '%d' ),
				array( '%d', '%d' )
			);
		}
	}

	/**
	 * Print the hidden fields that identify the form of a list.
	 *
	 * The button that sends the form names the action.
	 *
	 * @since 2.9.0
	 * @param int $list_id  List ID, 0 for a new list.
	 * @param int $story_id Story ID, 0 when the form is not about one story.
	 * @return void
	 */
	public static function render_form_fields( $list_id = 0, $story_id = 0 ) {
		// The same nonce appears in many forms of a page, so the field has no ID.
		printf( '<input type="hidden" name="%1$s_nonce" value="%2$s">', esc_attr( static::FORM_PREFIX ), esc_attr( wp_create_nonce( static::FORM_PREFIX . '_' . $list_id ) ) );
		printf( '<input type="hidden" name="%1$s_id" value="%2$d">', esc_attr( static::FORM_PREFIX ), absint( $list_id ) );
		if ( $story_id ) {
			printf( '<input type="hidden" name="%1$s_story_id" value="%2$d">', esc_attr( static::FORM_PREFIX ), absint( $story_id ) );
		}
	}

	/**
	 * Print a button that sends the form of a list.
	 *
	 * @since 2.9.0
	 * @param string $action   Action name.
	 * @param string $label    Label.
	 * @param string $icon     Dashicon class.
	 * @param string $classes  Extra button classes.
	 * @param bool   $disabled Whether the button does nothing.
	 * @return void
	 */
	public static function render_form_button( $action, $label, $icon, $classes = '', $disabled = false ) {
		printf(
			'<button type="submit" name="%5$s_action" value="%1$s" class="fictop-button %2$s"%3$s>%4$s</button>',
			esc_attr( $action ),
			esc_attr( $classes ),
			disabled( $disabled, true, false ),
			fictop_get_button_content_markup( $label, $icon ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
			esc_attr( static::FORM_PREFIX )
		);
	}

	// ========================================================================
	// SEARCHING STORIES TO ADD
	// ========================================================================

	/**
	 * Get what the person can do with a story found in the search.
	 *
	 * @since 1.0.98
	 * @param int     $list_id List ID.
	 * @param WP_Post $story   Story.
	 * @return array{status:string,button:string,added:string} The status is empty when the story can be added.
	 *                                                         "added" is what replaces the button afterwards.
	 */
	abstract protected static function get_search_action( $list_id, $story );

	/**
	 * Get the SQL condition that leaves out the stories that cannot enter a list.
	 *
	 * @since 1.0.98
	 * @param int $list_id List ID.
	 * @return string Prepared SQL. The stories table is "p".
	 */
	abstract protected static function get_search_condition( $list_id );

	/**
	 * Register the REST route that searches stories for a list.
	 *
	 * @since 1.0.98
	 * @return void
	 */
	public static function register_search_route() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/' . static::FORM_PREFIX . '/(?P<id>\d+)/stories',
			array(
				'methods'             => 'GET',
				'callback'            => array( static::class, 'handle_story_search' ),
				'permission_callback' => array( static::class, 'can_search_stories' ),
				'args'                => array(
					'q'      => array(
						'type'     => 'string',
						'required' => true,
					),
					'offset' => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
				),
			)
		);
	}

	/**
	 * Whether the current user can search stories for a list.
	 *
	 * @since 1.0.98
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public static function can_search_stories( $request ) {
		return static::can_manage( absint( $request['id'] ), get_current_user_id() );
	}

	/**
	 * Answer a search with the lines of the stories.
	 *
	 * @since 1.0.98
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function handle_story_search( $request ) {
		$list_id = absint( $request['id'] );
		$query   = trim( sanitize_text_field( $request['q'] ) );
		$rows    = static::search_stories( $list_id, $query, absint( $request['offset'] ) );
		$more    = count( $rows ) > self::SEARCH_PAGE_SIZE;
		$rows    = array_slice( $rows, 0, self::SEARCH_PAGE_SIZE );

		_prime_post_caches( wp_list_pluck( $rows, 'ID' ) );

		ob_start();
		foreach ( $rows as $row ) {
			static::render_search_result( $list_id, $row, $query );
		}

		return rest_ensure_response(
			array(
				'html'  => ob_get_clean(),
				'count' => count( $rows ),
				'more'  => $more,
			)
		);
	}

	/**
	 * Search the visible stories by title and author, or by the link of a story.
	 *
	 * Every word has to be in the title or in the name of the author.
	 *
	 * @since 1.0.98
	 * @param int    $list_id List ID.
	 * @param string $query   Words or link.
	 * @param int    $offset  Number of stories to skip.
	 * @return array<int,object> Rows with ID, author_name and chapters. One more than a page when there are more.
	 */
	protected static function search_stories( $list_id, $query, $offset ) {
		global $wpdb;

		if ( '' === $query ) {
			return array();
		}

		if ( preg_match( '#^https?://#i', $query ) ) {
			$where = $wpdb->prepare( ' AND p.ID = %d', self::find_story_by_url( esc_url_raw( $query ) ) );
		} else {
			$where = '';
			foreach ( self::get_search_words( $query ) as $word ) {
				$like   = '%' . $wpdb->esc_like( $word ) . '%';
				$where .= $wpdb->prepare( ' AND ( p.post_title LIKE %s OR u.display_name LIKE %s )', $like, $like );
			}
		}
		$where .= static::get_search_condition( $list_id );

		$sql  = "SELECT p.ID, u.display_name AS author_name,
				( SELECT COUNT(*) FROM {$wpdb->posts} c WHERE c.post_parent = p.ID AND c.post_type = 'fictopolis_chapter' AND c.post_status = 'publish' ) AS chapters
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->users} u ON u.ID = p.post_author
			WHERE p.post_type = 'fictopolis_story' AND p.post_status = 'publish'
				AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} b WHERE b.post_id = p.ID AND b.meta_key = '_fictop_story_blocked' )
				{$where}";
		$sql .= $wpdb->prepare( ' ORDER BY p.post_title LIKE %s DESC, p.post_title ASC, p.ID ASC LIMIT %d, %d', $wpdb->esc_like( $query ) . '%', $offset, self::SEARCH_PAGE_SIZE + 1 );

		return $wpdb->get_results( $sql ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Every part of $where went through prepare().
	}

	/**
	 * Split a search into words.
	 *
	 * @since 1.0.98
	 * @param string $query Search.
	 * @return array<int,string>
	 */
	private static function get_search_words( $query ) {
		return array_slice( preg_split( '/\s+/', $query, -1, PREG_SPLIT_NO_EMPTY ), 0, 8 );
	}

	/**
	 * Escape a text and mark the words of the search in it.
	 *
	 * @since 1.0.98
	 * @param string $text  Plain text.
	 * @param string $query Search.
	 * @return string HTML.
	 */
	private static function mark_search_words( $text, $query ) {
		$words = array_map(
			function ( $word ) {
				return preg_quote( $word, '/' );
			},
			self::get_search_words( $query )
		);
		$parts = preg_split( '/(' . implode( '|', $words ) . ')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! $parts ) {
			return esc_html( $text );
		}

		$html = '';
		foreach ( $parts as $index => $part ) {
			// The odd parts are the words.
			$html .= $index % 2 ? '<mark>' . esc_html( $part ) . '</mark>' : esc_html( $part );
		}

		return $html;
	}

	/**
	 * Print the line of a story found in the search.
	 *
	 * @since 1.0.98
	 * @param int    $list_id List ID.
	 * @param object $row     Row of search_stories().
	 * @param string $query   Search.
	 * @return void
	 */
	private static function render_search_result( $list_id, $row, $query ) {
		$story_id = (int) $row->ID;
		$title    = self::get_plain_title( $story_id );
		$action   = static::get_search_action( $list_id, get_post( $story_id ) );
		/* translators: %s: number of chapters */
		$chapters = sprintf( _n( '%s chapter', '%s chapters', (int) $row->chapters, 'fictopolis' ), number_format_i18n( $row->chapters ) );
		?>
		<li class="fictop-row">
			<span class="fictop-row-cover" aria-hidden="true"><?php echo fictop_get_story_cover_html( $story_id, '44px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></span>
			<div class="fictop-row-text">
				<a href="<?php echo esc_url( get_permalink( $story_id ) ); ?>" target="_blank"><?php echo self::mark_search_words( $title, $query ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></a>
				<p>
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
					echo $row->author_name ? self::mark_search_words( $row->author_name, $query ) . ' &middot; ' : '';
					echo esc_html( $chapters );
					?>
				</p>
			</div>
			<?php if ( $action['status'] ) : ?>
				<span class="fictop-story-search-status"><?php echo esc_html( $action['status'] ); ?></span>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( Fictop_URL_Manager::get_instance()->get_edit_url( static::EDIT_TYPE, $list_id ) ); ?>" data-added="<?php echo esc_attr( $action['added'] ); ?>">
					<?php static::render_form_fields( $list_id, $story_id ); ?>
					<input type="hidden" name="<?php echo esc_attr( static::FORM_PREFIX ); ?>_action" value="add">
					<button type="submit" class="fictop-button small secondary"><?php echo esc_html( $action['button'] ); ?><span class="screen-reader-text">: <?php echo esc_html( $title ); ?></span></button>
				</form>
			<?php endif; ?>
		</li>
		<?php
	}

	/**
	 * Print the field that searches stories to add to a list.
	 *
	 * @since 1.0.98
	 * @param int    $list_id    List ID.
	 * @param string $label      Label of the field.
	 * @param string $section_id ID of the part of the page with the stories of the list.
	 * @return void
	 */
	public static function render_story_search( $list_id, $label, $section_id ) {
		wp_enqueue_script(
			'fictopolis-story-search',
			FICTOP_PLUGIN_URL . 'assets/js/fictopolis-story-search.js',
			array( 'fictopolis-frontend' ),
			FICTOP_VERSION,
			true
		);

		$field_id = static::FORM_PREFIX . '_story_search';
		?>
		<div
			class="fictop-form-field fictop-story-search"
			data-url="<?php echo esc_url( rest_url( self::REST_NAMESPACE . '/' . static::FORM_PREFIX . '/' . absint( $list_id ) . '/stories' ) ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>"
			data-section="<?php echo esc_attr( $section_id ); ?>"
			data-none="<?php esc_attr_e( 'No stories found.', 'fictopolis' ); ?>"
			data-error="<?php esc_attr_e( 'Something went wrong. Reload the page and try again.', 'fictopolis' ); ?>"
		>
			<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="search" id="<?php echo esc_attr( $field_id ); ?>" class="fictop-input" autocomplete="off">
			<ul class="fictop-rows"></ul>
			<p class="fictop-story-search-message" role="status"></p>
			<button type="button" class="fictop-button secondary fictop-story-search-more" hidden><?php esc_html_e( 'Show more', 'fictopolis' ); ?></button>
		</div>
		<?php
	}

	// ========================================================================
	// MESSAGES AND PAGES
	// ========================================================================

	/**
	 * Show the outcome of a form on the next page.
	 *
	 * @since 2.9.0
	 * @param mixed  $result  WP_Error on failure.
	 * @param string $success Message for success.
	 * @return void
	 */
	protected static function add_result_message( $result, $success ) {
		if ( is_wp_error( $result ) ) {
			Fictop_Flash_Messages::add_message( 'error', $result->get_error_message() );
		} else {
			Fictop_Flash_Messages::add_message( 'success', $success );
		}
	}

	/**
	 * Get a title as plain text.
	 *
	 * @since 2.9.0
	 * @param int $post_id Story or list ID.
	 * @return string
	 */
	protected static function get_plain_title( $post_id ) {
		return wp_specialchars_decode( get_post_field( 'post_title', $post_id ), ENT_QUOTES );
	}

	/**
	 * Show the 404 page of the theme, and stop.
	 *
	 * @since 2.9.0
	 * @return void
	 */
	protected static function show_not_found() {
		global $wp_query;

		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_404_template();
		exit;
	}
}
