<?php
/**
 * Admin Class
 *
 * Handles all WordPress admin interface functionality for the Fictopolis plugin.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Admin
 *
 * Main admin class that handles WordPress admin interface functionality.
 *
 * @since 1.0.0
 */
class Fictop_Admin {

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
		add_action( 'admin_menu', array( __CLASS__, 'limit_fictop_staff_admin_menu' ), 999 );
		add_action( 'admin_init', array( __CLASS__, 'restrict_fictop_staff_admin_pages' ), 1 );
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
	private static function is_limited_fictop_staff_user() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$current_user = wp_get_current_user();
		$roles = (array) $current_user->roles;

		// WordPress administrators keep full wp-admin access.
		if ( in_array( 'administrator', $roles, true ) ) {
			return false;
		}

		// Editors of the site keep their own screens when they also moderate stories.
		if ( array_filter( $roles, array( 'Fictop_Roles_Caps', 'is_site_staff_role' ) ) ) {
			return false;
		}

		return in_array( 'fictopolis_moderator', $roles, true ) || in_array( 'fictopolis_admin', $roles, true );
	}

	/**
	 * Add admin menu items
	 *
	 * Registers the Fictopolis top-level menu and all submenu pages.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function add_admin_menu() {
		// Don't register admin menus if Pretty Permalinks are disabled
		if ( Fictop_Permalinks_Check::should_disable_plugin() ) {
			return;
		}

		// Hide the admin menu until the setup wizard is completed.
		if ( ! Fictop_Wizard::is_completed() ) {
			return;
		}

		add_menu_page(
			'Fictopolis',
			'Fictopolis',
			'moderate_fictopolis',
			'fictopolis',
			array( 'Fictop_Start_Admin', 'render' ),
			'dashicons-book',
			30
		);

		$is_individual = Fictop_Individual_Mode::is_active();
		$reports_label = __( 'Reports', 'fictopolis' );
		$pending       = $is_individual ? 0 : self::get_pending_moderation_counts()['total'];
		if ( $pending ) {
			$reports_label .= ' <span class="awaiting-mod">' . esc_html( number_format_i18n( $pending ) ) . '</span>';
		}

		add_submenu_page( 'fictopolis', __( 'Home', 'fictopolis' ), __( 'Home', 'fictopolis' ), 'moderate_fictopolis', 'fictopolis', array( 'Fictop_Start_Admin', 'render' ) );
		add_submenu_page( 'fictopolis', __( 'Stories', 'fictopolis' ), __( 'Stories', 'fictopolis' ), 'moderate_fictopolis', 'fictopolis-stories', array( __CLASS__, 'render_stories_page' ) );
		add_submenu_page( 'fictopolis', __( 'Categories', 'fictopolis' ), __( 'Categories', 'fictopolis' ), 'manage_fictopolis_settings', 'fictopolis-taxonomies', array( __CLASS__, 'render_taxonomies_page' ) );
		if ( ! $is_individual ) {
			add_submenu_page( 'fictopolis', __( 'Members', 'fictopolis' ), __( 'Members', 'fictopolis' ), 'moderate_fictopolis', 'fictopolis-users', array( __CLASS__, 'render_users_page' ) );
			add_submenu_page( 'fictopolis', __( 'Reports', 'fictopolis' ), $reports_label, 'moderate_fictopolis', 'fictopolis-moderation', array( __CLASS__, 'render_moderation_page' ) );
		}
		add_submenu_page( 'fictopolis', __( 'Appearance', 'fictopolis' ), __( 'Appearance', 'fictopolis' ), 'manage_fictopolis_settings', 'fictopolis-layout', array( __CLASS__, 'render_layout_page' ) );
		add_submenu_page( 'fictopolis', __( 'Settings', 'fictopolis' ), __( 'Settings', 'fictopolis' ), 'manage_fictopolis_settings', 'fictopolis-settings', array( __CLASS__, 'render_settings_page' ) );
		add_submenu_page( 'fictopolis', __( 'Help', 'fictopolis' ), __( 'Help', 'fictopolis' ), 'manage_fictopolis_settings', 'fictopolis-docs', array( __CLASS__, 'render_docs_page' ) );

		// Add My Dashboard submenu (links to frontend dashboard - opens in new tab)
		$dashboard_url = fictop_get_dashboard_url();
		if ( $dashboard_url ) {
			add_submenu_page(
				'fictopolis',
				__( 'My Dashboard', 'fictopolis' ),
				__( 'My Dashboard', 'fictopolis' ),
				'read',
				$dashboard_url,
				''
			);
		}

		// Add My Profile submenu (links to frontend profile page - opens in new tab)
		$current_user = wp_get_current_user();
		if ( $current_user && $current_user->ID ) {
			$profile_url = fictop_get_user_profile_url( $current_user->ID );
			if ( $profile_url ) {
				add_submenu_page(
					'fictopolis',
					__( 'My Profile', 'fictopolis' ),
					__( 'My Profile', 'fictopolis' ),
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
	public static function limit_fictop_staff_admin_menu() {
		if ( ! self::is_limited_fictop_staff_user() ) {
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
	public static function restrict_fictop_staff_admin_pages() {
		if ( ! self::is_limited_fictop_staff_user() ) {
			return;
		}

		if ( wp_doing_ajax() ) {
			return;
		}

		global $pagenow;
		$pagenow = is_string( $pagenow ) ? $pagenow : '';

		// Form handlers and the comparison of story revisions check the permissions themselves.
		if ( in_array( $pagenow, array( 'admin-post.php', 'revision.php' ), true ) ) {
			return;
		}

		// Genres and statuses are managed in the WordPress screens for terms, which check the permissions themselves.
		$taxonomy = isset( $_REQUEST['taxonomy'] ) ? sanitize_key( wp_unslash( $_REQUEST['taxonomy'] ) ) : '';
		if ( in_array( $pagenow, array( 'edit-tags.php', 'term.php' ), true ) && in_array( $taxonomy, array( 'fictopolis_genre', 'fictopolis_status' ), true ) ) {
			return;
		}

		// Allow the fanfiction admin pages only.
		if ( 'admin.php' === $pagenow ) {
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			if ( 0 === strpos( $page, 'fictopolis' ) || 0 === strpos( $page, 'fictop-' ) ) {
				return;
			}
		}

		$redirect_url = admin_url( 'admin.php?page=fictopolis' );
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
			"document.querySelectorAll( '#toplevel_page_fictopolis .wp-submenu a' ).forEach( function( link ) { if ( -1 === link.href.indexOf( '/wp-admin/' ) ) { link.target = '_blank'; link.rel = 'noopener noreferrer'; } } );"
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
		if ( strpos( $hook, 'fictopolis' ) === false ) {
			return;
		}

		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			return;
		}

		$admin_css_file    = FICTOP_PLUGIN_DIR . 'assets/css/fictopolis-admin.css';
		$admin_css_version = file_exists( $admin_css_file ) ? (string) filemtime( $admin_css_file ) : FICTOP_VERSION;

		// Enqueue admin CSS
		wp_enqueue_style(
			'fictopolis-admin',
			FICTOP_PLUGIN_URL . 'assets/css/fictopolis-admin.css',
			array(),
			$admin_css_version,
			'all'
		);

		// Enqueue admin JavaScript
		$script_deps = array( 'jquery' );
		wp_enqueue_script(
			'fictopolis-admin',
			FICTOP_PLUGIN_URL . 'assets/js/fictopolis-admin.js',
			$script_deps,
			FICTOP_VERSION,
			true
		);
		wp_set_script_translations( 'fictopolis-admin', 'fictopolis', FICTOP_PLUGIN_DIR . 'languages' );

		// Prepare localization data
		$localize_data = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'fictop_ajax_nonce' ),
			'strings' => array(
				'confirmUnblock'      => __( 'Unblock this restricted item?', 'fictopolis' ),
				'confirmDelete'       => __( 'Delete this moderation message?', 'fictopolis' ),
				'actionSuccess'       => __( 'Action completed successfully.', 'fictopolis' ),
				'actionError'         => __( 'An error occurred. Please try again.', 'fictopolis' ),
				'unblockLabel'        => __( 'Unblock', 'fictopolis' ),
				'ignoreLabel'         => __( 'Ignore', 'fictopolis' ),
				'deleteLabel'         => __( 'Delete', 'fictopolis' ),
				'reviewChangesLabel'  => __( 'Review modifications', 'fictopolis' ),
				'hideReviewLabel'     => __( 'Hide review', 'fictopolis' ),
				'reviewLoading'       => __( 'Loading review...', 'fictopolis' ),
				'authorMessageTitle'  => __( 'Author Message', 'fictopolis' ),
				'authorMessageLabel'  => __( 'Message', 'fictopolis' ),
				'threadLoading'       => __( 'Loading conversation...', 'fictopolis' ),
				'threadEmpty'         => __( 'No messages in this conversation yet.', 'fictopolis' ),
				'threadReplyLabel'    => __( 'Reply to Author', 'fictopolis' ),
				'threadReplySend'     => __( 'Send Reply', 'fictopolis' ),
				'threadReplySending'  => __( 'Sending...', 'fictopolis' ),
				'threadReplyEmpty'    => __( 'Please enter a reply before sending.', 'fictopolis' ),
				'threadReplySent'     => __( 'Reply sent successfully.', 'fictopolis' ),
				'messagePromptTitle'  => __( 'Before continuing, add moderator notes for:', 'fictopolis' ),
				'confirmActionPrefix' => __( 'Confirm', 'fictopolis' ),
				'unblockPromptLabel'  => __( 'Unblock', 'fictopolis' ),
				'ignorePromptLabel'   => __( 'Ignore', 'fictopolis' ),
				'statusIgnored'       => __( 'Ignored', 'fictopolis' ),
				'statusResolved'      => __( 'Resolved', 'fictopolis' ),
				'chatClosedLabel'     => __( 'Chat closed', 'fictopolis' ),
				'alreadyUnblockedNote'=> __( 'This target is already unblocked. Unblock is unavailable, but the message remains for review.', 'fictopolis' ),
				'banUserTitle'        => __( 'Suspend User', 'fictopolis' ),
				'banUserDescription'  => __( 'Choose a suspension reason before confirming. This reason will be shown to the author.', 'fictopolis' ),
				'banReasonLabel'      => __( 'Suspension reason', 'fictopolis' ),
				'banReasonTextLabel'  => __( 'Additional details', 'fictopolis' ),
				'banReasonPlaceholder'=> __( 'Add optional context for the user.', 'fictopolis' ),
				'banReasonRequired'   => __( 'Please choose a suspension reason.', 'fictopolis' ),
				'banConfirm'          => __( 'Suspend User', 'fictopolis' ),
				'banCancel'           => __( 'Cancel', 'fictopolis' ),
				'banSubmitting'       => __( 'Suspending...', 'fictopolis' ),
				'reportMessageTitle'  => __( 'Report Message', 'fictopolis' ),
				'reportMessageEmpty'  => __( 'This report does not include a message.', 'fictopolis' ),
				'reportLoading'       => __( 'Loading message...', 'fictopolis' ),
				'reportBlockSubmitting'=> __( 'Blocking...', 'fictopolis' ),
				'reportDismissConfirm'=> __( 'Dismiss this report?', 'fictopolis' ),
				'reportDeleteConfirm' => __( 'Delete this report?', 'fictopolis' ),
				'reportCommentBlockConfirm' => __( 'Block this reported comment?', 'fictopolis' ),
				'blacklistReporterConfirm' => __( 'Blacklist this reporter? They will no longer be able to submit reports.', 'fictopolis' ),
				'blacklistMessageSenderConfirm' => __( 'Blacklist this author? They will no longer be able to send moderation messages.', 'fictopolis' ),
				'unblacklistConfirm' => __( 'Remove this blacklist entry?', 'fictopolis' ),
				'unblockConfirm' => __( 'Unblock this content?', 'fictopolis' ),
				'blacklistSuccess' => __( 'Blacklist updated successfully.', 'fictopolis' ),
				'unblacklistSuccess' => __( 'Blacklist entry removed successfully.', 'fictopolis' ),
				'endChatLabel'      => __( 'End Chat', 'fictopolis' ),
				'enableChatLabel'   => __( 'Enable Chat', 'fictopolis' ),
				'confirmEndChat'    => __( 'End the chat for this item? The author will no longer be able to send messages about it.', 'fictopolis' ),
			),
		);

		if ( function_exists( 'fictop_get_suspension_reason_labels' ) ) {
			$localize_data['suspensionReasons'] = fictop_get_suspension_reason_labels();
		}

		// Add moderation-specific nonce if on moderation page
		if ( strpos( $hook, 'fictopolis-moderation' ) !== false ) {
			$localize_data['moderationNonce'] = wp_create_nonce( 'fictop_moderation_action' );
		}

		// Localize script with data
		wp_localize_script(
			'fictopolis-admin',
			'fictopolisAdmin',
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
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		// Create instance of list table
		$stories_table = new Fictop_Stories_Table();
		$stories_table->prepare_items();
		Fictop_Stories_Table::display_notices();

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<a href="<?php echo esc_url( fictop_get_create_story_url() ); ?>" class="page-title-action"><?php esc_html_e( 'Add Story', 'fictopolis' ); ?></a>

			<hr class="wp-header-end">

			<form method="get">
				<input type="hidden" name="page" value="fictopolis-stories" />
				<?php
				$stories_table->search_box( __( 'Search Stories', 'fictopolis' ), 'story' );
				$stories_table->display();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render Settings page
	 *
	 * Displays the options of readers, authors and protection, the screens of tools and the advanced options.
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Reorganized tabs - moved Email Templates, Page Templates to Layout page.
	 * @return void
	 */
	public static function render_settings_page() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		// Get current tab with validation
		$options_tabs = Fictop_Options_Admin::get_tabs();
		$tabs         = array_merge(
			array_slice( $options_tabs, 0, 2 ),
			array(
				'emails'        => __( 'Emails', 'fictopolis' ),
				'protection'    => $options_tabs['protection'],
				'import-export' => __( 'Export and import', 'fictopolis' ),
				'advanced'      => $options_tabs['advanced'],
				'logs'          => _x( 'Log', 'settings tab', 'fictopolis' ),
			)
		);
		$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'readers';
		$current_tab  = isset( $tabs[ $current_tab ] ) || 'addresses' === $current_tab ? $current_tab : 'readers';
		$active_tab   = 'addresses' === $current_tab ? 'advanced' : $current_tab;

		// Display admin notices
		Fictop_Settings::display_admin_notices();

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $tab => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-settings&tab=' . $tab ) ); ?>" class="nav-tab<?php echo $active_tab === $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="tab-content">
				<?php
				switch ( $current_tab ) {
					case 'addresses':
						Fictop_URL_Config::render();
						break;
					case 'import-export':
						Fictop_Export_Import_Admin::render_page();
						break;
					case 'emails':
						Fictop_Emails_Admin::render();
						break;
					case 'logs':
						Fictop_Log_Admin::render();
						break;
					default:
						Fictop_Options_Admin::render( $current_tab );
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
	 * General, Page Templates, Email Templates.
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Added tabs for Page Templates, Email Templates.
	 * @return void
	 */
	public static function render_layout_page() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		// Get current tab with validation
		$tabs        = Fictop_Appearance_Admin::get_tabs() + array(
			'page-templates'  => __( 'Page Templates', 'fictopolis' ),
			'email-templates' => __( 'Email Templates', 'fictopolis' ),
		);
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'colors';
		$current_tab = isset( $tabs[ $current_tab ] ) ? $current_tab : 'colors';

		// Display admin notices
		Fictop_Settings::display_admin_notices();

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $tab => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-layout&tab=' . $tab ) ); ?>" class="nav-tab<?php echo $current_tab === $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="tab-content">
				<?php
				switch ( $current_tab ) {
					case 'page-templates':
						Fictop_Settings::render_page_templates_tab();
						break;
					case 'email-templates':
						Fictop_Settings::render_email_templates_tab();
						break;
					default:
						Fictop_Appearance_Admin::render( $current_tab );
						break;
				}
				?>
			</div>
		</div>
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
		Fictop_Users_Admin::render();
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
		Fictop_Taxonomies_Admin::render();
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
		Fictop_Moderation::render();
	}

	/**
	 * Get pending moderation counts for reports and author messages.
	 *
	 * @since 2.3.0
	 * @return array{reports:int,messages:int,total:int}
	 */
	public static function get_pending_moderation_counts() {
		global $wpdb;

		$counts = array(
			'reports'  => 0,
			'messages' => 0,
			'total'    => 0,
		);

		$reports_table = $wpdb->prefix . 'fictop_reports';
		if ( Fictop_Database_Setup::table_exists( $reports_table ) ) {
			$counts['reports'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$reports_table} WHERE status = %s", 'pending' ) );
		}

		if ( class_exists( 'Fictop_Moderation_Messages' ) ) {
			$counts['messages'] = method_exists( 'Fictop_Moderation_Messages', 'count_needing_moderator' )
				? (int) Fictop_Moderation_Messages::count_needing_moderator()
				: (int) Fictop_Moderation_Messages::count_messages( array( 'status' => 'unread' ) );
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
		if ( Fictop_Individual_Mode::is_active() ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			return;
		}

		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( in_array( $current_page, array( 'fictopolis', 'fictopolis-moderation' ), true ) ) {
			return;
		}

		$counts = self::get_pending_moderation_counts();
		if ( $counts['total'] < 1 ) {
			return;
		}

		$moderation_url = admin_url( 'admin.php?page=fictopolis-moderation' );
		$summary_parts  = array();

		if ( $counts['reports'] > 0 ) {
			$summary_parts[] = sprintf(
				/* translators: %d: pending reports count. */
				_n( '%d pending report', '%d pending reports', absint( $counts['reports'] ), 'fictopolis' ),
				absint( $counts['reports'] )
			);
		}

		if ( $counts['messages'] > 0 ) {
			$summary_parts[] = sprintf(
				/* translators: %d: unread moderation messages count. */
				_n( '%d unread message', '%d unread messages', absint( $counts['messages'] ), 'fictopolis' ),
				absint( $counts['messages'] )
			);
		}

		$summary_text = 2 === count( $summary_parts )
			? sprintf( /* translators: 1: number of pending reports, 2: number of unread messages */ __( '%1$s and %2$s', 'fictopolis' ), $summary_parts[0], $summary_parts[1] )
			: $summary_parts[0];
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Fictopolis:', 'fictopolis' ); ?></strong>
				<?php
				/* translators: %s: what is waiting, such as "2 pending reports and 1 unread message" */
				echo esc_html( sprintf( __( 'Waiting for moderation: %s.', 'fictopolis' ), $summary_text ) );
				?>
				<a class="button button-primary" href="<?php echo esc_url( $moderation_url ); ?>"><?php esc_html_e( 'See reports', 'fictopolis' ); ?></a>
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
		Fictop_Docs_Admin::render_page();
	}
}
