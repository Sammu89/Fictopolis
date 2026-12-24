<?php
/**
 * Admin Class
 *
 * Handles all WordPress admin interface functionality for the Fanfiction Manager plugin.
 *
 * @package FanfictionManager
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Admin
 *
 * Main admin class that handles WordPress admin interface functionality.
 *
 * @since 1.0.0
 */
class Fanfic_Admin {

	/**
	 * Initialize the admin class
	 *
	 * Sets up WordPress hooks for admin functionality.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_admin_menu' ) );
		add_action( 'admin_menu', array( __CLASS__, 'limit_fanfic_staff_admin_menu' ), 999 );
		add_action( 'admin_init', array( __CLASS__, 'restrict_fanfic_staff_admin_pages' ), 1 );
		add_action( 'all_admin_notices', array( __CLASS__, 'render_moderation_admin_notice' ), 1 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'admin_footer', array( __CLASS__, 'add_external_link_target_blank' ) );
	}

	/**
	 * Check if current user should be limited to fanfiction menu only.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function is_limited_fanfic_staff_user() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$current_user = wp_get_current_user();
		$roles = (array) $current_user->roles;

		// WordPress administrators keep full wp-admin access.
		if ( in_array( 'administrator', $roles, true ) ) {
			return false;
		}

		return in_array( 'fanfiction_moderator', $roles, true ) || in_array( 'fanfiction_admin', $roles, true );
	}

	/**
	 * Add admin menu items
	 *
	 * Registers the Fanfiction top-level menu and all submenu pages.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function add_admin_menu() {
		// Don't register admin menus if Pretty Permalinks are disabled
		if ( Fanfic_Permalinks_Check::should_disable_plugin() ) {
			return;
		}

		// Hide the admin menu until the setup wizard is completed.
		if ( ! Fanfic_Wizard::is_completed() ) {
			return;
		}

		// Add top-level menu
		add_menu_page(
			__( 'Fanfiction', 'fanfiction-manager' ),
			__( 'Fanfiction', 'fanfiction-manager' ),
			'moderate_fanfiction',
			'fanfiction-manager',
			array( __CLASS__, 'render_stories_page' ),
			'dashicons-book',
			30
		);

		// Add Stories submenu (replaces the default first submenu) - renamed to "Story list"
		add_submenu_page(
			'fanfiction-manager',
			__( 'Story list', 'fanfiction-manager' ),
			__( 'Story list', 'fanfiction-manager' ),
			'moderate_fanfiction',
			'fanfiction-manager',
			array( __CLASS__, 'render_stories_page' )
		);

		// Add Settings submenu
		add_submenu_page(
			'fanfiction-manager',
			__( 'Settings', 'fanfiction-manager' ),
			__( 'Settings', 'fanfiction-manager' ),
			'manage_options',
			'fanfiction-settings',
			array( __CLASS__, 'render_settings_page' )
		);

		// Add Layout submenu
		add_submenu_page(
			'fanfiction-manager',
			__( 'Layout', 'fanfiction-manager' ),
			__( 'Layout', 'fanfiction-manager' ),
			'manage_options',
			'fanfiction-layout',
			array( __CLASS__, 'render_layout_page' )
		);

		// Add Users submenu
		add_submenu_page(
			'fanfiction-manager',
			__( 'Users', 'fanfiction-manager' ),
			__( 'Users', 'fanfiction-manager' ),
			'moderate_fanfiction',
			'fanfiction-users',
			array( __CLASS__, 'render_users_page' )
		);

		// Add Taxonomies submenu
		add_submenu_page(
			'fanfiction-manager',
			__( 'Taxonomies', 'fanfiction-manager' ),
			__( 'Taxonomies', 'fanfiction-manager' ),
			'manage_options',
			'fanfiction-taxonomies',
			array( __CLASS__, 'render_taxonomies_page' )
		);

		// Note: Fandoms menu item removed - now accessed via Taxonomies > Fandoms tab
		// Note: URL Name Rules menu item removed - now accessed via Settings > URL Name tab

		// Add Moderation submenu
		add_submenu_page(
			'fanfiction-manager',
			__( 'Moderation', 'fanfiction-manager' ),
			__( 'Moderation', 'fanfiction-manager' ),
			'moderate_fanfiction',
			'fanfiction-moderation',
			array( __CLASS__, 'render_moderation_page' )
		);

		// Add Documentation submenu
		add_submenu_page(
			'fanfiction-manager',
			__( 'Documentation', 'fanfiction-manager' ),
			__( 'Documentation', 'fanfiction-manager' ),
			'manage_options',
			'fanfiction-docs',
			array( __CLASS__, 'render_docs_page' )
		);

		// Add My Dashboard submenu (links to frontend dashboard - opens in new tab)
		$dashboard_url = fanfic_get_dashboard_url();
		if ( $dashboard_url ) {
			add_submenu_page(
				'fanfiction-manager',
				__( 'My Dashboard', 'fanfiction-manager' ),
				__( 'My Dashboard', 'fanfiction-manager' ),
				'read',
				$dashboard_url,
				''
			);
		}

		// Add My Profile submenu (links to frontend profile page - opens in new tab)
		$current_user = wp_get_current_user();
		if ( $current_user && $current_user->ID ) {
			$profile_url = fanfic_get_user_profile_url( $current_user->ID );
			if ( $profile_url ) {
				add_submenu_page(
					'fanfiction-manager',
					__( 'My Profile', 'fanfiction-manager' ),
					__( 'My Profile', 'fanfiction-manager' ),
					'read',
					$profile_url,
					''
				);
			}
		}
	}

	/**
	 * Hide non-fanfiction WP admin menus for fanfiction staff users.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function limit_fanfic_staff_admin_menu() {
		if ( ! self::is_limited_fanfic_staff_user() ) {
			return;
		}

		$menus_to_remove = array(
			'index.php',                    // Dashboard
			'edit.php',                     // Posts (Articles)
			'upload.php',                   // Media
			'edit.php?post_type=page',      // Pages
			'edit-comments.php',            // Comments
			'profile.php',                  // Profile
			'tools.php',                    // Tools
			'users.php',                    // Users
			'plugins.php',                  // Plugins
			'themes.php',                   // Appearance
			'options-general.php',          // Settings
		);

		foreach ( $menus_to_remove as $menu_slug ) {
			remove_menu_page( $menu_slug );
		}
	}

	/**
	 * Block direct access to non-fanfiction wp-admin pages for fanfiction staff users.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function restrict_fanfic_staff_admin_pages() {
		if ( ! self::is_limited_fanfic_staff_user() ) {
			return;
		}

		if ( wp_doing_ajax() ) {
			return;
		}

		global $pagenow;
		$pagenow = is_string( $pagenow ) ? $pagenow : '';

		// Allow the fanfiction admin pages only.
		if ( 'admin.php' === $pagenow ) {
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			if ( 0 === strpos( $page, 'fanfiction' ) || 0 === strpos( $page, 'fanfic-' ) ) {
				return;
			}
		}

		$redirect_url = admin_url( 'admin.php?page=fanfiction-manager' );
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Open the submenu links that leave the admin area in a new tab.
	 *
	 * WordPress has no option for this in its menu functions.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function add_external_link_target_blank() {
		wp_print_inline_script_tag(
			"document.querySelectorAll( '#toplevel_page_fanfiction-manager .wp-submenu a' ).forEach( function( link ) { if ( -1 === link.href.indexOf( '/wp-admin/' ) ) { link.target = '_blank'; link.rel = 'noopener noreferrer'; } } );"
		);
	}

	/**
	 * Enqueue admin assets
	 *
	 * Loads CSS and JavaScript files for admin pages.
	 *
	 * @since 1.0.0
	 * @param string $hook The current admin page hook.
	 * @return void
	 */
	public static function enqueue_admin_assets( $hook ) {
		// Only load on fanfiction admin pages
		if ( strpos( $hook, 'fanfiction' ) === false ) {
			return;
		}

		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fanfiction' ) ) {
			return;
		}

		$admin_css_file    = FANFIC_PLUGIN_DIR . 'assets/css/fanfiction-admin.css';
		$admin_css_version = file_exists( $admin_css_file ) ? (string) filemtime( $admin_css_file ) : FANFIC_VERSION;

		// Enqueue admin CSS
		wp_enqueue_style(
			'fanfiction-admin',
			FANFIC_PLUGIN_URL . 'assets/css/fanfiction-admin.css',
			array(),
			$admin_css_version,
			'all'
		);

		if ( strpos( $hook, 'fanfiction-settings' ) !== false ) {
			wp_enqueue_style( 'fanfic-url-config', FANFIC_PLUGIN_URL . 'assets/css/fanfic-url-config.css', array(), FANFIC_VERSION );
		}

		// Enqueue admin JavaScript
		$script_deps = array( 'jquery' );
		wp_enqueue_script(
			'fanfiction-admin',
			FANFIC_PLUGIN_URL . 'assets/js/fanfiction-admin.js',
			$script_deps,
			FANFIC_VERSION,
			true
		);
		wp_set_script_translations( 'fanfiction-admin', 'fanfiction-manager', FANFIC_PLUGIN_DIR . 'languages' );

		// Prepare localization data
		$localize_data = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'fanfic_ajax_nonce' ),
			'strings' => array(
				'confirmUnblock'      => __( 'Unblock this restricted item?', 'fanfiction-manager' ),
				'confirmDelete'       => __( 'Delete this moderation message?', 'fanfiction-manager' ),
				'actionSuccess'       => __( 'Action completed successfully.', 'fanfiction-manager' ),
				'actionError'         => __( 'An error occurred. Please try again.', 'fanfiction-manager' ),
				'unblockLabel'        => __( 'Unblock', 'fanfiction-manager' ),
				'ignoreLabel'         => __( 'Ignore', 'fanfiction-manager' ),
				'deleteLabel'         => __( 'Delete', 'fanfiction-manager' ),
				'reviewChangesLabel'  => __( 'Review modifications', 'fanfiction-manager' ),
				'hideReviewLabel'     => __( 'Hide review', 'fanfiction-manager' ),
				'reviewLoading'       => __( 'Loading review...', 'fanfiction-manager' ),
				'authorMessageTitle'  => __( 'Author Message', 'fanfiction-manager' ),
				'authorMessageLabel'  => __( 'Message', 'fanfiction-manager' ),
				'threadLoading'       => __( 'Loading conversation...', 'fanfiction-manager' ),
				'threadEmpty'         => __( 'No messages in this conversation yet.', 'fanfiction-manager' ),
				'threadReplyLabel'    => __( 'Reply to Author', 'fanfiction-manager' ),
				'threadReplySend'     => __( 'Send Reply', 'fanfiction-manager' ),
				'threadReplySending'  => __( 'Sending...', 'fanfiction-manager' ),
				'threadReplyEmpty'    => __( 'Please enter a reply before sending.', 'fanfiction-manager' ),
				'threadReplySent'     => __( 'Reply sent successfully.', 'fanfiction-manager' ),
				'messagePromptTitle'  => __( 'Before continuing, add moderator notes for:', 'fanfiction-manager' ),
				'confirmActionPrefix' => __( 'Confirm', 'fanfiction-manager' ),
				'unblockPromptLabel'  => __( 'Unblock', 'fanfiction-manager' ),
				'ignorePromptLabel'   => __( 'Ignore', 'fanfiction-manager' ),
				'statusIgnored'       => __( 'Ignored', 'fanfiction-manager' ),
				'statusResolved'      => __( 'Resolved', 'fanfiction-manager' ),
				'chatClosedLabel'     => __( 'Chat closed', 'fanfiction-manager' ),
				'alreadyUnblockedNote'=> __( 'This target is already unblocked. Unblock is unavailable, but the message remains for review.', 'fanfiction-manager' ),
				'banUserTitle'        => __( 'Suspend User', 'fanfiction-manager' ),
				'banUserDescription'  => __( 'Choose a suspension reason before confirming. This reason will be shown to the author.', 'fanfiction-manager' ),
				'banReasonLabel'      => __( 'Suspension reason', 'fanfiction-manager' ),
				'banReasonTextLabel'  => __( 'Additional details', 'fanfiction-manager' ),
				'banReasonPlaceholder'=> __( 'Add optional context for the user.', 'fanfiction-manager' ),
				'banReasonRequired'   => __( 'Please choose a suspension reason.', 'fanfiction-manager' ),
				'banConfirm'          => __( 'Suspend User', 'fanfiction-manager' ),
				'banCancel'           => __( 'Cancel', 'fanfiction-manager' ),
				'banSubmitting'       => __( 'Suspending...', 'fanfiction-manager' ),
				'reportMessageTitle'  => __( 'Report Message', 'fanfiction-manager' ),
				'reportMessageEmpty'  => __( 'This report does not include a message.', 'fanfiction-manager' ),
				'reportLoading'       => __( 'Loading message...', 'fanfiction-manager' ),
				'reportBlockSubmitting'=> __( 'Blocking...', 'fanfiction-manager' ),
				'reportDismissConfirm'=> __( 'Dismiss this report?', 'fanfiction-manager' ),
				'reportDeleteConfirm' => __( 'Delete this report?', 'fanfiction-manager' ),
				'reportCommentBlockConfirm' => __( 'Block this reported comment?', 'fanfiction-manager' ),
				'blacklistReporterConfirm' => __( 'Blacklist this reporter? They will no longer be able to submit reports.', 'fanfiction-manager' ),
				'blacklistMessageSenderConfirm' => __( 'Blacklist this author? They will no longer be able to send moderation messages.', 'fanfiction-manager' ),
				'unblacklistConfirm' => __( 'Remove this blacklist entry?', 'fanfiction-manager' ),
				'unblockConfirm' => __( 'Unblock this content?', 'fanfiction-manager' ),
				'blacklistSuccess' => __( 'Blacklist updated successfully.', 'fanfiction-manager' ),
				'unblacklistSuccess' => __( 'Blacklist entry removed successfully.', 'fanfiction-manager' ),
				'endChatLabel'      => __( 'End Chat', 'fanfiction-manager' ),
				'enableChatLabel'   => __( 'Enable Chat', 'fanfiction-manager' ),
				'confirmEndChat'    => __( 'End the chat for this item? The author will no longer be able to send messages about it.', 'fanfiction-manager' ),
			),
		);

		if ( function_exists( 'fanfic_get_suspension_reason_labels' ) ) {
			$localize_data['suspensionReasons'] = fanfic_get_suspension_reason_labels();
		}

		// Add moderation-specific nonce if on moderation page
		if ( strpos( $hook, 'fanfiction-moderation' ) !== false ) {
			$localize_data['moderationNonce'] = wp_create_nonce( 'fanfic_moderation_action' );
		}

		// Localize script with data
		wp_localize_script(
			'fanfiction-admin',
			'fanfictionAdmin',
			$localize_data
		);
	}

	/**
	 * Render Stories page
	 *
	 * Displays the list of all fanfiction stories.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_stories_page() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fanfiction' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		// Create instance of list table
		$stories_table = new Fanfic_Stories_Table();
		$stories_table->prepare_items();
		Fanfic_Stories_Table::display_notices();

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<a href="<?php echo esc_url( fanfic_get_create_story_url() ); ?>" class="page-title-action"><?php esc_html_e( 'Add Story', 'fanfiction-manager' ); ?></a>

			<hr class="wp-header-end">

			<form method="get">
				<input type="hidden" name="page" value="fanfiction-manager" />
				<?php
				$stories_table->search_box( __( 'Search Stories', 'fanfiction-manager' ), 'story' );
				$stories_table->display();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render Settings page
	 *
	 * Displays the settings page with tabs: General, URL Name, Stats and Status, Cache, Import / Export, Logs.
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Reorganized tabs - moved Email Templates, Page Templates, Custom CSS to Layout page.
	 * @return void
	 */
	public static function render_settings_page() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		// Get current tab with validation
		$allowed_tabs = array( 'general', 'url-name', 'stats-status', 'cache', 'import-export', 'logs' );
		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
		$current_tab = in_array( $current_tab, $allowed_tabs, true ) ? $current_tab : 'general';

		// Display admin notices
		Fanfic_Settings::display_admin_notices();

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper">
				<a href="?page=fanfiction-settings&tab=general" class="nav-tab <?php echo $current_tab === 'general' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'General', 'fanfiction-manager' ); ?>
				</a>
				<a href="?page=fanfiction-settings&tab=url-name" class="nav-tab <?php echo $current_tab === 'url-name' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'URL Name', 'fanfiction-manager' ); ?>
				</a>
				<a href="?page=fanfiction-settings&tab=stats-status" class="nav-tab <?php echo $current_tab === 'stats-status' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Stats and Status', 'fanfiction-manager' ); ?>
				</a>
				<a href="?page=fanfiction-settings&tab=cache" class="nav-tab <?php echo $current_tab === 'cache' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Cache', 'fanfiction-manager' ); ?>
				</a>
				<a href="?page=fanfiction-settings&tab=import-export" class="nav-tab <?php echo $current_tab === 'import-export' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Import / Export', 'fanfiction-manager' ); ?>
				</a>
				<a href="?page=fanfiction-settings&tab=logs" class="nav-tab <?php echo $current_tab === 'logs' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Logs', 'fanfiction-manager' ); ?>
				</a>
			</nav>

			<div class="tab-content">
				<?php
				switch ( $current_tab ) {
					case 'url-name':
						Fanfic_URL_Config::render();
						break;
					case 'stats-status':
						Fanfic_Settings::render_dashboard_tab();
						Fanfic_Settings::render_homepage_diagnostics_tab();
						break;
					case 'cache':
						if ( class_exists( 'Fanfic_Cache_Admin' ) ) {
							Fanfic_Cache_Admin::render_cache_management();
						}
						break;
					case 'import-export':
						Fanfic_Export_Import_Admin::render_page();
						break;
					case 'logs':
						Fanfic_Settings::render_logs_tab();
						break;
					case 'general':
					default:
						Fanfic_Settings::render_general_settings_tab();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Layout page
	 *
	 * Displays the page template and layout settings with tabs:
	 * General, Page Templates, Email Templates, Custom CSS.
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Added tabs for Page Templates, Email Templates, Custom CSS.
	 * @return void
	 */
	public static function render_layout_page() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		// Get current tab with validation
		$allowed_tabs = array( 'general', 'page-templates', 'email-templates', 'custom-css' );
		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
		$current_tab = in_array( $current_tab, $allowed_tabs, true ) ? $current_tab : 'general';

		// Display admin notices
		Fanfic_Settings::display_admin_notices();

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper">
				<a href="?page=fanfiction-layout&tab=general" class="nav-tab <?php echo $current_tab === 'general' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'General', 'fanfiction-manager' ); ?>
				</a>
				<a href="?page=fanfiction-layout&tab=page-templates" class="nav-tab <?php echo $current_tab === 'page-templates' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Page Templates', 'fanfiction-manager' ); ?>
				</a>
				<a href="?page=fanfiction-layout&tab=email-templates" class="nav-tab <?php echo $current_tab === 'email-templates' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Email Templates', 'fanfiction-manager' ); ?>
				</a>
				<a href="?page=fanfiction-layout&tab=custom-css" class="nav-tab <?php echo $current_tab === 'custom-css' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Custom CSS', 'fanfiction-manager' ); ?>
				</a>
			</nav>

			<div class="tab-content">
				<?php
				switch ( $current_tab ) {
					case 'page-templates':
						Fanfic_Settings::render_page_templates_tab();
						break;
					case 'email-templates':
						Fanfic_Settings::render_email_templates_tab();
						break;
					case 'custom-css':
						Fanfic_Settings::render_custom_css_tab();
						break;
					case 'general':
					default:
						self::render_layout_general_tab();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Layout General tab
	 *
	 * Displays the general layout settings (sidebar, breadcrumbs, content width).
	 *
	 * @since 1.2.0
	 * @return void
	 */
	private static function render_layout_general_tab() {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fanfic_save_layout_settings">
			<?php wp_nonce_field( 'fanfic_save_layout_settings_nonce', 'fanfic_layout_settings_nonce' ); ?>

			<!-- Appearance -->
			<?php $appearance = Fanfic_Appearance::get(); ?>
			<h2><?php esc_html_e( 'Appearance', 'fanfiction-manager' ); ?></h2>
			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="fanfic_appearance_color"><?php esc_html_e( 'Main colour', 'fanfiction-manager' ); ?></label>
						</th>
						<td>
							<input type="color" id="fanfic_appearance_color" name="fanfic_appearance[color]" value="<?php echo esc_attr( $appearance['color'] ); ?>">
							<p class="description"><?php esc_html_e( 'Used in buttons, links and the top of each story. The text on it turns white or dark by itself, so that it can always be read.', 'fanfiction-manager' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="fanfic_appearance_background"><?php esc_html_e( 'Background', 'fanfiction-manager' ); ?></label>
						</th>
						<td>
							<select id="fanfic_appearance_background" name="fanfic_appearance[background]">
								<?php foreach ( Fanfic_Appearance::get_backgrounds() as $key => $option ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $appearance['background'], $key ); ?>><?php echo esc_html( $option ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="fanfic_appearance_font"><?php esc_html_e( 'Font', 'fanfiction-manager' ); ?></label>
						</th>
						<td>
							<select id="fanfic_appearance_font" name="fanfic_appearance[font]">
								<?php foreach ( Fanfic_Appearance::get_fonts() as $key => $option ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $appearance['font'], $key ); ?>><?php echo esc_html( $option['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( "The plugin's fonts are served by this site, not by Google.", 'fanfiction-manager' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="fanfic_appearance_corners"><?php esc_html_e( 'Corners', 'fanfiction-manager' ); ?></label>
						</th>
						<td>
							<select id="fanfic_appearance_corners" name="fanfic_appearance[corners]">
								<?php foreach ( Fanfic_Appearance::get_corners() as $key => $option ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $appearance['corners'], $key ); ?>><?php echo esc_html( $option['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</tbody>
			</table>

			<!-- Layouts -->
			<h2 id="fanfic-layouts"><?php esc_html_e( 'Layouts', 'fanfiction-manager' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Choose how each page looks. The colours, the font and the information that you choose apply to all the layouts.', 'fanfiction-manager' ); ?></p>
			<table class="form-table" role="presentation">
				<tbody>
					<?php foreach ( Fanfic_Layouts::get_pages() as $page_key => $layout_page ) : ?>
						<?php
						$layouts = $layout_page['layouts'];
						if ( Fanfic_Layouts::has_custom_template( $page_key ) ) {
							$layouts['custom'] = array(
								'label'       => __( 'Custom', 'fanfiction-manager' ),
								'description' => __( 'Your version, from the Page Templates tab.', 'fanfiction-manager' ),
							);
						}
						?>
						<tr>
							<th scope="row"><?php echo esc_html( $layout_page['label'] ); ?></th>
							<td>
								<fieldset class="fanfic-layouts">
									<legend class="screen-reader-text"><?php echo esc_html( $layout_page['label'] ); ?></legend>
									<?php foreach ( $layouts as $layout_key => $layout ) : ?>
										<label>
											<input type="radio" name="fanfic_layouts[<?php echo esc_attr( $page_key ); ?>]" value="<?php echo esc_attr( $layout_key ); ?>" <?php checked( Fanfic_Layouts::get( $page_key ), $layout_key ); ?>>
											<span class="fanfic-layout-picture fanfic-layout-picture--<?php echo esc_attr( $layout_key ); ?>" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span>
											<strong><?php echo esc_html( $layout['label'] ); ?></strong>
											<span class="description"><?php echo esc_html( $layout['description'] ); ?></span>
										</label>
									<?php endforeach; ?>
								</fieldset>
								<?php if ( '' !== $layout_page['description'] ) : ?>
									<p class="description"><?php echo esc_html( $layout_page['description'] ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<!-- Home page -->
			<?php
			$home    = Fanfic_Home::get();
			$welcome = Fanfic_Home::get_default_welcome();
			$blocks  = Fanfic_Home::get_blocks();
			?>
			<h2 id="fanfic-home"><?php esc_html_e( 'Home page', 'fanfiction-manager' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Choose the blocks of the home page and their order. A block with nothing to show stays hidden.', 'fanfiction-manager' ); ?>
			</p>
			<?php if ( ! Fanfic_Home::is_in_main_page() ) : ?>
				<div class="notice notice-info inline">
					<p><?php esc_html_e( 'The home page of this site has other content, so these blocks do not show yet.', 'fanfiction-manager' ); ?></p>
					<p>
						<label>
							<input type="checkbox" name="fanfic_home[use]" value="1">
							<strong><?php esc_html_e( 'Use these blocks as the home page', 'fanfiction-manager' ); ?></strong>
						</label>
					</p>
					<p class="description"><?php esc_html_e( 'The blocks replace the content of the page. WordPress keeps the previous content in the revisions of the page.', 'fanfiction-manager' ); ?></p>
				</div>
			<?php endif; ?>
			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php esc_html_e( 'Home page blocks', 'fanfiction-manager' ); ?></th>
						<td>
							<ol class="fanfic-home-blocks">
								<?php foreach ( $home['blocks'] as $key => $enabled ) : ?>
									<li>
										<input type="hidden" name="fanfic_home[order][]" value="<?php echo esc_attr( $key ); ?>">
										<label>
											<input type="checkbox" name="fanfic_home[enabled][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $enabled ); ?>>
											<span>
												<strong><?php echo esc_html( $blocks[ $key ]['label'] ); ?></strong>
												<span class="description"><?php echo esc_html( $blocks[ $key ]['description'] ); ?></span>
											</span>
										</label>
										<?php /* translators: %s: name of a block of the home page */ ?>
										<button type="button" class="button" data-fanfic-move="up" aria-label="<?php echo esc_attr( sprintf( __( 'Move up: %s', 'fanfiction-manager' ), $blocks[ $key ]['label'] ) ); ?>">↑</button>
										<?php /* translators: %s: name of a block of the home page */ ?>
										<button type="button" class="button" data-fanfic-move="down" aria-label="<?php echo esc_attr( sprintf( __( 'Move down: %s', 'fanfiction-manager' ), $blocks[ $key ]['label'] ) ); ?>">↓</button>
									</li>
								<?php endforeach; ?>
							</ol>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="fanfic_home_welcome_title"><?php esc_html_e( 'Welcome title', 'fanfiction-manager' ); ?></label>
						</th>
						<td>
							<input type="text" id="fanfic_home_welcome_title" class="large-text" name="fanfic_home[welcome_title]" value="<?php echo esc_attr( $home['welcome_title'] ); ?>" placeholder="<?php echo esc_attr( $welcome['title'] ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="fanfic_home_welcome_text"><?php esc_html_e( 'Welcome text', 'fanfiction-manager' ); ?></label>
						</th>
						<td>
							<textarea id="fanfic_home_welcome_text" class="large-text" rows="3" name="fanfic_home[welcome_text]" placeholder="<?php echo esc_attr( $welcome['text'] ); ?>"><?php echo esc_textarea( $home['welcome_text'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Leave empty to use the default text.', 'fanfiction-manager' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>

			<!-- Menu -->
			<h2 id="fanfic-menu"><?php esc_html_e( 'Menu', 'fanfiction-manager' ); ?></h2>
			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="fanfic_menu_id"><?php esc_html_e( 'Add Fanfiction to a menu', 'fanfiction-manager' ); ?></label>
						</th>
						<td>
							<?php if ( Fanfic_Menu::get_available_menus() ) : ?>
								<?php Fanfic_Menu::render_menu_select( 0, 'fanfic-add-to-menu' ); ?>
								<p><button type="submit" class="button" form="fanfic-add-to-menu"><?php esc_html_e( 'Add to the menu', 'fanfiction-manager' ); ?></button></p>
							<?php elseif ( Fanfic_Menu::get_site_menus() ) : ?>
								<p><?php esc_html_e( 'All the menus of this site already have the Fanfiction items.', 'fanfiction-manager' ); ?></p>
							<?php else : ?>
								<p><?php esc_html_e( 'This site has no other menus. The theme can use the one that the plugin created, "Fanfiction Automatic Menu".', 'fanfiction-manager' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				</tbody>
			</table>

			<!-- Information on each page -->
			<h2 id="fanfic-display"><?php esc_html_e( 'Information on each page', 'fanfiction-manager' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Choose what readers see. Hidden information is not deleted.', 'fanfiction-manager' ); ?></p>
			<input type="hidden" name="fanfic_display[sent]" value="1">
			<table class="form-table" role="presentation">
				<tbody>
					<?php foreach ( Fanfic_Display::get_pages() as $page_key => $display_page ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $display_page['label'] ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php echo esc_html( $display_page['label'] ); ?></legend>
									<div class="fanfic-display-items">
										<?php foreach ( $display_page['items'] as $item_key => $item_label ) : ?>
											<label>
												<input type="checkbox" name="fanfic_display[<?php echo esc_attr( $page_key ); ?>][]" value="<?php echo esc_attr( $item_key ); ?>" <?php checked( Fanfic_Display::shows( $page_key, $item_key ) ); ?>>
												<?php echo esc_html( $item_label ); ?>
											</label>
										<?php endforeach; ?>
									</div>
								</fieldset>
								<p class="description"><?php echo esc_html( $display_page['description'] ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<!-- Page Template Layout Settings -->
			<h2><?php esc_html_e( 'Page Template & Layout Settings', 'fanfiction-manager' ); ?></h2>
			<p class="description" style="margin-bottom: 15px;">
				<?php esc_html_e( 'These settings control the layout and appearance of Fanfiction plugin pages. They are synchronized with the Customizer settings.', 'fanfiction-manager' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tbody>
					<!-- Show Sidebar -->
					<tr>
						<th scope="row">
							<label for="fanfic_show_sidebar"><?php esc_html_e( 'Show Sidebar on Fanfiction Pages', 'fanfiction-manager' ); ?></label>
						</th>
						<td>
							<?php $show_sidebar = get_option( 'fanfic_show_sidebar', '1' ); ?>
							<label>
								<input type="checkbox" id="fanfic_show_sidebar" name="fanfic_show_sidebar" value="1" <?php checked( '1', $show_sidebar ); ?>>
								<?php esc_html_e( 'Display the Fanfiction Sidebar widget area on plugin pages', 'fanfiction-manager' ); ?>
							</label>
							<p class="description">
								<?php
								printf(
									/* translators: %s: URL to widgets page */
									esc_html__( 'Manage sidebar widgets in %s', 'fanfiction-manager' ),
									'<a href="' . esc_url( admin_url( 'widgets.php' ) ) . '">' . esc_html__( 'Appearance → Widgets', 'fanfiction-manager' ) . '</a>'
								);
								?>
							</p>
						</td>
					</tr>

					<!-- Show Breadcrumbs -->
					<tr>
						<th scope="row">
							<label for="fanfic_show_breadcrumbs"><?php esc_html_e( 'Show Breadcrumbs', 'fanfiction-manager' ); ?></label>
						</th>
						<td>
							<?php $show_breadcrumbs = get_option( 'fanfic_show_breadcrumbs', '1' ); ?>
							<label>
								<input type="checkbox" id="fanfic_show_breadcrumbs" name="fanfic_show_breadcrumbs" value="1" <?php checked( '1', $show_breadcrumbs ); ?>>
								<?php esc_html_e( 'Display breadcrumb navigation on plugin pages', 'fanfiction-manager' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Breadcrumbs help users understand their location and navigate through the site hierarchy.', 'fanfiction-manager' ); ?>
							</p>
						</td>
					</tr>

					<!-- Content Width -->
					<tr>
						<th scope="row">
							<?php esc_html_e( 'Content Width', 'fanfiction-manager' ); ?>
						</th>
						<td>
							<?php
							$page_width = get_option( 'fanfic_page_width', '1200px' );
							$is_automatic = ( 'automatic' === $page_width );
							$custom_value = '';
							$custom_unit = 'px';

							if ( ! $is_automatic && preg_match( '/^(\d+)(px|%)$/', $page_width, $matches ) ) {
								$custom_value = $matches[1];
								$custom_unit = $matches[2];
							}
							?>

							<fieldset>
								<label style="display: block; margin-bottom: 10px;">
									<input type="radio" name="fanfic_page_width_mode" value="automatic" <?php checked( $is_automatic ); ?>>
									<?php esc_html_e( 'Automatic (adapt to theme)', 'fanfiction-manager' ); ?>
								</label>

								<label style="display: block; margin-bottom: 5px;">
									<input type="radio" name="fanfic_page_width_mode" value="custom" <?php checked( ! $is_automatic ); ?>>
									<?php esc_html_e( 'Custom width:', 'fanfiction-manager' ); ?>
								</label>

								<div style="margin-left: 25px;">
									<input type="number"
										id="fanfic_page_width_value"
										name="fanfic_page_width_value"
										value="<?php echo esc_attr( $custom_value ? $custom_value : '1200' ); ?>"
										min="1"
										style="width: 100px;">

									<select id="fanfic_page_width_unit" name="fanfic_page_width_unit" style="width: 70px;">
										<option value="px" <?php selected( $custom_unit, 'px' ); ?>>px</option>
										<option value="%" <?php selected( $custom_unit, '%' ); ?>>%</option>
									</select>
								</div>
							</fieldset>

							<p class="description">
								<?php esc_html_e( 'Automatic uses theme\'s default width. Custom width: pixels are responsive (max-width), percentages are exact proportions.', 'fanfiction-manager' ); ?>
							</p>
							<p class="description" style="margin-top: 8px; padding: 8px; background: #fff3cd; border-left: 3px solid #ffc107;">
								<strong><?php esc_html_e( 'Note:', 'fanfiction-manager' ); ?></strong>
								<?php esc_html_e( 'Custom width settings can work differently depending on your theme. Some themes apply their own container widths that may constrain the plugin content.', 'fanfiction-manager' ); ?>
							</p>
						</td>
					</tr>
				</tbody>
			</table>

			<p class="submit">
				<?php submit_button( __( 'Save Layout Settings', 'fanfiction-manager' ), 'primary', 'submit', false ); ?>
			</p>
		</form>
		<form id="fanfic-add-to-menu" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fanfic_add_to_menu">
			<?php wp_nonce_field( 'fanfic_add_to_menu' ); ?>
		</form>
		<?php
	}

	/**
	 * Render Users page
	 *
	 * Displays the list of fanfiction users with actions.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_users_page() {
		// Delegate to the Users admin class
		Fanfic_Users_Admin::render();
	}

	/**
	 * Render Taxonomies page
	 *
	 * Displays the interface to manage genres, status, and custom taxonomies.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_taxonomies_page() {
		// Delegate to the Taxonomies admin class
		Fanfic_Taxonomies_Admin::render();
	}

	/**
	 * Render Moderation Queue page
	 *
	 * Displays the moderation queue with reported content.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_moderation_page() {
		// Delegate to the Moderation class
		Fanfic_Moderation::render();
	}

	/**
	 * Get pending moderation counts for reports and author messages.
	 *
	 * @since 2.3.0
	 * @return array{reports:int,messages:int,total:int}
	 */
	private static function get_pending_moderation_counts() {
		global $wpdb;

		$counts = array(
			'reports'  => 0,
			'messages' => 0,
			'total'    => 0,
		);

		$reports_table = $wpdb->prefix . 'fanfic_reports';
		if ( Fanfic_Database_Setup::table_exists( $reports_table ) ) {
			$counts['reports'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$reports_table} WHERE status = %s", 'pending' ) );
		}

		if ( class_exists( 'Fanfic_Moderation_Messages' ) ) {
			$counts['messages'] = method_exists( 'Fanfic_Moderation_Messages', 'count_needing_moderator' )
				? (int) Fanfic_Moderation_Messages::count_needing_moderator()
				: (int) Fanfic_Moderation_Messages::count_messages( array( 'status' => 'unread' ) );
		}

		$counts['total'] = $counts['reports'] + $counts['messages'];
		return $counts;
	}

	/**
	 * Render a native WordPress admin notice when moderation attention is needed.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function render_moderation_admin_notice() {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fanfiction' ) ) {
			return;
		}

		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'fanfiction-moderation' === $current_page ) {
			return;
		}

		$counts = self::get_pending_moderation_counts();
		if ( $counts['total'] < 1 ) {
			return;
		}

		$moderation_url = admin_url( 'admin.php?page=fanfiction-moderation' );
		$summary_parts  = array();

		if ( $counts['reports'] > 0 ) {
			$summary_parts[] = sprintf(
				/* translators: %d: pending reports count. */
				_n( '%d pending report', '%d pending reports', absint( $counts['reports'] ), 'fanfiction-manager' ),
				absint( $counts['reports'] )
			);
		}

		if ( $counts['messages'] > 0 ) {
			$summary_parts[] = sprintf(
				/* translators: %d: unread moderation messages count. */
				_n( '%d unread message', '%d unread messages', absint( $counts['messages'] ), 'fanfiction-manager' ),
				absint( $counts['messages'] )
			);
		}

		$summary_text = 2 === count( $summary_parts )
			? sprintf( /* translators: 1: number of pending reports, 2: number of unread messages */ __( '%1$s and %2$s', 'fanfiction-manager' ), $summary_parts[0], $summary_parts[1] )
			: $summary_parts[0];
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Fanfiction Manager:', 'fanfiction-manager' ); ?></strong>
				<?php
				/* translators: %s: what is waiting, such as "2 pending reports and 1 unread message" */
				echo esc_html( sprintf( __( 'Waiting for moderation: %s.', 'fanfiction-manager' ), $summary_text ) );
				?>
				<a class="button button-primary" href="<?php echo esc_url( $moderation_url ); ?>"><?php esc_html_e( 'Open Moderation', 'fanfiction-manager' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Render the Documentation admin page.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function render_docs_page() {
		Fanfic_Docs_Admin::render_page();
	}
}
