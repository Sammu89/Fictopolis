<?php
/**
 * Statistics Shortcodes Class
 *
 * Handles all statistics display shortcodes (ratings, follows, views, trending).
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
 * Class Fictop_Shortcodes_Stats
 *
 * Statistics and leaderboard shortcodes.
 *
 * @since 1.0.0
 */
class Fictop_Shortcodes_Stats {

	/**
	 * Register statistics shortcodes
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		// Rating shortcodes
		add_shortcode( 'story-rating-display', array( __CLASS__, 'story_rating_display' ) );
		add_shortcode( 'top-rated-stories', array( __CLASS__, 'top_rated_stories' ) );
		add_shortcode( 'recently-rated-stories', array( __CLASS__, 'recently_rated_stories' ) );

		// Follow shortcodes
		add_shortcode( 'story-follow-button', array( __CLASS__, 'story_follow_button' ) );
		add_shortcode( 'story-follow-count', array( __CLASS__, 'story_follow_count' ) );
		add_shortcode( 'most-followed-stories', array( __CLASS__, 'most_followed_stories' ) );

		// View shortcodes
		add_shortcode( 'story-view-count', array( __CLASS__, 'story_view_count' ) );
		add_shortcode( 'chapter-view-count', array( __CLASS__, 'chapter_view_count' ) );
		add_shortcode( 'most-viewed-stories', array( __CLASS__, 'most_viewed_stories' ) );

		// Trending shortcode
		add_shortcode( 'trending-stories', array( __CLASS__, 'trending_stories' ) );

		// Author stats shortcode
		add_shortcode( 'author-stats', array( __CLASS__, 'author_stats' ) );

		// NEW: Like system shortcodes (v2.0)
		add_shortcode( 'fictopolis-story-like-count', array( __CLASS__, 'story_like_count' ) );

		// Story rating (v2.0)
		add_shortcode( 'fictopolis-story-rating', array( __CLASS__, 'story_rating' ) );
	}

	/**
	 * Story rating display shortcode (read-only stars with count)
	 *
	 * [story-rating-display story_id="123" size="medium"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Rating display HTML.
	 */
	public static function story_rating_display( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'story_id' => 0,
				'size'     => 'medium',
			),
			'story-rating-display'
		);

		$story_id = absint( $atts['story_id'] );

		if ( ! $story_id ) {
			$story_id = Fictop_Shortcodes::get_current_story_id();
		}

		if ( ! $story_id ) {
			return '';
		}

		$rating_data = Fictop_Interactions::get_story_rating( $story_id );

		if ( ! $rating_data || $rating_data->total_votes === 0 ) {
			return '<div class="fictop-story-rating-display fictop-no-ratings"><p>' . esc_html__( 'No ratings yet', 'fictopolis' ) . '</p></div>';
		}

		$rating = $rating_data->average_rating;
		$count = $rating_data->total_votes;

		$output = '<div class="fictop-story-rating-display" data-avg="' . esc_attr( $rating ) . '" data-count="' . esc_attr( $count ) . '">';
		$output .= '<span class="fictop-rating-average">' . esc_html( number_format_i18n( $rating, 1 ) ) . '</span>';
		$output .= Fictop_Interactions::get_star_icon_html( 'full' );
		$output .= '<span class="fictop-rating-count">(' . esc_html( number_format_i18n( $count ) ) . ')</span>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Top rated stories shortcode
	 *
	 * [top-rated-stories limit="10" min_ratings="5" period="total"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Top rated stories list HTML.
	 */
	public static function top_rated_stories( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'limit'       => 10,
				'min_ratings' => 5,
				'period'      => 'total',
			),
			'top-rated-stories'
		);

		$stories = Fictop_Interactions::get_top_rated_stories(
			absint( $atts['limit'] ),
			absint( $atts['min_ratings'] ),
			sanitize_key( $atts['period'] )
		);

		if ( empty( $stories ) ) {
			return '<div class="fictop-top-rated fictop-empty-state"><p>' . esc_html__( 'No rated stories found.', 'fictopolis' ) . '</p></div>';
		}

		$output = '<div class="fictop-top-rated" role="region" aria-label="' . esc_attr__( 'Top rated stories', 'fictopolis' ) . '">';
		$output .= '<h3>' . esc_html__( 'Top Rated Stories', 'fictopolis' ) . '</h3>';
		$output .= '<div class="fictop-story-cards">';

		foreach ( $stories as $story_data ) {
			$story_id = $story_data['story_id'];
			$rating = $story_data['rating'];
			$count = $story_data['count'];

			$story = get_post( $story_id );
			if ( ! $story || ! fictop_is_story_publicly_visible( $story_id ) ) {
				continue;
			}

			$output .= self::render_story_card( $story, $rating, $count );
		}

		$output .= '</div>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Recently rated stories shortcode
	 *
	 * [recently-rated-stories limit="10"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Recently rated stories list HTML.
	 */
	public static function recently_rated_stories( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'limit' => 10,
			),
			'recently-rated-stories'
		);

		$story_ids = Fictop_Interactions::get_recently_rated_stories( absint( $atts['limit'] ) );

		if ( empty( $story_ids ) ) {
			return '<div class="fictop-recently-rated fictop-empty-state"><p>' . esc_html__( 'No recently rated stories.', 'fictopolis' ) . '</p></div>';
		}

		$output = '<div class="fictop-recently-rated">';
		$output .= '<h3>' . esc_html__( 'Recently Rated', 'fictopolis' ) . '</h3>';
		$output .= '<div class="fictop-story-cards">';

		foreach ( $story_ids as $story_id ) {
			$story = get_post( $story_id );
			if ( ! $story || ! fictop_is_story_publicly_visible( $story_id ) ) {
				continue;
			}

			$rating_data = Fictop_Interactions::get_story_rating( $story_id );
			$rating = $rating_data ? $rating_data->average_rating : 0;
			$count = $rating_data ? $rating_data->total_votes : 0;

			$output .= self::render_story_card( $story, $rating, $count );
		}

		$output .= '</div>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Story follow button shortcode
	 *
	 * [story-follow-button story_id="123"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Follow button HTML.
	 */
	public static function story_follow_button( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'story_id' => 0,
			),
			'story-follow-button'
		);

		$story_id = absint( $atts['story_id'] );

		if ( ! $story_id ) {
			$story_id = Fictop_Shortcodes::get_current_story_id();
		}

		if ( ! $story_id ) {
			return '';
		}

		$is_logged_in = is_user_logged_in();
		$user_id = get_current_user_id();
		$is_followed = false;

		if ( $is_logged_in ) {
			$is_followed = Fictop_Follows::is_followed( $user_id, $story_id );
		}

		$follow_class = $is_followed ? 'fictop-button-followed' : 'not-followed';
		$follow_text = $is_followed
			? esc_html__( 'Followed', 'fictopolis' )
			: esc_html__( 'Follow', 'fictopolis' );

		return sprintf(
			'<button type="button" class="fictop-button fictop-button-follow fictop-follow-button %s" data-post-id="%d" data-story-id="%d" data-chapter-id="0" data-follow-text="%s" data-followed-text="%s" data-action="%s">
				<span class="fictop-icon">%s</span>
				<span class="fictop-text follow-text">%s</span>
			</button>',
			esc_attr( $follow_class ),
			absint( $story_id ),
			absint( $story_id ),
			esc_attr__( 'Follow', 'fictopolis' ),
			esc_attr__( 'Followed', 'fictopolis' ),
			$is_followed ? 'unfollow' : 'follow',
			$is_followed ? '&#9733;' : '&#9734;',
			$follow_text
		);
	}

	/**
	 * Story follow count shortcode
	 *
	 * [story-follow-count story_id="123"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Follow count HTML.
	 */
	public static function story_follow_count( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'story_id' => 0,
			),
			'story-follow-count'
		);

		$story_id = absint( $atts['story_id'] );

		if ( ! $story_id ) {
			$story_id = Fictop_Shortcodes::get_current_story_id();
		}

		if ( ! $story_id ) {
			return '';
		}

		$count = Fictop_Follows::get_follow_count( $story_id );

		return sprintf(
			'<span class="fictop-follow-count fictop-story-metric-value" data-story-id="%d" data-count="%d">%s</span>',
			$story_id,
			$count,
			esc_html( Fictop_Shortcodes::format_engagement_number( $count ) )
		);
	}

	/**
	 * Most followed stories shortcode
	 *
	 * [most-followed-stories limit="10" timeframe="all-time"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Most followed stories list HTML.
	 */
	public static function most_followed_stories( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'limit'         => 10,
				'min_follows' => 1,
				'timeframe'     => 'all-time',
			),
			'most-followed-stories'
		);

		// Build transient cache key including timeframe
		$cache_key = 'fictop_most_followed_' . absint( $atts['limit'] ) . '_' . sanitize_key( $atts['timeframe'] );
		$stories = get_transient( $cache_key );

		if ( false === $stories ) {
			global $wpdb;
			$table_name = $wpdb->prefix . 'fictop_interactions';

			// Calculate date filter based on timeframe
			$date_filter = '';
			$timeframe = sanitize_key( $atts['timeframe'] );

			if ( 'all-time' !== $timeframe ) {
				$date_threshold = self::get_date_threshold( $timeframe );
				if ( $date_threshold ) {
					$date_filter = $wpdb->prepare( ' AND b.created_at >= %s', $date_threshold );
				}
			}

			// Query for most followed stories with optional timeframe filter
			$query = $wpdb->prepare(
				"SELECT b.chapter_id AS story_id, COUNT(b.id) as follow_count
				FROM {$table_name} b
				INNER JOIN {$wpdb->posts} p ON b.chapter_id = p.ID
				WHERE b.interaction_type = 'follow'
				AND p.post_type = 'fictopolis_story'
				AND p.post_status = 'publish'
				{$date_filter}
				GROUP BY b.chapter_id
				HAVING follow_count >= %d
				ORDER BY follow_count DESC
				LIMIT %d",
				absint( $atts['min_follows'] ),
				absint( $atts['limit'] )
			);

			$stories = $wpdb->get_results( $query );

			// Cache for 1 hour
			set_transient( $cache_key, $stories, HOUR_IN_SECONDS );
		}

		if ( empty( $stories ) ) {
			return '<div class="fictop-most-followed fictop-empty-state"><p>' . esc_html__( 'No followed stories found.', 'fictopolis' ) . '</p></div>';
		}

		// Build timeframe heading
		$timeframe_label = self::get_timeframe_label( $atts['timeframe'] );
		$heading = sprintf(
			/* translators: %s: timeframe label */
			esc_html__( 'Most Followed Stories %s', 'fictopolis' ),
			$timeframe_label
		);

		$output = '<div class="fictop-most-followed" role="region" aria-label="' . esc_attr( $heading ) . '">';
		$output .= '<h3>' . esc_html( $heading ) . '</h3>';
		$output .= '<div class="fictop-story-cards">';

		foreach ( $stories as $story_data ) {
			$story_id = $story_data->story_id;
			$follow_count = $story_data->follow_count;

			$story = get_post( $story_id );
			if ( ! $story || ! fictop_is_story_publicly_visible( $story_id ) ) {
				continue;
			}

			// Get featured image if available
			$thumbnail = '';
			if ( has_post_thumbnail( $story_id ) ) {
				$thumbnail = get_the_post_thumbnail( $story_id, 'thumbnail', array( 'loading' => 'lazy' ) );
			}

			$output .= self::render_story_card_with_thumbnail( $story, null, null, $follow_count, null, $thumbnail );
		}

		$output .= '</div>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Story view count shortcode
	 *
	 * [story-view-count story_id="123"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string View count HTML.
	 */
	public static function story_view_count( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'story_id' => 0,
			),
			'story-view-count'
		);

		$story_id = absint( $atts['story_id'] );

		if ( ! $story_id ) {
			$story_id = Fictop_Shortcodes::get_current_story_id();
		}

		if ( ! $story_id ) {
			return '';
		}

		$count = Fictop_Interactions::get_story_views( $story_id );

		return sprintf(
			'<span class="fictop-view-count" data-story-id="%1$d" data-count="%2$d" title="%3$s" aria-label="%3$s">%4$s %5$s</span>',
			$story_id,
			$count,
			esc_attr( Fictop_Shortcodes::format_number( $count ) ),
			esc_html( Fictop_Shortcodes::format_engagement_number( $count ) ),
			esc_html( _n( 'view', 'views', $count, 'fictopolis' ) )
		);
	}

	/**
	 * Chapter view count shortcode
	 *
	 * [chapter-view-count chapter_id="123"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string View count HTML.
	 */
	public static function chapter_view_count( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'chapter_id' => 0,
			),
			'chapter-view-count'
		);

		$chapter_id = absint( $atts['chapter_id'] );

		if ( ! $chapter_id ) {
			$chapter_id = Fictop_Shortcodes::get_current_chapter_id();
		}

		if ( ! $chapter_id ) {
			return '';
		}

		$count = Fictop_Interactions::get_chapter_views( $chapter_id );

		return sprintf(
			'<span class="fictop-view-count" data-chapter-id="%1$d" data-count="%2$d" title="%3$s" aria-label="%3$s">%4$s %5$s</span>',
			$chapter_id,
			$count,
			esc_attr( Fictop_Shortcodes::format_number( $count ) ),
			esc_html( Fictop_Shortcodes::format_engagement_number( $count ) ),
			esc_html( _n( 'view', 'views', $count, 'fictopolis' ) )
		);
	}

	/**
	 * Most viewed stories shortcode
	 *
	 * [most-viewed-stories limit="10" min_views="100" period="total"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Most viewed stories list HTML.
	 */
	public static function most_viewed_stories( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'limit'     => 10,
				'min_views' => 1,
				'period'    => 'total',
			),
			'most-viewed-stories'
		);

		$stories = Fictop_Interactions::get_most_viewed_stories( absint( $atts['limit'] ), sanitize_key( $atts['period'] ) );
		$stories = array_values(
			array_filter(
				(array) $stories,
				function( $story_data ) use ( $atts ) {
					return isset( $story_data['views'] ) && absint( $story_data['views'] ) >= absint( $atts['min_views'] );
				}
			)
		);

		if ( empty( $stories ) ) {
			return '<div class="fictop-most-viewed fictop-empty-state"><p>' . esc_html__( 'No viewed stories found.', 'fictopolis' ) . '</p></div>';
		}

		$output = '<div class="fictop-most-viewed">';
		$output .= '<h3>' . esc_html__( 'Most Viewed Stories', 'fictopolis' ) . '</h3>';
		$output .= '<div class="fictop-story-cards">';

		foreach ( $stories as $story_data ) {
			$story_id = $story_data['story_id'];
			$views = $story_data['views'];

			$story = get_post( $story_id );
			if ( ! $story || ! fictop_is_story_publicly_visible( $story_id ) ) {
				continue;
			}

			$output .= self::render_story_card( $story, null, null, null, $views );
		}

		$output .= '</div>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Trending stories shortcode
	 *
	 * [trending-stories limit="10" period="week"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Trending stories list HTML.
	 */
	public static function trending_stories( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'limit'  => 10,
				'period' => 'week',
			),
			'trending-stories'
		);

		$story_ids = Fictop_Interactions::get_trending_stories( absint( $atts['limit'] ), sanitize_key( $atts['period'] ) );

		if ( empty( $story_ids ) ) {
			return '<div class="fictop-trending fictop-empty-state"><p>' . esc_html__( 'No trending stories found.', 'fictopolis' ) . '</p></div>';
		}

		$output = '<div class="fictop-trending">';
		$output .= '<h3>' . esc_html__( 'Trending Stories', 'fictopolis' ) . '</h3>';
		$output .= '<div class="fictop-story-cards">';

		foreach ( $story_ids as $story_id ) {
			$story = get_post( $story_id );
			if ( ! $story || ! fictop_is_story_publicly_visible( $story_id ) ) {
				continue;
			}

			$views = Fictop_Interactions::get_story_views( $story_id );
			$output .= self::render_story_card( $story, null, null, null, $views );
		}

		$output .= '</div>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Author statistics shortcode
	 *
	 * [author-stats author_id="123"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Author stats HTML.
	 */
	public static function author_stats( $atts ) {
		global $post;

		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'author_id' => 0,
			),
			'author-stats'
		);

		$author_id = absint( $atts['author_id'] );

		if ( ! $author_id && $post ) {
			$author_id = absint( $post->post_author );
		}

		if ( ! $author_id ) {
			return '';
		}

		$author = get_userdata( $author_id );
		if ( ! $author ) {
			return '';
		}

		// Cache entire stats object together (15 minute cache to avoid N+1 queries)
		$cache_key = Fictop_Cache::get_key( 'user', 'statistics', $author_id );
		$stats = Fictop_Cache::get(
			$cache_key,
			function() use ( $author_id ) {
				// Get story count
				$story_count = count_user_posts( $author_id, 'fictopolis_story' );

				// Get chapter count
				$chapters = get_posts( array(
					'post_type'      => 'fictopolis_chapter',
					'author'         => $author_id,
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'fields'         => 'ids',
				) );
				$chapter_count = count( $chapters );

				// Get total views
				$stories = get_posts( array(
					'post_type'      => 'fictopolis_story',
					'author'         => $author_id,
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'fields'         => 'ids',
				) );

				$total_views = 0;
				foreach ( $stories as $story_id ) {
					$total_views += Fictop_Interactions::get_story_views( $story_id );
				}

				// Return all stats as an object
				return array(
					'story_count'   => $story_count,
					'chapter_count' => $chapter_count,
					'total_views'   => $total_views,
				);
			},
			Fictop_Cache::MEDIUM
		);

		// Extract stats from cached object
		$story_count = $stats['story_count'];
		$chapter_count = $stats['chapter_count'];
		$total_views = $stats['total_views'];

		$output = '<div class="fictop-author-stats" role="region" aria-label="' . esc_attr__( 'Author statistics', 'fictopolis' ) . '">';
		$output .= '<h3>' . esc_html__( 'Author Statistics', 'fictopolis' ) . '</h3>';
		$output .= '<div class="fictop-stats-grid">';

		$output .= '<div class="fictop-stat-item">';
		$output .= '<span class="fictop-stat-value">' . esc_html( number_format_i18n( $story_count ) ) . '</span>';
		$output .= '<span class="fictop-stat-label">' . esc_html( _n( 'Story', 'Stories', $story_count, 'fictopolis' ) ) . '</span>';
		$output .= '</div>';

		$output .= '<div class="fictop-stat-item">';
		$output .= '<span class="fictop-stat-value">' . esc_html( number_format_i18n( $chapter_count ) ) . '</span>';
		$output .= '<span class="fictop-stat-label">' . esc_html( _n( 'Chapter', 'Chapters', $chapter_count, 'fictopolis' ) ) . '</span>';
		$output .= '</div>';

		$output .= '<div class="fictop-stat-item">';
		$output .= '<span class="fictop-stat-value" title="' . esc_attr( Fictop_Shortcodes::format_number( $total_views ) ) . '" aria-label="' . esc_attr( Fictop_Shortcodes::format_number( $total_views ) ) . '">' . esc_html( Fictop_Shortcodes::format_engagement_number( $total_views ) ) . '</span>';
		$output .= '<span class="fictop-stat-label">' . esc_html( _nx( 'View', 'Views', $total_views, 'number of views', 'fictopolis' ) ) . '</span>';
		$output .= '</div>';

		$output .= '</div>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Render story card helper
	 *
	 * @since 1.0.0
	 * @param WP_Post $story          Story post object.
	 * @param float   $rating         Story rating (optional).
	 * @param int     $rating_count   Rating count (optional).
	 * @param int     $follow_count Follow count (optional).
	 * @param int     $views          View count (optional).
	 * @return string Story card HTML.
	 */
	private static function render_story_card( $story, $rating = null, $rating_count = null, $follow_count = null, $views = null ) {
		$story_url = get_permalink( $story->ID );
		$author_id = $story->post_author;
		$author_name = get_the_author_meta( 'display_name', $author_id );
		$author_url = fictop_get_user_profile_url( $author_id );

		$output = '<div class="fictop-story-card">';
		$output .= '<h4><a href="' . esc_url( $story_url ) . '">' . esc_html( $story->post_title ) . '</a></h4>';
		$output .= '<p class="fictop-author">by <a href="' . esc_url( $author_url ) . '">' . esc_html( $author_name ) . '</a></p>';

		$output .= '<div class="fictop-story-meta">';

		if ( null !== $rating ) {
			$output .= '<span class="fictop-meta-item">';
			$output .= Fictop_Interactions::get_stars_html( $rating, false, 'small' );
			$output .= ' ' . esc_html( number_format_i18n( $rating, 1 ) );
			if ( null !== $rating_count ) {
				$output .= ' (' . esc_html( number_format_i18n( $rating_count ) ) . ')';
			}
			$output .= '</span>';
		}

		if ( null !== $follow_count ) {
			$output .= '<span class="fictop-meta-item">&#9733; ' . esc_html( number_format_i18n( $follow_count ) ) . ' ' . esc_html( _n( 'follow', 'follows', $follow_count, 'fictopolis' ) ) . '</span>';
		}

		if ( null !== $views ) {
			$output .= '<span class="fictop-meta-item" title="' . esc_attr( Fictop_Shortcodes::format_number( $views ) ) . '" aria-label="' . esc_attr( Fictop_Shortcodes::format_number( $views ) ) . '">&#128065; ' . esc_html( Fictop_Shortcodes::format_engagement_number( $views ) ) . ' ' . esc_html( _n( 'view', 'views', $views, 'fictopolis' ) ) . '</span>';
		}

		$output .= '</div>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Render story card with thumbnail helper
	 *
	 * @since 1.0.0
	 * @param WP_Post $story          Story post object.
	 * @param float   $rating         Story rating (optional).
	 * @param int     $rating_count   Rating count (optional).
	 * @param int     $follow_count Follow count (optional).
	 * @param int     $views          View count (optional).
	 * @param string  $thumbnail      Thumbnail HTML (optional).
	 * @return string Story card HTML.
	 */
	private static function render_story_card_with_thumbnail( $story, $rating = null, $rating_count = null, $follow_count = null, $views = null, $thumbnail = '' ) {
		$story_url = get_permalink( $story->ID );
		$author_id = $story->post_author;
		$author_name = get_the_author_meta( 'display_name', $author_id );
		$author_url = fictop_get_user_profile_url( $author_id );

		$output = '<div class="fictop-story-card">';

		// Add thumbnail if available
		if ( ! empty( $thumbnail ) ) {
			$output .= '<div class="fictop-story-thumbnail"><a href="' . esc_url( $story_url ) . '">' . $thumbnail . '</a></div>';
		}

		$output .= '<div class="fictop-story-content">';
		$output .= '<h4><a href="' . esc_url( $story_url ) . '">' . esc_html( $story->post_title ) . '</a></h4>';
		$output .= '<p class="fictop-author">by <a href="' . esc_url( $author_url ) . '">' . esc_html( $author_name ) . '</a></p>';

		$output .= '<div class="fictop-story-meta">';

		if ( null !== $rating ) {
			$output .= '<span class="fictop-meta-item">';
			$output .= Fictop_Interactions::get_stars_html( $rating, false, 'small' );
			$output .= ' ' . esc_html( number_format_i18n( $rating, 1 ) );
			if ( null !== $rating_count ) {
				$output .= ' (' . esc_html( number_format_i18n( $rating_count ) ) . ')';
			}
			$output .= '</span>';
		}

		if ( null !== $follow_count ) {
			$output .= '<span class="fictop-meta-item">&#9733; ' . esc_html( number_format_i18n( $follow_count ) ) . ' ' . esc_html( _n( 'follow', 'follows', $follow_count, 'fictopolis' ) ) . '</span>';
		}

		if ( null !== $views ) {
			$output .= '<span class="fictop-meta-item" title="' . esc_attr( Fictop_Shortcodes::format_number( $views ) ) . '" aria-label="' . esc_attr( Fictop_Shortcodes::format_number( $views ) ) . '">&#128065; ' . esc_html( Fictop_Shortcodes::format_engagement_number( $views ) ) . ' ' . esc_html( _n( 'view', 'views', $views, 'fictopolis' ) ) . '</span>';
		}

		$output .= '</div>';
		$output .= '</div>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Get date threshold for timeframe filtering
	 *
	 * @since 1.0.0
	 * @param string $timeframe Timeframe (week, month, year, all-time).
	 * @return string|false MySQL datetime string or false if invalid timeframe.
	 */
	private static function get_date_threshold( $timeframe ) {
		$timeframe = sanitize_key( $timeframe );

		switch ( $timeframe ) {
			case 'week':
				return gmdate( 'Y-m-d H:i:s', strtotime( '-7 days' ) );
			case 'month':
				return gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) );
			case 'year':
				return gmdate( 'Y-m-d H:i:s', strtotime( '-1 year' ) );
			case 'all-time':
			default:
				return false;
		}
	}

	/**
	 * Get human-readable label for timeframe
	 *
	 * @since 1.0.0
	 * @param string $timeframe Timeframe (week, month, year, all-time).
	 * @return string Human-readable timeframe label.
	 */
	private static function get_timeframe_label( $timeframe ) {
		$timeframe = sanitize_key( $timeframe );

		switch ( $timeframe ) {
			case 'week':
				return esc_html__( '(This Week)', 'fictopolis' );
			case 'month':
				return esc_html__( '(This Month)', 'fictopolis' );
			case 'year':
				return esc_html__( '(This Year)', 'fictopolis' );
			case 'all-time':
			default:
				return esc_html__( '(All Time)', 'fictopolis' );
		}
	}

	/**
	 * Story like count shortcode (NEW v2.0)
	 *
	 * [fictopolis-story-like-count id="123"]
	 *
	 * @since 2.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Like count HTML.
	 */
	public static function story_like_count( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'id' => 0,
			),
			'fictopolis-story-like-count'
		);

		$story_id = absint( $atts['id'] );

		// Auto-detect story ID from context if not provided
		if ( ! $story_id ) {
			$story_id = Fictop_Shortcodes::get_current_story_id();
		}

		if ( ! $story_id ) {
			return '';
		}

		// Get like count from Like System
		$count = Fictop_Interactions::get_story_likes( $story_id );

		// Return empty string if no likes
		if ( $count === 0 ) {
			return '';
		}

		// Use _n() for proper translation (singular/plural)
		return sprintf(
			'<span class="fictop-like-count" data-story-id="%1$d" data-count="%2$d" title="%3$s" aria-label="%3$s">%4$s</span>',
			$story_id,
			$count,
			esc_attr( Fictop_Shortcodes::format_number( $count ) ),
			sprintf(
				/* translators: %d: number of likes */
				esc_html( _n( '%d like', '%d likes', $count, 'fictopolis' ) ),
				esc_html( Fictop_Shortcodes::format_engagement_number( $count ) )
			)
		);
	}

	/**
	 * Story rating shortcode
	 *
	 * [fictopolis-story-rating]
	 *
	 * @since 2.0.0
	 * @param array $atts Shortcode attributes (ignored).
	 * @return string Rating HTML.
	 */
	public static function story_rating( $atts ) {
		$story_id = Fictop_Shortcodes::get_current_story_id();

		if ( ! $story_id ) {
			return '';
		}

		// Get rating data from Rating System
		$rating_data = Fictop_Interactions::get_story_rating( $story_id );

		// Return "Not rated" if no ratings
		if ( ! $rating_data || $rating_data->total_votes === 0 ) {
			return '<span class="fictop-rating-compact fictop-no-rating">' . esc_html__( 'Not rated', 'fictopolis' ) . '</span>';
		}

		$rating = $rating_data->average_rating;
		$count = $rating_data->total_votes;

		return sprintf(
			'<span class="fictop-rating-compact fictop-rating-short"><span class="fictop-rating-value">%s</span><span class="fictop-rating-star">&#9733;</span><span class="fictop-rating-count">(%s)</span></span>',
			esc_html( number_format_i18n( $rating, 2 ) ),
			esc_html( number_format_i18n( $count ) )
		);
	}
}
