<?php
/**
 * Information that the story list, the story page and the chapter page show.
 *
 * @package FanfictionManager
 * @since 1.0.30
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Display
 */
class Fanfic_Display {

	/**
	 * Option that stores the hidden items of each page.
	 *
	 * It has the hidden ones, so that an item added by a later version shows.
	 */
	const OPTION_NAME = 'fanfic_display_hidden';

	/**
	 * Parts of the page templates that belong to an item: a class of the element, a shortcode, or both.
	 */
	const TEMPLATE_PARTS = array(
		'story'   => array(
			'cover'        => array( 'fanfic-story-featured-image', 'fanfic-story-image' ),
			'age'          => array( '', 'story-age-badge' ),
			'genres'       => array( 'fanfic-story-meta-details-left', 'story-genres-pills' ),
			'language'     => array( '', 'story-language' ),
			'translations' => array( '', 'story-translations' ),
			'fandoms'      => array( '', 'story-fandoms' ),
			'views'        => array( 'fanfic-story-metric-views', 'story-views' ),
			'chapters'     => array( 'fanfic-story-metric-chapters', 'story-chapters' ),
			'words'        => array( 'fanfic-story-metric-words', 'story-word-count-estimate' ),
			'likes'        => array( 'fanfic-story-metric-likes', 'story-likes' ),
			'followers'    => array( 'fanfic-story-metric-followers', 'story-follow-count' ),
			'rating'       => array( 'fanfic-story-metric-rating', 'story-rating-display' ),
			'tags'         => array( 'fanfic-story-tags-row', 'story-visible-tags' ),
			'more'         => array( '', 'more-from-author' ),
		),
		'chapter' => array(
			'cover'        => array( '', 'fanfic-chapter-image' ),
			'published'    => array( 'fanfic-published', 'fanfic-chapter-published' ),
			'updated'      => array( 'fanfic-updated', 'fanfic-chapter-updated' ),
			'translations' => array( '', 'chapter-translations' ),
			'rating'       => array( 'fanfic-chapter-rating', '' ),
		),
	);

	/**
	 * Get the pages and the items that each one can hide.
	 *
	 * @return array<string,array{label:string,description:string,items:array<string,string>}>
	 */
	public static function get_pages() {
		return array(
			'list'    => array(
				'label'       => __( 'Story list', 'fanfiction-manager' ),
				'description' => __( 'Also for the stories in profiles, series, collections and the home page. The title and the author always show.', 'fanfiction-manager' ),
				'items'       => array(
					'cover'        => __( 'Cover', 'fanfiction-manager' ),
					'fandoms'      => __( 'Fandoms', 'fanfiction-manager' ),
					'chapters'     => __( 'Number of chapters', 'fanfiction-manager' ),
					'words'        => __( 'Number of words', 'fanfiction-manager' ),
					'status'       => __( 'Status', 'fanfiction-manager' ),
					'age'          => __( 'Age rating', 'fanfiction-manager' ),
					'rating'       => __( 'Average rating', 'fanfiction-manager' ),
					'summary'      => __( 'Summary', 'fanfiction-manager' ),
					'genres'       => __( 'Genres', 'fanfiction-manager' ),
					'warnings'     => __( 'Warnings', 'fanfiction-manager' ),
					'tags'         => __( 'Tags', 'fanfiction-manager' ),
					'custom'       => __( 'Custom taxonomies', 'fanfiction-manager' ),
					'language'     => __( 'Language', 'fanfiction-manager' ),
					'translations' => __( 'Translations', 'fanfiction-manager' ),
					'views'        => __( 'Views', 'fanfiction-manager' ),
					'likes'        => __( 'Likes', 'fanfiction-manager' ),
					'followers'    => __( 'Followers', 'fanfiction-manager' ),
					'date'         => __( 'Date', 'fanfiction-manager' ),
				),
			),
			'story'   => array(
				'label'       => __( 'Story page', 'fanfiction-manager' ),
				'description' => __( 'Views, words, likes and rating also leave the list of chapters. The title, the author, the dates, the status, the summary and the chapters always show.', 'fanfiction-manager' ),
				'items'       => array(
					'cover'        => __( 'Cover', 'fanfiction-manager' ),
					'age'          => __( 'Age rating', 'fanfiction-manager' ),
					'genres'       => __( 'Genres', 'fanfiction-manager' ),
					'language'     => __( 'Language', 'fanfiction-manager' ),
					'translations' => __( 'Translations', 'fanfiction-manager' ),
					'views'        => __( 'Views', 'fanfiction-manager' ),
					'chapters'     => __( 'Number of chapters', 'fanfiction-manager' ),
					'words'        => __( 'Number of words', 'fanfiction-manager' ),
					'likes'        => __( 'Likes', 'fanfiction-manager' ),
					'followers'    => __( 'Followers', 'fanfiction-manager' ),
					'rating'       => __( 'Average rating', 'fanfiction-manager' ),
					'warnings'     => __( 'Warnings', 'fanfiction-manager' ),
					'fandoms'      => __( 'Fandoms', 'fanfiction-manager' ),
					'custom'       => __( 'Custom taxonomies', 'fanfiction-manager' ),
					'licence'      => __( 'Licence', 'fanfiction-manager' ),
					'tags'         => __( 'Tags', 'fanfiction-manager' ),
					'more'         => __( 'More from this author', 'fanfiction-manager' ),
				),
			),
			'chapter' => array(
				'label'       => __( 'Chapter page', 'fanfiction-manager' ),
				'description' => __( 'The titles, the author, the text and the links to other chapters always show.', 'fanfiction-manager' ),
				'items'       => array(
					'cover'        => __( 'Cover', 'fanfiction-manager' ),
					'published'    => __( 'Publication date', 'fanfiction-manager' ),
					'updated'      => __( 'Date of the last update', 'fanfiction-manager' ),
					'translations' => __( 'Translations', 'fanfiction-manager' ),
					'rating'       => __( 'Rate and like the chapter', 'fanfiction-manager' ),
				),
			),
		);
	}

	/**
	 * Check whether a page shows an item.
	 *
	 * @param string $page Page: 'list', 'story' or 'chapter'.
	 * @param string $item Item.
	 * @return bool
	 */
	public static function shows( $page, $item ) {
		$hidden = get_option( self::OPTION_NAME, array() );

		return empty( $hidden[ $page ] ) || ! in_array( $item, $hidden[ $page ], true );
	}

	/**
	 * Turn the settings form, which has the items that show, into the hidden items.
	 *
	 * @param array $form Unslashed form values: items by page.
	 * @return array<string,string[]>
	 */
	public static function from_form( $form ) {
		$hidden = array();
		foreach ( self::get_pages() as $page => $settings ) {
			$shown           = isset( $form[ $page ] ) && is_array( $form[ $page ] ) ? array_filter( $form[ $page ], 'is_string' ) : array();
			$hidden[ $page ] = array_values( array_diff( array_keys( $settings['items'] ), $shown ) );
		}

		return $hidden;
	}

	/**
	 * Take the hidden items out of a page template.
	 *
	 * @param string $page     Page: 'story' or 'chapter'.
	 * @param string $template Template with shortcodes.
	 * @return string
	 */
	public static function filter_template( $page, $template ) {
		foreach ( self::TEMPLATE_PARTS[ $page ] as $item => $part ) {
			if ( ! self::shows( $page, $item ) ) {
				$template = self::remove_part( $template, $part[0], $part[1] );
			}
		}

		// All the numbers can be hidden, and the empty list would leave its lines.
		return preg_replace( '/<div[^>]*\bfanfic-story-(?:stats|meta-details)"[^>]*>(?:\s|<div[^>]*>\s*<\/div>)*<\/div>/', '', $template );
	}

	/**
	 * Take an element and a shortcode out of a template.
	 *
	 * @param string $template  Template with shortcodes.
	 * @param string $css_class Class of the element, which has no element of the same type inside. Empty for none.
	 * @param string $shortcode Shortcode. Empty for none.
	 * @return string
	 */
	public static function remove_part( $template, $css_class, $shortcode ) {
		if ( '' !== $css_class ) {
			$template = preg_replace( '/<(\w+)[^>]*(?<![\w-])' . preg_quote( $css_class, '/' ) . '(?![\w-])[^>]*>.*?<\/\1>/is', '', $template );
		}
		if ( '' !== $shortcode ) {
			$template = preg_replace( '/\[' . preg_quote( $shortcode, '/' ) . '(?![\w-])[^\]]*\]/', '', $template );
		}

		return $template;
	}
}
