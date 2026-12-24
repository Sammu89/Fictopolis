<?php
/**
 * Navigation menu that the plugin creates.
 *
 * @package FanfictionManager
 * @since 1.0.38
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Menu
 *
 * The items store a placeholder, such as "#fanfic-browse", instead of an address.
 * The address is found when the menu is shown, so it follows the settings of the
 * site and the current user, and the menu never has to be created again.
 */
class Fanfic_Menu {

	/**
	 * Name of the menu.
	 */
	const NAME = 'Fanfiction Automatic Menu';

	/**
	 * Start of the placeholders.
	 */
	const PLACEHOLDER_PREFIX = '#fanfic-';

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'wp_setup_nav_menu_item', array( __CLASS__, 'set_item_url' ) );
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter_items' ) );
	}

	/**
	 * Get the items, in order.
	 *
	 * @return array<string,array{title:string,parent?:string,visibility?:string}> Items by key.
	 */
	private static function get_items() {
		return array(
			'home'         => array( 'title' => __( 'Home', 'fanfiction-manager' ) ),
			'browse'       => array( 'title' => __( 'Browse', 'fanfiction-manager' ) ),
			'all-stories'  => array(
				'title'  => __( 'All Stories', 'fanfiction-manager' ),
				'parent' => 'browse',
			),
			'fandoms'      => array(
				'title'  => _x( 'By fandom', 'menu item', 'fanfiction-manager' ),
				'parent' => 'browse',
			),
			'genres'       => array(
				'title'  => _x( 'By genre', 'menu item', 'fanfiction-manager' ),
				'parent' => 'browse',
			),
			'updated'      => array(
				'title'  => _x( 'Recently updated', 'menu item', 'fanfiction-manager' ),
				'parent' => 'browse',
			),
			'popular'      => array(
				'title'  => _x( 'Most popular', 'menu item', 'fanfiction-manager' ),
				'parent' => 'browse',
			),
			'members'      => array( 'title' => __( 'Members', 'fanfiction-manager' ) ),
			'create-story' => array(
				'title'      => _x( 'Write a story', 'menu item', 'fanfiction-manager' ),
				'visibility' => 'logged-in',
			),
			'dashboard'    => array(
				'title'      => __( 'Dashboard', 'fanfiction-manager' ),
				'visibility' => 'logged-in',
			),
			'my-stories'   => array(
				'title'      => __( 'My Stories', 'fanfiction-manager' ),
				'parent'     => 'dashboard',
				'visibility' => 'logged-in',
			),
			'edit-profile' => array(
				'title'      => __( 'Edit Profile', 'fanfiction-manager' ),
				'parent'     => 'dashboard',
				'visibility' => 'logged-in',
			),
			'logout'       => array(
				'title'      => _x( 'Logout', 'menu item', 'fanfiction-manager' ),
				'parent'     => 'dashboard',
				'visibility' => 'logged-in',
			),
			'login'        => array(
				'title'      => _x( 'Login', 'menu item', 'fanfiction-manager' ),
				'visibility' => 'logged-out',
			),
			'register'     => array(
				'title'      => _x( 'Register', 'menu item', 'fanfiction-manager' ),
				'visibility' => 'logged-out',
			),
		);
	}

	/**
	 * Create the menu. A menu that already has items stays as the site left it.
	 *
	 * @return int|WP_Error Menu ID on success, WP_Error on failure.
	 */
	public static function create() {
		$menu    = wp_get_nav_menu_object( self::NAME );
		$menu_id = $menu ? $menu->term_id : wp_create_nav_menu( self::NAME );

		if ( is_wp_error( $menu_id ) || ( $menu && wp_get_nav_menu_items( $menu_id ) ) ) {
			return $menu_id;
		}

		$item_ids = array();
		$position = 0;
		foreach ( self::get_items() as $key => $item ) {
			$classes = 'fanfic-menu-' . $key;
			if ( isset( $item['visibility'] ) ) {
				$classes .= ' menu-item-' . $item['visibility'];
			}

			$item_id = wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'     => $item['title'],
					'menu-item-url'       => self::PLACEHOLDER_PREFIX . $key,
					'menu-item-status'    => 'publish',
					'menu-item-position'  => ++$position,
					'menu-item-parent-id' => isset( $item['parent'] ) ? $item_ids[ $item['parent'] ] : 0,
					'menu-item-classes'   => $classes,
				)
			);
			if ( is_wp_error( $item_id ) ) {
				return $item_id;
			}
			$item_ids[ $key ] = $item_id;
		}

		return $menu_id;
	}

	/**
	 * Get the address of an item for the current user.
	 *
	 * @param string $key Item key.
	 * @return string Address, or an empty string when the item does not apply.
	 */
	private static function get_item_url( $key ) {
		switch ( $key ) {
			case 'home':
				return home_url( '/' );
			case 'browse':
			case 'all-stories':
				return fanfic_get_story_archive_url();
			case 'fandoms':
				return Fanfic_Fandoms::is_enabled() ? add_query_arg( 'fandom', 'all', fanfic_get_story_archive_url() ) : '';
			case 'genres':
				return add_query_arg( 'genre', 'all', fanfic_get_story_archive_url() );
			case 'updated':
				return add_query_arg( 'sort', 'updated', fanfic_get_story_archive_url() );
			case 'popular':
				return add_query_arg( 'sort', 'popularity', fanfic_get_story_archive_url() );
			case 'members':
				return fanfic_get_members_url();
			case 'create-story':
				return fanfic_is_user_suspended( get_current_user_id() ) ? '' : fanfic_get_create_story_url();
			case 'dashboard':
				return fanfic_get_dashboard_url();
			case 'my-stories':
				return fanfic_get_dashboard_url() . '#my-stories';
			case 'edit-profile':
				return fanfic_get_edit_profile_url();
			case 'logout':
				return wp_logout_url( home_url( '/' ) );
			case 'login':
				return fanfic_get_login_url();
			case 'register':
				return get_option( 'users_can_register' ) ? fanfic_get_register_url() : '';
		}

		return '';
	}

	/**
	 * Replace the placeholder of an item with its address.
	 *
	 * The admin screens keep the placeholder, because saving the menu there would
	 * store the address.
	 *
	 * @param object $item Menu item.
	 * @return object Menu item.
	 */
	public static function set_item_url( $item ) {
		if ( ! is_admin() && isset( $item->url ) && 0 === strpos( $item->url, self::PLACEHOLDER_PREFIX ) ) {
			$item->url           = self::get_item_url( substr( $item->url, strlen( self::PLACEHOLDER_PREFIX ) ) );
			$item->fanfic_hidden = '' === $item->url;
		}

		return $item;
	}

	/**
	 * Remove the items that do not apply to the current user or to the settings.
	 *
	 * Any item of any menu can have the class "menu-item-logged-in" or "menu-item-logged-out".
	 *
	 * @param array $items Menu items.
	 * @return array Menu items to show.
	 */
	public static function filter_items( $items ) {
		$hidden_class = is_user_logged_in() ? 'menu-item-logged-out' : 'menu-item-logged-in';

		foreach ( $items as $key => $item ) {
			if ( ! empty( $item->fanfic_hidden ) || in_array( $hidden_class, (array) $item->classes, true ) ) {
				unset( $items[ $key ] );
			}
		}

		return $items;
	}
}
