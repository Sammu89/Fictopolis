<?php
/**
 * Author Shortcodes Class
 *
 * Handles all author-related shortcodes.
 *
 * @package Fictopolis
 * @subpackage Shortcodes
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Shortcodes_Author
 *
 * Author profile and information shortcodes.
 *
 * @since 1.0.0
 */
class Fictop_Shortcodes_Author {

	/**
	 * Register author shortcodes
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'fictopolis-author-name', array( __CLASS__, 'author_display_name' ) );
		add_shortcode( 'fictopolis-author-bio', array( __CLASS__, 'author_bio' ) );
		add_shortcode( 'fictopolis-author-avatar', array( __CLASS__, 'author_avatar' ) );
		add_shortcode( 'fictopolis-author-member-since', array( __CLASS__, 'author_registration_date' ) );
		add_shortcode( 'fictopolis-author-story-count', array( __CLASS__, 'author_story_count' ) );
		add_shortcode( 'fictopolis-author-chapter-count', array( __CLASS__, 'author_total_chapters' ) );
		add_shortcode( 'fictopolis-author-word-count', array( __CLASS__, 'author_total_words' ) );
		add_shortcode( 'fictopolis-author-view-count', array( __CLASS__, 'author_total_views' ) );
		add_shortcode( 'fictopolis-author-rating', array( __CLASS__, 'author_average_rating' ) );
		add_shortcode( 'fictopolis-author-story-list', array( __CLASS__, 'author_story_list' ) );
		add_shortcode( 'fictopolis-author-coauthored-stories', array( __CLASS__, 'author_coauthored_stories' ) );
		add_shortcode( 'fictopolis-author-completed-stories', array( __CLASS__, 'author_completed_stories' ) );
		add_shortcode( 'fictopolis-author-ongoing-stories', array( __CLASS__, 'author_ongoing_stories' ) );
		add_shortcode( 'fictopolis-author-featured-stories', array( __CLASS__, 'author_featured_stories' ) );
		add_shortcode( 'fictopolis-author-summary', array( __CLASS__, 'author_summary' ) );
		add_shortcode( 'fictopolis-author-works', array( __CLASS__, 'author_works' ) );
	}

	/**
	 * Get author ID from context
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return int|false Author ID or false.
	 */
	public static function get_author_id( $atts ) {
		// Check if author_id is provided in attributes
		if ( isset( $atts['author_id'] ) && absint( $atts['author_id'] ) ) {
			return absint( $atts['author_id'] );
		}

		// Check if author_username is provided
		if ( isset( $atts['author_username'] ) && ! empty( $atts['author_username'] ) ) {
			$user = get_user_by( 'login', sanitize_text_field( $atts['author_username'] ) );
			if ( $user ) {
				return $user->ID;
			}
		}

		// Check if we're on a profile page
		if ( 'member_profile' === get_query_var( 'fictop_page' ) ) {
			$user = get_user_by( 'login', get_query_var( 'fictop_url_member_name' ) );
			return $user ? $user->ID : false;
		}

		// Check if we're on an author archive
		if ( is_author() ) {
			return get_queried_object_id();
		}

		// Get author from current story/chapter
		$story_id = Fictop_Shortcodes::get_current_story_id();
		if ( $story_id ) {
			return (int) get_post_field( 'post_author', $story_id );
		}

		return false;
	}

	/**
	 * Author display name shortcode
	 *
	 * [fictopolis-author-name]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Author display name.
	 */
	public static function author_display_name( $atts ) {
		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		return '<span class="author-display-name">' . esc_html( get_the_author_meta( 'display_name', $author_id ) ) . '</span>';
	}

	/**
	 * Author bio shortcode
	 *
	 * [fictopolis-author-bio]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Author biography.
	 */
	public static function author_bio( $atts ) {
		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		$bio = get_the_author_meta( 'description', $author_id );

		if ( empty( $bio ) ) {
			return '';
		}

		return '<div class="author-bio" role="region" aria-label="' . esc_attr__( 'Author biography', 'fictopolis' ) . '">' . wp_kses_post( wpautop( $bio ) ) . '</div>';
	}

	/**
	 * Author avatar shortcode
	 *
	 * [fictopolis-author-avatar]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Avatar HTML.
	 */
	public static function author_avatar( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'size'      => 96,
				'author_id' => 0,
			),
			'fictopolis-author-avatar'
		);

		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		// Add lazy loading attribute for performance optimization
		$avatar_args = array(
			'class'   => 'author-avatar',
			'loading' => 'lazy',
		);

		$avatar_html = get_avatar( $author_id, $atts['size'], '', '', $avatar_args );
		$avatar_url  = get_avatar_url(
			$author_id,
			array(
				'size' => 300,
			)
		);

		if ( empty( $avatar_url ) ) {
			return $avatar_html;
		}

		wp_enqueue_style( 'fictop-glightbox' );
		wp_enqueue_script( 'fictop-glightbox' );

		return sprintf(
			'<a href="%1$s" class="fictop-lightbox-trigger" data-type="image">%2$s</a>',
			esc_url( $avatar_url ),
			$avatar_html
		);
	}

	/**
	 * Author registration date shortcode
	 *
	 * [fictopolis-author-member-since]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Registration date.
	 */
	public static function author_registration_date( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'format'    => get_option( 'date_format' ),
				'author_id' => 0,
			),
			'fictopolis-author-member-since'
		);

		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		$registered = get_the_author_meta( 'user_registered', $author_id );

		if ( empty( $registered ) ) {
			return '';
		}

		$date = mysql2date( $atts['format'], $registered );

		return '<time class="author-registration-date" datetime="' . esc_attr( mysql2date( 'c', $registered ) ) . '">' .
			esc_html( $date ) .
			'</time>';
	}

	/**
	 * Author story count shortcode
	 *
	 * [fictopolis-author-story-count]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Story count.
	 */
	public static function author_story_count( $atts ) {
		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		return '<span class="author-story-count">' . Fictop_Shortcodes::format_number( self::get_story_count( $author_id ) ) . '</span>';
	}

	/**
	 * Author total chapters shortcode
	 *
	 * [fictopolis-author-chapter-count]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Total chapter count.
	 */
	public static function author_total_chapters( $atts ) {
		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		return '<span class="author-total-chapters">' . Fictop_Shortcodes::format_number( self::get_total_chapters( $author_id ) ) . '</span>';
	}

	/**
	 * Author total words shortcode
	 *
	 * [fictopolis-author-word-count]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Total word count.
	 */
	public static function author_total_words( $atts ) {
		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		// Use cached total words (15 minute cache - EXTREME bottleneck with triple nested loop)
		$cache_key   = Fictop_Cache::get_key( 'user', 'total_words', $author_id );
		$total_words = Fictop_Cache::get(
			$cache_key,
			function () use ( $author_id ) {
				// Get all stories by author
				$stories = get_posts(
					array(
						'post_type'      => 'fictopolis_story',
						'author'         => $author_id,
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'fields'         => 'ids',
					)
				);

				$total_words = 0;

				foreach ( $stories as $story_id ) {
					$chapters = get_posts(
						array(
							'post_type'      => 'fictopolis_chapter',
							'post_parent'    => $story_id,
							'post_status'    => 'publish',
							'posts_per_page' => -1,
							'fields'         => 'ids',
						)
					);

					foreach ( $chapters as $chapter_id ) {
						$content      = get_post_field( 'post_content', $chapter_id );
						$content      = wp_strip_all_tags( $content );
						$word_count   = fictop_count_words( $content );
						$total_words += $word_count;
					}
				}

				return $total_words;
			},
			Fictop_Cache::MEDIUM
		);

		return '<span class="author-total-words">' . Fictop_Shortcodes::format_number( $total_words ) . '</span>';
	}

	/**
	 * Author total views shortcode
	 *
	 * [fictopolis-author-view-count]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Total view count.
	 */
	public static function author_total_views( $atts ) {
		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		return '<span class="author-total-views">' . Fictop_Shortcodes::format_number( self::get_total_views( $author_id ) ) . '</span>';
	}

	/**
	 * Author average rating shortcode
	 *
	 * [fictopolis-author-rating author_id="5" author_username="john" display="number"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Average rating.
	 */
	public static function author_average_rating( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'author_id'       => 0,
				'author_username' => '',
				'display'         => 'number',
			),
			'fictopolis-author-rating'
		);

		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		// Use cached average rating (1 hour cache)
		$cache_key      = Fictop_Cache::get_key( 'user', 'average_rating', $author_id );
		$average_rating = Fictop_Cache::get(
			$cache_key,
			function () use ( $author_id ) {
				global $wpdb;

				// Get all stories by this author
				$stories = get_posts(
					array(
						'post_type'      => 'fictopolis_story',
						'author'         => $author_id,
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'fields'         => 'ids',
					)
				);

				if ( empty( $stories ) ) {
					return 0;
				}

				// Get all chapters for these stories
				$chapters = get_posts(
					array(
						'post_type'       => 'fictopolis_chapter',
						'post_parent__in' => $stories,
						'post_status'     => 'publish',
						'posts_per_page'  => -1,
						'fields'          => 'ids',
					)
				);

				if ( empty( $chapters ) ) {
					return 0;
				}

				// Get average rating from unified interactions table
				$chapter_ids = array_map( 'absint', $chapters );

				$average = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT AVG(value) FROM {$wpdb->prefix}fictop_interactions
					WHERE interaction_type = 'rating' AND chapter_id IN (" . implode( ',', array_fill( 0, count( $chapter_ids ), '%d' ) ) . ')',
						$chapter_ids
					)
				);

				return $average ? floatval( $average ) : 0;
			},
			HOUR_IN_SECONDS
		);

		if ( $average_rating <= 0 ) {
			return '';
		}

		// Display as stars or number
		if ( 'stars' === $atts['display'] ) {
			$output     = '<span class="author-average-rating author-rating-stars">';
			$full_stars = floor( $average_rating );
			$half_star  = ( $average_rating - $full_stars ) >= 0.5;

			for ( $i = 0; $i < $full_stars; $i++ ) {
				$output .= '<span class="star star-full">&#9733;</span>';
			}
			if ( $half_star ) {
				$output .= '<span class="star star-half">&#9733;</span>';
			}
			for ( $i = ceil( $average_rating ); $i < 5; $i++ ) {
				$output .= '<span class="star star-empty">&#9734;</span>';
			}
			$output .= '</span>';
			return $output;
		}

		return '<span class="author-average-rating">' . esc_html( number_format_i18n( $average_rating, 1 ) ) . '</span>';
	}

	/**
	 * Author story list shortcode
	 *
	 * [fictopolis-author-story-list author_id="5" author_username="john" limit="10" status="ongoing" paginate="true"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Story list HTML.
	 */
	public static function author_story_list( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'author_id'       => 0,
				'author_username' => '',
				'limit'           => 10,
				'status'          => '',
				'paginate'        => 'true',
			),
			'fictopolis-author-story-list'
		);

		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		return self::render_story_list( $author_id, $atts );
	}

	/**
	 * Author co-authored stories shortcode.
	 *
	 * [fictopolis-author-coauthored-stories author_id="5" author_username="john" limit="10" paginate="true"]
	 *
	 * @since 1.5.3
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function author_coauthored_stories( $atts ) {
		if ( ! class_exists( 'Fictop_Coauthors' ) || ! Fictop_Coauthors::is_enabled() ) {
			return '';
		}

		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'author_id'       => 0,
				'author_username' => '',
				'limit'           => 10,
				'paginate'        => 'true',
			),
			'fictopolis-author-coauthored-stories'
		);

		$author_id = self::get_author_id( $atts );
		if ( ! $author_id ) {
			return '';
		}

		$coauthored_ids = Fictop_Coauthors::get_user_coauthored_stories( $author_id, 'accepted' );
		if ( empty( $coauthored_ids ) ) {
			return '';
		}

		$paged      = get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1;
		$query_args = array(
			'post_type'      => 'fictopolis_story',
			'post_status'    => 'publish',
			'post__in'       => array_map( 'absint', $coauthored_ids ),
			'posts_per_page' => absint( $atts['limit'] ),
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array( fictop_get_unblocked_story_meta_clause() ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- It only looks at the stories of one author.
		);

		$stories = new WP_Query( $query_args );
		if ( ! $stories->have_posts() ) {
			wp_reset_postdata();
			return '';
		}

		$load_more_key = self::build_load_more_key( 'author-coauthored', $author_id );
		$output        = '<h2>' . esc_html__( 'Co-Authored Stories', 'fictopolis' ) . '</h2>';
		$output       .= '<div class="fictop-load-more-region" data-fictop-load-more-region data-fictop-load-more-key="' . esc_attr( $load_more_key ) . '">';
		$preload_ids   = wp_list_pluck( $stories->posts, 'ID' );
		fictop_preload_story_card_index_data( $preload_ids );
		$output .= '<div class="fictop-archive fictop-stories-page author-coauthored-stories" role="region" aria-label="' . esc_attr__( 'Co-authored stories', 'fictopolis' ) . '">';
		$output .= '<div class="fictop-story-grid author-stories-list author-coauthored-stories-list" data-fictop-load-more-list>';
		while ( $stories->have_posts() ) {
			$stories->the_post();
			$output .= self::render_story_item( get_the_ID() );
		}
		$output .= '</div>';
		$output .= '</div>';

		if ( 'true' === $atts['paginate'] ) {
			$output .= self::render_story_pagination( $stories, $load_more_key );
		}

		$output .= '</div>';

		wp_reset_postdata();
		return $output;
	}

	/**
	 * Author summary shortcode: the numbers of the author and their date of entry, in one line.
	 *
	 * [fictopolis-author-summary]
	 *
	 * @since 1.0.82
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function author_summary( $atts ) {
		$user = get_userdata( (int) self::get_author_id( (array) $atts ) );
		if ( ! $user ) {
			return '';
		}

		$totals = Fictop_Member_Stats::get_writing_totals( $user->ID );
		$parts  = array();
		if ( $totals['stories'] ) {
			/* translators: %s: number of stories */
			$parts[] = esc_html( sprintf( _n( '%s story', '%s stories', $totals['stories'], 'fictopolis' ), number_format_i18n( $totals['stories'] ) ) );
			/* translators: %s: number of chapters */
			$parts[] = esc_html( sprintf( _n( '%s chapter', '%s chapters', $totals['chapters'], 'fictopolis' ), number_format_i18n( $totals['chapters'] ) ) );
			/* translators: %s: number of views */
			$parts[] = esc_html( sprintf( _n( '%s view', '%s views', $totals['views'], 'fictopolis' ), number_format_i18n( $totals['views'] ) ) );
			if ( $totals['rating'] > 0 ) {
				$parts[] = '<span class="screen-reader-text">' . esc_html__( 'average rating', 'fictopolis' ) . ' </span><span aria-hidden="true">★ </span>' . esc_html( number_format_i18n( $totals['rating'], 1 ) );
			}
		}
		/* translators: %s: month and year */
		$parts[] = esc_html( sprintf( __( 'here since %s', 'fictopolis' ), wp_date( 'F Y', strtotime( $user->user_registered . ' UTC' ) ) ) );

		return '<p class="author-summary">' . implode( ' · ', $parts ) . '</p>';
	}

	/**
	 * Author works shortcode: the stories, series and public collections, each in its tab.
	 *
	 * The tab with the followed stories and favorite chapters shows to others only if the person chose it.
	 * On their own profile, a person also gets a tab with the last chapters they read. Nobody else sees it.
	 *
	 * [fictopolis-author-works]
	 *
	 * @since 1.0.82
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function author_works( $atts ) {
		$author_id = (int) self::get_author_id( (array) $atts );
		if ( ! $author_id ) {
			return '';
		}

		$tabs = array(
			'stories'     => array( __( 'Stories', 'fictopolis' ), self::count_visible_stories( $author_id ) ),
			'series'      => array( __( 'Series', 'fictopolis' ), array() ),
			'collections' => array( __( 'Collections', 'fictopolis' ), array() ),
		);
		if ( Fictop_Series::is_enabled() ) {
			$tabs['series'][1] = self::get_lists_with_stories( Fictop_Series::get_user_series( $author_id ), array( 'Fictop_Series', 'get_visible_story_ids' ) );
		}
		if ( Fictop_Collections::is_enabled() ) {
			// The owner sees here what the others see.
			$public                 = wp_list_filter( Fictop_Collections::get_user_collections( $author_id ), array( 'post_status' => 'publish' ) );
			$tabs['collections'][1] = self::get_lists_with_stories( $public, array( 'Fictop_Collections', 'get_visible_story_ids' ) );
		}

		$is_own = fictop_get_effective_current_user_id() === $author_id;
		if ( $is_own || get_user_meta( $author_id, Fictop_Follows::PUBLIC_META, true ) ) {
			$followed          = Fictop_Follows::get_visible_follow_ids( $author_id, 'story' );
			$favorites         = Fictop_Follows::get_visible_follow_ids( $author_id, 'chapter' );
			$tabs['favorites'] = array( __( 'Favorites', 'fictopolis' ), count( $followed ) + count( $favorites ) );
		}

		$history = $is_own ? Fictop_Shortcodes_User::get_reading_history( $author_id ) : '';
		if ( '' !== $history ) {
			$tabs['history'] = array( __( 'Reading history', 'fictopolis' ), $history );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		$current = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( empty( $tabs[ $current ][1] ) ) {
			$current = 'stories';
		}

		$url  = fictop_get_user_profile_url( $author_id );
		$html = '<nav class="fictop-tabs" aria-label="' . esc_attr__( 'What this person made', 'fictopolis' ) . '">';
		foreach ( $tabs as $key => list( $label, $items ) ) {
			$count = is_array( $items ) ? count( $items ) : $items;
			if ( ! $count && 'stories' !== $key ) {
				continue;
			}
			$number = 'history' === $key ? '' : ' <span class="fictop-tabs-count">' . esc_html( number_format_i18n( $count ) ) . '</span>';
			$html  .= '<a href="' . esc_url( 'stories' === $key ? $url : add_query_arg( 'tab', $key, $url ) ) . '"' . ( $key === $current ? ' aria-current="page"' : '' ) . '>'
				. esc_html( $label ) . $number . '</a>';
		}
		$html .= '</nav>';

		if ( 'stories' === $current ) {
			return $html . self::author_story_list( array( 'author_id' => $author_id ) ) . self::author_coauthored_stories( array( 'author_id' => $author_id ) );
		}

		if ( 'favorites' === $current ) {
			return $html . self::render_favorites( $followed, $favorites, add_query_arg( 'tab', 'favorites', $url ) );
		}

		if ( 'history' === $current ) {
			return $html . $history;
		}

		$html .= '<ul class="fictop-cover-grid">';
		foreach ( $tabs[ $current ][1] as $list_id => $story_ids ) {
			/* translators: %s: number of stories */
			$count = sprintf( _n( '%s story', '%s stories', count( $story_ids ), 'fictopolis' ), number_format_i18n( count( $story_ids ) ) );
			$html .= '<li><a href="' . esc_url( get_permalink( $list_id ) ) . '"><span class="fictop-cover-grid-cover" aria-hidden="true">' . fictop_get_list_cover_html( $list_id, $story_ids, '160px' ) . '</span>'
				. '<strong>' . esc_html( get_post_field( 'post_title', $list_id ) ) . '</strong></a><span>' . esc_html( $count ) . '</span></li>';
		}

		return $html . '</ul>';
	}

	/**
	 * Render the followed stories and the favorite chapters of a person.
	 *
	 * @since 1.0.98
	 * @param int[]  $story_ids   Followed stories.
	 * @param int[]  $chapter_ids Favorite chapters.
	 * @param string $url         Address of the tab.
	 * @return string
	 */
	private static function render_favorites( $story_ids, $chapter_ids, $url ) {
		list( $shown_stories, $story_pages )    = self::get_favorites_page( $story_ids, 24, 'stories_page', $url );
		list( $shown_chapters, $chapter_pages ) = self::get_favorites_page( $chapter_ids, 20, 'chapters_page', $url );
		fictop_preload_story_card_index_data( array_merge( $shown_stories, array_map( 'wp_get_post_parent_id', $shown_chapters ) ) );

		$html = '';
		if ( $shown_stories ) {
			$html .= '<section class="fictop-profile-favorites"><h2>' . esc_html__( 'Followed Stories', 'fictopolis' ) . '</h2><ul class="fictop-cover-grid">';
			foreach ( $shown_stories as $story_id ) {
				$html .= '<li><a href="' . esc_url( get_permalink( $story_id ) ) . '"><span class="fictop-cover-grid-cover" aria-hidden="true">' . fictop_get_story_cover_html( $story_id, '160px' ) . '</span>'
					. '<strong>' . esc_html( get_the_title( $story_id ) ) . '</strong></a><span>' . esc_html( get_the_author_meta( 'display_name', get_post_field( 'post_author', $story_id ) ) ) . '</span></li>';
			}
			$html .= '</ul>' . $story_pages . '</section>';
		}

		if ( $shown_chapters ) {
			$html .= '<section class="fictop-profile-favorites"><h2>' . esc_html__( 'Favorite Chapters', 'fictopolis' ) . '</h2><ul class="fictop-rows">';
			foreach ( $shown_chapters as $chapter_id ) {
				$story_id = wp_get_post_parent_id( $chapter_id );
				$html    .= '<li class="fictop-row"><span class="fictop-row-cover" aria-hidden="true">' . fictop_get_story_cover_html( $story_id, '44px' ) . '</span>'
					. '<div class="fictop-row-text"><a href="' . esc_url( get_permalink( $chapter_id ) ) . '">' . esc_html( fictop_get_chapter_notification_label( get_post( $chapter_id ) ) ) . '</a>'
					. '<p><a href="' . esc_url( get_permalink( $story_id ) ) . '">' . esc_html( get_the_title( $story_id ) ) . '</a> · ' . esc_html( get_the_author_meta( 'display_name', get_post_field( 'post_author', $story_id ) ) ) . '</p></div></li>';
			}
			$html .= '</ul>' . $chapter_pages . '</section>';
		}

		return $html;
	}

	/**
	 * Get one page of a list of favorites, and the links to the other pages.
	 *
	 * @since 1.0.98
	 * @param int[]  $ids      All the posts.
	 * @param int    $per_page Posts per page.
	 * @param string $param    Name of the page number in the address.
	 * @param string $url      Address of the tab.
	 * @return array{0:int[],1:string} Posts of this page, and HTML of the links.
	 */
	private static function get_favorites_page( $ids, $per_page, $param, $url ) {
		$total = (int) ceil( count( $ids ) / $per_page );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		$page  = isset( $_GET[ $param ] ) ? min( max( 1, absint( $_GET[ $param ] ) ), max( 1, $total ) ) : 1;
		$links = paginate_links(
			array(
				'base'     => add_query_arg( $param, '%#%', $url ),
				'format'   => '',
				'current'  => $page,
				'total'    => $total,
				'add_args' => false,
			)
		);

		return array(
			array_slice( $ids, ( $page - 1 ) * $per_page, $per_page ),
			$links ? '<div class="fictop-pagination">' . $links . '</div>' : '',
		);
	}

	/**
	 * Count the stories that a profile shows, alone or with other authors.
	 *
	 * @param int $author_id Author ID.
	 * @return int
	 */
	private static function count_visible_stories( $author_id ) {
		$args    = array(
			'post_type'      => 'fictopolis_story',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array( fictop_get_unblocked_story_meta_clause() ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- It only looks at the stories of one author.
		);
		$count   = ( new WP_Query( array( 'author' => $author_id ) + $args ) )->found_posts;
		$with_id = Fictop_Coauthors::is_enabled() ? array_map( 'absint', Fictop_Coauthors::get_user_coauthored_stories( $author_id, 'accepted' ) ) : array();

		return $count + ( $with_id ? ( new WP_Query( array( 'post__in' => $with_id ) + $args ) )->found_posts : 0 );
	}

	/**
	 * Keep the series or collections that have something to read.
	 *
	 * @param WP_Post[] $lists         Series or collections.
	 * @param callable  $get_story_ids Gets the visible stories of one of them.
	 * @return array<int,int[]> Story IDs by series or collection ID.
	 */
	private static function get_lists_with_stories( $lists, $get_story_ids ) {
		$ids = wp_list_pluck( $lists, 'ID' );

		return array_filter( array_combine( $ids, array_map( $get_story_ids, $ids ) ) );
	}

	/**
	 * Author completed stories shortcode
	 *
	 * [fictopolis-author-completed-stories author_id="5" author_username="john" limit="10"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Story list HTML.
	 */
	public static function author_completed_stories( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'author_id'       => 0,
				'author_username' => '',
				'limit'           => 10,
			),
			'fictopolis-author-completed-stories'
		);

		// Force status to 'finished'
		$atts['status']   = 'finished';
		$atts['paginate'] = 'true';

		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		return self::render_story_list( $author_id, $atts );
	}

	/**
	 * Author ongoing stories shortcode
	 *
	 * [fictopolis-author-ongoing-stories author_id="5" author_username="john" limit="10"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Story list HTML.
	 */
	public static function author_ongoing_stories( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'author_id'       => 0,
				'author_username' => '',
				'limit'           => 10,
			),
			'fictopolis-author-ongoing-stories'
		);

		// Force status to 'ongoing'
		$atts['status']   = 'ongoing';
		$atts['paginate'] = 'true';

		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		return self::render_story_list( $author_id, $atts );
	}

	/**
	 * Author featured stories shortcode
	 *
	 * [fictopolis-author-featured-stories author_id="5" author_username="john" limit="10"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Story list HTML.
	 */
	public static function author_featured_stories( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'author_id'       => 0,
				'author_username' => '',
				'limit'           => 10,
			),
			'fictopolis-author-featured-stories'
		);

		$author_id = self::get_author_id( $atts );

		if ( ! $author_id ) {
			return '';
		}

		// Get current page for pagination
		$paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;

		// Build query args for featured stories
		$query_args = array(
			'post_type'      => 'fictopolis_story',
			'post_status'    => 'publish',
			'author'         => $author_id,
			'posts_per_page' => absint( $atts['limit'] ),
			'paged'          => $paged,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- It only looks at the stories of one author.
				array(
					'key'     => 'fictop_is_featured',
					'value'   => '1',
					'compare' => '=',
				),
				fictop_get_unblocked_story_meta_clause(),
			),
		);

		$stories = new WP_Query( $query_args );

		if ( ! $stories->have_posts() ) {
			return '<div class="author-featured-stories author-no-stories"><p>' . esc_html__( 'No featured stories found.', 'fictopolis' ) . '</p></div>';
		}

		// Build output
		$preload_ids = wp_list_pluck( $stories->posts, 'ID' );
		fictop_preload_story_card_index_data( $preload_ids );
		$load_more_key = self::build_load_more_key( 'author-featured', $author_id );
		$output        = '<div class="fictop-load-more-region" data-fictop-load-more-region data-fictop-load-more-key="' . esc_attr( $load_more_key ) . '">';
		$output       .= '<div class="fictop-archive fictop-stories-page author-featured-stories" role="region" aria-label="' . esc_attr__( 'Featured stories', 'fictopolis' ) . '">';
		$output       .= '<div class="fictop-story-grid author-featured-stories-list" data-fictop-load-more-list>';

		while ( $stories->have_posts() ) {
			$stories->the_post();
			$story_id = get_the_ID();

			$output .= self::render_story_item( $story_id );
		}

		$output .= '</div>';
		$output .= '</div>';

		// Add pagination
		$output .= self::render_story_pagination( $stories, $load_more_key );
		$output .= '</div>';

		wp_reset_postdata();

		return $output;
	}

	/**
	 * Helper: Render story list for author
	 *
	 * @since 1.0.0
	 * @param int    $author_id Author ID.
	 * @param array  $atts Shortcode attributes.
	 * @return string Story list HTML.
	 */
	private static function render_story_list( $author_id, $atts ) {
		// Get current page for pagination
		$paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;

		// Build query args
		$query_args = array(
			'post_type'      => 'fictopolis_story',
			'post_status'    => 'publish',
			'author'         => $author_id,
			'posts_per_page' => absint( $atts['limit'] ),
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array( fictop_get_unblocked_story_meta_clause() ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- It only looks at the stories of one author.
		);

		// Add status filter if provided
		if ( ! empty( $atts['status'] ) ) {
			$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- It only looks at the stories of one author.
				array(
					'taxonomy' => 'fictopolis_status',
					'field'    => 'slug',
					'terms'    => sanitize_text_field( $atts['status'] ),
				),
			);
		}

		$stories = new WP_Query( $query_args );

		if ( ! $stories->have_posts() ) {
			return '<div class="author-story-list author-no-stories"><p>' . esc_html__( 'No stories found.', 'fictopolis' ) . '</p></div>';
		}

		// Build output
		$preload_ids = wp_list_pluck( $stories->posts, 'ID' );
		fictop_preload_story_card_index_data( $preload_ids );
		$load_more_key = self::build_load_more_key(
			'author-stories',
			$author_id,
			array(
				'status' => isset( $atts['status'] ) ? (string) $atts['status'] : '',
			)
		);
		$output        = '<div class="fictop-load-more-region" data-fictop-load-more-region data-fictop-load-more-key="' . esc_attr( $load_more_key ) . '">';
		$output       .= '<div class="fictop-archive fictop-stories-page author-story-list-wrapper" role="region" aria-label="' . esc_attr__( 'Author stories', 'fictopolis' ) . '">';
		$output       .= '<div class="fictop-story-grid author-story-list" data-fictop-load-more-list>';

		while ( $stories->have_posts() ) {
			$stories->the_post();
			$story_id = get_the_ID();

			$output .= self::render_story_item( $story_id );
		}

		$output .= '</div>';
		$output .= '</div>';

		// Add pagination if enabled
		if ( 'true' === $atts['paginate'] ) {
			$output .= self::render_story_pagination( $stories, $load_more_key );
		}

		$output .= '</div>';

		wp_reset_postdata();

		return $output;
	}

	/**
	 * Helper: Render a single story item
	 *
	 * @since 1.0.0
	 * @param int $story_id Story ID.
	 * @return string Story item HTML.
	 */
	private static function render_story_item( $story_id ) {
		return fictop_get_story_card_html( $story_id );
	}

	/**
	 * Helper: Render pagination for story lists
	 *
	 * @since 1.0.0
	 * @param WP_Query $query Query object.
	 * @return string Pagination HTML.
	 */
	private static function render_story_pagination( $query, $load_more_key = '' ) {
		if ( $query->max_num_pages <= 1 ) {
			return '';
		}

		$data_key_attr = '' !== $load_more_key ? ' data-fictop-load-more-key="' . esc_attr( $load_more_key ) . '"' : '';
		$output        = '<nav class="author-story-pagination" role="navigation" aria-label="' . esc_attr__( 'Story pagination', 'fictopolis' ) . '" data-fictop-load-more-pagination' . $data_key_attr . '>';

		$pagination_args = array(
			'base'      => str_replace( 999999999, '%#%', esc_url( get_pagenum_link( 999999999 ) ) ),
			'format'    => '?paged=%#%',
			'current'   => max( 1, get_query_var( 'paged' ) ),
			'total'     => $query->max_num_pages,
			'prev_text' => '&laquo; ' . esc_html__( 'Previous', 'fictopolis' ),
			'next_text' => esc_html__( 'Next', 'fictopolis' ) . ' &raquo;',
		);

		$output .= paginate_links( $pagination_args );

		$output .= '</nav>';

		return $output;
	}

	/**
	 * Build a stable key for progressive load-more regions.
	 *
	 * @since 2.0.0
	 * @param string     $prefix Prefix for the key.
	 * @param int|string $entity_id Entity identifier.
	 * @param array      $context Additional context.
	 * @return string
	 */
	private static function build_load_more_key( $prefix, $entity_id, $context = array() ) {
		$raw = array(
			'prefix' => (string) $prefix,
			'id'     => (string) $entity_id,
			'ctx'    => (array) $context,
		);

		return sanitize_html_class( $prefix . '-' . substr( md5( wp_json_encode( $raw ) ), 0, 12 ) );
	}

	/**
	 * Get current user's story count
	 *
	 * @since 1.0.0
	 * @param int $user_id Optional user ID (defaults to current user).
	 * @return int Story count.
	 */
	public static function get_story_count( $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return 0;
		}

		// Use cached story count (30 minute cache)
		$cache_key = Fictop_Cache::get_key( 'user', 'story_count', $user_id );
		$count     = Fictop_Cache::get(
			$cache_key,
			function () use ( $user_id ) {
				return count_user_posts( $user_id, 'fictopolis_story', true );
			},
			Fictop_Cache::LONG
		);

		return (int) $count;
	}

	/**
	 * Get current user's total chapters count
	 *
	 * @since 1.0.0
	 * @param int $user_id Optional user ID (defaults to current user).
	 * @return int Chapter count.
	 */
	public static function get_total_chapters( $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return 0;
		}

		// Use cached total chapters (15 minute cache - expensive nested query)
		$cache_key      = Fictop_Cache::get_key( 'user', 'total_chapters', $user_id );
		$total_chapters = Fictop_Cache::get(
			$cache_key,
			function () use ( $user_id ) {
				// Get all stories by author
				$stories = get_posts(
					array(
						'post_type'      => 'fictopolis_story',
						'author'         => $user_id,
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'fields'         => 'ids',
					)
				);

				$total_chapters = 0;

				foreach ( $stories as $story_id ) {
					$chapters        = get_posts(
						array(
							'post_type'      => 'fictopolis_chapter',
							'post_parent'    => $story_id,
							'post_status'    => 'publish',
							'posts_per_page' => -1,
							'fields'         => 'ids',
						)
					);
					$total_chapters += count( $chapters );
				}

				return $total_chapters;
			},
			Fictop_Cache::MEDIUM
		);

		return (int) $total_chapters;
	}

	/**
	 * Get current user's total views count
	 *
	 * @since 1.0.0
	 * @param int $user_id Optional user ID (defaults to current user).
	 * @return int View count.
	 */
	public static function get_total_views( $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return 0;
		}

		// Use cached total views (15 minute cache - expensive nested query)
		$cache_key   = Fictop_Cache::get_key( 'user', 'total_views', $user_id );
		$total_views = Fictop_Cache::get(
			$cache_key,
			function () use ( $user_id ) {
				// Get all stories by author
				$stories = get_posts(
					array(
						'post_type'      => 'fictopolis_story',
						'author'         => $user_id,
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'fields'         => 'ids',
					)
				);

				$total_views = 0;

				foreach ( $stories as $story_id ) {
					if ( class_exists( 'Fictop_Interactions' ) ) {
						$total_views += Fictop_Interactions::get_story_views( $story_id );
					}
				}

				return $total_views;
			},
			Fictop_Cache::MEDIUM
		);

		return (int) $total_views;
	}
}
