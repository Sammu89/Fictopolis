<?php
/**
 * Fandoms Class
 *
 * Handles fandom classification tables, import, search, and story relations.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Fandoms
 */
class Fictop_Fandoms {

	const META_ORIGINAL  = '_fictop_is_original_work';
	const REST_NAMESPACE = 'fictopolis/v1';

	/**
	 * Initialize fandoms feature
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		if ( ! self::is_enabled() ) {
			return;
		}

		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'cleanup_story_relations' ) );
	}

	/**
	 * Check if fandom classification is enabled
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function is_enabled() {
		if ( ! class_exists( 'Fictop_Settings' ) ) {
			return false;
		}
		return (bool) Fictop_Settings::get_setting( 'enable_fandom_classification', false );
	}

	/**
	 * Register REST routes
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register_rest_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/fandoms/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'handle_search' ),
				// Visitors filter the search by fandom, and the names are public.
				'permission_callback' => '__return_true',
				'args'                => array(
					'q'     => array(
						'type'     => 'string',
						'required' => true,
					),
					'limit' => array(
						'type'    => 'integer',
						'default' => 20,
					),
				),
			)
		);
	}

	/**
	 * Handle search request
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function handle_search( $request ) {
		if ( ! self::tables_ready() ) {
			return rest_ensure_response( array() );
		}

		$query = trim( (string) $request->get_param( 'q' ) );
		$limit = absint( $request->get_param( 'limit' ) );
		$limit = min( 20, max( 1, $limit ) );

		if ( strlen( $query ) < 2 ) {
			return rest_ensure_response( array() );
		}

		global $wpdb;
		$like = $wpdb->esc_like( $query ) . '%';

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					f.id,
					f.name,
					f.slug,
					COUNT(DISTINCT idx.story_id) AS story_count
				FROM {$wpdb->prefix}fictop_fandoms f
				LEFT JOIN {$wpdb->prefix}fictop_story_fandoms sf ON sf.fandom_id = f.id
				LEFT JOIN {$wpdb->prefix}fictop_story_search_index idx
					ON idx.story_id = sf.story_id
				   AND idx.story_status = 'publish'
				WHERE f.is_active = 1
				  AND f.name LIKE %s
				GROUP BY f.id, f.name, f.slug
				ORDER BY f.name ASC
				LIMIT %d",
				$like,
				$limit
			),
			ARRAY_A
		);

		$results = is_array( $results ) ? $results : array();

		if ( count( $results ) < $limit && strlen( $query ) >= 3 && self::has_fulltext_index() ) {
			$remaining    = $limit - count( $results );
			$existing_ids = wp_list_pluck( $results, 'id' );
			$exclude      = ! empty( $existing_ids ) ? 'AND f.id NOT IN (' . implode( ',', array_map( 'absint', $existing_ids ) ) . ')' : '';

			$fulltext = $wpdb->get_results( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- $exclude only has whole numbers, through absint().
				$wpdb->prepare(
					"SELECT
						f.id,
						f.name,
						f.slug,
						COUNT(DISTINCT idx.story_id) AS story_count
					FROM {$wpdb->prefix}fictop_fandoms f
					LEFT JOIN {$wpdb->prefix}fictop_story_fandoms sf ON sf.fandom_id = f.id
					LEFT JOIN {$wpdb->prefix}fictop_story_search_index idx
						ON idx.story_id = sf.story_id
					   AND idx.story_status = 'publish'
					WHERE f.is_active = 1 "
					. $exclude // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Empty, or a list of whole numbers.
					. ' AND MATCH(f.name) AGAINST (%s IN NATURAL LANGUAGE MODE)
					GROUP BY f.id, f.name, f.slug
					ORDER BY f.name ASC
					LIMIT %d',
					$query,
					$remaining
				),
				ARRAY_A
			);

			if ( is_array( $fulltext ) && ! empty( $fulltext ) ) {
				$results = array_merge( $results, $fulltext );
			}
		}

		$response = array();
		foreach ( $results as $row ) {
			$count      = absint( $row['story_count'] ?? 0 );
			$response[] = array(
				'id'       => (int) $row['id'],
				'label'    => $row['name'],
				'count'    => $count,
				'disabled' => 0 === $count,
			);
		}

		return rest_ensure_response( $response );
	}

	/**
	 * Import fandoms.json into the database if empty
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function maybe_seed_fandoms() {
		if ( ! self::tables_ready() ) {
			return;
		}

		if ( self::has_fandoms() ) {
			return;
		}

		self::import_from_json();
	}

	/**
	 * Import fandoms from json file
	 *
	 * @since 1.0.0
	 * @return int Number of rows inserted.
	 */
	public static function import_from_json() {
		if ( ! self::tables_ready() ) {
			return 0;
		}

		$data = self::load_fandoms_json();
		if ( empty( $data ) || ! is_array( $data ) ) {
			return 0;
		}

		global $wpdb;
		$inserted = 0;
		$seen     = array();
		$rows     = array();

		foreach ( $data as $category => $names ) {
			if ( empty( $category ) || ! is_array( $names ) ) {
				continue;
			}

			$category_slug = sanitize_title( $category );
			foreach ( $names as $name ) {
				$name = trim( (string) $name );
				if ( '' === $name ) {
					continue;
				}

				$rows[] = $wpdb->prepare( '(%s, %s, %s, 1)', self::unique_slug( $name, $seen ), $name, $category_slug );
			}
		}

		// There are thousands of rows, and one query for each takes too long on slow servers.
		foreach ( array_chunk( $rows, 250 ) as $chunk ) {
			$inserted += (int) $wpdb->query( "INSERT IGNORE INTO {$wpdb->prefix}fictop_fandoms (slug, name, category, is_active) VALUES " . implode( ', ', $chunk ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Each row went through prepare() above.
		}

		return $inserted;
	}

	/**
	 * Get fandom ids for a story
	 *
	 * @since 1.0.0
	 * @param int $story_id Story ID.
	 * @return int[]
	 */
	public static function get_story_fandom_ids( $story_id ) {
		global $wpdb;
		$story_id = absint( $story_id );

		if ( ! $story_id || ! self::tables_ready() ) {
			return array();
		}

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT fandom_id FROM {$wpdb->prefix}fictop_story_fandoms WHERE story_id = %d",
				$story_id
			)
		);

		return array_map( 'absint', $ids );
	}

	/**
	 * Get fandom labels for a story (with Unknown placeholder)
	 *
	 * @since 1.0.0
	 * @param int $story_id Story ID.
	 * @param bool $include_inactive Whether to include inactive fandoms.
	 * @return array<int, array{id:int,label:string,slug:string}>
	 */
	public static function get_story_fandom_labels( $story_id, $include_inactive = false ) {
		global $wpdb;
		$story_id = absint( $story_id );

		if ( ! $story_id || ! self::tables_ready() ) {
			return array();
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT sf.fandom_id, f.name, f.slug
				FROM {$wpdb->prefix}fictop_story_fandoms sf
				LEFT JOIN {$wpdb->prefix}fictop_fandoms f ON f.id = sf.fandom_id
				WHERE sf.story_id = %d
				  AND ( %d = 1 OR f.is_active = 1 OR f.id IS NULL )
				ORDER BY f.name ASC",
				$story_id,
				$include_inactive ? 1 : 0
			),
			ARRAY_A
		);

		$labels = array();
		foreach ( $rows as $row ) {
			$labels[] = array(
				'id'    => (int) $row['fandom_id'],
				'label' => $row['name'] ? $row['name'] : __( 'Unknown', 'fictopolis' ),
				'slug'  => $row['slug'] ? $row['slug'] : '',
			);
		}

		return $labels;
	}

	/**
	 * Get fandom ID by slug.
	 *
	 * @since 1.2.0
	 * @param string $slug Fandom slug.
	 * @return int|null Fandom ID or null if not found.
	 */
	public static function get_fandom_id_by_slug( $slug ) {
		global $wpdb;
		if ( ! self::tables_ready() ) {
			return null;
		}

		$slug = sanitize_title( $slug );
		if ( empty( $slug ) ) {
			return null;
		}

		$id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}fictop_fandoms WHERE slug = %s AND is_active = 1 LIMIT 1",
				$slug
			)
		);

		return $id ? (int) $id : null;
	}

	/**
	 * Get fandom slug by ID.
	 *
	 * @since 1.2.0
	 * @param int $fandom_id Fandom ID.
	 * @return string|null Fandom slug or null if not found.
	 */
	public static function get_fandom_slug_by_id( $fandom_id ) {
		global $wpdb;
		if ( ! self::tables_ready() ) {
			return null;
		}

		$fandom_id = absint( $fandom_id );
		if ( ! $fandom_id ) {
			return null;
		}

		$slug = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT slug FROM {$wpdb->prefix}fictop_fandoms WHERE id = %d AND is_active = 1 LIMIT 1",
				$fandom_id
			)
		);

		return $slug ? $slug : null;
	}

	/**
	 * Get fandom label (name) by ID.
	 *
	 * @since 1.2.0
	 * @param int $fandom_id Fandom ID.
	 * @return string|null Fandom name or null if not found.
	 */
	public static function get_fandom_label_by_id( $fandom_id ) {
		global $wpdb;
		if ( ! self::tables_ready() ) {
			return null;
		}

		$fandom_id = absint( $fandom_id );
		if ( ! $fandom_id ) {
			return null;
		}

		$name = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT name FROM {$wpdb->prefix}fictop_fandoms WHERE id = %d AND is_active = 1 LIMIT 1",
				$fandom_id
			)
		);

		return $name ? $name : null;
	}

	/**
	 * Get the most fandoms that a story can have.
	 *
	 * @return int 0 for no limit.
	 */
	public static function get_max_fandoms() {
		return absint( Fictop_Settings::get_setting( 'max_fandoms_per_story', 5 ) );
	}

	/**
	 * Save story fandom relations and original flag
	 *
	 * @since 1.0.0
	 * @param int   $story_id Story ID.
	 * @param int[] $fandom_ids Fandom IDs.
	 * @param bool  $is_original Whether story is original work.
	 * @return void
	 */
	public static function save_story_fandoms( $story_id, $fandom_ids, $is_original ) {
		$story_id = absint( $story_id );
		if ( ! $story_id || ! self::tables_ready() ) {
			return;
		}

		if ( $is_original ) {
			update_post_meta( $story_id, self::META_ORIGINAL, '1' );
			self::delete_story_relations( $story_id );
			if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
				Fictop_Search_Index::update_index( $story_id );
			}
			return;
		}

		delete_post_meta( $story_id, self::META_ORIGINAL );

		$validated = self::filter_valid_fandom_ids( $fandom_ids, self::get_max_fandoms() );
		self::delete_story_relations( $story_id );

		if ( empty( $validated ) ) {
			if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
				Fictop_Search_Index::update_index( $story_id );
			}
			return;
		}

		global $wpdb;
		$table = self::get_story_fandoms_table();
		foreach ( $validated as $fandom_id ) {
			$wpdb->insert(
				$table,
				array(
					'story_id'  => $story_id,
					'fandom_id' => $fandom_id,
				),
				array( '%d', '%d' )
			);
		}

		if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
			Fictop_Search_Index::update_index( $story_id );
		}
	}

	/**
	 * Filter and validate fandom IDs
	 *
	 * @since 1.0.0
	 * @param int[] $fandom_ids Raw fandom IDs.
	 * @param int   $limit Maximum number of items.
	 * @return int[]
	 */
	public static function filter_valid_fandom_ids( $fandom_ids, $limit = 0 ) {
		$ids = array_map( 'absint', (array) $fandom_ids );
		$ids = array_values( array_filter( array_unique( $ids ) ) );

		if ( empty( $ids ) ) {
			return array();
		}

		if ( $limit > 0 ) {
			$ids = array_slice( $ids, 0, $limit );
		}

		if ( ! self::tables_ready() ) {
			return array();
		}

		global $wpdb;

		$valid = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}fictop_fandoms WHERE is_active = 1 AND id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')',
				$ids
			)
		);

		return array_map( 'absint', $valid );
	}

	/**
	 * Delete story relations
	 *
	 * @since 1.0.0
	 * @param int $story_id Story ID.
	 * @return void
	 */
	public static function delete_story_relations( $story_id ) {
		global $wpdb;
		$table = self::get_story_fandoms_table();
		$wpdb->delete( $table, array( 'story_id' => absint( $story_id ) ), array( '%d' ) );
	}

	/**
	 * Cleanup story relations on deletion
	 *
	 * @since 1.0.0
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function cleanup_story_relations( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || 'fictopolis_story' !== $post->post_type ) {
			return;
		}

		self::delete_story_relations( $post_id );
	}

	/**
	 * Check if fandom tables exist
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function tables_ready() {
		$fandoms_table   = self::get_fandoms_table();
		$relations_table = self::get_story_fandoms_table();

		$fandoms_ready   = Fictop_Database_Setup::table_exists( $fandoms_table );
		$relations_ready = Fictop_Database_Setup::table_exists( $relations_table );

		return $fandoms_ready && $relations_ready;
	}

	/**
	 * Check if fandoms already exist
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function has_fandoms() {
		if ( ! self::tables_ready() ) {
			return false;
		}

		global $wpdb;
		$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_fandoms" );
		return (int) $count > 0;
	}

	/**
	 * Check for fulltext index on name
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function has_fulltext_index() {
		global $wpdb;
		$indexes = $wpdb->get_results( "SHOW INDEX FROM {$wpdb->prefix}fictop_fandoms WHERE Index_type = 'FULLTEXT'" );
		if ( empty( $indexes ) ) {
			return false;
		}

		foreach ( $indexes as $index ) {
			if ( isset( $index->Column_name ) && 'name' === $index->Column_name ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- MySQL gives this name to the column.
				return true;
			}
		}

		return false;
	}

	/**
	 * Load fandoms.json data
	 *
	 * @since 1.0.0
	 * @return array
	 */
	private static function load_fandoms_json() {
		$file = FICTOP_PLUGIN_DIR . 'database/fandoms.json';
		if ( ! file_exists( $file ) || ! is_readable( $file ) ) {
			return array();
		}

		$contents = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file that comes with the plugin, not an address.
		$data     = json_decode( $contents, true );

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Generate a unique slug for fandoms
	 *
	 * @since 1.0.0
	 * @param string $name Fandom name.
	 * @param array  $seen Reference array of used slugs.
	 * @return string
	 */
	private static function unique_slug( $name, &$seen ) {
		$base = sanitize_title( $name );
		if ( '' === $base ) {
			$base = 'fandom';
		}

		$slug    = $base;
		$counter = 2;
		while ( isset( $seen[ $slug ] ) ) {
			$slug = $base . '-' . $counter;
			++$counter;
		}

		$seen[ $slug ] = true;

		return $slug;
	}

	/**
	 * Get fandoms table name
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private static function get_fandoms_table() {
		global $wpdb;
		return $wpdb->prefix . 'fictop_fandoms';
	}

	/**
	 * Get all active fandoms.
	 *
	 * @since 1.0.0
	 * @return array Array of active fandom objects.
	 */
	public static function get_all_active() {
		static $fandoms = null;
		if ( null !== $fandoms ) {
			return $fandoms;
		}

		if ( ! self::tables_ready() ) {
			return array();
		}

		global $wpdb;

		$results = $wpdb->get_results(
			"SELECT id, slug, name, category FROM {$wpdb->prefix}fictop_fandoms WHERE is_active = 1 ORDER BY name ASC",
			ARRAY_A
		);

		$fandoms = is_array( $results ) ? $results : array();
		return $fandoms;
	}

	/**
	 * Get story_fandoms table name
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private static function get_story_fandoms_table() {
		global $wpdb;
		return $wpdb->prefix . 'fictop_story_fandoms';
	}
}
