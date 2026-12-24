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
 *
 * Block themes copy the menu into a Navigation block. The copy keeps the placeholders
 * and the classes, so its links follow the same rules.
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
	 * Whether wp_nav_menu() is preparing a menu.
	 *
	 * @var bool
	 */
	private static $rendering = false;

	/**
	 * Whether the Navigation block being shown already has the Fanfiction submenu.
	 *
	 * @var bool
	 */
	private static $in_navigation_with_submenu = false;

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'pre_wp_nav_menu', array( __CLASS__, 'start_rendering' ) );
		add_filter( 'wp_setup_nav_menu_item', array( __CLASS__, 'set_item_url' ) );
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter_items' ) );
		add_filter( 'block_core_navigation_render_inner_blocks', array( __CLASS__, 'start_navigation_block' ) );
		add_filter( 'render_block_core/navigation', array( __CLASS__, 'end_navigation_block' ) );
		add_filter( 'render_block_core/navigation-link', array( __CLASS__, 'filter_block' ), 10, 2 );
		add_filter( 'render_block_core/navigation-submenu', array( __CLASS__, 'filter_block' ), 10, 2 );
		add_filter( 'get_pages', array( __CLASS__, 'filter_page_lists' ), 10, 2 );
		add_action( 'admin_post_fanfic_add_to_menu', array( __CLASS__, 'handle_add_to_menu' ) );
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

		$added = self::add_items( $menu_id, self::get_items(), 0 );

		return is_wp_error( $added ) ? $added : $menu_id;
	}

	/**
	 * Get the items of the Fanfiction submenu, for a menu that the site already has.
	 *
	 * They are in a single list, because many themes only show two levels.
	 *
	 * @return array<string,array{title:string,parent?:string,visibility?:string}> Items by key.
	 */
	private static function get_submenu_items() {
		$items = array( 'fanfiction' => array( 'title' => __( 'Fanfiction', 'fanfiction-manager' ) ) );
		foreach ( self::get_items() as $key => $item ) {
			if ( ! in_array( $key, array( 'home', 'browse', 'my-stories' ), true ) ) {
				$item['parent'] = 'fanfiction';
				$items[ $key ]  = $item;
			}
		}

		return $items;
	}

	/**
	 * Get the classes of an item.
	 *
	 * @param string $key  Item key.
	 * @param array  $item Item.
	 * @return string Classes.
	 */
	private static function get_item_classes( $key, $item ) {
		return 'fanfic-menu-' . $key . ( isset( $item['visibility'] ) ? ' menu-item-' . $item['visibility'] : '' );
	}

	/**
	 * Add items to the end of a menu.
	 *
	 * @param int   $menu_id  Menu ID.
	 * @param array $items    Items by key.
	 * @param int   $position Position of the last item that the menu has.
	 * @return true|WP_Error
	 */
	private static function add_items( $menu_id, $items, $position ) {
		$item_ids = array();
		foreach ( $items as $key => $item ) {
			$item_id = wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'     => $item['title'],
					'menu-item-url'       => self::PLACEHOLDER_PREFIX . $key,
					'menu-item-status'    => 'publish',
					'menu-item-position'  => ++$position,
					'menu-item-parent-id' => isset( $item['parent'] ) ? $item_ids[ $item['parent'] ] : 0,
					'menu-item-classes'   => self::get_item_classes( $key, $item ),
				)
			);
			if ( is_wp_error( $item_id ) ) {
				return $item_id;
			}
			$item_ids[ $key ] = $item_id;
		}

		return true;
	}

	/**
	 * Get the menus of the site, other than the one that the plugin creates.
	 *
	 * Block themes keep their menus in posts, and the other themes in terms.
	 *
	 * @return array<int,array{name:string,has_items:bool}> Menus by ID.
	 */
	public static function get_site_menus() {
		$menus = array();

		if ( wp_is_block_theme() ) {
			$navigations = get_posts(
				array(
					'post_type'   => 'wp_navigation',
					'post_status' => 'publish',
					'numberposts' => 100,
				)
			);
			foreach ( $navigations as $navigation ) {
				$menus[ $navigation->ID ] = array(
					'name'      => '' === $navigation->post_title ? '#' . $navigation->ID : $navigation->post_title,
					'has_items' => false !== strpos( $navigation->post_content, self::PLACEHOLDER_PREFIX ),
				);
			}

			return $menus;
		}

		foreach ( wp_get_nav_menus() as $menu ) {
			if ( self::NAME !== $menu->name ) {
				$urls                    = wp_list_pluck( (array) wp_get_nav_menu_items( $menu->term_id ), 'url' );
				$menus[ $menu->term_id ] = array(
					'name'      => $menu->name,
					'has_items' => array() !== array_filter( array_map( array( __CLASS__, 'get_placeholder_key' ), $urls ) ),
				);
			}
		}

		return $menus;
	}

	/**
	 * Get the names of the menus that can receive the Fanfiction submenu.
	 *
	 * @return array<int,string> Names by ID.
	 */
	public static function get_available_menus() {
		return wp_list_pluck( wp_list_filter( self::get_site_menus(), array( 'has_items' => false ) ), 'name' );
	}

	/**
	 * Add the Fanfiction submenu to the end of a menu of the site.
	 *
	 * @param int $menu_id Key of get_available_menus().
	 * @return true|WP_Error
	 */
	public static function add_submenu( $menu_id ) {
		if ( ! isset( self::get_available_menus()[ $menu_id ] ) ) {
			return new WP_Error( 'fanfic_menu_unavailable', __( 'This menu does not exist or already has the Fanfiction items.', 'fanfiction-manager' ) );
		}

		if ( wp_is_block_theme() ) {
			$result = wp_update_post(
				array(
					'ID'           => $menu_id,
					'post_content' => wp_slash( get_post_field( 'post_content', $menu_id, 'raw' ) . self::get_submenu_block() ),
				),
				true
			);

			return is_wp_error( $result ) ? $result : true;
		}

		$positions = wp_list_pluck( (array) wp_get_nav_menu_items( $menu_id ), 'menu_order' );

		return self::add_items( $menu_id, self::get_submenu_items(), $positions ? max( $positions ) : 0 );
	}

	/**
	 * Get the Fanfiction submenu as blocks.
	 *
	 * @return string Block markup.
	 */
	private static function get_submenu_block() {
		$links  = '';
		$parent = array();
		foreach ( self::get_submenu_items() as $key => $item ) {
			$attributes = array(
				'label'     => $item['title'],
				'type'      => 'custom',
				'url'       => self::PLACEHOLDER_PREFIX . $key,
				'kind'      => 'custom',
				'className' => self::get_item_classes( $key, $item ),
			);
			if ( isset( $item['parent'] ) ) {
				$links .= get_comment_delimited_block_content( 'navigation-link', $attributes, '' );
			} else {
				$parent = $attributes;
			}
		}

		return get_comment_delimited_block_content( 'navigation-submenu', $parent, $links );
	}

	/**
	 * Remove the Fanfiction items from all the menus of the site.
	 *
	 * @return void
	 */
	public static function remove_from_site_menus() {
		$item_ids = get_posts(
			array(
				'post_type'    => 'nav_menu_item',
				'post_status'  => 'any',
				'numberposts'  => -1,
				'fields'       => 'ids',
				'meta_key'     => '_menu_item_url', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs once, when the data is deleted.
				'meta_value'   => '^' . self::PLACEHOLDER_PREFIX, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'meta_compare' => 'REGEXP',
			)
		);
		foreach ( $item_ids as $item_id ) {
			wp_delete_post( $item_id, true );
		}

		$navigations = get_posts(
			array(
				'post_type'   => 'wp_navigation',
				'post_status' => 'any',
				'numberposts' => -1,
			)
		);
		foreach ( $navigations as $navigation ) {
			if ( false !== strpos( $navigation->post_content, self::PLACEHOLDER_PREFIX ) ) {
				$blocks = array_filter(
					parse_blocks( $navigation->post_content ),
					function ( $block ) {
						return ! isset( $block['attrs']['url'] ) || '' === self::get_placeholder_key( $block['attrs']['url'] );
					}
				);
				wp_update_post(
					array(
						'ID'           => $navigation->ID,
						'post_content' => wp_slash( serialize_blocks( $blocks ) ),
					)
				);
			}
		}
	}

	/**
	 * Show the list of menus to choose from.
	 *
	 * @param int    $selected Chosen menu.
	 * @param string $form     ID of the form that the list belongs to, when it is outside of it.
	 * @return void
	 */
	public static function render_menu_select( $selected = 0, $form = '' ) {
		?>
		<select id="fanfic_menu_id" name="fanfic_menu_id"<?php echo '' === $form ? '' : ' form="' . esc_attr( $form ) . '"'; ?>>
			<option value="0"><?php esc_html_e( 'Do not change my menus', 'fanfiction-manager' ); ?></option>
			<?php foreach ( self::get_available_menus() as $menu_id => $name ) : ?>
				<option value="<?php echo esc_attr( $menu_id ); ?>" <?php selected( $selected, $menu_id ); ?>><?php echo esc_html( $name ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Adds "Fanfiction" to the end of the menu that you choose, with the links to stories, members and account inside it. You can move it or change it later, like any other item.', 'fanfiction-manager' ); ?></p>
		<?php
	}

	/**
	 * Add the submenu to the menu chosen in the settings.
	 *
	 * @return void
	 */
	public static function handle_add_to_menu() {
		check_admin_referer( 'fanfic_add_to_menu' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		$menu_id = isset( $_POST['fanfic_menu_id'] ) ? absint( $_POST['fanfic_menu_id'] ) : 0;
		$args    = array(
			'page' => 'fanfiction-layout',
			'tab'  => 'general',
		);
		if ( $menu_id ) {
			$args['menu_added'] = is_wp_error( self::add_submenu( $menu_id ) ) ? 'false' : 'true';
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) . '#fanfic-menu' );
		exit;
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
			case 'fanfiction':
				return fanfic_get_main_url();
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
	 * Get the item that a placeholder stands for.
	 *
	 * @param string $url Address of a menu item.
	 * @return string Item key, or an empty string when the address is not a placeholder.
	 */
	private static function get_placeholder_key( $url ) {
		return 0 === strpos( $url, self::PLACEHOLDER_PREFIX ) ? substr( $url, strlen( self::PLACEHOLDER_PREFIX ) ) : '';
	}

	/**
	 * Get the class of the items that the current user must not see.
	 *
	 * Any item of any menu can have the class "menu-item-logged-in" or "menu-item-logged-out".
	 *
	 * @return string Class.
	 */
	private static function get_hidden_class() {
		return is_user_logged_in() ? 'menu-item-logged-out' : 'menu-item-logged-in';
	}

	/**
	 * Note that wp_nav_menu() started.
	 *
	 * Only there are the placeholders replaced. The admin screens and the copy that
	 * block themes make would store the address of the moment.
	 *
	 * @param string|null $output Menu, when another plugin already created it.
	 * @return string|null Same value.
	 */
	public static function start_rendering( $output ) {
		self::$rendering = null === $output;

		return $output;
	}

	/**
	 * Replace the placeholder of an item with its address.
	 *
	 * @param object $item Menu item.
	 * @return object Menu item.
	 */
	public static function set_item_url( $item ) {
		$key = self::$rendering && isset( $item->url ) ? self::get_placeholder_key( $item->url ) : '';
		if ( '' !== $key ) {
			$item->url           = self::get_item_url( $key );
			$item->fanfic_hidden = '' === $item->url;
		}

		return $item;
	}

	/**
	 * Remove the items that do not apply to the current user or to the settings.
	 *
	 * @param array $items Menu items.
	 * @return array Menu items to show.
	 */
	public static function filter_items( $items ) {
		self::$rendering = false;
		$hidden_class    = self::get_hidden_class();

		foreach ( $items as $index => $item ) {
			if ( ! empty( $item->fanfic_hidden ) || in_array( $hidden_class, (array) $item->classes, true ) ) {
				unset( $items[ $index ] );
			}
		}

		return $items;
	}

	/**
	 * Apply the same rules to a link in a Navigation block.
	 *
	 * @param string $content HTML of the block.
	 * @param array  $block   Block.
	 * @return string HTML to show.
	 */
	public static function filter_block( $content, $block ) {
		$classes = isset( $block['attrs']['className'] ) ? explode( ' ', $block['attrs']['className'] ) : array();
		if ( in_array( self::get_hidden_class(), $classes, true ) ) {
			return '';
		}

		$key = isset( $block['attrs']['url'] ) ? self::get_placeholder_key( $block['attrs']['url'] ) : '';
		if ( '' === $key ) {
			return $content;
		}

		$url = self::get_item_url( $key );

		return '' === $url ? '' : str_replace( 'href="' . self::PLACEHOLDER_PREFIX . $key . '"', 'href="' . esc_url( $url ) . '"', $content );
	}

	/**
	 * Note whether a Navigation block has the Fanfiction submenu.
	 *
	 * @param iterable $inner_blocks Blocks inside the Navigation block.
	 * @return iterable Same blocks.
	 */
	public static function start_navigation_block( $inner_blocks ) {
		self::$in_navigation_with_submenu = false;
		foreach ( $inner_blocks as $block ) {
			if ( isset( $block->attributes['url'] ) && '' !== self::get_placeholder_key( $block->attributes['url'] ) ) {
				self::$in_navigation_with_submenu = true;
			}
		}

		return $inner_blocks;
	}

	/**
	 * Note that a Navigation block ended.
	 *
	 * @param string $content HTML of the block.
	 * @return string Same HTML.
	 */
	public static function end_navigation_block( $content ) {
		self::$in_navigation_with_submenu = false;

		return $content;
	}

	/**
	 * Keep the pages that nobody opens from a menu out of the automatic lists of pages.
	 *
	 * Many themes show such a list when the site has no menu.
	 *
	 * @param WP_Post[] $pages Pages.
	 * @param array     $args  Arguments of get_pages().
	 * @return WP_Post[] Pages to list.
	 */
	public static function filter_page_lists( $pages, $args ) {
		if ( is_admin() || ! empty( $args['include'] ) ) {
			return $pages;
		}

		$page_ids = (array) get_option( 'fanfic_system_page_ids', array() );
		if ( ! self::$in_navigation_with_submenu ) {
			$hidden = array( 'error', 'maintenance', 'password-reset' );
			if ( is_user_logged_in() ) {
				$hidden[] = 'login';
			}
			if ( is_user_logged_in() || ! get_option( 'users_can_register' ) ) {
				$hidden[] = 'register';
			}
			$page_ids = array_intersect_key( $page_ids, array_flip( $hidden ) );
		}
		$page_ids = array_map( 'absint', $page_ids );

		return array_values(
			array_filter(
				$pages,
				function ( $page ) use ( $page_ids ) {
					return ! isset( $page->ID ) || ! in_array( (int) $page->ID, $page_ids, true );
				}
			)
		);
	}
}
