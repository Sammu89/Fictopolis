<?php
/**
 * RSS feeds of new chapters, for the whole site and for each story.
 *
 * @package FanfictionManager
 * @since 2.14.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Feeds
 *
 * Site: /feed/fanfic/. Story: the story address followed by feed/fanfic/.
 *
 * @since 2.14.0
 */
class Fanfic_Feeds {

	/**
	 * Feed name in the address.
	 */
	const FEED = 'fanfic';

	/**
	 * Words of the chapter that an item shows.
	 */
	const EXCERPT_WORDS = 55;

	/**
	 * Register the feed and its links.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! self::is_enabled() ) {
			return;
		}

		add_feed( self::FEED, array( __CLASS__, 'render' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_links' ), 3 );
	}

	/**
	 * Whether the feeds are on.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) Fanfic_Settings::get_setting( 'enable_feeds', true );
	}

	/**
	 * Get the address of a feed.
	 *
	 * @param int $story_id Optional. Story ID. Without it, the feed of the site.
	 * @return string
	 */
	public static function get_url( $story_id = 0 ) {
		if ( ! $story_id ) {
			return get_feed_link( self::FEED );
		}

		$url = get_permalink( $story_id );

		return false === strpos( $url, '?' )
			? user_trailingslashit( trailingslashit( $url ) . 'feed/' . self::FEED, 'feed' )
			: add_query_arg( 'feed', self::FEED, $url );
	}

	/**
	 * Tell browsers and feed readers about the feeds.
	 *
	 * @return void
	 */
	public static function print_links() {
		$story_id = is_singular( array( 'fanfiction_story', 'fanfiction_chapter' ) ) ? Fanfic_Shortcodes::get_current_story_id() : 0;
		if ( $story_id && fanfic_is_story_publicly_visible( $story_id ) ) {
			self::print_link( self::get_title( $story_id ), self::get_url( $story_id ) );
		}

		self::print_link( self::get_title(), self::get_url() );
	}

	/**
	 * Print a link to a feed for the head of the page.
	 *
	 * @param string $title Feed title.
	 * @param string $url   Feed address.
	 * @return void
	 */
	private static function print_link( $title, $url ) {
		printf( '<link rel="alternate" type="application/rss+xml" title="%s" href="%s" />' . "\n", esc_attr( $title ), esc_url( $url ) );
	}

	/**
	 * Get the plain title of a feed.
	 *
	 * @param int $story_id Optional. Story ID.
	 * @return string
	 */
	private static function get_title( $story_id = 0 ) {
		$site_name = self::decode( get_bloginfo( 'name' ) );

		return $story_id
			/* translators: 1: story title, 2: site name */
			? sprintf( __( '%1$s: new chapters on %2$s', 'fanfiction-manager' ), self::decode( get_post_field( 'post_title', $story_id ) ), $site_name )
			/* translators: %s: site name */
			: sprintf( __( 'New chapters on %s', 'fanfiction-manager' ), $site_name );
	}

	/**
	 * Get the newest chapters that everybody can read.
	 *
	 * @param int $story_id Optional. Only the chapters of this story.
	 * @return WP_Post[]
	 */
	public static function get_chapters( $story_id = 0 ) {
		$args = array(
			'post_type'                      => 'fanfiction_chapter',
			'post_status'                    => 'publish',
			'posts_per_page'                 => max( 1, (int) get_option( 'posts_per_rss', 10 ) ),
			'orderby'                        => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'no_found_rows'                  => true,
			'fanfic_filter_by_parent_status' => true,
			'fanfic_exclude_blocked'         => true,
		);
		if ( $story_id ) {
			$args['post_parent'] = $story_id;
		}

		$query = new WP_Query( $args );

		return $query->posts;
	}

	/**
	 * Print the feed.
	 *
	 * @return void
	 */
	public static function render() {
		// An address with a story in it that does not exist gives an error, and not the feed of the site.
		$story_id = 0;
		if ( is_404() || get_query_var( 'fanfiction_story' ) ) {
			$story_id = is_singular( 'fanfiction_story' ) ? get_queried_object_id() : 0;
			if ( ! $story_id || ! fanfic_is_story_publicly_visible( $story_id ) ) {
				wp_die( esc_html__( 'Story not found.', 'fanfiction-manager' ), '', array( 'response' => 404 ) );
			}
		}

		if ( ! headers_sent() ) {
			header( 'Content-Type: ' . feed_content_type( 'rss2' ) . '; charset=' . get_option( 'blog_charset' ), true );
		}

		echo self::get_xml( $story_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped as XML.
	}

	/**
	 * Build the feed.
	 *
	 * @param int $story_id Optional. Story ID.
	 * @return string RSS 2.0 document.
	 */
	public static function get_xml( $story_id = 0 ) {
		$chapters    = self::get_chapters( $story_id );
		$description = $story_id ? get_post_field( 'post_excerpt', $story_id ) : get_bloginfo( 'description' );
		$link        = $story_id ? get_permalink( $story_id ) : fanfic_get_story_archive_url();

		$xml  = '<?xml version="1.0" encoding="' . esc_attr( get_option( 'blog_charset' ) ) . '"?>' . "\n";
		$xml .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">' . "\n<channel>\n";
		$xml .= self::element( 'title', self::get_title( $story_id ) );
		$xml .= '<atom:link href="' . esc_url( self::get_url( $story_id ) ) . '" rel="self" type="application/rss+xml" />' . "\n";
		$xml .= '<link>' . esc_url( $link ) . "</link>\n";
		$xml .= self::element( 'description', self::to_text( $description ) );
		if ( $chapters ) {
			$xml .= self::element( 'lastBuildDate', get_post_time( DATE_RSS, true, $chapters[0] ) );
		}

		foreach ( $chapters as $chapter ) {
			$label = self::decode( fanfic_get_chapter_notification_label( $chapter ) );
			$title = $story_id ? $label : self::decode( get_post_field( 'post_title', $chapter->post_parent ) ) . ' - ' . $label;

			$xml .= "<item>\n";
			$xml .= self::element( 'title', $title );
			$xml .= '<link>' . esc_url( get_permalink( $chapter ) ) . "</link>\n";
			// The address changes when the author moves the chapter, so readers need something that does not.
			$xml .= '<guid isPermaLink="false">' . esc_url( home_url( '/?p=' . $chapter->ID ) ) . "</guid>\n";
			$xml .= self::element( 'dc:creator', self::decode( get_the_author_meta( 'display_name', $chapter->post_author ) ) );
			$xml .= self::element( 'pubDate', get_post_time( DATE_RSS, true, $chapter ) );
			$xml .= self::element( 'description', self::get_excerpt( $chapter ) );
			$xml .= "</item>\n";
		}

		return $xml . "</channel>\n</rss>\n";
	}

	/**
	 * Get the first words of a chapter.
	 *
	 * A story that asks for the reader's age shows its summary instead, because
	 * a feed cannot ask.
	 *
	 * @param WP_Post $chapter Chapter.
	 * @return string
	 */
	private static function get_excerpt( $chapter ) {
		$age_gate = fanfic_get_story_age_confirmation_data( $chapter->post_parent );
		$text     = $age_gate['active'] ? get_post_field( 'post_excerpt', $chapter->post_parent ) : $chapter->post_content;

		return self::to_text( wp_trim_words( strip_shortcodes( $text ), self::EXCERPT_WORDS ) );
	}

	/**
	 * Build an XML element with text.
	 *
	 * @param string $name Element name.
	 * @param string $text Plain text.
	 * @return string
	 */
	private static function element( $name, $text ) {
		return '<' . $name . '>' . esc_xml( $text ) . '</' . $name . ">\n";
	}

	/**
	 * Turn HTML into plain text.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function to_text( $html ) {
		return trim( self::decode( wp_strip_all_tags( $html ) ) );
	}

	/**
	 * Undo the HTML entities, because XML does not know most of them.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function decode( $text ) {
		$text = html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		// XML does not allow control characters, and one is enough to break the whole feed.
		return preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text );
	}
}
