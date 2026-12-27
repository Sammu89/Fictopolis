<?php
/**
 * Pretty Permalinks Check and Management
 *
 * Handles detection, enforcement, and automatic fixing of WordPress Pretty Permalinks requirement.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Fictop_Permalinks_Check
 *
 * Manages Pretty Permalinks dependency for the Fictopolis plugin.
 */
class Fictop_Permalinks_Check {

    /**
     * Singleton instance
     *
     * @var Fictop_Permalinks_Check
     */
    private static $instance = null;

    /**
     * Get singleton instance
     *
     * @return Fictop_Permalinks_Check
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor - Private to enforce singleton
     */
    private function __construct() {
        // Initialize hooks
        $this->init_hooks();
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        // Admin notices
        add_action('admin_notices', array($this, 'show_admin_notice'));

        // Handle Fix button action
        add_action('admin_init', array($this, 'handle_fix_permalinks'));

    }

    /**
     * Check if Pretty Permalinks are enabled
     *
     * @return bool True if enabled, false otherwise
     */
    public static function are_permalinks_enabled() {
        $permalink_structure = get_option('permalink_structure');
        return !empty($permalink_structure);
    }

    /**
     * Activation check - Called during plugin activation
     *
     * Allows plugin to activate even if Pretty Permalinks are disabled.
     * The plugin will show admin notices and disable functionality until permalinks are enabled.
     *
     * @since 1.0.0
     */
    public static function check_on_activation() {
        // Allow activation to proceed even if permalinks are disabled
        // The admin notice system will alert users and plugin functionality
        // will be disabled via should_disable_plugin() checks throughout the codebase

        // Set a transient to show the permalink warning immediately after activation
        if (!self::are_permalinks_enabled()) {
            set_transient('fictop_show_permalink_warning', true, 60);
        }
    }

    /**
     * Show admin notice if permalinks are disabled
     */
    public function show_admin_notice() {
        // Only show to administrators
        if (!current_user_can('manage_options')) {
            return;
        }

        // Don't show on permalink settings page (they're already there)
        $screen = get_current_screen();
        if ($screen && $screen->id === 'options-permalink') {
            return;
        }

        // Check if this is right after activation
        $just_activated = get_transient('fictop_show_permalink_warning');
        if ($just_activated) {
            delete_transient('fictop_show_permalink_warning');
        }

        // Check if permalinks are disabled
        if (!self::are_permalinks_enabled()) {
            $fix_url = wp_nonce_url(
                admin_url('admin.php?action=fictop_fix_permalinks'),
                'fictop_fix_permalinks',
                'fictop_permalinks_nonce'
            );

            ?>
            <div class="notice notice-error">
                <p>
                    <strong><?php echo $just_activated ? '⚠️ ' : ''; ?><?php esc_html_e( 'Fictopolis requires Pretty Permalinks to be enabled to function correctly.', 'fictopolis' ); ?></strong>
                </p>
                <p>
                    <?php esc_html_e( 'Your WordPress site is currently using "Plain" permalinks, which are not compatible with this plugin. The plugin functionality is disabled until this is resolved.', 'fictopolis' ); ?>
                </p>
                <p>
                    <a href="<?php echo esc_url($fix_url); ?>" class="button button-primary">
                        <?php esc_html_e( 'Auto-Fix Permalinks', 'fictopolis' ); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('options-permalink.php')); ?>" class="button button-secondary">
                        <?php esc_html_e( 'Configure Manually', 'fictopolis' ); ?>
                    </a>
                </p>
                <p class="description">
                    <?php
                    printf(
                        /* translators: %s: permalink structure */
                        esc_html__( 'The "Auto-Fix Permalinks" button will set your permalink structure to %s.', 'fictopolis' ),
                        '<code>/%postname%/</code>'
                    );
                    ?>
                </p>
            </div>
            <?php
        } elseif (isset($_GET['fictop_permalinks_fixed']) && $_GET['fictop_permalinks_fixed'] === '1') {
            // Show success notice after fixing
            ?>
            <div class="notice notice-success is-dismissible">
                <h2><?php esc_html_e( 'Success!', 'fictopolis' ); ?></h2>
                <p>
                    <strong><?php esc_html_e( 'Pretty Permalinks have been successfully enabled.', 'fictopolis' ); ?></strong>
                </p>
                <p>
                    <?php
                    printf(
                        /* translators: %s: permalink structure */
                        esc_html__( 'Your permalink structure is now set to %s. The Fictopolis plugin is now fully active and ready to use.', 'fictopolis' ),
                        '<code>/%postname%/</code>'
                    );
                    ?>
                </p>
            </div>
            <?php
        }
    }

    /**
     * Handle the Fix Permalinks action
     */
    public function handle_fix_permalinks() {
        // Check if this is our action
        if (!isset($_GET['action']) || $_GET['action'] !== 'fictop_fix_permalinks') {
            return;
        }

        // Verify nonce
        if (!isset($_GET['fictop_permalinks_nonce']) ||
            !wp_verify_nonce( sanitize_key( $_GET['fictop_permalinks_nonce'] ), 'fictop_fix_permalinks')) {
            wp_die( esc_html__( 'Security check failed. Please try again.', 'fictopolis' ) );
        }

        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'fictopolis' ) );
        }

        // Set permalink structure to /%postname%/ (multilingual-friendly)
        update_option('permalink_structure', '/%postname%/');

        // Flush rewrite rules immediately
        flush_rewrite_rules();

        // Redirect back to admin with success message
        wp_safe_redirect( add_query_arg(
            array('fictop_permalinks_fixed' => '1'),
            admin_url('index.php')
        ));
        exit;
    }


    /**
     * Check if plugin functionality should be disabled
     *
     * Returns true if permalinks are disabled and plugin should not function.
     *
     * @return bool
     */
    public static function should_disable_plugin() {
        return !self::are_permalinks_enabled();
    }
}

// Initialize the permalinks check
Fictop_Permalinks_Check::get_instance();
