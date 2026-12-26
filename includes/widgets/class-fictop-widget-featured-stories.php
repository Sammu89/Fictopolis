<?php
/**
 * Widget: the featured stories
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_Featured_Stories extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_featured_stories',
			__( 'Fictopolis: featured stories', 'fictopolis' ),
			__( 'The stories that the site features.', 'fictopolis' ),
			__( 'Featured stories', 'fictopolis' ),
			self::count_field( 5 )
		);
	}

	/**
	 * Get what the widget shows.
	 *
	 * @param array $settings Settings.
	 * @return string HTML.
	 */
	protected function get_content( $settings ) {
		$stories = array();
		foreach ( Fictop_Featured_Stories::get_featured_stories( $settings['count'] ) as $story ) {
			$stories[ $story->ID ] = get_the_author_meta( 'display_name', $story->post_author );
		}

		return Fictop_Widgets::get_story_list( $stories );
	}
}
