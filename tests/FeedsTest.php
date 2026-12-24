<?php
/**
 * RSS feeds show only what everybody can read, and are valid XML.
 */
class FeedsTest extends Fictop_Test_Case {

	private $author_id;

	public function set_up() {
		parent::set_up();
		$this->author_id = $this->create_user( 'author', 'fictopolis_author' );
	}

	private function read( $story_id = 0 ) {
		$xml = simplexml_load_string( Fictop_Feeds::get_xml( $story_id ) );
		$this->assertNotFalse( $xml, 'Valid XML' );

		return $xml->channel;
	}

	private function get_titles( $channel ) {
		$titles = array();
		foreach ( $channel->item as $item ) {
			$titles[] = (string) $item->title;
		}

		return $titles;
	}

	public function test_feeds_have_the_visible_chapters() {
		$story_id = $this->create_story( $this->author_id, 'Tea &amp; <Sugar>' );
		$chapter  = $this->create_chapter( $story_id );
		wp_update_post( array( 'ID' => $chapter, 'post_content' => "<p>It&nbsp;is &eacute; \x08&amp;</p>" ) );
		$this->create_chapter( $story_id, 2, 'draft' );
		$blocked = $this->create_chapter( $story_id, 3 );
		update_post_meta( $blocked, '_fictop_chapter_blocked', 1 );
		$this->create_chapter( $this->create_story( $this->author_id, 'Hidden', 'draft' ) );
		$other = $this->create_story( $this->author_id, 'Other' );
		$this->create_chapter( $other );

		$site = $this->read();
		$this->assertCount( 2, $site->item );
		$this->assertStringContainsString( 'Tea &', implode( '|', $this->get_titles( $site ) ) );

		$story = $this->read( $story_id );
		$this->assertCount( 1, $story->item );
		$this->assertStringContainsString( 'é &', (string) $story->item[0]->description );
		$this->assertSame( get_permalink( $chapter ), (string) $story->item[0]->link );
	}

	public function test_feed_address_works_after_the_plugin_is_activated_again() {
		global $wp_rewrite;
		$this->set_permalink_structure( '/%postname%/' );
		Fictop_Core::deactivate();

		// The request that activates the plugin does not register its feeds.
		$feeds             = $wp_rewrite->feeds;
		$wp_rewrite->feeds = array_diff( $feeds, array( Fictop_Feeds::FEED ) );
		Fictop_Core::activate();

		$wp_rewrite->feeds = $feeds;
		$rules             = preg_grep( '/^feed\//', array_keys( $wp_rewrite->wp_rewrite_rules() ) );
		$this->assertNotEmpty( preg_grep( '/\b' . Fictop_Feeds::FEED . '\b/', $rules ), implode( ' ', $rules ) );
	}

	public function test_adult_stories_show_only_their_summary() {
		$story_id = $this->create_story( $this->author_id );
		$this->create_chapter( $story_id );
		$this->assertStringContainsString( 'lorem', (string) $this->read( $story_id )->item[0]->description );

		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'fictop_warnings',
			array(
				'slug'    => 'test-adults',
				'name'    => 'Adults',
				'min_age' => 18,
			)
		);
		Fictop_Warnings::save_story_warnings( $story_id, array( $wpdb->insert_id ) );
		Fictop_Settings::update_setting( 'enable_story_age_confirmation', true );
		$this->assertSame( 'Introduction', (string) $this->read( $story_id )->item[0]->description );
	}

	public function test_story_page_links_to_its_feed() {
		$story_id = $this->create_story( $this->author_id );
		$GLOBALS['wp_query'] = new WP_Query( array( 'post_type' => 'fictopolis_story', 'p' => $story_id ) );
		the_post();

		$this->assertStringContainsString( esc_url( Fictop_Feeds::get_url( $story_id ) ), Fictop_Shortcodes_Buttons::action_buttons( array() ) );

		Fictop_Settings::update_setting( 'enable_feeds', false );
		$this->assertStringNotContainsString( 'fictop-button-rss', Fictop_Shortcodes_Buttons::action_buttons( array() ) );
	}
}
