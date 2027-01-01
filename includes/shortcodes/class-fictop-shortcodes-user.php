<?php
/**
 * User Dashboard Shortcodes Class
 *
 * Handles all user dashboard-related shortcodes.
 *
 * @package Fictopolis
 * @subpackage Shortcodes
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Shortcodes_User
 *
 * User dashboard and personal library shortcodes.
 *
 * @since 1.0.0
 */
class Fictop_Shortcodes_User {


	/**
	 * Register user dashboard shortcodes
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		// Note: [user-dashboard] shortcode removed - dashboard now uses template-dashboard.php
		add_shortcode( 'fictopolis-reading-history', array( __CLASS__, 'user_reading_history' ) );
	}

	/**
	 * User reading history shortcode
	 *
	 * [fictopolis-reading-history]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Reading history list HTML.
	 */
	public static function user_reading_history( $atts ) {
		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			return self::login_prompt( __( 'Please log in to view your reading history.', 'fictopolis' ) );
		}

		$atts = shortcode_atts(
			array(
				'limit' => 20,
			),
			$atts,
			'fictopolis-reading-history'
		);
		$list = self::get_reading_history( get_current_user_id(), absint( $atts['limit'] ) );

		if ( '' === $list ) {
			return '<div class="fictop-reading-history fictop-empty-state"><p>' . esc_html__( 'No reading history yet. Start reading stories!', 'fictopolis' ) . '</p></div>';
		}

		return '<div class="fictop-reading-history"><h2>' . esc_html__( 'Recently Read', 'fictopolis' ) . '</h2>' . $list . '</div>';
	}

	/**
	 * Get the list of the last chapters that a person read. Show it only to that person.
	 *
	 * @since 1.0.88
	 * @param int $user_id User ID. Must be the current user, who decides which stories can show.
	 * @param int $limit   Number of chapters.
	 * @return string HTML, or an empty string without chapters.
	 */
	public static function get_reading_history( $user_id, $limit = 20 ) {
		global $wpdb;

		$history = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.chapter_id, c.post_parent AS story_id, TIMESTAMPDIFF(SECOND, i.updated_at, NOW()) AS age
				FROM {$wpdb->prefix}fictop_interactions i
				INNER JOIN {$wpdb->posts} c ON c.ID = i.chapter_id
				INNER JOIN {$wpdb->posts} s ON s.ID = c.post_parent
				WHERE i.user_id = %d AND i.interaction_type = 'read'
				AND c.post_type = 'fictopolis_chapter' AND c.post_status = 'publish'
				AND s.post_type = 'fictopolis_story' AND s.post_status = 'publish'
				ORDER BY i.updated_at DESC, i.id DESC
				LIMIT %d",
				$user_id,
				$limit
			)
		);

		$items = '';
		foreach ( $history as $item ) {
			$chapter_id = absint( $item->chapter_id );
			$story_id   = absint( $item->story_id );
			if ( ! fictop_current_user_can_view_post( $story_id ) ) {
				continue;
			}

			$chapter_title = Fictop_Shortcodes_Navigation::get_chapter_display_title( $chapter_id, get_post_field( 'post_title', $chapter_id ) );
			/* translators: %s: time ago */
			$read_ago = sprintf( __( 'Read %s ago', 'fictopolis' ), human_time_diff( time() - (int) $item->age ) );

			$items .= '<li class="fictop-row"><span class="fictop-row-cover" aria-hidden="true">' . fictop_get_story_cover_html( $story_id, '44px' ) . '</span>'
				. '<div class="fictop-row-text"><a href="' . esc_url( get_permalink( $story_id ) ) . '">' . esc_html( get_the_title( $story_id ) ) . '</a>'
				. '<p><a href="' . esc_url( get_permalink( $chapter_id ) ) . '">' . esc_html( $chapter_title ) . '</a> · ' . esc_html( $read_ago ) . '</p></div></li>';
		}

		return '' === $items ? '' : '<ul class="fictop-rows">' . $items . '</ul>';
	}

	/**
	 * Generate login prompt HTML
	 *
	 * @since 1.0.0
	 * @param string $message Message to display.
	 * @return string Login prompt HTML.
	 */
	private static function login_prompt( $message ) {
		$login_url    = wp_login_url( fictop_get_current_url() );
		$register_url = wp_registration_url();

		$output  = '<div class="fictop-login-prompt">';
		$output .= '<p>' . esc_html( $message ) . '</p>';
		$output .= '<p>';
		$output .= '<a href="' . esc_url( $login_url ) . '" class="fictop-button">' . esc_html__( 'Log In', 'fictopolis' ) . '</a> ';

		if ( get_option( 'users_can_register' ) ) {
			$output .= '<a href="' . esc_url( $register_url ) . '" class="fictop-button secondary">' . esc_html__( 'Register', 'fictopolis' ) . '</a>';
		}

		$output .= '</p>';
		$output .= '</div>';

		return $output;
	}
}
