<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Preload search-index metadata needed by story cards.
 *
 * This keeps story card rendering lightweight by avoiding per-card translation
 * and language table lookups on archive/search pages.
 *
 * @since 1.5.1
 * @param int[] $story_ids Story IDs to preload.
 * @return void
 */
function fictop_preload_story_card_index_data( $story_ids ) {
	global $wpdb;

	$story_ids = array_values( array_unique( array_map( 'absint', (array) $story_ids ) ) );
	$story_ids = array_filter( $story_ids );
	if ( empty( $story_ids ) ) {
		return;
	}

	if ( ! isset( $GLOBALS['fictop_story_card_index_cache'] ) || ! is_array( $GLOBALS['fictop_story_card_index_cache'] ) ) {
		$GLOBALS['fictop_story_card_index_cache'] = array();
	}

	$cache       = $GLOBALS['fictop_story_card_index_cache'];
	$missing_ids = array();

	foreach ( $story_ids as $story_id ) {
		if ( ! array_key_exists( $story_id, $cache ) ) {
			$missing_ids[]      = $story_id;
			$cache[ $story_id ] = array(
				'story_title'            => '',
				'story_slug'             => '',
				'story_summary'          => '',
				'author_id'              => 0,
				'language_slug'          => '',
				'translation_group_id'   => 0,
				'translation_count'      => 0,
				'published_date'         => '',
				'updated_date'           => '',
				'chapter_count'          => 0,
				'word_count'             => 0,
				'view_count'             => 0,
				'likes_total'            => 0,
				'follow_count'           => 0,
				'rating_avg_total'       => 0,
				'fandom_slugs'           => '',
				'warning_slugs'          => '',
				'age_rating'             => '',
				'genre_names'            => '',
				'status_name'            => '',
				'coauthor_ids'           => '',
				'coauthor_names'         => '',
				'coauthor_logins'        => '',
				'visible_tags'           => '',
				'featured_image_id'      => 0,
				'author_display_name'    => '',
				'author_login'           => '',
				'language_name'          => '',
				'language_native_name'   => '',
				'warning_names'          => '',
				'fandom_names'           => '',
				'custom_taxonomies_json' => '',
			);
		}
	}

	if ( empty( $missing_ids ) ) {
		$GLOBALS['fictop_story_card_index_cache'] = $cache;
		return;
	}

	$table = $wpdb->prefix . 'fictop_story_search_index';
	if ( ! Fictop_Database_Setup::table_exists( $table ) ) {
		$GLOBALS['fictop_story_card_index_cache'] = $cache;
		return;
	}

	$available_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}fictop_story_search_index", 0 );
	if ( empty( $available_columns ) || ! in_array( 'story_id', (array) $available_columns, true ) ) {
		$GLOBALS['fictop_story_card_index_cache'] = $cache;
		return;
	}

	$base_select_columns = array(
		'story_id',
		'story_title',
		'story_slug',
		'story_summary',
		'author_id',
		'language_slug',
		'translation_group_id',
		'translation_count',
		'published_date',
		'updated_date',
		'chapter_count',
		'word_count',
		'view_count',
		'likes_total',
		'follow_count',
		'rating_avg_total',
		'fandom_slugs',
		'warning_slugs',
		'age_rating',
		'genre_names',
		'status_name',
		'coauthor_ids',
		'coauthor_names',
		'coauthor_logins',
		'visible_tags',
		'featured_image_id',
		'author_display_name',
		'author_login',
		'language_name',
		'language_native_name',
		'warning_names',
		'fandom_names',
		'custom_taxonomies_json',
	);
	$select_columns      = array_values( array_intersect( $base_select_columns, (array) $available_columns ) );
	if ( ! in_array( 'story_id', $select_columns, true ) ) {
		$GLOBALS['fictop_story_card_index_cache'] = $cache;
		return;
	}
	$select_sql = implode( ', ', $select_columns );

	$rows = $wpdb->get_results( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only names of the fixed list of columns above.
		$wpdb->prepare(
			'SELECT ' . $select_sql // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Only names of the fixed list of columns above.
			. "
			FROM {$wpdb->prefix}fictop_story_search_index
			WHERE story_id IN (" . implode( ',', array_fill( 0, count( $missing_ids ), '%d' ) ) . ')',
			$missing_ids
		),
		ARRAY_A
	);

	$translation_group_ids = array();
	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			$sid = absint( $row['story_id'] ?? 0 );
			if ( ! $sid ) {
				continue;
			}
			$cache[ $sid ] = array(
				'story_title'            => sanitize_text_field( (string) ( $row['story_title'] ?? '' ) ),
				'story_slug'             => sanitize_title( (string) ( $row['story_slug'] ?? '' ) ),
				'story_summary'          => sanitize_textarea_field( (string) ( $row['story_summary'] ?? '' ) ),
				'author_id'              => absint( $row['author_id'] ?? 0 ),
				'language_slug'          => sanitize_title( (string) ( $row['language_slug'] ?? '' ) ),
				'translation_group_id'   => absint( $row['translation_group_id'] ?? 0 ),
				'translation_count'      => absint( $row['translation_count'] ?? 0 ),
				'published_date'         => sanitize_text_field( (string) ( $row['published_date'] ?? '' ) ),
				'updated_date'           => sanitize_text_field( (string) ( $row['updated_date'] ?? '' ) ),
				'chapter_count'          => absint( $row['chapter_count'] ?? 0 ),
				'word_count'             => absint( $row['word_count'] ?? 0 ),
				'view_count'             => absint( $row['view_count'] ?? 0 ),
				'likes_total'            => absint( $row['likes_total'] ?? 0 ),
				'follow_count'           => absint( $row['follow_count'] ?? 0 ),
				'rating_avg_total'       => isset( $row['rating_avg_total'] ) && is_numeric( $row['rating_avg_total'] ) ? (float) $row['rating_avg_total'] : 0,
				'fandom_slugs'           => sanitize_text_field( (string) ( $row['fandom_slugs'] ?? '' ) ),
				'warning_slugs'          => sanitize_text_field( (string) ( $row['warning_slugs'] ?? '' ) ),
				'age_rating'             => sanitize_title( (string) ( $row['age_rating'] ?? '' ) ),
				'genre_names'            => sanitize_text_field( (string) ( $row['genre_names'] ?? '' ) ),
				'status_name'            => sanitize_text_field( (string) ( $row['status_name'] ?? '' ) ),
				'coauthor_ids'           => sanitize_text_field( (string) ( $row['coauthor_ids'] ?? '' ) ),
				'coauthor_names'         => sanitize_text_field( (string) ( $row['coauthor_names'] ?? '' ) ),
				'coauthor_logins'        => sanitize_text_field( (string) ( $row['coauthor_logins'] ?? '' ) ),
				'visible_tags'           => sanitize_text_field( (string) ( $row['visible_tags'] ?? '' ) ),
				'featured_image_id'      => absint( $row['featured_image_id'] ?? 0 ),
				'author_display_name'    => sanitize_text_field( (string) ( $row['author_display_name'] ?? '' ) ),
				'author_login'           => sanitize_user( (string) ( $row['author_login'] ?? '' ), true ),
				'language_name'          => sanitize_text_field( (string) ( $row['language_name'] ?? '' ) ),
				'language_native_name'   => sanitize_text_field( (string) ( $row['language_native_name'] ?? '' ) ),
				'warning_names'          => sanitize_text_field( (string) ( $row['warning_names'] ?? '' ) ),
				'fandom_names'           => sanitize_text_field( (string) ( $row['fandom_names'] ?? '' ) ),
				'custom_taxonomies_json' => isset( $row['custom_taxonomies_json'] ) ? (string) $row['custom_taxonomies_json'] : '',
			);
			if ( $cache[ $sid ]['translation_group_id'] > 0 ) {
				$translation_group_ids[] = $cache[ $sid ]['translation_group_id'];
			}
		}
	}

	if ( ! isset( $GLOBALS['fictop_story_card_translation_cache'] ) || ! is_array( $GLOBALS['fictop_story_card_translation_cache'] ) ) {
		$GLOBALS['fictop_story_card_translation_cache'] = array();
	}
	$translation_cache = $GLOBALS['fictop_story_card_translation_cache'];

	$translation_group_ids = array_values( array_unique( array_filter( array_map( 'absint', $translation_group_ids ) ) ) );
	$missing_group_ids     = array();
	foreach ( $translation_group_ids as $group_id ) {
		if ( ! array_key_exists( $group_id, $translation_cache ) ) {
			$missing_group_ids[]            = $group_id;
			$translation_cache[ $group_id ] = array();
		}
	}

	if ( ! empty( $missing_group_ids ) ) {
		if ( ! in_array( 'translation_group_id', (array) $available_columns, true ) || ! in_array( 'story_status', (array) $available_columns, true ) ) {
			$GLOBALS['fictop_story_card_index_cache']       = $cache;
			$GLOBALS['fictop_story_card_translation_cache'] = $translation_cache;
			return;
		}

		$translation_select_columns = array( 'story_id', 'translation_group_id' );
		if ( in_array( 'language_slug', (array) $available_columns, true ) ) {
			$translation_select_columns[] = 'language_slug';
		}
		if ( in_array( 'story_slug', (array) $available_columns, true ) ) {
			$translation_select_columns[] = 'story_slug';
		}
		if ( in_array( 'view_count', (array) $available_columns, true ) ) {
			$translation_select_columns[] = 'view_count';
		}
		if ( in_array( 'language_name', (array) $available_columns, true ) ) {
			$translation_select_columns[] = 'language_name';
		}
		$translation_select_sql = implode( ', ', $translation_select_columns );

		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
		$translation_rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT ' . $translation_select_sql // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Only the fixed names of columns above.
				. "
				FROM {$wpdb->prefix}fictop_story_search_index
				WHERE story_status = 'publish'
				  AND translation_group_id IN (" . implode( ',', array_fill( 0, count( $missing_group_ids ), '%d' ) ) . ')
				ORDER BY translation_group_id ASC, view_count DESC, story_id ASC',
				$missing_group_ids
			),
			ARRAY_A
		);

		if ( is_array( $translation_rows ) ) {
			foreach ( $translation_rows as $translation_row ) {
				$group_id = absint( $translation_row['translation_group_id'] ?? 0 );
				$sid      = absint( $translation_row['story_id'] ?? 0 );
				if ( ! $group_id || ! $sid ) {
					continue;
				}

				$translation_cache[ $group_id ][] = array(
					'story_id'      => $sid,
					'language_slug' => sanitize_title( (string) ( $translation_row['language_slug'] ?? '' ) ),
					'story_slug'    => sanitize_title( (string) ( $translation_row['story_slug'] ?? '' ) ),
					'view_count'    => absint( $translation_row['view_count'] ?? 0 ),
					'language_name' => sanitize_text_field( (string) ( $translation_row['language_name'] ?? '' ) ),
				);
			}
		}
	}

	$GLOBALS['fictop_story_card_index_cache']       = $cache;
	$GLOBALS['fictop_story_card_translation_cache'] = $translation_cache;
}

/**
 * Get preloaded story-card index metadata for a single story.
 *
 * @since 1.5.1
 * @param int $story_id Story ID.
 * @return array{
 *   story_title:string,
 *   story_slug:string,
 *   story_summary:string,
 *   author_id:int,
 *   language_slug:string,
 *   translation_group_id:int,
 *   translation_count:int,
 *   published_date:string,
 *   updated_date:string,
 *   chapter_count:int,
 *   word_count:int,
 *   view_count:int,
 *   likes_total:int,
 *   follow_count:int,
 *   rating_avg_total:float,
 *   fandom_slugs:string,
 *   warning_slugs:string,
 *   age_rating:string,
 *   genre_names:string,
 *   status_name:string,
 *   coauthor_ids:string,
 *   coauthor_names:string,
 *   coauthor_logins:string,
 *   visible_tags:string,
 *   featured_image_id:int,
 *   author_display_name:string,
 *   author_login:string
 *   custom_taxonomies_json:string
 * }
 */
function fictop_get_story_card_index_data( $story_id ) {
	$story_id = absint( $story_id );
	$defaults = array(
		'story_title'            => '',
		'story_slug'             => '',
		'story_summary'          => '',
		'author_id'              => 0,
		'language_slug'          => '',
		'translation_group_id'   => 0,
		'translation_count'      => 0,
		'published_date'         => '',
		'updated_date'           => '',
		'chapter_count'          => 0,
		'word_count'             => 0,
		'view_count'             => 0,
		'likes_total'            => 0,
		'follow_count'           => 0,
		'rating_avg_total'       => 0,
		'fandom_slugs'           => '',
		'warning_slugs'          => '',
		'age_rating'             => '',
		'genre_names'            => '',
		'status_name'            => '',
		'coauthor_ids'           => '',
		'coauthor_names'         => '',
		'coauthor_logins'        => '',
		'visible_tags'           => '',
		'featured_image_id'      => 0,
		'author_display_name'    => '',
		'author_login'           => '',
		'language_name'          => '',
		'language_native_name'   => '',
		'warning_names'          => '',
		'fandom_names'           => '',
		'custom_taxonomies_json' => '',
	);

	if ( ! $story_id ) {
		return $defaults;
	}

	fictop_preload_story_card_index_data( array( $story_id ) );

	if ( isset( $GLOBALS['fictop_story_card_index_cache'][ $story_id ] ) && is_array( $GLOBALS['fictop_story_card_index_cache'][ $story_id ] ) ) {
		return wp_parse_args( $GLOBALS['fictop_story_card_index_cache'][ $story_id ], $defaults );
	}

	return $defaults;
}

/**
 * Parse CSV values from search-index fields.
 *
 * @since 1.5.3
 * @param string $csv CSV string.
 * @return string[]
 */
function fictop_story_card_parse_csv_values( $csv ) {
	if ( ! is_string( $csv ) || '' === trim( $csv ) ) {
		return array();
	}

	$values = array_map( 'trim', explode( ',', $csv ) );
	$values = array_values(
		array_filter(
			$values,
			static function ( $value ) {
				return '' !== $value;
			}
		)
	);

	return array_values( array_unique( $values ) );
}

/**
 * Format a slug-like value for human display.
 *
 * @since 1.5.3
 * @param string $value Raw slug or label value.
 * @return string
 */
function fictop_story_card_format_slug_label( $value ) {
	$value = trim( sanitize_text_field( (string) $value ) );
	if ( '' === $value ) {
		return '';
	}

	$label = str_replace( array( '-', '_' ), ' ', $value );
	$label = preg_replace( '/\s+/', ' ', $label );
	$label = trim( (string) $label );

	return ucwords( $label );
}

/**
 * Format language slug labels for display.
 *
 * @since 1.5.3
 * @param string $language_slug Language slug (e.g. en, pt-br).
 * @return string
 */
function fictop_story_card_format_language_label( $language_slug ) {
	$language_slug = sanitize_title( (string) $language_slug );
	if ( '' === $language_slug ) {
		return '';
	}

	static $language_label_cache = array();
	if ( isset( $language_label_cache[ $language_slug ] ) ) {
		return $language_label_cache[ $language_slug ];
	}

	if ( class_exists( 'Fictop_Languages' ) && Fictop_Languages::is_enabled() ) {
		$language = Fictop_Languages::get_by_slug( $language_slug );
		$name     = is_array( $language ) ? trim( (string) ( $language['name'] ?? '' ) ) : '';
		if ( '' !== $name ) {
			$language_label_cache[ $language_slug ] = $name;
			return $name;
		}
	}

	$known = array(
		'en'     => __( 'English', 'fictopolis' ),
		'pt'     => __( 'Portuguese', 'fictopolis' ),
		'pt-br'  => __( 'Portuguese (Brazil)', 'fictopolis' ),
		'es-es'  => __( 'Spanish (Spain)', 'fictopolis' ),
		'es-419' => __( 'Spanish (Latin America)', 'fictopolis' ),
	);

	if ( isset( $known[ $language_slug ] ) ) {
		$language_label_cache[ $language_slug ] = $known[ $language_slug ];
		return $known[ $language_slug ];
	}

	$language_label_cache[ $language_slug ] = fictop_story_card_format_slug_label( $language_slug );
	return $language_label_cache[ $language_slug ];
}

/**
 * Format a date stored in search-index datetime columns.
 *
 * @since 1.5.3
 * @param string $mysql_datetime MySQL DATETIME value.
 * @return string
 */
function fictop_story_card_format_index_date( $mysql_datetime ) {
	$mysql_datetime = trim( sanitize_text_field( (string) $mysql_datetime ) );
	if ( '' === $mysql_datetime ) {
		return '';
	}

	$date_format = get_option( 'date_format' );
	if ( '' === $date_format ) {
		$date_format = 'F j, Y';
	}

	return (string) mysql2date( $date_format, $mysql_datetime );
}

/**
 * Build a story URL from an indexed slug without post lookup.
 *
 * @since 1.5.3
 * @param string $story_slug Story slug from search index.
 * @param int    $story_id Optional story ID fallback.
 * @return string
 */
function fictop_story_card_build_story_url( $story_slug, $story_id = 0 ) {
	$story_slug = sanitize_title( (string) $story_slug );
	$story_id   = absint( $story_id );

	if ( '' !== $story_slug && class_exists( 'Fictop_URL_Manager' ) ) {
		$url_manager = Fictop_URL_Manager::get_instance();
		return $url_manager->build_url(
			array(
				$url_manager->get_base_slug(),
				$url_manager->get_story_path(),
				$story_slug,
			)
		);
	}

	if ( $story_id && function_exists( 'fictop_get_story_url' ) ) {
		return fictop_get_story_url( $story_id );
	}

	return '';
}

/**
 * Get translation siblings for story cards from preloaded search-index cache.
 *
 * @since 1.5.3
 * @param int $story_id Story ID.
 * @param int $translation_group_id Translation group ID.
 * @return array<int,array{story_id:int,language_slug:string,story_slug:string,view_count:int,language_name:string}>
 */
function fictop_get_story_card_translation_siblings( $story_id, $translation_group_id ) {
	$story_id             = absint( $story_id );
	$translation_group_id = absint( $translation_group_id );
	if ( ! $story_id || ! $translation_group_id ) {
		return array();
	}

	fictop_preload_story_card_index_data( array( $story_id ) );

	$group_rows      = $GLOBALS['fictop_story_card_translation_cache'][ $translation_group_id ] ?? array();
	$cache_was_empty = empty( $group_rows );

	// Check if cache only has the current story (no siblings).
	$cache_has_only_self = false;
	if ( ! $cache_was_empty && count( $group_rows ) === 1 ) {
		$first_row_id = absint( $group_rows[0]['story_id'] ?? 0 );
		if ( $first_row_id === $story_id ) {
			$cache_has_only_self = true;
		}
	}

	// Fallback: if cache is empty or only has current story, query directly.
	if ( $cache_was_empty || $cache_has_only_self ) {
		$group_rows = fictop_get_translation_siblings_fallback( $translation_group_id );
	}

	if ( empty( $group_rows ) || ! is_array( $group_rows ) ) {
		return array();
	}

	$siblings = array();
	foreach ( $group_rows as $row ) {
		$sibling_id = absint( $row['story_id'] ?? 0 );
		if ( ! $sibling_id || $sibling_id === $story_id ) {
			continue;
		}

		$siblings[] = array(
			'story_id'      => $sibling_id,
			'language_slug' => sanitize_title( (string) ( $row['language_slug'] ?? '' ) ),
			'story_slug'    => sanitize_title( (string) ( $row['story_slug'] ?? '' ) ),
			'view_count'    => absint( $row['view_count'] ?? 0 ),
			'language_name' => sanitize_text_field( (string) ( $row['language_name'] ?? '' ) ),
		);
	}

	return $siblings;
}

/**
 * Fallback query to get translation siblings directly from the translations table.
 *
 * Used when the search index cache doesn't have translation data.
 *
 * @since 1.5.4
 * @param int $translation_group_id Translation group ID.
 * @return array<int,array{story_id:int,language_slug:string,story_slug:string,view_count:int,language_name:string}>
 */
function fictop_get_translation_siblings_fallback( $translation_group_id ) {
	$translation_group_id = absint( $translation_group_id );
	if ( ! $translation_group_id ) {
		return array();
	}

	// Use Fictop_Translations class if available and enabled.
	if ( ! class_exists( 'Fictop_Translations' ) || ! Fictop_Translations::is_enabled() ) {
		return array();
	}

	$story_ids = Fictop_Translations::get_group_stories( $translation_group_id );
	if ( empty( $story_ids ) ) {
		return array();
	}

	$siblings = array();
	foreach ( $story_ids as $sibling_id ) {
		$sibling_id = absint( $sibling_id );
		$post       = get_post( $sibling_id );
		if ( ! $post || 'publish' !== $post->post_status || 'fanfiction' !== $post->post_type ) {
			continue;
		}

		// Get language term.
		$language_terms = get_the_terms( $sibling_id, 'fictop_language' );
		$language_slug  = '';
		$language_name  = '';
		if ( ! empty( $language_terms ) && ! is_wp_error( $language_terms ) ) {
			$language_term = reset( $language_terms );
			$language_slug = $language_term->slug;
			$language_name = $language_term->name;
		}

		// Get view count from interactions table if available.
		$view_count = 0;
		if ( class_exists( 'Fictop_Interactions' ) ) {
			$view_count = Fictop_Interactions::get_story_views( $sibling_id );
		}

		$siblings[] = array(
			'story_id'      => $sibling_id,
			'language_slug' => $language_slug,
			'story_slug'    => $post->post_name,
			'view_count'    => $view_count,
			'language_name' => $language_name,
		);
	}

	// Sort by view count descending.
	usort(
		$siblings,
		function ( $a, $b ) {
			return $b['view_count'] - $a['view_count'];
		}
	);

	return $siblings;
}

/**
 * Build a clean stories URL for a single clicked card filter.
 *
 * Does not preserve existing search/filter state.
 *
 * @since 1.5.3
 * @param string $facet Filter facet (genre|warning|fandom|language|custom|search).
 * @param string $value Filter value (slug for taxonomy facets, free text for search).
 * @param string $custom_taxonomy_slug Custom taxonomy slug (required when $facet is custom).
 * @return string
 */
function fictop_story_card_build_clean_filter_url( $facet, $value, $custom_taxonomy_slug = '' ) {
	$facet       = sanitize_key( (string) $facet );
	$value       = (string) $value;
	$value_slug  = '';
	$search_text = '';
	if ( 'search' === $facet ) {
		$search_text = trim( sanitize_text_field( $value ) );
	} else {
		$value_slug = sanitize_title( $value );
	}
	$custom_taxonomy_slug = sanitize_title( (string) $custom_taxonomy_slug );
	$base_url             = function_exists( 'fictop_get_search_url' ) ? fictop_get_search_url() : '';
	if ( '' === $base_url && function_exists( 'fictop_get_story_archive_url' ) ) {
		$base_url = fictop_get_story_archive_url();
	}
	if ( '' === $base_url ) {
		$base_url = home_url( '/' );
	}

	if ( 'search' === $facet && '' === $search_text ) {
		return $base_url;
	}
	if ( 'search' !== $facet && '' === $value_slug ) {
		return $base_url;
	}

	$params = array(
		'search'            => '',
		'genres'            => array(),
		'statuses'          => array(),
		'fandoms'           => array(),
		'languages'         => array(),
		'exclude_warnings'  => array(),
		'include_warnings'  => array(),
		'age'               => array(),
		'sort'              => '',
		'match_all_filters' => '0',
		'custom'            => array(),
	);

	if ( 'genre' === $facet ) {
		$params['genres'] = array( $value_slug );
	} elseif ( 'warning' === $facet ) {
		$params['include_warnings'] = array( $value_slug );
	} elseif ( 'fandom' === $facet ) {
		$params['fandoms'] = array( $value_slug );
	} elseif ( 'language' === $facet ) {
		$params['languages'] = array( $value_slug );
	} elseif ( 'custom' === $facet && '' !== $custom_taxonomy_slug ) {
		$params['custom'][ $custom_taxonomy_slug ] = array( $value_slug );
	} elseif ( 'search' === $facet ) {
		$params['search'] = $search_text;
	} else {
		return $base_url;
	}

	if ( function_exists( 'fictop_build_stories_url' ) ) {
		return fictop_build_stories_url( $base_url, $params, array( 'paged' => null ) );
	}

	if ( 'search' === $facet ) {
		return add_query_arg( 'q', $search_text, $base_url );
	}

	return $base_url;
}

/**
 * Build the links of a list of terms.
 *
 * @since 1.0.27
 * @param array $items      Items with a label and a URL.
 * @param bool  $with_links False to show the labels only.
 * @return string HTML.
 */
function fictop_story_card_build_links( $items, $with_links = true ) {
	$links = array();
	foreach ( $items as $item ) {
		$links[] = $with_links && ! empty( $item['url'] )
			? '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['label'] ) . '</a>'
			: esc_html( $item['label'] );
	}

	return implode( ', ', $links );
}

/**
 * Get the cover of a story: its image, or an automatic cover with the title.
 *
 * @since 1.0.28
 * @param int    $story_id Story ID.
 * @param string $sizes    Value of the sizes attribute of the image.
 * @param bool   $lazy     Whether the image loads only when it comes near the screen.
 * @return string HTML output.
 */
function fictop_get_story_cover_html( $story_id, $sizes, $lazy = true ) {
	$card_index_data = fictop_get_story_card_index_data( $story_id );
	$story_title     = trim( (string) $card_index_data['story_title'] );
	if ( '' === $story_title ) {
		$story_title = get_the_title( $story_id );
	}

	$featured_image_size         = 'fictop_story_card_220';
	$thumb_id                    = 0;
	$featured_meta_attachment_id = 0;
	$featured_image_id           = absint( $card_index_data['featured_image_id'] );
	$featured_image_url          = $featured_image_id ? (string) wp_get_attachment_image_url( $featured_image_id, $featured_image_size ) : '';
	$featured_image_alt          = $featured_image_id ? (string) get_post_meta( $featured_image_id, '_wp_attachment_image_alt', true ) : '';
	if ( '' === $featured_image_url && $featured_image_id ) {
		$featured_image_url = (string) wp_get_attachment_image_url( $featured_image_id, 'medium' );
	}
	if ( '' === $featured_image_url ) {
		$thumb_id = get_post_thumbnail_id( $story_id );
		if ( $thumb_id ) {
			$featured_image_url = (string) wp_get_attachment_image_url( $thumb_id, $featured_image_size );
			if ( '' === $featured_image_url ) {
				$featured_image_url = (string) wp_get_attachment_image_url( $thumb_id, 'medium' );
			}
			$featured_image_alt = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
		}
	}
	if ( '' === $featured_image_url ) {
		$featured_image_meta_url = trim( (string) get_post_meta( $story_id, '_fictop_featured_image', true ) );
		if ( '' !== $featured_image_meta_url ) {
			$featured_meta_attachment_id = attachment_url_to_postid( $featured_image_meta_url );
			if ( $featured_meta_attachment_id ) {
				$featured_image_url = (string) wp_get_attachment_image_url( $featured_meta_attachment_id, $featured_image_size );
				if ( '' === $featured_image_url ) {
					$featured_image_url = (string) wp_get_attachment_image_url( $featured_meta_attachment_id, 'medium' );
				}
				if ( '' === $featured_image_alt ) {
					$featured_image_alt = (string) get_post_meta( $featured_meta_attachment_id, '_wp_attachment_image_alt', true );
				}
			}
			if ( '' === $featured_image_url ) {
				$featured_image_url = $featured_image_meta_url;
			}
		}
	}
	if ( '' === $featured_image_alt ) {
		$featured_image_alt = $story_title;
	}
	if ( '' === $featured_image_url ) {
		return Fictop_Auto_Cover::get_html( $story_id, $story_title );
	}

	$featured_image_srcset = '';
	foreach ( array( $featured_image_id, $thumb_id, $featured_meta_attachment_id ) as $attachment_id ) {
		if ( $attachment_id ) {
			$featured_image_srcset = (string) wp_get_attachment_image_srcset( $attachment_id, 'large' );
			break;
		}
	}

	return sprintf(
		'<img src="%1$s"%2$s alt="%3$s"%4$s />',
		esc_url( $featured_image_url ),
		$featured_image_srcset ? ' srcset="' . esc_attr( $featured_image_srcset ) . '" sizes="' . esc_attr( $sizes ) . '"' : '',
		esc_attr( $featured_image_alt ),
		$lazy ? ' loading="lazy"' : ''
	);
}

/**
 * Get the cover of a series or collection: its own, or the picture of its first story, or
 * a plain one with its title.
 *
 * @since 1.0.108
 * @param int    $list_id   Series or collection ID.
 * @param int[]  $story_ids Its visible stories, in order.
 * @param string $sizes     Value of the sizes attribute of the image.
 * @return string HTML output.
 */
function fictop_get_list_cover_html( $list_id, $story_ids, $sizes ) {
	$image_url = (string) get_post_meta( $list_id, Fictop_Series::COVER_META, true );
	if ( '' !== $image_url ) {
		return sprintf( '<img src="%s" alt="" loading="lazy" />', esc_url( $image_url ) );
	}

	$drawing = Fictop_Cover_Maker::get_html( $list_id );
	if ( '' !== $drawing ) {
		return $drawing;
	}

	$title = get_post_field( 'post_title', $list_id, 'raw' );
	if ( $story_ids ) {
		$story_cover = fictop_get_story_cover_html( $story_ids[0], $sizes );
		if ( 0 === strpos( $story_cover, '<img' ) ) {
			return $story_cover;
		}

		// The drawing of that story, with the title of the list.
		$design = Fictop_Cover_Maker::get_design( $story_ids[0] );
		if ( $design ) {
			return Fictop_Auto_Cover::draw_design( $design, $title );
		}
	}

	return Fictop_Auto_Cover::draw_plain( $list_id, $title );
}

/**
 * Render a story card (archive style) for a given story.
 *
 * @since 1.2.0
 * @param int $story_id Story ID.
 * @return string HTML output.
 */
function fictop_get_story_card_html( $story_id ) {
	$story = get_post( $story_id );
	if ( ! $story || 'fictopolis_story' !== $story->post_type || ! fictop_current_user_can_view_post( $story_id ) ) {
		return '';
	}

	// Story-card metadata comes from search-index preload for table-driven cards.
	$card_index_data = fictop_get_story_card_index_data( $story_id );
	$story_title     = trim( (string) $card_index_data['story_title'] );
	if ( '' === $story_title ) {
		$story_title = get_the_title( $story_id );
	}
	$story_url = fictop_story_card_build_story_url( $card_index_data['story_slug'], $story_id );
	if ( '' === $story_url ) {
		$story_url = get_permalink( $story_id );
	}

	$author_id = absint( $card_index_data['author_id'] );
	if ( ! $author_id ) {
		$author_id = (int) $story->post_author;
	}
	$author_name = trim( (string) $card_index_data['author_display_name'] );
	if ( '' === $author_name ) {
		$author_name = get_the_author_meta( 'display_name', $author_id );
	}
	$published_raw = trim( (string) $card_index_data['published_date'] );
	$updated_raw   = trim( (string) $card_index_data['updated_date'] );

	$story_date = fictop_story_card_format_index_date( $published_raw );
	if ( '' === $story_date ) {
		$story_date = get_the_date( '', $story );
	}
	$updated_date = fictop_story_card_format_index_date( $updated_raw );
	$dates        = array();
	if ( '' !== $story_date ) {
		$dates[] = array( 'calendar-alt', __( 'Posted', 'fictopolis' ), $story_date );
	}
	if ( '' !== $updated_date && fictop_is_updated_on_a_later_day( $published_raw ? $published_raw : $story->post_date, $updated_raw ) ) {
		$dates[] = array( 'update', __( 'Updated', 'fictopolis' ), $updated_date );
	}
	$story_excerpt = trim( (string) $card_index_data['story_summary'] );
	if ( '' === $story_excerpt ) {
		$story_excerpt = has_excerpt( $story_id ) ? get_the_excerpt( $story ) : wp_trim_words( $story->post_content, 30 );
	}

	$status      = trim( (string) $card_index_data['status_name'] );
	$status_term = '' !== $status ? get_term_by( 'name', $status, 'fictopolis_status' ) : false;
	// The color comes from the slug, because the name can be in any language.
	$status_slug      = $status_term ? $status_term->slug : $status;
	$word_count       = absint( $card_index_data['word_count'] );
	$chapters         = absint( $card_index_data['chapter_count'] );
	$story_views      = absint( $card_index_data['view_count'] );
	$story_likes      = absint( $card_index_data['likes_total'] );
	$story_follows    = absint( $card_index_data['follow_count'] );
	$story_rating_avg = isset( $card_index_data['rating_avg_total'] ) && is_numeric( $card_index_data['rating_avg_total'] ) ? (float) $card_index_data['rating_avg_total'] : 0;
	$word_count_help  = sprintf(
		/* translators: %s: word count */
		__( 'Word count: %s', 'fictopolis' ),
		Fictop_Shortcodes::format_number( $word_count )
	);
	$views_help = sprintf(
		/* translators: %s: view count */
		__( 'Views: %s', 'fictopolis' ),
		Fictop_Shortcodes::format_number( $story_views )
	);
	$likes_help = sprintf(
		/* translators: %s: like count */
		__( 'Likes: %s', 'fictopolis' ),
		Fictop_Shortcodes::format_number( $story_likes )
	);
	$follows_help = sprintf(
		/* translators: %s: follow count */
		__( 'Follows: %s', 'fictopolis' ),
		Fictop_Shortcodes::format_number( $story_follows )
	);
	$rating_help = sprintf(
		/* translators: %s: average rating */
		__( 'Rating: %s', 'fictopolis' ),
		number_format_i18n( $story_rating_avg, 1 )
	);
	$language_slug  = sanitize_title( (string) $card_index_data['language_slug'] );
	$language_label = trim( (string) $card_index_data['language_name'] );
	if ( '' === $language_label ) {
		$language_label = fictop_story_card_format_language_label( $language_slug );
	}
	// Check if Languages feature is enabled.
	$languages_enabled = class_exists( 'Fictop_Languages' ) && Fictop_Languages::is_enabled();

	// Only process translation data if Languages are enabled.
	if ( $languages_enabled ) {
		$translation_group_id = absint( $card_index_data['translation_group_id'] );
		$translation_count    = absint( $card_index_data['translation_count'] );

		// Fallback: if search index doesn't have translation data, try fetching directly.
		if ( 0 === $translation_group_id && class_exists( 'Fictop_Translations' ) && Fictop_Translations::is_enabled() ) {
			$translation_group_id = absint( Fictop_Translations::get_group_id( $story_id ) );
			if ( $translation_group_id > 0 ) {
				$translation_count = count( Fictop_Translations::get_translation_siblings( $story_id ) );
			}
		}
	} else {
		$translation_group_id = 0;
		$translation_count    = 0;
	}
	$genre_items = array();
	foreach ( fictop_story_card_parse_csv_values( $card_index_data['genre_names'] ) as $genre_name ) {
		$genre_label = trim( sanitize_text_field( (string) $genre_name ) );
		$genre_slug  = sanitize_title( (string) $genre_name );
		if ( '' === $genre_label || '' === $genre_slug ) {
			continue;
		}
		$genre_items[] = array(
			'slug'  => $genre_slug,
			'label' => $genre_label,
			'url'   => fictop_story_card_build_clean_filter_url( 'genre', $genre_slug ),
		);
	}

	$warning_items      = array();
	$warning_name_parts = fictop_story_card_parse_csv_values( $card_index_data['warning_names'] );
	foreach ( fictop_story_card_parse_csv_values( $card_index_data['warning_slugs'] ) as $widx => $warning_slug ) {
		$warning_slug = sanitize_title( (string) $warning_slug );
		if ( '' === $warning_slug ) {
			continue;
		}
		$warning_label   = ( isset( $warning_name_parts[ $widx ] ) && '' !== trim( $warning_name_parts[ $widx ] ) )
			? trim( $warning_name_parts[ $widx ] )
			: fictop_story_card_format_slug_label( $warning_slug );
		$warning_items[] = array(
			'slug'  => $warning_slug,
			'label' => $warning_label,
			'url'   => fictop_story_card_build_clean_filter_url( 'warning', $warning_slug ),
		);
	}

	$fandom_items      = array();
	$fandom_name_parts = fictop_story_card_parse_csv_values( $card_index_data['fandom_names'] );
	foreach ( fictop_story_card_parse_csv_values( $card_index_data['fandom_slugs'] ) as $fidx => $fandom_slug ) {
		$fandom_slug = sanitize_title( (string) $fandom_slug );
		if ( '' === $fandom_slug ) {
			continue;
		}
		$fandom_label   = ( isset( $fandom_name_parts[ $fidx ] ) && '' !== trim( $fandom_name_parts[ $fidx ] ) )
			? trim( $fandom_name_parts[ $fidx ] )
			: fictop_story_card_format_slug_label( $fandom_slug );
		$fandom_items[] = array(
			'slug'  => $fandom_slug,
			'label' => $fandom_label,
			'url'   => fictop_story_card_build_clean_filter_url( 'fandom', $fandom_slug ),
		);
	}

	$custom_taxonomy_rows_raw = json_decode( (string) ( $card_index_data['custom_taxonomies_json'] ?? '' ), true );
	$custom_taxonomy_rows     = array();
	if ( is_array( $custom_taxonomy_rows_raw ) ) {
		foreach ( $custom_taxonomy_rows_raw as $custom_row ) {
			$taxonomy_slug  = sanitize_title( (string) ( $custom_row['slug'] ?? '' ) );
			$taxonomy_label = trim( sanitize_text_field( (string) ( $custom_row['label'] ?? '' ) ) );
			$is_searchable  = ! empty( $custom_row['is_searchable'] );
			$terms          = array();

			foreach ( (array) ( $custom_row['terms'] ?? array() ) as $term_row ) {
				$term_slug  = sanitize_title( (string) ( $term_row['slug'] ?? '' ) );
				$term_label = trim( sanitize_text_field( (string) ( $term_row['label'] ?? '' ) ) );
				if ( '' === $term_slug || '' === $term_label ) {
					continue;
				}

				$term_url = '';
				if ( $is_searchable && '' !== $taxonomy_slug ) {
					$term_url = fictop_story_card_build_clean_filter_url( 'custom', $term_slug, $taxonomy_slug );
				}

				$terms[] = array(
					'slug'  => $term_slug,
					'label' => $term_label,
					'url'   => $term_url,
				);
			}

			if ( '' === $taxonomy_slug || '' === $taxonomy_label || empty( $terms ) ) {
				continue;
			}

			$custom_taxonomy_rows[] = array(
				'slug'          => $taxonomy_slug,
				'label'         => $taxonomy_label,
				'is_searchable' => $is_searchable,
				'terms'         => $terms,
			);
		}
	}
	$visible_tag_items = array();
	$tags_enabled      = ! class_exists( 'Fictop_Settings' ) || Fictop_Settings::get_setting( 'enable_tags', true );
	if ( $tags_enabled ) {
		$visible_tags = fictop_story_card_parse_csv_values( (string) $card_index_data['visible_tags'] );
		if ( empty( $visible_tags ) && function_exists( 'fictop_get_visible_tags' ) ) {
			$visible_tags = array_map( 'strval', (array) fictop_get_visible_tags( $story_id ) );
		}

		foreach ( $visible_tags as $visible_tag ) {
			$visible_tag = trim( sanitize_text_field( (string) $visible_tag ) );
			if ( '' !== $visible_tag ) {
				$visible_tag_items[] = $visible_tag;
			}
		}
		$visible_tag_items = array_values( array_unique( $visible_tag_items ) );
	}

	$age_badge   = '';
	$highest_age = sanitize_title( (string) $card_index_data['age_rating'] );
	if ( '' !== $highest_age ) {
		$highest_age_label = fictop_get_age_display_label( $highest_age, true );
		if ( '' !== $highest_age_label ) {
			$highest_age_class    = fictop_get_age_badge_class( $highest_age );
			$highest_age_modifier = function_exists( 'fictop_get_badge_age_modifier_class' ) ? fictop_get_badge_age_modifier_class( $highest_age_class ) : 'is-age-18-plus';
			$age_badge            = sprintf(
				'<span class="fictop-badge fictop-badge--age %1$s" aria-label="%2$s">%3$s</span>',
				esc_attr( $highest_age_modifier ),
				/* translators: %s: age rating */
				esc_attr( sprintf( __( 'Age rating: %s', 'fictopolis' ), $highest_age_label ) ),
				esc_html( $highest_age_label )
			);
		}
	}

	$coauthor_ids_str    = (string) $card_index_data['coauthor_ids'];
	$coauthor_names      = (string) $card_index_data['coauthor_names'];
	$coauthor_logins     = (string) $card_index_data['coauthor_logins'];
	$coauthor_links_html = '';
	$members_base_url    = trim( (string) fictop_get_page_url( 'members' ) );
	$members_base_url    = '' !== $members_base_url ? trailingslashit( $members_base_url ) : '';

	if ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() && '' !== $coauthor_ids_str && '' !== $coauthor_names ) {
		$coauthor_ids         = array_values( array_filter( array_map( 'absint', explode( ',', $coauthor_ids_str ) ) ) );
		$coauthor_name_parts  = array_values( array_filter( array_map( 'trim', explode( ',', $coauthor_names ) ) ) );
		$coauthor_login_parts = array_values( array_map( 'trim', explode( ',', $coauthor_logins ) ) );
		$coauthor_links       = array();
		$max                  = min( count( $coauthor_ids ), count( $coauthor_name_parts ) );

		for ( $i = 0; $i < $max; $i++ ) {
			$coauthor_login   = isset( $coauthor_login_parts[ $i ] ) ? sanitize_user( $coauthor_login_parts[ $i ], true ) : '';
			$coauthor_url     = ( '' !== $coauthor_login && '' !== $members_base_url )
				? $members_base_url . rawurlencode( $coauthor_login ) . '/'
				: fictop_get_user_profile_url( $coauthor_ids[ $i ] );
			$coauthor_links[] = '<a href="' . esc_url( $coauthor_url ) . '">' . esc_html( $coauthor_name_parts[ $i ] ) . '</a>';
		}

		if ( ! empty( $coauthor_links ) ) {
			$coauthor_links_html = ', ' . implode( ', ', $coauthor_links );
		}
	}

	$translation_siblings = fictop_get_story_card_translation_siblings( $story_id, $translation_group_id );

	$translation_links          = array();
	$seen_translation_languages = array();
	foreach ( $translation_siblings as $sibling ) {
		$sibling_language_slug = sanitize_title( (string) ( $sibling['language_slug'] ?? '' ) );
		$sibling_story_id      = absint( $sibling['story_id'] ?? 0 );
		$sibling_url           = fictop_story_card_build_story_url( (string) ( $sibling['story_slug'] ?? '' ), $sibling_story_id );

		// Fallback to permalink if URL builder fails.
		if ( '' === $sibling_url && $sibling_story_id > 0 ) {
			$sibling_url = get_permalink( $sibling_story_id );
		}

		// Skip if no URL (shouldn't happen with fallback).
		if ( '' === $sibling_url ) {
			continue;
		}

		// If language slug is missing, try to fetch it directly.
		if ( '' === $sibling_language_slug && $sibling_story_id > 0 ) {
			$lang_terms = get_the_terms( $sibling_story_id, 'fictop_language' );
			if ( ! empty( $lang_terms ) && ! is_wp_error( $lang_terms ) ) {
				$lang_term                = reset( $lang_terms );
				$sibling_language_slug    = $lang_term->slug;
				$sibling['language_name'] = $lang_term->name;
			}
		}

		// Skip if still no language.
		if ( '' === $sibling_language_slug ) {
			continue;
		}

		if ( isset( $seen_translation_languages[ $sibling_language_slug ] ) ) {
			continue;
		}
		$seen_translation_languages[ $sibling_language_slug ] = true;
		$sibling_lang_name                                    = trim( (string) ( $sibling['language_name'] ?? '' ) );
		$translation_links[]                                  = array(
			'label' => '' !== $sibling_lang_name ? $sibling_lang_name : fictop_story_card_format_language_label( $sibling_language_slug ),
			'url'   => $sibling_url,
		);
	}

	$author_login       = sanitize_user( (string) $card_index_data['author_login'], true );
	$author_profile_url = ( '' !== $author_login && '' !== $members_base_url )
		? $members_base_url . rawurlencode( $author_login ) . '/'
		: fictop_get_user_profile_url( $author_id );

	$lists_use_rows = Fictop_Layouts::lists_use( 'rows' );
	$shows_likes    = Fictop_Display::shows( 'list', 'likes' ) && Fictop_Settings::get_setting( 'enable_likes', true );

	$states = Fictop_Featured_Stories::is_featured( $story_id ) ? fictop_get_state_html( 'featured', $story_id, true ) : '';
	if ( Fictop_Follows::visitor_follows_story( $story_id ) ) {
		$states .= fictop_get_state_html( 'following', $story_id, true );
	}

	// The card and the window of its details both start with these
	ob_start();
	?>
	<?php if ( Fictop_Display::shows( 'list', 'cover' ) ) : ?>
		<a class="search-story-card-cover" href="<?php echo esc_url( $story_url ); ?>" tabindex="-1" aria-hidden="true">
			<?php echo fictop_get_story_cover_html( $story_id, '(max-width: 600px) 45vw, 220px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
		</a>
	<?php endif; ?>
	<?php
	$cover_html = ob_get_clean();

	ob_start();
	?>
	<?php if ( $story_rating_avg > 0 ) : ?>
		<span class="search-story-card-rating" title="<?php echo esc_attr( $rating_help ); ?>">
			<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
			<span aria-label="<?php echo esc_attr( $rating_help ); ?>"><?php echo esc_html( number_format_i18n( $story_rating_avg, 1 ) ); ?></span>
		</span>
	<?php endif; ?>
	<?php
	$rating_html = ob_get_clean();

	$numbers = array(
		'likes'     => array( 'thumbs-up', $story_likes, $likes_help, $shows_likes ),
		'views'     => array( 'visibility', $story_views, $views_help, true ),
		'followers' => array( 'bell', $story_follows, $follows_help, true ),
	);

	ob_start();
	?>
	<?php foreach ( $numbers as $number_key => list( $icon, $number, $help, $is_enabled ) ) : ?>
		<?php if ( $is_enabled && Fictop_Display::shows( 'list', $number_key ) ) : ?>
			<span title="<?php echo esc_attr( $help ); ?>"><span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span><span class="screen-reader-text"><?php echo esc_html( $help ); ?></span><span aria-hidden="true"><?php echo esc_html( Fictop_Shortcodes::format_engagement_number( $number ) ); ?></span></span>
		<?php endif; ?>
	<?php endforeach; ?>
	<?php
	$numbers_html = ob_get_clean();

	// What the card leaves out shows in the window of the details.
	$head_items = array_keys( Fictop_Display::get_pages()['card']['items'] );
	$heads      = array();
	foreach ( array( 'details', 'card' ) as $place ) {
		$shows = array();
		foreach ( $head_items as $item ) {
			$shows[ $item ] = Fictop_Display::shows( 'list', $item ) && ( 'details' === $place || Fictop_Display::shows( 'card', $item ) );
		}

		ob_start();
		?>
		<?php if ( ! empty( $fandom_items ) && $shows['fandoms'] ) : ?>
			<p class="search-story-card-fandoms">
				<span class="search-story-card-fandoms-label"><?php echo esc_html( 1 === count( $fandom_items ) ? __( 'Fandom', 'fictopolis' ) : __( 'Fandoms', 'fictopolis' ) ); ?>:</span>
				<?php foreach ( $fandom_items as $index => $fandom_item ) : ?>
					<?php echo $index > 0 ? ', ' : ''; ?><a href="<?php echo esc_url( $fandom_item['url'] ); ?>"><?php echo esc_html( $fandom_item['label'] ); ?></a><?php endforeach; ?>
			</p>
		<?php endif; ?>

		<h2 class="fictop-story-card-title search-story-card-title">
			<a href="<?php echo esc_url( $story_url ); ?>"><?php echo esc_html( $story_title ); ?></a>
		</h2>

		<p class="search-story-card-byline">
			<?php echo fictop_get_author_avatar_or_icon( $author_id, 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
			<a href="<?php echo esc_url( $author_profile_url ); ?>"><?php echo esc_html( $author_name ); ?></a><?php echo $coauthor_links_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
			<?php if ( ! empty( $fandom_items ) && $lists_use_rows && $shows['fandoms'] ) : ?>
				<span class="search-story-card-byline-fandoms"><?php echo fictop_story_card_build_links( $fandom_items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></span>
			<?php endif; ?>
		</p>

		<?php if ( $shows['chapters'] || $shows['words'] ) : ?>
			<p class="search-story-card-size">
				<?php if ( $shows['chapters'] ) : ?>
					<span class="search-story-card-chapters"><?php echo esc_html( number_format_i18n( $chapters ) . ' ' . _n( 'chapter', 'chapters', $chapters, 'fictopolis' ) ); ?></span>
				<?php endif; ?>
				<?php if ( $shows['words'] ) : ?>
					<span class="search-story-card-words" title="<?php echo esc_attr( $word_count_help ); ?>"><?php printf( /* translators: %s: number of words */ esc_html__( '%s words', 'fictopolis' ), esc_html( Fictop_Shortcodes::format_engagement_number( $word_count ) ) ); ?></span>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<?php if ( '' !== $states ) : ?>
			<p class="search-story-card-states"><?php echo $states; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></p>
		<?php endif; ?>

		<div class="search-story-card-facts">
			<?php if ( '' !== $status && $shows['status'] ) : ?>
				<span class="fictop-status status-<?php echo esc_attr( sanitize_title( $status_slug ) ); ?>"><?php echo esc_html( $status ); ?></span>
			<?php endif; ?>
			<?php echo $shows['age'] ? wp_kses_post( $age_badge ) : ''; ?>
			<?php echo 'card' === $place && $shows['rating'] ? $rating_html : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
		</div>
		<?php if ( 'details' === $place ) : ?>
			<p class="search-story-card-numbers"><?php echo ( $shows['rating'] ? $rating_html : '' ) . $numbers_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></p>
		<?php endif; ?>
		<?php
		$heads[ $place ] = ob_get_clean();
	}

	ob_start();
	?>
	<?php if ( ! empty( $dates ) && Fictop_Display::shows( 'list', 'date' ) ) : ?>
		<p class="search-story-card-line search-story-card-date">
			<?php foreach ( $dates as list( $icon, $date_label, $date ) ) : ?>
				<span><span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span><?php echo esc_html( $date_label ); ?> <strong><?php echo esc_html( $date ); ?></strong></span>
			<?php endforeach; ?>
		</p>
	<?php endif; ?>
	<?php if ( '' !== $story_excerpt && Fictop_Display::shows( 'list', 'summary' ) ) : ?>
		<p class="fictop-story-card-excerpt search-story-card-intro"><?php echo esc_html( $story_excerpt ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $genre_items ) && Fictop_Display::shows( 'list', 'genres' ) ) : ?>
		<p class="search-story-card-labels search-story-card-genres">
			<span class="screen-reader-text"><?php esc_html_e( 'Genres', 'fictopolis' ); ?>:</span>
			<?php foreach ( $genre_items as $genre_item ) : ?>
				<a href="<?php echo esc_url( $genre_item['url'] ); ?>"><?php echo esc_html( $genre_item['label'] ); ?></a>
			<?php endforeach; ?>
		</p>
	<?php endif; ?>
	<?php if ( ! empty( $visible_tag_items ) && Fictop_Display::shows( 'list', 'tags' ) ) : ?>
		<p class="search-story-card-labels search-story-card-tags">
			<span class="screen-reader-text"><?php esc_html_e( 'Tags', 'fictopolis' ); ?>:</span>
			<?php foreach ( $visible_tag_items as $visible_tag_item ) : ?>
				<a href="<?php echo esc_url( fictop_story_card_build_clean_filter_url( 'search', $visible_tag_item ) ); ?>"><?php echo esc_html( $visible_tag_item ); ?></a>
			<?php endforeach; ?>
		</p>
	<?php endif; ?>
	<?php if ( ! empty( $warning_items ) && Fictop_Display::shows( 'list', 'warnings' ) ) : ?>
		<p class="search-story-card-line">
			<span class="dashicons dashicons-warning" aria-hidden="true"></span><?php esc_html_e( 'Warnings', 'fictopolis' ); ?>: <?php echo fictop_story_card_build_links( $warning_items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
		</p>
	<?php endif; ?>
	<?php if ( $languages_enabled && Fictop_Display::shows( 'list', 'language' ) ) : ?>
		<?php
		$language_item = array(
			'label' => '' !== $language_label ? $language_label : __( 'Unknown', 'fictopolis' ),
			'url'   => '' !== $language_slug ? fictop_story_card_build_clean_filter_url( 'language', $language_slug ) : '',
		);
		?>
		<p class="search-story-card-line" title="<?php esc_attr_e( 'Language', 'fictopolis' ); ?>">
			<span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Language', 'fictopolis' ); ?>: </span><?php echo fictop_story_card_build_links( array( $language_item ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
		</p>
	<?php endif; ?>
	<?php if ( ( ! empty( $translation_links ) || ( $translation_group_id && $translation_count > 0 ) ) && Fictop_Display::shows( 'list', 'translations' ) ) : ?>
		<p class="search-story-card-line">
			<span class="dashicons dashicons-translation" aria-hidden="true"></span><?php esc_html_e( 'Translations', 'fictopolis' ); ?>: <?php echo ! empty( $translation_links ) ? fictop_story_card_build_links( $translation_links ) : absint( $translation_count ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
		</p>
	<?php endif; ?>
	<dl class="fictop-facts">
		<?php foreach ( Fictop_Display::shows( 'list', 'custom' ) ? $custom_taxonomy_rows : array() as $custom_taxonomy_row ) : ?>
			<div>
				<dt><?php echo esc_html( $custom_taxonomy_row['label'] ); ?></dt>
				<dd><?php echo fictop_story_card_build_links( $custom_taxonomy_row['terms'], ! empty( $custom_taxonomy_row['is_searchable'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></dd>
			</div>
		<?php endforeach; ?>
	</dl>
	<?php
	$details = ob_get_clean();
	// The rating has another place in the window, so only the words are compared.
	$head_texts  = preg_replace( '/\s+/', '', array_map( 'wp_strip_all_tags', $heads ) );
	$has_details = '' !== trim( wp_strip_all_tags( $details ) ) || $head_texts['card'] !== $head_texts['details'];

	ob_start();
	?>
	<article id="story-<?php echo esc_attr( $story_id ); ?>" class="fictop-story-card search-story-card" data-language="<?php echo esc_attr( $language_slug ); ?>" data-translation-group="<?php echo esc_attr( $translation_group_id ); ?>" data-views="<?php echo esc_attr( $story_views ); ?>">
		<?php echo $cover_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
		<div class="search-story-card-body">
			<?php echo $heads['card']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
			<?php if ( '' !== $story_excerpt && $lists_use_rows && Fictop_Display::shows( 'list', 'summary' ) ) : ?>
				<p class="search-story-card-teaser"><?php echo esc_html( wp_trim_words( $story_excerpt, 40, '…' ) ); ?></p>
			<?php endif; ?>
			<?php if ( $has_details ) : ?>
				<button type="button" class="search-story-card-open" aria-haspopup="dialog"><?php esc_html_e( 'Details', 'fictopolis' ); ?><span class="screen-reader-text">: <?php echo esc_html( $story_title ); ?></span></button>
			<?php endif; ?>
		</div>
	</article>
	<?php if ( $has_details ) : ?>
		<dialog class="fictop-story-dialog" aria-label="<?php echo esc_attr( $story_title ); ?>">
			<div class="fictop-story-dialog-page">
				<button type="button" class="fictop-story-dialog-close" aria-label="<?php esc_attr_e( 'Close', 'fictopolis' ); ?>">&times;</button>
				<?php echo $cover_html . $heads['details'] . $details; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
				<p class="fictop-story-dialog-action"><a class="fictop-button" href="<?php echo esc_url( $story_url ); ?>"><?php esc_html_e( 'See the story', 'fictopolis' ); ?></a></p>
			</div>
		</dialog>
	<?php endif; ?>
	<?php
	return ob_get_clean();
}

/**
 * Get a row of covers with the title of each story, which scrolls sideways.
 *
 * @since 1.0.30
 * @param array<int,string> $stories Text under the title, by story ID. Empty for none.
 * @return string HTML output.
 */
function fictop_get_cover_row_html( $stories ) {
	$items = '';
	foreach ( $stories as $story_id => $text ) {
		$items .= sprintf(
			'<li><a href="%1$s"><span class="fictop-cover-row-cover">%2$s</span><span class="fictop-cover-row-title">%3$s</span></a>%4$s</li>',
			esc_url( get_permalink( $story_id ) ),
			fictop_get_story_cover_html( $story_id, '150px' ),
			esc_html( get_the_title( $story_id ) ),
			'' !== $text ? '<span class="fictop-cover-row-text">' . esc_html( $text ) . '</span>' : ''
		);
	}

	return '<ul class="fictop-cover-row">' . $items . '</ul>';
}
