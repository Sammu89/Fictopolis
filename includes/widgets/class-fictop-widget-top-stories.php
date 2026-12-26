<?php
/**
 * Widget: the stories with the highest numbers
 *
 * @package Fictopolis
 * @since 1.0.83
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_Top_Stories extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_top_stories',
			__( 'Fictopolis: top stories', 'fictopolis' ),
			__( 'The most read, commented, rated or followed stories of the site.', 'fictopolis' ),
			__( 'Most read', 'fictopolis' ),
			array(
				'order' => array(
					'label'   => __( 'Which ones', 'fictopolis' ),
					'default' => 'view_count',
					'options' => array(
						'view_count'       => __( 'Most read', 'fictopolis' ),
						'comment_count'    => __( 'Most commented', 'fictopolis' ),
						'rating_avg_total' => __( 'Best rated', 'fictopolis' ),
						'follow_count'     => __( 'Most followed', 'fictopolis' ),
					),
				),
			) + self::count_field( 5 )
		);
	}

	/**
	 * Get the title, which says how the stories are chosen.
	 *
	 * @param array $settings Settings.
	 * @return string
	 */
	protected function get_default_title( $settings ) {
		return $this->fields['order']['options'][ $settings['order'] ];
	}

	/**
	 * Get what the widget shows.
	 *
	 * @param array $settings Settings.
	 * @return string HTML.
	 */
	protected function get_content( $settings ) {
		$stories = array();
		foreach ( Fictop_Widgets::get_stories( $settings['order'], $settings['count'] ) as $row ) {
			$number = $row->{$settings['order']};
			if ( 'rating_avg_total' === $settings['order'] ) {
				$text = '★ ' . number_format_i18n( $number, 1 );
			} elseif ( 'comment_count' === $settings['order'] ) {
				/* translators: %s: number of comments */
				$text = sprintf( _n( '%s comment', '%s comments', $number, 'fictopolis' ), number_format_i18n( $number ) );
			} elseif ( 'follow_count' === $settings['order'] ) {
				/* translators: %s: number of followers */
				$text = sprintf( _n( '%s follower', '%s followers', $number, 'fictopolis' ), number_format_i18n( $number ) );
			} else {
				/* translators: %s: number of views */
				$text = sprintf( _n( '%s view', '%s views', $number, 'fictopolis' ), number_format_i18n( $number ) );
			}
			$stories[ $row->story_id ] = $text;
		}

		return Fictop_Widgets::get_story_list( $stories, true );
	}
}
