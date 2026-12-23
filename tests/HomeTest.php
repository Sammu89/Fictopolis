<?php
/**
 * Home page: blocks, their settings and the page that shows them.
 */

class HomeTest extends Fanfic_Test_Case {

	private $author_id;

	public function set_up() {
		parent::set_up();
		$this->author_id = $this->create_user( 'author', 'fanfiction_author' );
		wp_set_current_user( 0 );
	}

	private function create_main_page( $content ) {
		$page_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => $content,
			)
		);
		update_option( 'fanfic_system_page_ids', array( 'main' => $page_id ) );
		update_option( 'fanfic_use_base_slug', 1 );

		return $page_id;
	}

	public function test_form_keeps_the_order_and_the_choice_of_blocks() {
		$settings = Fanfic_Home::from_form(
			array(
				'order'         => array( 'search', 'welcome', 'unknown', array( 'broken' ), 'featured' ),
				'enabled'       => array( 'search', 'featured', 'unknown' ),
				'welcome_title' => 'Hello <script>alert(1)</script>',
				'welcome_text'  => "One\nTwo",
			)
		);

		$this->assertSame(
			array(
				'search'   => true,
				'welcome'  => false,
				'featured' => true,
				'continue' => true,
				'updated'  => true,
				'followed' => true,
				'fandoms'  => true,
			),
			$settings['blocks']
		);
		$this->assertSame( 'Hello', $settings['welcome_title'] );
		$this->assertSame( "One\nTwo", $settings['welcome_text'] );
		$this->assertSame( array_keys( Fanfic_Home::get_blocks() ), array_keys( Fanfic_Home::sanitize( 'broken' )['blocks'] ) );
	}

	public function test_blocks_show_in_the_chosen_order() {
		$story_id = $this->create_story( $this->author_id, 'Night Train' );
		$this->create_chapter( $story_id );
		update_post_meta( $story_id, Fanfic_Featured_Stories::META_IS_FEATURED, '1' );
		update_option(
			Fanfic_Home::OPTION_NAME,
			array(
				'blocks'        => array(
					'welcome'  => true,
					'featured' => true,
					'search'   => false,
				),
				'welcome_title' => 'Hello & welcome',
			)
		);

		$html = do_shortcode( '[fanfic-home]' );
		$this->assertStringContainsString( 'Hello &amp; welcome', $html );
		$this->assertGreaterThan( strpos( $html, 'fanfic-home-welcome' ), strpos( $html, 'fanfic-home-featured' ) );
		$this->assertStringNotContainsString( 'fanfic-home-search', $html );
		$this->assertStringNotContainsString( 'data-fanfic-carousel-step', $html, 'One story needs no arrows.' );
		$this->assertStringNotContainsString( 'fanfic-cover-row', $html, 'No story has followers.' );

		wp_set_current_user( $this->author_id );
		$this->assertStringNotContainsString( 'fanfic-home-welcome', do_shortcode( '[fanfic-home]' ) );
	}

	public function test_reader_continues_after_the_last_chapter_read() {
		$reader_id = $this->create_user( 'reader' );
		$story_id  = $this->create_story( $this->author_id );
		$first     = $this->create_chapter( $story_id, 1 );
		$second    = $this->create_chapter( $story_id, 2 );
		$third     = $this->create_chapter( $story_id, 3 );
		wp_set_current_user( $reader_id );

		$this->assertSame( array(), Fanfic_Home::get_next_chapter( 0 ) );
		$this->assertSame( array(), Fanfic_Home::get_next_chapter( $reader_id ) );

		$this->mark_read( $reader_id, $second );
		$this->assertSame(
			array(
				'story_id'   => $story_id,
				'chapter_id' => $third,
				'read'       => 1,
				'total'      => 3,
			),
			Fanfic_Home::get_next_chapter( $reader_id )
		);

		$this->mark_read( $reader_id, $third );
		$this->assertSame( array(), Fanfic_Home::get_next_chapter( $reader_id ) );
		$this->assertGreaterThan( 0, $first );
	}

	private function mark_read( $user_id, $chapter_id ) {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'fanfic_interactions',
			array(
				'user_id'          => $user_id,
				'chapter_id'       => $chapter_id,
				'interaction_type' => 'read',
			)
		);
	}

	public function test_homepage_settings_change_only_a_page_nobody_edited() {
		update_option( 'fanfic_main_page_mode', 'stories_homepage' );
		$previous = Fanfic_Templates::get_main_page_content();
		$page_id  = $this->create_main_page( $previous );

		update_option( 'fanfic_main_page_mode', 'custom_homepage' );
		Fanfic_Templates::update_main_page_content( $previous );
		$this->assertStringContainsString( '[fanfic-home]', get_post( $page_id )->post_content );

		$page_id = $this->create_main_page( 'Mine' );
		Fanfic_Templates::update_main_page_content( $previous );
		$this->assertSame( 'Mine', get_post( $page_id )->post_content );
	}

	public function test_blocks_can_replace_another_home_page() {
		update_option( 'fanfic_main_page_mode', 'stories_homepage' );
		$page_id = $this->create_main_page( 'Mine' );
		$this->assertFalse( Fanfic_Home::is_in_main_page() );

		Fanfic_Home::use_in_main_page();
		$this->assertTrue( Fanfic_Home::is_in_main_page() );
		$this->assertStringContainsString( '[fanfic-home]', get_post( $page_id )->post_content );
		$this->assertSame( 'custom_homepage', get_option( 'fanfic_main_page_mode' ) );
	}

	public function test_main_page_with_the_story_list_is_found() {
		update_option( 'fanfic_main_page_mode', 'stories_homepage' );
		$page_id = $this->create_main_page( Fanfic_Templates::get_default_template_content( 'stories' ) );

		$this->go_to( get_permalink( $page_id ) );

		$this->assertFalse( is_404() );
		$this->assertTrue( is_page( $page_id ) );
	}

	public function test_update_replaces_only_an_old_home_page_nobody_edited() {
		update_option( 'fanfic_main_page_mode', 'custom_homepage' );
		update_option( 'fanfic_homepage_source', 'fanfiction_page' );
		$old = "<!-- wp:heading {\"level\":1} -->\n<h1>Welcome to the Fanfiction Archive</h1>\n<!-- /wp:heading -->\n"
			. "<!-- wp:paragraph -->\n<p>Discover amazing stories written by talented authors in our community.</p>\n<!-- /wp:paragraph -->\n"
			. '<h2>Browse Stories</h2> <p>Explore our collection of fanfiction stories across multiple genres and fandoms. Find your next favorite read!</p> <a href="/x/">View All Stories</a> '
			. '<h2>Join Our Community</h2> <p>Become part of our creative community! Share your own stories, get feedback from readers, and connect with fellow writers.</p> <a href="/y/">Create Account</a>';

		$update = new ReflectionMethod( 'Fanfic_Database_Setup', 'use_home_blocks' );
		$update->setAccessible( true );

		$page_id = $this->create_main_page( $old );
		$update->invoke( null );
		$this->assertStringContainsString( '[fanfic-home]', get_post( $page_id )->post_content );

		foreach ( array( str_replace( 'amazing', 'our', $old ), $old . '<!-- wp:image --><img src="/a.png"><!-- /wp:image -->' ) as $edited ) {
			$page_id = $this->create_main_page( $edited );
			$update->invoke( null );
			$this->assertStringNotContainsString( '[fanfic-home]', get_post( $page_id )->post_content );
		}
	}
}
