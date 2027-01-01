<?php
/**
 * Core Plugin Class
 *
 * Handles plugin initialization, activation, and deactivation.
 *
 * @package Fictopolis
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Fictop_Core class
 */
class Fictop_Core {

	/**
	 * Single instance of the class
	 *
	 * @var Fictop_Core
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @return Fictop_Core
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
		self::load_textdomain();
		$this->init_hooks();
	}

	/**
	 * Whether the current request is the setup wizard admin page.
	 *
	 * @return bool
	 */
	private function is_wizard_admin_page() {
		if ( ! is_admin() || ! isset( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen is open.
			return false;
		}

		$page = sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen is open.
		return 'fictop-setup-wizard' === $page;
	}

	/**
	 * Load plugin dependencies
	 */
	private function load_dependencies() {
		// Phase 1: Database Setup (must be available for activation hook)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-database-setup.php';

		// Load cache class first (used by many other classes)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-cache.php';

		// Load cache hooks class (handles automatic cache invalidation)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-cache-hooks.php';

		// Load security classes (Phase 4: Security Hardening)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-rate-limit.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-security.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-cache-manager.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-ajax-security.php';

		// Load AJAX handlers (Phase 5: Unified AJAX endpoints)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-ajax-handlers.php';

		// Load URL Manager (centralized URL management - replaces Rewrite, Dynamic_Pages, URL_Builder)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-url-manager.php';

		require_once FICTOP_INCLUDES_DIR . 'class-fictop-post-types.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-taxonomies.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-roles-caps.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-validation.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-auto-draft-warning.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-slug-tracker.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-redirects.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-templates.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-menu.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-shortcodes.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-author-dashboard.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-comments.php';

		// Unified interactions system
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-interactions.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-cron-cleanup.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-privacy.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-usage-statistics.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-media-cleanup.php';

		require_once FICTOP_INCLUDES_DIR . 'class-fictop-follows.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-coauthors.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-story-list.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-series.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-collections.php';

		// Load input validation class (used by email/notification systems)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-input-validation.php';

		require_once FICTOP_INCLUDES_DIR . 'class-fictop-notifications.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-notification-preferences.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-email-templates.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-email-sender.php';

		// Load new email subscription and queue systems
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-email-subscriptions.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-email-queue.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-story-status-automation.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-featured-stories.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-settings-transfer.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-transfer-pause.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-transfer-clock.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-zip-writer.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-export.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-import.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-author-transfer.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-transfer-files.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-widgets.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-seo.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-fandoms.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-warnings.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-languages.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-translations.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-custom-taxonomies.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-licence.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-search-index.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-chapter-text-index.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-feeds.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-moderation-log.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-moderation-messages.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-blacklist.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-block-review.php';
		require_once FICTOP_INCLUDES_DIR . 'functions.php';
		require_once FICTOP_INCLUDES_DIR . 'fictop-story-card.php';

		// Load Settings class (needed by cron jobs in all contexts)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-settings.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-appearance.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-member-stats.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-home.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-share.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-display.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-system-pages.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-account-pages.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-individual-mode.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-layouts.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-own-layouts.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-pieces.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-columns.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-auto-cover.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-cover-maker.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-reading-position.php';

		// Load Homepage State helper (used by Settings and other classes)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-homepage-state.php';

		// Load URL Schema (shared by admin and frontend)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-url-schema.php';

		// Load admin classes
		if ( is_admin() ) {
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-wizard.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-stories-table.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-url-config.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-taxonomies-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-moderation.php';
			// Load WP_List_Table implementation for moderation queue
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-moderation-table.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-moderation-ajax.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-blocks-table.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-messages-table.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-held-comments-table.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-moderation-stamps.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-members-table.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-users-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-export-import-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-classification-list.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-fandoms-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-warnings-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-languages-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-custom-taxonomies-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-docs-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-options-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-start-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-health.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-log-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-emails-admin.php';
			require_once FICTOP_INCLUDES_DIR . 'class-fictop-admin.php';
		}
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		$is_wizard_admin_page = $this->is_wizard_admin_page();

		// Ensure database schema exists even if activation hook was skipped.
		$this->maybe_initialize_database();

		// Initialize post types
		add_action( 'init', array( 'Fictop_Post_Types', 'register' ) );

		// Initialize taxonomies
		add_action( 'init', array( 'Fictop_Taxonomies', 'register' ) );
		add_filter( 'map_meta_cap', array( 'Fictop_Taxonomies', 'protect_required_statuses' ), 10, 4 );
		add_filter( 'wp_revisions_to_keep', 'fictop_filter_revisions_to_keep', 10, 2 );

		// Initialize roles and capabilities filter
		Fictop_Roles_Caps::init();

		// Update role names with translations after init hook
		add_action( 'init', array( 'Fictop_Roles_Caps', 'update_role_names' ), 1 );

		// Initialize template system
		Fictop_Templates::init();
		Fictop_Menu::init();
		Fictop_System_Pages::init();
		Fictop_Account_Pages::init();
		Fictop_Flash_Messages::init();
		Fictop_Individual_Mode::init();
		Fictop_Cover_Maker::init();
		Fictop_Reading_Position::init();

		// Initialize shortcodes
		Fictop_Shortcodes::init();
		Fictop_Own_Layouts::init();
		Fictop_Columns::init();
		Fictop_Customizer::init();

		// Initialize admin interface (only in admin)
		if ( is_admin() ) {
			Fictop_Wizard::get_instance(); // Initialize wizard singleton
			Fictop_Settings::init();
			Fictop_Health::init();
			Fictop_Log_Admin::init();
			Fictop_Emails_Admin::init();
			Fictop_URL_Config::init();
			Fictop_Taxonomies_Admin::init();
			Fictop_Classification_List::init();
			Fictop_Fandoms_Admin::init();
			Fictop_Warnings_Admin::init();
			Fictop_Languages_Admin::init();
			Fictop_Custom_Taxonomies_Admin::init();

			Fictop_Moderation_Stamps::init();
			Fictop_Users_Admin::init();
			Fictop_Export_Import_Admin::init();
			Fictop_Admin::init();
		}

		// The wizard page only needs database/bootstrap + admin modules.
		// Skip frontend and runtime subsystems there to avoid unnecessary memory usage.
		if ( $is_wizard_admin_page ) {
			add_action( 'admin_init', array( $this, 'block_banned_users_from_admin' ) );
			return;
		}

		// Initialize validation
		Fictop_Validation::init();

		// Initialize auto-draft warning system
		Fictop_Auto_Draft_Warning::init();
		Fictop_Block_Review::init();

		// Initialize URL Manager (handles rewrite rules, dynamic pages, URL building)
		Fictop_URL_Manager::get_instance();

		// Initialize slug tracker
		Fictop_Slug_Tracker::init();

		// Initialize redirects
		Fictop_Redirects::init();

		// Initialize author dashboard
		Fictop_Author_Dashboard::init();

		// Initialize comments system
		Fictop_Comments::init();

		// Initialize unified interactions system.
		Fictop_Interactions::init();
		Fictop_Cron_Cleanup::init();
		Fictop_Media_Cleanup::init();
		Fictop_Privacy::init();
		Fictop_Usage_Statistics::init();

		// Initialize co-author system
		Fictop_Coauthors::init();

		// Initialize series system
		Fictop_Series::init();

		// Initialize collections system
		Fictop_Collections::init();

		// Initialize notifications system
		Fictop_Notifications::init();

		// Initialize email templates

		// Initialize email sender
		Fictop_Email_Sender::init();

		// Initialize new email subscription and queue systems
		Fictop_Email_Subscriptions::init();
		Fictop_Email_Queue::init();

		// Not an admin hook, because the login page is outside the admin area
		add_action( 'wp_login', array( __CLASS__, 'track_last_login' ), 10, 2 );

		Fictop_Story_Status_Automation::init();
		Fictop_Featured_Stories::init();
		Fictop_Home::init();

		// Initialize cache hooks (automatic cache invalidation)
		Fictop_Cache_Hooks::init();

		// Initialize cache manager (Phase 4: Enhanced caching with incremental updates)
		Fictop_Cache_Manager::init();

		// Initialize security (Phase 4: Security Hardening)
		Fictop_Rate_Limit::init();
		Fictop_Security::init();

		// Initialize AJAX handlers (Phase 5: Unified AJAX endpoints)
		Fictop_AJAX_Handlers::init();

		// Initialize SEO
		Fictop_SEO::init();
		Fictop_Fandoms::init();
		Fictop_Warnings::init();
		Fictop_Languages::init();
		Fictop_Translations::init();
		Fictop_Custom_Taxonomies::init();
		Fictop_Search_Index::init();
		Fictop_Chapter_Text_Index::init();
		Fictop_Feeds::init();
		Fictop_Moderation_Log::init();
		Fictop_Author_Transfer::init();
		Fictop_Transfer_Files::init();

		// Register widgets
		add_action( 'widgets_init', array( 'Fictop_Widgets', 'register_widgets' ) );

		// Block admin access for banned users
		add_action( 'admin_init', array( $this, 'block_banned_users_from_admin' ) );

		// Hide blocked stories in public views
		add_action( 'pre_get_posts', array( $this, 'hide_banned_users_content' ) );
		add_filter( 'the_posts', array( $this, 'filter_inaccessible_fictopolis_posts' ), 10, 2 );
		add_filter( 'oembed_request_post_id', array( $this, 'hide_restricted_oembed' ) );
		// Block/unblock stories when users are banned/unbanned
		add_action( 'fictop_user_banned', array( $this, 'handle_user_banned' ), 10, 2 );
		add_action( 'fictop_user_unbanned', array( $this, 'handle_user_unbanned' ), 10, 2 );

		// Modify archive query for multi-taxonomy filtering via URL parameters
		add_action( 'pre_get_posts', array( $this, 'modify_archive_query' ) );

		// Allow authors to view their own draft stories
		add_action( 'pre_get_posts', array( $this, 'allow_author_draft_access' ) );

		// Handle fictopolis_story query var for draft post access
		add_action( 'parse_query', array( $this, 'handle_fictopolis_query_var' ) );

		// Filter posts_where to allow draft access for authors
		add_filter( 'posts_where', array( $this, 'filter_posts_where_for_drafts' ), 10, 2 );

		// Handle chapter_number and chapter_type query vars
		add_action( 'template_redirect', array( $this, 'handle_chapter_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'handle_blocked_story_access' ), 12 );
		add_action( 'template_redirect', array( $this, 'redirect_story_archives' ), 5 );
		add_action( 'admin_post_fictop_toggle_story_block', array( $this, 'handle_story_block_toggle' ) );
		add_action( 'admin_post_fictop_toggle_chapter_block', array( $this, 'handle_chapter_block_toggle' ) );
		add_action( 'admin_post_fictop_set_frontend_preview_mode', array( $this, 'handle_frontend_preview_mode_switch' ) );
		add_action( 'admin_post_fictop_admin_bar_toggle_featured', array( $this, 'handle_admin_bar_toggle_featured' ) );
		add_action( 'admin_post_fictop_admin_bar_toggle_story_block', array( $this, 'handle_admin_bar_toggle_story_block' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_frontend_preview_admin_bar_menu' ), 85 );
		add_action( 'wp_footer', array( $this, 'render_frontend_admin_bar_story_author_modal' ) );

		// Display suspension notice to banned users on frontend
		add_action( 'wp_footer', array( $this, 'display_suspension_notice' ) );

		// Enqueue frontend styles and scripts
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_filter( 'pre_do_shortcode_tag', array( $this, 'enqueue_shortcode_assets' ), 10, 2 );
	}

	/**
	 * Ensure database tables exist during normal initialization.
	 *
	 * Handles environments where activation hooks did not fully run.
	 *
	 * @return void
	 */
	private function maybe_initialize_database() {
		if ( ! class_exists( 'Fictop_Database_Setup' ) ) {
			return;
		}

		// Classification tables (fandoms, warnings, languages) are created
		// lazily by wizard completion (step 5). Keep skipping them while:
		//   a) the activation transient is still alive, OR
		//   b) we are actually serving the wizard page itself.
		// Once either condition clears the fallback at the bottom will
		// create the tables so nothing is left missing permanently.
		$classification_missing = ! Fictop_Database_Setup::classification_tables_exist();
		$on_wizard_page         = is_admin()
			&& isset( $_GET['page'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen is open.
			&& 'fictop-setup-wizard' === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen is open.
		$skip_classification    = $classification_missing
			&& ( $on_wizard_page || get_transient( 'fictop_skip_classification' ) );

		$stored_version = Fictop_Database_Setup::get_db_version();
		$needs_setup    = version_compare( $stored_version, Fictop_Database_Setup::DB_VERSION, '<' );

		if ( $needs_setup ) {
			$result = Fictop_Database_Setup::init( ! $skip_classification );
			if ( is_wp_error( $result ) ) {
				fictop_debug_notice( 'Fictopolis: Runtime database setup error - ' . $result->get_error_message() );
				return;
			}
		}

		// Fallback: if classification tables are still missing and we are
		// no longer in a "skip" context (transient expired or user left the
		// wizard), create them now so the site is fully functional.
		if ( ! $skip_classification && ! Fictop_Database_Setup::classification_tables_exist() ) {
			Fictop_Database_Setup::create_classification_tables();
		}

		// Seed classification datasets after creating or upgrading the tables, and
		// check them again in the admin. Public visits do not need these queries.
		$check_defaults = $needs_setup || $classification_missing || Fictop_Database_Setup::should_check_defaults();
		if ( $check_defaults && Fictop_Database_Setup::classification_tables_exist() ) {
			if ( class_exists( 'Fictop_Fandoms' ) ) {
				Fictop_Fandoms::maybe_seed_fandoms();
			}
			if ( class_exists( 'Fictop_Warnings' ) ) {
				Fictop_Warnings::maybe_seed_warnings();
			}
			if ( class_exists( 'Fictop_Languages' ) ) {
				Fictop_Languages::maybe_seed_languages();
			}
		}

		if ( $check_defaults && taxonomy_exists( 'fictopolis_genre' ) && taxonomy_exists( 'fictopolis_status' ) && class_exists( 'Fictop_Taxonomies' ) ) {
			Fictop_Taxonomies::ensure_default_terms();
		}
	}

	/**
	 * Block banned users from accessing the admin dashboard
	 *
	 * Redirects banned users to the frontend with a notice. This also stops their AJAX
	 * requests, except the ones that show their notices and their messages with moderators.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function block_banned_users_from_admin() {
		if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && in_array( $_REQUEST['action'], Fictop_Security::SUSPENDED_USER_ACTIONS, true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Each action checks its nonce.
			return;
		}

		$current_user = wp_get_current_user();

		// They can still export their stories, and that request checks what they may do.
		if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && Fictop_Transfer_Files::UPLOAD_ACTION === $_REQUEST['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- That request checks its nonce.
			return;
		}

		// Check if user has the banned role
		if ( in_array( 'fictopolis_banned_user', $current_user->roles, true ) ) {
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
		if ( $query->is_singular() || $query->get( 'fictopolis_story' ) || $query->get( 'fictopolis_chapter' ) ) {
			return;
		}

		// Only apply to fanfiction post types
		$post_type = $query->get( 'post_type' );
		if ( ! in_array( $post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
			return;
		}

		// Don't apply filter for admins and moderators
		if ( current_user_can( 'moderate_fictopolis' ) ) {
			return;
		}

		$meta_query = (array) $query->get( 'meta_query', array() );
		if ( 'fictopolis_story' === $post_type ) {
			$meta_query[] = fictop_get_unblocked_story_meta_clause();
		} elseif ( 'fictopolis_chapter' === $post_type ) {
			$meta_query[] = array(
				'key'     => '_fictop_chapter_blocked',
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

		if ( 'fictopolis_story' === $post_type && ! fictop_is_story_publicly_visible( $post_id ) ) {
			return 0;
		}

		if ( 'fictopolis_chapter' === $post_type && ! fictop_is_chapter_publicly_visible( $post_id ) ) {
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
	public function filter_inaccessible_fictopolis_posts( $posts, $query ) {
		if ( is_admin() || ! $query->is_main_query() || empty( $posts ) ) {
			return $posts;
		}

		if ( function_exists( 'fictop_current_user_can_use_moderation_controls' ) && fictop_current_user_can_use_moderation_controls() ) {
			return $posts;
		}

		$filtered_posts = array();
		foreach ( $posts as $post ) {
			if ( ! in_array( $post->post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
				$filtered_posts[] = $post;
				continue;
			}

			if ( fictop_current_user_can_view_post( $post->ID ) ) {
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

		$stories = get_posts(
			array(
				'post_type'      => 'fictopolis_story',
				'post_status'    => 'any',
				'author'         => $user_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		$timestamp = time();

		foreach ( $stories as $story_id ) {
			if ( fictop_is_story_blocked( $story_id ) ) {
				continue;
			}

			fictop_apply_post_block(
				$story_id,
				array(
					'actor_id'      => $moderator_id,
					'block_type'    => 'ban',
					'block_reason'  => 'User banned',
					'change_status' => false,
					'save_status'   => false,
				)
			);

			update_post_meta( $story_id, '_fictop_blocked_timestamp', $timestamp );
		}

		if ( class_exists( 'Fictop_Notifications' ) ) {
			Fictop_Notifications::create_notification(
				$user_id,
				Fictop_Notifications::TYPE_USER_BANNED,
				__( 'Your account has been suspended. You can still read stories, but making stories and chapters visible and using interactions are disabled.', 'fictopolis' ),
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
		update_user_meta( $user->ID, 'fictop_last_login', time() );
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

		$stories = get_posts(
			array(
				'post_type'      => 'fictopolis_story',
				'post_status'    => 'any',
				'author'         => $user_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- It only looks at the stories of one author, when a moderator suspends or restores them.
					array(
						'key'   => '_fictop_block_type',
						'value' => 'ban',
					),
				),
			)
		);

		foreach ( $stories as $story_id ) {
			fictop_remove_post_block(
				$story_id,
				array(
					'actor_id'       => $moderator_id,
					'restore_status' => false,
				)
			);
		}

		if ( class_exists( 'Fictop_Notifications' ) ) {
			Fictop_Notifications::create_notification(
				$user_id,
				Fictop_Notifications::TYPE_USER_UNBANNED,
				__( 'Your account suspension has been lifted. You can now make stories and chapters visible and interact again.', 'fictopolis' ),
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
		// Only modify main query on frontend for fictopolis_story archives
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! is_post_type_archive( 'fictopolis_story' ) &&
			! is_tax( array( 'fictopolis_genre', 'fictopolis_status', 'fictopolis_rating', 'fictopolis_character', 'fictopolis_relationship' ) ) ) {
			return;
		}

		$params   = function_exists( 'fictop_get_stories_params' ) ? fictop_get_stories_params() : array();
		$paged    = (int) $query->get( 'paged' );
		$paged    = $paged > 0 ? $paged : max( 1, (int) get_query_var( 'paged' ) );
		$per_page = (int) $query->get( 'posts_per_page' );
		if ( $per_page <= 0 ) {
			$per_page = (int) get_option( 'posts_per_page', 10 );
		}

		if ( function_exists( 'fictop_build_stories_query_args' ) ) {
			$query_result = fictop_build_stories_query_args( $params, $paged, $per_page );
			$args         = is_array( $query_result ) && isset( $query_result['args'] ) ? $query_result['args'] : $query_result;

			// Preserve existing tax query (taxonomy archives) and merge with URL filters
			$existing_tax_query = (array) $query->get( 'tax_query', array() );
			if ( ! empty( $args['tax_query'] ) ) {
				$merged_tax_query             = array_merge( $existing_tax_query, $args['tax_query'] );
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
		$is_story   = ! empty( $query->get( 'fictopolis_story' ) ) ||
					( $query->is_singular() && $query->get( 'post_type' ) === 'fictopolis_story' );
		$is_chapter = ! empty( $query->get( 'fictopolis_chapter' ) ) ||
						( $query->is_singular() && $query->get( 'post_type' ) === 'fictopolis_chapter' );

		// Only apply to fanfiction post types
		if ( ! $is_story && ! $is_chapter ) {
			return;
		}

		// If user is not logged in, don't modify the query
		if ( ! fictop_effective_is_user_logged_in() ) {
			return;
		}

		// Check if user has permission to view drafts
		// This includes authors (who can view their own drafts) and moderators/admins
		$can_view_drafts = fictop_current_user_has_preview_cap( 'edit_fictopolis_stories' ) ||
							fictop_current_user_has_preview_cap( 'edit_others_fictopolis_stories' ) ||
							$this->current_user_can_view_requested_fictopolis_draft( $query );

		if ( $can_view_drafts ) {
			// Include draft and publish statuses in the query
			// WordPress will still check read_post capability before displaying
			$query->set( 'post_status', array( 'publish', 'draft', 'private', 'future' ) );
		}
	}

	/**
	 * Handle fictopolis_story and fictopolis_chapter query vars
	 *
	 * WordPress uses these custom query vars to look up posts by slug.
	 * This ensures draft posts are queryable by authorized users.
	 *
	 * @since 1.0.0
	 * @param WP_Query $query The WordPress query object.
	 * @return void
	 */
	public function handle_fictopolis_query_var( $query ) {
		// Only modify main query on frontend
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		// Check if we're querying by fictopolis_story or fictopolis_chapter slug
		$story_slug   = $query->get( 'fictopolis_story' );
		$chapter_slug = $query->get( 'fictopolis_chapter' );

		if ( empty( $story_slug ) && empty( $chapter_slug ) ) {
			return;
		}

		// If user is logged in and can edit stories, allow draft access
		if ( fictop_effective_is_user_logged_in() ) {
			$can_view_drafts = fictop_current_user_has_preview_cap( 'edit_fictopolis_stories' ) ||
								fictop_current_user_has_preview_cap( 'edit_others_fictopolis_stories' ) ||
								$this->current_user_can_view_requested_fictopolis_draft( $query );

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
		$story_slug   = $query->get( 'fictopolis_story' );
		$chapter_slug = $query->get( 'fictopolis_chapter' );

		if ( empty( $story_slug ) && empty( $chapter_slug ) ) {
			return $where;
		}

		// Only apply for logged in users with edit capability
		if ( ! fictop_effective_is_user_logged_in() ) {
			return $where;
		}

		$can_view_drafts = fictop_current_user_has_preview_cap( 'edit_fictopolis_stories' ) ||
							fictop_current_user_has_preview_cap( 'edit_others_fictopolis_stories' ) ||
							$this->current_user_can_view_requested_fictopolis_draft( $query );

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
	private function current_user_can_view_requested_fictopolis_draft( $query ) {
		if ( ! fictop_effective_is_user_logged_in() ) {
			return false;
		}

		if ( fictop_is_frontend_preview_mode( 'author' ) ) {
			return true;
		}

		$current_user_id = fictop_get_effective_current_user_id();
		$story_slug      = (string) $query->get( 'fictopolis_story' );
		$chapter_slug    = (string) $query->get( 'fictopolis_chapter' );
		$chapter_number  = $query->get( 'fictop_url_chapter_number' );
		$chapter_type    = $query->get( 'fictop_url_chapter_type' );

		if ( '' !== $story_slug ) {
			$story_ids = get_posts(
				array(
					'post_type'      => 'fictopolis_story',
					'name'           => $story_slug,
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'author'         => $current_user_id,
					'fields'         => 'ids',
				)
			);

			if ( ! empty( $story_ids ) ) {
				return true;
			}
		}

		if ( '' !== $chapter_slug ) {
			if ( ! empty( $chapter_number ) || ! empty( $chapter_type ) ) {
				$story_ids = get_posts(
					array(
						'post_type'      => 'fictopolis_story',
						'name'           => $chapter_slug,
						'post_status'    => 'any',
						'posts_per_page' => 1,
						'author'         => $current_user_id,
						'fields'         => 'ids',
					)
				);

				if ( ! empty( $story_ids ) ) {
					return true;
				}
			}

			$chapter_ids = get_posts(
				array(
					'post_type'      => 'fictopolis_chapter',
					'name'           => $chapter_slug,
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'author'         => $current_user_id,
					'fields'         => 'ids',
				)
			);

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
		if ( is_admin() || ! is_admin_bar_showing() || ! fictop_current_user_can_switch_frontend_preview() ) {
			return;
		}

		$preview_context = function_exists( 'fictop_get_frontend_preview_context' ) ? fictop_get_frontend_preview_context() : '';
		$modes           = fictop_get_frontend_preview_modes( $preview_context );
		$active_mode     = fictop_get_frontend_preview_mode();
		$current_url     = fictop_get_current_url();

		$wp_admin_bar->add_node(
			array(
				'id'    => 'fictop-frontend-preview',
				'title' => '<span class="ab-icon dashicons-before dashicons-book" aria-hidden="true"></span><span class="ab-label">Fictopolis</span>',
				'href'  => false,
				'meta'  => array(
					'class' => 'fictop-frontend-preview-root',
					'title' => esc_attr__( 'Switch fanfiction frontend preview mode', 'fictopolis' ),
				),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => 'fictop-frontend-preview',
				'id'     => 'fictop-frontend-preview-see-as',
				'title'  => esc_html__( 'See as', 'fictopolis' ),
				'href'   => false,
			)
		);

		foreach ( $modes as $mode => $config ) {
			$is_active = $mode === $active_mode;
			$title     = $config['label'];
			if ( $is_active ) {
				$title .= ' ' . esc_html__( '(Current)', 'fictopolis' );
			}

			$wp_admin_bar->add_node(
				array(
					'parent' => 'fictop-frontend-preview-see-as',
					'id'     => 'fictop-frontend-preview-' . $mode,
					'title'  => esc_html( $title ),
					'href'   => $is_active ? false : wp_nonce_url(
						add_query_arg(
							array(
								'action'   => 'fictop_set_frontend_preview_mode',
								'mode'     => $mode,
								'redirect' => rawurlencode( $current_url ),
							),
							admin_url( 'admin-post.php' )
						),
						'fictop_set_frontend_preview_mode_' . $mode
					),
					'meta'   => array(
						'class'        => $is_active ? 'fictop-frontend-preview-current' : '',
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
		$post        = get_queried_object();
		$fictop_page = (string) get_query_var( 'fictop_page' );
		if ( in_array( $fictop_page, array( 'user', 'members', 'member_profile' ), true ) ) {
			$member_name = (string) get_query_var( 'fictop_url_member_name' );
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

		if ( 'fictopolis_story' !== $post->post_type && 'fictopolis_chapter' !== $post->post_type ) {
			return;
		}

		if ( 'fictopolis_story' === $post->post_type ) {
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
		$is_blocked = fictop_is_story_blocked( $story_id );

		if ( fictop_current_user_can_edit( 'story', $story_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fictop-frontend-preview',
					'id'     => 'fictop-story-action-edit',
					'title'  => esc_html__( 'Edit Story', 'fictopolis' ),
					'href'   => esc_url( fictop_get_edit_story_url( $story_id ) ),
				)
			);
		}

		if ( current_user_can( 'delete_fictopolis_story', $story_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent'   => 'fictop-frontend-preview',
					'id'       => 'fictop-story-action-delete',
					'title'    => esc_html__( 'Delete Story', 'fictopolis' ),
					'position' => 22,
					'href'     => '#',
					'meta'     => array(
						'class'   => 'fictop-admin-bar-delete-story-trigger',
						'onclick' => sprintf(
							'window.FictopStoryDelete && window.FictopStoryDelete.openConfirm({trigger:this, buttonElement:this, storyId:%d, storyTitle:%s, nonce:%s, redirectUrl:%s}); return false;',
							$story_id,
							wp_json_encode( get_the_title( $story_id ) ),
							wp_json_encode( wp_create_nonce( 'fictop_delete_story' ) ),
							wp_json_encode( fictop_get_dashboard_url() )
						),
					),
				)
			);
		}

		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$feature_label = class_exists( 'Fictop_Featured_Stories' ) && Fictop_Featured_Stories::is_featured( $story_id )
			? __( 'Unfeature Story', 'fictopolis' )
			: __( 'Feature Story', 'fictopolis' );

			$wp_admin_bar->add_node(
				array(
					'parent'   => 'fictop-frontend-preview',
					'id'       => 'fictop-story-action-feature',
					'title'    => esc_html( $feature_label ),
					'position' => 20,
					'href'     => wp_nonce_url(
						add_query_arg(
							array(
								'action'   => 'fictop_admin_bar_toggle_featured',
								'story_id' => $story_id,
								'redirect' => rawurlencode( $current_url ),
							),
							admin_url( 'admin-post.php' )
						),
						'fictop_admin_bar_toggle_featured_' . $story_id
					),
				)
			);

		$block_title = $is_blocked ? __( 'Unblock Story', 'fictopolis' ) : __( 'Block Story', 'fictopolis' );
		$block_href  = $is_blocked
			? wp_nonce_url(
				add_query_arg(
					array(
						'action'   => 'fictop_admin_bar_toggle_story_block',
						'story_id' => $story_id,
						'redirect' => rawurlencode( $current_url ),
					),
					admin_url( 'admin-post.php' )
				),
				'fictop_admin_bar_toggle_story_block_' . $story_id
			)
			: '#';
		$block_class = $is_blocked ? '' : 'fictop-admin-bar-block-story-trigger fictop-open-block-modal';

		$wp_admin_bar->add_node(
			array(
				'parent'   => 'fictop-frontend-preview',
				'id'       => 'fictop-story-action-block-toggle',
				'title'    => esc_html( $block_title ),
				'position' => 21,
				'href'     => $block_href,
				'meta'     => $block_class ? array( 'class' => $block_class ) : array(),
			)
		);

		if ( current_user_can( 'manage_fictopolis_settings' ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent'   => 'fictop-frontend-preview',
					'id'       => 'fictop-story-action-change-author',
					'title'    => esc_html__( 'Change Author', 'fictopolis' ),
					'position' => 23,
					'href'     => '#',
					'meta'     => array(
						'class' => 'fictop-admin-bar-change-author-trigger',
					),
				)
			);
		}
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
		$is_blocked = function_exists( 'fictop_is_chapter_blocked' ) ? fictop_is_chapter_blocked( $chapter_id ) : false;

		if ( fictop_current_user_can_edit( 'chapter', $chapter_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fictop-frontend-preview',
					'id'     => 'fictop-chapter-action-edit',
					'title'  => esc_html__( 'Edit Chapter', 'fictopolis' ),
					'href'   => esc_url( fictop_get_edit_chapter_url( $chapter_id, $story_id ) ),
				)
			);
		}

		if ( $story_id && fictop_current_user_can_edit( 'story', $story_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fictop-frontend-preview',
					'id'     => 'fictop-chapter-action-edit-story',
					'title'  => esc_html__( 'Edit Story', 'fictopolis' ),
					'href'   => esc_url( fictop_get_edit_story_url( $story_id ) ),
				)
			);
		}

		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$chapter_author_id = (int) $chapter->post_author;
		if ( $chapter_author_id > 0 && get_current_user_id() !== $chapter_author_id ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fictop-frontend-preview',
					'id'     => 'fictop-chapter-action-message-author',
					'title'  => esc_html__( 'Message Author', 'fictopolis' ),
					'href'   => '#',
					'meta'   => array(
						'class' => 'fictop-admin-bar-message-author-trigger',
					),
				)
			);
		}

		if ( $story_id ) {
			$feature_label = class_exists( 'Fictop_Featured_Stories' ) && Fictop_Featured_Stories::is_featured( $story_id )
				? __( 'Unfeature Story', 'fictopolis' )
				: __( 'Feature Story', 'fictopolis' );

			$wp_admin_bar->add_node(
				array(
					'parent'   => 'fictop-frontend-preview',
					'id'       => 'fictop-chapter-action-feature-story',
					'title'    => esc_html( $feature_label ),
					'position' => 20,
					'href'     => wp_nonce_url(
						add_query_arg(
							array(
								'action'   => 'fictop_admin_bar_toggle_featured',
								'story_id' => $story_id,
								'redirect' => rawurlencode( $current_url ),
							),
							admin_url( 'admin-post.php' )
						),
						'fictop_admin_bar_toggle_featured_' . $story_id
					),
				)
			);
		}

			$block_title = $is_blocked ? __( 'Unblock Chapter', 'fictopolis' ) : __( 'Block Chapter', 'fictopolis' );
			$block_href  = $is_blocked
				? add_query_arg(
					array(
						'action'     => 'fictop_toggle_chapter_block',
						'chapter_id' => $chapter_id,
						'_wpnonce'   => wp_create_nonce( 'fictop_toggle_chapter_block_' . $chapter_id ),
					),
					admin_url( 'admin-post.php' )
				)
				: '#';
			$block_class = $is_blocked ? '' : 'fictop-admin-bar-block-chapter-trigger fictop-open-block-modal';

			$wp_admin_bar->add_node(
				array(
					'parent'   => 'fictop-frontend-preview',
					'id'       => 'fictop-chapter-action-block-toggle',
					'title'    => esc_html( $block_title ),
					'position' => 21,
					'href'     => $block_href,
					'meta'     => $block_class ? array( 'class' => $block_class ) : array(),
				)
			);

		if ( current_user_can( 'manage_fictopolis_settings' ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent'   => 'fictop-frontend-preview',
					'id'       => 'fictop-chapter-action-change-author',
					'title'    => esc_html__( 'Change Story Author', 'fictopolis' ),
					'position' => 22,
					'href'     => '#',
					'meta'     => array(
						'class' => 'fictop-admin-bar-change-author-trigger',
					),
				)
			);
		}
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

		if ( fictop_current_user_can_edit( 'profile', $target_user_id ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fictop-frontend-preview',
					'id'     => 'fictop-profile-action-edit-profile',
					'title'  => esc_html__( 'Edit Profile', 'fictopolis' ),
					'href'   => esc_url( fictop_get_edit_profile_url( $target_user_id ) ),
				)
			);
		}

		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$wp_admin_bar->add_node(
			array(
				'parent' => 'fictop-frontend-preview',
				'id'     => 'fictop-profile-action-message-user',
				'title'  => esc_html__( 'Message User', 'fictopolis' ),
				'href'   => '#',
				'meta'   => array(
					'class' => 'fictop-admin-bar-message-user-trigger',
				),
			)
		);

		if ( Fictop_Roles_Caps::can_current_user_change_target_status( $user ) ) {
			$is_banned = in_array( 'fictopolis_banned_user', (array) $user->roles, true );
			$wp_admin_bar->add_node(
				array(
					'parent' => 'fictop-frontend-preview',
					'id'     => 'fictop-profile-action-block-user',
					'title'  => esc_html( $is_banned ? __( 'Unblock User', 'fictopolis' ) : __( 'Block User', 'fictopolis' ) ),
					'href'   => '#',
					'meta'   => array(
						'class' => 'fictop-admin-bar-block-user-trigger',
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
		if ( ! fictop_current_user_can_switch_frontend_preview() ) {
			wp_die( esc_html__( 'You are not allowed to change the preview mode.', 'fictopolis' ), 403 );
		}

		$mode = isset( $_GET['mode'] ) ? fictop_sanitize_frontend_preview_mode( sanitize_key( wp_unslash( $_GET['mode'] ) ) ) : 'admin';
		check_admin_referer( 'fictop_set_frontend_preview_mode_' . $mode );

		update_user_meta( get_current_user_id(), 'fictop_frontend_preview_mode', $mode );

		$redirect = isset( $_GET['redirect'] ) ? esc_url_raw( wp_unslash( $_GET['redirect'] ) ) : home_url( '/' );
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
		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to feature stories.', 'fictopolis' ), 403 );
		}

		$story_id = isset( $_GET['story_id'] ) ? absint( wp_unslash( $_GET['story_id'] ) ) : 0;
		check_admin_referer( 'fictop_admin_bar_toggle_featured_' . $story_id );

		if ( $story_id <= 0 || 'fictopolis_story' !== get_post_type( $story_id ) ) {
			wp_die( esc_html__( 'Invalid story.', 'fictopolis' ), 400 );
		}

		if ( class_exists( 'Fictop_Featured_Stories' ) ) {
			Fictop_Featured_Stories::toggle_featured( $story_id );
		}

		$redirect = isset( $_GET['redirect'] ) ? esc_url_raw( wp_unslash( $_GET['redirect'] ) ) : get_permalink( $story_id );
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
		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to block stories.', 'fictopolis' ), 403 );
		}

		$story_id = isset( $_GET['story_id'] ) ? absint( wp_unslash( $_GET['story_id'] ) ) : 0;
		check_admin_referer( 'fictop_admin_bar_toggle_story_block_' . $story_id );

		if ( $story_id <= 0 || 'fictopolis_story' !== get_post_type( $story_id ) ) {
			wp_die( esc_html__( 'Invalid story.', 'fictopolis' ), 400 );
		}

		if ( fictop_is_story_blocked( $story_id ) ) {
			fictop_unblock_story( $story_id, get_current_user_id() );
		} else {
			fictop_block_story( $story_id, 'other', get_current_user_id() );
		}

		$redirect = isset( $_GET['redirect'] ) ? esc_url_raw( wp_unslash( $_GET['redirect'] ) ) : get_permalink( $story_id );
		$redirect = wp_validate_redirect( $redirect, get_permalink( $story_id ) );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Handle chapter_number and chapter_type query vars for chapter URLs
	 *
	 * When accessing chapter URLs like /stories/{story-slug}/chapter-3/,
	 * the rewrite rules set fictopolis_chapter={story-slug} and chapter_number=3.
	 * This method queries for the actual chapter post by finding the parent story
	 * and then the chapter with the matching number/type, then sets up global post data.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_chapter_query_vars() {
		// Check if we have chapter query vars
		$story_slug     = get_query_var( 'fictopolis_chapter' );
		$chapter_number = get_query_var( 'fictop_url_chapter_number' );
		$chapter_type   = get_query_var( 'fictop_url_chapter_type' );

		// Need story slug and either chapter number or type
		if ( empty( $story_slug ) || ( empty( $chapter_number ) && empty( $chapter_type ) ) ) {
			return;
		}

		// Find the parent story by slug
		$story_query = new WP_Query(
			array(
				'post_type'      => 'fictopolis_story',
				'name'           => $story_slug,
				'posts_per_page' => 1,
				'post_status'    => 'any',
				'no_found_rows'  => true,
			)
		);

		if ( ! $story_query->have_posts() ) {
			// Story not found - let WordPress show 404
			return;
		}

		$story = $story_query->posts[0];

		// Build meta query for chapter number or type
		$meta_query = array();

		if ( ! empty( $chapter_number ) ) {
			$meta_query[] = array(
				'key'     => '_fictop_chapter_number',
				'value'   => absint( $chapter_number ),
				'compare' => '=',
			);
		}

		if ( ! empty( $chapter_type ) ) {
			$meta_query[] = array(
				'key'     => '_fictop_chapter_type',
				'value'   => sanitize_text_field( $chapter_type ),
				'compare' => '=',
			);
		}

		// Query for the chapter
		$chapter_query = new WP_Query(
			array(
				'post_type'      => 'fictopolis_chapter',
				'post_parent'    => $story->ID,
				'posts_per_page' => 1,
				'post_status'    => 'any',
				'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- It only looks at the chapters of one story.
				'no_found_rows'  => true,
			)
		);

		if ( ! $chapter_query->have_posts() ) {
			// Chapter not found - let WordPress show 404
			return;
		}

		// Get the chapter post
		$chapter = $chapter_query->posts[0];

		// Access global $wp_query
		global $wp_query;

		// Set the posts array with our chapter
		$wp_query->posts         = array( $chapter );
		$wp_query->post          = $chapter;
		$wp_query->post_count    = 1;
		$wp_query->found_posts   = 1;
		$wp_query->max_num_pages = 1;

		// Set query flags for singular post
		$wp_query->is_singular = true;
		$wp_query->is_single   = true;
		$wp_query->is_404      = false;
		$wp_query->is_page     = false;
		$wp_query->is_archive  = false;

		// Set queried object
		$wp_query->queried_object    = $chapter;
		$wp_query->queried_object_id = $chapter->ID;

		// Set global $post
		$GLOBALS['post'] = $chapter; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The theme reads the chapter of this address from here.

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
		if ( ! fictop_effective_is_user_logged_in() ) {
			return;
		}

		$current_user = wp_get_current_user();

		// Check if user has the banned role
		if ( ! in_array( 'fictopolis_banned_user', fictop_get_effective_user_roles( $current_user->ID ), true ) ) {
			return;
		}

		// Get suspension details
		$suspension_message  = function_exists( 'fictop_get_suspension_message' )
			? fictop_get_suspension_message( $current_user->ID )
			: __( 'Your account has been suspended.', 'fictopolis' );
		$has_active_message  = class_exists( 'Fictop_Moderation_Messages' )
			? Fictop_Moderation_Messages::has_active_message( $current_user->ID, 'user', $current_user->ID, 'restriction' )
			: false;
		$has_unread_reply    = class_exists( 'Fictop_Moderation_Messages' ) && method_exists( 'Fictop_Moderation_Messages', 'active_thread_has_unread_for_author' )
			? Fictop_Moderation_Messages::active_thread_has_unread_for_author( $current_user->ID, 'user', $current_user->ID, 'restriction' )
			: false;
		$message_blacklisted = Fictop_Blacklist::is_message_sender_blacklisted( $current_user->ID );
		$admin_bar_showing   = is_admin_bar_showing();

		?>
		<div id="fictop-suspension-notice" class="fictop-suspension-notice <?php echo $admin_bar_showing ? 'fictop-suspension-notice-with-admin-bar' : ''; ?>">
			<p class="fictop-suspension-notice__content">
				<?php echo esc_html( $suspension_message ); ?>
				<span class="fictop-suspension-notice__subtext">
					<?php esc_html_e( 'You can view your content but cannot create or edit stories.', 'fictopolis' ); ?>
				</span>
				<?php if ( class_exists( 'Fictop_Moderation_Messages' ) ) : ?>
					<?php if ( $message_blacklisted && ! $has_active_message ) : ?>
						<button
							type="button"
							class="fictop-button secondary fictop-suspension-notice__button"
							disabled
							aria-disabled="true">
							<?php esc_html_e( 'Messaging Unavailable', 'fictopolis' ); ?>
						</button>
					<?php else : ?>
					<button
						type="button"
						class="fictop-button secondary fictop-suspension-notice__button fictop-message-mod-btn<?php echo $has_active_message ? ' fictop-message-chat-active' : ''; ?><?php echo $has_unread_reply ? ' fictop-message-chat-has-unread' : ''; ?>"
						data-target-type="user"
						data-target-id="<?php echo esc_attr( $current_user->ID ); ?>"
						data-thread-context="restriction"
						<?php $preview_mode = function_exists( 'fictop_get_frontend_preview_mode' ) ? fictop_get_frontend_preview_mode() : 'admin'; ?>
						data-preview-mode="<?php echo esc_attr( $preview_mode ); ?>"
						data-open-label="<?php echo esc_attr( __( 'Open Moderation Chat', 'fictopolis' ) ); ?>"
						data-has-unread="<?php echo $has_unread_reply ? '1' : '0'; ?>">
						<?php echo esc_html( $has_active_message ? __( 'Open Moderation Chat', 'fictopolis' ) : __( 'Message Moderation', 'fictopolis' ) ); ?>
					</button>
					<?php endif; ?>
				<?php endif; ?>
			</p>
		</div>
		<?php

		if ( function_exists( 'fictop_render_moderation_message_modal' ) ) {
			fictop_render_moderation_message_modal();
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

		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$post        = get_queried_object();
		$fictop_page = (string) get_query_var( 'fictop_page' );
		if ( in_array( $fictop_page, array( 'user', 'members', 'member_profile' ), true ) ) {
			$member_name = (string) get_query_var( 'fictop_url_member_name' );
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
		if ( $post_object && 'fictopolis_story' === $post_object->post_type ) {
			$story_id = absint( $post_object->ID );
		} elseif ( $post_object && 'fictopolis_chapter' === $post_object->post_type ) {
			$story_id = absint( $post_object->post_parent );
		}

		if ( current_user_can( 'manage_fictopolis_settings' ) && $story_id > 0 && 'fictopolis_story' === get_post_type( $story_id ) ) {
			$authors = get_users(
				array(
					'role__in' => Fictop_Roles_Caps::WRITER_ROLES,
					'orderby'  => 'display_name',
					'order'    => 'ASC',
				)
			);
			?>
			<div id="fictop-admin-bar-author-modal" class="fictop-admin-bar-author-modal" hidden>
				<div class="fictop-admin-bar-author-modal__backdrop"></div>
				<div class="fictop-admin-bar-author-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="fictop-admin-bar-author-modal-title">
					<h2 id="fictop-admin-bar-author-modal-title"><?php esc_html_e( 'Change Story Author', 'fictopolis' ); ?></h2>
					<p class="fictop-admin-bar-author-modal__warning"><?php esc_html_e( 'Changing the author removes the original author edit ownership for this story.', 'fictopolis' ); ?></p>
					<label for="fictop-admin-bar-author-select"><?php esc_html_e( 'Select the new author', 'fictopolis' ); ?></label>
					<select id="fictop-admin-bar-author-select">
						<option value=""><?php esc_html_e( '-- Select Author --', 'fictopolis' ); ?></option>
						<?php foreach ( $authors as $author ) : ?>
							<option value="<?php echo esc_attr( $author->ID ); ?>" <?php selected( absint( $author->ID ), (int) get_post_field( 'post_author', $story_id ) ); ?>>
								<?php echo esc_html( $author->display_name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="fictop-admin-bar-author-modal__message" aria-live="polite"></p>
					<div class="fictop-admin-bar-author-modal__actions">
						<button type="button" class="fictop-button secondary" data-fictop-author-modal-cancel><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
						<button
							type="button"
							class="fictop-button"
							data-fictop-author-modal-confirm
							data-story-id="<?php echo esc_attr( $story_id ); ?>"
							data-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_bulk_change_author' ) ); ?>">
							<?php esc_html_e( 'Change Author', 'fictopolis' ); ?>
						</button>
					</div>
				</div>
			</div>
			<?php
		}

		if ( $post_object instanceof WP_Post && in_array( $post_object->post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
			$block_target_id     = absint( $post_object->ID );
			$block_target_action = 'fictopolis_story' === $post_object->post_type ? 'fictop_toggle_story_block' : 'fictop_toggle_chapter_block';
			$block_target_nonce  = 'fictopolis_story' === $post_object->post_type
				? wp_create_nonce( 'fictop_toggle_story_block_' . $block_target_id )
				: wp_create_nonce( 'fictop_toggle_chapter_block_' . $block_target_id );
			$block_title         = 'fictopolis_story' === $post_object->post_type ? __( 'Block Story', 'fictopolis' ) : __( 'Block Chapter', 'fictopolis' );
			$block_warning       = 'fictopolis_story' === $post_object->post_type
				? __( 'Choose a reason and optional details for the author before blocking this story.', 'fictopolis' )
				: __( 'Choose a reason and optional details for the author before blocking this chapter.', 'fictopolis' );
			$block_reason_labels = function_exists( 'fictop_get_block_reason_labels' ) ? fictop_get_block_reason_labels() : array();
			$block_reason_select = 'fictopolis_story' === $post_object->post_type ? 'fictop-admin-bar-story-block-reason' : 'fictop-admin-bar-chapter-block-reason';
			$block_reason_text   = 'fictopolis_story' === $post_object->post_type ? 'fictop-admin-bar-story-block-reason-text' : 'fictop-admin-bar-chapter-block-reason-text';
			$block_button_label  = 'fictopolis_story' === $post_object->post_type ? __( 'Block Story', 'fictopolis' ) : __( 'Block Chapter', 'fictopolis' );
			?>
			<div id="fictop-admin-bar-block-modal" class="fictop-modal" style="display:none;" aria-hidden="true" aria-modal="true" role="dialog" aria-labelledby="fictop-admin-bar-block-modal-title">
				<div class="fictop-modal-overlay"></div>
				<div class="fictop-modal-content">
					<h2 id="fictop-admin-bar-block-modal-title"><?php echo esc_html( $block_title ); ?></h2>
					<p class="fictop-modal-warning"><?php echo esc_html( $block_warning ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-modal-body" id="fictop-admin-bar-block-form">
						<input type="hidden" name="action" value="<?php echo esc_attr( $block_target_action ); ?>">
						<input type="hidden" name="<?php echo esc_attr( 'fictopolis_story' === $post_object->post_type ? 'story_id' : 'chapter_id' ); ?>" value="<?php echo esc_attr( $block_target_id ); ?>">
						<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $block_target_nonce ); ?>">
						<label for="<?php echo esc_attr( $block_reason_select ); ?>"><?php esc_html_e( 'Select a reason:', 'fictopolis' ); ?></label>
						<select id="<?php echo esc_attr( $block_reason_select ); ?>" name="block_reason">
							<?php foreach ( $block_reason_labels as $reason_key => $reason_label ) : ?>
								<option value="<?php echo esc_attr( $reason_key ); ?>" <?php selected( 'other', $reason_key ); ?>>
									<?php echo esc_html( $reason_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<label for="<?php echo esc_attr( $block_reason_text ); ?>"><?php esc_html_e( 'Optional details for the author:', 'fictopolis' ); ?></label>
						<textarea id="<?php echo esc_attr( $block_reason_text ); ?>" name="block_reason_text" rows="4" maxlength="1000" placeholder="<?php esc_attr_e( 'Add a short explanation for the author.', 'fictopolis' ); ?>"></textarea>
						<div class="fictop-modal-actions">
							<button type="button" class="fictop-button secondary" data-fictop-block-modal-cancel><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="fictop-button primary"><?php echo esc_html( $block_button_label ); ?></button>
						</div>
					</form>
				</div>
			</div>
			<?php
		}

		if ( $post_object instanceof WP_Post && 'fictopolis_chapter' === $post_object->post_type ) {
			$chapter_author_id = (int) $post_object->post_author;
			if ( $chapter_author_id > 0 && get_current_user_id() !== $chapter_author_id ) {
				$direct_thread            = class_exists( 'Fictop_Moderation_Messages' )
					? Fictop_Moderation_Messages::get_active_message( $chapter_author_id, 'user', $chapter_author_id, 'direct_profile' )
					: null;
				$has_active_direct_thread = ! empty( $direct_thread['id'] );
				$has_unread_for_moderator = ! empty( $direct_thread['unread_for_moderator'] );
				?>
				<button
					type="button"
					id="fictop-admin-bar-hidden-message-author"
					class="fictop-message-mod-btn fictop-admin-bar-hidden-trigger<?php echo $has_active_direct_thread ? ' fictop-message-chat-active' : ''; ?><?php echo $has_unread_for_moderator ? ' fictop-message-chat-has-unread' : ''; ?>"
					data-target-type="user"
					data-target-id="<?php echo esc_attr( $chapter_author_id ); ?>"
					data-thread-context="direct_profile"
					data-is-moderator="1"
					data-has-unread="<?php echo $has_unread_for_moderator ? '1' : '0'; ?>"
					data-open-label="<?php echo esc_attr( __( 'Open Conversation', 'fictopolis' ) ); ?>">
					<?php esc_html_e( 'Message Author', 'fictopolis' ); ?>
				</button>
				<?php
			}
		}

		if ( $profile_user instanceof WP_User ) {
			$target_user_id           = absint( $profile_user->ID );
			$direct_thread            = class_exists( 'Fictop_Moderation_Messages' )
				? Fictop_Moderation_Messages::get_active_message( $target_user_id, 'user', $target_user_id, 'direct_profile' )
				: null;
			$has_active_direct_thread = ! empty( $direct_thread['id'] );
			$has_unread_for_moderator = ! empty( $direct_thread['unread_for_moderator'] );
			?>
			<button
				type="button"
				id="fictop-admin-bar-hidden-message-user"
				class="fictop-message-mod-btn fictop-admin-bar-hidden-trigger<?php echo $has_active_direct_thread ? ' fictop-message-chat-active' : ''; ?><?php echo $has_unread_for_moderator ? ' fictop-message-chat-has-unread' : ''; ?>"
				data-target-type="user"
				data-target-id="<?php echo esc_attr( $target_user_id ); ?>"
				data-thread-context="direct_profile"
				data-is-moderator="1"
				data-has-unread="<?php echo $has_unread_for_moderator ? '1' : '0'; ?>"
				data-open-label="<?php echo esc_attr( __( 'Open Conversation', 'fictopolis' ) ); ?>">
				<?php esc_html_e( 'Message User', 'fictopolis' ); ?>
			</button>
			<?php if ( Fictop_Roles_Caps::can_current_user_change_target_status( $profile_user ) ) : ?>
				<?php $is_target_banned = in_array( 'fictopolis_banned_user', (array) $profile_user->roles, true ); ?>
				<button
					type="button"
					id="fictop-admin-bar-hidden-block-user"
					class="fictop-profile-ban-toggle fictop-admin-bar-hidden-trigger<?php echo $is_target_banned ? ' is-banned' : ''; ?>"
					data-user-id="<?php echo esc_attr( $target_user_id ); ?>"
					data-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_user_action_' . $target_user_id ) ); ?>"
					data-is-banned="<?php echo $is_target_banned ? '1' : '0'; ?>"
					data-ban-label="<?php echo esc_attr( __( 'Block User', 'fictopolis' ) ); ?>"
					data-unban-label="<?php echo esc_attr( __( 'Unblock User', 'fictopolis' ) ); ?>"
					data-target-name="<?php echo esc_attr( $profile_user->display_name ); ?>">
					<?php echo esc_html( $is_target_banned ? __( 'Unblock User', 'fictopolis' ) : __( 'Block User', 'fictopolis' ) ); ?>
				</button>
			<?php endif; ?>
			<?php
		}

		fictop_enqueue_script(
			'fictopolis-admin-bar',
			array( 'wp-i18n' ),
			'fictopAdminBar',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			)
		);
	}

	/**
	 * Load the assets only on the pages that use them
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_frontend_assets() {
		if ( $this->needs_frontend_assets() ) {
			$this->enqueue_frontend_styles();
			$this->enqueue_frontend_scripts();
			return;
		}

		foreach ( array_keys( Fictop_Widgets::WIDGETS ) as $widget ) {
			if ( is_active_widget( false, false, $widget ) ) {
				$this->enqueue_frontend_styles();
				return;
			}
		}
	}

	/**
	 * Tell if this page shows something of the plugin
	 *
	 * @since 1.0.35
	 * @return bool
	 */
	private function needs_frontend_assets() {
		if ( Fictop_URL_Manager::get_instance()->is_plugin_page() ) {
			return true;
		}

		// Moderators can message and block an author from the admin bar.
		if ( is_author() && ( current_user_can( 'moderate_fictopolis' ) || current_user_can( 'manage_options' ) ) ) {
			return true;
		}

		// A banned user sees a notice on every page.
		if ( fictop_effective_is_user_logged_in() && in_array( 'fictopolis_banned_user', fictop_get_effective_user_roles( get_current_user_id() ), true ) ) {
			return true;
		}

		foreach ( (array) $GLOBALS['wp_query']->posts as $post ) {
			if ( $post instanceof WP_Post && preg_match_all( '/' . get_shortcode_regex() . '/', $post->post_content, $matches ) && array_filter( $matches[2], array( __CLASS__, 'is_own_shortcode' ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Load the assets for a shortcode outside of the main content, such as in a template
	 *
	 * @since 1.0.35
	 * @param false|string $output Output that replaces the shortcode.
	 * @param string       $tag    Shortcode name.
	 * @return false|string
	 */
	public function enqueue_shortcode_assets( $output, $tag ) {
		if ( ! is_admin() && ! is_feed() && did_action( 'wp' ) && self::is_own_shortcode( $tag ) ) {
			$this->enqueue_frontend_styles();
			$this->enqueue_frontend_scripts();
		}

		return $output;
	}

	/**
	 * Tell if a shortcode belongs to the plugin
	 *
	 * @since 1.0.35
	 * @param string $tag Shortcode name.
	 * @return bool
	 */
	private static function is_own_shortcode( $tag ) {
		global $shortcode_tags;

		$callback = isset( $shortcode_tags[ $tag ] ) ? $shortcode_tags[ $tag ] : null;
		return is_array( $callback ) && is_string( $callback[0] ) && 0 === strpos( $callback[0], 'Fictop_' );
	}

	/**
	 * Enqueue frontend styles
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function enqueue_frontend_styles() {
		if ( wp_style_is( 'fictopolis-frontend' ) ) {
			return;
		}

		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style(
			'fictopolis-frontend',
			FICTOP_PLUGIN_URL . 'assets/css/fictopolis-frontend.css',
			array(),
			(string) filemtime( FICTOP_PLUGIN_DIR . 'assets/css/fictopolis-frontend.css' )
		);
		wp_add_inline_style( 'fictopolis-frontend', Fictop_Appearance::get_css() );
		Fictop_Layouts::enqueue_list_styles();

		// Add inline styles for custom width settings
		$page_width = get_option( 'fictop_page_width', Fictop_Customizer::DEFAULT_WIDTH );
		if ( 'automatic' !== $page_width && preg_match( '/^(\d+)(px|%)$/', $page_width, $matches ) ) {
			$value = $matches[1];
			$unit  = $matches[2];

			// Handle px and % differently for proper responsive behavior
			// margin: 0 auto centers the element horizontally
			// padding provides breathing room on mobile devices
			// box-sizing ensures padding is included in width calculation
			if ( 'px' === $unit ) {
				// Pixels: use max-width with width: 100% for responsive shrinking
				$custom_css = "#fictopolis-wrapper {
					max-width: {$value}px;
					width: 100%;
					margin: 0 auto;
					padding-left: 1rem;
					padding-right: 1rem;
					box-sizing: border-box;
				}";
			} else {
				// Percentages: use width only (user's explicit choice)
				$custom_css = "#fictopolis-wrapper {
					width: {$value}%;
					margin: 0 auto;
					padding-left: 1rem;
					padding-right: 1rem;
					box-sizing: border-box;
				}";
			}

			// In block themes the blocks of a page get the width of the theme, one by one
			$custom_css .= ".fictop-page .is-layout-constrained > [class*='fictop-']:not(.fictop-modal) { max-width: {$value}{$unit}; }";

			// Classic themes limit each element of the content instead
			$custom_css .= '#fictopolis-wrapper .entry-content > * { max-width: none; }';

			wp_add_inline_style( 'fictopolis-frontend', $custom_css );
		}
	}

	/**
	 * Enqueue frontend scripts
	 *
	 * @since 1.0.35
	 * @return void
	 */
	private function enqueue_frontend_scripts() {
		if ( wp_script_is( 'fictopolis-frontend' ) ) {
			return;
		}

		wp_enqueue_script(
			'fictopolis-frontend',
			FICTOP_PLUGIN_URL . 'assets/js/fictopolis-frontend.js',
			array( 'jquery', 'wp-i18n' ),
			(string) filemtime( FICTOP_PLUGIN_DIR . 'assets/js/fictopolis-frontend.js' ),
			true
		);
		wp_set_script_translations( 'fictopolis-frontend', 'fictopolis', FICTOP_PLUGIN_DIR . 'languages' );

		// The shortcodes that print an image to enlarge enqueue these.
		wp_register_style( 'fictop-glightbox', FICTOP_PLUGIN_URL . 'assets/css/glightbox.min.css', array(), FICTOP_VERSION );
		wp_register_script( 'fictop-glightbox', FICTOP_PLUGIN_URL . 'assets/js/glightbox.min.js', array(), FICTOP_VERSION, true );
		wp_add_inline_script( 'fictop-glightbox', "document.addEventListener('DOMContentLoaded',function(){GLightbox({selector:'.fictop-lightbox-trigger',touchNavigation:true,loop:false});});" );

		// Enqueue unified interactions JS (Phase 5)
		$interactions_js_version = (string) filemtime( FICTOP_PLUGIN_DIR . 'assets/js/fictopolis-interactions.js' );
		$read_tracking_config    = $this->get_read_tracking_config();
		$allow_anonymous_reports = (bool) Fictop_Settings::get_setting( 'allow_anonymous_reports', false );
		$needs_recaptcha         = is_user_logged_in() ? fictop_recaptcha_checks_members() : fictop_has_recaptcha_keys();
		if ( $needs_recaptcha ) {
			fictop_enqueue_recaptcha();
		}
		wp_enqueue_script(
			'fictopolis-interactions',
			FICTOP_PLUGIN_URL . 'assets/js/fictopolis-interactions.js',
			array( 'jquery', 'fictopolis-frontend' ),
			$interactions_js_version,
			true
		);
		wp_set_script_translations( 'fictopolis-interactions', 'fictopolis', FICTOP_PLUGIN_DIR . 'languages' );

		// The chapter of the page. For an account, the server says what the reader did in it.
		$chapter_data = null;
		if ( is_singular( 'fictopolis_chapter' ) ) {
			$chapter_id   = get_queried_object_id();
			$states       = Fictop_Interactions::get_user_states( fictop_get_effective_current_user_id(), array( $chapter_id ) );
			$chapter_data = array(
				'id'      => $chapter_id,
				'storyId' => wp_get_post_parent_id( $chapter_id ),
				'state'   => (object) ( $states[ $chapter_id ] ?? array() ),
			);
		}

		// Localize script with unified nonce name (same as frontend and likes/rating)
		wp_localize_script(
			'fictopolis-interactions',
			'fictopAjax',
			array(
				'ajaxUrl'               => admin_url( 'admin-ajax.php' ),
				'nonce'                 => wp_create_nonce( 'fictop_ajax_nonce' ),
				'isLoggedIn'            => fictop_effective_is_user_logged_in(),
				'allowAnonymousReports' => $allow_anonymous_reports,
				'needsRecaptcha'        => $needs_recaptcha,
				'userId'                => fictop_get_effective_current_user_id(),
				'chapter'               => $chapter_data,
				'enableDislikes'        => (bool) Fictop_Settings::get_setting( 'enable_dislikes', false ),
				'canFeatureStories'     => Fictop_Featured_Stories::can_user_feature(),
				'readTracking'          => $read_tracking_config,
				'strings'               => array(
					'ratingUpdated'                      => __( 'Rating updated!', 'fictopolis' ),
					'liked'                              => '', // No message - button text change is enough
					'unliked'                            => '', // No message - button text change is enough
					'markedRead'                         => '', // No message - button text change is enough
					'error'                              => __( 'An error occurred. Please try again.', 'fictopolis' ),
					'rateLimited'                        => __( 'Too many requests. Please wait a moment.', 'fictopolis' ),
					'loginRequired'                      => __( 'You must be logged in to do that.', 'fictopolis' ),
					'copiedLink'                         => __( 'Copied link.', 'fictopolis' ),
					'copyThisLinkPrompt'                 => __( 'Copy this link:', 'fictopolis' ),
					'anonymousReportsDisabled'           => __( 'Anonymous reports are disabled. Please log in to report content.', 'fictopolis' ),
					'reportReasonRequired'               => __( 'Please choose a report reason.', 'fictopolis' ),
					'reportDetailsRequired'              => __( 'Please add details when selecting Other.', 'fictopolis' ),
					'reportAlreadySubmitted'             => __( 'You have already reported this version of the content. You can report it again after it receives a qualifying update.', 'fictopolis' ),
					'reportedState'                      => __( 'Reported', 'fictopolis' ),
					'reportLabel'                        => __( 'Report', 'fictopolis' ),
					'reportSubmitted'                    => __( 'Report submitted successfully. Thank you for helping keep our community safe.', 'fictopolis' ),
					'featureStory'                       => __( 'Feature', 'fictopolis' ),
					'unfeatureStory'                     => __( 'Unfeature', 'fictopolis' ),
					'modMessageSent'                     => __( 'Message sent successfully.', 'fictopolis' ),
					'modMessageOpenState'                => __( 'Open Moderation Chat', 'fictopolis' ),
					'modMessageOpenStateDirect'          => __( 'Open Conversation', 'fictopolis' ),
					'modMessageError'                    => __( 'Failed to send message. Please try again.', 'fictopolis' ),
					'modMessageTooLong'                  => __( 'Message must be between 1 and 1000 characters.', 'fictopolis' ),
					'modMessageEmpty'                    => __( 'Please enter a message before sending.', 'fictopolis' ),
					'modThreadLoading'                   => __( 'Loading conversation...', 'fictopolis' ),
					'modThreadEmpty'                     => __( 'No messages yet. Send the first message to moderation.', 'fictopolis' ),
					'modThreadEmptyDirect'               => __( 'No messages yet in this conversation.', 'fictopolis' ),
					'modThreadUnread'                    => __( 'New moderator reply', 'fictopolis' ),
					'modThreadClosed'                    => __( 'This conversation is closed.', 'fictopolis' ),
					'modThreadNotStarted'                => __( 'Moderation has not started this conversation yet.', 'fictopolis' ),
					'modThreadPreviewBanned'             => __( 'Preview mode: this account is not actually banned.', 'fictopolis' ),
					'modModalTitleRestriction'           => __( 'Moderation Chat', 'fictopolis' ),
					'modModalTitleDirect'                => __( 'Direct Moderation Message', 'fictopolis' ),
					'modModalDescriptionRestriction'     => __( 'Use this chat to discuss a restriction with moderators.', 'fictopolis' ),
					'modModalDescriptionDirectAuthor'    => __( 'Use this chat to reply to a moderator-initiated conversation.', 'fictopolis' ),
					'modModalDescriptionDirectModerator' => __( 'Use this chat to send direct messages to this user.', 'fictopolis' ),
					'modModalSendLabelRestriction'       => __( 'Send message:', 'fictopolis' ),
					'modModalSendLabelDirect'            => __( 'Send message:', 'fictopolis' ),
					'modModalPlaceholderRestriction'     => __( 'Write your message to moderation...', 'fictopolis' ),
					'modModalPlaceholderDirect'          => __( 'Write your message...', 'fictopolis' ),
					'modModalSubmitRestriction'          => __( 'Send Message', 'fictopolis' ),
					'modModalSubmitDirect'               => __( 'Send Message', 'fictopolis' ),
					'chapterBlockReasonRequired'         => __( 'Please choose a block reason.', 'fictopolis' ),
					'chapterBlockConfirm'                => __( 'Block this chapter? Authors will be limited to view-only access.', 'fictopolis' ),
					'chapterUnblockConfirm'              => __( 'Unblock this chapter?', 'fictopolis' ),
					'chapterBlocking'                    => __( 'Blocking...', 'fictopolis' ),
					'chapterUnblocking'                  => __( 'Unblocking...', 'fictopolis' ),
					'chapterBlock'                       => __( 'Block', 'fictopolis' ),
					'chapterUnblock'                     => __( 'Unblock', 'fictopolis' ),
					'chapterBlocked'                     => __( 'Blocked', 'fictopolis' ),
					'chapterVisible'                     => __( 'Visible', 'fictopolis' ),
					'chapterHidden'                      => __( 'Hidden', 'fictopolis' ),
					'profileBlockUser'                   => __( 'Block User', 'fictopolis' ),
					'profileUnblockUser'                 => __( 'Unblock User', 'fictopolis' ),
					/* translators: %s: user display name */
					'profileBanConfirm'                  => __( 'Block %s?', 'fictopolis' ),
					/* translators: %s: user display name */
					'profileUnbanConfirm'                => __( 'Unblock %s?', 'fictopolis' ),
					'profileBlocking'                    => __( 'Blocking...', 'fictopolis' ),
					'profileUnblocking'                  => __( 'Unblocking...', 'fictopolis' ),
				),
			)
		);

		// Recent Activity tracker (localStorage-based, no server storage)
		global $wp_locale;
		$activity_js_version = (string) filemtime( FICTOP_PLUGIN_DIR . 'assets/js/fictop-recent-activity.js' );
		wp_enqueue_script(
			'fictop-recent-activity',
			FICTOP_PLUGIN_URL . 'assets/js/fictop-recent-activity.js',
			array( 'fictopolis-interactions' ),
			$activity_js_version,
			true
		);
		wp_set_script_translations( 'fictop-recent-activity', 'fictopolis', FICTOP_PLUGIN_DIR . 'languages' );

		wp_localize_script(
			'fictop-recent-activity',
			'fictopActivity',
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
					'emptyMessage' => __( 'No recent activity', 'fictopolis' ),
					'showMore'     => __( 'Show more', 'fictopolis' ),
					'clearAll'     => __( 'Clear all', 'fictopolis' ),
					'dismiss'      => __( 'Dismiss', 'fictopolis' ),
				),
			)
		);

		$is_fictop_frontend_page = (bool) get_query_var( 'fictop_page' ) || is_post_type_archive( 'fictopolis_story' );
		if ( $is_fictop_frontend_page ) {
			wp_enqueue_script(
				'fictop-load-more',
				FICTOP_PLUGIN_URL . 'assets/js/fictop-load-more.js',
				array( 'jquery' ),
				(string) filemtime( FICTOP_PLUGIN_DIR . 'assets/js/fictop-load-more.js' ),
				true
			);

			wp_localize_script(
				'fictop-load-more',
				'fictopLoadMore',
				array(
					'strings' => array(
						'loadMore' => __( 'Load more...', 'fictopolis' ),
						'loading'  => __( 'Loading...', 'fictopolis' ),
					),
				)
			);
		}

		// Conditionally load the image uploader script for forms
		global $fictop_content_template;

		$upload_form_templates = array(
			'template-story-form.php',
			'template-edit-profile.php',
			'template-chapter-form.php',
			'template-series-form.php',
		);

		// Get the current template name being used by the plugin
		$current_template = ! empty( $fictop_content_template ) ? basename( $fictop_content_template ) : '';

		if ( in_array( $current_template, $upload_form_templates, true ) ) {
			// Only users with media library access get the library; others pick a file
			$use_library = current_user_can( 'upload_files' );
			if ( $use_library ) {
				wp_enqueue_media();
			}

			wp_enqueue_script(
				'fictopolis-image-upload',
				FICTOP_PLUGIN_URL . 'assets/js/fictopolis-image-upload.js',
				$use_library ? array( 'jquery', 'media-upload', 'media-views' ) : array( 'jquery' ),
				FICTOP_VERSION,
				true
			);
			wp_set_script_translations( 'fictopolis-image-upload', 'fictopolis', FICTOP_PLUGIN_DIR . 'languages' );

			$max_image_bytes = min( fictop_get_image_upload_settings()['max_bytes'], wp_max_upload_size() );

			wp_localize_script(
				'fictopolis-image-upload',
				'fictopUploader',
				array(
					'maxBytes'     => $max_image_bytes,
					'tooLarge'     => sprintf(
						/* translators: %s: maximum size, e.g. "1 MB" */
						__( 'The image exceeds the maximum size of %s.', 'fictopolis' ),
						size_format( $max_image_bytes )
					),
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'nonce'        => wp_create_nonce( 'fictop_ajax_image_upload' ),
					'useLibrary'   => $use_library,
					'context'      => __( 'Cover image', 'fictopolis' ),
					'uploading'    => __( 'Uploading...', 'fictopolis' ),
					'uploadFailed' => __( 'The upload failed. Please try again.', 'fictopolis' ),
					'notAnImage'   => __( 'Please choose an image file.', 'fictopolis' ),
				)
			);
		}

		if ( in_array( $current_template, array( 'template-story-form.php', 'template-chapter-form.php', 'template-series-form.php' ), true ) ) {
			Fictop_Cover_Maker::enqueue();
		}

		// Fandoms autocomplete for story form
		// Note: Search bar enqueues its own script in the shortcode
		if ( 'template-story-form.php' === $current_template && class_exists( 'Fictop_Fandoms' ) && Fictop_Fandoms::is_enabled() ) {
			wp_enqueue_script(
				'fictopolis-fandoms',
				FICTOP_PLUGIN_URL . 'assets/js/fictopolis-fandoms.js',
				array(),
				FICTOP_VERSION,
				true
			);

			wp_localize_script(
				'fictopolis-fandoms',
				'fictopFandoms',
				array(
					'restUrl'    => esc_url_raw( rest_url( Fictop_Fandoms::REST_NAMESPACE . '/fandoms/search' ) ),
					'restNonce'  => wp_create_nonce( 'wp_rest' ),
					'maxFandoms' => Fictop_Fandoms::get_max_fandoms(),
					'strings'    => array(
						'notApplicable' => __( 'Does not apply to an original work', 'fictopolis' ),
						'remove'        => __( 'Remove fandom', 'fictopolis' ),
					),
				)
			);
		}

		// Translations autocomplete for story form
		if ( 'template-story-form.php' === $current_template && class_exists( 'Fictop_Translations' ) && Fictop_Translations::is_enabled() ) {
			wp_enqueue_script(
				'fictopolis-translations',
				FICTOP_PLUGIN_URL . 'assets/js/fictopolis-translations.js',
				array(),
				FICTOP_VERSION,
				true
			);

			wp_localize_script(
				'fictopolis-translations',
				'fictopTranslations',
				array(
					'restUrl'        => esc_url_raw( rest_url( Fictop_Translations::REST_NAMESPACE . '/translations/search-stories' ) ),
					'inheritRestUrl' => esc_url_raw( rest_url( Fictop_Translations::REST_NAMESPACE . '/translations/inheritance-data' ) ),
					'restNonce'      => wp_create_nonce( 'wp_rest' ),
					'strings'        => array(
						'remove'       => __( 'Remove translation link', 'fictopolis' ),
						'removeFandom' => __( 'Remove fandom', 'fictopolis' ),
					),
				)
			);
		}

		// Co-authors autocomplete for story form and invitation actions on dashboard.
		if ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() ) {
			if ( 'template-story-form.php' === $current_template ) {
				wp_enqueue_script(
					'fictopolis-coauthors',
					FICTOP_PLUGIN_URL . 'assets/js/fictopolis-coauthors.js',
					array(),
					FICTOP_VERSION,
					true
				);

				wp_localize_script(
					'fictopolis-coauthors',
					'fictopCoauthors',
					array(
						'restUrl'      => esc_url_raw( rest_url( Fictop_Coauthors::REST_NAMESPACE . '/users/search' ) ),
						'restNonce'    => wp_create_nonce( 'wp_rest' ),
						'maxCoauthors' => Fictop_Coauthors::get_max_coauthors(),
						'strings'      => array(
							'remove'  => __( 'Remove co-author', 'fictopolis' ),
							'pending' => __( 'Pending', 'fictopolis' ),
						),
					)
				);
			}

			if ( 'template-dashboard.php' === $current_template ) {
				wp_enqueue_script(
					'fictopolis-coauthors-dashboard',
					FICTOP_PLUGIN_URL . 'assets/js/fictopolis-coauthors-dashboard.js',
					array(),
					FICTOP_VERSION,
					true
				);

				wp_localize_script(
					'fictopolis-coauthors-dashboard',
					'fictopCoauthorsDashboard',
					array(
						'ajaxUrl' => admin_url( 'admin-ajax.php' ),
						'nonce'   => wp_create_nonce( 'fictop_ajax_nonce' ),
						'strings' => array(
							'error'        => __( 'Failed to process invitation response.', 'fictopolis' ),
							'invalidStory' => __( 'Invalid story.', 'fictopolis' ),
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

		if ( is_singular( 'fictopolis_chapter' ) ) {
			$chapter_post = get_queried_object();
			if ( $chapter_post instanceof WP_Post && 'fictopolis_chapter' === $chapter_post->post_type ) {
				$chapter_text = trim( wp_strip_all_tags( (string) $chapter_post->post_content ) );
				if ( '' !== $chapter_text ) {
					$config['chapterWordCount'] = fictop_count_words( $chapter_text );
				}
			}
		}

		/**
		 * Filter frontend read-tracking configuration.
		 *
		 * @since 1.6.2
		 * @param array $config Read-tracking config.
		 */
		$config = apply_filters( 'fictop_read_tracking_config', $config );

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

		if ( ! is_singular( array( 'fictopolis_story', 'fictopolis_chapter' ) ) ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post || empty( $post->ID ) ) {
			return;
		}

		$is_story   = 'fictopolis_story' === $post->post_type;
		$story_id   = $is_story ? (int) $post->ID : (int) $post->post_parent;
		$chapter_id = $is_story ? 0 : (int) $post->ID;

		if ( ! $story_id ) {
			return;
		}

		$story_is_blocked   = fictop_is_story_blocked( $story_id );
		$chapter_is_blocked = $chapter_id ? fictop_is_chapter_blocked( $chapter_id ) : false;

		if ( ! $story_is_blocked && ! $chapter_is_blocked ) {
			return;
		}

		// Allow admins and moderators full access
		if ( function_exists( 'fictop_current_user_can_use_moderation_controls' ) && fictop_current_user_can_use_moderation_controls() ) {
			return;
		}

		// Allow authors to view blocked/hidden content in read-only mode.
		if ( fictop_current_user_can_view_restricted_post( $post->ID ) || fictop_current_user_can_view_restricted_post( $story_id ) ) {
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
		$chapter_id        = isset( $_REQUEST['chapter_id'] ) ? absint( wp_unslash( $_REQUEST['chapter_id'] ) ) : 0;
		$nonce             = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
		$block_reason      = isset( $_REQUEST['block_reason'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['block_reason'] ) ) : 'other';
		$block_reason_text = isset( $_REQUEST['block_reason_text'] ) ? sanitize_textarea_field( wp_unslash( $_REQUEST['block_reason_text'] ) ) : '';
		$redirect_url      = wp_get_referer();

		if ( ! $redirect_url ) {
			$redirect_url = home_url( '/' );
		}

		if ( ! $chapter_id || ! wp_verify_nonce( $nonce, 'fictop_toggle_chapter_block_' . $chapter_id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'fictopolis' ) );
		}

		$chapter = get_post( $chapter_id );
		if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type ) {
			wp_die( esc_html__( 'Chapter not found.', 'fictopolis' ) );
		}

		if ( fictop_is_chapter_blocked( $chapter_id ) ) {
			fictop_unblock_chapter( $chapter_id, get_current_user_id() );
		} else {
			$normalized_reason = function_exists( 'fictop_normalize_block_reason_code' ) ? fictop_normalize_block_reason_code( $block_reason, '' ) : trim( $block_reason );
			if ( '' === $normalized_reason ) {
				wp_die( esc_html__( 'Invalid block reason.', 'fictopolis' ) );
			}

			if ( function_exists( 'fictop_block_reason_text_exceeds_limit' ) && fictop_block_reason_text_exceeds_limit( $block_reason_text ) ) {
				wp_die( esc_html__( 'Additional block details must be 1000 characters or fewer.', 'fictopolis' ) );
			}

			$normalized_reason_text = function_exists( 'fictop_normalize_block_reason_text' ) ? fictop_normalize_block_reason_text( $block_reason_text ) : sanitize_textarea_field( $block_reason_text );
			fictop_block_chapter( $chapter_id, $normalized_reason, get_current_user_id(), $normalized_reason_text );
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

		if ( ! $story_id || ! wp_verify_nonce( $nonce, 'fictop_toggle_story_block_' . $story_id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'fictopolis' ) );
		}

		$story = get_post( $story_id );
		if ( ! $story || 'fictopolis_story' !== $story->post_type ) {
			wp_die( esc_html__( 'Story not found.', 'fictopolis' ) );
		}

		if ( fictop_is_story_blocked( $story_id ) ) {
			fictop_unblock_story( $story_id, get_current_user_id() );
		} else {
			$normalized_reason = function_exists( 'fictop_normalize_block_reason_code' ) ? fictop_normalize_block_reason_code( $block_reason, '' ) : trim( $block_reason );
			if ( '' === $normalized_reason ) {
				wp_die( esc_html__( 'Invalid block reason.', 'fictopolis' ) );
			}

			if ( function_exists( 'fictop_block_reason_text_exceeds_limit' ) && fictop_block_reason_text_exceeds_limit( $block_reason_text ) ) {
				wp_die( esc_html__( 'Additional block details must be 1000 characters or fewer.', 'fictopolis' ) );
			}

			$normalized_reason_text = function_exists( 'fictop_normalize_block_reason_text' ) ? fictop_normalize_block_reason_text( $block_reason_text ) : sanitize_textarea_field( $block_reason_text );
			fictop_block_story( $story_id, $normalized_reason, get_current_user_id(), $normalized_reason_text );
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
		if ( ! is_post_type_archive( 'fictopolis_story' ) && ! is_tax() ) {
			return;
		}

		// Avoid redirecting the stories page itself.
		if ( get_query_var( 'fictop_page' ) ) {
			return;
		}

		if ( ! function_exists( 'fictop_get_page_url' ) ) {
			return;
		}

		$stories_url = fictop_get_page_url( 'stories' );
		if ( empty( $stories_url ) ) {
			return;
		}

		$args = array();

		if ( is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				switch ( $term->taxonomy ) {
					case 'fictopolis_genre':
						$args['genre'] = $term->slug;
						break;
					case 'fictopolis_status':
						$args['status'] = $term->slug;
						break;
					default:
						$param          = str_replace( 'fictopolis_', '', $term->taxonomy );
						$args[ $param ] = $term->slug;
						break;
				}
			}
		}

		if ( ! empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses the address to open.
			$raw_params = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses the address to open.
			$sanitized  = array();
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

		$target              = add_query_arg( $args, $stories_url );
		$current_request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$current_url         = '' !== $current_request_uri ? home_url( $current_request_uri ) : home_url( '/' );

		$current_path       = untrailingslashit( (string) wp_parse_url( $current_url, PHP_URL_PATH ) );
		$target_path        = untrailingslashit( (string) wp_parse_url( $target, PHP_URL_PATH ) );
		$current_query      = (string) wp_parse_url( $current_url, PHP_URL_QUERY );
		$target_query       = (string) wp_parse_url( $target, PHP_URL_QUERY );
		$current_query_args = array();
		$target_query_args  = array();
		wp_parse_str( $current_query, $current_query_args );
		wp_parse_str( $target_query, $target_query_args );

		ksort( $current_query_args );
		ksort( $target_query_args );

		// Prevent self-redirect loops when archive URL and stories page URL resolve to the same endpoint.
		if ( $current_path === $target_path && $current_query_args === $target_query_args ) {
			return;
		}

		wp_safe_redirect( $target, 301 );
		exit;
	}

	/**
	 * Load plugin text domain for translations
	 */
	public static function load_textdomain() {
		add_filter( 'load_textdomain_mofile', array( __CLASS__, 'use_similar_translation' ) );
		add_filter( 'load_script_translation_file', array( __CLASS__, 'use_similar_translation' ) );

		// Needed up to WordPress 6.7, which does not read the translations that come with a plugin by itself.
		load_plugin_textdomain( // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- WordPress needs it up to version 6.7, and the plugin works since 6.1.
			'fictopolis',
			false,
			dirname( plugin_basename( FICTOP_PLUGIN_FILE ) ) . '/languages/'
		);
	}

	/**
	 * Use the translation of the main variant of a language when a variant has none
	 *
	 * WordPress shows English in Spanish (Mexico) when only Spanish (Spain) exists.
	 *
	 * @since 1.0.45
	 * @param string|false $file Path of a .mo or .json translation file.
	 * @return string|false
	 */
	public static function use_similar_translation( $file ) {
		if ( ! $file || false === strpos( $file, 'fictopolis-' ) || file_exists( $file ) ) {
			return $file;
		}

		$main_variants = array(
			'es' => 'es_ES',
			'fr' => 'fr_FR',
			'pt' => 'pt_PT',
		);
		$similar       = preg_replace_callback(
			'/(fictopolis-)(es|fr|pt)_[A-Za-z0-9_]+(?=\.mo$|-[^\/]+\.json$)/',
			static function ( $parts ) use ( $main_variants ) {
				return $parts[1] . $main_variants[ $parts[2] ];
			},
			$file
		);

		return file_exists( $similar ) ? $similar : $file;
	}

	/**
	 * Plugin activation callback
	 */
	public static function activate() {
		global $wpdb;

		// Get the current blog ID for multisite support
		$blog_id = get_current_blog_id();

		// Check Pretty Permalinks requirement BEFORE doing anything else
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-permalinks-check.php';
		Fictop_Permalinks_Check::check_on_activation();

		// The default genres and pages are created in the language of the site
		self::load_textdomain();

		// Load all required classes for activation
		require_once FICTOP_INCLUDES_DIR . 'functions.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-post-types.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-taxonomies.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-roles-caps.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-settings.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-templates.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-layouts.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-own-layouts.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-pieces.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-cache.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-database-setup.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-fandoms.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-warnings.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-languages.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-coauthors.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-story-list.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-series.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-collections.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-translations.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-feeds.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-search-index.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-moderation-log.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-story-status-automation.php';

		// Clear theme cache so template appears immediately
		if ( class_exists( 'Fictop_Templates' ) ) {
			Fictop_Templates::clear_theme_cache();

			// Store initial theme type for future theme switch detection
			$theme_type = Fictop_Templates::is_block_theme() ? 'block' : 'classic';
			update_option( 'fictop_theme_type', $theme_type );
		}

		// Create core database tables (Phase 1).
		// Classification tables (fandoms, warnings, languages) are deferred to
		// wizard completion (step 5) so activation completes faster.
		$db_result = Fictop_Database_Setup::init( false );
		if ( is_wp_error( $db_result ) ) {
			fictop_debug_notice( 'Fictopolis: Database setup error - ' . $db_result->get_error_message() );
		}

		// Tell maybe_initialize_database() to keep skipping classification
		// tables until wizard completion prepares them.
		set_transient( 'fictop_skip_classification', true, HOUR_IN_SECONDS * 12 );

		// Register post types and taxonomies for rewrite rules
		Fictop_Post_Types::register();
		Fictop_Taxonomies::register();

		// Create user roles and capabilities
		Fictop_Roles_Caps::create_roles();

		// WordPress builds the rewrite rules again on the next request. The addresses of the feeds
		// and of the dynamic pages are not registered during the activation.
		delete_option( 'rewrite_rules' );

		// Set activation flag
		update_option( 'fictop_activated', true );
		update_option( 'fictop_version', FICTOP_VERSION );

		// Schedule rating/like anonymization cron (v2.0)
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-cron-cleanup.php';
		Fictop_Cron_Cleanup::schedule_cron();
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-media-cleanup.php';
		Fictop_Media_Cleanup::schedule_cron();
		Fictop_Story_Status_Automation::schedule_cron();
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-usage-statistics.php';
		Fictop_Usage_Statistics::schedule_cron();

		// Clean up legacy/duplicate cron hooks from older versions.
		wp_clear_scheduled_hook( 'fictop_cleanup_orphaned_media_continue' );
		wp_clear_scheduled_hook( 'fictop_anonymize_old_data_continue' );
		wp_clear_scheduled_hook( 'fictop_cleanup_old_notifications_continue' );
		wp_clear_scheduled_hook( 'fictop_cleanup_transients_continue' );
		wp_clear_scheduled_hook( 'fictop_auto_transition_story_statuses_continue' );

		// For multisite, store blog-specific activation
		if ( is_multisite() ) {
			update_option( 'fictop_activated_blog_' . $blog_id, true );
		}
	}

	/**
	 * Plugin deactivation callback
	 */
	public static function deactivate() {
		// WordPress builds the rewrite rules again on the next request, without the ones of the plugin
		delete_option( 'rewrite_rules' );

		// Unschedule cron jobs
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-cron-cleanup.php';
		Fictop_Cron_Cleanup::unschedule_cron();
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-media-cleanup.php';
		Fictop_Media_Cleanup::unschedule_cron();
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-story-status-automation.php';
		Fictop_Story_Status_Automation::unschedule_cron();
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-usage-statistics.php';
		Fictop_Usage_Statistics::unschedule_cron();
		// Unschedule old cron jobs from previous versions (pre-v2.0)
		wp_clear_scheduled_hook( 'fictop_daily_sync_anonymous_likes' );
		wp_unschedule_hook( 'fictop_build_chapter_text_index' );
		wp_clear_scheduled_hook( 'fictop_cleanup_old_notifications' );
		wp_clear_scheduled_hook( 'fictop_cleanup_old_notifications_continue' );
		wp_clear_scheduled_hook( 'fictop_cleanup_transients' );
		wp_clear_scheduled_hook( 'fictop_cleanup_transients_continue' );
		wp_clear_scheduled_hook( 'fictop_anonymize_old_data_continue' );
		wp_clear_scheduled_hook( 'fictop_cleanup_orphaned_media_continue' );
		wp_clear_scheduled_hook( 'fictop_auto_transition_story_statuses_continue' );
		wp_unschedule_hook( 'fictop_auto_feature_stories' );
		wp_unschedule_hook( 'fictop_cleanup_expired_redirects' );
		wp_unschedule_hook( 'fictop_announce_to_followers' );
		wp_unschedule_hook( 'fictop_send_email_batch' );
		wp_unschedule_hook( 'fictop_process_email_queue' );
		wp_unschedule_hook( 'fictop_retry_failed_emails' );

		// Exported files have email addresses, and nothing deletes them later
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-transfer-files.php';
		Fictop_Transfer_Files::delete_old_files( 0 );

		// Remove activation flag
		delete_option( 'fictop_activated' );
	}
}
