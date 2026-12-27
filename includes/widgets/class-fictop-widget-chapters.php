<?php
/**
 * Widget: the chapters of the story
 *
 * @package Fictopolis
 * @since 1.0.83
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_Chapters extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_chapters',
			__( 'Fictopolis: chapters', 'fictopolis' ),
			__( 'On a story or chapter: the list of chapters, with the ones already read and the one that is open.', 'fictopolis' ),
			__( 'Chapters', 'fictopolis' )
		);
	}

	/**
	 * Get what the widget shows.
	 *
	 * @param array $settings Settings.
	 * @return string HTML.
	 */
	protected function get_content( $settings ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		global $wpdb;

		$chapters = array();
		$story_id = Fictop_Shortcodes::get_current_story_id();
		if ( $story_id ) {
			$chapters = wp_list_filter( Fictop_Shortcodes_Navigation::get_story_chapters( $story_id ), array( 'post_status' => 'publish' ) );
		}
		if ( ! $chapters ) {
			return '';
		}

		$user_id = fictop_get_effective_current_user_id();
		$read    = array();
		$new     = array();
		if ( $user_id ) {
			$read = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT i.chapter_id FROM {$wpdb->prefix}fictop_interactions i INNER JOIN {$wpdb->posts} p ON p.ID = i.chapter_id WHERE i.user_id = %d AND i.interaction_type = 'read' AND p.post_parent = %d",
					$user_id,
					$story_id
				)
			);
			$new  = Fictop_Member_Stats::get_new_chapters( $user_id );
		}

		$html = '<ol class="fictop-widget-chapters">';
		foreach ( $chapters as $chapter ) {
			$is_open = get_the_ID() === $chapter->ID;
			$mark    = '';
			if ( $is_open ) {
				$mark = __( 'you are here', 'fictopolis' );
			} elseif ( in_array( $chapter->ID, array_map( 'absint', $read ), true ) ) {
				$mark = __( 'already read', 'fictopolis' );
			} elseif ( in_array( $chapter->ID, $new, true ) ) {
				$mark = __( 'new', 'fictopolis' );
			}
			$html .= '<li><a href="' . esc_url( get_permalink( $chapter ) ) . '"' . ( $is_open ? ' aria-current="page"' : '' ) . '><span>' . esc_html( fictop_get_chapter_notification_label( $chapter ) ) . '</span>'
				. ( '' === $mark ? '' : ' <small>' . esc_html( $mark ) . '</small>' ) . '</a></li>';
		}

		return $html . '</ol>';
	}
}
