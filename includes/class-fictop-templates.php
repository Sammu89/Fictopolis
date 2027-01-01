<?php
/**
 * Template Loader Class
 *
 * Handles loading and managing frontend templates for the Fictopolis plugin.
 *
 * @package Fictopolis
 * @subpackage Templates
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Templates
 *
 * Manages template loading with fallback to theme templates.
 *
 * @since 1.0.0
 */
class Fictop_Templates {
	/**
	 * Wrapper template filename.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const TEMPLATE_FILE = 'fictopolis-page-template.php';

	/**
	 * Templates without which the stories do not open.
	 *
	 * @since 1.0.60
	 */
	const MAIN_FILES = array( self::TEMPLATE_FILE, 'template-story-view.php', 'template-chapter-view.php' );

	/**
	 * Keys of the WordPress pages that the plugin needs.
	 *
	 * @since 1.0.60
	 */
	const REQUIRED_PAGES = array( 'main', 'login', 'register', 'password-reset', 'stories', 'error', 'maintenance' );

	/**
	 * Flag to bypass slug reservation during system page creation.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private static $creating_system_pages = false;

	/**
	 * Initialize the template loader
	 *
	 * Sets up WordPress hooks for template loading.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template_loader' ) );
		add_action( 'admin_notices', array( __CLASS__, 'slug_conflict_notice' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'reserve_plugin_urls' ), 10, 2 );
	}

	/**
	 * Template loader
	 *
	 * Loads custom templates for fanfiction post types.
	 *
	 * @since 1.0.0
	 * @param string $template The template path.
	 * @return string Modified template path.
	 */
	public static function template_loader( $template ) {
		global $post;
		global $fictop_content_template;
		global $fictop_load_template;

		// The error and maintenance pages have no content of their own
		$page_ids = get_option( 'fictop_system_page_ids', array() );
		foreach ( array( 'error', 'maintenance' ) as $page_key ) {
			if ( ! empty( $page_ids[ $page_key ] ) && is_page( $page_ids[ $page_key ] ) ) {
				$fictop_content_template = 'template-' . $page_key . '.php';

				$custom_template = self::locate_template( self::TEMPLATE_FILE );
				if ( $custom_template ) {
					return $custom_template;
				}
			}
		}

		// Check for action-based templates on stories and chapters
		$action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses the template, which checks the permissions.

		// Check if this is a system page with create-story action
		if ( is_page() && ! empty( $action ) && 'create-story' === $action ) {
			$page_ids        = get_option( 'fictop_system_page_ids', array() );
			$is_main_page    = isset( $page_ids['main'] ) && is_page( $page_ids['main'] );
			$is_stories_page = isset( $page_ids['stories'] ) && is_page( $page_ids['stories'] );

			if ( $is_main_page || $is_stories_page ) {
				$fictop_content_template = 'template-story-form.php';

				// Use the wrapper template
				$custom_template = self::locate_template( self::TEMPLATE_FILE );
				if ( $custom_template ) {
					return $custom_template;
				}
			}
		}

		if ( self::is_story_index() ) {
			$fictop_content_template = 'template-story-index.php';

			$custom_template = self::locate_template( self::TEMPLATE_FILE );
			if ( $custom_template ) {
				return $custom_template;
			}
		}

		// Check if this is a fanfiction post type
		if ( is_singular( 'fictopolis_story' ) ) {
			// Determine which content template to load
			$content_template = 'template-story-view.php';

			if ( ! empty( $action ) ) {
				switch ( $action ) {
					case 'edit':
						$content_template = 'template-story-form.php';  // Use unified story form
						break;
					case 'add-chapter':
						$content_template = 'template-chapter-form.php';
						break;
				}
			}

			// Set global variable for wrapper template to use
			$fictop_content_template = $content_template;

			// Always use the wrapper template
			$custom_template = self::locate_template( self::TEMPLATE_FILE );
			if ( $custom_template ) {
				return $custom_template;
			}
		}

		if ( is_singular( array( 'fictopolis_series', 'fictop_collection' ) ) ) {
			$fictop_content_template = sprintf(
				'template-%1$s-%2$s.php',
				is_singular( 'fictopolis_series' ) ? 'series' : 'collection',
				'edit' === $action ? 'form' : 'view'
			);

			$custom_template = self::locate_template( self::TEMPLATE_FILE );
			if ( $custom_template ) {
				return $custom_template;
			}
		}

		if ( is_singular( 'fictopolis_chapter' ) ) {
			// Determine which content template to load
			$content_template = 'template-chapter-view.php';

			if ( ! empty( $action ) && 'edit' === $action ) {
				$content_template = 'template-chapter-form.php';
			}

			// Set global variable for wrapper template to use
			$fictop_content_template = $content_template;

			// Always use the wrapper template
			$custom_template = self::locate_template( self::TEMPLATE_FILE );
			if ( $custom_template ) {
				return $custom_template;
			}
		}

		$fictop_page = get_query_var( 'fictop_page' );

		if ( $fictop_page ) {
			$fictop_load_template = true;

			switch ( $fictop_page ) {
				case 'user':
					$fictop_content_template = 'template-profile-view.php';
					break;
				case 'dashboard':
					$fictop_content_template = 'template-dashboard.php';
					break;
				case 'member_profile':
					// The form checks who opens it, in the content of the page.
					$fictop_content_template = 'edit' === $action ? '' : 'template-profile-view.php';
					break;
				case 'members':
					$fictop_content_template = 'template-user-list.php';
					break;
				// Add other cases as needed
			}

			$use_wrapper = ! empty( $fictop_content_template ) || ! self::is_block_theme();
			if ( $use_wrapper ) {
				// Always use the wrapper template
				$custom_template = self::locate_template( self::TEMPLATE_FILE );
				if ( $custom_template ) {
					return $custom_template;
				}
			}
		}

		// Keep classic-theme behavior from legacy page-template interceptor.
		if ( ! self::is_block_theme() ) {
			// Virtual dynamic page generated by URL manager.
			if ( isset( $post->fictop_page_key ) ) {
				$custom_template = self::locate_template( self::TEMPLATE_FILE );
				if ( $custom_template ) {
					return $custom_template;
				}
			}

			if ( is_singular( 'page' ) && $post ) {
				$page_template = get_post_meta( $post->ID, '_wp_page_template', true );
				if ( self::TEMPLATE_FILE === $page_template || self::is_plugin_page( $post->ID ) ) {
					$custom_template = self::locate_template( self::TEMPLATE_FILE );
					if ( $custom_template ) {
						return $custom_template;
					}
				}
			}
		}

		return $template;
	}

	/**
	 * Check whether the list of all the stories is open, at its address or as the first page.
	 *
	 * @since 1.0.69
	 * @return bool
	 */
	public static function is_story_index() {
		$page_ids = get_option( 'fictop_system_page_ids', array() );
		if ( ! empty( $page_ids['stories'] ) && is_page( $page_ids['stories'] ) ) {
			return true;
		}

		// The main page stays with its own content when someone wrote in it.
		return ! empty( $page_ids['main'] )
			&& 'stories_homepage' === get_option( 'fictop_main_page_mode', 'custom_homepage' )
			&& is_page( $page_ids['main'] )
			&& '' === trim( (string) get_post_field( 'post_content', $page_ids['main'] ) );
	}

	/**
	 * Locate a template file
	 *
	 * Searches for template in theme first, then plugin.
	 *
	 * @since 1.0.0
	 * @param string $template_name The template file name.
	 * @return string|false Template path or false if not found.
	 */
	public static function locate_template( $template_name ) {
		// Check theme directory first
		$theme_template = locate_template(
			array(
				'fictopolis/' . $template_name,
				$template_name,
			)
		);

		if ( $theme_template ) {
			return $theme_template;
		}

		// Check plugin templates directory
		$plugin_template = FICTOP_PLUGIN_DIR . 'templates/' . $template_name;
		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}

		return false;
	}

	/**
	 * Check if a page ID belongs to plugin system pages.
	 *
	 * @since 1.0.0
	 * @param int $post_id Page ID.
	 * @return bool
	 */
	private static function is_plugin_page( $post_id ) {
		$page_ids = get_option( 'fictop_system_page_ids', array() );
		return in_array( (int) $post_id, array_map( 'intval', (array) $page_ids ), true );
	}

	/**
	 * Check whether current theme is block (FSE) theme.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function is_block_theme() {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	/**
	 * Template identifier used in page meta.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function get_template_identifier() {
		return self::TEMPLATE_FILE;
	}

	/**
	 * Clear theme template caches.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function clear_theme_cache() {
		$theme = wp_get_theme();

		if ( method_exists( $theme, 'cache_delete' ) ) {
			$theme->cache_delete();
		}

		wp_cache_delete( 'theme_files', 'themes' );
		wp_cache_delete( get_stylesheet() . '-page', 'themes' );
		wp_cache_delete( get_template() . '-page', 'themes' );
		delete_transient( 'theme_roots' );
		wp_cache_delete( 'page_templates-' . md5( $theme->get_stylesheet() ), 'themes' );
	}

	/**
	 * Get page ID by template slug
	 *
	 * Retrieves the WordPress page ID for a system page.
	 *
	 * @since 1.0.0
	 * @param string $slug The page slug (e.g., 'login', 'register').
	 * @return int|false Page ID or false if not found.
	 */
	public static function get_page_id_by_slug( $slug ) {
		$page_ids = get_option( 'fictop_system_page_ids', array() );
		return isset( $page_ids[ $slug ] ) ? absint( $page_ids[ $slug ] ) : false;
	}

	/**
	 * Get page URL by slug
	 *
	 * Retrieves the URL for a system page.
	 *
	 * @since 1.0.0
	 * @param string $slug The page slug.
	 * @return string Page URL or empty string if not found.
	 */
	public static function get_page_url( $slug ) {
		$page_id = self::get_page_id_by_slug( $slug );
		if ( $page_id ) {
			return get_permalink( $page_id );
		}
		return '';
	}

	/**
	 * Get required shortcodes for a system page
	 *
	 * Returns array of shortcodes that must be present in the page content.
	 *
	 * @since 1.0.0
	 * @param string $page_slug The page slug.
	 * @return array Required shortcodes (empty array if page doesn't need specific shortcodes).
	 */
	public static function get_required_shortcodes_for_page( $page_slug ) {
		$required_shortcodes = array(
			'login'          => array( 'fictopolis-login-form' ),
			'register'       => array( 'fictopolis-register-form' ),
			'password-reset' => array( 'fictopolis-password-reset-form' ),
			// 'stories' page no longer uses shortcodes - it loads template-story-index.php directly
			// 'dashboard' page no longer uses shortcodes - it loads template-dashboard.php directly
			// 'members' page no longer uses shortcodes - it loads template-user-list.php directly
			// 'error' page no longer uses shortcodes - it loads template-error.php directly
			// 'maintenance' page no longer uses shortcodes - it loads template-maintenance.php directly
		);

		return isset( $required_shortcodes[ $page_slug ] ) ? $required_shortcodes[ $page_slug ] : array();
	}

	/**
	 * Create system pages
	 *
	 * Creates all required plugin pages on activation.
	 *
	 * @since 1.0.0
	 * @param string $base_slug The base slug for the main page (default: 'fanfiction').
	 * @return array Array with success status, created/existing/failed pages, and summary message.
	 */
	public static function create_system_pages( $base_slug = 'fanfiction' ) {
		// Bypass slug reservation filter during system page creation
		self::$creating_system_pages = true;

		wp_raise_memory_limit( 'admin' );

		// Clear any existing caches before starting
		wp_cache_flush();

		$page_ids = get_option( 'fictop_system_page_ids', array() );

		// Initialize result tracking array
		$result = array(
			'created'  => array(),
			'existing' => array(),
			'failed'   => array(),
		);

		// Get custom page slugs from settings
		$custom_slugs      = get_option( 'fictop_system_page_slugs', array() );
		$stories_page_slug = sanitize_title( get_option( 'fictop_story_path', 'stories' ) );
		if ( '' === $stories_page_slug ) {
			$stories_page_slug = 'stories';
		}

		// Get URL strategy settings
		$use_base_slug = get_option( 'fictop_use_base_slug', true );

		// ALWAYS create main page - determine slug and content based on settings
		$main_page_slug = '';

		if ( $use_base_slug ) {
			// With base slug: main page lives at /base_slug/
			$main_page_slug = self::resolve_slug_conflict( $base_slug );
		} else {
			// No base slug: main page used as WP front page
			$main_page_slug = self::resolve_slug_conflict( 'fanfiction-home' );
		}

		$main_page_content = self::get_main_page_content();

		// Always create the main page
		$main_page_id = self::create_or_update_page(
			'main',
			__( 'Fanfiction', 'fictopolis' ),
			'',
			$main_page_content,
			$main_page_slug,
			0, // Always root level
			$result
		);

		// Store main page ID
		if ( false !== $main_page_id ) {
			$page_ids['main'] = $main_page_id;

			// Cleanup memory after main page creation
			self::cleanup_memory_during_page_creation();
		}

		// Define all system pages with custom slugs
		$pages = array(
			'login'          => array(
				'title'    => __( 'Login', 'fictopolis' ),
				'slug'     => isset( $custom_slugs['login'] ) ? $custom_slugs['login'] : 'login',
				'template' => 'login',
			),
			'register'       => array(
				'title'    => __( 'Register', 'fictopolis' ),
				'slug'     => isset( $custom_slugs['register'] ) ? $custom_slugs['register'] : 'register',
				'template' => 'register',
			),
			'password-reset' => array(
				'title'    => __( 'Password Reset', 'fictopolis' ),
				'slug'     => isset( $custom_slugs['password-reset'] ) ? $custom_slugs['password-reset'] : 'password-reset',
				'template' => 'password-reset',
			),
			'stories'        => array(
				'title'    => __( 'Stories', 'fictopolis' ),
				'slug'     => $stories_page_slug,
				'template' => 'stories',
			),
			'error'          => array(
				'title'    => __( 'Error', 'fictopolis' ),
				'slug'     => isset( $custom_slugs['error'] ) ? $custom_slugs['error'] : 'error',
				'template' => 'error',
			),
			'maintenance'    => array(
				'title'    => __( 'Maintenance', 'fictopolis' ),
				'slug'     => isset( $custom_slugs['maintenance'] ) ? $custom_slugs['maintenance'] : 'maintenance',
				'template' => 'maintenance',
			),
		);

		// Determine parent ID for child pages
		// If using base slug, pages are children of main page
		// If not using base slug, pages are root-level (parent_id = 0)
		$parent_id = $use_base_slug ? $main_page_id : 0;

		// Create child pages. The dashboard and the members are not WordPress pages.
		$page_count = 0;
		foreach ( $pages as $key => $page_data ) {
			// Resolve slug conflicts if not using base slug
			$page_slug = $use_base_slug ? $page_data['slug'] : self::resolve_slug_conflict( $page_data['slug'] );

			// Use shortcode-based content (WordPress will process on each page view)
			$content = self::get_default_template_content( $key );
			$page_id = self::create_or_update_page(
				$key,
				$page_data['title'],
				$page_data['slug'],
				$content,
				$page_slug,
				$parent_id,
				$result
			);

			if ( false !== $page_id ) {
				$page_ids[ $key ] = $page_id;
			}

			++$page_count;

			// Cleanup memory after every 3 pages
			if ( 0 === $page_count % 3 ) {
				self::cleanup_memory_during_page_creation();
			}
		}

		// Save page IDs
		update_option( 'fictop_system_page_ids', $page_ids );

		// Sync homepage settings using helper
		if ( class_exists( 'Fictop_Homepage_State' ) ) {
			Fictop_Homepage_State::sync_homepage_settings();
		}

		flush_rewrite_rules();

		// Validate only physical WordPress pages (not dynamic pages)
		// Main page should ALWAYS exist now
		$validation_failed = array();
		foreach ( self::REQUIRED_PAGES as $page_key ) {
			if ( empty( $page_ids[ $page_key ] ) ) {
				$validation_failed[] = $page_key;
				continue;
			}

			$page = get_post( $page_ids[ $page_key ] );
			if ( ! $page || 'publish' !== $page->post_status ) {
				$validation_failed[] = $page_key;
			}
		}

		// Build result array
		$success = empty( $result['failed'] ) && empty( $validation_failed );

		// Create navigation menu if pages were created successfully
		if ( $success ) {
			Fictop_Menu::create();
		}

		// Build summary message
		if ( $success ) {
			if ( ! empty( $result['created'] ) ) {
				$message = sprintf(
					/* translators: %d: number of pages created */
					_n(
						'Successfully created %d system page.',
						'Successfully created %d system pages.',
						count( $result['created'] ),
						'fictopolis'
					),
					count( $result['created'] )
				);
			} else {
				$message = __( 'All system pages already exist.', 'fictopolis' );
			}
		} else {
			// Add validation failures to the failed array
			foreach ( $validation_failed as $failed_key ) {
				// Get title for the failed page
				$page_title = $failed_key;
				if ( 'main' === $failed_key ) {
					$page_title = __( 'Fanfiction', 'fictopolis' );
				} elseif ( isset( $pages[ $failed_key ]['title'] ) ) {
					$page_title = $pages[ $failed_key ]['title'];
				}

				$result['failed'][] = array(
					'key'     => $failed_key,
					'title'   => $page_title,
					'message' => __( 'Page validation failed - page does not exist or is not visible.', 'fictopolis' ),
				);
			}

			$failed_count = count( $result['failed'] );
			$message      = sprintf(
				/* translators: %d: number of pages that failed */
				_n(
					'Failed to create %d system page.',
					'Failed to create %d system pages.',
					$failed_count,
					'fictopolis'
				),
				$failed_count
			);
		}

		// Final cleanup
		self::cleanup_memory_during_page_creation();

		// Re-enable slug reservation filter
		self::$creating_system_pages = false;

		return array(
			'success'  => $success,
			'created'  => $result['created'],
			'existing' => $result['existing'],
			'failed'   => $result['failed'],
			'message'  => $message,
		);
	}

	/**
	 * Cleanup memory during page creation
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function cleanup_memory_during_page_creation() {
		// Clear object cache
		wp_cache_flush();

		// Clear wpdb queries log
		global $wpdb;
		$wpdb->queries = array();

		// Force garbage collection
		if ( function_exists( 'gc_collect_cycles' ) ) {
			gc_collect_cycles();
		}
	}

	/**
	 * Resolve slug conflicts by checking for existing pages
	 *
	 * Checks if a page slug already exists. If it does, appends -ff to avoid conflicts.
	 *
	 * @since 1.0.0
	 * @param string $slug The desired slug.
	 * @return string The resolved slug (either original or with -ff appended).
	 */
	private static function resolve_slug_conflict( $slug ) {
		// Check if a page with this slug already exists (excluding our own pages)
		$existing_page = get_page_by_path( $slug );
		$our_page_ids  = get_option( 'fictop_system_page_ids', array() );

		// If page exists and is not one of our pages, append -ff
		if ( $existing_page && ! in_array( $existing_page->ID, $our_page_ids, true ) ) {
			// Check if -ff version exists too
			$ff_slug          = $slug . '-ff';
			$existing_ff_page = get_page_by_path( $ff_slug );

			if ( $existing_ff_page && ! in_array( $existing_ff_page->ID, $our_page_ids, true ) ) {
				// Both original and -ff exist, use -ff-2
				return $slug . '-ff-2';
			}

			return $ff_slug;
		}

		return $slug;
	}

	/**
	 * Create or update a page
	 *
	 * Creates a new page if it doesn't exist, or updates if it does.
	 *
	 * @since 1.0.0
	 * @param string $key         The page key.
	 * @param string $title       The page title.
	 * @param string $slug        The page slug.
	 * @param string $content     The page content.
	 * @param string $post_name   The post name.
	 * @param int    $parent_id   The parent page ID.
	 * @param array  $result      Reference to result tracking array.
	 * @return int|false Page ID on success, false on failure.
	 */
	private static function create_or_update_page( $key, $title, $slug, $content, $post_name, $parent_id = 0, &$result = null ) {
		$page_ids = get_option( 'fictop_system_page_ids', array() );

		// Check for existing page with this key
		$existing_page_id = isset( $page_ids[ $key ] ) ? $page_ids[ $key ] : 0;

		if ( $existing_page_id > 0 ) {
			$existing_page = get_post( $existing_page_id );
			if ( $existing_page && $existing_page->post_name !== $post_name ) {
				// Slug is changing - store redirect
				if ( class_exists( 'Fictop_Slug_Tracker' ) ) {
					Fictop_Slug_Tracker::add_manual_redirect( $existing_page->post_name, $post_name );
				}
			}
		}

		// Check if page already exists
		if ( isset( $page_ids[ $key ] ) ) {
			$existing_page = get_post( $page_ids[ $key ] );
			if ( $existing_page && 'trash' !== $existing_page->post_status ) {
				// Page exists - check if updates are needed
				$needs_update = false;
				$update_data  = array( 'ID' => $page_ids[ $key ] );

				// Check if slug needs updating
				if ( $existing_page->post_name !== $post_name ) {
					$update_data['post_name'] = $post_name;
					$needs_update             = true;
				}

				// Check if parent needs updating
				if ( (int) $existing_page->post_parent !== (int) $parent_id ) {
					$update_data['post_parent'] = $parent_id;
					$needs_update               = true;
				}

				// Perform update if needed
				if ( $needs_update ) {
					wp_update_post( $update_data );
				}

				// Page exists (or was updated), add to existing array
				if ( is_array( $result ) ) {
					$result['existing'][] = $key;
				}
				return $page_ids[ $key ];
			}
		}

		// Use default template content if content is empty
		if ( empty( $content ) ) {
			$content = self::get_default_template_content( $slug );
		}

		// Create new page
		$page_data = array(
			'post_title'   => $title,
			'post_content' => $content,
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_name'    => $post_name,
			'post_parent'  => $parent_id,
		);

		$page_id = wp_insert_post( $page_data );

		// Check for WP_Error
		if ( is_wp_error( $page_id ) ) {
			// Add to failed array with error message
			if ( is_array( $result ) ) {
				$result['failed'][] = array(
					'key'     => $key,
					'title'   => $title,
					'message' => $page_id->get_error_message(),
				);
			}
			fictop_debug_notice( "[Fictop Pages] FAILED to create page '{$key}': title='{$title}', slug='{$post_name}', error=" . $page_id->get_error_message() );
			return false;
		}

		// Assign wrapper template identifier for compatibility with existing page metadata.
		update_post_meta( $page_id, '_wp_page_template', self::get_template_identifier() );

		// Successfully created, add to created array
		if ( is_array( $result ) ) {
			$result['created'][] = $key;
		}

		// Clear any post caches for this specific page
		clean_post_cache( $page_id );

		return $page_id;
	}

	/**
	 * Get the content that the homepage settings give to the main page.
	 *
	 * @since 1.0.28
	 * @return string Page content.
	 */
	public static function get_main_page_content() {
		$homepage_source_id = (int) get_option( 'fictop_homepage_source_id', 0 );
		$homepage_source    = get_option( 'fictop_homepage_source', 'fictopolis_page' );

		if ( 'stories_homepage' === get_option( 'fictop_main_page_mode', 'custom_homepage' ) ) {
			// Without a base slug the stories page itself is the front page of WordPress.
			return self::get_default_template_content( get_option( 'fictop_use_base_slug', true ) ? 'stories' : 'main' );
		}

		if ( 'existing_page' === $homepage_source && $homepage_source_id > 0 ) {
			$existing_page = get_post( $homepage_source_id );
			if ( $existing_page ) {
				return $existing_page->post_content;
			}
		}

		if ( 'wordpress_archive' === $homepage_source ) {
			return '<!-- wp:latest-posts {"postsToShow":10,"displayPostContent":true,"excerptLength":55} /-->';
		}

		return self::get_default_template_content( 'main' );
	}

	/**
	 * Give the main page the content of the current homepage settings, unless someone edited it.
	 *
	 * @since 1.0.28
	 * @param string $previous_content Content that the settings gave before the change.
	 * @return void
	 */
	public static function update_main_page_content( $previous_content ) {
		$page_ids  = get_option( 'fictop_system_page_ids', array() );
		$main_page = isset( $page_ids['main'] ) ? get_post( $page_ids['main'] ) : null;
		if ( ! $main_page ) {
			return;
		}

		$normalize = static function ( $content ) {
			return preg_replace( '/\s+/', ' ', trim( $content ) );
		};
		$content   = self::get_main_page_content();
		if ( $normalize( $main_page->post_content ) !== $normalize( $previous_content ) || $main_page->post_content === $content ) {
			return;
		}

		wp_update_post(
			wp_slash(
				array(
					'ID'           => $main_page->ID,
					'post_content' => $content,
				)
			)
		);
	}

	/**
	 * Get template content for a specific page
	 *
	 * Returns the default template content for system pages.
	 *
	 * @since 1.0.0
	 * @param string $page_slug The page slug.
	 * @return string Template content with shortcodes.
	 */
	public static function get_default_template_content( $page_slug ) {
		$templates = array(
			'main'           => '<!-- wp:shortcode -->[fictopolis-home]<!-- /wp:shortcode -->',
			'login'          => '<!-- wp:paragraph --><p>[fictopolis-login-form]</p><!-- /wp:paragraph -->',
			'register'       => '<!-- wp:paragraph --><p>[fictopolis-register-form]</p><!-- /wp:paragraph -->',
			'password-reset' => '<!-- wp:paragraph --><p>[fictopolis-password-reset-form]</p><!-- /wp:paragraph -->',
			'stories'        => '', // Template file handles all content directly
			'dashboard'      => '', // Template file handles all content directly
			'members'        => '', // Template file handles all content directly
			'error'          => '', // Template file handles all content directly
			'maintenance'    => '', // Template file handles all content directly
		);

		return isset( $templates[ $page_slug ] ) ? $templates[ $page_slug ] : '';
	}

	/**
	 * Get all reserved slugs based on current configuration.
	 *
	 * Returns an array of slugs that cannot be used by regular WordPress pages.
	 * Only applies in no-base-slug mode.
	 *
	 * @since 1.0.0
	 * @return array Array of reserved slugs.
	 */
	public static function get_reserved_slugs() {
		$reserved = array();

		// Get base slug setting
		$use_base_slug = get_option( 'fictop_use_base_slug', true );

		// Only reserve slugs when NOT using base slug
		if ( ! $use_base_slug ) {
			// Add system page slugs
			$page_slugs = get_option( 'fictop_system_page_slugs', array() );
			$reserved   = array_merge( $reserved, array_values( $page_slugs ) );

			// Add dynamic page slugs from URL Manager
			if ( class_exists( 'Fictop_URL_Manager' ) ) {
				$dynamic_slugs = Fictop_URL_Manager::get_instance()->get_slugs();
				$reserved      = array_merge( $reserved, array_values( $dynamic_slugs ) );
			}

			// Add story path
			$story_path = get_option( 'fictop_story_path', 'stories' );
			$reserved[] = $story_path;
			$reserved[] = get_option( 'fictop_series_slug', 'series' );
			$reserved[] = get_option( 'fictop_collections_slug', 'collections' );

			// Add members slug
			$members_slug = get_option( 'fictop_members_slug', 'members' );
			$reserved[]   = $members_slug;

			// Add base slug (in case it's defined but not used)
			$base_slug = get_option( 'fictop_base_slug', 'fanfiction' );
			if ( ! empty( $base_slug ) ) {
				$reserved[] = $base_slug;
			}
		}

		return array_unique( array_filter( $reserved ) );
	}

	/**
	 * Prevent reserved slugs from being used by regular WordPress pages.
	 *
	 * Hooks into wp_insert_post_data to modify slug if it conflicts with plugin slugs.
	 * Only applies in no-base-slug mode.
	 *
	 * @since 1.0.0
	 * @param array $data    An array of slashed, sanitized, and processed post data.
	 * @param array $postarr An array of sanitized (and slashed) but otherwise unmodified post data.
	 * @return array Modified post data.
	 */
	public static function reserve_plugin_urls( $data, $postarr ) {
		// Skip if not a page
		if ( 'page' !== $data['post_type'] ) {
			return $data;
		}

		// Skip during system page creation (wizard/rebuild)
		if ( self::$creating_system_pages ) {
			return $data;
		}

		// Skip if it's one of our system pages
		$our_page_ids = get_option( 'fictop_system_page_ids', array() );
		if ( isset( $postarr['ID'] ) && in_array( $postarr['ID'], $our_page_ids, true ) ) {
			return $data;
		}

		// Only apply in no-base-slug mode
		$use_base_slug = get_option( 'fictop_use_base_slug', true );
		if ( $use_base_slug ) {
			return $data;
		}

		// Get reserved slugs
		$reserved_slugs = self::get_reserved_slugs();

		// Check if slug is reserved
		if ( in_array( $data['post_name'], $reserved_slugs, true ) ) {
			// Append -page to avoid conflict
			$original_slug      = $data['post_name'];
			$data['post_name'] .= '-page';

			// Set admin notice
			set_transient(
				'fictop_slug_conflict',
				array(
					'original' => $original_slug,
					'modified' => $data['post_name'],
				),
				30
			);
		}

		return $data;
	}

	/**
	 * Display admin notice when a slug conflict was resolved.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function slug_conflict_notice() {
		// Only show to users who can change the addresses
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			return;
		}

		$conflict = get_transient( 'fictop_slug_conflict' );
		if ( ! $conflict ) {
			return;
		}

		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Fictopolis:', 'fictopolis' ); ?></strong>
				<?php
				printf(
					/* translators: 1: original slug, 2: modified slug */
					esc_html__( 'The page slug "%1$s" is reserved by the Fictopolis plugin. Your page has been created with the slug "%2$s" instead.', 'fictopolis' ),
					esc_html( $conflict['original'] ),
					esc_html( $conflict['modified'] )
				);
				?>
			</p>
			<p>
				<?php esc_html_e( 'To use custom slugs without conflicts, enable "Base Slug" mode in the plugin URL settings.', 'fictopolis' ); ?>
			</p>
		</div>
		<?php

		delete_transient( 'fictop_slug_conflict' );
	}
}

