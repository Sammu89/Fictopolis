<?php
/**
 * Widget: stories with the same genres and fandoms
 *
 * @package Fictopolis
 * @since 1.0.83
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_Similar_Stories extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_similar_stories',
			__( 'Fictopolis: similar stories', 'fictopolis' ),
			__( 'On a story or chapter: the stories with more genres, fandoms and classifications in common.', 'fictopolis' ),
			__( 'Similar stories', 'fictopolis' ),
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

		return $story_id ? Fictop_Widgets::get_story_list( Fictop_Widgets::get_similar_stories( $story_id, $settings['count'] ) ) : '';
	}
}
