<?php
/**
 * Register Custom Taxonomies for Fictopolis
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Taxonomies
 *
 * Handles registration of custom taxonomies for fanfiction stories.
 * Registers built-in taxonomies (Genre and Status) and supports dynamic custom taxonomies.
 */
class Fictop_Taxonomies {

	/**
	 * Who manages the genres and statuses: administrators of the plugin, not every editor of the site.
	 *
	 * @since 1.0.56
	 */
	const TERM_CAPABILITIES = array(
		'manage_terms' => 'manage_fictopolis_taxonomies',
		'edit_terms'   => 'manage_fictopolis_taxonomies',
		'delete_terms' => 'manage_fictopolis_taxonomies',
	);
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
				'name'        => __( 'Romance', 'fictopolis' ),
				'description' => __( 'Stories centered on romantic relationships, emotional bonds, and love in its many forms.', 'fictopolis' ),
			),
			'adventure' => array(
				'name'        => __( 'Adventure', 'fictopolis' ),
				'description' => __( 'Action-driven stories focused on journeys, quests, danger, and discovery.', 'fictopolis' ),
			),
			'drama' => array(
				'name'        => __( 'Drama', 'fictopolis' ),
				'description' => __( 'Character-focused narratives exploring conflict, relationships, and emotional tension.', 'fictopolis' ),
			),
			'horror' => array(
				'name'        => __( 'Horror', 'fictopolis' ),
				'description' => __( 'Stories meant to frighten, disturb, or unsettle through fear, suspense, or the macabre.', 'fictopolis' ),
			),
			'mystery' => array(
				'name'        => __( 'Mystery', 'fictopolis' ),
				'description' => __( 'Plots built around secrets, investigations, puzzles, or unanswered questions.', 'fictopolis' ),
			),
			'thriller' => array(
				'name'        => __( 'Thriller', 'fictopolis' ),
				'description' => __( 'Fast-paced, high-tension stories involving danger, urgency, and escalating stakes.', 'fictopolis' ),
			),
			'crime' => array(
				'name'        => __( 'Crime', 'fictopolis' ),
				'description' => __( 'Stories dealing with criminal acts, investigations, justice, or the underworld.', 'fictopolis' ),
			),
			'fantasy' => array(
				'name'        => __( 'Fantasy', 'fictopolis' ),
				'description' => __( 'Fiction set in worlds with magic, mythical creatures, or supernatural systems.', 'fictopolis' ),
			),
			'science-fiction' => array(
				'name'        => __( 'Science Fiction', 'fictopolis' ),
				'description' => __( 'Stories exploring technology, science, space, or speculative futures.', 'fictopolis' ),
			),
			'paranormal' => array(
				'name'        => __( 'Paranormal', 'fictopolis' ),
				'description' => __( 'Fiction involving ghosts, spirits, supernatural phenomena, or unexplained forces.', 'fictopolis' ),
			),
			'historical-fiction' => array(
				'name'        => __( 'Historical Fiction', 'fictopolis' ),
				'description' => __( 'Stories set in real past periods, blending fictional narratives with historical settings.', 'fictopolis' ),
			),
			'contemporary-lit' => array(
				'name'        => __( 'Contemporary Lit', 'fictopolis' ),
				'description' => __( 'Fiction set in the modern world, focused on realistic characters and present-day issues.', 'fictopolis' ),
			),
			'comedy' => array(
				'name'        => __( 'Comedy', 'fictopolis' ),
				'description' => __( 'Stories written to amuse, entertain, or provoke laughter through humor or satire.', 'fictopolis' ),
			),
			'non-fiction' => array(
				'name'        => __( 'Non-Fiction', 'fictopolis' ),
				'description' => __( 'Works based on real events, facts, personal experiences, or true stories.', 'fictopolis' ),
			),
			'children' => array(
				'name'        => __( 'Children', 'fictopolis' ),
				'description' => __( 'Stories written for young readers, with age-appropriate themes and language. Any non-PG story will automatically remove this genre.', 'fictopolis' ),
			),
			'teen' => array(
				'name'        => __( 'Teen', 'fictopolis' ),
				'description' => __( 'Stories aimed at teenagers, often exploring identity, relationships, and growing up. 18+ warnings will automatically remove this genre.', 'fictopolis' ),
			),
			'young-adult' => array(
				'name'        => __( 'Young Adult', 'fictopolis' ),
				'description' => __( 'Narratives focused on young adult characters dealing with complex choices and transitions.', 'fictopolis' ),
			),
			'short-story' => array(
				'name'        => __( 'Short Story', 'fictopolis' ),
				'description' => __( 'Self-contained stories told in a brief format, usually focused on a single plot or idea. More than 10 chapters will automatically remove this genre.', 'fictopolis' ),
			),
			'poetry' => array(
				'name'        => __( 'Poetry', 'fictopolis' ),
				'description' => __( 'Works written in verse, emphasizing rhythm, imagery, and emotional expression.', 'fictopolis' ),
			),
			'lgbtq' => array(
				'name'        => __( 'LGBTQ+', 'fictopolis' ),
				'description' => __( 'Stories centered on LGBTQ+ characters, relationships, or themes of identity and representation.', 'fictopolis' ),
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
			'ongoing'   => __( 'Ongoing', 'fictopolis' ),
			'finished'  => __( 'Finished', 'fictopolis' ),
			'on-hiatus' => __( 'On Hiatus', 'fictopolis' ),
			'abandoned' => __( 'Abandoned', 'fictopolis' ),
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
		if ( Fictop_Database_Setup::should_check_defaults() ) {
			self::ensure_default_terms();
		}
		self::register_genre_constraint_hooks();

		// Hook for registering dynamic custom taxonomies (to be implemented)
		do_action( 'fictop_register_custom_taxonomies' );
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
		fictop_run_in_site_language(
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
			'name'                       => __( 'Genres', 'fictopolis' ),
			'singular_name'              => __( 'Genre', 'fictopolis' ),
			'menu_name'                  => __( 'Genres', 'fictopolis' ),
			'all_items'                  => __( 'All Genres', 'fictopolis' ),
			'parent_item'                => __( 'Parent Genre', 'fictopolis' ),
			'parent_item_colon'          => __( 'Parent Genre:', 'fictopolis' ),
			'new_item_name'              => __( 'New Genre Name', 'fictopolis' ),
			'add_new_item'               => __( 'Add New Genre', 'fictopolis' ),
			'edit_item'                  => __( 'Edit Genre', 'fictopolis' ),
			'update_item'                => __( 'Update Genre', 'fictopolis' ),
			'view_item'                  => __( 'View Genre', 'fictopolis' ),
			'separate_items_with_commas' => __( 'Separate genres with commas', 'fictopolis' ),
			'add_or_remove_items'        => __( 'Add or remove genres', 'fictopolis' ),
			'choose_from_most_used'      => __( 'Choose from the most used genres', 'fictopolis' ),
			'popular_items'              => __( 'Popular Genres', 'fictopolis' ),
			'search_items'               => __( 'Search Genres', 'fictopolis' ),
			'not_found'                  => __( 'No genres found', 'fictopolis' ),
			'no_terms'                   => __( 'No genres', 'fictopolis' ),
			'items_list'                 => __( 'Genres list', 'fictopolis' ),
			'items_list_navigation'      => __( 'Genres list navigation', 'fictopolis' ),
		);

		$args = array(
			'labels'                     => $labels,
			'description'                => __( 'Story genres for categorizing fanfiction by theme and style', 'fictopolis' ),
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
			'capabilities'               => self::TERM_CAPABILITIES,
		);

		register_taxonomy( 'fictopolis_genre', array( 'fictopolis_story' ), $args );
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
			'name'                       => __( 'Story Status', 'fictopolis' ),
			'singular_name'              => __( 'Status', 'fictopolis' ),
			'menu_name'                  => __( 'Status', 'fictopolis' ),
			'all_items'                  => __( 'All Statuses', 'fictopolis' ),
			'parent_item'                => __( 'Parent Status', 'fictopolis' ),
			'parent_item_colon'          => __( 'Parent Status:', 'fictopolis' ),
			'new_item_name'              => __( 'New Status Name', 'fictopolis' ),
			'add_new_item'               => __( 'Add New Status', 'fictopolis' ),
			'edit_item'                  => __( 'Edit Status', 'fictopolis' ),
			'update_item'                => __( 'Update Status', 'fictopolis' ),
			'view_item'                  => __( 'View Status', 'fictopolis' ),
			'separate_items_with_commas' => __( 'Separate statuses with commas', 'fictopolis' ),
			'add_or_remove_items'        => __( 'Add or remove statuses', 'fictopolis' ),
			'choose_from_most_used'      => __( 'Choose from the most used statuses', 'fictopolis' ),
			'popular_items'              => __( 'Popular Statuses', 'fictopolis' ),
			'search_items'               => __( 'Search Statuses', 'fictopolis' ),
			'not_found'                  => __( 'No statuses found', 'fictopolis' ),
			'no_terms'                   => __( 'No statuses', 'fictopolis' ),
			'items_list'                 => __( 'Statuses list', 'fictopolis' ),
			'items_list_navigation'      => __( 'Statuses list navigation', 'fictopolis' ),
		);

		$args = array(
			'labels'                     => $labels,
			'description'                => __( 'Publication status of fanfiction stories', 'fictopolis' ),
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
			'capabilities'               => self::TERM_CAPABILITIES,
		);

		register_taxonomy( 'fictopolis_status', array( 'fictopolis_story' ), $args );
	}

	/**
	 * Seed default genres only when taxonomy has no terms.
	 *
	 * @return void
	 */
	private static function ensure_default_genres_if_empty() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'fictopolis_genre',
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
				'fictopolis_genre',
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
		add_action( 'save_post_fictopolis_story', array( __CLASS__, 'enforce_constraints_after_story_save' ), 20, 3 );
		add_action( 'save_post_fictopolis_chapter', array( __CLASS__, 'enforce_constraints_after_chapter_save' ), 20, 3 );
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
		if ( ! $post_id || ! $post || 'fictopolis_story' !== $post->post_type ) {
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
		if ( ! $post_id || ! $post || 'fictopolis_chapter' !== $post->post_type ) {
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
		if ( ! $story_id || 'fictopolis_story' !== get_post_type( $story_id ) ) {
			return false;
		}

		$current_genre_ids = wp_get_post_terms(
			$story_id,
			'fictopolis_genre',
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

		$result = wp_set_post_terms( $story_id, $remaining_genre_ids, 'fictopolis_genre', false );
		if ( is_wp_error( $result ) ) {
			return false;
		}

		if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
			Fictop_Search_Index::update_index( $story_id );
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
		$age_label = trim( (string) get_post_meta( $story_id, '_fictop_age_rating', true ) );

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
				'fictopolis_chapter'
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
				'taxonomy'   => 'fictopolis_genre',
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
		$map = get_option( 'fictop_default_status_term_ids', array() );
		$map = is_array( $map ) ? $map : array();

		foreach ( self::get_default_statuses() as $slug => $label ) {
			$term_id = isset( $map[ $slug ] ) ? absint( $map[ $slug ] ) : 0;

			// If we already track a term ID and it still exists, keep it (renamed is fine).
			if ( $term_id > 0 ) {
				$term = get_term( $term_id, 'fictopolis_status' );
				if ( $term && ! is_wp_error( $term ) ) {
					continue;
				}
			}

			// Try to recover by canonical slug.
			$existing = get_term_by( 'slug', $slug, 'fictopolis_status' );
			if ( $existing && ! is_wp_error( $existing ) ) {
				$map[ $slug ] = (int) $existing->term_id;
				continue;
			}

			// Create missing default term.
			$created = wp_insert_term(
				$label,
				'fictopolis_status',
				array(
					'slug' => $slug,
				)
			);

			if ( ! is_wp_error( $created ) && ! empty( $created['term_id'] ) ) {
				$map[ $slug ] = (int) $created['term_id'];
			}
		}

		update_option( 'fictop_default_status_term_ids', $map );
	}

	/**
	 * Nobody can delete the four statuses that the plugin needs.
	 *
	 * @param string[] $caps    Capabilities that the action needs.
	 * @param string   $cap     Capability asked for.
	 * @param int      $user_id User.
	 * @param array    $args    Arguments. The first one is the term.
	 * @return string[]
	 */
	public static function protect_required_statuses( $caps, $cap, $user_id, $args ) {
		if ( 'delete_term' !== $cap || empty( $args[0] ) ) {
			return $caps;
		}

		$term = get_term( (int) $args[0] );
		if ( ! $term instanceof WP_Term || 'fictopolis_status' !== $term->taxonomy ) {
			return $caps;
		}

		// The ids still work after someone changes the name or the address.
		$ids = array_map( 'absint', (array) get_option( 'fictop_default_status_term_ids', array() ) );
		if ( in_array( $term->term_id, $ids, true ) || isset( self::get_default_statuses()[ $term->slug ] ) ) {
			$caps[] = 'do_not_allow';
		}
		return $caps;
	}

	/**
	 * Return slugs of required status terms that are currently missing.
	 *
	 * @return string[] Associative array of slug => label for each missing term.
	 */
	public static function get_missing_default_status_slugs() {
		$missing = array();
		$map     = get_option( 'fictop_default_status_term_ids', array() );
		$map     = is_array( $map ) ? $map : array();

		foreach ( self::get_default_statuses() as $slug => $label ) {
			$term_id = isset( $map[ $slug ] ) ? absint( $map[ $slug ] ) : 0;
			$found   = false;

			if ( $term_id > 0 ) {
				$term  = get_term( $term_id, 'fictopolis_status' );
				$found = $term && ! is_wp_error( $term );
			}

			if ( ! $found ) {
				$existing = get_term_by( 'slug', $slug, 'fictopolis_status' );
				$found    = $existing && ! is_wp_error( $existing );
			}

			if ( ! $found ) {
				$missing[ $slug ] = $label;
			}
		}

		return $missing;
	}
}
