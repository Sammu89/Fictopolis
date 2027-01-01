<?php
/**
 * Information that the story list, the story page and the chapter page show.
 *
 * @package Fictopolis
 * @since 1.0.30
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Display
 */
class Fictop_Display {

	/**
	 * Option that stores the hidden items of each page.
	 *
	 * It has the hidden ones, so that an item added by a later version shows.
	 */
	const OPTION_NAME = 'fictop_display_hidden';

	/**
	 * Parts of the page templates that belong to an item: a class of the element, a shortcode, or both.
	 */
	const TEMPLATE_PARTS = array(
		'story'   => array(
			'cover'        => array( 'fictop-story-featured-image', 'fictopolis-story-cover' ),
			'age'          => array( '', 'fictopolis-story-age-badge' ),
			'genres'       => array( 'fictop-story-meta-details-left', 'fictopolis-story-genres' ),
			'language'     => array( '', 'fictopolis-story-language' ),
			'translations' => array( '', 'fictopolis-story-translations' ),
			'fandoms'      => array( '', 'fictopolis-story-fandoms' ),
			'views'        => array( 'fictop-story-metric-views', 'fictopolis-story-view-count' ),
			'chapters'     => array( 'fictop-story-metric-chapters', 'fictopolis-story-chapter-count' ),
			'words'        => array( 'fictop-story-metric-words', 'fictopolis-story-word-count' ),
			'likes'        => array( 'fictop-story-metric-likes', 'fictopolis-story-like-count' ),
			'followers'    => array( 'fictop-story-metric-followers', 'fictopolis-story-follow-count' ),
			'rating'       => array( 'fictop-story-metric-rating', 'fictopolis-story-rating' ),
			'tags'         => array( 'fictop-story-tags-row', 'fictopolis-story-tags' ),
			'more'         => array( '', 'fictopolis-author-more-stories' ),
		),
		'chapter' => array(
			'cover'        => array( '', 'fictopolis-chapter-image' ),
			'published'    => array( 'fictop-published', 'fictopolis-chapter-published' ),
			'updated'      => array( 'fictop-updated', 'fictopolis-chapter-updated' ),
			'translations' => array( '', 'fictopolis-chapter-translations' ),
			'rating'       => array( 'fictop-chapter-rating', '' ),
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
				'label'       => __( 'Story list', 'fictopolis' ),
				'description' => __( 'What you turn off here does not show in the list or in Details. Also for the stories in profiles, series, collections and the home page. The title and the author always show.', 'fictopolis' ),
				'items'       => array(
					'cover'        => __( 'Cover', 'fictopolis' ),
					'fandoms'      => __( 'Fandoms', 'fictopolis' ),
					'chapters'     => __( 'Number of chapters', 'fictopolis' ),
					'words'        => __( 'Number of words', 'fictopolis' ),
					'status'       => __( 'Status', 'fictopolis' ),
					'age'          => __( 'Age rating', 'fictopolis' ),
					'rating'       => __( 'Average rating', 'fictopolis' ),
					'summary'      => __( 'Summary', 'fictopolis' ),
					'genres'       => __( 'Genres', 'fictopolis' ),
					'warnings'     => __( 'Warnings', 'fictopolis' ),
					'tags'         => __( 'Tags', 'fictopolis' ),
					'custom'       => __( 'Other categories', 'fictopolis' ),
					'language'     => __( 'Language', 'fictopolis' ),
					'translations' => __( 'Translations', 'fictopolis' ),
					'views'        => __( 'Views', 'fictopolis' ),
					'likes'        => __( 'Likes', 'fictopolis' ),
					'followers'    => __( 'Followers', 'fictopolis' ),
					'date'         => __( 'Date', 'fictopolis' ),
				),
			),
			'card'    => array(
				'label'       => __( 'In sight in the list', 'fictopolis' ),
				'description' => __( 'What you turn off here leaves the card, and readers still find it when they open Details.', 'fictopolis' ),
				'items'       => array(
					'fandoms'  => __( 'Fandoms', 'fictopolis' ),
					'chapters' => __( 'Number of chapters', 'fictopolis' ),
					'words'    => __( 'Number of words', 'fictopolis' ),
					'status'   => __( 'Status', 'fictopolis' ),
					'age'      => __( 'Age rating', 'fictopolis' ),
					'rating'   => __( 'Average rating', 'fictopolis' ),
				),
			),
			'story'   => array(
				'label'       => __( 'Story page', 'fictopolis' ),
				'description' => __( 'Views, words, likes and rating also leave the list of chapters. The title, the author, the dates, the status, the summary and the chapters always show.', 'fictopolis' ),
				'items'       => array(
					'cover'        => __( 'Cover', 'fictopolis' ),
					'age'          => __( 'Age rating', 'fictopolis' ),
					'genres'       => __( 'Genres', 'fictopolis' ),
					'language'     => __( 'Language', 'fictopolis' ),
					'translations' => __( 'Translations', 'fictopolis' ),
					'views'        => __( 'Views', 'fictopolis' ),
					'chapters'     => __( 'Number of chapters', 'fictopolis' ),
					'words'        => __( 'Number of words', 'fictopolis' ),
					'likes'        => __( 'Likes', 'fictopolis' ),
					'followers'    => __( 'Followers', 'fictopolis' ),
					'rating'       => __( 'Average rating', 'fictopolis' ),
					'warnings'     => __( 'Warnings', 'fictopolis' ),
					'fandoms'      => __( 'Fandoms', 'fictopolis' ),
					'custom'       => __( 'Other categories', 'fictopolis' ),
					'licence'      => __( 'Licence', 'fictopolis' ),
					'tags'         => __( 'Tags', 'fictopolis' ),
					'more'         => __( 'More from this author', 'fictopolis' ),
				),
			),
			'chapter' => array(
				'label'       => __( 'Chapter page', 'fictopolis' ),
				'description' => __( 'The titles, the author, the text and the links to other chapters always show.', 'fictopolis' ),
				'items'       => array(
					'cover'        => __( 'Cover', 'fictopolis' ),
					'published'    => __( 'Publication date', 'fictopolis' ),
					'updated'      => __( 'Date of the last update', 'fictopolis' ),
					'translations' => __( 'Translations', 'fictopolis' ),
					'rating'       => __( 'Rate and like the chapter', 'fictopolis' ),
				),
			),
		);
	}

	/**
	 * Check whether a page shows an item.
	 *
	 * @param string $page Page: 'list', 'card', 'story' or 'chapter'. 'card' is what the list shows before the reader opens Details.
	 * @param string $item Item.
	 * @return bool
	 */
	public static function shows( $page, $item ) {
		$hidden = get_option( self::OPTION_NAME, array() );

		return empty( $hidden[ $page ] ) || ! in_array( $item, $hidden[ $page ], true );
	}

	/**
	 * Keep the hidden items that a page has.
	 *
	 * @since 1.0.69
	 * @param string $page  Page.
	 * @param mixed  $items List of items, or a text with commas between them.
	 * @return string[]
	 */
	public static function sanitize_items( $page, $items ) {
		$items = is_string( $items ) ? explode( ',', $items ) : $items;
		$known = array_keys( self::get_pages()[ $page ]['items'] );

		return array_values( array_intersect( $known, is_array( $items ) ? array_filter( $items, 'is_string' ) : array() ) );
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
		return preg_replace( '/<div[^>]*\bfictop-story-(?:stats|meta-details)"[^>]*>(?:\s|<div[^>]*>\s*<\/div>)*<\/div>/', '', $template );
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
