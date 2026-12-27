<?php
/**
 * Widgets for the columns: what each one shows, and the ones that a new site starts with
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widgets {

	/**
	 * Option that tells that the columns already got their first widgets.
	 */
	const DEFAULTS_OPTION = 'fictop_default_widgets_added';

	/**
	 * Widgets, by ID, with the class of each one.
	 */
	const WIDGETS = array(
		'fictop_widget_reader_panel'     => 'Fictop_Widget_Reader_Panel',
		'fictop_widget_my_readings'      => 'Fictop_Widget_My_Readings',
		'fictop_widget_my_stories'       => 'Fictop_Widget_My_Stories',
		'fictop_widget_top_stories'      => 'Fictop_Widget_Top_Stories',
		'fictop_widget_recent_stories'   => 'Fictop_Widget_Recent_Stories',
		'fictop_widget_rated_stories'    => 'Fictop_Widget_Rated_Stories',
		'fictop_widget_featured_stories' => 'Fictop_Widget_Featured_Stories',
		'fictop_widget_same_author'      => 'Fictop_Widget_Same_Author',
		'fictop_widget_similar_stories'  => 'Fictop_Widget_Similar_Stories',
		'fictop_widget_chapters'         => 'Fictop_Widget_Chapters',
	);

	/**
	 * Load and register the widgets.
	 *
	 * @return void
	 */
	public static function register_widgets() {
		require_once FICTOP_INCLUDES_DIR . 'widgets/class-fictop-widget.php';
		foreach ( self::WIDGETS as $class ) {
			require_once FICTOP_INCLUDES_DIR . 'widgets/class-' . str_replace( '_', '-', strtolower( $class ) ) . '.php';
			register_widget( $class );
		}
	}

	/**
	 * Put the first widgets in the general column and in the story column, once and only if all the columns are empty.
	 *
	 * @since 1.0.83
	 * @return void
	 */
	public static function add_defaults() {
		if ( get_option( self::DEFAULTS_OPTION ) ) {
			return;
		}
		update_option( self::DEFAULTS_OPTION, 1, false );

		$areas = (array) get_option( 'sidebars_widgets', array() );
		if ( array_filter( array_intersect_key( $areas, array_flip( Fictop_Columns::AREAS ) ) ) ) {
			return;
		}

		$defaults = array(
			'general' => array( 'fictop_widget_reader_panel', 'fictop_widget_top_stories' ),
			'story'   => array( 'fictop_widget_chapters', 'fictop_widget_same_author', 'fictop_widget_similar_stories' ),
		);
		foreach ( $defaults as $area => $ids ) {
			foreach ( $ids as $id ) {
				$instances = get_option( 'widget_' . $id, array() );
				$instances = is_array( $instances ) ? $instances : array();
				$number    = max( array_merge( array( 0 ), array_filter( array_keys( $instances ), 'is_int' ) ) ) + 1;
				$class     = self::WIDGETS[ $id ];

				$instances[ $number ]      = ( new $class() )->sanitize( array() );
				$instances['_multiwidget'] = 1;
				update_option( 'widget_' . $id, $instances );
				$areas[ Fictop_Columns::AREAS[ $area ] ][] = $id . '-' . $number;
			}
		}
		wp_set_sidebars_widgets( $areas );
	}

	/**
	 * Get a list of stories with their covers.
	 *
	 * @since 1.0.83
	 * @param array<int,string> $stories  Line of text below each title, by story ID.
	 * @param bool              $numbered Show the place of each one.
	 * @return string HTML, or an empty string without stories.
	 */
	public static function get_story_list( $stories, $numbered = false ) {
		// The lists are cached, so a story may have been hidden or blocked since.
		$ids = array_filter( array_keys( $stories ), 'fictop_is_story_publicly_visible' );
		if ( ! $ids ) {
			return '';
		}

		fictop_preload_story_card_index_data( $ids );
		$tag  = $numbered ? 'ol' : 'ul';
		$html = '<' . $tag . ' class="fictop-rows">';
		foreach ( array_values( $ids ) as $index => $story_id ) {
			$html .= '<li class="fictop-row">'
				. ( $numbered ? '<span class="fictop-widget-place" aria-hidden="true">' . esc_html( number_format_i18n( $index + 1 ) ) . '</span>' : '' )
				. '<span class="fictop-row-cover" aria-hidden="true">' . fictop_get_story_cover_html( $story_id, '44px' ) . '</span>'
				. '<div class="fictop-row-text"><a href="' . esc_url( get_permalink( $story_id ) ) . '">' . esc_html( get_the_title( $story_id ) ) . '</a>'
				. ( '' === $stories[ $story_id ] ? '' : '<p>' . esc_html( $stories[ $story_id ] ) . '</p>' ) . '</div></li>';
		}

		return $html . '</' . $tag . '>';
	}

	/**
	 * Get rows of the index of stories, the ones with the highest number first.
	 *
	 * @since 1.0.83
	 * @param string $order     Column: 'view_count', 'comment_count', 'rating_avg_total', 'follow_count' or 'published_date'.
	 * @param int    $count     Number of stories.
	 * @param int    $author_id Only the stories of this author.
	 * @return object[] Rows with story_id, author_id, view_count, comment_count, rating_avg_total, follow_count, chapter_count and published_date.
	 */
	public static function get_stories( $order, $count, $author_id = 0 ) {
		$orders = array( 'view_count', 'comment_count', 'rating_avg_total', 'follow_count', 'published_date' );
		$order  = in_array( $order, $orders, true ) ? $order : 'view_count';

		return (array) Fictop_Cache::get(
			Fictop_Cache::get_key( 'list', "widget_{$order}_{$count}", $author_id ),
			static function () use ( $order, $count, $author_id ) {
				global $wpdb;

				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $order is one of the columns above.
				return $wpdb->get_results(
					$wpdb->prepare(
						"SELECT i.story_id, i.author_id, i.view_count, i.comment_count, i.rating_avg_total, i.follow_count, i.chapter_count, i.published_date
						FROM {$wpdb->prefix}fictop_story_search_index i
						LEFT JOIN {$wpdb->postmeta} b ON b.post_id = i.story_id AND b.meta_key = '_fictop_story_blocked' AND b.meta_value NOT IN ( '', '0' )
						WHERE i.story_status = 'publish' AND b.meta_id IS NULL AND ( %d = 0 OR i.author_id = %d ) AND ( '{$order}' = 'published_date' OR %d > 0 OR i.{$order} > 0 )
						ORDER BY i.{$order} DESC, i.view_count DESC, i.story_id DESC
						LIMIT %d",
						$author_id,
						$author_id,
						$author_id,
						$count
					)
				);
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			},
			Fictop_Cache::SHORT
		);
	}

	/**
	 * Get the stories that readers rated last.
	 *
	 * @since 1.0.88
	 * @param int $count Number of stories.
	 * @return object[] Rows with story_id and rating_avg_total. The last one rated goes first.
	 */
	public static function get_recently_rated_stories( $count ) {
		return (array) Fictop_Cache::get(
			Fictop_Cache::get_key( 'list', "widget_rated_{$count}", 0 ),
			static function () use ( $count ) {
				global $wpdb;

				return $wpdb->get_results(
					$wpdb->prepare(
						"SELECT s.story_id, s.rating_avg_total
						FROM {$wpdb->prefix}fictop_interactions i
						INNER JOIN {$wpdb->posts} c ON c.ID = i.chapter_id AND c.post_type = 'fictopolis_chapter' AND c.post_status = 'publish'
						INNER JOIN {$wpdb->prefix}fictop_story_search_index s ON s.story_id = c.post_parent AND s.story_status = 'publish'
						LEFT JOIN {$wpdb->postmeta} b ON b.post_id = s.story_id AND b.meta_key = '_fictop_story_blocked' AND b.meta_value NOT IN ( '', '0' )
						WHERE i.interaction_type = 'rating' AND b.meta_id IS NULL AND s.rating_avg_total > 0
						GROUP BY s.story_id, s.rating_avg_total
						ORDER BY MAX(i.updated_at) DESC, s.story_id DESC
						LIMIT %d",
						$count
					)
				);
			},
			Fictop_Cache::SHORT
		);
	}

	/**
	 * Get the stories with more genres, fandoms and other classifications in common.
	 *
	 * The stories of the same author stay out, because they have their own widget.
	 *
	 * @since 1.0.83
	 * @param int $story_id Story ID.
	 * @param int $count    Number of stories.
	 * @return array<int,string> Names of the genres, by story ID. The most similar goes first.
	 */
	public static function get_similar_stories( $story_id, $count ) {
		$ids = (array) Fictop_Cache::get(
			Fictop_Cache::get_key( 'list', "widget_similar_{$count}", $story_id ),
			static function () use ( $story_id, $count ) {
				global $wpdb;

				return $wpdb->get_col(
					$wpdb->prepare(
						"SELECT o.story_id
						FROM {$wpdb->prefix}fictop_story_filter_map m
						INNER JOIN {$wpdb->prefix}fictop_story_filter_map o ON o.facet_type = m.facet_type AND o.facet_value = m.facet_value AND o.story_id <> m.story_id
						INNER JOIN {$wpdb->prefix}fictop_story_search_index i ON i.story_id = o.story_id AND i.story_status = 'publish' AND i.author_id <> %d
						LEFT JOIN {$wpdb->postmeta} b ON b.post_id = o.story_id AND b.meta_key = '_fictop_story_blocked' AND b.meta_value NOT IN ( '', '0' )
						WHERE m.story_id = %d AND b.meta_id IS NULL AND ( m.facet_type IN ( 'genre', 'fandom' ) OR m.facet_type LIKE %s )
						GROUP BY o.story_id, i.view_count
						ORDER BY COUNT(*) DESC, i.view_count DESC, o.story_id DESC
						LIMIT %d",
						(int) get_post_field( 'post_author', $story_id ),
						$story_id,
						$wpdb->esc_like( 'custom:' ) . '%',
						$count
					)
				);
			},
			Fictop_Cache::LONG
		);

		$stories = array();
		update_object_term_cache( $ids, 'fictopolis_story' );
		foreach ( array_map( 'absint', $ids ) as $id ) {
			$genres         = get_the_terms( $id, 'fictopolis_genre' );
			$stories[ $id ] = is_array( $genres ) ? implode( ' · ', array_slice( wp_list_pluck( $genres, 'name' ), 0, 3 ) ) : '';
		}

		return $stories;
	}
}
