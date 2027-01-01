<?php
/**
 * Plugin Name: Fictopolis – Fanfiction Archive
 * Plugin URI: https://github.com/Sammu89/Fictopolis
 * Description: A comprehensive WordPress plugin that transforms WordPress into a dedicated fanfiction publishing platform with frontend-only interface for authors and readers.
 * Version: 1.0.122
 * Update URI: https://github.com/Sammu89/Fictopolis
 * Author: Samuel Leça
 * Author URI: https://github.com/Sammu89
 * Text Domain: fictopolis
 * Domain Path: /languages
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'FICTOP_VERSION', '1.0.122' );
define( 'FICTOP_PLUGIN_FILE', __FILE__ );
define( 'FICTOP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FICTOP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'FICTOP_INCLUDES_DIR', FICTOP_PLUGIN_DIR . 'includes/' );

// Load core class
require_once FICTOP_INCLUDES_DIR . 'class-fictop-core.php';

// Load permalinks check class (must be loaded early for admin notices)
require_once FICTOP_INCLUDES_DIR . 'class-fictop-permalinks-check.php';

// Load flash messages handler
require_once FICTOP_INCLUDES_DIR . 'class-fictop-flash-messages.php';

// WordPress checks who opens the Customizer before the "init" hook, where the rest of the plugin starts
require_once FICTOP_INCLUDES_DIR . 'class-fictop-customizer.php';
add_filter( 'map_meta_cap', array( 'Fictop_Customizer', 'let_fictopolis_admins_in' ), 10, 3 );

// Initialize the plugin on 'init' hook (WordPress 6.7+ requires textdomain loading at init or later)
function fictop_init() {
	Fictop_Core::get_instance();
}
add_action( 'init', 'fictop_init', 0 );

// Activation hook
register_activation_hook( __FILE__, array( 'Fictop_Core', 'activate' ) );

// Deactivation hook
register_deactivation_hook( __FILE__, array( 'Fictop_Core', 'deactivate' ) );

// Updates from GitHub. Not in the version of WordPress.org.
if ( is_file( __DIR__ . '/github-updater/updater.php' ) ) {
	require_once __DIR__ . '/github-updater/updater.php';
}
