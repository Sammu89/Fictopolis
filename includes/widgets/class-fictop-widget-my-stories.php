<?php
/**
 * Widget: the stories of the author who is logged in
 *
 * @package Fictopolis
 * @since 1.0.83
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_My_Stories extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_my_stories',
			__( 'Fictopolis: my stories', 'fictopolis' ),
			__( 'The stories of the person, from the most to the least read. Only each author sees their own.', 'fictopolis' ),
			__( 'My stories', 'fictopolis' ),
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
		$user_id = fictop_get_effective_current_user_id();
		$stories = array();
		foreach ( $user_id ? Fictop_Widgets::get_stories( 'view_count', $settings['count'], $user_id ) : array() as $row ) {
			$stories[ $row->story_id ] = implode(
				' · ',
				array(
					/* translators: %s: number of views */
					sprintf( _n( '%s view', '%s views', $row->view_count, 'fictopolis' ), number_format_i18n( $row->view_count ) ),
					/* translators: %s: number of comments */
					sprintf( _n( '%s comment', '%s comments', $row->comment_count, 'fictopolis' ), number_format_i18n( $row->comment_count ) ),
				)
			);
		}
		$list = Fictop_Widgets::get_story_list( $stories );

		return '' === $list ? '' : $list . '<p class="fictop-widget-more"><a href="' . esc_url( fictop_get_dashboard_url( 'write' ) ) . '">' . esc_html__( 'Write a chapter', 'fictopolis' ) . '</a></p>';
	}
}
