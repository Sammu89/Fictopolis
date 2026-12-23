<?php
/**
 * Core Plugin Class
 *
 * Handles plugin initialization, activation, and deactivation.
 *
 * @package FanfictionManager
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Fanfic_Core class
 */
class Fanfic_Core {

	/**
	 * Single instance of the class
	 *
	 * @var Fanfic_Core
	 */
	private static $instance = null;

	/**
	 * Tracks current bootstrap stage for post-delete debugging.
	 *
	 * @var string
	 */
	private $post_delete_stage = 'bootstrap';

	/**
	 * Get singleton instance
	 *
	 * @return Fanfic_Core
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->load_dependencies();
		// Load text domain immediately before any hooks (WordPress 6.7+ compatibility)
		$this->load_textdomain();
		$this->init_hooks();
	}

	/**
	 * Whether the current request is the setup wizard admin page.
	 *
	 * @return bool
	 */
	private function is_wizard_admin_page() {
		if ( ! is_admin() || ! isset( $_GET['page'] ) ) {
			return false;
		}

		$page = sanitize_key( wp_unslash( $_GET['page'] ) );
		return 'fanfic-setup-wizard' === $page;
	}

	/**
	 * Whether post-delete debug logging is enabled.
	 *
	 * @return bool
	 */
	private function is_post_delete_debug_enabled() {
		static $enabled = null;

		if ( null !== $enabled ) {
			return $enabled;
		}

		$enabled = (bool) get_transient( 'fanfic_post_delete_debug' );
		return $enabled;
	}

	/**
	 * Log post-delete debug messages with memory metrics.
	 *
	 * @param string $message Debug message.
	 * @param array  $context Optional context data.
	 * @return void
	 */
	private function log_post_delete_debug( $message, $context = array() ) {
		if ( ! $this->is_post_delete_debug_enabled() ) {
			return;
		}

		$memory_mb = round( memory_get_usage( true ) / 1024 / 1024 );
		$peak_mb   = round( memory_get_peak_usage( true ) / 1024 / 1024 );
		$line      = 'Fanfic Post-Delete Debug: ' . $message . ' | mem=' . $memory_mb . 'MB peak=' . $peak_mb . 'MB';

		if ( ! empty( $context ) ) {
			$line .= ' | context=' . wp_json_encode( $context );
		}

		error_log( $line );
	}

	/**
	 * Mark the current post-delete debug stage.
	 *
	 * @param string $stage Stage name.
	 * @param array  $context Optional context data.
	 * @return void
	 */
	private function mark_post_delete_stage( $stage, $context = array() ) {
		$this->post_delete_stage = $stage;
		$this->log_post_delete_debug( 'stage=' . $stage, $context );
	}

	/**
	 * Register shutdown diagnostics to capture post-delete fatals.
	 *
	 * @return void
	 */
	private function register_post_delete_shutdown_debugger() {
		if ( ! $this->is_post_delete_debug_enabled() ) {
			return;
		}

		register_shutdown_function( array( $this, 'handle_post_delete_debug_shutdown' ) );
	}

	/**
	 * Shutdown diagnostics for post-delete debugging.
	 *
	 * @return void
	 */
	public function handle_post_delete_debug_shutdown() {
		if ( ! $this->is_post_delete_debug_enabled() ) {
			return;
		}

		$error = error_get_last();
		if ( ! empty( $error ) ) {
			$is_fatal = in_array(
				$error['type'],
				array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR ),
				true
			);
			if ( $is_fatal ) {
				$this->log_post_delete_debug(
					'fatal_shutdown',
					array(
						'stage'     => $this->post_delete_stage,
						'message'   => isset( $error['message'] ) ? $error['message'] : '',
						'file'      => isset( $error['file'] ) ? $error['file'] : '',
						'line'      => isset( $error['line'] ) ? (int) $error['line'] : 0,
						'request'   => isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
						'is_wizard' => $this->is_wizard_admin_page(),
					)
				);
				return;
			}
		}

		$this->log_post_delete_debug(
			'shutdown_ok',
			array(
				'stage'     => $this->post_delete_stage,
				'request'   => isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
				'is_wizard' => $this->is_wizard_admin_page(),
			)
		);

		if ( $this->is_wizard_admin_page() ) {
			delete_transient( 'fanfic_post_delete_debug' );
		}
	}

	/**
	 * Load plugin dependencies
	 */
	private function load_dependencies() {
		// Phase 1: Database Setup (must be available for activation hook)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-database-setup.php';

		// Load cache class first (used by many other classes)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-cache.php';

		// Load cache functions first (used by many other classes)
		require_once FANFIC_INCLUDES_DIR . 'cache/story-cache.php';

		// Load cache hooks class (handles automatic cache invalidation)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-cache-hooks.php';

		// Load security classes (Phase 4: Security Hardening)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-rate-limit.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-security.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-cache-manager.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-ajax-security.php';

		// Load AJAX handlers (Phase 5: Unified AJAX endpoints)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-ajax-handlers.php';

		// Load URL Manager (centralized URL management - replaces Rewrite, Dynamic_Pages, URL_Builder)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-url-manager.php';

		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-post-types.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-taxonomies.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-roles-caps.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-validation.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-auto-draft-warning.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-slug-tracker.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-redirects.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-templates.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-shortcodes.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-author-dashboard.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-comments.php';

		// Unified interactions system
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-interactions.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-cron-cleanup.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-privacy.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-media-cleanup.php';

		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-follows.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-coauthors.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-story-list.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-series.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-collections.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-reading-progress.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-batch-loader.php';

		// Load input validation class (used by email/notification systems)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-input-validation.php';

		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-notifications.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-notification-preferences.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-email-templates.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-email-sender.php';

		// Load new email subscription and queue systems
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-email-subscriptions.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-email-queue.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-author-demotion.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-story-status-automation.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-featured-stories.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-settings-transfer.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-export.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-import.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-author-transfer.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-widgets.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-seo.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-fandoms.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-warnings.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-languages.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-translations.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-custom-taxonomies.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-licence.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-search-index.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-chapter-text-index.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-feeds.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-moderation-log.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-moderation-messages.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-blacklist.php';
		require_once FANFIC_INCLUDES_DIR . 'functions.php';
		require_once FANFIC_INCLUDES_DIR . 'fanfic-story-card.php';

		// Load Settings class (needed by cron jobs in all contexts)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-settings.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-appearance.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-home.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-display.php';

		// Load Homepage State helper (used by Settings and other classes)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-homepage-state.php';

		// Load URL Schema (shared by admin and frontend)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-url-schema.php';

		// Load URL Builder (shared by admin and frontend)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-url-builder.php';

		// Load admin classes
		if ( is_admin() ) {
			require_once FANFIC_INCLUDES_DIR . 'admin/class-fanfic-cache-admin.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-wizard.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-stories-table.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-url-config.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-taxonomies-admin.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-moderation.php';
			// Load WP_List_Table implementation for moderation queue
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-moderation-table.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-blocks-table.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-messages-table.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-moderation-stamps.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-users-admin.php';
			require_once FANFIC_INCLUDES_DIR . 'admin/class-fanfic-export-import-admin.php';
			require_once FANFIC_INCLUDES_DIR . 'admin/class-fanfic-fandoms-admin.php';
			require_once FANFIC_INCLUDES_DIR . 'admin/class-fanfic-warnings-admin.php';
			require_once FANFIC_INCLUDES_DIR . 'admin/class-fanfic-languages-admin.php';
			require_once FANFIC_INCLUDES_DIR . 'admin/class-fanfic-custom-taxonomies-admin.php';
			require_once FANFIC_INCLUDES_DIR . 'admin/class-fanfic-docs-admin.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-debug-generator.php';
			require_once FANFIC_INCLUDES_DIR . 'class-fanfic-admin.php';
		}
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		$this->register_post_delete_shutdown_debugger();
		$is_wizard_admin_page = $this->is_wizard_admin_page();
		$this->mark_post_delete_stage(
			'init_hooks:start',
			array(
				'is_admin'             => is_admin(),
				'is_wizard_admin_page' => $is_wizard_admin_page,
			)
		);

		// Ensure database schema exists even if activation hook was skipped.
		$this->mark_post_delete_stage( 'init_hooks:maybe_initialize_database:start' );
		$this->maybe_initialize_database();
		$this->mark_post_delete_stage( 'init_hooks:maybe_initialize_database:done' );

		// Initialize post types
		add_action( 'init', array( 'Fanfic_Post_Types', 'register' ) );

		// Initialize taxonomies
		add_action( 'init', array( 'Fanfic_Taxonomies', 'register' ) );
		add_filter( 'wp_revisions_to_keep', 'fanfic_filter_revisions_to_keep', 10, 2 );

		// Initialize roles and capabilities filter
		Fanfic_Roles_Caps::init();

		// Update role names with translations after init hook
		add_action( 'init', array( 'Fanfic_Roles_Caps', 'update_role_names' ), 1 );

		// Initialize template system
		Fanfic_Templates::init();

		// Initialize shortcodes
		Fanfic_Shortcodes::init();

		// Initialize admin interface (only in admin)
		if ( is_admin() ) {
			$this->mark_post_delete_stage( 'init_hooks:admin_modules:start' );
			$this->mark_post_delete_stage( 'init_hooks:admin_modules:cache_wizard_settings:start' );
			Fanfic_Cache_Admin::init();
			Fanfic_Wizard::get_instance(); // Initialize wizard singleton
			Fanfic_Settings::init();
			Fanfic_Debug_Generator::init();
			$this->mark_post_delete_stage( 'init_hooks:admin_modules:cache_wizard_settings:done' );

			// Classification table health checks and rebuild handler.
			add_action( 'init', array( 'Fanfic_Database_Setup', 'check_missing_classification_tables' ) );
			add_action( 'admin_notices', array( 'Fanfic_Database_Setup', 'missing_classification_notice' ) );
			add_action( 'admin_post_fanfic_rebuild_classification', array( 'Fanfic_Database_Setup', 'rebuild_classification_tables' ) );

			// Add admin notices for activation issues
			add_action( 'admin_notices', array( __CLASS__, 'show_activation_warnings' ) );
			$this->mark_post_delete_stage( 'init_hooks:admin_modules:taxonomy_admin:start' );
			Fanfic_URL_Config::init();
			Fanfic_Taxonomies_Admin::init();
			Fanfic_Fandoms_Admin::init();
			Fanfic_Warnings_Admin::init();
			Fanfic_Languages_Admin::init();
			Fanfic_Custom_Taxonomies_Admin::init();
			$this->mark_post_delete_stage( 'init_hooks:admin_modules:taxonomy_admin:done' );

			$this->mark_post_delete_stage( 'init_hooks:admin_modules:moderation_admin:start' );
			Fanfic_Moderation::init();
			Fanfic_Moderation_Stamps::init();
			Fanfic_Users_Admin::init();
			Fanfic_Export_Import_Admin::init();
			Fanfic_Docs_Admin::init();
			Fanfic_Admin::init();
			$this->mark_post_delete_stage( 'init_hooks:admin_modules:moderation_admin:done' );
			$this->mark_post_delete_stage( 'init_hooks:admin_modules:done' );
		}

		// The wizard page only needs database/bootstrap + admin modules.
		// Skip frontend and runtime subsystems there to avoid unnecessary memory usage.
		if ( $is_wizard_admin_page ) {
			add_action( 'admin_init', array( $this, 'block_banned_users_from_admin' ) );
			$this->mark_post_delete_stage( 'init_hooks:wizard_short_circuit:return' );
			return;
		}

		// Initialize validation
		$this->mark_post_delete_stage( 'init_hooks:runtime_modules:start' );
		Fanfic_Validation::init();

		// Initialize auto-draft warning system
		Fanfic_Auto_Draft_Warning::init();

		// Initialize URL Manager (handles rewrite rules, dynamic pages, URL building)
		Fanfic_URL_Manager::get_instance();

		// Initialize slug tracker
		Fanfic_Slug_Tracker::init();

		// Initialize redirects
		Fanfic_Redirects::init();

		// Initialize author dashboard
		Fanfic_Author_Dashboard::init();

		// Initialize comments system
		Fanfic_Comments::init();

		// Initialize unified interactions system.
		Fanfic_Interactions::init();
		Fanfic_Cron_Cleanup::init();
		Fanfic_Media_Cleanup::init();
		Fanfic_Privacy::init();

		// Initialize co-author system
		Fanfic_Coauthors::init();

		// Initialize series system
		Fanfic_Series::init();

		// Initialize collections system
		Fanfic_Collections::init();

		// Initialize notifications system
		Fanfic_Notifications::init();

		// Initialize email templates
		Fanfic_Email_Templates::init();

		// Initialize email sender
		Fanfic_Email_Sender::init();

		// Initialize new email subscription and queue systems
		Fanfic_Email_Subscriptions::init();
		Fanfic_Email_Queue::init();

		// Not an admin hook, because the login page is outside the admin area
		add_action( 'wp_login', array( __CLASS__, 'track_last_login' ), 10, 2 );

		// Initialize author demotion
		Fanfic_Author_Demotion::init();
		Fanfic_Story_Status_Automation::init();
		Fanfic_Featured_Stories::init();
		Fanfic_Home::init();

		// Initialize cache hooks (automatic cache invalidation)
		Fanfic_Cache_Hooks::init();

		// Initialize cache manager (Phase 4: Enhanced caching with incremental updates)
		Fanfic_Cache_Manager::init();

		// Initialize security (Phase 4: Security Hardening)
		Fanfic_Rate_Limit::init();
		Fanfic_Security::init();

		// Initialize AJAX handlers (Phase 5: Unified AJAX endpoints)
		Fanfic_AJAX_Handlers::init();

		// Initialize SEO
		Fanfic_SEO::init();
		Fanfic_Fandoms::init();
		Fanfic_Warnings::init();
		Fanfic_Languages::init();
		Fanfic_Translations::init();
		Fanfic_Custom_Taxonomies::init();
		Fanfic_Search_Index::init();
		Fanfic_Chapter_Text_Index::init();
		Fanfic_Feeds::init();
		Fanfic_Moderation_Log::init();
		Fanfic_Author_Transfer::init();
		Fanfic_Flash_Messages::init();

		// Register widgets
		add_action( 'widgets_init', array( 'Fanfic_Widgets', 'register_widgets' ) );

		// Block admin access for banned users
		add_action( 'admin_init', array( $this, 'block_banned_users_from_admin' ) );

		// Hide blocked stories in public views
		add_action( 'pre_get_posts', array( $this, 'hide_banned_users_content' ) );
		add_filter( 'the_posts', array( $this, 'filter_inaccessible_fanfiction_posts' ), 10, 2 );
		add_filter( 'oembed_request_post_id', array( $this, 'hide_restricted_oembed' ) );
		// Block/unblock stories when users are banned/unbanned
		add_action( 'fanfic_user_banned', array( $this, 'handle_user_banned' ), 10, 2 );
		add_action( 'fanfic_user_unbanned', array( $this, 'handle_user_unbanned' ), 10, 2 );

		// Modify archive query for multi-taxonomy filtering via URL parameters
		add_action( 'pre_get_posts', array( $this, 'modify_archive_query' ) );

		// Allow authors to view their own draft stories
		add_action( 'pre_get_posts', array( $this, 'allow_author_draft_access' ) );

		// Handle fanfiction_story query var for draft post access
		add_action( 'parse_query', array( $this, 'handle_fanfiction_query_var' ) );

		// Filter posts_where to allow draft access for authors
		add_filter( 'posts_where', array( $this, 'filter_posts_where_for_drafts' ), 10, 2 );

		// Handle chapter_number and chapter_type query vars
		add_action( 'template_redirect', array( $this, 'handle_chapter_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'handle_blocked_story_access' ), 12 );
		add_action( 'template_redirect', array( $this, 'redirect_story_archives' ), 5 );
		add_action( 'admin_post_fanfic_toggle_story_block', array( $this, 'handle_story_block_toggle' ) );
		add_action( 'admin_post_fanfic_toggle_chapter_block', array( $this, 'handle_chapter_block_toggle' ) );
		add_action( 'admin_post_fanfic_set_frontend_preview_mode', array( $this, 'handle_frontend_preview_mode_switch' ) );
		add_action( 'admin_post_fanfic_admin_bar_toggle_featured', array( $this, 'handle_admin_bar_toggle_featured' ) );
		add_action( 'admin_post_fanfic_admin_bar_toggle_story_block', array( $this, 'handle_admin_bar_toggle_story_block' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_frontend_preview_admin_bar_menu' ), 85 );
		add_action( 'wp_footer', array( $this, 'render_frontend_admin_bar_story_author_modal' ), 30 );

		// Display suspension notice to banned users on frontend
		add_action( 'wp_footer', array( $this, 'display_suspension_notice' ) );

		// Enqueue frontend styles and scripts
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		$this->mark_post_delete_stage( 'init_hooks:runtime_modules:done' );
	}

	/**
	 * Ensure database tables exist during normal initialization.
	 *
	 * Handles environments where activation hooks did not fully run.
	 *
	 * @return void
	 */
	private function maybe_initialize_database() {
		$this->mark_post_delete_stage( 'maybe_initialize_database:start' );

		if ( ! class_exists( 'Fanfic_Database_Setup' ) ) {
			$this->mark_post_delete_stage( 'maybe_initialize_database:missing_setup_class' );
			return;
		}

		// Classification tables (fandoms, warnings, languages) are created
		// lazily by wizard completion (step 5). Keep skipping them while:
		//   a) the activation transient is still alive, OR
		//   b) we are actually serving the wizard page itself.
		// Once either condition clears the fallback at the bottom will
		// create the tables so nothing is left missing permanently.
		$classification_missing = ! Fanfic_Database_Setup::classification_tables_exist();
		$on_wizard_page         = is_admin()
			&& isset( $_GET['page'] )
			&& 'fanfic-setup-wizard' === $_GET['page'];
		$skip_classification    = $classification_missing
			&& ( $on_wizard_page || get_transient( 'fanfic_skip_classification' ) );
		$this->mark_post_delete_stage(
			'maybe_initialize_database:skip_evaluated',
			array(
				'skip_classification' => $skip_classification,
				'classification_exist' => ! $classification_missing,
			)
		);

		$stored_version = Fanfic_Database_Setup::get_db_version();
		$needs_setup    = version_compare( $stored_version, Fanfic_Database_Setup::DB_VERSION, '<' );
		$this->mark_post_delete_stage(
			'maybe_initialize_database:version_check',
			array(
				'stored_version' => $stored_version,
				'db_version'     => Fanfic_Database_Setup::DB_VERSION,
				'needs_setup'    => $needs_setup,
			)
		);

		if ( $needs_setup ) {
			$this->mark_post_delete_stage( 'maybe_initialize_database:setup_init:start' );
			$result = Fanfic_Database_Setup::init( ! $skip_classification );
			if ( is_wp_error( $result ) ) {
				error_log( 'Fanfiction Manager: Runtime database setup error - ' . $result->get_error_message() );
				$this->mark_post_delete_stage(
					'maybe_initialize_database:setup_init:error',
					array( 'error' => $result->get_error_message() )
				);
				return;
			}
			$this->mark_post_delete_stage( 'maybe_initialize_database:setup_init:done' );
		}

		// Fallback: if classification tables are still missing and we are
		// no longer in a "skip" context (transient expired or user left the
		// wizard), create them now so the site is fully functional.
		if ( ! $skip_classification && ! Fanfic_Database_Setup::classification_tables_exist() ) {
			$this->mark_post_delete_stage( 'maybe_initialize_database:create_classification_tables:start' );
			Fanfic_Database_Setup::create_classification_tables();
			$this->mark_post_delete_stage( 'maybe_initialize_database:create_classification_tables:done' );
		}

		// Seed classification datasets after creating or upgrading the tables, and
		// check them again in the admin. Public visits do not need these queries.
		$check_defaults = $needs_setup || $classification_missing || Fanfic_Database_Setup::should_check_defaults();
		if ( $check_defaults && Fanfic_Database_Setup::classification_tables_exist() ) {
			if ( class_exists( 'Fanfic_Fandoms' ) ) {
				$this->mark_post_delete_stage( 'maybe_initialize_database:seed_fandoms:start' );
				Fanfic_Fandoms::maybe_seed_fandoms();
				$this->mark_post_delete_stage( 'maybe_initialize_database:seed_fandoms:done' );
			}
			if ( class_exists( 'Fanfic_Warnings' ) ) {
				$this->mark_post_delete_stage( 'maybe_initialize_database:seed_warnings:start' );
				Fanfic_Warnings::maybe_seed_warnings();
				$this->mark_post_delete_stage( 'maybe_initialize_database:seed_warnings:done' );
			}
			if ( class_exists( 'Fanfic_Languages' ) ) {
				$this->mark_post_delete_stage( 'maybe_initialize_database:seed_languages:start' );
				Fanfic_Languages::maybe_seed_languages();
				$this->mark_post_delete_stage( 'maybe_initialize_database:seed_languages:done' );
			}
		}

		if ( $check_defaults && taxonomy_exists( 'fanfiction_genre' ) && taxonomy_exists( 'fanfiction_status' ) && class_exists( 'Fanfic_Taxonomies' ) ) {
			$this->mark_post_delete_stage( 'maybe_initialize_database:ensure_default_terms:start' );
			Fanfic_Taxonomies::ensure_default_terms();
			$this->mark_post_delete_stage( 'maybe_initialize_database:ensure_default_terms:done' );
		}

		$this->mark_post_delete_stage( 'maybe_initialize_database:done' );
	}

	/**
	 * Block banned users from accessing the admin dashboard
	 *
	 * Redirects banned users to the frontend with a notice.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function block_banned_users_from_admin() {
		$current_user = wp_get_current_user();

		// Check if user has the banned role
		if ( in_array( 'fanfiction_banned_user', $current_user->roles, true ) ) {
			// Redirect to home page with notice
			wp_safe_redirect( home_url( '/?suspended=1' ) );
			exit;
		}
	}

	/**
	 * Hide blocked stories in public views
	 *
	 * Excludes blocked stories and chapters from archives, search, and lists.
	 * Admins and moderators can still see blocked content.
	 *
	 * @since 1.0.0
	 * @param WP_Query $query The WordPress query object.
	 * @return void
	 */
	public function hide_banned_users_content( $query ) {
		// Only apply to main query on frontend
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		// Singular requests need to resolve first so later access control can
		// decide between owner read-only access and a public 404 response.
		if ( $query->is_singular() || $query->get( 'fanfiction_story' ) || $query->get( 'fanfiction_chapter' ) ) {
			return;
		}

		// Only apply to fanfiction post types
		$post_type = $query->get( 'post_type' );
		if ( ! in_array( $post_type, array( 'fanfiction_story', 'fanfiction_chapter' ), true ) ) {
			return;
		}

		// Don't apply filter for admins and moderators
		if ( current_user_can( 'moderate_fanfiction' ) ) {
			return;
		}

		$meta_query = (array) $query->get( 'meta_query', array() );
		if ( 'fanfiction_story' === $post_type ) {
			$meta_query[] = fanfic_get_unblocked_story_meta_clause();
		} elseif ( 'fanfiction_chapter' === $post_type ) {
			$meta_query[] = array(
				'key'     => '_fanfic_chapter_blocked',
				'compare' => 'NOT EXISTS',
			);
		}
		$query->set( 'meta_query', $meta_query );
	}

	/**
	 * Answer oEmbed requests for hidden or blocked fanfiction as not found.
	 *
	 * @since 2.6.0
	 * @param int $post_id Requested post ID.
	 * @return int Post ID, or 0 when it is not public.
	 */
	public function hide_restricted_oembed( $post_id ) {
		$post_type = get_post_type( $post_id );

		if ( 'fanfiction_story' === $post_type && ! fanfic_is_story_publicly_visible( $post_id ) ) {
			return 0;
		}

		if ( 'fanfiction_chapter' === $post_type && ! fanfic_is_chapter_publicly_visible( $post_id ) ) {
			return 0;
		}

		return $post_id;
	}

	/**
	 * Filter inaccessible fanfiction posts from frontend results.
	 *
	 * @since 1.0.0
	 * @param array    $posts Query posts.
	 * @param WP_Query $query Query object.
	 * @return array
	 */
	public function filter_inaccessible_fanfiction_posts( $posts, $query ) {
		if ( is_admin() || ! $query->is_main_query() || empty( $posts ) ) {
			return $posts;
		}

		if ( function_exists( 'fanfic_current_user_can_use_moderation_controls' ) && fanfic_current_user_can_use_moderation_controls() ) {
			return $posts;
		}

		$filtered_posts = array();
		foreach ( $posts as $post ) {
			if ( ! in_array( $post->post_type, array( 'fanfiction_story', 'fanfiction_chapter' ), true ) ) {
				$filtered_posts[] = $post;
				continue;
			}

			if ( fanfic_current_user_can_view_post( $post->ID ) ) {
				$filtered_posts[] = $post;
			}
		}

		return $filtered_posts;
	}

	/**
	 * Block all stories for a banned user
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @param int $moderator_id Moderator ID.
	 * @return void
	 */
	public function handle_user_banned( $user_id, $moderator_id = 0 ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return;
		}

		$stories = get_posts( array(
			'post_type'      => 'fanfiction_story',
			'post_status'    => 'any',
			'author'         => $user_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
		) );

		$timestamp = time();

		foreach ( $stories as $story_id ) {
			if ( fanfic_is_story_blocked( $story_id ) ) {
				continue;
			}

			fanfic_apply_post_block(
				$story_id,
				array(
					'actor_id'      => $moderator_id,
					'block_type'    => 'ban',
					'block_reason'  => 'User banned',
					'change_status' => false,
					'save_status'   => false,
				)
			);

			update_post_meta( $story_id, '_fanfic_blocked_timestamp', $timestamp );
		}

		if ( class_exists( 'Fanfic_Notifications' ) ) {
			Fanfic_Notifications::create_notification(
				$user_id,
				Fanfic_Notifications::TYPE_USER_BANNED,
				__( 'Your account has been suspended. You can still read stories, but making stories and chapters visible and using interactions are disabled.', 'fanfiction-manager' ),
				array( 'banned_by' => $moderator_id ),
				true // persistent — user must see this regardless of cleanup
			);
		}
	}

	/**
	 * Track user last login
	 *
	 * @since 1.0.0
	 * @param string  $user_login Username
	 * @param WP_User $user       User object
	 * @return void
	 */
	public static function track_last_login( $user_login, $user ) {
		update_user_meta( $user->ID, 'fanfic_last_login', time() );
	}

	/**
	 * Unblock stories that were blocked due to ban
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @param int $moderator_id Moderator ID.
	 * @return void
	 */
	public function handle_user_unbanned( $user_id, $moderator_id = 0 ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return;
		}

		$stories = get_posts( array(
			'post_type'      => 'fanfiction_story',
			'post_status'    => 'any',
			'author'         => $user_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'   => '_fanfic_block_type',
					'value' => 'ban',
				),
			),
		) );

		foreach ( $stories as $story_id ) {
			fanfic_remove_post_block(
				$story_id,
				array(
					'actor_id'       => $moderator_id,
					'restore_status' => false,
				)
			);
		}

		if ( class_exists( 'Fanfic_Notifications' ) ) {
			Fanfic_Notifications::create_notification(
				$user_id,
				Fanfic_Notifications::TYPE_USER_UNBANNED,
				__( 'Your account suspension has been lifted. You can now make stories and chapters visible and interact again.', 'fanfiction-manager' ),
				array( 'reinstated_by' => $moderator_id ),
				true // persistent â user must see this regardless of cleanup
			);
		}
	}

	/**
	 * Modify archive query for multi-taxonomy filtering via URL parameters
	 *
	 * Allows filtering by multiple taxonomies using URL parameters like:
	 * ?genre=romance&status=completed
	 * ?genre=romance,fantasy (multiple values in same taxonomy)
	 *
	 * @since 1.0.0
	 * @param WP_Query $query The WordPress query object.
	 * @return void
	 */
	public function modify_archive_query( $query ) {
		// Only modify main query on frontend for fanfiction_story archives
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! is_post_type_archive( 'fanfiction_story' ) &&
		     ! is_tax( array( 'fanfiction_genre', 'fanfiction_status', 'fanfiction_rating', 'fanfiction_character', 'fanfiction_relationship' ) ) ) {
			return;
		}

		$params = function_exists( 'fanfic_get_stories_params' ) ? fanfic_get_stories_params() : array();
		$paged = (int) $query->get( 'paged' );
		$paged = $paged > 0 ? $paged : max( 1, (int) get_query_var( 'paged' ) );
		$per_page = (int) $query->get( 'posts_per_page' );
		if ( $per_page <= 0 ) {
			$per_page = (int) get_option( 'posts_per_page', 10 );
		}

		if ( function_exists( 'fanfic_build_stories_query_args' ) ) {
			$query_result = fanfic_build_stories_query_args( $params, $paged, $per_page );
			$args         = is_array( $query_result ) && isset( $query_result['args'] ) ? $query_result['args'] : $query_result;

			// Preserve existing tax query (taxonomy archives) and merge with URL filters
			$existing_tax_query = (array) $query->get( 'tax_query', array() );
			if ( ! empty( $args['tax_query'] ) ) {
				$merged_tax_query = array_merge( $existing_tax_query, $args['tax_query'] );
				$merged_tax_query['relation'] = 'AND';
				$query->set( 'tax_query', $merged_tax_query );
			} elseif ( ! empty( $existing_tax_query ) ) {
				$query->set( 'tax_query', $existing_tax_query );
			}

			unset( $args['tax_query'] );

			foreach ( $args as $key => $value ) {
				$query->set( $key, $value );
			}
		}
	}

	/**
	 * Allow authors to view their own draft stories and chapters
	 *
	 * Modifies the main query to include draft posts when viewing singular
	 * fanfiction stories or chapters if the current user is the author.
	 *
	 * @since 1.0.0
	 * @param WP_Query $query The WordPress query object.
	 * @return void
	 */
	public function allow_author_draft_access( $query ) {
		// Only modify main query on frontend
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		// Check if this is a singular fanfiction query
		$is_story = ! empty( $query->get( 'fanfiction_story' ) ) ||
		            ( $query->is_singular() && $query->get( 'post_type' ) === 'fanfiction_story' );
		$is_chapter = ! empty( $query->get( 'fanfiction_chapter' ) ) ||
		              ( $query->is_singular() && $query->get( 'post_type' ) === 'fanfiction_chapter' );

		// Only apply to fanfiction post types
		if ( ! $is_story && ! $is_chapter ) {
			return;
		}

		// If user is not logged in, don't modify the query
		if ( ! fanfic_effective_is_user_logged_in() ) {
			return;
		}

		// Check if user has permission to view drafts
		// This includes authors (who can view their own drafts) and moderators/admins
		$can_view_drafts = fanfic_current_user_has_preview_cap( 'edit_fanfiction_stories' ) ||
		                   fanfic_current_user_has_preview_cap( 'edit_others_fanfiction_stories' ) ||
		                   $this->current_user_can_view_requested_fanfiction_draft( $query );

		if ( $can_view_drafts ) {
			// Include draft and publish statuses in the query
			// WordPress will still check read_post capability before displaying
			$query->set( 'post_status', array( 'publish', 'draft', 'private', 'future' ) );
		}
	}

	/**
	 * Handle fanfiction_story and fanfiction_chapter query vars
	 *
	 * WordPress uses these custom query vars to look up posts by slug.
	 * This ensures draft posts are queryable by authorized users.
	 *
	 * @since 1.0.0
	 * @param WP_Query $query The WordPress query object.
	 * @return void
	 */
	public function handle_fanfiction_query_var( $query ) {
		// Only modify main query on frontend
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		// Check if we're querying by fanfiction_story or fanfiction_chapter slug
		$story_slug = $query->get( 'fanfiction_story' );
		$chapter_slug = $query->get( 'fanfiction_chapter' );

		if ( empty( $story_slug ) && empty( $chapter_slug ) ) {
			return;
		}

		// If user is logged in and can edit stories, allow draft access
		if ( fanfic_effective_is_user_logged_in() ) {
			$can_view_drafts = fanfic_current_user_has_preview_cap( 'edit_fanfiction_stories' ) ||
			                   fanfic_current_user_has_preview_cap( 'edit_others_fanfiction_stories' ) ||
			                   $this->current_user_can_view_requested_fanfiction_draft( $query );

			if ( $can_view_drafts ) {
				// Set query to look for both published and draft posts
				$query->set( 'post_status', array( 'publish', 'draft', 'private', 'future' ) );
			}
		}
	}

	/**
	 * Filter posts WHERE clause to allow draft access for authorized users
	 *
	 * WordPress by default filters out draft posts in the SQL WHERE clause.
	 * This filter ensures draft posts are queryable for authorized users.
	 *
	 * @since 1.0.0
	 * @param string   $where The WHERE clause.
	 * @param WP_Query $query The WordPress query object.
	 * @return string Modified WHERE clause.
	 */
	public function filter_posts_where_for_drafts( $where, $query ) {
		// Only modify main query on frontend
		if ( is_admin() || ! $query->is_main_query() ) {
			return $where;
		}

		// Check if this is a fanfiction query
		$story_slug = $query->get( 'fanfiction_story' );
		$chapter_slug = $query->get( 'fanfiction_chapter' );

		if ( empty( $story_slug ) && empty( $chapter_slug ) ) {
			return $where;
		}

		// Only apply for logged in users with edit capability
		if ( ! fanfic_effective_is_user_logged_in() ) {
			return $where;
		}

		$can_view_drafts = fanfic_current_user_has_preview_cap( 'edit_fanfiction_stories' ) ||
		                   fanfic_current_user_has_preview_cap( 'edit_others_fanfiction_stories' ) ||
		                   $this->current_user_can_view_requested_fanfiction_draft( $query );

		if ( ! $can_view_drafts ) {
			return $where;
		}

		// WordPress adds "AND (post_status = 'publish')" to the WHERE clause
		// We need to modify this to include draft posts
		global $wpdb;

		// Replace the post_status restriction to include draft, private, and publish
		$where = str_replace(
			"{$wpdb->posts}.post_status = 'publish'",
			"({$wpdb->posts}.post_status = 'publish' OR {$wpdb->posts}.post_status = 'draft' OR {$wpdb->posts}.post_status = 'private' OR {$wpdb->posts}.post_status = 'future')",
			$where
		);

		return $where;
	}

	/**
	 * Check if the current user owns the requested draft post.
	 *
	 * @since 1.0.0
	 * @param WP_Query $query Query object.
	 * @return bool
	 */
	private function current_user_can_view_requested_fanfiction_draft( $query ) {
		if ( ! fanfic_effective_is_user_logged_in() ) {
			return false;
		}

		if ( fanfic_is_frontend_preview_mode( 'author' ) ) {
			return true;
		}

		$current_user_id = fanfic_get_effective_current_user_id();
		$story_slug = (string) $query->get( 'fanfiction_story' );
		$chapter_slug = (string) $query->get( 'fanfiction_chapter' );
		$chapter_number = $query->get( 'chapter_number' );
		$chapter_type = $query->get( 'chapter_type' );

		if ( '' !== $story_slug ) {
			$story_ids = get_posts( array(
				'post_type'      => 'fanfiction_story',
				'name'           => $story_slug,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'author'         => $current_user_id,
				'fields'         => 'ids',
			) );

			if ( ! empty( $story_ids ) ) {
				return true;
			}
		}

		if ( '' !== $chapter_slug ) {
			if ( ! empty( $chapter_number ) || ! empty( $chapter_type ) ) {
				$story_ids = get_posts( array(
					'post_type'      => 'fanfiction_story',
					'name'           => $chapter_slug,
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'author'         => $current_user_id,
					'fields'         => 'ids',
				) );

				if ( ! empty( $story_ids ) ) {
					return true;
				}
			}

			$chapter_ids = get_posts( array(
				'post_type'      => 'fanfiction_chapter',
				'name'           => $chapter_slug,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'author'         => $current_user_id,
				'fields'         => 'ids',
			) );

			if ( ! empty( $chapter_ids ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Add frontend preview controls to the admin bar.
	 *
	 * @since 1.0.0
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @return void
	 */
	public function add_frontend_preview_admin_bar_menu( $wp_admin_bar ) {
		if ( is_admin() || ! is_admin_bar_showing() || ! fanfic_current_user_can_switch_frontend_preview() ) {
			return;
		}

		$preview_context = function_exists( 'fanfic_get_frontend_preview_context' ) ? fanfic_get_frontend_preview_context() : '';
		$modes           = fanfic_get_frontend_preview_modes( $preview_context );
		$active_mode = fanfic_get_frontend_preview_mode();
		$current_url = fanfic_get_current_url();

		$wp_admin_bar->add_node(
			array(
				'id'    => 'fanfic-frontend-preview',
				'title' => '<span class="ab-icon dashicons-before dashicons-book" aria-hidden="true"></span><span class="ab-label">' . esc_html__( 'Fanfiction', 'fanfiction-manager' ) . '</span>',
				'href'  => false,
				'meta'  => array(
					'class' => 'fanfic-frontend-preview-root',
					'title' => esc_attr__( 'Switch fanfiction frontend preview mode', 'fanfiction-manager' ),
				),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => 'fanfic-frontend-preview',
				'id'     => 'fanfic-frontend-preview-see-as',
				'title'  => esc_html__( 'See as', 'fanfiction-manager' ),
				'href'   => false,
			)
		);

		foreach ( $modes as $mode => $config ) {
			$is_active = $mode === $active_mode;
			$title     = $config['label'];
			if ( $is_active ) {
				$title .= ' ' . esc_html__( '(Current)', 'fanfiction-manager' );
			}

			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview-see-as',
					'id'     => 'fanfic-frontend-preview-' . $mode,
					'title'  => esc_html( $title ),
					'href'   => $is_active ? false : wp_nonce_url(
						add_query_arg(
							array(
								'action'   => 'fanfic_set_frontend_preview_mode',
								'mode'     => $mode,
								'redirect' => rawurlencode( $current_url ),
							),
							admin_url( 'admin-post.php' )
						),
						'fanfic_set_frontend_preview_mode_' . $mode
					),
					'meta'   => array(
						'class'      => $is_active ? 'fanfic-frontend-preview-current' : '',
						'aria-current' => $is_active ? 'true' : 'false',
					),
				)
			);
		}

		$this->add_frontend_context_action_admin_bar_menu( $wp_admin_bar, $current_url );
	}

	/**
	 * Add page-specific action shortcuts under the frontend admin bar menu.
	 *
	 * @since 1.0.0
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @param string       $current_url  Current frontend URL.
	 * @return void
	 */
	private function add_frontend_context_action_admin_bar_menu( $wp_admin_bar, $current_url ) {
		$post = get_queried_object();
		$fanfic_page = (string) get_query_var( 'fanfic_page' );
		if ( in_array( $fanfic_page, array( 'user', 'members', 'member_profile' ), true ) ) {
			$member_name = (string) get_query_var( 'member_name' );
			$member_user = '' !== $member_name ? get_user_by( 'login', $member_name ) : false;
			if ( $member_user instanceof WP_User ) {
				$post = $member_user;
			}
		}
		if ( $post instanceof WP_User ) {
			$this->add_profile_context_admin_bar_actions( $wp_admin_bar, $post );
			return;
		}

		if ( ! ( $post instanceof WP_Post ) ) {
			return;
		}

		if ( 'fanfiction_story' !== $post->post_type && 'fanfiction_chapter' !== $post->post_type ) {
			return;
		}

		if ( 'fanfiction_story' === $post->post_type ) {
			$this->add_story_context_admin_bar_actions( $wp_admin_bar, $post, $current_url );
			return;
		}

		$this->add_chapter_context_admin_bar_actions( $wp_admin_bar, $post, $current_url );
	}

	/**
	 * Add current-page admin bar actions for story pages.
	 *
	 * @since 1.0.0
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @param WP_Post      $story        Story post.
	 * @param string       $current_url  Current URL.
	 * @return void
	 */
	private function add_story_context_admin_bar_actions( $wp_admin_bar, $story, $current_url ) {
		$story_id   = absint( $story->ID );
		$is_blocked = fanfic_is_story_blocked( $story_id );

		if ( fanfic_current_user_can_edit( 'story', $story_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview',
					'id'     => 'fanfic-story-action-edit',
					'title'  => esc_html__( 'Edit Story', 'fanfiction-manager' ),
					'href'   => esc_url( fanfic_get_edit_story_url( $story_id ) ),
				)
			);
		}

		if ( current_user_can( 'delete_fanfiction_story', $story_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent'  => 'fanfic-frontend-preview',
						'id'      => 'fanfic-story-action-delete',
						'title'   => esc_html__( 'Delete Story', 'fanfiction-manager' ),
						'position' => 22,
						'href'    => '#',
						'meta'    => array(
							'class'   => 'fanfic-admin-bar-delete-story-trigger',
							'onclick' => sprintf(
								"window.FanficStoryDelete && window.FanficStoryDelete.openConfirm({trigger:this, buttonElement:this, storyId:%d, storyTitle:%s, nonce:%s, redirectUrl:%s}); return false;",
								$story_id,
								wp_json_encode( get_the_title( $story_id ) ),
								wp_json_encode( wp_create_nonce( 'fanfic_delete_story' ) ),
								wp_json_encode( fanfic_get_dashboard_url() )
							),
					),
				)
			);
		}

		if ( ! current_user_can( 'moderate_fanfiction' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$feature_label = class_exists( 'Fanfic_Featured_Stories' ) && Fanfic_Featured_Stories::is_featured( $story_id )
			? __( 'Unfeature Story', 'fanfiction-manager' )
			: __( 'Feature Story', 'fanfiction-manager' );

			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview',
					'id'     => 'fanfic-story-action-feature',
					'title'  => esc_html( $feature_label ),
					'position' => 20,
					'href'   => wp_nonce_url(
						add_query_arg(
							array(
							'action'   => 'fanfic_admin_bar_toggle_featured',
							'story_id' => $story_id,
							'redirect' => rawurlencode( $current_url ),
						),
						admin_url( 'admin-post.php' )
					),
					'fanfic_admin_bar_toggle_featured_' . $story_id
				),
				)
			);

		$block_title = $is_blocked ? __( 'Unblock Story', 'fanfiction-manager' ) : __( 'Block Story', 'fanfiction-manager' );
		$block_href  = $is_blocked
			? wp_nonce_url(
				add_query_arg(
					array(
						'action'   => 'fanfic_admin_bar_toggle_story_block',
						'story_id' => $story_id,
						'redirect' => rawurlencode( $current_url ),
					),
					admin_url( 'admin-post.php' )
				),
				'fanfic_admin_bar_toggle_story_block_' . $story_id
			)
			: '#';
		$block_class = $is_blocked ? '' : 'fanfic-admin-bar-block-story-trigger fanfic-open-block-modal';

		$wp_admin_bar->add_node(
			array(
				'parent' => 'fanfic-frontend-preview',
				'id'     => 'fanfic-story-action-block-toggle',
				'title'  => esc_html( $block_title ),
				'position' => 21,
				'href'   => $block_href,
				'meta'   => $block_class ? array( 'class' => $block_class ) : array(),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => 'fanfic-frontend-preview',
				'id'     => 'fanfic-story-action-change-author',
				'title'  => esc_html__( 'Change Author', 'fanfiction-manager' ),
				'position' => 23,
				'href'   => '#',
				'meta'   => array(
					'class' => 'fanfic-admin-bar-change-author-trigger',
				),
			)
		);
		}

	/**
	 * Add current-page admin bar actions for chapter pages.
	 *
	 * @since 1.0.0
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @param WP_Post      $chapter      Chapter post.
	 * @param string       $current_url  Current URL.
	 * @return void
	 */
	private function add_chapter_context_admin_bar_actions( $wp_admin_bar, $chapter, $current_url ) {
		$chapter_id = absint( $chapter->ID );
		$story_id   = absint( $chapter->post_parent );
		$is_blocked = function_exists( 'fanfic_is_chapter_blocked' ) ? fanfic_is_chapter_blocked( $chapter_id ) : false;

		if ( fanfic_current_user_can_edit( 'chapter', $chapter_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview',
					'id'     => 'fanfic-chapter-action-edit',
					'title'  => esc_html__( 'Edit Chapter', 'fanfiction-manager' ),
					'href'   => esc_url( fanfic_get_edit_chapter_url( $chapter_id, $story_id ) ),
				)
			);
		}

		if ( $story_id && fanfic_current_user_can_edit( 'story', $story_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview',
					'id'     => 'fanfic-chapter-action-edit-story',
					'title'  => esc_html__( 'Edit Story', 'fanfiction-manager' ),
					'href'   => esc_url( fanfic_get_edit_story_url( $story_id ) ),
				)
			);
		}

		if ( ! current_user_can( 'moderate_fanfiction' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$chapter_author_id = (int) $chapter->post_author;
		if ( $chapter_author_id > 0 && $chapter_author_id !== get_current_user_id() ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview',
					'id'     => 'fanfic-chapter-action-message-author',
					'title'  => esc_html__( 'Message Author', 'fanfiction-manager' ),
					'href'   => '#',
					'meta'   => array(
						'class' => 'fanfic-admin-bar-message-author-trigger',
					),
				)
			);
		}

			if ( $story_id ) {
				$feature_label = class_exists( 'Fanfic_Featured_Stories' ) && Fanfic_Featured_Stories::is_featured( $story_id )
					? __( 'Unfeature Story', 'fanfiction-manager' )
					: __( 'Feature Story', 'fanfiction-manager' );

				$wp_admin_bar->add_node(
					array(
						'parent' => 'fanfic-frontend-preview',
						'id'     => 'fanfic-chapter-action-feature-story',
						'title'  => esc_html( $feature_label ),
						'position' => 20,
						'href'   => wp_nonce_url(
							add_query_arg(
								array(
									'action'   => 'fanfic_admin_bar_toggle_featured',
									'story_id' => $story_id,
									'redirect' => rawurlencode( $current_url ),
								),
								admin_url( 'admin-post.php' )
							),
							'fanfic_admin_bar_toggle_featured_' . $story_id
						),
					)
				);
			}

			$block_title = $is_blocked ? __( 'Unblock Chapter', 'fanfiction-manager' ) : __( 'Block Chapter', 'fanfiction-manager' );
			$block_href  = $is_blocked
				? add_query_arg(
					array(
						'action'     => 'fanfic_toggle_chapter_block',
						'chapter_id' => $chapter_id,
						'_wpnonce'   => wp_create_nonce( 'fanfic_toggle_chapter_block_' . $chapter_id ),
					),
					admin_url( 'admin-post.php' )
				)
				: '#';
			$block_class = $is_blocked ? '' : 'fanfic-admin-bar-block-chapter-trigger fanfic-open-block-modal';

			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview',
					'id'     => 'fanfic-chapter-action-block-toggle',
					'title'  => esc_html( $block_title ),
					'position' => 21,
					'href'   => $block_href,
					'meta'   => $block_class ? array( 'class' => $block_class ) : array(),
				)
			);

			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview',
					'id'     => 'fanfic-chapter-action-change-author',
					'title'  => esc_html__( 'Change Story Author', 'fanfiction-manager' ),
					'position' => 22,
					'href'   => '#',
					'meta'   => array(
						'class' => 'fanfic-admin-bar-change-author-trigger',
					),
				)
			);
		}

	/**
	 * Add current-page admin bar actions for public profile pages.
	 *
	 * @since 1.0.0
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @param WP_User      $user         Viewed user.
	 * @return void
	 */
	private function add_profile_context_admin_bar_actions( $wp_admin_bar, $user ) {
		$target_user_id = absint( $user->ID );
		if ( $target_user_id <= 0 ) {
			return;
		}

		if ( fanfic_current_user_can_edit( 'profile', $target_user_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview',
					'id'     => 'fanfic-profile-action-edit-profile',
					'title'  => esc_html__( 'Edit Profile', 'fanfiction-manager' ),
					'href'   => esc_url( fanfic_get_edit_profile_url( $target_user_id ) ),
				)
			);
		}

		if ( ! current_user_can( 'moderate_fanfiction' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$wp_admin_bar->add_node(
			array(
				'parent' => 'fanfic-frontend-preview',
				'id'     => 'fanfic-profile-action-message-user',
				'title'  => esc_html__( 'Message User', 'fanfiction-manager' ),
				'href'   => '#',
				'meta'   => array(
					'class' => 'fanfic-admin-bar-message-user-trigger',
				),
			)
		);

		if ( $target_user_id !== get_current_user_id() ) {
			$is_banned = in_array( 'fanfiction_banned_user', (array) $user->roles, true );
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fanfic-frontend-preview',
					'id'     => 'fanfic-profile-action-block-user',
					'title'  => esc_html( $is_banned ? __( 'Unblock User', 'fanfiction-manager' ) : __( 'Block User', 'fanfiction-manager' ) ),
					'href'   => '#',
					'meta'   => array(
						'class' => 'fanfic-admin-bar-block-user-trigger',
					),
				)
			);
		}
	}

	/**
	 * Persist the selected frontend preview mode for the current user.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_frontend_preview_mode_switch() {
		if ( ! fanfic_current_user_can_switch_frontend_preview() ) {
			wp_die( esc_html__( 'You are not allowed to change the preview mode.', 'fanfiction-manager' ), 403 );
		}

		$mode = isset( $_GET['mode'] ) ? fanfic_sanitize_frontend_preview_mode( wp_unslash( $_GET['mode'] ) ) : 'admin';
		check_admin_referer( 'fanfic_set_frontend_preview_mode_' . $mode );

		update_user_meta( get_current_user_id(), 'fanfic_frontend_preview_mode', $mode );

		$redirect = isset( $_GET['redirect'] ) ? rawurldecode( wp_unslash( $_GET['redirect'] ) ) : home_url( '/' );
		$redirect = wp_validate_redirect( $redirect, home_url( '/' ) );

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Toggle featured state from the frontend admin bar.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_admin_bar_toggle_featured() {
		if ( ! current_user_can( 'moderate_fanfiction' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to feature stories.', 'fanfiction-manager' ), 403 );
		}

		$story_id = isset( $_GET['story_id'] ) ? absint( wp_unslash( $_GET['story_id'] ) ) : 0;
		check_admin_referer( 'fanfic_admin_bar_toggle_featured_' . $story_id );

		if ( $story_id <= 0 || 'fanfiction_story' !== get_post_type( $story_id ) ) {
			wp_die( esc_html__( 'Invalid story.', 'fanfiction-manager' ), 400 );
		}

		if ( class_exists( 'Fanfic_Featured_Stories' ) ) {
			Fanfic_Featured_Stories::toggle_featured( $story_id );
		}

		$redirect = isset( $_GET['redirect'] ) ? rawurldecode( wp_unslash( $_GET['redirect'] ) ) : get_permalink( $story_id );
		$redirect = wp_validate_redirect( $redirect, get_permalink( $story_id ) );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Toggle story block state from the frontend admin bar.
	 *
	 * Uses the canonical block/unblock handlers with the default other reason.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_admin_bar_toggle_story_block() {
		if ( ! current_user_can( 'moderate_fanfiction' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to block stories.', 'fanfiction-manager' ), 403 );
		}

		$story_id = isset( $_GET['story_id'] ) ? absint( wp_unslash( $_GET['story_id'] ) ) : 0;
		check_admin_referer( 'fanfic_admin_bar_toggle_story_block_' . $story_id );

		if ( $story_id <= 0 || 'fanfiction_story' !== get_post_type( $story_id ) ) {
			wp_die( esc_html__( 'Invalid story.', 'fanfiction-manager' ), 400 );
		}

		if ( fanfic_is_story_blocked( $story_id ) ) {
			fanfic_unblock_story( $story_id, get_current_user_id() );
		} else {
			fanfic_block_story( $story_id, 'other', get_current_user_id() );
		}

		$redirect = isset( $_GET['redirect'] ) ? rawurldecode( wp_unslash( $_GET['redirect'] ) ) : get_permalink( $story_id );
		$redirect = wp_validate_redirect( $redirect, get_permalink( $story_id ) );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Handle chapter_number and chapter_type query vars for chapter URLs
	 *
	 * When accessing chapter URLs like /stories/{story-slug}/chapter-3/,
	 * the rewrite rules set fanfiction_chapter={story-slug} and chapter_number=3.
	 * This method queries for the actual chapter post by finding the parent story
	 * and then the chapter with the matching number/type, then sets up global post data.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_chapter_query_vars() {
		// Check if we have chapter query vars
		$story_slug = get_query_var( 'fanfiction_chapter' );
		$chapter_number = get_query_var( 'chapter_number' );
		$chapter_type = get_query_var( 'chapter_type' );

		// Need story slug and either chapter number or type
		if ( empty( $story_slug ) || ( empty( $chapter_number ) && empty( $chapter_type ) ) ) {
			return;
		}

		// Find the parent story by slug
		$story_query = new WP_Query( array(
			'post_type'      => 'fanfiction_story',
			'name'           => $story_slug,
			'posts_per_page' => 1,
			'post_status'    => 'any',
			'no_found_rows'  => true,
		) );

		if ( ! $story_query->have_posts() ) {
			// Story not found - let WordPress show 404
			return;
		}

		$story = $story_query->posts[0];

		// Build meta query for chapter number or type
		$meta_query = array();

		if ( ! empty( $chapter_number ) ) {
			$meta_query[] = array(
				'key'   => '_fanfic_chapter_number',
				'value' => absint( $chapter_number ),
				'compare' => '=',
			);
		}

		if ( ! empty( $chapter_type ) ) {
			$meta_query[] = array(
				'key'   => '_fanfic_chapter_type',
				'value' => sanitize_text_field( $chapter_type ),
				'compare' => '=',
			);
		}

		// Query for the chapter
		$chapter_query = new WP_Query( array(
			'post_type'      => 'fanfiction_chapter',
			'post_parent'    => $story->ID,
			'posts_per_page' => 1,
			'post_status'    => 'any',
			'meta_query'     => $meta_query,
			'no_found_rows'  => true,
		) );

		if ( ! $chapter_query->have_posts() ) {
			// Chapter not found - let WordPress show 404
			return;
		}

		// Get the chapter post
		$chapter = $chapter_query->posts[0];

		// Access global $wp_query
		global $wp_query;

		// Set the posts array with our chapter
		$wp_query->posts = array( $chapter );
		$wp_query->post = $chapter;
		$wp_query->post_count = 1;
		$wp_query->found_posts = 1;
		$wp_query->max_num_pages = 1;

		// Set query flags for singular post
		$wp_query->is_singular = true;
		$wp_query->is_single = true;
		$wp_query->is_404 = false;
		$wp_query->is_page = false;
		$wp_query->is_archive = false;

		// Set queried object
		$wp_query->queried_object = $chapter;
		$wp_query->queried_object_id = $chapter->ID;

		// Set global $post
		$GLOBALS['post'] = $chapter;

		// Setup postdata for template tags
		setup_postdata( $chapter );

		// Send 200 OK status
		status_header( 200 );
	}

	/**
	 * Display suspension notice to banned users on frontend
	 *
	 * Shows a persistent notice to banned users on all frontend pages.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function display_suspension_notice() {
		// Only show to logged-in users
		if ( ! fanfic_effective_is_user_logged_in() ) {
			return;
		}

		$current_user = wp_get_current_user();

		// Check if user has the banned role
		if ( ! in_array( 'fanfiction_banned_user', fanfic_get_effective_user_roles( $current_user->ID ), true ) ) {
			return;
		}

		// Get suspension details
		$suspension_message = function_exists( 'fanfic_get_suspension_message' )
			? fanfic_get_suspension_message( $current_user->ID )
			: __( 'Your account has been suspended.', 'fanfiction-manager' );
		$has_active_message = class_exists( 'Fanfic_Moderation_Messages' )
			? Fanfic_Moderation_Messages::has_active_message( $current_user->ID, 'user', $current_user->ID, 'restriction' )
			: false;
		$has_unread_reply = class_exists( 'Fanfic_Moderation_Messages' ) && method_exists( 'Fanfic_Moderation_Messages', 'active_thread_has_unread_for_author' )
			? Fanfic_Moderation_Messages::active_thread_has_unread_for_author( $current_user->ID, 'user', $current_user->ID, 'restriction' )
			: false;
		$message_blacklisted = Fanfic_Blacklist::is_message_sender_blacklisted( $current_user->ID );
		$admin_bar_showing  = is_admin_bar_showing();

		?>
		<div id="fanfic-suspension-notice" class="fanfic-suspension-notice <?php echo $admin_bar_showing ? 'fanfic-suspension-notice-with-admin-bar' : ''; ?>">
			<p class="fanfic-suspension-notice__content">
				<?php echo esc_html( $suspension_message ); ?>
				<span class="fanfic-suspension-notice__subtext">
					<?php esc_html_e( 'You can view your content but cannot create or edit stories.', 'fanfiction-manager' ); ?>
				</span>
				<?php if ( class_exists( 'Fanfic_Moderation_Messages' ) ) : ?>
					<?php if ( $message_blacklisted && ! $has_active_message ) : ?>
						<button
							type="button"
							class="fanfic-button secondary fanfic-suspension-notice__button"
							disabled
							aria-disabled="true">
							<?php esc_html_e( 'Messaging Unavailable', 'fanfiction-manager' ); ?>
						</button>
					<?php else : ?>
					<button
						type="button"
						class="fanfic-button secondary fanfic-suspension-notice__button fanfic-message-mod-btn<?php echo $has_active_message ? ' fanfic-message-chat-active' : ''; ?><?php echo $has_unread_reply ? ' fanfic-message-chat-has-unread' : ''; ?>"
						data-target-type="user"
						data-target-id="<?php echo esc_attr( $current_user->ID ); ?>"
						data-thread-context="restriction"
						<?php $preview_mode = function_exists( 'fanfic_get_frontend_preview_mode' ) ? fanfic_get_frontend_preview_mode() : 'admin'; ?>
						data-preview-mode="<?php echo esc_attr( $preview_mode ); ?>"
						data-open-label="<?php echo esc_attr( __( 'Open Moderation Chat', 'fanfiction-manager' ) ); ?>"
						data-has-unread="<?php echo $has_unread_reply ? '1' : '0'; ?>">
						<?php echo esc_html( $has_active_message ? __( 'Open Moderation Chat', 'fanfiction-manager' ) : __( 'Message Moderation', 'fanfiction-manager' ) ); ?>
					</button>
					<?php endif; ?>
				<?php endif; ?>
			</p>
		</div>
		<?php

		if ( function_exists( 'fanfic_render_moderation_message_modal' ) ) {
			fanfic_render_moderation_message_modal();
		}
	}

	/**
	 * Render the change-author modal used by the frontend admin bar.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_frontend_admin_bar_story_author_modal() {
		if ( is_admin() || ! is_admin_bar_showing() ) {
			return;
		}

		if ( ! current_user_can( 'moderate_fanfiction' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$post = get_queried_object();
		$fanfic_page = (string) get_query_var( 'fanfic_page' );
		if ( in_array( $fanfic_page, array( 'user', 'members', 'member_profile' ), true ) ) {
			$member_name = (string) get_query_var( 'member_name' );
			$member_user = '' !== $member_name ? get_user_by( 'login', $member_name ) : false;
			if ( $member_user instanceof WP_User ) {
				$post = $member_user;
			}
		}
		$profile_user = $post instanceof WP_User ? $post : null;
		$post_object  = $post instanceof WP_Post ? $post : null;
		if ( ! $profile_user && ! $post_object ) {
			return;
		}

		$story_id = 0;
		if ( $post_object && 'fanfiction_story' === $post_object->post_type ) {
			$story_id = absint( $post_object->ID );
		} elseif ( $post_object && 'fanfiction_chapter' === $post_object->post_type ) {
			$story_id = absint( $post_object->post_parent );
		}

		if ( $story_id > 0 && 'fanfiction_story' === get_post_type( $story_id ) ) {
			$authors = get_users(
				array(
					'role__in' => array(
						'administrator',
						'fanfiction_admin',
						'fanfiction_moderator',
						'fanfiction_author',
						'fanfiction_reader',
					),
					'orderby'  => 'display_name',
					'order'    => 'ASC',
				)
			);
			?>
			<div id="fanfic-admin-bar-author-modal" class="fanfic-admin-bar-author-modal" hidden>
				<div class="fanfic-admin-bar-author-modal__backdrop"></div>
				<div class="fanfic-admin-bar-author-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="fanfic-admin-bar-author-modal-title">
					<h2 id="fanfic-admin-bar-author-modal-title"><?php esc_html_e( 'Change Story Author', 'fanfiction-manager' ); ?></h2>
					<p class="fanfic-admin-bar-author-modal__warning"><?php esc_html_e( 'Changing the author removes the original author edit ownership for this story.', 'fanfiction-manager' ); ?></p>
					<label for="fanfic-admin-bar-author-select"><?php esc_html_e( 'Select the new author', 'fanfiction-manager' ); ?></label>
					<select id="fanfic-admin-bar-author-select">
						<option value=""><?php esc_html_e( '-- Select Author --', 'fanfiction-manager' ); ?></option>
						<?php foreach ( $authors as $author ) : ?>
							<option value="<?php echo esc_attr( $author->ID ); ?>" <?php selected( absint( $author->ID ), (int) get_post_field( 'post_author', $story_id ) ); ?>>
								<?php echo esc_html( $author->display_name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="fanfic-admin-bar-author-modal__message" aria-live="polite"></p>
					<div class="fanfic-admin-bar-author-modal__actions">
						<button type="button" class="fanfic-button secondary" data-fanfic-author-modal-cancel><?php esc_html_e( 'Cancel', 'fanfiction-manager' ); ?></button>
						<button
							type="button"
							class="fanfic-button"
							data-fanfic-author-modal-confirm
							data-story-id="<?php echo esc_attr( $story_id ); ?>"
							data-nonce="<?php echo esc_attr( wp_create_nonce( 'fanfic_bulk_change_author' ) ); ?>">
							<?php esc_html_e( 'Change Author', 'fanfiction-manager' ); ?>
						</button>
					</div>
				</div>
			</div>
			<?php
		}

		if ( $post_object instanceof WP_Post && in_array( $post_object->post_type, array( 'fanfiction_story', 'fanfiction_chapter' ), true ) ) {
			$block_target_id     = absint( $post_object->ID );
			$block_target_action = 'fanfiction_story' === $post_object->post_type ? 'fanfic_toggle_story_block' : 'fanfic_toggle_chapter_block';
			$block_target_nonce  = 'fanfiction_story' === $post_object->post_type
				? wp_create_nonce( 'fanfic_toggle_story_block_' . $block_target_id )
				: wp_create_nonce( 'fanfic_toggle_chapter_block_' . $block_target_id );
			$block_title         = 'fanfiction_story' === $post_object->post_type ? __( 'Block Story', 'fanfiction-manager' ) : __( 'Block Chapter', 'fanfiction-manager' );
			$block_warning       = 'fanfiction_story' === $post_object->post_type
				? __( 'Choose a reason and optional details for the author before blocking this story.', 'fanfiction-manager' )
				: __( 'Choose a reason and optional details for the author before blocking this chapter.', 'fanfiction-manager' );
			$block_reason_labels = function_exists( 'fanfic_get_block_reason_labels' ) ? fanfic_get_block_reason_labels() : array();
			$block_reason_select = 'fanfiction_story' === $post_object->post_type ? 'fanfic-admin-bar-story-block-reason' : 'fanfic-admin-bar-chapter-block-reason';
			$block_reason_text   = 'fanfiction_story' === $post_object->post_type ? 'fanfic-admin-bar-story-block-reason-text' : 'fanfic-admin-bar-chapter-block-reason-text';
			$block_button_label  = 'fanfiction_story' === $post_object->post_type ? __( 'Block Story', 'fanfiction-manager' ) : __( 'Block Chapter', 'fanfiction-manager' );
			?>
			<div id="fanfic-admin-bar-block-modal" class="fanfic-modal" style="display:none;" aria-hidden="true" aria-modal="true" role="dialog" aria-labelledby="fanfic-admin-bar-block-modal-title">
				<div class="fanfic-modal-overlay"></div>
				<div class="fanfic-modal-content">
					<h2 id="fanfic-admin-bar-block-modal-title"><?php echo esc_html( $block_title ); ?></h2>
					<p class="fanfic-modal-warning"><?php echo esc_html( $block_warning ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fanfic-modal-body" id="fanfic-admin-bar-block-form">
						<input type="hidden" name="action" value="<?php echo esc_attr( $block_target_action ); ?>">
						<input type="hidden" name="<?php echo esc_attr( 'fanfiction_story' === $post_object->post_type ? 'story_id' : 'chapter_id' ); ?>" value="<?php echo esc_attr( $block_target_id ); ?>">
						<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $block_target_nonce ); ?>">
						<label for="<?php echo esc_attr( $block_reason_select ); ?>"><?php esc_html_e( 'Select a reason:', 'fanfiction-manager' ); ?></label>
						<select id="<?php echo esc_attr( $block_reason_select ); ?>" name="block_reason">
							<?php foreach ( $block_reason_labels as $reason_key => $reason_label ) : ?>
								<option value="<?php echo esc_attr( $reason_key ); ?>" <?php selected( 'other', $reason_key ); ?>>
									<?php echo esc_html( $reason_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<label for="<?php echo esc_attr( $block_reason_text ); ?>"><?php esc_html_e( 'Optional details for the author:', 'fanfiction-manager' ); ?></label>
						<textarea id="<?php echo esc_attr( $block_reason_text ); ?>" name="block_reason_text" rows="4" maxlength="1000" placeholder="<?php esc_attr_e( 'Add a short explanation for the author.', 'fanfiction-manager' ); ?>"></textarea>
						<div class="fanfic-modal-actions">
							<button type="button" class="fanfic-button secondary" data-fanfic-block-modal-cancel><?php esc_html_e( 'Cancel', 'fanfiction-manager' ); ?></button>
							<button type="submit" class="fanfic-button primary"><?php echo esc_html( $block_button_label ); ?></button>
						</div>
					</form>
				</div>
			</div>
			<?php
		}

		if ( $post_object instanceof WP_Post && 'fanfiction_chapter' === $post_object->post_type ) {
			$chapter_author_id = (int) $post_object->post_author;
			if ( $chapter_author_id > 0 && $chapter_author_id !== get_current_user_id() ) {
				$direct_thread = class_exists( 'Fanfic_Moderation_Messages' )
					? Fanfic_Moderation_Messages::get_active_message( $chapter_author_id, 'user', $chapter_author_id, 'direct_profile' )
					: null;
				$has_active_direct_thread = ! empty( $direct_thread['id'] );
				$has_unread_for_moderator = ! empty( $direct_thread['unread_for_moderator'] );
				?>
				<button
					type="button"
					id="fanfic-admin-bar-hidden-message-author"
					class="fanfic-message-mod-btn fanfic-admin-bar-hidden-trigger<?php echo $has_active_direct_thread ? ' fanfic-message-chat-active' : ''; ?><?php echo $has_unread_for_moderator ? ' fanfic-message-chat-has-unread' : ''; ?>"
					data-target-type="user"
					data-target-id="<?php echo esc_attr( $chapter_author_id ); ?>"
					data-thread-context="direct_profile"
					data-is-moderator="1"
					data-has-unread="<?php echo $has_unread_for_moderator ? '1' : '0'; ?>"
					data-open-label="<?php echo esc_attr( __( 'Open Conversation', 'fanfiction-manager' ) ); ?>">
					<?php esc_html_e( 'Message Author', 'fanfiction-manager' ); ?>
				</button>
				<?php
			}
		}

		if ( $profile_user instanceof WP_User ) {
			$target_user_id = absint( $profile_user->ID );
			$direct_thread = class_exists( 'Fanfic_Moderation_Messages' )
				? Fanfic_Moderation_Messages::get_active_message( $target_user_id, 'user', $target_user_id, 'direct_profile' )
				: null;
			$has_active_direct_thread = ! empty( $direct_thread['id'] );
			$has_unread_for_moderator = ! empty( $direct_thread['unread_for_moderator'] );
			?>
			<button
				type="button"
				id="fanfic-admin-bar-hidden-message-user"
				class="fanfic-message-mod-btn fanfic-admin-bar-hidden-trigger<?php echo $has_active_direct_thread ? ' fanfic-message-chat-active' : ''; ?><?php echo $has_unread_for_moderator ? ' fanfic-message-chat-has-unread' : ''; ?>"
				data-target-type="user"
				data-target-id="<?php echo esc_attr( $target_user_id ); ?>"
				data-thread-context="direct_profile"
				data-is-moderator="1"
				data-has-unread="<?php echo $has_unread_for_moderator ? '1' : '0'; ?>"
				data-open-label="<?php echo esc_attr( __( 'Open Conversation', 'fanfiction-manager' ) ); ?>">
				<?php esc_html_e( 'Message User', 'fanfiction-manager' ); ?>
			</button>
			<?php if ( $target_user_id !== get_current_user_id() ) : ?>
				<?php $is_target_banned = in_array( 'fanfiction_banned_user', (array) $profile_user->roles, true ); ?>
				<button
					type="button"
					id="fanfic-admin-bar-hidden-block-user"
					class="fanfic-profile-ban-toggle fanfic-admin-bar-hidden-trigger<?php echo $is_target_banned ? ' is-banned' : ''; ?>"
					data-user-id="<?php echo esc_attr( $target_user_id ); ?>"
					data-nonce="<?php echo esc_attr( wp_create_nonce( 'fanfic_user_action_' . $target_user_id ) ); ?>"
					data-is-banned="<?php echo $is_target_banned ? '1' : '0'; ?>"
					data-ban-label="<?php echo esc_attr( __( 'Block User', 'fanfiction-manager' ) ); ?>"
					data-unban-label="<?php echo esc_attr( __( 'Unblock User', 'fanfiction-manager' ) ); ?>"
					data-target-name="<?php echo esc_attr( $profile_user->display_name ); ?>">
					<?php echo esc_html( $is_target_banned ? __( 'Unblock User', 'fanfiction-manager' ) : __( 'Block User', 'fanfiction-manager' ) ); ?>
				</button>
			<?php endif; ?>
			<?php
		}
		?>
		<script>
			(function() {
				var modal = document.getElementById('fanfic-admin-bar-author-modal');
				var blockModal = document.getElementById('fanfic-admin-bar-block-modal');
				var trigger = document.getElementById('wp-admin-bar-fanfic-story-action-change-author') || document.getElementById('wp-admin-bar-fanfic-chapter-action-change-author');
				var blockTriggers = Array.prototype.slice.call(document.querySelectorAll('.fanfic-open-block-modal'));
				var cancel = modal ? modal.querySelector('[data-fanfic-author-modal-cancel]') : null;
				var blockCancel = blockModal ? blockModal.querySelector('[data-fanfic-block-modal-cancel]') : null;
				var confirmButton = modal ? modal.querySelector('[data-fanfic-author-modal-confirm]') : null;
				var select = modal ? modal.querySelector('#fanfic-admin-bar-author-select') : null;
				var message = modal ? modal.querySelector('.fanfic-admin-bar-author-modal__message') : null;
				var backdrop = modal ? modal.querySelector('.fanfic-admin-bar-author-modal__backdrop') : null;
				var blockBackdrop = blockModal ? blockModal.querySelector('.fanfic-modal-overlay') : null;
				var blockTitle = blockModal ? blockModal.querySelector('#fanfic-admin-bar-block-modal-title') : null;
				var blockWarning = blockModal ? blockModal.querySelector('.fanfic-modal-warning') : null;
				var blockForm = blockModal ? blockModal.querySelector('#fanfic-admin-bar-block-form') : null;
				var blockActionInput = blockForm ? blockForm.querySelector('input[name="action"]') : null;
				var blockTargetInput = blockForm ? blockForm.querySelector('input[name="story_id"], input[name="chapter_id"]') : null;
				var blockNonceInput = blockForm ? blockForm.querySelector('input[name="_wpnonce"]') : null;
				var blockSubmitButton = blockForm ? blockForm.querySelector('.fanfic-modal-actions button[type="submit"]') : null;
				var blockReasonSelect = blockModal ? blockModal.querySelector('select[name="block_reason"]') : null;
				var blockReasonText = blockModal ? blockModal.querySelector('textarea[name="block_reason_text"]') : null;
				var blockDefaults = blockModal ? {
					action: blockActionInput ? String(blockActionInput.value || '').trim() : '',
					targetInputName: blockTargetInput ? String(blockTargetInput.name || '').trim() : '',
					targetId: blockTargetInput ? parseInt(blockTargetInput.value || '0', 10) || 0 : 0,
					nonce: blockNonceInput ? String(blockNonceInput.value || '').trim() : '',
					title: blockTitle ? String(blockTitle.textContent || '').trim() : '',
					warning: blockWarning ? String(blockWarning.textContent || '').trim() : '',
					submitLabel: blockSubmitButton ? String(blockSubmitButton.textContent || '').trim() : '',
				} : null;

				function getBlockTriggerConfig(blockTrigger) {
					var targetType = String(blockTrigger.getAttribute('data-fanfic-block-target-type') || '').trim();
					var targetId = parseInt(blockTrigger.getAttribute('data-fanfic-block-target-id') || '0', 10) || 0;
					var targetAction = String(blockTrigger.getAttribute('data-fanfic-block-target-action') || '').trim();
					var targetInputName = String(blockTrigger.getAttribute('data-fanfic-block-target-input') || '').trim();
					var nonce = String(blockTrigger.getAttribute('data-fanfic-block-nonce') || '').trim();
					var title = String(blockTrigger.getAttribute('data-fanfic-block-title') || '').trim();
					var warning = String(blockTrigger.getAttribute('data-fanfic-block-warning') || '').trim();
					var submitLabel = String(blockTrigger.getAttribute('data-fanfic-block-submit-label') || '').trim();

					if (!targetType) {
						if (blockTrigger.classList.contains('fanfic-admin-bar-block-chapter-trigger') || blockTrigger.classList.contains('fanfic-chapter-block-toggle')) {
							targetType = 'chapter';
						} else if (blockTrigger.classList.contains('fanfic-admin-bar-block-story-trigger') || blockTrigger.classList.contains('fanfic-story-block-toggle')) {
							targetType = 'story';
						} else if (blockTrigger.hasAttribute('data-chapter-id')) {
							targetType = 'chapter';
						} else if (blockTrigger.hasAttribute('data-story-id')) {
							targetType = 'story';
						} else if (blockDefaults && blockDefaults.targetInputName) {
							targetType = 'chapter_id' === blockDefaults.targetInputName ? 'chapter' : 'story';
						}
					}

					if (!targetId) {
						if ('chapter' === targetType) {
							targetId = parseInt(blockTrigger.getAttribute('data-chapter-id') || '0', 10) || 0;
							if (!targetId && blockDefaults && 'chapter_id' === blockDefaults.targetInputName) {
								targetId = blockDefaults.targetId || 0;
							}
						} else if ('story' === targetType) {
							targetId = parseInt(blockTrigger.getAttribute('data-story-id') || '0', 10) || 0;
							if (!targetId && blockDefaults && 'story_id' === blockDefaults.targetInputName) {
								targetId = blockDefaults.targetId || 0;
							}
						}
					}

					if (!targetAction && blockActionInput) {
						targetAction = String(blockActionInput.value || '').trim();
					}
					if (!targetAction && blockDefaults) {
						targetAction = blockDefaults.action;
					}
					if (!targetInputName && blockTargetInput) {
						targetInputName = String(blockTargetInput.name || '').trim();
					}
					if (!targetInputName && blockDefaults) {
						targetInputName = blockDefaults.targetInputName;
					}
					if (!nonce && blockNonceInput) {
						nonce = String(blockNonceInput.value || '').trim();
					}
					if (!nonce && blockDefaults) {
						nonce = blockDefaults.nonce;
					}

					if (!title) {
						title = blockDefaults && blockDefaults.title ? blockDefaults.title : ('chapter' === targetType ? '<?php echo esc_js( __( 'Block Chapter', 'fanfiction-manager' ) ); ?>' : '<?php echo esc_js( __( 'Block Story', 'fanfiction-manager' ) ); ?>');
					}

					if (!warning) {
						warning = blockDefaults && blockDefaults.warning ? blockDefaults.warning : ('chapter' === targetType
							? '<?php echo esc_js( __( 'Choose a reason and optional details for the author before blocking this chapter.', 'fanfiction-manager' ) ); ?>'
							: '<?php echo esc_js( __( 'Choose a reason and optional details for the author before blocking this story.', 'fanfiction-manager' ) ); ?>');
					}

					if (!submitLabel) {
						submitLabel = blockDefaults && blockDefaults.submitLabel ? blockDefaults.submitLabel : ('chapter' === targetType ? '<?php echo esc_js( __( 'Block Chapter', 'fanfiction-manager' ) ); ?>' : '<?php echo esc_js( __( 'Block Story', 'fanfiction-manager' ) ); ?>');
					}

					if (!targetAction) {
						targetAction = 'chapter' === targetType ? 'fanfic_toggle_chapter_block' : 'fanfic_toggle_story_block';
					}
					if (!targetInputName) {
						targetInputName = 'chapter' === targetType ? 'chapter_id' : 'story_id';
					}

					return {
						targetType: targetType,
						targetId: targetId,
						targetAction: targetAction,
						targetInputName: targetInputName,
						nonce: nonce,
						title: title,
						warning: warning,
						submitLabel: submitLabel,
					};
				}

				function configureBlockModal(blockTrigger) {
					var config;

					if (!blockModal || !blockForm || !blockTrigger) {
						return false;
					}

					config = getBlockTriggerConfig(blockTrigger);
					if (!config.targetId || !config.targetAction || !config.targetInputName) {
						return false;
					}

					if (blockTitle) {
						blockTitle.textContent = config.title;
					}
					if (blockWarning) {
						blockWarning.textContent = config.warning;
					}
					if (blockSubmitButton) {
						blockSubmitButton.textContent = config.submitLabel;
					}
					if (blockActionInput) {
						blockActionInput.value = config.targetAction;
					}
					if (blockTargetInput) {
						blockTargetInput.name = config.targetInputName;
						blockTargetInput.value = String(config.targetId);
					}
					if (blockNonceInput && config.nonce) {
						blockNonceInput.value = config.nonce;
					}
					if (blockReasonSelect) {
						blockReasonSelect.value = 'other';
					}
					if (blockReasonText) {
						blockReasonText.value = '';
					}

					return true;
				}

				function setOpen(isOpen) {
					if (!modal) {
						return;
					}
					modal.hidden = !isOpen;
					document.body.classList.toggle('fanfic-admin-bar-author-modal-open', isOpen);
				}

				function setBlockOpen(isOpen) {
					if (!blockModal) {
						return;
					}

					blockModal.style.display = isOpen ? 'block' : 'none';
					blockModal.hidden = !isOpen;
					blockModal.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
					document.body.classList.toggle('fanfic-admin-bar-author-modal-open', isOpen);
				}

				function setMessage(text, isError) {
					if (!message) {
						return;
					}

					message.textContent = text || '';
					message.classList.toggle('is-error', !!isError);
				}

				if (trigger && modal) {
					trigger.addEventListener('click', function(event) {
						event.preventDefault();
						setMessage('', false);
						setOpen(true);
					});
				}

				[cancel, backdrop].forEach(function(element) {
					if (!element) {
						return;
					}
					element.addEventListener('click', function() {
						setOpen(false);
					});
				});

				[blockCancel, blockBackdrop].forEach(function(element) {
					if (!element) {
						return;
					}

					element.addEventListener('click', function(event) {
						event.preventDefault();
						setBlockOpen(false);
					});
				});

				if (blockTriggers.length && blockModal) {
					blockTriggers.forEach(function(blockTrigger) {
						if (!blockTrigger || blockTrigger.hasAttribute('disabled') || blockTrigger.getAttribute('aria-disabled') === 'true') {
							return;
						}

						blockTrigger.addEventListener('click', function(event) {
							event.preventDefault();
							if (!configureBlockModal(blockTrigger)) {
								return;
							}
							setBlockOpen(true);
							if (blockReasonSelect) {
								blockReasonSelect.focus();
							}
						});
					});
				}

				document.addEventListener('keydown', function(event) {
					if (modal && 'Escape' === event.key && !modal.hidden) {
						setOpen(false);
					}
					if (blockModal && 'Escape' === event.key && !blockModal.hidden) {
						setBlockOpen(false);
					}
				});

				if (confirmButton && select) {
					confirmButton.addEventListener('click', function() {
						var newAuthorId = select.value;
						if (!newAuthorId) {
							setMessage('<?php echo esc_js( __( 'Select an author first.', 'fanfiction-manager' ) ); ?>', true);
							return;
						}

						setMessage('<?php echo esc_js( __( 'Updating author...', 'fanfiction-manager' ) ); ?>', false);

						var body = new URLSearchParams();
						body.append('action', 'fanfic_bulk_change_author');
						body.append('nonce', confirmButton.getAttribute('data-nonce'));
						body.append('new_author_id', newAuthorId);
						body.append('story_ids[]', confirmButton.getAttribute('data-story-id'));

						fetch('<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>', {
							method: 'POST',
							headers: {
								'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
							},
							body: body.toString(),
							credentials: 'same-origin'
						}).then(function(response) {
							return response.json();
						}).then(function(payload) {
							if (!payload || !payload.success) {
								var errorMessage = payload && payload.data && payload.data.message ? payload.data.message : '<?php echo esc_js( __( 'Author change failed.', 'fanfiction-manager' ) ); ?>';
								setMessage(errorMessage, true);
								return;
							}

							setOpen(false);
							window.location.reload();
						}).catch(function() {
							setMessage('<?php echo esc_js( __( 'Author change failed.', 'fanfiction-manager' ) ); ?>', true);
						});
					});
				}

				function bridge(adminBarId, hiddenTriggerId) {
					var adminBarTrigger = document.getElementById(adminBarId);
					var hiddenTrigger = document.getElementById(hiddenTriggerId);
					if (!adminBarTrigger || !hiddenTrigger) {
						return;
					}

					adminBarTrigger.addEventListener('click', function(event) {
						event.preventDefault();
						hiddenTrigger.click();
					});
				}

				bridge('wp-admin-bar-fanfic-chapter-action-message-author', 'fanfic-admin-bar-hidden-message-author');
				bridge('wp-admin-bar-fanfic-profile-action-message-user', 'fanfic-admin-bar-hidden-message-user');
				bridge('wp-admin-bar-fanfic-profile-action-block-user', 'fanfic-admin-bar-hidden-block-user');
			})();
		</script>
		<?php
	}

	/**
	 * Enqueue frontend styles and scripts
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_frontend_assets() {
		// Only enqueue on frontend
		if ( is_admin() ) {
			return;
		}

		// Enqueue frontend CSS
		wp_enqueue_style( 'dashicons' );

		$css_file    = FANFIC_PLUGIN_DIR . 'assets/css/fanfiction-frontend.css';
		$css_version = file_exists( $css_file ) ? (string) filemtime( $css_file ) : FANFIC_VERSION;
		wp_enqueue_style(
			'fanfiction-frontend',
			FANFIC_PLUGIN_URL . 'assets/css/fanfiction-frontend.css',
			array(),
			$css_version,
			'all'
		);
		wp_add_inline_style( 'fanfiction-frontend', Fanfic_Appearance::get_css() );

		$glightbox_css_file = FANFIC_PLUGIN_DIR . 'assets/css/glightbox.min.css';
		if ( file_exists( $glightbox_css_file ) ) {
			wp_enqueue_style(
				'fanfic-glightbox',
				FANFIC_PLUGIN_URL . 'assets/css/glightbox.min.css',
				array(),
				(string) filemtime( $glightbox_css_file ),
				'all'
			);
		}

		// Add inline styles for custom width settings
		$page_width = get_option( 'fanfic_page_width', '1200px' );
		if ( 'automatic' !== $page_width && preg_match( '/^(\d+)(px|%)$/', $page_width, $matches ) ) {
			$value = $matches[1];
			$unit = $matches[2];

			// Handle px and % differently for proper responsive behavior
			// margin: 0 auto centers the element horizontally
			// padding provides breathing room on mobile devices
			// box-sizing ensures padding is included in width calculation
			if ( 'px' === $unit ) {
				// Pixels: use max-width with width: 100% for responsive shrinking
				$custom_css = "#fanfiction-wrapper {
					max-width: {$value}px;
					width: 100%;
					margin: 0 auto;
					padding-left: 1rem;
					padding-right: 1rem;
					box-sizing: border-box;
				}";
			} else {
				// Percentages: use width only (user's explicit choice)
				$custom_css = "#fanfiction-wrapper {
					width: {$value}%;
					margin: 0 auto;
					padding-left: 1rem;
					padding-right: 1rem;
					box-sizing: border-box;
				}";
			}

			wp_add_inline_style( 'fanfiction-frontend', $custom_css );
		}

		// Enqueue frontend JS (if exists)
		$js_file = FANFIC_PLUGIN_DIR . 'assets/js/fanfiction-frontend.js';
		if ( file_exists( $js_file ) ) {
			$js_version = (string) filemtime( $js_file );
			wp_enqueue_script(
				'fanfiction-frontend',
				FANFIC_PLUGIN_URL . 'assets/js/fanfiction-frontend.js',
				array( 'jquery' ),
				$js_version,
				true
			);
			wp_set_script_translations( 'fanfiction-frontend', 'fanfiction-manager', FANFIC_PLUGIN_DIR . 'languages' );

			// Localize script with AJAX URL and nonce
			wp_localize_script(
				'fanfiction-frontend',
				'fanficAjax',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'fanfic_ajax_nonce' ),
				)
			);
		}

		$glightbox_js_file = FANFIC_PLUGIN_DIR . 'assets/js/glightbox.min.js';
		if ( file_exists( $glightbox_js_file ) ) {
			wp_enqueue_script(
				'fanfic-glightbox',
				FANFIC_PLUGIN_URL . 'assets/js/glightbox.min.js',
				array(),
				(string) filemtime( $glightbox_js_file ),
				true
			);

			wp_add_inline_script(
				'fanfic-glightbox',
				"(function(){if(typeof GLightbox!=='function'){return;}document.addEventListener('DOMContentLoaded',function(){GLightbox({selector:'.fanfic-lightbox-trigger',touchNavigation:true,loop:false});});})();",
				'after'
			);
		}

		// Enqueue unified interactions JS (Phase 5)
		$interactions_js_file = FANFIC_PLUGIN_DIR . 'assets/js/fanfiction-interactions.js';
		if ( file_exists( $interactions_js_file ) ) {
			$interactions_js_version = (string) filemtime( $interactions_js_file );
			$read_tracking_config = $this->get_read_tracking_config();
			$allow_anonymous_reports = (bool) Fanfic_Settings::get_setting( 'allow_anonymous_reports', false );
			$report_recaptcha_site_key = get_option( 'fanfic_recaptcha_site_key', '' );
			wp_enqueue_script(
				'fanfiction-interactions',
				FANFIC_PLUGIN_URL . 'assets/js/fanfiction-interactions.js',
				array( 'jquery', 'fanfiction-frontend' ),
				$interactions_js_version,
				true
			);
			wp_set_script_translations( 'fanfiction-interactions', 'fanfiction-manager', FANFIC_PLUGIN_DIR . 'languages' );

			// Localize script with unified nonce name (same as frontend and likes/rating)
			wp_localize_script(
				'fanfiction-interactions',
				'fanficAjax',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'fanfic_ajax_nonce' ),
					'debug'   => defined( 'WP_DEBUG' ) && WP_DEBUG,
					'isLoggedIn' => fanfic_effective_is_user_logged_in(),
					'allowAnonymousReports' => $allow_anonymous_reports,
					'reportRecaptchaSiteKey' => $report_recaptcha_site_key,
					'needsSync'  => fanfic_effective_is_user_logged_in() ? (bool) get_transient( 'fanfic_needs_sync_' . fanfic_get_effective_current_user_id() ) : false,
					'enableDislikes' => (bool) Fanfic_Settings::get_setting( 'enable_dislikes', false ),
				'canFeatureStories' => Fanfic_Featured_Stories::can_user_feature(),
					'readTracking' => $read_tracking_config,
					'strings' => array(
						'ratingSubmitted'   => __( 'Rating submitted!', 'fanfiction-manager' ),
						'ratingUpdated'     => __( 'Rating updated!', 'fanfiction-manager' ),
						'liked'             => '', // No balloon - button text change is enough
						'unliked'           => '', // No balloon - button text change is enough
						'followAdded'     => '', // No balloon - button text change is enough
						'followRemoved'   => '', // No balloon - button text change is enough
						'markedRead'        => '', // No balloon - button text change is enough
						'subscribed'        => __( 'Subscription successful!', 'fanfiction-manager' ),
						'error'             => __( 'An error occurred. Please try again.', 'fanfiction-manager' ),
						'rateLimited'       => __( 'Too many requests. Please wait a moment.', 'fanfiction-manager' ),
						'loginRequired'     => __( 'You must be logged in to do that.', 'fanfiction-manager' ),
					'copiedLink'        => __( 'Copied link.', 'fanfiction-manager' ),
					'copyThisLinkPrompt' => __( 'Copy this link:', 'fanfiction-manager' ),
					'anonymousReportsDisabled' => __( 'Anonymous reports are disabled. Please log in to report content.', 'fanfiction-manager' ),
					'reportReasonRequired' => __( 'Please choose a report reason.', 'fanfiction-manager' ),
					'reportDetailsRequired' => __( 'Please add details when selecting Other.', 'fanfiction-manager' ),
						'reportAlreadySubmitted' => __( 'You have already reported this version of the content. You can report it again after it receives a qualifying update.', 'fanfiction-manager' ),
						'reportedState'     => __( 'Reported', 'fanfiction-manager' ),
						'reportLabel'       => __( 'Report', 'fanfiction-manager' ),
						'reportSubmitted'   => __( 'Report submitted successfully. Thank you for helping keep our community safe.', 'fanfiction-manager' ),
						'recaptchaLoadFailed' => __( 'Could not load reCAPTCHA. Please refresh and try again.', 'fanfiction-manager' ),
						'recaptchaRequired'  => __( 'Please complete the reCAPTCHA verification and try again.', 'fanfiction-manager' ),
						'featureStory'       => __( 'Feature', 'fanfiction-manager' ),
						'unfeatureStory'     => __( 'Unfeature', 'fanfiction-manager' ),
						'modMessageSent'     => __( 'Message sent successfully.', 'fanfiction-manager' ),
						'modMessageOpenState'=> __( 'Open Moderation Chat', 'fanfiction-manager' ),
						'modMessageOpenStateDirect' => __( 'Open Conversation', 'fanfiction-manager' ),
						'modMessageError'    => __( 'Failed to send message. Please try again.', 'fanfiction-manager' ),
						'modMessageTooLong'  => __( 'Message must be between 1 and 1000 characters.', 'fanfiction-manager' ),
						'modMessageEmpty'    => __( 'Please enter a message before sending.', 'fanfiction-manager' ),
						'modThreadLoading'   => __( 'Loading conversation...', 'fanfiction-manager' ),
						'modThreadEmpty'     => __( 'No messages yet. Send the first message to moderation.', 'fanfiction-manager' ),
						'modThreadEmptyDirect' => __( 'No messages yet in this conversation.', 'fanfiction-manager' ),
						'modThreadUnread'    => __( 'New moderator reply', 'fanfiction-manager' ),
						'modThreadClosed'    => __( 'This conversation is closed.', 'fanfiction-manager' ),
						'modThreadNotStarted' => __( 'Moderation has not started this conversation yet.', 'fanfiction-manager' ),
						'modThreadPreviewBanned' => __( 'Preview mode: this account is not actually banned.', 'fanfiction-manager' ),
						'modModalTitleRestriction' => __( 'Moderation Chat', 'fanfiction-manager' ),
						'modModalTitleDirect' => __( 'Direct Moderation Message', 'fanfiction-manager' ),
						'modModalDescriptionRestriction' => __( 'Use this chat to discuss a restriction with moderators.', 'fanfiction-manager' ),
						'modModalDescriptionDirectAuthor' => __( 'Use this chat to reply to a moderator-initiated conversation.', 'fanfiction-manager' ),
						'modModalDescriptionDirectModerator' => __( 'Use this chat to send direct messages to this user.', 'fanfiction-manager' ),
						'modModalSendLabelRestriction' => __( 'Send message:', 'fanfiction-manager' ),
						'modModalSendLabelDirect' => __( 'Send message:', 'fanfiction-manager' ),
						'modModalPlaceholderRestriction' => __( 'Write your message to moderation...', 'fanfiction-manager' ),
						'modModalPlaceholderDirect' => __( 'Write your message...', 'fanfiction-manager' ),
						'modModalSubmitRestriction' => __( 'Send Message', 'fanfiction-manager' ),
						'modModalSubmitDirect' => __( 'Send Message', 'fanfiction-manager' ),
						'chapterBlockReasonRequired' => __( 'Please choose a block reason.', 'fanfiction-manager' ),
						'chapterBlockConfirm' => __( 'Block this chapter? Authors will be limited to view-only access.', 'fanfiction-manager' ),
						'chapterUnblockConfirm' => __( 'Unblock this chapter?', 'fanfiction-manager' ),
						'chapterBlocking'    => __( 'Blocking...', 'fanfiction-manager' ),
						'chapterUnblocking'  => __( 'Unblocking...', 'fanfiction-manager' ),
						'chapterBlock'       => __( 'Block', 'fanfiction-manager' ),
						'chapterUnblock'     => __( 'Unblock', 'fanfiction-manager' ),
						'chapterBlocked'     => __( 'Blocked', 'fanfiction-manager' ),
						'chapterVisible'     => __( 'Visible', 'fanfiction-manager' ),
						'chapterHidden'      => __( 'Hidden', 'fanfiction-manager' ),
						'profileBlockUser'   => __( 'Block User', 'fanfiction-manager' ),
						'profileUnblockUser' => __( 'Unblock User', 'fanfiction-manager' ),
						'profileBanConfirm'  => __( 'Block %s?', 'fanfiction-manager' ),
						'profileUnbanConfirm' => __( 'Unblock %s?', 'fanfiction-manager' ),
						'profileBlocking'    => __( 'Blocking...', 'fanfiction-manager' ),
						'profileUnblocking'  => __( 'Unblocking...', 'fanfiction-manager' ),
					),
				)
			);
		}

		// Recent Activity tracker (localStorage-based, no server storage)
		$activity_js_file = FANFIC_PLUGIN_DIR . 'assets/js/fanfic-recent-activity.js';
		if ( file_exists( $activity_js_file ) ) {
			global $wp_locale;
			$activity_js_version = (string) filemtime( $activity_js_file );
			wp_enqueue_script(
				'fanfic-recent-activity',
				FANFIC_PLUGIN_URL . 'assets/js/fanfic-recent-activity.js',
				array( 'fanfiction-interactions' ),
				$activity_js_version,
				true
			);
			wp_set_script_translations( 'fanfic-recent-activity', 'fanfiction-manager', FANFIC_PLUGIN_DIR . 'languages' );

			wp_localize_script(
				'fanfic-recent-activity',
				'fanficActivity',
				array(
					'dateFormat' => get_option( 'date_format', 'F j, Y' ),
					'timeFormat' => str_replace( ':s', '', get_option( 'time_format', 'H:i' ) ),
					'locale'     => array(
						'months'      => array_values( $wp_locale->month ),
						'monthsShort' => array_values( $wp_locale->month_abbrev ),
						'days'        => array_values( $wp_locale->weekday ),
						'daysShort'   => array_values( $wp_locale->weekday_abbrev ),
						'meridiem'    => $wp_locale->meridiem,
					),
					'strings'    => array(
						'emptyMessage' => __( 'No recent activity', 'fanfiction-manager' ),
						'showMore'     => __( 'Show more', 'fanfiction-manager' ),
						'clearAll'     => __( 'Clear all', 'fanfiction-manager' ),
						'dismiss'      => __( 'Dismiss', 'fanfiction-manager' ),
					),
				)
			);
		}

		$load_more_js_file = FANFIC_PLUGIN_DIR . 'assets/js/fanfic-load-more.js';
		$is_fanfic_frontend_page = (bool) get_query_var( 'fanfic_page' ) || is_post_type_archive( 'fanfiction_story' );
		if ( $is_fanfic_frontend_page && file_exists( $load_more_js_file ) ) {
			wp_enqueue_script(
				'fanfic-load-more',
				FANFIC_PLUGIN_URL . 'assets/js/fanfic-load-more.js',
				array( 'jquery' ),
				(string) filemtime( $load_more_js_file ),
				true
			);

			wp_localize_script(
				'fanfic-load-more',
				'fanficLoadMore',
				array(
					'strings' => array(
						'loadMore' => __( 'Load more...', 'fanfiction-manager' ),
						'loading'  => __( 'Loading...', 'fanfiction-manager' ),
					),
				)
			);
		}

		// Conditionally load the image uploader script for forms
		global $fanfic_content_template;

		$upload_form_templates = array(
			'template-story-form.php',
			'template-edit-profile.php',
			'template-chapter-form.php',
			'template-series-form.php',
		);

		// Get the current template name being used by the plugin
		$current_template = ! empty( $fanfic_content_template ) ? basename( $fanfic_content_template ) : '';

		if ( in_array( $current_template, $upload_form_templates, true ) ) {
			// Only users with media library access get the library; others pick a file
			$use_library = current_user_can( 'upload_files' );
			if ( $use_library ) {
				wp_enqueue_media();
			}

			wp_enqueue_script(
				'fanfiction-image-upload',
				FANFIC_PLUGIN_URL . 'assets/js/fanfiction-image-upload.js',
				$use_library ? array( 'jquery', 'media-upload', 'media-views' ) : array( 'jquery' ),
				FANFIC_VERSION,
				true
			);
			wp_set_script_translations( 'fanfiction-image-upload', 'fanfiction-manager', FANFIC_PLUGIN_DIR . 'languages' );

			$max_image_bytes = min( fanfic_get_image_upload_settings()['max_bytes'], wp_max_upload_size() );

			wp_localize_script(
				'fanfiction-image-upload',
				'fanficUploader',
				array(
					'maxBytes'  => $max_image_bytes,
					'tooLarge'  => sprintf(
						/* translators: %s: maximum size, e.g. "1 MB" */
						__( 'The image exceeds the maximum size of %s.', 'fanfiction-manager' ),
						size_format( $max_image_bytes )
					),
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'nonce'        => wp_create_nonce( 'fanfic_ajax_image_upload' ),
					'useLibrary'   => $use_library,
					'context'      => __( 'Cover image', 'fanfiction-manager' ),
					'uploading'    => __( 'Uploading...', 'fanfiction-manager' ),
					'uploadFailed' => __( 'The upload failed. Please try again.', 'fanfiction-manager' ),
					'notAnImage'   => __( 'Please choose an image file.', 'fanfiction-manager' ),
				)
			);
		}

		// Fandoms autocomplete for story form
		// Note: Search bar enqueues its own script in the shortcode
		if ( 'template-story-form.php' === $current_template && class_exists( 'Fanfic_Fandoms' ) && Fanfic_Fandoms::is_enabled() ) {
			wp_enqueue_script(
				'fanfiction-fandoms',
				FANFIC_PLUGIN_URL . 'assets/js/fanfiction-fandoms.js',
				array(),
				FANFIC_VERSION,
				true
			);

			wp_localize_script(
				'fanfiction-fandoms',
				'fanficFandoms',
				array(
					'restUrl'   => esc_url_raw( rest_url( Fanfic_Fandoms::REST_NAMESPACE . '/fandoms/search' ) ),
					'restNonce' => wp_create_nonce( 'wp_rest' ),
					'maxFandoms' => Fanfic_Fandoms::MAX_FANDOMS,
					'strings'   => array(
						'remove' => __( 'Remove fandom', 'fanfiction-manager' ),
					),
				)
			);
		}

		// Translations autocomplete for story form
		if ( 'template-story-form.php' === $current_template && class_exists( 'Fanfic_Translations' ) && Fanfic_Translations::is_enabled() ) {
			wp_enqueue_script(
				'fanfiction-translations',
				FANFIC_PLUGIN_URL . 'assets/js/fanfiction-translations.js',
				array(),
				FANFIC_VERSION,
				true
			);

			wp_localize_script(
				'fanfiction-translations',
				'fanficTranslations',
				array(
					'restUrl'        => esc_url_raw( rest_url( Fanfic_Translations::REST_NAMESPACE . '/translations/search-stories' ) ),
					'inheritRestUrl' => esc_url_raw( rest_url( Fanfic_Translations::REST_NAMESPACE . '/translations/inheritance-data' ) ),
					'restNonce'      => wp_create_nonce( 'wp_rest' ),
					'strings'   => array(
						'remove'       => __( 'Remove translation link', 'fanfiction-manager' ),
						'removeFandom' => __( 'Remove fandom', 'fanfiction-manager' ),
					),
				)
			);
		}

		// Co-authors autocomplete for story form and invitation actions on dashboard.
		if ( class_exists( 'Fanfic_Coauthors' ) && Fanfic_Coauthors::is_enabled() ) {
			if ( 'template-story-form.php' === $current_template ) {
				wp_enqueue_script(
					'fanfiction-coauthors',
					FANFIC_PLUGIN_URL . 'assets/js/fanfiction-coauthors.js',
					array(),
					FANFIC_VERSION,
					true
				);

				wp_localize_script(
					'fanfiction-coauthors',
					'fanficCoauthors',
					array(
						'restUrl'      => esc_url_raw( rest_url( Fanfic_Coauthors::REST_NAMESPACE . '/users/search' ) ),
						'restNonce'    => wp_create_nonce( 'wp_rest' ),
						'maxCoauthors' => Fanfic_Coauthors::MAX_COAUTHORS,
						'strings'      => array(
							'remove'  => __( 'Remove co-author', 'fanfiction-manager' ),
							'pending' => __( 'Pending', 'fanfiction-manager' ),
						),
					)
				);
			}

			if ( 'template-dashboard.php' === $current_template ) {
				wp_enqueue_script(
					'fanfiction-coauthors-dashboard',
					FANFIC_PLUGIN_URL . 'assets/js/fanfiction-coauthors-dashboard.js',
					array(),
					FANFIC_VERSION,
					true
				);

				wp_localize_script(
					'fanfiction-coauthors-dashboard',
					'fanficCoauthorsDashboard',
					array(
						'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
						'nonce'    => wp_create_nonce( 'fanfic_ajax_nonce' ),
						'strings'  => array(
							'error'        => __( 'Failed to process invitation response.', 'fanfiction-manager' ),
							'invalidStory' => __( 'Invalid story.', 'fanfiction-manager' ),
						),
					)
				);
			}
		}
	}

	/**
	 * Build read-tracking configuration for frontend auto-read behavior.
	 *
	 * @since 1.6.2
	 * @return array{
	 *   wordsPerMinute:int,
	 *   completionPercent:float,
	 *   minSeconds:int,
	 *   maxSeconds:int,
	 *   chapterWordCount:int
	 * }
	 */
	private function get_read_tracking_config() {
		$config = array(
			'wordsPerMinute'    => 220,
			'completionPercent' => 0.5,
			'minSeconds'        => 20,
			'maxSeconds'        => 480,
			'chapterWordCount'  => 0,
		);

		if ( is_singular( 'fanfiction_chapter' ) ) {
			$chapter_post = get_queried_object();
			if ( $chapter_post instanceof WP_Post && 'fanfiction_chapter' === $chapter_post->post_type ) {
				$chapter_text = trim( wp_strip_all_tags( (string) $chapter_post->post_content ) );
				if ( '' !== $chapter_text ) {
					$word_count = str_word_count( $chapter_text );
					if ( $word_count <= 0 ) {
						$split_words = preg_split( '/\s+/u', $chapter_text, -1, PREG_SPLIT_NO_EMPTY );
						$word_count = is_array( $split_words ) ? count( $split_words ) : 0;
					}
					$config['chapterWordCount'] = absint( $word_count );
				}
			}
		}

		/**
		 * Filter frontend read-tracking configuration.
		 *
		 * @since 1.6.2
		 * @param array $config Read-tracking config.
		 */
		$config = apply_filters( 'fanfic_read_tracking_config', $config );

		$words_per_minute   = isset( $config['wordsPerMinute'] ) ? absint( $config['wordsPerMinute'] ) : 220;
		$min_seconds        = isset( $config['minSeconds'] ) ? absint( $config['minSeconds'] ) : 20;
		$max_seconds        = isset( $config['maxSeconds'] ) ? absint( $config['maxSeconds'] ) : 480;
		$chapter_word_count = isset( $config['chapterWordCount'] ) ? absint( $config['chapterWordCount'] ) : 0;
		$completion_percent = isset( $config['completionPercent'] ) ? (float) $config['completionPercent'] : 0.5;

		$words_per_minute   = min( 600, max( 100, $words_per_minute ) );
		$min_seconds        = min( 600, max( 5, $min_seconds ) );
		$max_seconds        = min( 1800, max( $min_seconds, $max_seconds ) );
		$completion_percent = min( 1, max( 0.05, $completion_percent ) );

		return array(
			'wordsPerMinute'    => $words_per_minute,
			'completionPercent' => $completion_percent,
			'minSeconds'        => $min_seconds,
			'maxSeconds'        => $max_seconds,
			'chapterWordCount'  => $chapter_word_count,
		);
	}

	/**
	 * Block access to blocked stories for authors and public users
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_blocked_story_access() {
		if ( is_admin() ) {
			return;
		}

		if ( ! is_singular( array( 'fanfiction_story', 'fanfiction_chapter' ) ) ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post || empty( $post->ID ) ) {
			return;
		}

		$is_story = 'fanfiction_story' === $post->post_type;
		$story_id = $is_story ? (int) $post->ID : (int) $post->post_parent;
		$chapter_id = $is_story ? 0 : (int) $post->ID;

		if ( ! $story_id ) {
			return;
		}

		$story_is_blocked = fanfic_is_story_blocked( $story_id );
		$chapter_is_blocked = $chapter_id ? fanfic_is_chapter_blocked( $chapter_id ) : false;

		if ( ! $story_is_blocked && ! $chapter_is_blocked ) {
			return;
		}

		// Allow admins and moderators full access
		if ( function_exists( 'fanfic_current_user_can_use_moderation_controls' ) && fanfic_current_user_can_use_moderation_controls() ) {
			return;
		}

		// Allow authors to view blocked/hidden content in read-only mode.
		if ( fanfic_current_user_can_view_restricted_post( $post->ID ) || fanfic_current_user_can_view_restricted_post( $story_id ) ) {
			return;
		}

		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_404_template();
		exit;
	}

	/**
	 * Toggle chapter block status from moderator/admin actions.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_chapter_block_toggle() {
		$chapter_id = isset( $_REQUEST['chapter_id'] ) ? absint( wp_unslash( $_REQUEST['chapter_id'] ) ) : 0;
		$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
		$block_reason = isset( $_REQUEST['block_reason'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['block_reason'] ) ) : 'other';
		$block_reason_text = isset( $_REQUEST['block_reason_text'] ) ? sanitize_textarea_field( wp_unslash( $_REQUEST['block_reason_text'] ) ) : '';
		$redirect_url = wp_get_referer();

		if ( ! $redirect_url ) {
			$redirect_url = home_url( '/' );
		}

		if ( ! $chapter_id || ! wp_verify_nonce( $nonce, 'fanfic_toggle_chapter_block_' . $chapter_id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fanfiction-manager' ) );
		}

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fanfiction' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'fanfiction-manager' ) );
		}

		$chapter = get_post( $chapter_id );
		if ( ! $chapter || 'fanfiction_chapter' !== $chapter->post_type ) {
			wp_die( esc_html__( 'Chapter not found.', 'fanfiction-manager' ) );
		}

		if ( fanfic_is_chapter_blocked( $chapter_id ) ) {
			fanfic_unblock_chapter( $chapter_id, get_current_user_id() );
		} else {
			$normalized_reason = function_exists( 'fanfic_normalize_block_reason_code' ) ? fanfic_normalize_block_reason_code( $block_reason, '' ) : trim( $block_reason );
			if ( '' === $normalized_reason ) {
				wp_die( esc_html__( 'Invalid block reason.', 'fanfiction-manager' ) );
			}

			if ( function_exists( 'fanfic_block_reason_text_exceeds_limit' ) && fanfic_block_reason_text_exceeds_limit( $block_reason_text ) ) {
				wp_die( esc_html__( 'Additional block details must be 1000 characters or fewer.', 'fanfiction-manager' ) );
			}

			$normalized_reason_text = function_exists( 'fanfic_normalize_block_reason_text' ) ? fanfic_normalize_block_reason_text( $block_reason_text ) : sanitize_textarea_field( $block_reason_text );
			fanfic_block_chapter( $chapter_id, $normalized_reason, get_current_user_id(), $normalized_reason_text );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Toggle story block status from moderator/admin actions.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_story_block_toggle() {
		$story_id          = isset( $_REQUEST['story_id'] ) ? absint( wp_unslash( $_REQUEST['story_id'] ) ) : 0;
		$nonce             = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
		$block_reason      = isset( $_REQUEST['block_reason'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['block_reason'] ) ) : 'other';
		$block_reason_text = isset( $_REQUEST['block_reason_text'] ) ? sanitize_textarea_field( wp_unslash( $_REQUEST['block_reason_text'] ) ) : '';
		$redirect_url      = wp_get_referer();

		if ( ! $redirect_url ) {
			$redirect_url = home_url( '/' );
		}

		if ( ! $story_id || ! wp_verify_nonce( $nonce, 'fanfic_toggle_story_block_' . $story_id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fanfiction-manager' ) );
		}

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fanfiction' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'fanfiction-manager' ) );
		}

		$story = get_post( $story_id );
		if ( ! $story || 'fanfiction_story' !== $story->post_type ) {
			wp_die( esc_html__( 'Story not found.', 'fanfiction-manager' ) );
		}

		if ( fanfic_is_story_blocked( $story_id ) ) {
			fanfic_unblock_story( $story_id, get_current_user_id() );
		} else {
			$normalized_reason = function_exists( 'fanfic_normalize_block_reason_code' ) ? fanfic_normalize_block_reason_code( $block_reason, '' ) : trim( $block_reason );
			if ( '' === $normalized_reason ) {
				wp_die( esc_html__( 'Invalid block reason.', 'fanfiction-manager' ) );
			}

			if ( function_exists( 'fanfic_block_reason_text_exceeds_limit' ) && fanfic_block_reason_text_exceeds_limit( $block_reason_text ) ) {
				wp_die( esc_html__( 'Additional block details must be 1000 characters or fewer.', 'fanfiction-manager' ) );
			}

			$normalized_reason_text = function_exists( 'fanfic_normalize_block_reason_text' ) ? fanfic_normalize_block_reason_text( $block_reason_text ) : sanitize_textarea_field( $block_reason_text );
			fanfic_block_story( $story_id, $normalized_reason, get_current_user_id(), $normalized_reason_text );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Redirect story archives and taxonomy archives to the unified stories page.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function redirect_story_archives() {
		if ( is_admin() || wp_doing_ajax() ) {
			return;
		}

		// Only redirect archive/taxonomy contexts.
		if ( ! is_post_type_archive( 'fanfiction_story' ) && ! is_tax() ) {
			return;
		}

		// Avoid redirecting the stories page itself.
		if ( get_query_var( 'fanfic_page' ) ) {
			return;
		}

		if ( ! function_exists( 'fanfic_get_page_url' ) ) {
			return;
		}

		$stories_url = fanfic_get_page_url( 'stories' );
		if ( empty( $stories_url ) ) {
			return;
		}

		$args = array();

		if ( is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				switch ( $term->taxonomy ) {
					case 'fanfiction_genre':
						$args['genre'] = $term->slug;
						break;
					case 'fanfiction_status':
						$args['status'] = $term->slug;
						break;
					default:
						$param = str_replace( 'fanfiction_', '', $term->taxonomy );
						$args[ $param ] = $term->slug;
						break;
				}
			}
		}

		if ( ! empty( $_GET ) ) {
			$raw_params = wp_unslash( $_GET );
			$sanitized = array();
			foreach ( $raw_params as $key => $value ) {
				$key = sanitize_key( $key );
				if ( is_array( $value ) ) {
					$sanitized[ $key ] = array_map( 'sanitize_text_field', $value );
				} else {
					$sanitized[ $key ] = sanitize_text_field( $value );
				}
			}

			$args = array_merge( $args, $sanitized );
		}

		$target = add_query_arg( $args, $stories_url );
		$current_request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$current_url = '' !== $current_request_uri ? home_url( $current_request_uri ) : home_url( '/' );

		$current_path = untrailingslashit( (string) wp_parse_url( $current_url, PHP_URL_PATH ) );
		$target_path = untrailingslashit( (string) wp_parse_url( $target, PHP_URL_PATH ) );
		$current_query = (string) wp_parse_url( $current_url, PHP_URL_QUERY );
		$target_query = (string) wp_parse_url( $target, PHP_URL_QUERY );
		$current_query_args = array();
		$target_query_args = array();
		wp_parse_str( $current_query, $current_query_args );
		wp_parse_str( $target_query, $target_query_args );

		// Prevent self-redirect loops when archive URL and stories page URL resolve to the same endpoint.
		if ( $current_path === $target_path && $current_query_args == $target_query_args ) {
			return;
		}

		wp_safe_redirect( $target, 301 );
		exit;
	}

	/**
	 * Load plugin text domain for translations
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'fanfiction-manager',
			false,
			dirname( plugin_basename( FANFIC_PLUGIN_FILE ) ) . '/languages/'
		);
	}

	/**
	 * Plugin activation callback
	 */
	public static function activate() {
		global $wpdb;

		// Get the current blog ID for multisite support
		$blog_id = get_current_blog_id();

		// Check Pretty Permalinks requirement BEFORE doing anything else
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-permalinks-check.php';
		Fanfic_Permalinks_Check::check_on_activation();

		// Verify template files exist
		self::verify_template_files();

		// Load all required classes for activation
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-post-types.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-taxonomies.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-roles-caps.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-settings.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-templates.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-cache.php';
		require_once FANFIC_INCLUDES_DIR . 'admin/class-fanfic-cache-admin.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-database-setup.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-fandoms.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-warnings.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-languages.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-coauthors.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-story-list.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-series.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-collections.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-translations.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-feeds.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-search-index.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-moderation-log.php';
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-story-status-automation.php';

		// Clear theme cache so template appears immediately
		if ( class_exists( 'Fanfic_Templates' ) ) {
			Fanfic_Templates::clear_theme_cache();

			// Store initial theme type for future theme switch detection
			$theme_type = Fanfic_Templates::is_block_theme() ? 'block' : 'classic';
			update_option( 'fanfic_theme_type', $theme_type );
		}

		// Create core database tables (Phase 1).
		// Classification tables (fandoms, warnings, languages) are deferred to
		// wizard completion (step 5) so activation completes faster.
		$db_result = Fanfic_Database_Setup::init( false );
		if ( is_wp_error( $db_result ) ) {
			error_log( 'Fanfiction Manager: Database setup error - ' . $db_result->get_error_message() );
		}

		// Tell maybe_initialize_database() to keep skipping classification
		// tables until wizard completion prepares them.
		set_transient( 'fanfic_skip_classification', true, HOUR_IN_SECONDS * 12 );

		// Also create legacy tables for backward compatibility
		self::create_tables();

		// Register post types and taxonomies for rewrite rules
		Fanfic_Post_Types::register();
		Fanfic_Taxonomies::register();

		// Create user roles and capabilities
		Fanfic_Roles_Caps::create_roles();

		// Flush rewrite rules
		flush_rewrite_rules();

		// Set activation flag
		update_option( 'fanfic_activated', true );
		update_option( 'fanfic_version', FANFIC_VERSION );

		// Schedule cache cleanup cron
		Fanfic_Cache_Admin::schedule_cleanup();

		// Schedule rating/like anonymization cron (v2.0)
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-cron-cleanup.php';
		Fanfic_Cron_Cleanup::schedule_cron();
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-media-cleanup.php';
		Fanfic_Media_Cleanup::schedule_cron();
		Fanfic_Story_Status_Automation::schedule_cron();

		// Clean up legacy/duplicate cron hooks from older versions.
		wp_clear_scheduled_hook( 'fanfic_daily_user_role_check' );
		wp_clear_scheduled_hook( 'fanfic_daily_author_demotion_continue' );
		wp_clear_scheduled_hook( 'fanfic_cleanup_orphaned_media_continue' );
		wp_clear_scheduled_hook( 'fanfic_anonymize_old_data_continue' );
		wp_clear_scheduled_hook( 'fanfic_cleanup_old_notifications_continue' );
		wp_clear_scheduled_hook( 'fanfic_cleanup_transients_continue' );
		wp_clear_scheduled_hook( 'fanfic_auto_transition_story_statuses_continue' );

		// For multisite, store blog-specific activation
		if ( is_multisite() ) {
			update_option( 'fanfic_activated_blog_' . $blog_id, true );
		}
	}

	/**
	 * Plugin deactivation callback
	 */
	public static function deactivate() {
		// Flush rewrite rules
		flush_rewrite_rules();

		// Unschedule cron jobs
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-cron-cleanup.php';
		Fanfic_Cron_Cleanup::unschedule_cron();
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-media-cleanup.php';
		Fanfic_Media_Cleanup::unschedule_cron();
		require_once FANFIC_INCLUDES_DIR . 'class-fanfic-story-status-automation.php';
		Fanfic_Story_Status_Automation::unschedule_cron();
		// Unschedule old cron jobs from previous versions (pre-v2.0)
		wp_clear_scheduled_hook( 'fanfic_daily_sync_anonymous_likes' );
		wp_unschedule_hook( 'fanfic_build_chapter_text_index' );
		wp_clear_scheduled_hook( 'fanfic_daily_user_role_check' );
		wp_clear_scheduled_hook( 'fanfic_daily_author_demotion' );
		wp_clear_scheduled_hook( 'fanfic_daily_author_demotion_continue' );
		wp_clear_scheduled_hook( 'fanfic_cleanup_old_notifications' );
		wp_clear_scheduled_hook( 'fanfic_cleanup_old_notifications_continue' );
		wp_clear_scheduled_hook( 'fanfic_cleanup_transients' );
		wp_clear_scheduled_hook( 'fanfic_cleanup_transients_continue' );
		wp_clear_scheduled_hook( 'fanfic_anonymize_old_data_continue' );
		wp_clear_scheduled_hook( 'fanfic_cleanup_orphaned_media_continue' );
		wp_clear_scheduled_hook( 'fanfic_auto_transition_story_statuses_continue' );
		wp_unschedule_hook( 'fanfic_announce_to_followers' );
		wp_unschedule_hook( 'fanfic_send_email_batch' );
		wp_unschedule_hook( 'fanfic_process_email_queue' );
		wp_unschedule_hook( 'fanfic_retry_failed_emails' );

		// Check if user wants to delete all data
		$delete_data = get_option( 'fanfic_delete_on_deactivate', false );

		if ( $delete_data ) {
			self::delete_plugin_data();
		}

		// Remove activation flag
		delete_option( 'fanfic_activated' );
	}

	/**
	 * Verify that required template files exist
	 *
	 * Checks for critical template files during activation.
	 * Sets a transient for admin notice if files are missing.
	 *
	 * @since 1.0.0
	 */
	private static function verify_template_files() {
		$template_dir = FANFIC_PLUGIN_DIR . 'templates/';
		$missing_files = array();

		// Critical template files that must exist
		$required_templates = array(
			'fanfiction-page-template.php' => 'Main page template',
			'template-story-view.php'  => 'Single story template',
			'template-chapter-view.php' => 'Single chapter template',
		);

		// Check if template directory exists
		if ( ! file_exists( $template_dir ) || ! is_dir( $template_dir ) ) {
			set_transient( 'fanfic_template_dir_missing', true, 60 );
			return;
		}

		// Check each required template file
		foreach ( $required_templates as $file => $label ) {
			$file_path = $template_dir . $file;
			if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
				$missing_files[ $file ] = $label;
			}
		}

		// Set transient if any files are missing
		if ( ! empty( $missing_files ) ) {
			set_transient( 'fanfic_missing_templates', $missing_files, 60 );
		}
	}

	/**
	 * Show admin notices for activation warnings
	 *
	 * Displays warnings if template files are missing or template system failed to register.
	 *
	 * @since 1.0.0
	 */
	public static function show_activation_warnings() {
		// Only show to administrators
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Check for template directory missing
		if ( get_transient( 'fanfic_template_dir_missing' ) ) {
			delete_transient( 'fanfic_template_dir_missing' );
			?>
			<div class="notice error-message">
				<p>
					<strong>Fanfiction Manager:</strong> The template directory is missing or not readable.
					Please ensure the <code>templates/</code> directory exists in the plugin folder.
				</p>
			</div>
			<?php
		}

		// Check for missing template files
		$missing_templates = get_transient( 'fanfic_missing_templates' );
		if ( $missing_templates ) {
			delete_transient( 'fanfic_missing_templates' );
			?>
			<div class="notice notice-warning">
				<p><strong>Fanfiction Manager:</strong> Some template files are missing:</p>
				<ul style="list-style: disc; margin-left: 20px;">
					<?php foreach ( $missing_templates as $file => $label ) : ?>
						<li><code><?php echo esc_html( $file ); ?></code> - <?php echo esc_html( $label ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p>
					The plugin will attempt to use fallback templates, but functionality may be limited.
					Please ensure all template files are present in the <code>templates/</code> directory.
				</p>
			</div>
			<?php
		}

	}

	/**
	 * Create custom database tables
	 *
	 * Database tables now managed by Fanfic_Database_Setup class
	 * @see class-fanfic-database-setup.php
	 */
	private static function create_tables() {
		// Database table creation delegated to Fanfic_Database_Setup::init()
		// This method is kept for backwards compatibility but no longer creates tables
		// All table management is now centralized in class-fanfic-database-setup.php
	}

	/**
	 * Delete all plugin data (stories, chapters, custom tables)
	 */
	private static function delete_plugin_data() {
		global $wpdb;

		// Remove all terms from plugin taxonomies so next wizard/init starts clean.
		$plugin_taxonomies = array(
			'fanfiction_genre',
			'fanfiction_status',
		);

		foreach ( $plugin_taxonomies as $taxonomy ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			$term_ids = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'fields'     => 'ids',
				)
			);

			if ( is_wp_error( $term_ids ) || empty( $term_ids ) ) {
				continue;
			}

			foreach ( $term_ids as $term_id ) {
				wp_delete_term( absint( $term_id ), $taxonomy );
			}
		}

		// Delete all stories
		$stories = get_posts( array(
			'post_type'      => 'fanfiction_story',
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'fields'         => 'ids',
		) );

		foreach ( $stories as $story_id ) {
			wp_delete_post( $story_id, true );
		}

		// Delete all chapters
		$chapters = get_posts( array(
			'post_type'      => 'fanfiction_chapter',
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'fields'         => 'ids',
		) );

		foreach ( $chapters as $chapter_id ) {
			wp_delete_post( $chapter_id, true );
		}

		// Delete all series and collections
		$lists = get_posts( array(
			'post_type'      => array( 'fanfiction_series', 'fanfic_collection' ),
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'fields'         => 'ids',
		) );

		foreach ( $lists as $list_id ) {
			wp_delete_post( $list_id, true );
		}

		// Delete system pages
		$page_ids = get_option( 'fanfic_system_page_ids', array() );
		foreach ( $page_ids as $page_id ) {
			wp_delete_post( $page_id, true );
		}

		// Drop custom tables
		$table_prefix = $wpdb->prefix . 'fanfic_';
		$tables = array(
			'ratings',
			'follows',
			'notifications',
			'reports',
			'likes',
			'reading_progress',
			'read_lists',
			'subscriptions',
			'daily_views',
			'interactions',
			'chapter_search_index',
			'chapter_text',
			'story_search_index',
			'story_filter_map',
			'coauthors',
			'series_stories',
			'collection_stories',
			'fandoms',
			'story_fandoms',
			'warnings',
			'story_warnings',
			'languages',
			'story_languages',
			'story_translations',
			'custom_taxonomies',
			'custom_terms',
			'story_custom_terms',
		);

		foreach ( $tables as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$table_prefix}{$table}" );
		}

		// Delete plugin options
		delete_option( 'fanfic_version' );
		delete_option( 'fanfic_settings' );
		delete_option( Fanfic_Appearance::OPTION_NAME );
		delete_option( Fanfic_Home::OPTION_NAME );
		delete_option( Fanfic_Display::OPTION_NAME );
		delete_option( 'fanfic_delete_on_deactivate' );
		delete_option( 'fanfic_system_page_ids' );
		delete_option( 'fanfic_wizard_completed' );
		delete_option( 'fanfic_show_wizard' );
		delete_option( 'fanfic_default_status_term_ids' );

		// Remove user roles
		Fanfic_Roles_Caps::remove_roles();
	}
}
