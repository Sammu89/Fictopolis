<?php
/**
 * The Fanfiction menu has a fixed order and shows each person only what applies to them.
 */
class MenuTest extends Fanfic_Test_Case {

	public function set_up() {
		parent::set_up();

		$this->set_permalink_structure( '/%postname%/' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		Fanfic_Templates::create_system_pages( 'fanfiction' );
		wp_set_current_user( 0 );
		update_option( 'users_can_register', 1 );
	}

	private function render() {
		return wp_nav_menu(
			array(
				'menu' => Fanfic_Menu::NAME,
				'echo' => false,
			)
		);
	}

	/**
	 * Titles in order, with the items of a submenu after a dash.
	 */
	private function titles() {
		$titles  = array();
		$collect = function ( $items ) use ( &$titles ) {
			foreach ( $items as $item ) {
				$titles[] = ( $item->menu_item_parent ? '- ' : '' ) . $item->title;
			}
			return $items;
		};
		add_filter( 'wp_nav_menu_objects', $collect, 20 );
		$this->render();
		remove_filter( 'wp_nav_menu_objects', $collect, 20 );

		return $titles;
	}

	private function set_fandoms( $enabled ) {
		$settings                                 = get_option( 'fanfic_settings', array() );
		$settings['enable_fandom_classification'] = $enabled;
		update_option( 'fanfic_settings', $settings );
	}

	public function test_visitor_sees_browse_and_the_ways_in() {
		$this->set_fandoms( true );

		$this->assertSame(
			array( 'Home', 'Browse', '- All Stories', '- By fandom', '- By genre', '- Recently updated', '- Most popular', 'Members', 'Login', 'Register' ),
			$this->titles()
		);
		$this->assertStringNotContainsString( '#fanfic-', $this->render() );
	}

	public function test_member_sees_the_dashboard_with_its_submenu() {
		$this->set_fandoms( true );
		wp_set_current_user( $this->create_user( 'member' ) );

		$this->assertSame(
			array( 'Home', 'Browse', '- All Stories', '- By fandom', '- By genre', '- Recently updated', '- Most popular', 'Members', 'Write a story', 'Dashboard', '- My Stories', '- Edit Profile', '- Logout' ),
			$this->titles()
		);
	}

	public function test_items_follow_the_settings() {
		$this->set_fandoms( false );
		update_option( 'users_can_register', 0 );

		$titles = $this->titles();
		$this->assertNotContains( '- By fandom', $titles );
		$this->assertNotContains( 'Register', $titles );
	}

	public function test_suspended_member_cannot_write() {
		$user_id = $this->create_user( 'suspended', 'fanfiction_banned_user' );
		wp_set_current_user( $user_id );

		$this->assertNotContains( 'Write a story', $this->titles() );
	}

	public function test_logout_link_belongs_to_the_current_member() {
		wp_set_current_user( $this->create_user( 'leaving' ) );

		$this->assertStringContainsString( '_wpnonce=' . wp_create_nonce( 'log-out' ), $this->render() );
	}

	public function test_block_themes_follow_the_same_rules() {
		$this->set_fandoms( false );
		$blocks = WP_Classic_To_Block_Menu_Converter::convert( wp_get_nav_menu_object( Fanfic_Menu::NAME ) );
		$render = function () use ( $blocks ) {
			return do_blocks( '<!-- wp:navigation {"overlayMenu":"never"} -->' . $blocks . '<!-- /wp:navigation -->' );
		};

		$visitor = $render();
		$this->assertStringContainsString( 'href="' . esc_url( fanfic_get_login_url() ) . '"', $visitor );
		$this->assertStringNotContainsString( 'By fandom', $visitor );
		$this->assertStringNotContainsString( 'Dashboard', $visitor );
		$this->assertStringNotContainsString( '#fanfic-', $visitor );

		wp_set_current_user( $this->create_user( 'member' ) );
		$member = $render();
		$this->assertStringContainsString( '_wpnonce=' . wp_create_nonce( 'log-out' ), $member );
		$this->assertStringNotContainsString( 'Register', $member );
		$this->assertStringNotContainsString( '#fanfic-', $member );
	}

	public function test_stored_items_keep_the_placeholders() {
		$this->render();
		$items = wp_get_nav_menu_items( Fanfic_Menu::NAME );

		$this->assertSame( '#fanfic-home', $items[0]->url );
	}

	public function test_new_addresses_keep_the_changes_made_by_hand() {
		$menu_id = wp_get_nav_menu_object( Fanfic_Menu::NAME )->term_id;
		wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'  => 'Rules',
				'menu-item-url'    => 'https://example.org/rules/',
				'menu-item-status' => 'publish',
			)
		);
		$before = count( wp_get_nav_menu_items( $menu_id ) );

		$slugs            = get_option( 'fanfic_system_page_slugs', array() );
		$slugs['stories'] = 'library';
		update_option( 'fanfic_system_page_slugs', $slugs );
		Fanfic_Templates::create_system_pages( 'fanfiction' );

		$this->assertCount( $before, wp_get_nav_menu_items( $menu_id ) );
		$this->assertStringContainsString( 'Rules', $this->render() );
		$this->assertStringContainsString( fanfic_get_story_archive_url(), $this->render() );
	}
}
