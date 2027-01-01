<?php
/**
 * Pieces: the shortcodes that a layout can have, with common names
 *
 * @package Fictopolis
 * @since 1.0.65
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Pieces {

	/**
	 * Get the pieces of a page, in groups.
	 *
	 * @param string $page Page: 'story', 'chapter' or 'profile'.
	 * @return array<string,array{label:string,pieces:array<string,string[]>}> Name and description of each shortcode.
	 */
	public static function get_groups( $page ) {
		$groups = 'story' === $page ? self::get_story_groups() : ( 'chapter' === $page ? self::get_chapter_groups() : self::get_profile_groups() );

		if ( 'profile' !== $page ) {
			$groups['author'] = array(
				'label'  => __( 'About the author', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-author-avatar' => array( __( 'Photo of the author', 'fictopolis' ), __( 'The picture of the author', 'fictopolis' ) ),
					'fictopolis-author-bio'    => array( __( 'Text of the author', 'fictopolis' ), __( 'What the author wrote about themselves', 'fictopolis' ) ),
				),
			);
		}
		$groups['any'] = array(
			'label'  => __( 'On any page', 'fictopolis' ),
			'pieces' => array(
				'fictopolis-trending-stories'      => array( __( 'Trending stories', 'fictopolis' ), __( 'The most read in these days', 'fictopolis' ) ),
				'fictopolis-most-viewed-stories'   => array( __( 'Most viewed', 'fictopolis' ), __( 'The most read of all time', 'fictopolis' ) ),
				'fictopolis-most-followed-stories' => array( __( 'Most followed', 'fictopolis' ), __( 'The ones with the most followers', 'fictopolis' ) ),
				'fictopolis-top-rated-stories'     => array( __( 'Best ratings', 'fictopolis' ), __( 'The ones with the best rating', 'fictopolis' ) ),
			),
		);

		return $groups;
	}

	/**
	 * Get every piece, for the pages, posts and widgets that are not a layout.
	 *
	 * The groups follow the names of the shortcodes. A piece that needs a story, a chapter or an author says so.
	 *
	 * @since 1.0.95
	 * @return array<string,array{label:string,pieces:array<string,string[]>}> Name and description of each shortcode.
	 */
	public static function get_all_groups() {
		$groups = array(
			'general' => array(
				'label'  => __( 'General', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-home'                => array( __( 'Home page', 'fictopolis' ), __( 'The blocks chosen for the home page', 'fictopolis' ) ),
					'fictopolis-search-bar'          => array( __( 'Search and filters', 'fictopolis' ), __( 'The search of the list of stories. Put the results below it', 'fictopolis' ) ),
					'fictopolis-search-results'      => array( __( 'Search results', 'fictopolis' ), __( 'The stories that the search found, or all of them', 'fictopolis' ) ),
					'fictopolis-reading-history'     => array( __( 'Reading history', 'fictopolis' ), __( 'The last chapters that the person read. Only they see it', 'fictopolis' ) ),
					'fictopolis-login-form'          => array( __( 'Login form', 'fictopolis' ), __( 'To enter the site', 'fictopolis' ) ),
					'fictopolis-register-form'       => array( __( 'Registration form', 'fictopolis' ), __( 'To create an account', 'fictopolis' ) ),
					'fictopolis-password-reset-form' => array( __( 'Password form', 'fictopolis' ), __( 'To ask for a new password', 'fictopolis' ) ),
				),
			),
			'story'   => array(
				'label'  => __( 'Story', 'fictopolis' ),
				'where'  => __( 'For story and chapter pages, and their sidebars.', 'fictopolis' ),
				'pieces' => array(),
			),
			'chapter' => array(
				'label'  => __( 'Chapter', 'fictopolis' ),
				'where'  => __( 'For chapter pages, and their sidebar.', 'fictopolis' ),
				'pieces' => array(),
			),
			'author'  => array(
				'label'  => __( 'Author', 'fictopolis' ),
				'where'  => __( 'For profile, story and chapter pages, and their sidebars.', 'fictopolis' ),
				'pieces' => array(),
			),
		);

		// The profile goes first, because it has the shortest names for the pieces of an author.
		foreach ( array( 'profile', 'story', 'chapter' ) as $page ) {
			foreach ( self::get_groups( $page ) as $page_group ) {
				foreach ( $page_group['pieces'] as $shortcode => $texts ) {
					// It is not a shortcode: only the templates put these buttons.
					if ( 'fictopolis-action-buttons' === $shortcode ) {
						continue;
					}

					$key = preg_match( '/^fictopolis-(story|chapter|author)-/', $shortcode, $match ) ? $match[1] : 'general';
					if ( isset( $groups[ $key ]['pieces'][ $shortcode ] ) ) {
						continue;
					}
					if ( isset( $groups[ $key ]['where'] ) ) {
						// Several groups have a piece with the same name, such as "Views".
						$texts = array( $groups[ $key ]['label'] . ': ' . $texts[0], $texts[1] . '. ' . $groups[ $key ]['where'] );
					}
					$groups[ $key ]['pieces'][ $shortcode ] = $texts;
				}
			}
		}

		return $groups;
	}

	/**
	 * Get the pieces of the story page.
	 *
	 * @return array[]
	 */
	private static function get_story_groups() {
		$groups = array(
			'story'      => array(
				'label'  => __( 'Story', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-story-title'     => array( __( 'Title and author', 'fictopolis' ), __( 'The name of the story, the author and the dates', 'fictopolis' ) ),
					'fictopolis-story-author'      => array( __( 'Author', 'fictopolis' ), __( 'Only the name, with a link to the profile', 'fictopolis' ) ),
					'fictopolis-story-cover'     => array( __( 'Cover', 'fictopolis' ), __( 'The picture of the story', 'fictopolis' ) ),
					'fictopolis-story-cover-small'      => array( __( 'Small cover', 'fictopolis' ), __( 'The cover in a small size', 'fictopolis' ) ),
					'fictopolis-story-intro'            => array( __( 'Summary', 'fictopolis' ), __( 'The text that presents the story', 'fictopolis' ) ),
					'fictopolis-story-status'           => array( __( 'Status', 'fictopolis' ), __( 'Example: Ongoing', 'fictopolis' ) ),
					'fictopolis-story-featured-badge'      => array( __( 'Featured badge', 'fictopolis' ), __( 'Only shows on featured stories', 'fictopolis' ) ),
					'fictopolis-story-published' => array( __( 'Publication date', 'fictopolis' ), __( 'When it was published', 'fictopolis' ) ),
					'fictopolis-story-updated'     => array( __( 'Last update', 'fictopolis' ), __( 'Only shows if it changed later', 'fictopolis' ) ),
				),
			),
			'categories' => array(
				'label'  => __( 'Classifications', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-story-genres' => array( __( 'Genres', 'fictopolis' ), __( 'Example: Romance, Mystery', 'fictopolis' ) ),
					'fictopolis-story-fandoms'      => array( __( 'Fandoms', 'fictopolis' ), __( 'Example: Harry Potter', 'fictopolis' ) ),
					'fictopolis-story-age-badge'    => array( __( 'Age rating', 'fictopolis' ), __( 'Example: 16+', 'fictopolis' ) ),
					'fictopolis-story-warnings'     => array( __( 'Warnings', 'fictopolis' ), __( 'Example: Violence', 'fictopolis' ) ),
					'fictopolis-story-tags' => array( __( 'Tags', 'fictopolis' ), __( 'The words that the author chose', 'fictopolis' ) ),
					'fictopolis-story-language'     => array( __( 'Language', 'fictopolis' ), __( 'The language it is written in', 'fictopolis' ) ),
					'fictopolis-story-classifications'   => array( __( 'All the categories together', 'fictopolis' ), __( 'Everything above, in one list', 'fictopolis' ) ),
				),
			),
			'chapters'   => array(
				'label'  => __( 'Chapters', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-story-first-chapter'           => array( __( 'Start reading', 'fictopolis' ), __( 'Button to the first chapter', 'fictopolis' ) ),
					'fictopolis-story-latest-chapter'          => array( __( 'Latest chapter', 'fictopolis' ), __( 'Button to the most recent chapter', 'fictopolis' ) ),
					'fictopolis-story-chapter-list'           => array( __( 'List of chapters', 'fictopolis' ), __( 'All the chapters, with links', 'fictopolis' ) ),
					'fictopolis-story-chapter-dropdown' => array( __( 'Go to the chapter', 'fictopolis' ), __( 'A box to choose the chapter', 'fictopolis' ) ),
				),
			),
			'numbers'    => array(
				'label'  => __( 'Numbers', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-story-chapter-count'            => array( __( 'Number of chapters', 'fictopolis' ), __( 'Example: 12', 'fictopolis' ) ),
					'fictopolis-story-word-count' => array( __( 'Number of words', 'fictopolis' ), __( 'Example: 45,000', 'fictopolis' ) ),
					'fictopolis-story-view-count'               => array( __( 'Views', 'fictopolis' ), __( 'How many times it was seen', 'fictopolis' ) ),
					'fictopolis-story-like-count'               => array( __( 'Likes', 'fictopolis' ), __( 'How many likes it got', 'fictopolis' ) ),
					'fictopolis-story-follow-count'        => array( __( 'Followers', 'fictopolis' ), __( 'How many people follow it', 'fictopolis' ) ),
					'fictopolis-story-rating'      => array( __( 'Average rating', 'fictopolis' ), __( 'The stars of the readers', 'fictopolis' ) ),
				),
			),
			'buttons'    => array(
				'label'  => __( 'Buttons and comments', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-action-buttons' => array( __( 'Buttons of the page', 'fictopolis' ), __( 'Follow or subscribe, share, RSS, report', 'fictopolis' ) ),
					'fictopolis-story-follow-button'       => array( __( 'Follow', 'fictopolis' ), __( 'Only the button to follow or subscribe', 'fictopolis' ) ),
					'fictopolis-story-comments'            => array( __( 'Comments', 'fictopolis' ), __( 'Read and write comments', 'fictopolis' ) ),
				),
			),
			'links'      => array(
				'label'  => __( 'Links to other stories', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-story-series'       => array( _x( 'Series', 'singular', 'fictopolis' ), __( 'The series it belongs to', 'fictopolis' ) ),
					'fictopolis-story-translations' => array( __( 'Translations', 'fictopolis' ), __( 'The same story in other languages', 'fictopolis' ) ),
					'fictopolis-story-collections'  => array( __( 'Collections', 'fictopolis' ), __( 'Save it in a collection', 'fictopolis' ) ),
					'fictopolis-author-more-stories'   => array( __( 'More from this author', 'fictopolis' ), __( 'Other stories of the author', 'fictopolis' ) ),
				),
			),
		);

		foreach ( Fictop_Custom_Taxonomies::get_active_taxonomies() as $taxonomy ) {
			$groups['categories']['pieces'][ Fictop_Custom_Taxonomies::SHORTCODE_PREFIX . $taxonomy['slug'] ] = array( $taxonomy['name'], __( 'A category that this site created', 'fictopolis' ) );
		}

		return $groups;
	}

	/**
	 * Get the pieces of the chapter page.
	 *
	 * @return array[]
	 */
	private static function get_chapter_groups() {
		return array(
			'chapter' => array(
				'label'  => __( 'Chapter', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-chapter-content'   => array( __( 'Chapter text', 'fictopolis' ), __( 'Required. Without it, there is nothing to read', 'fictopolis' ) ),
					'fictopolis-chapter-title'     => array( __( 'Chapter title', 'fictopolis' ), __( 'The name of the chapter', 'fictopolis' ) ),
					'fictopolis-chapter-label'            => array( __( 'Chapter number', 'fictopolis' ), __( 'Example: Chapter 3', 'fictopolis' ) ),
					'fictopolis-chapter-image'     => array( __( 'Chapter picture', 'fictopolis' ), __( 'The picture at the top, if there is one', 'fictopolis' ) ),
					'fictopolis-chapter-length'           => array( __( 'Words and reading time', 'fictopolis' ), __( 'Example: 1,200 words, 5 min', 'fictopolis' ) ),
					'fictopolis-chapter-published' => array( __( 'Publication date', 'fictopolis' ), __( 'When it was published', 'fictopolis' ) ),
					'fictopolis-chapter-updated'   => array( __( 'Last update', 'fictopolis' ), __( 'Only shows if it changed later', 'fictopolis' ) ),
					'fictopolis-chapter-state'     => array( __( 'Read and favorite', 'fictopolis' ), __( 'Says if the reader read it or has it in the favorites', 'fictopolis' ) ),
					'fictopolis-chapter-view-count'       => array( __( 'Views', 'fictopolis' ), __( 'How many times it was seen', 'fictopolis' ) ),
					'fictopolis-chapter-translations'     => array( __( 'Translations', 'fictopolis' ), __( 'The chapter in other languages', 'fictopolis' ) ),
				),
			),
			'moving'  => array(
				'label'  => __( 'Move through the story', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-chapter-nav'            => array( __( 'Previous and next', 'fictopolis' ), __( 'Buttons to change chapter', 'fictopolis' ) ),
					'fictopolis-story-chapter-dropdown' => array( __( 'Go to the chapter', 'fictopolis' ), __( 'A box to choose the chapter', 'fictopolis' ) ),
					'fictopolis-story-title'      => array( __( 'Story title', 'fictopolis' ), __( 'The name of the story and the author', 'fictopolis' ) ),
					'fictopolis-story-cover-small'       => array( __( 'Small cover', 'fictopolis' ), __( 'The cover of the story', 'fictopolis' ) ),
				),
			),
			'buttons' => array(
				'label'  => __( 'Buttons and comments', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-chapter-rating-form'       => array( __( 'Rate', 'fictopolis' ), __( 'The stars for the reader to vote', 'fictopolis' ) ),
					'fictopolis-chapter-like-dislike'       => array( __( 'Like and dislike', 'fictopolis' ), __( 'The like buttons', 'fictopolis' ) ),
					'fictopolis-action-buttons' => array( __( 'Buttons of the page', 'fictopolis' ), __( 'Favorite, mark as read, share, report', 'fictopolis' ) ),
					'fictopolis-chapter-comments'          => array( __( 'Comments', 'fictopolis' ), __( 'Read and write comments', 'fictopolis' ) ),
				),
			),
			'end'     => array(
				'label'  => __( 'At the end of the chapter', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-author-more-stories' => array( __( 'More from this author', 'fictopolis' ), __( 'Other stories of the author', 'fictopolis' ) ),
				),
			),
		);
	}

	/**
	 * Get the pieces of the profile page.
	 *
	 * @return array[]
	 */
	private static function get_profile_groups() {
		return array(
			'person'  => array(
				'label'  => __( 'Person', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-author-avatar'             => array( __( 'Photo', 'fictopolis' ), __( 'The picture of the member', 'fictopolis' ) ),
					'fictopolis-author-name'       => array( __( 'Name', 'fictopolis' ), __( 'The name that others see', 'fictopolis' ) ),
					'fictopolis-author-bio'                => array( __( 'About me', 'fictopolis' ), __( 'The text that the person wrote', 'fictopolis' ) ),
					'fictopolis-author-member-since'  => array( __( 'Member since', 'fictopolis' ), __( 'When the account was created', 'fictopolis' ) ),
					'fictopolis-author-summary'            => array( __( 'Numbers in one line', 'fictopolis' ), __( 'Example: 7 stories · 32 chapters · here since May 2026', 'fictopolis' ) ),
					'fictopolis-action-buttons' => array( __( 'Buttons of the page', 'fictopolis' ), __( 'Follow the author, share, report', 'fictopolis' ) ),
				),
			),
			'stories' => array(
				'label'  => __( 'Stories', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-author-works'              => array( __( 'Stories, series and collections', 'fictopolis' ), __( 'Each one in its tab', 'fictopolis' ) ),
					'fictopolis-author-story-list'         => array( __( 'All the stories', 'fictopolis' ), __( 'The stories of the person', 'fictopolis' ) ),
					'fictopolis-author-coauthored-stories' => array( __( 'Stories with others', 'fictopolis' ), __( 'The ones written with another person', 'fictopolis' ) ),
					'fictopolis-author-ongoing-stories'    => array( __( 'Ongoing stories', 'fictopolis' ), __( 'Only the ones that have not ended', 'fictopolis' ) ),
					'fictopolis-author-completed-stories'  => array( __( 'Completed stories', 'fictopolis' ), __( 'Only the finished ones', 'fictopolis' ) ),
					'fictopolis-author-featured-stories'   => array( __( 'Featured stories', 'fictopolis' ), __( 'Only the featured ones', 'fictopolis' ) ),
				),
			),
			'numbers' => array(
				'label'  => __( 'Numbers', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-author-story-count'    => array( __( 'Number of stories', 'fictopolis' ), __( 'Example: 7', 'fictopolis' ) ),
					'fictopolis-author-chapter-count' => array( __( 'Number of chapters', 'fictopolis' ), __( 'Example: 32', 'fictopolis' ) ),
					'fictopolis-author-word-count'    => array( __( 'Number of words', 'fictopolis' ), __( 'Example: 85,000', 'fictopolis' ) ),
					'fictopolis-author-view-count'    => array( __( 'Views', 'fictopolis' ), __( 'Of all the stories together', 'fictopolis' ) ),
					'fictopolis-author-rating' => array( __( 'Average rating', 'fictopolis' ), __( 'Of all the stories together', 'fictopolis' ) ),
					'fictopolis-author-stats'          => array( __( 'All the numbers together', 'fictopolis' ), __( 'The numbers in one box', 'fictopolis' ) ),
				),
			),
		);
	}
}
