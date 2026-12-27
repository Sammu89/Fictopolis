<?php
/**
 * Widget: other stories of the author of the page
 *
 * @package Fictopolis
 * @since 1.0.83
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_Same_Author extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_same_author',
			__( 'Fictopolis: more by this author', 'fictopolis' ),
			__( 'On a story or chapter: the most read stories of the same author, without the one that is open.', 'fictopolis' ),
			__( 'More by this author', 'fictopolis' ),
			self::count_field( 3 )
		);
	}

	/**
	 * Get what the widget shows.
	 *
	 * @param array $settings Settings.
	 * @return string HTML.
	 */
	protected function get_content( $settings ) {
		$story_id = Fictop_Shortcodes::get_current_story_id();
		if ( ! $story_id ) {
			return '';
		}

		$stories = array();
		foreach ( Fictop_Widgets::get_stories( 'view_count', $settings['count'] + 1, (int) get_post_field( 'post_author', $story_id ) ) as $row ) {
			if ( (int) $row->story_id === (int) $story_id || count( $stories ) >= $settings['count'] ) {
				continue;
			}
			/* translators: %s: number of chapters */
			$chapters                  = sprintf( _n( '%s chapter', '%s chapters', $row->chapter_count, 'fictopolis' ), number_format_i18n( $row->chapter_count ) );
			$stories[ $row->story_id ] = ( $row->rating_avg_total > 0 ? '★ ' . number_format_i18n( $row->rating_avg_total, 1 ) . ' · ' : '' ) . $chapters;
		}

		return Fictop_Widgets::get_story_list( $stories );
	}
}
