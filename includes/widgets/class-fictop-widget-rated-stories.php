<?php
/**
 * Widget: the stories that readers rated last
 *
 * @package Fictopolis
 * @since 1.0.88
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_Rated_Stories extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_rated_stories',
			__( 'Fictopolis: recently rated stories', 'fictopolis' ),
			__( 'The stories that readers rated last.', 'fictopolis' ),
			__( 'Recently rated', 'fictopolis' ),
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
		foreach ( Fictop_Widgets::get_recently_rated_stories( $settings['count'] ) as $row ) {
			$stories[ $row->story_id ] = '★ ' . number_format_i18n( $row->rating_avg_total, 1 );
		}

		return Fictop_Widgets::get_story_list( $stories );
	}
}
