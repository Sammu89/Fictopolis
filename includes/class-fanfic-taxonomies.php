<?php
/**
 * Register Custom Taxonomies for Fanfiction Manager
 *
 * @package FanfictionManager
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Taxonomies
 *
 * Handles registration of custom taxonomies for fanfiction stories.
 * Registers built-in taxonomies (Genre and Status) and supports dynamic custom taxonomies.
 */
class Fanfic_Taxonomies {
	/**
	 * Default genres, keyed by slug.
	 *
	 * The slugs are always in English, because the genre rules and the URLs use them.
	 *
	 * @return array[] Name and description of each genre.
	 */
	public static function get_default_genres() {
		return array(
			'romance' => array(
				'name'        => __( 'Romance', 'fanfiction-manager' ),
				'description' => __( 'Stories centered on romantic relationships, emotional bonds, and love in its many forms.', 'fanfiction-manager' ),
			),
			'adventure' => array(
				'name'        => __( 'Adventure', 'fanfiction-manager' ),
				'description' => __( 'Action-driven stories focused on journeys, quests, danger, and discovery.', 'fanfiction-manager' ),
			),
			'drama' => array(
				'name'        => __( 'Drama', 'fanfiction-manager' ),
				'description' => __( 'Character-focused narratives exploring conflict, relationships, and emotional tension.', 'fanfiction-manager' ),
			),
			'horror' => array(
				'name'        => __( 'Horror', 'fanfiction-manager' ),
				'description' => __( 'Stories meant to frighten, disturb, or unsettle through fear, suspense, or the macabre.', 'fanfiction-manager' ),
			),
			'mystery' => array(
				'name'        => __( 'Mystery', 'fanfiction-manager' ),
				'description' => __( 'Plots built around secrets, investigations, puzzles, or unanswered questions.', 'fanfiction-manager' ),
			),
			'thriller' => array(
				'name'        => __( 'Thriller', 'fanfiction-manager' ),
				'description' => __( 'Fast-paced, high-tension stories involving danger, urgency, and escalating stakes.', 'fanfiction-manager' ),
			),
			'crime' => array(
				'name'        => __( 'Crime', 'fanfiction-manager' ),
				'description' => __( 'Stories dealing with criminal acts, investigations, justice, or the underworld.', 'fanfiction-manager' ),
			),
			'fantasy' => array(
				'name'        => __( 'Fantasy', 'fanfiction-manager' ),
				'description' => __( 'Fiction set in worlds with magic, mythical creatures, or supernatural systems.', 'fanfiction-manager' ),
			),
			'science-fiction' => array(
				'name'        => __( 'Science Fiction', 'fanfiction-manager' ),
				'description' => __( 'Stories exploring technology, science, space, or speculative futures.', 'fanfiction-manager' ),
			),
			'paranormal' => array(
				'name'        => __( 'Paranormal', 'fanfiction-manager' ),
				'description' => __( 'Fiction involving ghosts, spirits, supernatural phenomena, or unexplained forces.', 'fanfiction-manager' ),
			),
			'historical-fiction' => array(
				'name'        => __( 'Historical Fiction', 'fanfiction-manager' ),
				'description' => __( 'Stories set in real past periods, blending fictional narratives with historical settings.', 'fanfiction-manager' ),
			),
			'contemporary-lit' => array(
				'name'        => __( 'Contemporary Lit', 'fanfiction-manager' ),
				'description' => __( 'Fiction set in the modern world, focused on realistic characters and present-day issues.', 'fanfiction-manager' ),
			),
			'comedy' => array(
				'name'        => __( 'Comedy', 'fanfiction-manager' ),
				'description' => __( 'Stories written to amuse, entertain, or provoke laughter through humor or satire.', 'fanfiction-manager' ),
			),
			'non-fiction' => array(
				'name'        => __( 'Non-Fiction', 'fanfiction-manager' ),
				'description' => __( 'Works based on real events, facts, personal experiences, or true stories.', 'fanfiction-manager' ),
			),
			'children' => array(
				'name'        => __( 'Children', 'fanfiction-manager' ),
				'description' => __( 'Stories written for young readers, with age-appropriate themes and language. Any non-PG story will automatically remove this genre.', 'fanfiction-manager' ),
			),
			'teen' => array(
				'name'        => __( 'Teen', 'fanfiction-manager' ),
				'description' => __( 'Stories aimed at teenagers, often exploring identity, relationships, and growing up. 18+ warnings will automatically remove this genre.', 'fanfiction-manager' ),
			),
			'young-adult' => array(
				'name'        => __( 'Young Adult', 'fanfiction-manager' ),
				'description' => __( 'Narratives focused on young adult characters dealing with complex choices and transitions.', 'fanfiction-manager' ),
			),
			'short-story' => array(
				'name'        => __( 'Short Story', 'fanfiction-manager' ),
				'description' => __( 'Self-contained stories told in a brief format, usually focused on a single plot or idea. More than 10 chapters will automatically remove this genre.', 'fanfiction-manager' ),
			),
			'poetry' => array(
				'name'        => __( 'Poetry', 'fanfiction-manager' ),
				'description' => __( 'Works written in verse, emphasizing rhythm, imagery, and emotional expression.', 'fanfiction-manager' ),
			),
			'lgbtq' => array(
				'name'        => __( 'LGBTQ+', 'fanfiction-manager' ),
				'description' => __( 'Stories centered on LGBTQ+ characters, relationships, or themes of identity and representation.', 'fanfiction-manager' ),
			),
		);
	}

	/**
	 * Default statuses, keyed by slug.
	 *
	 * @return string[]
	 */
	public static function get_default_statuses() {
		return array(
			'ongoing'   => __( 'Ongoing', 'fanfiction-manager' ),
			'finished'  => __( 'Finished', 'fanfiction-manager' ),
			'on-hiatus' => __( 'On Hiatus', 'fanfiction-manager' ),
			'abandoned' => __( 'Abandoned', 'fanfiction-manager' ),
		);
	}

	/**
	 * Register all taxonomies.
	 *
	 * @since 1.0.0
	 */
	public static function register() {
		self::register_genre_taxonomy();
		self::register_status_taxonomy();
		if ( Fanfic_Database_Setup::should_check_defaults() ) {
			self::ensure_default_terms();
		}
		self::register_genre_constraint_hooks();

		// Hook for registering dynamic custom taxonomies (to be implemented)
		do_action( 'fanfic_register_custom_taxonomies' );
	}

	/**
	 * Ensure taxonomy defaults exist.
	 *
	 * Genres use "empty => seed, non-empty => keep".
	 * Status terms always ensure canonical defaults exist.
	 *
	 * @return void
	 */
	public static function ensure_default_terms() {
		fanfic_run_in_site_language(
			static function() {
				self::ensure_default_genres_if_empty();
				self::ensure_default_statuses();
			}
		);
	}

	/**
	 * Register the Genre taxonomy.
	 *
	 * Hierarchical taxonomy for categorizing stories by genre.
	 * Allows multiple selections (e.g., Romance, Adventure, Drama).
	 *
	 * @since 1.0.0
	 */
	private static function register_genre_taxonomy() {
		$labels = array(
			'name'                       => __( 'Genres', 'fanfiction-manager' ),
			'singular_name'              => __( 'Genre', 'fanfiction-manager' ),
			'menu_name'                  => __( 'Genres', 'fanfiction-manager' ),
			'all_items'                  => __( 'All Genres', 'fanfiction-manager' ),
			'parent_item'                => __( 'Parent Genre', 'fanfiction-manager' ),
			'parent_item_colon'          => __( 'Parent Genre:', 'fanfiction-manager' ),
			'new_item_name'              => __( 'New Genre Name', 'fanfiction-manager' ),
			'add_new_item'               => __( 'Add New Genre', 'fanfiction-manager' ),
			'edit_item'                  => __( 'Edit Genre', 'fanfiction-manager' ),
			'update_item'                => __( 'Update Genre', 'fanfiction-manager' ),
			'view_item'                  => __( 'View Genre', 'fanfiction-manager' ),
			'separate_items_with_commas' => __( 'Separate genres with commas', 'fanfiction-manager' ),
			'add_or_remove_items'        => __( 'Add or remove genres', 'fanfiction-manager' ),
			'choose_from_most_used'      => __( 'Choose from the most used genres', 'fanfiction-manager' ),
			'popular_items'              => __( 'Popular Genres', 'fanfiction-manager' ),
			'search_items'               => __( 'Search Genres', 'fanfiction-manager' ),
			'not_found'                  => __( 'No genres found', 'fanfiction-manager' ),
			'no_terms'                   => __( 'No genres', 'fanfiction-manager' ),
			'items_list'                 => __( 'Genres list', 'fanfiction-manager' ),
			'items_list_navigation'      => __( 'Genres list navigation', 'fanfiction-manager' ),
		);

		$args = array(
			'labels'                     => $labels,
			'description'                => __( 'Story genres for categorizing fanfiction by theme and style', 'fanfiction-manager' ),
			'hierarchical'               => true,
			'public'                     => true,
			'publicly_queryable'         => true,
			'show_ui'                    => true,
			'show_in_menu'               => true,
			'show_in_nav_menus'          => true,
			'show_in_rest'               => true,
			'show_tagcloud'              => true,
			'show_in_quick_edit'         => true,
			'show_admin_column'          => true,
			'query_var'                  => true,
			'rewrite'                    => array(
				'slug'                   => 'genre',
				'with_front'             => false,
				'hierarchical'           => true,
			),
			'meta_box_cb'                => 'post_categories_meta_box',
		);

		register_taxonomy( 'fanfiction_genre', array( 'fanfiction_story' ), $args );
	}

	/**
	 * Register the Status taxonomy.
	 *
	 * Hierarchical taxonomy for story publication status.
	 * Single selection only (e.g., Finished, Ongoing, On Hiatus, Abandoned).
	 *
	 * @since 1.0.0
	 */
	private static function register_status_taxonomy() {
		$labels = array(
			'name'                       => __( 'Story Status', 'fanfiction-manager' ),
			'singular_name'              => __( 'Status', 'fanfiction-manager' ),
			'menu_name'                  => __( 'Status', 'fanfiction-manager' ),
			'all_items'                  => __( 'All Statuses', 'fanfiction-manager' ),
			'parent_item'                => __( 'Parent Status', 'fanfiction-manager' ),
			'parent_item_colon'          => __( 'Parent Status:', 'fanfiction-manager' ),
			'new_item_name'              => __( 'New Status Name', 'fanfiction-manager' ),
			'add_new_item'               => __( 'Add New Status', 'fanfiction-manager' ),
			'edit_item'                  => __( 'Edit Status', 'fanfiction-manager' ),
			'update_item'                => __( 'Update Status', 'fanfiction-manager' ),
			'view_item'                  => __( 'View Status', 'fanfiction-manager' ),
			'separate_items_with_commas' => __( 'Separate statuses with commas', 'fanfiction-manager' ),
			'add_or_remove_items'        => __( 'Add or remove statuses', 'fanfiction-manager' ),
			'choose_from_most_used'      => __( 'Choose from the most used statuses', 'fanfiction-manager' ),
			'popular_items'              => __( 'Popular Statuses', 'fanfiction-manager' ),
			'search_items'               => __( 'Search Statuses', 'fanfiction-manager' ),
			'not_found'                  => __( 'No statuses found', 'fanfiction-manager' ),
			'no_terms'                   => __( 'No statuses', 'fanfiction-manager' ),
			'items_list'                 => __( 'Statuses list', 'fanfiction-manager' ),
			'items_list_navigation'      => __( 'Statuses list navigation', 'fanfiction-manager' ),
		);

		$args = array(
			'labels'                     => $labels,
			'description'                => __( 'Publication status of fanfiction stories', 'fanfiction-manager' ),
			'hierarchical'               => true,
			'public'                     => true,
			'publicly_queryable'         => true,
			'show_ui'                    => true,
			'show_in_menu'               => true,
			'show_in_nav_menus'          => true,
			'show_in_rest'               => true,
			'show_tagcloud'              => false,
			'show_in_quick_edit'         => true,
			'show_admin_column'          => true,
			'query_var'                  => true,
			'rewrite'                    => array(
				'slug'                   => 'status',
				'with_front'             => false,
				'hierarchical'           => true,
			),
			'meta_box_cb'                => 'post_categories_meta_box',
		);

		register_taxonomy( 'fanfiction_status', array( 'fanfiction_story' ), $args );
	}

	/**
	 * Seed default genres only when taxonomy has no terms.
	 *
	 * @return void
	 */
	private static function ensure_default_genres_if_empty() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'fanfiction_genre',
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);

		if ( is_wp_error( $terms ) || ! empty( $terms ) ) {
			return;
		}

		foreach ( self::get_default_genres() as $slug => $genre ) {
			wp_insert_term(
				$genre['name'],
				'fanfiction_genre',
				array(
					'slug'        => $slug,
					'description' => $genre['description'],
				)
			);
		}
	}

	/**
	 * Register hooks that enforce built-in genre constraints.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function register_genre_constraint_hooks() {
		add_action( 'save_post_fanfiction_story', array( __CLASS__, 'enforce_constraints_after_story_save' ), 20, 3 );
		add_action( 'save_post_fanfiction_chapter', array( __CLASS__, 'enforce_constraints_after_chapter_save' ), 20, 3 );
	}

	/**
	 * Enforce constrained genres when a story is saved.
	 *
	 * @since 1.0.0
	 * @param int     $post_id Story post ID.
	 * @param WP_Post $post    Story post object.
	 * @return void
	 */
	public static function enforce_constraints_after_story_save( $post_id, $post, $update = false ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || ! $post || 'fanfiction_story' !== $post->post_type ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		self::enforce_story_genre_constraints( $post_id );
	}

	/**
	 * Enforce constrained genres when a chapter is saved.
	 *
	 * @since 1.0.0
	 * @param int     $post_id Chapter post ID.
	 * @param WP_Post $post    Chapter post object.
	 * @return void
	 */
	public static function enforce_constraints_after_chapter_save( $post_id, $post, $update = false ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || ! $post || 'fanfiction_chapter' !== $post->post_type ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$story_id = absint( $post->post_parent );
		if ( ! $story_id ) {
			return;
		}

		self::enforce_story_genre_constraints( $story_id );
	}

	/**
	 * Enforce automatic constrained-genre removals for one story.
	 *
	 * Rules:
	 * - Remove "Children" when age rating is non-PG.
	 * - Remove "Teen" when age rating is 18+.
	 * - Remove "Short Story" when chapter count is greater than 10.
	 *
	 * @since 1.0.0
	 * @param int $story_id Story post ID.
	 * @return bool True when terms changed, false otherwise.
	 */
	public static function enforce_story_genre_constraints( $story_id ) {
		$story_id = absint( $story_id );
		if ( ! $story_id || 'fanfiction_story' !== get_post_type( $story_id ) ) {
			return false;
		}

		$current_genre_ids = wp_get_post_terms(
			$story_id,
			'fanfiction_genre',
			array(
				'fields' => 'ids',
			)
		);

		if ( is_wp_error( $current_genre_ids ) || empty( $current_genre_ids ) ) {
			return false;
		}

		$remove_slugs = array();
		if ( self::story_is_non_pg( $story_id ) ) {
			$remove_slugs[] = 'children';
		}
		if ( self::story_is_18_plus( $story_id ) ) {
			$remove_slugs[] = 'teen';
		}
		if ( self::story_exceeds_short_story_limit( $story_id ) ) {
			$remove_slugs[] = 'short-story';
		}

		if ( empty( $remove_slugs ) ) {
			return false;
		}

		$remove_genre_ids = self::get_genre_term_ids_by_slug( $remove_slugs );
		if ( empty( $remove_genre_ids ) ) {
			return false;
		}

		$current_genre_ids = array_values( array_unique( array_map( 'absint', (array) $current_genre_ids ) ) );
		$remaining_genre_ids = array_values( array_diff( $current_genre_ids, $remove_genre_ids ) );
		if ( count( $remaining_genre_ids ) === count( $current_genre_ids ) ) {
			return false;
		}

		$result = wp_set_post_terms( $story_id, $remaining_genre_ids, 'fanfiction_genre', false );
		if ( is_wp_error( $result ) ) {
			return false;
		}

		if ( class_exists( 'Fanfic_Search_Index' ) && method_exists( 'Fanfic_Search_Index', 'update_index' ) ) {
			Fanfic_Search_Index::update_index( $story_id );
		}

		return true;
	}

	/**
	 * Determine whether a story's age rating is stricter than default "PG".
	 *
	 * @since 1.0.0
	 * @param int $story_id Story post ID.
	 * @return bool
	 */
	private static function story_is_non_pg( $story_id ) {
		$age_label = self::get_story_age_label( $story_id );
		return 'PG' !== $age_label;
	}

	/**
	 * Determine whether a story age rating is 18+.
	 *
	 * @since 1.0.0
	 * @param int $story_id Story post ID.
	 * @return bool
	 */
	private static function story_is_18_plus( $story_id ) {
		$age_label = self::get_story_age_label( $story_id );
		if ( 'PG' === $age_label || '' === $age_label ) {
			return false;
		}

		$numeric = str_replace( '+', '', $age_label );
		return is_numeric( $numeric ) && absint( $numeric ) >= 18;
	}

	/**
	 * Get normalized story age label (defaults to PG when unset).
	 *
	 * @since 1.0.0
	 * @param int $story_id Story post ID.
	 * @return string
	 */
	private static function get_story_age_label( $story_id ) {
		$age_label = trim( (string) get_post_meta( $story_id, '_fanfic_age_rating', true ) );

		$age_label = strtoupper( $age_label );
		return '' !== $age_label ? $age_label : 'PG';
	}

	/**
	 * Check whether chapter count violates short-story limit.
	 *
	 * @since 1.0.0
	 * @param int $story_id Story post ID.
	 * @return bool
	 */
	private static function story_exceeds_short_story_limit( $story_id ) {
		global $wpdb;

		$chapter_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(1)
				FROM {$wpdb->posts}
				WHERE post_parent = %d
				AND post_type = %s
				AND post_status NOT IN ('trash', 'auto-draft')",
				$story_id,
				'fanfiction_chapter'
			)
		);

		return $chapter_count > 10;
	}

	/**
	 * Get genre term IDs for canonical slugs.
	 *
	 * @since 1.0.0
	 * @param string[] $slugs Genre slugs.
	 * @return int[]
	 */
	private static function get_genre_term_ids_by_slug( $slugs ) {
		$slugs = array_values( array_unique( array_filter( array_map( 'sanitize_title', (array) $slugs ) ) ) );
		if ( empty( $slugs ) ) {
			return array();
		}

		$term_ids = get_terms(
			array(
				'taxonomy'   => 'fanfiction_genre',
				'hide_empty' => false,
				'slug'       => $slugs,
				'fields'     => 'ids',
			)
		);

		if ( is_wp_error( $term_ids ) || empty( $term_ids ) ) {
			return array();
		}

		return array_values( array_unique( array_map( 'absint', (array) $term_ids ) ) );
	}

	/**
	 * Ensure canonical status defaults exist.
	 *
	 * Keeps renamed terms by tracking IDs in an option map.
	 *
	 * @return void
	 */
	public static function ensure_default_statuses() {
		$map = get_option( 'fanfic_default_status_term_ids', array() );
		$map = is_array( $map ) ? $map : array();

		foreach ( self::get_default_statuses() as $slug => $label ) {
			$term_id = isset( $map[ $slug ] ) ? absint( $map[ $slug ] ) : 0;

			// If we already track a term ID and it still exists, keep it (renamed is fine).
			if ( $term_id > 0 ) {
				$term = get_term( $term_id, 'fanfiction_status' );
				if ( $term && ! is_wp_error( $term ) ) {
					continue;
				}
			}

			// Try to recover by canonical slug.
			$existing = get_term_by( 'slug', $slug, 'fanfiction_status' );
			if ( $existing && ! is_wp_error( $existing ) ) {
				$map[ $slug ] = (int) $existing->term_id;
				continue;
			}

			// Create missing default term.
			$created = wp_insert_term(
				$label,
				'fanfiction_status',
				array(
					'slug' => $slug,
				)
			);

			if ( ! is_wp_error( $created ) && ! empty( $created['term_id'] ) ) {
				$map[ $slug ] = (int) $created['term_id'];
			}
		}

		update_option( 'fanfic_default_status_term_ids', $map );
	}

	/**
	 * Return slugs of required status terms that are currently missing.
	 *
	 * @return string[] Associative array of slug => label for each missing term.
	 */
	public static function get_missing_default_status_slugs() {
		$missing = array();
		$map     = get_option( 'fanfic_default_status_term_ids', array() );
		$map     = is_array( $map ) ? $map : array();

		foreach ( self::get_default_statuses() as $slug => $label ) {
			$term_id = isset( $map[ $slug ] ) ? absint( $map[ $slug ] ) : 0;
			$found   = false;

			if ( $term_id > 0 ) {
				$term  = get_term( $term_id, 'fanfiction_status' );
				$found = $term && ! is_wp_error( $term );
			}

			if ( ! $found ) {
				$existing = get_term_by( 'slug', $slug, 'fanfiction_status' );
				$found    = $existing && ! is_wp_error( $existing );
			}

			if ( ! $found ) {
				$missing[ $slug ] = $label;
			}
		}

		return $missing;
	}
}
