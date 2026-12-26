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
					'author-avatar' => array( __( 'Photo of the author', 'fictopolis' ), __( 'The picture of the author', 'fictopolis' ) ),
					'author-bio'    => array( __( 'Text of the author', 'fictopolis' ), __( 'What the author wrote about themselves', 'fictopolis' ) ),
				),
			);
		}
		$groups['any'] = array(
			'label'  => __( 'On any page', 'fictopolis' ),
			'pieces' => array(
				'trending-stories'      => array( __( 'Trending stories', 'fictopolis' ), __( 'The most read in these days', 'fictopolis' ) ),
				'most-viewed-stories'   => array( __( 'Most viewed', 'fictopolis' ), __( 'The most read of all time', 'fictopolis' ) ),
				'most-followed-stories' => array( __( 'Most followed', 'fictopolis' ), __( 'The ones with the most followers', 'fictopolis' ) ),
				'top-rated-stories'     => array( __( 'Best ratings', 'fictopolis' ), __( 'The ones with the best rating', 'fictopolis' ) ),
			),
		);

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
					'fictop-story-title'     => array( __( 'Title and author', 'fictopolis' ), __( 'The name of the story, the author and the dates', 'fictopolis' ) ),
					'story-author-link'      => array( __( 'Author', 'fictopolis' ), __( 'Only the name, with a link to the profile', 'fictopolis' ) ),
					'fictop-story-image'     => array( __( 'Cover', 'fictopolis' ), __( 'The picture of the story', 'fictopolis' ) ),
					'story-cover-small'      => array( __( 'Small cover', 'fictopolis' ), __( 'The cover in a small size', 'fictopolis' ) ),
					'story-intro'            => array( __( 'Summary', 'fictopolis' ), __( 'The text that presents the story', 'fictopolis' ) ),
					'story-status'           => array( __( 'Status', 'fictopolis' ), __( 'Example: Ongoing', 'fictopolis' ) ),
					'story-is-featured'      => array( __( 'Featured badge', 'fictopolis' ), __( 'Only shows on featured stories', 'fictopolis' ) ),
					'story-publication-date' => array( __( 'Publication date', 'fictopolis' ), __( 'When it was published', 'fictopolis' ) ),
					'story-last-updated'     => array( __( 'Last update', 'fictopolis' ), __( 'When it last changed', 'fictopolis' ) ),
				),
			),
			'categories' => array(
				'label'  => __( 'Classifications', 'fictopolis' ),
				'pieces' => array(
					'story-genres-pills' => array( __( 'Genres', 'fictopolis' ), __( 'Example: Romance, Mystery', 'fictopolis' ) ),
					'story-fandoms'      => array( __( 'Fandoms', 'fictopolis' ), __( 'Example: Harry Potter', 'fictopolis' ) ),
					'story-age-badge'    => array( __( 'Age rating', 'fictopolis' ), __( 'Example: 16+', 'fictopolis' ) ),
					'story-warnings'     => array( __( 'Warnings', 'fictopolis' ), __( 'Example: Violence', 'fictopolis' ) ),
					'story-visible-tags' => array( __( 'Tags', 'fictopolis' ), __( 'The words that the author chose', 'fictopolis' ) ),
					'story-language'     => array( __( 'Language', 'fictopolis' ), __( 'The language it is written in', 'fictopolis' ) ),
					'story-taxonomies'   => array( __( 'All the categories together', 'fictopolis' ), __( 'Everything above, in one list', 'fictopolis' ) ),
				),
			),
			'chapters'   => array(
				'label'  => __( 'Chapters', 'fictopolis' ),
				'pieces' => array(
					'first-chapter'           => array( __( 'Start reading', 'fictopolis' ), __( 'Button to the first chapter', 'fictopolis' ) ),
					'latest-chapter'          => array( __( 'Latest chapter', 'fictopolis' ), __( 'Button to the most recent chapter', 'fictopolis' ) ),
					'chapters-list'           => array( __( 'List of chapters', 'fictopolis' ), __( 'All the chapters, with links', 'fictopolis' ) ),
					'story-chapters-dropdown' => array( __( 'Go to the chapter', 'fictopolis' ), __( 'A box to choose the chapter', 'fictopolis' ) ),
				),
			),
			'numbers'    => array(
				'label'  => __( 'Numbers', 'fictopolis' ),
				'pieces' => array(
					'story-chapters'            => array( __( 'Number of chapters', 'fictopolis' ), __( 'Example: 12', 'fictopolis' ) ),
					'story-word-count-estimate' => array( __( 'Number of words', 'fictopolis' ), __( 'Example: 45,000', 'fictopolis' ) ),
					'story-views'               => array( __( 'Views', 'fictopolis' ), __( 'How many times it was seen', 'fictopolis' ) ),
					'story-likes'               => array( __( 'Likes', 'fictopolis' ), __( 'How many likes it got', 'fictopolis' ) ),
					'story-follow-count'        => array( __( 'Followers', 'fictopolis' ), __( 'How many people follow it', 'fictopolis' ) ),
					'story-rating-display'      => array( __( 'Average rating', 'fictopolis' ), __( 'The stars of the readers', 'fictopolis' ) ),
				),
			),
			'buttons'    => array(
				'label'  => __( 'Buttons and comments', 'fictopolis' ),
				'pieces' => array(
					'fictopolis-action-buttons' => array( __( 'Buttons of the page', 'fictopolis' ), __( 'Follow, share, RSS, report', 'fictopolis' ) ),
					'story-follow-button'       => array( __( 'Follow', 'fictopolis' ), __( 'Only the button to follow', 'fictopolis' ) ),
					'story-comments'            => array( __( 'Comments', 'fictopolis' ), __( 'Read and write comments', 'fictopolis' ) ),
				),
			),
			'links'      => array(
				'label'  => __( 'Links to other stories', 'fictopolis' ),
				'pieces' => array(
					'story-series'       => array( _x( 'Series', 'singular', 'fictopolis' ), __( 'The series it belongs to', 'fictopolis' ) ),
					'story-translations' => array( __( 'Translations', 'fictopolis' ), __( 'The same story in other languages', 'fictopolis' ) ),
					'story-collections'  => array( __( 'Collections', 'fictopolis' ), __( 'Save it in a collection', 'fictopolis' ) ),
					'more-from-author'   => array( __( 'More from this author', 'fictopolis' ), __( 'Other stories of the author', 'fictopolis' ) ),
				),
			),
		);

		foreach ( Fictop_Custom_Taxonomies::get_active_taxonomies() as $taxonomy ) {
			$groups['categories']['pieces'][ 'story-' . $taxonomy['slug'] ] = array( $taxonomy['name'], __( 'A category that this site created', 'fictopolis' ) );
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
					'fictop-chapter-content'   => array( __( 'Chapter text', 'fictopolis' ), __( 'Required. Without it, there is nothing to read', 'fictopolis' ) ),
					'fictop-chapter-title'     => array( __( 'Chapter title', 'fictopolis' ), __( 'The name of the chapter', 'fictopolis' ) ),
					'chapter-label'            => array( __( 'Chapter number', 'fictopolis' ), __( 'Example: Chapter 3', 'fictopolis' ) ),
					'fictop-chapter-image'     => array( __( 'Chapter picture', 'fictopolis' ), __( 'The picture at the top, if there is one', 'fictopolis' ) ),
					'chapter-length'           => array( __( 'Words and reading time', 'fictopolis' ), __( 'Example: 1,200 words, 5 min', 'fictopolis' ) ),
					'fictop-chapter-published' => array( __( 'Publication date', 'fictopolis' ), __( 'When it was published', 'fictopolis' ) ),
					'fictop-chapter-updated'   => array( __( 'Last update', 'fictopolis' ), __( 'Only shows if it changed later', 'fictopolis' ) ),
					'chapter-view-count'       => array( __( 'Views', 'fictopolis' ), __( 'How many times it was seen', 'fictopolis' ) ),
					'chapter-translations'     => array( __( 'Translations', 'fictopolis' ), __( 'The chapter in other languages', 'fictopolis' ) ),
				),
			),
			'moving'  => array(
				'label'  => __( 'Move through the story', 'fictopolis' ),
				'pieces' => array(
					'chapters-nav'            => array( __( 'Previous and next', 'fictopolis' ), __( 'Buttons to change chapter', 'fictopolis' ) ),
					'story-chapters-dropdown' => array( __( 'Go to the chapter', 'fictopolis' ), __( 'A box to choose the chapter', 'fictopolis' ) ),
					'fictop-story-title'      => array( __( 'Story title', 'fictopolis' ), __( 'The name of the story and the author', 'fictopolis' ) ),
					'story-cover-small'       => array( __( 'Small cover', 'fictopolis' ), __( 'The cover of the story', 'fictopolis' ) ),
				),
			),
			'buttons' => array(
				'label'  => __( 'Buttons and comments', 'fictopolis' ),
				'pieces' => array(
					'chapter-rating-form'       => array( __( 'Rate', 'fictopolis' ), __( 'The stars for the reader to vote', 'fictopolis' ) ),
					'fictop-like-dislike'       => array( __( 'Like and dislike', 'fictopolis' ), __( 'The like buttons', 'fictopolis' ) ),
					'fictopolis-action-buttons' => array( __( 'Buttons of the page', 'fictopolis' ), __( 'Bookmark, mark as read, share, report', 'fictopolis' ) ),
					'chapter-comments'          => array( __( 'Comments', 'fictopolis' ), __( 'Read and write comments', 'fictopolis' ) ),
				),
			),
			'end'     => array(
				'label'  => __( 'At the end of the chapter', 'fictopolis' ),
				'pieces' => array(
					'more-from-author' => array( __( 'More from this author', 'fictopolis' ), __( 'Other stories of the author', 'fictopolis' ) ),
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
					'author-avatar'             => array( __( 'Photo', 'fictopolis' ), __( 'The picture of the member', 'fictopolis' ) ),
					'author-display-name'       => array( __( 'Name', 'fictopolis' ), __( 'The name that others see', 'fictopolis' ) ),
					'author-bio'                => array( __( 'About me', 'fictopolis' ), __( 'The text that the person wrote', 'fictopolis' ) ),
					'author-registration-date'  => array( __( 'Member since', 'fictopolis' ), __( 'When the account was created', 'fictopolis' ) ),
					'author-summary'            => array( __( 'Numbers in one line', 'fictopolis' ), __( 'Example: 7 stories · 32 chapters · here since May 2026', 'fictopolis' ) ),
					'fictopolis-action-buttons' => array( __( 'Buttons of the page', 'fictopolis' ), __( 'Follow the author, share, report', 'fictopolis' ) ),
				),
			),
			'stories' => array(
				'label'  => __( 'Stories', 'fictopolis' ),
				'pieces' => array(
					'author-works'              => array( __( 'Stories, series and collections', 'fictopolis' ), __( 'Each one in its tab', 'fictopolis' ) ),
					'author-story-list'         => array( __( 'All the stories', 'fictopolis' ), __( 'The stories of the person', 'fictopolis' ) ),
					'author-coauthored-stories' => array( __( 'Stories with others', 'fictopolis' ), __( 'The ones written with another person', 'fictopolis' ) ),
					'author-ongoing-stories'    => array( __( 'Ongoing stories', 'fictopolis' ), __( 'Only the ones that have not ended', 'fictopolis' ) ),
					'author-completed-stories'  => array( __( 'Completed stories', 'fictopolis' ), __( 'Only the finished ones', 'fictopolis' ) ),
					'author-featured-stories'   => array( __( 'Featured stories', 'fictopolis' ), __( 'Only the featured ones', 'fictopolis' ) ),
				),
			),
			'numbers' => array(
				'label'  => __( 'Numbers', 'fictopolis' ),
				'pieces' => array(
					'author-story-count'    => array( __( 'Number of stories', 'fictopolis' ), __( 'Example: 7', 'fictopolis' ) ),
					'author-total-chapters' => array( __( 'Number of chapters', 'fictopolis' ), __( 'Example: 32', 'fictopolis' ) ),
					'author-total-words'    => array( __( 'Number of words', 'fictopolis' ), __( 'Example: 85,000', 'fictopolis' ) ),
					'author-total-views'    => array( __( 'Views', 'fictopolis' ), __( 'Of all the stories together', 'fictopolis' ) ),
					'author-average-rating' => array( __( 'Average rating', 'fictopolis' ), __( 'Of all the stories together', 'fictopolis' ) ),
					'author-stats'          => array( __( 'All the numbers together', 'fictopolis' ), __( 'The numbers in one box', 'fictopolis' ) ),
				),
			),
		);
	}
}
