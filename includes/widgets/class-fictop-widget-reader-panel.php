<?php
/**
 * Widget: where the reader stopped, and what is new for them
 *
 * @package Fictopolis
 * @since 1.0.83
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_Reader_Panel extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_reader_panel',
			__( 'Fictopolis: reader panel', 'fictopolis' ),
			__( 'Where the person stopped, their new chapters and notifications. For visitors, it offers an account.', 'fictopolis' ),
			__( 'My corner', 'fictopolis' )
		);
	}

	/**
	 * Get what the widget shows.
	 *
	 * @param array $settings Settings.
	 * @return string HTML.
	 */
	protected function get_content( $settings ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		$user_id = fictop_get_effective_current_user_id();
		if ( ! $user_id ) {
			if ( Fictop_Individual_Mode::is_active() ) {
				return '';
			}

			$html = '<p>' . esc_html__( 'With an account, the site remembers where you stopped and tells you about new chapters.', 'fictopolis' ) . '</p>'
				. '<div class="fictop-buttons"><a href="' . esc_url( wp_login_url( fictop_get_current_url() ) ) . '" class="fictop-button small">' . esc_html__( 'Log In', 'fictopolis' ) . '</a>';
			if ( get_option( 'users_can_register' ) ) {
				$html .= '<a href="' . esc_url( wp_registration_url() ) . '" class="fictop-button small secondary">' . esc_html__( 'Create account', 'fictopolis' ) . '</a>';
			}
			return $html . '</div>';
		}

		// The dashboard already shows all this.
		if ( 'dashboard' === get_query_var( 'fictop_page' ) ) {
			return '';
		}

		$html = '';
		foreach ( Fictop_Member_Stats::get_unfinished( $user_id ) as $next ) {
			$html = '<div class="fictop-row"><span class="fictop-row-cover" aria-hidden="true">' . fictop_get_story_cover_html( $next['story_id'], '44px' ) . '</span>'
				. '<div class="fictop-row-text"><a href="' . esc_url( get_permalink( $next['chapter_id'] ) ) . '">' . esc_html( get_the_title( $next['story_id'] ) ) . '</a>'
				/* translators: %s: chapter, for example "Chapter 3: The door" */
				. '<p>' . esc_html( sprintf( __( 'Continue at %s', 'fictopolis' ), fictop_get_chapter_notification_label( get_post( $next['chapter_id'] ) ) ) ) . '</p></div></div>';
		}

		$new    = count( Fictop_Member_Stats::get_new_chapters( $user_id ) );
		$unread = (int) Fictop_Notifications::get_unread_count( $user_id );
		$links  = array();
		if ( $new ) {
			/* translators: %s: number of chapters */
			$links[ fictop_get_dashboard_url( 'read' ) ] = sprintf( _n( '%s new chapter', '%s new chapters', $new, 'fictopolis' ), number_format_i18n( $new ) );
		}
		if ( $unread ) {
			/* translators: %s: number of notifications */
			$links[ fictop_get_dashboard_url( 'notifications' ) ] = sprintf( _n( '%s notification', '%s notifications', $unread, 'fictopolis' ), number_format_i18n( $unread ) );
		}
		$links[ add_query_arg( 'view', 'follows', fictop_get_dashboard_url( 'read' ) ) ] = __( 'What I follow', 'fictopolis' );

		$html .= '<ul class="fictop-widget-links">';
		foreach ( $links as $url => $label ) {
			$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		}

		return $html . '</ul>';
	}
}
