<?php
/**
 * Every shortcode of the plugin must work anywhere an administrator writes it.
 *
 * @package Fictopolis
 */

class ShortcodesTest extends Fictop_Test_Case {

	public function test_the_buttons_of_a_sharing_plugin_take_the_place_of_the_share_button() {
		$this->assertSame( '', Fictop_Share::get_buttons( 'https://example.org/', 'Title' ) );

		update_option( Fictop_Settings::OPTION_NAME, array( 'share_buttons' => 'plugin' ) + Fictop_Settings::get_default_settings() );
		$this->assertSame( '', Fictop_Share::get_buttons( 'https://example.org/', 'Title' ), 'Without a sharing plugin, the button of Fictopolis stays.' );

		add_shortcode( 'addtoany', fn( $atts ) => esc_html( $atts['url'] . '|' . $atts['title'] ) );
		$html = Fictop_Share::get_buttons( 'https://example.org/', 'A "good" [story]' );
		remove_shortcode( 'addtoany' );
		$this->assertStringContainsString( 'https://example.org/|A ”good” (story)', $html );
	}

	/**
	 * Get the names of the shortcodes of the plugin.
	 *
	 * @return string[]
	 */
	private static function get_own_tags() {
		global $shortcode_tags;

		return array_keys(
			array_filter(
				$shortcode_tags,
				static function ( $callback ) {
					return is_array( $callback ) && is_string( $callback[0] ) && 0 === strpos( $callback[0], 'Fictop_' );
				}
			)
		);
	}

	/**
	 * Get the text of a shortcode, without HTML.
	 */
	private static function get_text( $tag ) {
		return trim( wp_strip_all_tags( do_shortcode( "[$tag]" ) ) );
	}

	/**
	 * Open the profile page of a member, as a visitor does.
	 */
	private function open_profile( $login ) {
		$this->go_to( home_url( '/?fictop_page=members&member_name=' . $login ) );
	}

	public function test_no_shortcode_breaks_a_page() {
		$story_id        = self::factory()->post->create( array( 'post_type' => 'fictopolis_story' ) );
		$GLOBALS['post'] = get_post( $story_id );

		$tags = self::get_own_tags();
		foreach ( $tags as $tag ) {
			$this->assertNotSame( "[$tag]", do_shortcode( "[$tag]" ), $tag );
		}

		$this->assertGreaterThan( 50, count( $tags ) );
	}

	public function test_templates_and_help_only_name_shortcodes_that_exist() {
		// The page templates replace the action buttons themselves.
		$known = array_merge( self::get_own_tags(), array( 'fictopolis-action-buttons', 'content-actions' ) );
		$files = array_merge(
			glob( FICTOP_PLUGIN_DIR . 'templates/*.php' ),
			array(
				FICTOP_PLUGIN_DIR . 'includes/class-fictop-settings.php',
				FICTOP_PLUGIN_DIR . 'includes/class-fictop-taxonomies-admin.php',
				FICTOP_PLUGIN_DIR . 'includes/class-fictop-templates.php',
				FICTOP_PLUGIN_DIR . 'docs/shortcodes.md',
				FICTOP_PLUGIN_DIR . 'docs/backend/shortcodes.md',
			)
		);

		$count = 0;
		foreach ( $files as $file ) {
			preg_match_all( '/\[((?:fictop|fictopolis|story|chapter|chapters|author|user|url|edit|comment|comments|more)-[a-z-]+)[\] ]/', file_get_contents( $file ), $matches );
			foreach ( $matches[1] as $tag ) {
				$this->assertContains( $tag, $known, basename( $file ) );
				$count++;
			}
		}

		$this->assertGreaterThan( 50, $count );
	}

	public function test_profile_shows_the_numbers_of_its_member() {
		$admin = $this->create_user( 'boss', 'administrator' );
		$maria = $this->create_user( 'maria', 'fictopolis_author' );
		for ( $i = 1; $i <= 3; $i++ ) {
			$this->create_story( $admin, "Boss story $i" );
		}
		$story_id = $this->create_story( $maria, 'Maria story' );
		$this->create_chapter( $story_id, 1 );
		$this->create_chapter( $story_id, 2 );

		$this->open_profile( 'maria' );

		$this->assertSame( '1', self::get_text( 'author-story-count' ) );
		$this->assertSame( '2', self::get_text( 'author-total-chapters' ) );
		$this->assertSame( '300', self::get_text( 'author-total-words' ) );
		$this->assertSame( '0', self::get_text( 'author-total-views' ) );
		$this->assertMatchesRegularExpression( '/1\s*Story\s*2\s*Chapters\s*0\s*Views/', self::get_text( 'author-stats' ) );
		foreach ( array( 'author-story-list', 'author-ongoing-stories' ) as $tag ) {
			$this->assertStringContainsString( 'Maria story', do_shortcode( "[$tag]" ), $tag );
			$this->assertStringNotContainsString( 'Boss story', do_shortcode( "[$tag]" ), $tag );
		}
		$this->assertStringContainsString( 'width=\'200\'', do_shortcode( '[author-avatar size="200"]' ) );
	}

	public function test_profile_of_a_member_without_stories_shows_zero() {
		// The page itself belongs to user 1.
		$this->create_chapter( $this->create_story( 1 ) );
		$this->create_user( 'maria', 'fictopolis_author' );

		$this->open_profile( 'maria' );

		$this->assertMatchesRegularExpression( '/0\s*Stories\s*0\s*Chapters\s*0\s*Views/', self::get_text( 'author-stats' ) );
	}

	public function test_numbers_follow_what_the_author_publishes() {
		$author   = $this->create_user( 'maria', 'fictopolis_author' );
		$story_id = $this->create_story( $author, 'First story' );
		$this->create_chapter( $story_id, 1 );
		$GLOBALS['post'] = get_post( $story_id );

		$tags = array( 'author-story-count', 'author-total-chapters', 'author-total-words', 'story-chapters', 'story-word-count-estimate' );
		$this->assertSame( array( '1', '1', '150', '1', '150' ), array_map( array( __CLASS__, 'get_text' ), $tags ) );
		$this->assertStringNotContainsString( 'Second story', do_shortcode( '[author-story-list]' ) );

		$chapter_id = $this->create_chapter( $story_id, 2 );
		$this->create_chapter( $this->create_story( $author, 'Second story' ), 1 );
		$this->assertSame( array( '2', '3', '450', '2', '300' ), array_map( array( __CLASS__, 'get_text' ), $tags ) );
		$this->assertStringContainsString( 'Second story', do_shortcode( '[author-story-list]' ) );

		wp_delete_post( $chapter_id, true );
		$this->assertSame( array( '2', '2', '300', '1', '150' ), array_map( array( __CLASS__, 'get_text' ), $tags ) );
	}

	public function test_a_visitor_does_not_get_the_chapter_count_of_the_author() {
		$author   = $this->create_user( 'maria', 'fictopolis_author' );
		$story_id = $this->create_story( $author );
		$this->create_chapter( $story_id, 1 );
		$this->create_chapter( $story_id, 2, 'draft' );
		$GLOBALS['post'] = get_post( $story_id );

		wp_set_current_user( $author );
		$this->assertSame( '2', self::get_text( 'story-chapters' ) );

		wp_set_current_user( 0 );
		$this->assertSame( '1', self::get_text( 'story-chapters' ) );
	}

	public function test_comments_show_nothing_on_the_wrong_page() {
		$author     = $this->create_user( 'maria', 'fictopolis_author' );
		$story_id   = $this->create_story( $author );
		$chapter_id = $this->create_chapter( $story_id );

		$GLOBALS['post'] = get_post( $chapter_id );
		$this->assertSame( '', do_shortcode( '[story-comments]' ) );
		$this->assertNotSame( '', do_shortcode( '[chapter-comments]' ) );

		$GLOBALS['post'] = get_post( $story_id );
		$this->assertSame( '', do_shortcode( '[chapter-comments]' ) );
		$this->assertNotSame( '', do_shortcode( '[story-comments]' ) );
	}
}
