<?php
/**
 * Home page: blocks, their settings and the page that shows them.
 */

class HomeTest extends Fictop_Test_Case {

	private $author_id;

	public function set_up() {
		parent::set_up();
		$this->author_id = $this->create_user( 'author', 'fictopolis_author' );
		wp_set_current_user( 0 );
	}

	private function create_main_page( $content ) {
		$page_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => $content,
			)
		);
		update_option( 'fictop_system_page_ids', array( 'main' => $page_id ) );
		update_option( 'fictop_use_base_slug', 1 );

		return $page_id;
	}

	public function test_blocks_keep_their_order_and_the_missing_ones_go_last() {
		$expected = array(
			'search'   => true,
			'welcome'  => false,
			'featured' => true,
			'greeting' => true,
			'continue' => true,
			'updated'  => true,
			'all'      => true,
			'followed' => true,
			'fandoms'  => true,
		);
		$this->assertSame( $expected, Fictop_Home::sanitize_blocks( 'search,-welcome,unknown,featured' ) );
		$this->assertSame( $expected, Fictop_Home::sanitize_blocks( Fictop_Home::get_blocks_text( $expected ) ) );
		$this->assertSame( array_keys( Fictop_Home::get_blocks() ), array_keys( Fictop_Home::sanitize( 'broken' )['blocks'] ) );
	}

	public function test_blocks_show_in_the_chosen_order() {
		$story_id = $this->create_story( $this->author_id, 'Night Train' );
		$this->create_chapter( $story_id );
		update_post_meta( $story_id, Fictop_Featured_Stories::META_IS_FEATURED, '1' );
		update_option(
			Fictop_Home::OPTION_NAME,
			array(
				'blocks' => array(
					'welcome'  => true,
					'featured' => true,
					'search'   => false,
				),
			)
		);

		$html = do_shortcode( '[fictop-home]' );
		$this->assertGreaterThan( strpos( $html, 'fictop-home-welcome' ), strpos( $html, 'fictop-home-featured' ) );
		$this->assertStringNotContainsString( 'fictop-home-search', $html );
		$this->assertStringNotContainsString( 'data-fictop-carousel-step', $html, 'One story needs no arrows.' );
		$this->assertStringNotContainsString( 'fictop-cover-row', $html, 'No story has followers.' );

		wp_set_current_user( $this->author_id );
		$this->assertStringNotContainsString( 'fictop-home-welcome', do_shortcode( '[fictop-home]' ) );
	}

	public function test_people_who_are_logged_in_get_their_own_welcome() {
		$this->assertStringNotContainsString( 'fictop-home-greeting', do_shortcode( '[fictop-home]' ) );

		wp_set_current_user( $this->author_id );
		$html = do_shortcode( '[fictop-home]' );
		$this->assertStringContainsString( 'fictop-home-greeting', $html );
		$this->assertStringContainsString( wp_get_current_user()->display_name, $html );

		$title = fn( $date ) => Fictop_Home::get_greeting( 'Ana', new DateTimeImmutable( $date ) )['title'];
		$this->assertSame( 'Good morning, Ana!', $title( '2026-03-02 08:00' ) );
		$this->assertSame( 'Good evening, Ana!', $title( '2026-03-02 02:00' ) );
		$this->assertSame( 'Merry Christmas, Ana!', $title( '2026-12-25 08:00' ) );
		$this->assertSame( 'Happy New Year, Ana!', $title( '2027-01-01 08:00' ) );

		update_option( Fictop_Home::OPTION_NAME, array( 'member_title' => 'Hello, {name}' ) );
		$this->assertSame( 'Hello, Ana', $title( '2026-12-25 08:00' ) );
	}

	public function test_reader_continues_after_the_last_chapter_read() {
		$reader_id = $this->create_user( 'reader' );
		$story_id  = $this->create_story( $this->author_id );
		$first     = $this->create_chapter( $story_id, 1 );
		$second    = $this->create_chapter( $story_id, 2 );
		$third     = $this->create_chapter( $story_id, 3 );
		wp_set_current_user( $reader_id );

		$this->assertSame( array(), Fictop_Member_Stats::get_unfinished( 0 ) );
		$this->assertSame( array(), Fictop_Member_Stats::get_unfinished( $reader_id ) );

		$this->mark_read( $reader_id, $second );
		$this->assertSame(
			array(
				array(
					'story_id'   => $story_id,
					'chapter_id' => $third,
					'read'       => 1,
					'total'      => 3,
				),
			),
			Fictop_Member_Stats::get_unfinished( $reader_id )
		);

		$this->mark_read( $reader_id, $third );
		$this->assertSame( array(), Fictop_Member_Stats::get_unfinished( $reader_id ) );
		$this->assertGreaterThan( 0, $first );
	}

	private function mark_read( $user_id, $chapter_id ) {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'fictop_interactions',
			array(
				'user_id'          => $user_id,
				'chapter_id'       => $chapter_id,
				'interaction_type' => 'read',
			)
		);
	}

	public function test_homepage_settings_change_only_a_page_nobody_edited() {
		update_option( 'fictop_main_page_mode', 'stories_homepage' );
		$previous = Fictop_Templates::get_main_page_content();
		$page_id  = $this->create_main_page( $previous );

		update_option( 'fictop_main_page_mode', 'custom_homepage' );
		Fictop_Templates::update_main_page_content( $previous );
		$this->assertStringContainsString( '[fictop-home]', get_post( $page_id )->post_content );

		$page_id = $this->create_main_page( 'Mine' );
		Fictop_Templates::update_main_page_content( $previous );
		$this->assertSame( 'Mine', get_post( $page_id )->post_content );
	}

	public function test_blocks_can_replace_another_home_page() {
		update_option( 'fictop_main_page_mode', 'stories_homepage' );
		$page_id = $this->create_main_page( 'Mine' );
		$this->assertFalse( Fictop_Home::is_in_main_page() );

		Fictop_Home::use_in_main_page();
		$this->assertTrue( Fictop_Home::is_in_main_page() );
		$this->assertStringContainsString( '[fictop-home]', get_post( $page_id )->post_content );
		$this->assertSame( 'custom_homepage', get_option( 'fictop_main_page_mode' ) );
	}

	public function test_main_page_with_the_story_list_is_found() {
		update_option( 'fictop_main_page_mode', 'stories_homepage' );
		$page_id = $this->create_main_page( Fictop_Templates::get_default_template_content( 'stories' ) );

		$this->go_to( get_permalink( $page_id ) );

		$this->assertFalse( is_404() );
		$this->assertTrue( is_page( $page_id ) );
	}

	public function test_update_replaces_only_an_old_home_page_nobody_edited() {
		update_option( 'fictop_main_page_mode', 'custom_homepage' );
		update_option( 'fictop_homepage_source', 'fictopolis_page' );
		$old = "<!-- wp:heading {\"level\":1} -->\n<h1>Welcome to the Fanfiction Archive</h1>\n<!-- /wp:heading -->\n"
			. "<!-- wp:paragraph -->\n<p>Discover amazing stories written by talented authors in our community.</p>\n<!-- /wp:paragraph -->\n"
			. '<h2>Browse Stories</h2> <p>Explore our collection of fanfiction stories across multiple genres and fandoms. Find your next favorite read!</p> <a href="/x/">View All Stories</a> '
			. '<h2>Join Our Community</h2> <p>Become part of our creative community! Share your own stories, get feedback from readers, and connect with fellow writers.</p> <a href="/y/">Create Account</a>';

		$update = new ReflectionMethod( 'Fictop_Database_Setup', 'use_home_blocks' );
		$update->setAccessible( true );

		$page_id = $this->create_main_page( $old );
		$update->invoke( null );
		$this->assertStringContainsString( '[fictop-home]', get_post( $page_id )->post_content );

		foreach ( array( str_replace( 'amazing', 'our', $old ), $old . '<!-- wp:image --><img src="/a.png"><!-- /wp:image -->' ) as $edited ) {
			$page_id = $this->create_main_page( $edited );
			$update->invoke( null );
			$this->assertStringNotContainsString( '[fictop-home]', get_post( $page_id )->post_content );
		}
	}
}
