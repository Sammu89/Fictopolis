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
		add_shortcode( 'user-reading-history', array( __CLASS__, 'user_reading_history' ) );
	}

	/**
	 * User reading history shortcode
	 *
	 * [user-reading-history]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Reading history list HTML.
	 */
	public static function user_reading_history( $atts ) {
		global $wpdb;

		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			return self::login_prompt( __( 'Please log in to view your reading history.', 'fictopolis' ) );
		}

		$atts = shortcode_atts( array(
			'limit' => 20,
		), $atts, 'user-reading-history' );

		$user_id = get_current_user_id();

		$history = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.chapter_id, TIMESTAMPDIFF(SECOND, i.updated_at, NOW()) AS age
				FROM {$wpdb->prefix}fictop_interactions i
				INNER JOIN {$wpdb->posts} c ON c.ID = i.chapter_id
				INNER JOIN {$wpdb->posts} s ON s.ID = c.post_parent
				WHERE i.user_id = %d AND i.interaction_type = 'read'
				AND c.post_type = 'fictopolis_chapter' AND c.post_status = 'publish'
				AND s.post_type = 'fictopolis_story' AND s.post_status = 'publish'
				ORDER BY i.updated_at DESC, i.id DESC
				LIMIT %d",
				$user_id,
				absint( $atts['limit'] )
			)
		);

		if ( empty( $history ) ) {
			return '<div class="fictop-reading-history fictop-empty-state"><p>' . esc_html__( 'No reading history yet. Start reading stories!', 'fictopolis' ) . '</p></div>';
		}

		// Build output
		$output = '<div class="fictop-reading-history">';
		$output .= '<h2>' . esc_html__( 'Recently Read', 'fictopolis' ) . '</h2>';
		$output .= '<ul class="fictop-history-list">';

		foreach ( $history as $item ) {
			$chapter = get_post( $item->chapter_id );
			$story   = get_post( $chapter->post_parent );
			if ( ! fictop_current_user_can_view_post( $story->ID ) ) {
				continue;
			}

			$chapter_url = get_permalink( $chapter->ID );
			$story_url = get_permalink( $story->ID );
			$time_ago = human_time_diff( time() - (int) $item->age );

			$output .= '<li class="fictop-history-item">';
			$output .= '<div class="fictop-history-info">';
			$output .= '<h3><a href="' . esc_url( $story_url ) . '">' . esc_html( $story->post_title ) . '</a></h3>';
			$output .= '<p class="fictop-history-chapter">';
			$output .= '<a href="' . esc_url( $chapter_url ) . '">' . esc_html( Fictop_Shortcodes_Navigation::get_chapter_display_title( $chapter->ID, $chapter->post_title ) ) . '</a>';
			$output .= '</p>';
			$output .= '<p class="fictop-history-meta">';
			$output .= sprintf(
				/* translators: %s: time ago */
				esc_html__( 'Read %s ago', 'fictopolis' ),
				esc_html( $time_ago )
			);
			$output .= '</p>';
			$output .= '</div>';
			$output .= '</li>';
		}

		$output .= '</ul>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Generate login prompt HTML
	 *
	 * @since 1.0.0
	 * @param string $message Message to display.
	 * @return string Login prompt HTML.
	 */
	private static function login_prompt( $message ) {
		$login_url = wp_login_url( fictop_get_current_url() );
		$register_url = wp_registration_url();

		$output = '<div class="fictop-login-prompt">';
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

	/**
	 * Get current user's favorites count
	 *
	 * Public helper method for templates to get the favorites count.
	 *
	 * @since 1.0.0
	 * @param int $user_id Optional user ID (defaults to current user).
	 * @return int Count of favorited stories.
	 */
	public static function get_favorites_count( $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return 0;
		}

		// Use cached follows count (5 minute cache)
		$cache_key = 'fictop_follows_count_' . $user_id;
		$cached = get_transient( $cache_key );

		if ( false !== $cached ) {
			return absint( $cached );
		}

		global $wpdb;
		$interactions_table = $wpdb->prefix . 'fictop_interactions';

		// Get total count
		$count = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$interactions_table} WHERE user_id = %d AND interaction_type = 'follow'",
			$user_id
		) );

		$count = absint( $count );

		// Cache for 5 minutes
		set_transient( $cache_key, $count, 5 * MINUTE_IN_SECONDS );

		return max( 0, $count );
	}
}
