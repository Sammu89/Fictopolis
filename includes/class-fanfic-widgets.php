<?php
/**
 * Widgets Manager Class
 *
 * Handles registration and loading of all custom widgets.
 *
 * @package FanfictionManager
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Widgets
 *
 * Central manager for all fanfiction widgets.
 *
 * @since 1.0.0
 */
class Fanfic_Widgets {

	/**
	 * Cache time constants (in seconds)
	 */
	const CACHE_RECENT_STORIES = 600;     // 10 minutes
	const CACHE_FEATURED_STORIES = 1800;  // 30 minutes
	const CACHE_followED = 300;         // 5 minutes

	/**
	 * Register all widgets
	 *
	 * Loads widget classes and registers them with WordPress.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register_widgets() {
		// Load widget base class if needed
		if ( ! class_exists( 'WP_Widget' ) ) {
			return;
		}

		// Load widget classes
		require_once FANFIC_INCLUDES_DIR . 'widgets/class-fanfic-widget-recent-stories.php';
		require_once FANFIC_INCLUDES_DIR . 'widgets/class-fanfic-widget-featured-stories.php';
		require_once FANFIC_INCLUDES_DIR . 'widgets/class-fanfic-widget-most-followed.php';

		// Register widgets with WordPress
		register_widget( 'Fanfic_Widget_Recent_Stories' );
		register_widget( 'Fanfic_Widget_Featured_Stories' );
		register_widget( 'Fanfic_Widget_Most_Followed' );
	}

	/**
	 * Get formatted date
	 *
	 * Returns formatted date string.
	 *
	 * @since 1.0.0
	 * @param string $date MySQL date string.
	 * @return string Formatted date.
	 */
	public static function get_formatted_date( $date ) {
		$timestamp = strtotime( $date );
		if ( ! $timestamp ) {
			return '';
		}

		return esc_html( date_i18n( get_option( 'date_format' ), $timestamp ) );
	}

	/**
	 * Render empty state
	 *
	 * Outputs empty state HTML for widgets with no content.
	 *
	 * @since 1.0.0
	 * @param string $message Empty state message.
	 * @return void
	 */
	public static function render_empty_state( $message ) {
		printf(
			'<div class="fanfic-widget-empty"><p>%s</p></div>',
			esc_html( $message )
		);
	}

	/**
	 * Sanitize widget count input
	 *
	 * Ensures count is within valid range.
	 *
	 * @since 1.0.0
	 * @param int $count Input count.
	 * @param int $min   Minimum allowed value.
	 * @param int $max   Maximum allowed value.
	 * @param int $default Default value.
	 * @return int Sanitized count.
	 */
	public static function sanitize_count( $count, $min = 5, $max = 20, $default = 5 ) {
		$count = absint( $count );

		if ( $count < $min || $count > $max ) {
			return $default;
		}

		return $count;
	}

	/**
	 * Render follow count badge
	 *
	 * Outputs follow count badge HTML.
	 *
	 * @since 1.0.0
	 * @param int $count Follow count.
	 * @return string Badge HTML.
	 */
	public static function get_follow_count_badge( $count ) {
		return sprintf(
			'<span class="fanfic-widget-count">%s</span>',
			sprintf(
				/* translators: %d: number of follows */
				_n( '%d follow', '%d follows', $count, 'fanfiction-manager' ),
				absint( $count )
			)
		);
	}
}
