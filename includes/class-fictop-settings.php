<?php
/**
 * Settings Management Class
 *
 * Handles all settings functionality including Dashboard statistics,
 * General settings and Email Templates.
 *
 * @package Fictopolis
 * @subpackage Settings
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Settings
 *
 * Manages plugin settings across multiple tabs.
 *
 * @since 1.0.0
 */
class Fictop_Settings {

	/**
	 * Option name for storing settings
	 *
	 * @var string
	 */
	const OPTION_NAME = 'fictop_settings';

	/**
	 * Settings that count as off in individual use, whatever their stored value.
	 *
	 * @since 1.0.51
	 */
	const COMMUNITY_SETTINGS = array( 'enable_coauthors', 'enable_report', 'allow_anonymous_reports' );

	/**
	 * Initialize the settings class
	 *
	 * Sets up WordPress hooks for settings functionality.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_fictop_save_general_settings', array( __CLASS__, 'save_general_settings' ) );
		add_action( 'admin_post_fictop_delete_data', array( __CLASS__, 'handle_delete_data' ) );
	}

	/**
	 * Register settings using WordPress Settings API
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register_settings() {
		// Register main settings
		register_setting(
			'fictop_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_default_settings(),
			)
		);
	}

	/**
	 * Get default settings
	 *
	 * @since 1.0.0
	 * @return array Default settings array
	 */
	public static function get_default_settings() {
		return array(
			'featured_mode'                  => 'manual',
			'featured_max_count'             => 6,
			'maintenance_mode'               => false,
			'individual_mode'                => false,
			'new_users_can_write'            => false,
			'cron_hour'                      => 3,
			'recaptcha_type'                 => 'visible',
			'recaptcha_require_logged_in'    => false,
			'enable_likes'                   => true,
			'enable_dislikes'                => false,
			'enable_share'                   => true,
			'share_buttons'                  => 'fictopolis',
			'share_code'                     => '',
			'enable_reading_mode'            => true,
			'enable_feeds'                   => true,
			'enable_chapter_text_search'     => false,
			'enable_report'                  => true,
			'enable_warnings'                => true,
			'enable_story_age_confirmation'  => false,
			'story_age_confirmation_minimum' => 18,
			'enable_tags'                    => true,
			'enable_comments'                => true,
			'allow_anonymous_comments'       => true,
			'enable_coauthors'               => false,
			'enable_series'                  => true,
			// Limits that protect small servers. The administrator can change them, and 0 means no limit.
			'max_coauthors_per_story'        => 5,
			'max_fandoms_per_story'          => 5,
			'max_warnings_per_story'         => 10,
			'max_visible_tags'               => 5,
			'max_invisible_tags'             => 10,
			'max_import_chapters'            => 1000,
			'max_import_images'              => 500,
			'max_series_per_author'          => 50,
			'max_stories_per_series'         => 50,
			'enable_collections'             => true,
			'max_collections_per_user'       => 20,
			'max_stories_per_collection'     => 100,
			'allow_anonymous_reports'        => false,
			'enable_fandom_classification'   => false,
			'enable_language_classification' => false,
			'enable_licence'                 => false,
			'enable_image_uploads'           => false,
			'image_upload_max_value'         => 1,
			'image_upload_max_unit'          => 'mb',
			'anonymous_votes_per_network'    => 3,
			'allow_sexual_content'           => true,
			'allow_pornographic_content'     => false,
			'hiatus_threshold_value'         => 4,
			'hiatus_threshold_unit'          => 'months',
			'abandoned_threshold_value'      => 10,
			'abandoned_threshold_unit'       => 'months',
		);
	}

	/**
	 * Get a specific setting value
	 *
	 * @since 1.0.0
	 * @param string $key     Setting key
	 * @param mixed  $fallback Default value if setting doesn't exist
	 * @return mixed Setting value
	 */
	public static function get_setting( $key, $fallback = null ) {
		$settings = get_option( self::OPTION_NAME, self::get_default_settings() );
		if ( ! empty( $settings['individual_mode'] ) && in_array( $key, self::COMMUNITY_SETTINGS, true ) ) {
			return false;
		}

		return isset( $settings[ $key ] ) ? $settings[ $key ] : $fallback;
	}

	/**
	 * Update a specific setting value
	 *
	 * @since 1.0.0
	 * @param string $key   Setting key
	 * @param mixed  $value Setting value
	 * @return bool True on success, false on failure
	 */
	public static function update_setting( $key, $value ) {
		$settings         = get_option( self::OPTION_NAME, self::get_default_settings() );
		$settings[ $key ] = $value;
		return update_option( self::OPTION_NAME, $settings );
	}

	/**
	 * Sanitize settings array
	 *
	 * @since 1.0.0
	 * @param array $settings Settings array to sanitize
	 * @return array Sanitized settings
	 */
	public static function sanitize_settings( $settings ) {
		$sanitized = array();

		// Featured mode
		$sanitized['featured_mode'] = isset( $settings['featured_mode'] ) && in_array( $settings['featured_mode'], array( 'manual', 'automatic', 'both' ), true )
			? $settings['featured_mode']
			: 'manual';

		$sanitized['featured_max_count'] = isset( $settings['featured_max_count'] )
			? absint( $settings['featured_max_count'] )
			: 6;

		// Maintenance mode
		$sanitized['maintenance_mode'] = isset( $settings['maintenance_mode'] ) && $settings['maintenance_mode'];

		$sanitized['individual_mode']     = ! empty( $settings['individual_mode'] );
		$sanitized['new_users_can_write'] = ! empty( $settings['new_users_can_write'] );

		// Cron hour (0-23)
		$cron_hour              = isset( $settings['cron_hour'] ) ? absint( $settings['cron_hour'] ) : 3;
		$sanitized['cron_hour'] = min( 23, max( 0, $cron_hour ) );

		$sanitized['recaptcha_type'] = isset( $settings['recaptcha_type'] ) && 'invisible' === $settings['recaptcha_type'] ? 'invisible' : 'visible';

		// reCAPTCHA require logged in users
		$sanitized['recaptcha_require_logged_in'] = isset( $settings['recaptcha_require_logged_in'] ) && $settings['recaptcha_require_logged_in'];

		// Image uploads
		$sanitized['enable_image_uploads']           = isset( $settings['enable_image_uploads'] ) && $settings['enable_image_uploads'];
		$sanitized['enable_fandom_classification']   = isset( $settings['enable_fandom_classification'] ) && $settings['enable_fandom_classification'];
		$sanitized['enable_language_classification'] = isset( $settings['enable_language_classification'] ) && $settings['enable_language_classification'];
		$max_value                                   = isset( $settings['image_upload_max_value'] ) ? absint( $settings['image_upload_max_value'] ) : 1;
		if ( $max_value < 1 ) {
			$max_value = 1;
		}
		$max_unit = isset( $settings['image_upload_max_unit'] ) ? sanitize_key( $settings['image_upload_max_unit'] ) : 'mb';
		if ( ! in_array( $max_unit, array( 'kb', 'mb' ), true ) ) {
			$max_unit = 'mb';
		}
		$sanitized['image_upload_max_value'] = $max_value;
		$sanitized['image_upload_max_unit']  = $max_unit;

		// Anonymous votes per chapter, network and day (0 = no limit)
		$sanitized['anonymous_votes_per_network'] = isset( $settings['anonymous_votes_per_network'] ) ? absint( $settings['anonymous_votes_per_network'] ) : 3;

		// Feature toggles (booleans)
		$sanitized['enable_likes']                  = isset( $settings['enable_likes'] ) && $settings['enable_likes'];
		$sanitized['enable_dislikes']               = isset( $settings['enable_dislikes'] ) && $settings['enable_dislikes'];
		$sanitized['enable_share']                  = isset( $settings['enable_share'] ) && $settings['enable_share'];
		$sanitized['share_buttons']                 = isset( $settings['share_buttons'] ) && 'plugin' === $settings['share_buttons'] ? 'plugin' : 'fictopolis';
		$sanitized['share_code']                    = isset( $settings['share_code'] ) ? sanitize_text_field( $settings['share_code'] ) : '';
		$sanitized['enable_reading_mode']           = isset( $settings['enable_reading_mode'] ) ? (bool) $settings['enable_reading_mode'] : true;
		$sanitized['enable_feeds']                  = isset( $settings['enable_feeds'] ) ? (bool) $settings['enable_feeds'] : true;
		$sanitized['enable_chapter_text_search']    = ! empty( $settings['enable_chapter_text_search'] );
		$sanitized['enable_report']                 = isset( $settings['enable_report'] ) && $settings['enable_report'];
		$sanitized['enable_warnings']               = isset( $settings['enable_warnings'] ) && $settings['enable_warnings'];
		$sanitized['enable_story_age_confirmation'] = isset( $settings['enable_story_age_confirmation'] ) && $settings['enable_story_age_confirmation'];
		$sanitized['enable_tags']                   = isset( $settings['enable_tags'] ) && $settings['enable_tags'];
		$sanitized['enable_comments']               = isset( $settings['enable_comments'] ) && $settings['enable_comments'];
		$sanitized['enable_coauthors']              = isset( $settings['enable_coauthors'] ) && $settings['enable_coauthors'];
		$defaults                                   = self::get_default_settings();
		foreach ( array( 'max_coauthors_per_story', 'max_fandoms_per_story', 'max_warnings_per_story', 'max_visible_tags', 'max_invisible_tags', 'max_import_chapters', 'max_import_images' ) as $limit ) {
			$sanitized[ $limit ] = absint( $settings[ $limit ] ?? $defaults[ $limit ] );
		}
		$sanitized['enable_series']                  = isset( $settings['enable_series'] ) ? (bool) $settings['enable_series'] : true;
		$sanitized['max_series_per_author']          = absint( $settings['max_series_per_author'] ?? 50 );
		$sanitized['max_stories_per_series']         = absint( $settings['max_stories_per_series'] ?? 50 );
		$sanitized['enable_collections']             = isset( $settings['enable_collections'] ) ? (bool) $settings['enable_collections'] : true;
		$sanitized['max_collections_per_user']       = absint( $settings['max_collections_per_user'] ?? 20 );
		$sanitized['max_stories_per_collection']     = absint( $settings['max_stories_per_collection'] ?? 100 );
		$sanitized['enable_licence']                 = isset( $settings['enable_licence'] ) && $settings['enable_licence'];
		$story_age_confirmation_minimum              = isset( $settings['story_age_confirmation_minimum'] ) ? absint( $settings['story_age_confirmation_minimum'] ) : 18;
		$sanitized['story_age_confirmation_minimum'] = min( 18, max( 1, $story_age_confirmation_minimum ) );

		// Anonymous user permissions
		$sanitized['allow_anonymous_comments'] = isset( $settings['allow_anonymous_comments'] ) && $settings['allow_anonymous_comments'];
		$sanitized['allow_anonymous_reports']  = isset( $settings['allow_anonymous_reports'] ) && $settings['allow_anonymous_reports'];

		// Parent-child dependencies for action toggles.
		if ( ! $sanitized['enable_comments'] ) {
			$sanitized['allow_anonymous_comments'] = false;
		}
		if ( ! $sanitized['enable_likes'] ) {
			$sanitized['enable_dislikes'] = false;
		}
		if ( ! $sanitized['enable_report'] ) {
			$sanitized['allow_anonymous_reports'] = false;
		}
		if ( ! $sanitized['enable_warnings'] ) {
			$sanitized['enable_story_age_confirmation'] = false;
		}

		$has_recaptcha = ! empty( get_option( 'fictop_recaptcha_site_key', '' ) ) && ! empty( get_option( 'fictop_recaptcha_secret_key', '' ) );
		if ( ! $has_recaptcha ) {
			$sanitized['allow_anonymous_comments'] = false;
			$sanitized['allow_anonymous_reports']  = false;
		}

		// Content restrictions (NEW in 1.2.0)
		$sanitized['allow_sexual_content']       = isset( $settings['allow_sexual_content'] ) && $settings['allow_sexual_content'];
		$sanitized['allow_pornographic_content'] = $sanitized['allow_sexual_content'] && ! empty( $settings['allow_pornographic_content'] );

		// Inactivity thresholds
		$sanitized['hiatus_threshold_value']    = max( 1, absint( $settings['hiatus_threshold_value'] ?? 4 ) );
		$sanitized['abandoned_threshold_value'] = max( 1, absint( $settings['abandoned_threshold_value'] ?? 10 ) );
		$allowed_units                          = array( 'days', 'weeks', 'months' );
		$sanitized['hiatus_threshold_unit']     = in_array( $settings['hiatus_threshold_unit'] ?? '', $allowed_units, true )
			? $settings['hiatus_threshold_unit'] : 'months';
		$sanitized['abandoned_threshold_unit']  = in_array( $settings['abandoned_threshold_unit'] ?? '', $allowed_units, true )
			? $settings['abandoned_threshold_unit'] : 'months';

		return $sanitized;
	}

	/**
	 * Calculate dashboard statistics
	 *
	 * @since 1.0.0
	 * @param string $period Time period: 'all-time', '30-days', '1-year'
	 * @return array Statistics array
	 */
	public static function get_statistics( $period = 'all-time' ) {
		global $wpdb;

		$stats      = array();
		$date_query = array();

		// Set date query based on period
		switch ( $period ) {
			case '30-days':
				$date_query = array(
					'after' => '30 days ago',
				);
				break;
			case '1-year':
				$date_query = array(
					'after' => '1 year ago',
				);
				break;
			case 'all-time':
			default:
				// No date filter for all-time
				break;
		}

		// Total Stories (published only)
		$story_args = array(
			'post_type'      => 'fictopolis_story',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		);

		if ( ! empty( $date_query ) ) {
			$story_args['date_query'] = array( $date_query );
		}

		$stories_query          = new WP_Query( $story_args );
		$stats['total_stories'] = $stories_query->found_posts;

		// Total Chapters (across all published stories)
		$chapter_args = array(
			'post_type'      => 'fictopolis_chapter',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		);

		if ( ! empty( $date_query ) ) {
			$chapter_args['date_query'] = array( $date_query );
		}

		$chapters_query          = new WP_Query( $chapter_args );
		$stats['total_chapters'] = $chapters_query->found_posts;

		// Total Authors (users with at least 1 published story)
		$authors_count          = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT post_author)
				FROM {$wpdb->posts}
				WHERE post_type = %s
				AND post_status = %s",
				'fictopolis_story',
				'publish'
			)
		);
		$stats['total_authors'] = (int) $authors_count;

		$stats['total_members'] = count_users()['total_users'];

		// Pending Reports (unreviewed reports count)
		$reports_table = $wpdb->prefix . 'fictop_reports';
		$pending_where = "status = 'pending'";

		if ( 'all-time' !== $period ) {
			$date_limit = '';
			switch ( $period ) {
				case '30-days':
					$date_limit = gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) );
					break;
				case '1-year':
					$date_limit = gmdate( 'Y-m-d H:i:s', strtotime( '-1 year' ) );
					break;
			}

			if ( $date_limit ) {
				$pending_where .= $wpdb->prepare( ' AND created_at >= %s', $date_limit );
			}
		}

		if ( Fictop_Database_Setup::table_exists( $reports_table ) ) {
			$stats['pending_reports'] = (int) $wpdb->get_var( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- The condition is fixed and its date is prepared above.
				"SELECT COUNT(*) FROM {$wpdb->prefix}fictop_reports WHERE {$pending_where}" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The condition is fixed and its date is prepared above.
			);
		} else {
			$stats['pending_reports'] = 0;
		}

		// Suspended Users (count)
		$suspended_users_query    = new WP_User_Query(
			array(
				'meta_key'    => 'fictop_suspended', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One count, for a screen of the admin.
				'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One count, for a screen of the admin.
				'count_total' => true,
			)
		);
		$stats['suspended_users'] = $suspended_users_query->get_total();

		return $stats;
	}

	/**
	 * Save the options of one tab, or the button of the first screen that closes the site
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function save_general_settings() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		// Verify nonce
		if ( ! isset( $_POST['fictop_general_settings_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_general_settings_nonce'] ) ), 'fictop_general_settings_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		$tab = isset( $_POST['fictop_tab'] ) ? sanitize_key( wp_unslash( $_POST['fictop_tab'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_settings() and save_other_options() sanitize it.
		$submitted = isset( $_POST['fictop_settings'] ) && is_array( $_POST['fictop_settings'] ) ? map_deep( wp_unslash( $_POST['fictop_settings'] ), 'sanitize_text_field' ) : array();
		$urls      = array(
			'home'            => admin_url( 'admin.php?page=fictopolis' ),
			'classifications' => Fictop_Taxonomies_Admin::get_url(),
		);
		if ( ! isset( $urls[ $tab ] ) && ! isset( Fictop_Options_Admin::get_tabs()[ $tab ] ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		// Individual use hides options, so what the form has must be read before saving.
		$old_settings          = get_option( self::OPTION_NAME, self::get_default_settings() );
		$was_coauthors_enabled = Fictop_Coauthors::is_enabled();
		$settings              = Fictop_Options_Admin::merge_submission( $tab, $submitted, $old_settings );
		if ( ! empty( $settings['individual_mode'] ) && empty( $old_settings['individual_mode'] ) ) {
			$settings = array_merge( $settings, array_fill_keys( Fictop_Individual_Mode::OFF_AT_START, false ) );
		}

		// The reCAPTCHA keys go first, because without them visitors cannot comment or report.
		Fictop_Options_Admin::save_other_options( $tab, $submitted );
		$settings = self::sanitize_settings( $settings );
		update_option( self::OPTION_NAME, $settings );
		Fictop_Individual_Mode::sync_ratings( $old_settings, $settings );
		self::maybe_dispatch_coauthor_toggle_notifications( $was_coauthors_enabled, Fictop_Coauthors::is_enabled() );

		$args    = array( 'updated' => 'true' );
		$menu_id = isset( $_POST['fictop_menu_id'] ) ? absint( $_POST['fictop_menu_id'] ) : 0;
		if ( 'general' === $tab && $menu_id ) {
			$args['menu_added'] = is_wp_error( Fictop_Menu::add_submenu( $menu_id ) ) ? 'false' : 'true';
		}

		// Redirect with success message
		wp_safe_redirect( add_query_arg( $args, isset( $urls[ $tab ] ) ? $urls[ $tab ] : admin_url( 'admin.php?page=fictopolis-settings&tab=' . $tab ) ) );
		exit;
	}

	/**
	 * Dispatch co-author feature toggle notifications.
	 *
	 * @since 1.5.3
	 * @param bool $was_enabled Previous toggle state.
	 * @param bool $is_enabled  New toggle state.
	 * @return void
	 */
	private static function maybe_dispatch_coauthor_toggle_notifications( $was_enabled, $is_enabled ) {
		if ( ! class_exists( 'Fictop_Coauthors' ) ) {
			return;
		}

		if ( $was_enabled && ! $is_enabled ) {
			Fictop_Coauthors::notify_feature_disabled();
		} elseif ( ! $was_enabled && $is_enabled ) {
			Fictop_Coauthors::notify_feature_enabled();
		}
	}

	/**
	 * Get the next time a daily task runs, at the hour of the settings.
	 *
	 * @since 2.8.0
	 * @param int $cron_hour      Hour in the time zone of the site (0-23).
	 * @param int $offset_minutes Minutes after the hour.
	 * @return int Timestamp.
	 */
	public static function get_next_daily_run( $cron_hour, $offset_minutes = 0 ) {
		$now  = current_datetime();
		$time = $now->setTime( min( 23, max( 0, (int) $cron_hour ) ), max( 0, (int) $offset_minutes ) );

		return ( $time > $now ? $time : $time->modify( '+1 day' ) )->getTimestamp();
	}

	/**
	 * Run each daily task once, now.
	 *
	 * @since 1.0.60
	 * @return void
	 */
	public static function run_daily_tasks() {
		$hooks = array(
			Fictop_Story_Status_Automation::CRON_HOOK,
			Fictop_Media_Cleanup::CRON_HOOK,
			Fictop_Cron_Cleanup::CLEANUP_HOOK,
			'fictop_cleanup_old_notifications',
			'fictop_cleanup_expired_redirects',
		);
		if ( 'manual' !== self::get_setting( 'featured_mode', 'manual' ) ) {
			$hooks[] = Fictop_Featured_Stories::CRON_HOOK;
		}
		foreach ( $hooks as $hook ) {
			wp_schedule_single_event( time(), $hook );
		}

		spawn_cron();
	}

	/**
	 * Display admin notices
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function display_admin_notices() {
		// Success message for settings updated
		if ( isset( $_GET['updated'] ) && 'true' === $_GET['updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Settings saved successfully.', 'fictopolis' ); ?></p>
			</div>
			<?php
		}

		// Result of adding the Fanfiction submenu to a menu
		if ( isset( $_GET['menu_added'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			$menu_added = 'true' === $_GET['menu_added']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			?>
			<div class="notice notice-<?php echo $menu_added ? 'success' : 'error'; ?> is-dismissible">
				<p><?php echo $menu_added ? esc_html__( 'Fanfiction is now in the menu.', 'fictopolis' ) : esc_html__( 'Fanfiction could not be added to the menu.', 'fictopolis' ); ?></p>
			</div>
			<?php
		}
	}

	/**
	 * Delete all posts for a specific post type.
	 *
	 * @since 1.0.0
	 * @param string $post_type Post type slug.
	 * @return void
	 */
	private static function delete_posts_by_type( $post_type ) {
		$max_loops     = 10000;
		$loop          = 0;
		$total_deleted = 0;

		do {
			++$loop;
			$post_ids = get_posts(
				array(
					'post_type'              => $post_type,
					// 'any' leaves out the trash and the automatic drafts.
					'post_status'            => array_keys( get_post_stati() ),
					'fields'                 => 'ids',
					'posts_per_page'         => 50, // Reduced from 200 to 50 for memory efficiency.
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			if ( empty( $post_ids ) ) {
				break;
			}

			// Use direct SQL deletion for better memory efficiency.
			self::hard_delete_posts_by_ids( $post_ids );
			$total_deleted += count( $post_ids );

			// Clean up memory after each batch.
			self::cleanup_memory();

		} while ( $loop < $max_loops );
	}

	/**
	 * Hard delete posts and core relations by IDs.
	 *
	 * Fallback used only when wp_delete_post() is unable to remove a batch.
	 *
	 * @since 1.0.0
	 * @param array<int> $post_ids Post IDs.
	 * @return void
	 */
	private static function hard_delete_posts_by_ids( $post_ids ) {
		global $wpdb;

		$post_ids = array_values( array_filter( array_map( 'absint', (array) $post_ids ) ) );
		if ( empty( $post_ids ) ) {
			return;
		}

		// Process in smaller chunks if the array is very large.
		if ( count( $post_ids ) > 100 ) {
			$chunks = array_chunk( $post_ids, 100 );
			foreach ( $chunks as $chunk ) {
				self::hard_delete_posts_by_ids( $chunk );
			}
			return;
		}

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->postmeta} WHERE post_id IN (" . implode( ',', array_fill( 0, count( $post_ids ), '%d' ) ) . ')',
				$post_ids
			)
		);

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->term_relationships} WHERE object_id IN (" . implode( ',', array_fill( 0, count( $post_ids ), '%d' ) ) . ')',
				$post_ids
			)
		);

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->commentmeta} WHERE comment_id IN (
					SELECT comment_ID FROM {$wpdb->comments} WHERE comment_post_ID IN (" . implode( ',', array_fill( 0, count( $post_ids ), '%d' ) ) . ')
				)',
				$post_ids
			)
		);

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->comments} WHERE comment_post_ID IN (" . implode( ',', array_fill( 0, count( $post_ids ), '%d' ) ) . ')',
				$post_ids
			)
		);

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_fill( 0, count( $post_ids ), '%d' ) ) . ')',
				$post_ids
			)
		);

		// Clean up memory after SQL operations.
		self::cleanup_memory();
	}

	/**
	 * Clean up memory between operations.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function cleanup_memory() {
		// Clear object cache.
		wp_cache_flush();

		// Clear wpdb queries log.
		global $wpdb;
		$wpdb->queries = array();

		// Force garbage collection.
		if ( function_exists( 'gc_collect_cycles' ) ) {
			gc_collect_cycles();
		}
	}

	public static function handle_delete_data() {
		$nonce = isset( $_POST['fictop_delete_data_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['fictop_delete_data_nonce'] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, 'fictop_delete_data_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		wp_raise_memory_limit( 'admin' );

		// Erasing all the content of a large archive takes longer than one normal request, and stopping half way leaves it half erased.
		@set_time_limit( 0 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged, WordPress.PHP.NoSilencedErrors.Discouraged -- Erasing half of an archive leaves it broken. Only an administrator gets here. Some hosts do not allow it, and the work goes on without it.

		// Before the options go, because erasing the reports needs the key.
		Fictop_Usage_Statistics::set_allowed( false );

		// Posts go first, so that the cleanup hooks run while the tables still exist.
		self::delete_posts_by_type( 'fictopolis_chapter' );

		self::delete_posts_by_type( 'fictopolis_story' );

		self::delete_posts_by_type( 'fictopolis_series' );

		self::delete_posts_by_type( 'fictop_collection' );

		self::delete_posts_by_type( Fictop_Own_Layouts::POST_TYPE );

		$system_page_ids = get_option( 'fictop_system_page_ids', array() );
		foreach ( (array) $system_page_ids as $page_id ) {
			wp_delete_post( absint( $page_id ), true );
		}
		self::cleanup_memory();

		$menu = wp_get_nav_menu_object( Fictop_Menu::NAME );

		if ( $menu ) {
			// Get the full menu item objects, as 'fields' => 'ids' is buggy in wp_get_nav_menu_items.
			$menu_items = wp_get_nav_menu_items( $menu->term_id );
			if ( ! empty( $menu_items ) ) {
				// Pluck just the IDs from the objects.
				$menu_item_ids = wp_list_pluck( $menu_items, 'ID' );
				// Use the efficient hard delete function to remove menu item posts in bulk.
				self::hard_delete_posts_by_ids( $menu_item_ids );
			}
			// Now that the items are gone, it's safe and fast to delete the menu term.
			wp_delete_nav_menu( $menu->term_id );
		}
		Fictop_Menu::remove_from_site_menus();
		self::cleanup_memory();

		global $wpdb;

		$table_pattern = $wpdb->esc_like( $wpdb->prefix . 'fictop_' ) . '%';
		$fictop_tables = $wpdb->get_col(
			$wpdb->prepare(
				'SHOW TABLES LIKE %s',
				$table_pattern
			)
		);

		if ( is_array( $fictop_tables ) && ! empty( $fictop_tables ) ) {
			foreach ( $fictop_tables as $table_name ) {
				$table_name = (string) $table_name;
				if ( 0 !== strpos( $table_name, $wpdb->prefix . 'fictop_' ) ) {
					continue;
				}
				$wpdb->query( "DROP TABLE IF EXISTS `{$table_name}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only the tables of the plugin, found above with SHOW TABLES, when the administrator deletes the data.
			}
		}
		self::cleanup_memory();

		$builtin_taxonomies = array(
			'fictopolis_genre',
			'fictopolis_status',
		);
		$taxonomies         = array_values(
			array_filter(
				$builtin_taxonomies,
				'taxonomy_exists'
			)
		);

		if ( ! empty( $taxonomies ) ) {
			// Remove taxonomy relationships first.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE tr
					FROM {$wpdb->term_relationships} tr
					INNER JOIN {$wpdb->term_taxonomy} tt
						ON tt.term_taxonomy_id = tr.term_taxonomy_id
					WHERE tt.taxonomy IN (" . implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) ) . ')',
					$taxonomies
				)
			);

			// Remove term meta for terms used only by plugin taxonomies.
			if ( ! empty( $wpdb->termmeta ) ) {
				$wpdb->query(
					$wpdb->prepare(
						"DELETE tm
						FROM {$wpdb->termmeta} tm
						INNER JOIN {$wpdb->term_taxonomy} tt_plugin
							ON tt_plugin.term_id = tm.term_id
						LEFT JOIN {$wpdb->term_taxonomy} tt_other
							ON tt_other.term_id = tm.term_id
							AND tt_other.taxonomy NOT IN (" . implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) ) . ')
						WHERE tt_plugin.taxonomy IN (' . implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) ) . ')
							AND tt_other.term_taxonomy_id IS NULL',
						array_merge( $taxonomies, $taxonomies )
					)
				);
			}

			// Remove terms used only by plugin taxonomies.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE t
					FROM {$wpdb->terms} t
					INNER JOIN {$wpdb->term_taxonomy} tt_plugin
						ON tt_plugin.term_id = t.term_id
					LEFT JOIN {$wpdb->term_taxonomy} tt_other
						ON tt_other.term_id = t.term_id
						AND tt_other.taxonomy NOT IN (" . implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) ) . ')
					WHERE tt_plugin.taxonomy IN (' . implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) ) . ')
						AND tt_other.term_taxonomy_id IS NULL',
					array_merge( $taxonomies, $taxonomies )
				)
			);

			// Remove taxonomy rows for plugin taxonomies.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->term_taxonomy}
					WHERE taxonomy IN (" . implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) ) . ')',
					$taxonomies
				)
			);

			foreach ( $taxonomies as $taxonomy ) {
				clean_taxonomy_cache( $taxonomy );
			}
		}
		self::cleanup_memory();

		$options_like           = $wpdb->esc_like( 'fictop' ) . '%';
		$transient_like         = $wpdb->esc_like( '_transient_fictop' ) . '%';
		$transient_timeout_like = $wpdb->esc_like( '_transient_timeout_fictop' ) . '%';
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				$options_like,
				$transient_like,
				$transient_timeout_like
			)
		);
		self::cleanup_memory();

		// Keep classification creation/seeding deferred until wizard step 1 explicitly runs.
		// This prevents background admin requests from triggering heavy rebuilds right after deletion.
		set_transient( 'fictop_skip_classification', true, HOUR_IN_SECONDS * 12 );

		// Redirect to the wizard
		wp_safe_redirect( admin_url( 'admin.php?page=fictop-setup-wizard' ) );
		exit;
	}
}
