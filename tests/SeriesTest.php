<?php
/**
 * A series keeps its order, asks other authors first and tells its followers.
 */
class SeriesTest extends Fanfic_Test_Case {

	private $author_id;
	private $other_id;
	private $moderator_id;
	private $reader_id;
	private $series_id;

	public function set_up() {
		parent::set_up();
		$this->author_id    = $this->create_user( 'author', 'fanfiction_author' );
		$this->other_id     = $this->create_user( 'other', 'fanfiction_author' );
		$this->moderator_id = $this->create_user( 'moderator', 'fanfiction_moderator' );
		$this->reader_id    = $this->create_user( 'reader' );
		$this->series_id    = Fanfic_Series::create( $this->author_id, 'Tales & Songs' );
	}

	private function add_story( $title = 'Story', $status = 'publish' ) {
		$story_id = $this->create_story( $this->author_id, $title, $status );
		$this->assertSame( 'accepted', Fanfic_Series::add_story( $this->series_id, $story_id, $this->author_id ) );

		return $story_id;
	}

	private function assertErrorCode( $code, $result ) {
		$this->assertWPError( $result );
		$this->assertSame( $code, $result->get_error_code() );
	}

	public function test_only_authors_create_series() {
		$this->assertGreaterThan( 0, $this->series_id );
		$this->assertErrorCode( 'forbidden', Fanfic_Series::create( $this->reader_id, 'Mine' ) );
		$this->assertErrorCode( 'empty_title', Fanfic_Series::create( $this->author_id, ' ' ) );
	}

	public function test_creator_and_moderators_manage_a_series() {
		$this->assertTrue( Fanfic_Series::can_manage( $this->series_id, $this->author_id ) );
		$this->assertTrue( Fanfic_Series::can_manage( $this->series_id, $this->moderator_id ) );
		$this->assertFalse( Fanfic_Series::can_manage( $this->series_id, $this->other_id ) );
		$this->assertFalse( Fanfic_Series::can_manage( $this->series_id, 0 ) );

		get_userdata( $this->author_id )->set_role( 'fanfiction_banned_user' );
		$this->assertFalse( Fanfic_Series::can_manage( $this->series_id, $this->author_id ) );
	}

	public function test_order_and_neighbours_skip_hidden_stories() {
		$first  = $this->add_story( 'First' );
		$second = $this->add_story( 'Second' );
		$third  = $this->add_story( 'Third' );

		Fanfic_Series::move_story( $this->series_id, $third, -1 );
		$this->assertSame( array( $first, $third, $second ), Fanfic_Series::get_visible_story_ids( $this->series_id ) );

		Fanfic_Series::move_story( $this->series_id, $first, -1 );
		$this->assertSame( array( $first, $third, $second ), Fanfic_Series::get_visible_story_ids( $this->series_id ), 'The first story cannot go higher.' );

		update_post_meta( $third, '_fanfic_story_blocked', 1 );
		$this->assertSame(
			array(
				array(
					'series_id' => $this->series_id,
					'part'      => 2,
					'previous'  => $first,
					'next'      => 0,
				),
			),
			Fanfic_Series::get_story_places( $second )
		);
		$this->assertSame( array(), Fanfic_Series::get_story_places( $third ) );
	}

	public function test_only_series_with_visible_stories_are_public() {
		$this->assertSame( array(), Fanfic_Series::get_public_series_ids() );

		$story_id = $this->add_story();
		$this->assertSame( array( $this->series_id ), Fanfic_Series::get_public_series_ids() );

		$this->set_status( $story_id, 'draft' );
		$this->assertSame( array(), Fanfic_Series::get_public_series_ids() );
	}

	public function test_another_author_must_accept() {
		$story_id = $this->create_story( $this->other_id );
		$this->run_notifications();

		$this->assertSame( 'pending', Fanfic_Series::add_story( $this->series_id, $story_id, $this->author_id ) );
		$this->assertSame( array(), Fanfic_Series::get_visible_story_ids( $this->series_id ) );
		$this->assertErrorCode( 'duplicate', Fanfic_Series::add_story( $this->series_id, $story_id, $this->author_id ) );
		$this->assertFalse( Fanfic_Series::respond( $this->series_id, $story_id, $this->author_id, 'accept' ), 'The creator cannot answer for the author.' );

		$this->assertTrue( Fanfic_Series::respond( $this->series_id, $story_id, $this->other_id, 'accept' ) );
		$this->assertSame( array( $story_id ), Fanfic_Series::get_visible_story_ids( $this->series_id ) );
		$this->assertSame( array( $this->author_id => array( 'series_update' ) ), $this->run_notifications()['notices'], 'The answered invitation is gone.' );
	}

	public function test_moderators_also_need_the_author() {
		$story_id = $this->create_story( $this->other_id );

		$this->assertSame( 'pending', Fanfic_Series::add_story( $this->series_id, $story_id, $this->moderator_id ) );
		$this->assertSame( 'accepted', Fanfic_Series::add_story( $this->series_id, $this->create_story( $this->author_id ), $this->moderator_id ) );
	}

	public function test_refusing_allows_a_new_invitation_and_blocking_does_not() {
		$story_id = $this->create_story( $this->other_id );

		Fanfic_Series::add_story( $this->series_id, $story_id, $this->author_id );
		Fanfic_Series::respond( $this->series_id, $story_id, $this->other_id, 'refuse' );
		$this->assertSame( 'pending', Fanfic_Series::add_story( $this->series_id, $story_id, $this->author_id ) );

		Fanfic_Series::respond( $this->series_id, $story_id, $this->other_id, 'block' );
		$this->assertErrorCode( 'refused', Fanfic_Series::add_story( $this->series_id, $story_id, $this->author_id ) );
		$this->assertFalse( Fanfic_Series::remove_story( $this->series_id, $story_id, $this->author_id ), 'The creator cannot clear the block.' );
	}

	public function test_hidden_stories_of_others_stay_secret() {
		$this->assertErrorCode( 'not_found', Fanfic_Series::add_story( $this->series_id, $this->create_story( $this->other_id, 'Secret', 'draft' ), $this->author_id ) );
	}

	public function test_an_author_can_withdraw_a_story() {
		$story_id = $this->create_story( $this->other_id );
		Fanfic_Series::add_story( $this->series_id, $story_id, $this->author_id );
		Fanfic_Series::respond( $this->series_id, $story_id, $this->other_id, 'accept' );

		$this->assertFalse( Fanfic_Series::remove_story( $this->series_id, $story_id, $this->reader_id ) );
		$this->assertTrue( Fanfic_Series::remove_story( $this->series_id, $story_id, $this->other_id ) );
		$this->assertSame( array(), Fanfic_Series::get_entries( $this->series_id ) );
	}

	public function test_limits() {
		$settings = get_option( 'fanfic_settings', array() );
		update_option( 'fanfic_settings', array_merge( $settings, array( 'max_series_per_author' => 1, 'max_stories_per_series' => 1 ) ) );

		$this->assertErrorCode( 'limit', Fanfic_Series::create( $this->author_id, 'Second' ) );
		$this->add_story();
		$this->assertErrorCode( 'limit', Fanfic_Series::add_story( $this->series_id, $this->create_story( $this->author_id ), $this->author_id ) );

		update_option( 'fanfic_settings', array_merge( $settings, array( 'max_series_per_author' => 0, 'max_stories_per_series' => 0 ) ) );
		$this->assertIsInt( Fanfic_Series::create( $this->author_id, 'Second' ) );
		$this->add_story();
	}

	public function test_followers_hear_once_about_a_visible_story() {
		Fanfic_Follows::toggle_follow( $this->reader_id, $this->series_id );
		Fanfic_Email_Subscriptions::subscribe_from_follow( 'guest@example.org', $this->series_id, 'series' );
		$this->confirm_subscription( 'guest@example.org' );
		$this->mails = array();

		$story_id = $this->add_story( 'Hidden', 'draft' );
		$this->assertSame( array( 'mails' => array(), 'notices' => array() ), $this->run_notifications() );

		$this->set_status( $story_id, 'publish' );
		$sent = $this->run_notifications();
		$this->assertSame( array( 'guest@example.org', 'reader@example.org' ), $sent['mails'] );
		$this->assertSame( array( $this->reader_id => array( 'series_story' ) ), $sent['notices'] );

		Fanfic_Series::remove_story( $this->series_id, $story_id, $this->author_id );
		Fanfic_Series::add_story( $this->series_id, $story_id, $this->author_id );
		$this->assertSame( array( 'mails' => array(), 'notices' => array() ), $this->run_notifications() );
	}

	public function test_series_email_names_the_series() {
		Fanfic_Follows::toggle_follow( $this->reader_id, $this->series_id );
		$this->add_story( 'Opening' );
		do_action( Fanfic_Series::ANNOUNCE_HOOK, $this->series_id, Fanfic_Series::get_visible_story_ids( $this->series_id )[0] );
		Fanfic_Email_Queue::send_batch(
			array( array( 'email' => 'reader@example.org', 'user_id' => $this->reader_id ) ),
			'series_story',
			Fanfic_Series::get_visible_story_ids( $this->series_id )[0],
			$this->series_id
		);

		$mail = end( $this->mails );
		$this->assertSame( 'New story in the series "Tales & Songs": Opening', $mail['subject'] );
	}

	public function test_story_is_found_by_its_address() {
		$story_id   = $this->create_story( $this->other_id, 'Night Train' );
		$chapter_id = $this->create_chapter( $story_id );

		$this->assertSame( $story_id, Fanfic_Series::find_story_by_url( get_permalink( $story_id ) ) );
		$this->assertSame( $story_id, Fanfic_Series::find_story_by_url( get_permalink( $chapter_id ) . '?x=1#comments' ) );
		$this->assertSame( 0, Fanfic_Series::find_story_by_url( str_replace( 'example.org', 'example.com', get_permalink( $story_id ) ) ) );
		$this->assertSame( 0, Fanfic_Series::find_story_by_url( home_url( '/night-train/' ) ) );
		$this->assertSame( 0, Fanfic_Series::find_story_by_url( 'night train' ) );
	}

	public function test_series_stays_without_an_owner_when_its_creator_leaves() {
		$other_story = $this->create_story( $this->other_id );
		Fanfic_Series::add_story( $this->series_id, $other_story, $this->author_id );
		Fanfic_Series::respond( $this->series_id, $other_story, $this->other_id, 'accept' );
		$cover_id = self::factory()->attachment->create_object( 'cover.png', 0, array( 'post_mime_type' => 'image/png', 'post_author' => $this->author_id ) );
		update_post_meta( $this->series_id, Fanfic_Series::COVER_META, wp_get_attachment_url( $cover_id ) );

		wp_delete_user( $this->author_id );

		$this->assertSame( '0', get_post_field( 'post_author', $this->series_id ) );
		$this->assertSame( 'publish', get_post_status( $this->series_id ) );
		$this->assertSame( array( $other_story ), Fanfic_Series::get_visible_story_ids( $this->series_id ) );
		$this->assertNotNull( get_post( $cover_id ) );
		$this->assertTrue( Fanfic_Series::can_manage( $this->series_id, $this->moderator_id ) );
		$this->assertFalse( Fanfic_Series::can_manage( $this->series_id, $this->other_id ) );
	}

	public function test_deleting_a_series_leaves_nothing_behind() {
		global $wpdb;

		$story_id = $this->create_story( $this->other_id );
		Fanfic_Series::add_story( $this->series_id, $story_id, $this->author_id );
		Fanfic_Follows::toggle_follow( $this->reader_id, $this->series_id );
		Fanfic_Email_Subscriptions::subscribe_from_follow( 'guest@example.org', $this->series_id, 'series' );

		wp_delete_post( $this->series_id, true );

		foreach ( array( 'series_stories', 'interactions', 'email_subscriptions' ) as $table ) {
			$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fanfic_{$table}" ), $table );
		}
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fanfic_notifications WHERE type = 'series_invite'" ) );
		$this->assertSame( 'publish', get_post_status( $story_id ) );
	}

	public function test_story_page_shows_its_place() {
		$first  = $this->add_story( 'First' );
		$second = $this->add_story( 'Second' );
		$GLOBALS['post'] = get_post( $second );

		$html = do_shortcode( '[story-series]' );

		$this->assertStringContainsString( 'Part 2 of the series <a href="' . get_permalink( $this->series_id ) . '">Tales &amp; Songs</a>', $html );
		$this->assertStringContainsString( get_permalink( $first ), $html );
		$this->assertStringNotContainsString( 'Next story', $html );
	}

	public function test_media_cleanup_keeps_a_cover_uploaded_by_a_moderator() {
		$used   = self::factory()->attachment->create_object( 'used.png', 0, array( 'post_mime_type' => 'image/png', 'post_author' => $this->moderator_id ) );
		$unused = self::factory()->attachment->create_object( 'unused.png', 0, array( 'post_mime_type' => 'image/png', 'post_author' => $this->moderator_id ) );
		update_post_meta( $this->series_id, Fanfic_Series::COVER_META, wp_get_attachment_url( $used ) );

		Fanfic_Media_Cleanup::start_cleanup_run();

		$this->assertNotNull( get_post( $used ) );
		$this->assertNull( get_post( $unused ) );
	}
}
