<?php
/**
 * Widget: the newest stories
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_Recent_Stories extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_recent_stories',
			__( 'Fictopolis: recent stories', 'fictopolis' ),
			__( 'The newest stories of the site.', 'fictopolis' ),
			__( 'Recent stories', 'fictopolis' ),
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
		foreach ( Fictop_Widgets::get_stories( 'published_date', $settings['count'] ) as $row ) {
			$stories[ $row->story_id ] = get_the_author_meta( 'display_name', $row->author_id );
		}

		return Fictop_Widgets::get_story_list( $stories );
	}
}
