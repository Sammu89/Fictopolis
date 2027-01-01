<?php
/**
 * Maintenance page and error page
 *
 * @package Fictopolis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_System_Pages
 *
 * Shows the maintenance page or the error page in place of the page that the visitor
 * asked for, at the same address.
 *
 * @since 1.0.42
 */
class Fictop_System_Pages {

	/**
	 * Initialize hooks
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'show_maintenance' ), 0 );
		// After the redirects of WordPress and of the plugin.
		add_action( 'template_redirect', array( __CLASS__, 'show_not_found' ), 99 );
	}

	/**
	 * Close the pages of the plugin while the maintenance mode is on.
	 *
	 * The administrators keep their access, and the login page stays open for them.
	 *
	 * @return void
	 */
	public static function show_maintenance() {
		$is_maintenance_page = is_page( self::get_page_id( 'maintenance' ) );

		if ( ! Fictop_Settings::get_setting( 'maintenance_mode', false ) ) {
			// The page says that the site is closed, and it is not.
			if ( $is_maintenance_page && ! self::can_skip_maintenance() ) {
				$main_url = fictop_get_main_url();
				wp_safe_redirect( $main_url ? $main_url : home_url( '/' ) );
				exit;
			}
			return;
		}

		// The chapter of an address is found later, so its story does not count as a plugin page yet.
		$is_plugin_page = $is_maintenance_page
			|| get_query_var( 'fictopolis_story' )
			|| get_query_var( 'fictopolis_chapter' )
			|| Fictop_URL_Manager::get_instance()->is_plugin_page();

		if ( self::can_skip_maintenance()
			|| ! $is_plugin_page
			|| is_page( array_filter( array( self::get_page_id( 'login' ), self::get_page_id( 'password-reset' ) ) ) )
		) {
			return;
		}

		header( 'Retry-After: ' . HOUR_IN_SECONDS );
		self::show( 'maintenance', 503, fictop_get_error_message_by_code( 'maintenance' ) );
	}

	/**
	 * Show the error page for a story, chapter or member that does not exist.
	 *
	 * @return void
	 */
	public static function show_not_found() {
		if ( is_feed() ) {
			return;
		}

		if ( 'member_profile' === get_query_var( 'fictop_page' ) ) {
			$error = get_user_by( 'login', get_query_var( 'fictop_url_member_name' ) ) ? '' : 'invalid_user';
		} elseif ( ! is_404() ) {
			$error = '';
		} elseif ( get_query_var( 'fictopolis_chapter' ) || get_query_var( 'fictop_url_chapter_number' ) || get_query_var( 'fictop_url_chapter_type' ) ) {
			$error = 'invalid_chapter';
		} else {
			$error = get_query_var( 'fictopolis_story' ) ? 'invalid_story' : '';
		}

		if ( $error ) {
			self::show( 'error', 404, fictop_get_error_message_by_code( $error ) );
			set_query_var( 'fictop_error', $error );
		}
	}

	/**
	 * Check whether the current user can use the site during the maintenance.
	 *
	 * @return bool
	 */
	public static function can_skip_maintenance() {
		return current_user_can( 'manage_options' ) || current_user_can( 'manage_fictopolis_settings' );
	}

	/**
	 * Get a message that takes the place of a page: a drawn cover with the name of the
	 * site, a title, a text and what the visitor can do next.
	 *
	 * @since 1.0.43
	 * @param string $cover   Drawing of the cover: 'missing', 'closed' or 'private'.
	 * @param string $title   Title. Empty when the page already shows one.
	 * @param string $text    Text.
	 * @param string $actions Escaped HTML of the search box or of the buttons.
	 * @return string HTML output.
	 */
	public static function get_message_html( $cover, $title, $text, $actions = '' ) {
		$covers                           = array(
			'missing' => array( 3, 5, 'books' ),
			'closed'  => array( 1, 8, 'moon' ),
			'private' => array( 2, 0, 'arches' ),
		);
		list( $seed, $palette, $drawing ) = $covers[ $cover ];

		return sprintf(
			'<section class="fictop-system-message"><div class="fictop-system-message-cover">%1$s</div><div class="fictop-system-message-text">%2$s<p>%3$s</p>%4$s</div></section>',
			Fictop_Auto_Cover::draw( $seed, $palette, $drawing, wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			'' !== $title ? '<h1 class="fictop-title fictop-page-title">' . esc_html( $title ) . '</h1>' : '',
			esc_html( $text ),
			$actions
		);
	}

	/**
	 * Replace the page of this request with a system page.
	 *
	 * @param string $page_key Key of the system page.
	 * @param int    $status   HTTP status.
	 * @param string $message  Message for when the page does not exist, and for feeds.
	 * @return void
	 */
	private static function show( $page_key, $status, $message ) {
		global $wp_query, $post;

		$page_id = self::get_page_id( $page_key );
		if ( is_feed() || ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
			wp_die( esc_html( $message ), '', array( 'response' => (int) $status ) );
		}

		$wp_query->query( array( 'page_id' => $page_id ) );
		$post = $wp_query->post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- This request shows the system page instead.

		status_header( $status );
		nocache_headers();
		remove_action( 'template_redirect', 'redirect_canonical' );
	}

	/**
	 * Get the ID of a system page.
	 *
	 * @param string $page_key Key of the system page.
	 * @return int 0 when the page does not exist.
	 */
	private static function get_page_id( $page_key ) {
		$page_ids = get_option( 'fictop_system_page_ids', array() );

		return isset( $page_ids[ $page_key ] ) ? absint( $page_ids[ $page_key ] ) : 0;
	}
}
