<?php
/**
 * Database updates for sites that already have the plugin.
 */

class UpgradeTest extends WP_UnitTestCase {

	private $columns;

	public function set_up() {
		parent::set_up();
		global $wpdb;
		$this->columns = "{$wpdb->prefix}fictop_email_subscriptions MODIFY subscription_type";

		// Change the real tables, as an update does. The test creates no users or posts,
		// because changing a table saves the changes made before it.
		remove_filter( 'query', array( $this, '_create_temporary_tables' ) );
		remove_filter( 'query', array( $this, '_drop_temporary_tables' ) );
	}

	public function test_series_are_added_to_an_existing_site() {
		global $wpdb;
		$template = get_option( 'fictop_shortcode_story_view' );
		$wpdb->query( "DROP TABLE {$wpdb->prefix}fictop_series_stories" );
		$wpdb->query( "ALTER TABLE {$this->columns} enum('story','author') NOT NULL" );
		update_option( 'fictop_shortcode_story_view', "<header>\n\t[fictop-story-title with-badge]\n\t<p>Mine</p>\n</header>" );
		update_option( 'rewrite_rules', array( 'old' => 'rule' ) );
		update_option( Fictop_Database_Setup::VERSION_OPTION, '2.7.0' );

		$result = Fictop_Database_Setup::init();

		$updated = get_option( 'fictop_shortcode_story_view' );
		$rules   = get_option( 'rewrite_rules' );
		update_option( Fictop_Database_Setup::VERSION_OPTION, '2.7.0' );
		Fictop_Database_Setup::init();
		$updated_twice = get_option( 'fictop_shortcode_story_view' );
		delete_option( 'fictop_shortcode_story_view' );
		update_option( Fictop_Database_Setup::VERSION_OPTION, '2.7.0' );
		Fictop_Database_Setup::init();
		$never_saved = get_option( 'fictop_shortcode_story_view' );
		if ( false !== $template ) {
			update_option( 'fictop_shortcode_story_view', $template );
		}

		$this->assertTrue( $result );
		$this->assertSame( Fictop_Database_Setup::DB_VERSION, get_option( Fictop_Database_Setup::VERSION_OPTION ) );
		$this->assertSame( "{$wpdb->prefix}fictop_series_stories", $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}fictop_series_stories'" ) );
		$this->assertStringContainsString( "'series'", $wpdb->get_row( "SHOW COLUMNS FROM {$wpdb->prefix}fictop_email_subscriptions LIKE 'subscription_type'" )->Type );
		$this->assertSame( "<header>\n\t[fictop-story-title with-badge]\n\t[story-age-badge]\n\t[story-series]\n\t<p>Mine</p>\n</header>", $updated );
		$this->assertSame( $updated, $updated_twice );
		$this->assertFalse( $never_saved );
		$this->assertFalse( $rules );
	}

	public function test_collections_are_added_to_an_existing_site() {
		global $wpdb;
		$template = get_option( 'fictop_shortcode_story_view' );
		$wpdb->query( "DROP TABLE {$wpdb->prefix}fictop_collection_stories" );
		update_option( 'fictop_shortcode_story_view', "<div>\n\t[fictopolis-action-buttons]\n\t<p>Mine</p>\n</div>" );
		update_option( Fictop_Database_Setup::VERSION_OPTION, '2.8.0' );

		$result  = Fictop_Database_Setup::init();
		$updated = get_option( 'fictop_shortcode_story_view' );
		if ( false !== $template ) {
			update_option( 'fictop_shortcode_story_view', $template );
		} else {
			delete_option( 'fictop_shortcode_story_view' );
		}

		$this->assertTrue( $result );
		$this->assertSame( "{$wpdb->prefix}fictop_collection_stories", $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}fictop_collection_stories'" ) );
		$this->assertSame( "<div>\n\t[fictopolis-action-buttons]\n\t[story-collections]\n\t[more-from-author]\n\t<p>Mine</p>\n</div>", $updated );
	}

	public function test_action_buttons_move_under_the_title_of_an_existing_template() {
		$template = get_option( 'fictop_shortcode_story_view' );
		update_option( 'fictop_shortcode_story_view', "<div>\n\t<header>Mine</header>\n\n\t<p>Text</p>\n\n\t[fictopolis-action-buttons]\n</div>" );
		update_option( Fictop_Database_Setup::VERSION_OPTION, '2.9.0' );

		Fictop_Database_Setup::init();
		$updated = get_option( 'fictop_shortcode_story_view' );
		update_option( Fictop_Database_Setup::VERSION_OPTION, '2.9.0' );
		Fictop_Database_Setup::init();
		$updated_twice = get_option( 'fictop_shortcode_story_view' );
		if ( false !== $template ) {
			update_option( 'fictop_shortcode_story_view', $template );
		} else {
			delete_option( 'fictop_shortcode_story_view' );
		}

		$this->assertSame(
			"<div>\n\t<header>Mine</header>\n\n\t<div class=\"fictop-story-actions\">\n\t\t[first-chapter]\n\t\t[fictopolis-action-buttons]\n\t</div>\n\n\t<p>Text</p>\n\n</div>",
			$updated
		);
		$this->assertSame( $updated, $updated_twice );
	}

	public function test_chapter_text_search_is_added_to_an_existing_site() {
		global $wpdb;
		$wpdb->query( "DROP TABLE {$wpdb->prefix}fictop_chapter_text" );
		update_option( 'rewrite_rules', array( 'old' => 'rule' ) );
		update_option( Fictop_Database_Setup::VERSION_OPTION, '2.12.0' );

		$this->assertTrue( Fictop_Database_Setup::init() );
		$this->assertSame( "{$wpdb->prefix}fictop_chapter_text", $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}fictop_chapter_text'" ) );
		$this->assertFalse( get_option( 'rewrite_rules' ) );
	}
}
