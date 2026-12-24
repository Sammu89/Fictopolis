<?php
/**
 * The maintenance mode and the error page.
 */

class SystemPagesTest extends Fictop_Test_Case {

	private $page_ids = array();

	public function set_up() {
		parent::set_up();

		foreach ( array( 'login', 'stories', 'error', 'maintenance' ) as $key ) {
			$this->page_ids[ $key ] = self::factory()->post->create( array( 'post_type' => 'page', 'post_name' => $key ) );
		}
		update_option( 'fictop_system_page_ids', $this->page_ids );
	}

	public function tear_down() {
		add_action( 'template_redirect', 'redirect_canonical' );
		parent::tear_down();
	}

	private function set_maintenance( $enabled ) {
		$settings                     = get_option( Fictop_Settings::OPTION_NAME, array() );
		$settings['maintenance_mode'] = $enabled;
		update_option( Fictop_Settings::OPTION_NAME, $settings );
	}

	/**
	 * Visit an address. The tests already sent their output, so the headers cannot change.
	 */
	private function visit( $url ) {
		@$this->go_to( $url ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		@Fictop_System_Pages::show_maintenance(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		@Fictop_System_Pages::show_not_found(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	public function test_maintenance_closes_the_pages_of_the_plugin() {
		$story_id = $this->create_story( $this->create_user( 'author' ) );
		$this->create_chapter( $story_id );
		$this->set_maintenance( true );

		$this->visit( get_permalink( $this->page_ids['stories'] ) );
		$this->assertTrue( is_page( $this->page_ids['maintenance'] ) );

		$this->visit( home_url( '/?p=' . $story_id . '&post_type=fictopolis_story' ) );
		$this->assertTrue( is_page( $this->page_ids['maintenance'] ) );
	}

	public function test_maintenance_leaves_the_login_and_the_rest_of_the_site_open() {
		$post_id = self::factory()->post->create();
		$this->set_maintenance( true );

		$this->visit( get_permalink( $this->page_ids['login'] ) );
		$this->assertTrue( is_page( $this->page_ids['login'] ) );

		$this->visit( get_permalink( $post_id ) );
		$this->assertTrue( is_single( $post_id ) );
	}

	public function test_administrators_use_the_site_during_the_maintenance() {
		$this->set_maintenance( true );
		wp_set_current_user( $this->create_user( 'boss', 'administrator' ) );

		$this->visit( get_permalink( $this->page_ids['stories'] ) );
		$this->assertTrue( is_page( $this->page_ids['stories'] ) );
	}

	public function test_pages_stay_open_without_maintenance() {
		$this->visit( get_permalink( $this->page_ids['stories'] ) );
		$this->assertTrue( is_page( $this->page_ids['stories'] ) );
	}

	public function test_a_missing_story_shows_the_error_page() {
		$this->visit( home_url( '/?fictopolis_story=missing' ) );

		$this->assertTrue( is_page( $this->page_ids['error'] ) );
		$this->assertSame( 'invalid_story', get_query_var( 'fictop_error' ) );
	}

	public function test_a_missing_page_of_the_site_keeps_the_page_of_the_theme() {
		$this->visit( home_url( '/?pagename=missing' ) );

		$this->assertTrue( is_404() );
	}

	public function test_the_error_page_offers_a_search_and_other_stories() {
		$story_id = $this->create_story( $this->create_user( 'author' ) );
		$this->create_chapter( $story_id );
		set_query_var( 'fictop_error', 'invalid_story' );

		ob_start();
		include FICTOP_PLUGIN_DIR . 'templates/template-error.php';
		$html = ob_get_clean();

		$this->assertStringContainsString( 'We could not find this story', $html );
		$this->assertStringContainsString( 'fictop-auto-cover', $html );
		$this->assertStringContainsString( 'name="q"', $html );
	}
}
