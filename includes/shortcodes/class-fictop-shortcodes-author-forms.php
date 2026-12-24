<?php
/**
 * Author Forms Shortcodes Class
 *
 * Main coordinator class that delegates to specialized handlers for story/chapter/profile operations.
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
 * Class Fictop_Shortcodes_Author_Forms
 *
 * Coordinator for author dashboard forms. Delegates to specialized handler classes.
 *
 * @since 1.0.0
 */
class Fictop_Shortcodes_Author_Forms {

	/**
	 * Registration flag to prevent duplicate registration
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Register author forms shortcodes and handlers
	 *
	 * Loads and registers all specialized handler classes for different domains.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		// Prevent duplicate registration
		if ( self::$registered ) {
			return;
		}
		self::$registered = true;

		// Load handler classes
		require_once plugin_dir_path( __FILE__ ) . '../handlers/class-fictop-story-handler.php';
		require_once plugin_dir_path( __FILE__ ) . '../handlers/class-fictop-chapter-handler.php';
		require_once plugin_dir_path( __FILE__ ) . '../handlers/class-fictop-profile-handler.php';

		// Register all handlers
		Fictop_Story_Handler::register();
		Fictop_Chapter_Handler::register();
		Fictop_Profile_Handler::register();
	}
}
