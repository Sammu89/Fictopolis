<?php
/**
 * A collection holds any story its owner can read, and respects the authors.
 */
class CollectionsTest extends Fanfic_Test_Case {

	private $owner_id;
	private $author_id;
	private $moderator_id;
	private $collection_id;
	private $story_id;

	public function set_up() {
		parent::set_up();
		$this->owner_id      = $this->create_user( 'owner' );
		$this->author_id     = $this->create_user( 'author', 'fanfiction_author' );
		$this->moderator_id  = $this->create_user( 'moderator', 'fanfiction_moderator' );
		$this->collection_id = Fanfic_Collections::create( $this->owner_id, 'Rain & Tea' );
		$this->story_id      = $this->create_story( $this->author_id, 'Night Train' );
	}

	private function add( $story_id ) {
		$this->assertTrue( Fanfic_Collections::add_story( $this->collection_id, $story_id ) );
	}

	private function assertErrorCode( $code, $result ) {
		$this->assertWPError( $result );
		$this->assertSame( $code, $result->get_error_code() );
	}

	private function set_private() {
		$this->set_status( $this->collection_id, 'private' );
	}

	public function test_any_user_creates_a_collection_but_not_visitors_or_suspended_users() {
		$this->assertGreaterThan( 0, $this->collection_id );
		$this->assertErrorCode( 'forbidden', Fanfic_Collections::create( 0, 'Mine' ) );
		$this->assertErrorCode( 'empty_title', Fanfic_Collections::create( $this->owner_id, ' ' ) );

		get_userdata( $this->owner_id )->set_role( 'fanfiction_banned_user' );
		$this->assertErrorCode( 'forbidden', Fanfic_Collections::create( $this->owner_id, 'Mine' ) );
	}

	public function test_a_story_enters_without_asking_its_author() {
		$this->add( $this->story_id );

		$this->assertSame( array( $this->story_id ), Fanfic_Collections::get_visible_story_ids( $this->collection_id ) );
		$this->assertSame( array( $this->collection_id ), Fanfic_Collections::get_story_collection_ids( $this->story_id ) );
		$this->assertErrorCode( 'duplicate', Fanfic_Collections::add_story( $this->collection_id, $this->story_id ) );
		$this->assertErrorCode( 'not_found', Fanfic_Collections::add_story( $this->collection_id, $this->create_story( $this->author_id, 'Secret', 'draft' ) ) );
	}

	public function test_hidden_and_blocked_stories_do_not_show() {
		$blocked = $this->create_story( $this->author_id );
		$this->add( $this->story_id );
		$this->add( $blocked );
		update_post_meta( $blocked, '_fanfic_story_blocked', 1 );
		$this->assertSame( array( $this->story_id ), Fanfic_Collections::get_visible_story_ids( $this->collection_id ) );

		$this->set_status( $this->story_id, 'draft' );
		$this->assertSame( array(), Fanfic_Collections::get_visible_story_ids( $this->collection_id ) );
		$this->assertSame( array(), Fanfic_Collections::get_story_collection_ids( $this->story_id ) );
		$this->assertFalse( Fanfic_Collections::can_view( $this->collection_id, 0 ), 'There is nothing to read.' );
	}

	public function test_the_owner_chooses_the_order() {
		$second = $this->create_story( $this->author_id );
		$third  = $this->create_story( $this->author_id );
		array_map( array( $this, 'add' ), array( $this->story_id, $second, $third ) );
		$this->assertSame( array( $third, $second, $this->story_id ), Fanfic_Collections::get_visible_story_ids( $this->collection_id ), 'The newest addition comes first.' );

		$this->assertTrue( Fanfic_Collections::save_details( $this->collection_id, 'Rain', 'Text', true, false ) );
		$this->assertSame( array( $this->story_id, $second, $third ), Fanfic_Collections::get_visible_story_ids( $this->collection_id ) );

		Fanfic_Collections::move_story( $this->collection_id, $third, -1 );
		$this->assertSame( array( $this->story_id, $third, $second ), Fanfic_Collections::get_visible_story_ids( $this->collection_id ) );
	}

	public function test_only_the_owner_and_moderators_see_a_private_collection() {
		$this->add( $this->story_id );
		$this->assertTrue( Fanfic_Collections::can_view( $this->collection_id, 0 ) );
		$this->assertSame( array( $this->collection_id ), Fanfic_Collections::get_public_collection_ids() );

		$this->set_private();
		$this->assertFalse( Fanfic_Collections::can_view( $this->collection_id, 0 ) );
		$this->assertFalse( Fanfic_Collections::can_view( $this->collection_id, $this->author_id ) );
		$this->assertTrue( Fanfic_Collections::can_view( $this->collection_id, $this->owner_id ) );
		$this->assertTrue( Fanfic_Collections::can_view( $this->collection_id, $this->moderator_id ) );
		$this->assertSame( array(), Fanfic_Collections::get_story_collection_ids( $this->story_id ) );
		$this->assertSame( array(), Fanfic_Collections::get_public_collection_ids() );

		// WordPress decides if the page opens at all.
		$this->assertTrue( user_can( $this->owner_id, 'read_post', $this->collection_id ) );
		$this->assertTrue( user_can( $this->moderator_id, 'read_post', $this->collection_id ) );
		$this->assertFalse( user_can( $this->author_id, 'read_post', $this->collection_id ) );
	}

	public function test_collections_of_suspended_users_are_hidden() {
		$this->add( $this->story_id );
		get_userdata( $this->owner_id )->set_role( 'fanfiction_banned_user' );

		$this->assertFalse( Fanfic_Collections::can_view( $this->collection_id, 0 ) );
		$this->assertSame( array(), Fanfic_Collections::get_story_collection_ids( $this->story_id ) );
		$this->assertFalse( Fanfic_Collections::can_manage( $this->collection_id, $this->owner_id ) );
	}

	public function test_a_story_removed_by_its_author_cannot_return() {
		$this->add( $this->story_id );
		$this->assertFalse( Fanfic_Collections::remove_story( $this->collection_id, $this->story_id, $this->create_user( 'other' ) ) );

		$this->assertTrue( Fanfic_Collections::remove_story( $this->collection_id, $this->story_id, $this->author_id ) );
		$this->assertSame( array(), Fanfic_Collections::get_entries( $this->collection_id ) );
		$this->assertErrorCode( 'removed', Fanfic_Collections::add_story( $this->collection_id, $this->story_id ) );
		$this->assertFalse( Fanfic_Collections::remove_story( $this->collection_id, $this->story_id, $this->owner_id ), 'The owner cannot clear the choice of the author.' );
		$this->assertSame( array(), Fanfic_Collections::get_available_collections( $this->owner_id, $this->story_id ) );
	}

	public function test_a_story_removed_by_the_owner_can_return() {
		$this->add( $this->story_id );
		$this->assertTrue( Fanfic_Collections::remove_story( $this->collection_id, $this->story_id, $this->owner_id ) );
		$this->add( $this->story_id );

		// The same goes for a story of the owner.
		$own = $this->create_story( $this->owner_id );
		$this->add( $own );
		$this->assertTrue( Fanfic_Collections::remove_story( $this->collection_id, $own, $this->owner_id ) );
		$this->add( $own );
	}

	public function test_an_author_can_refuse_all_collections_of_other_people() {
		$this->add( $this->story_id );
		update_user_meta( $this->author_id, Fanfic_Collections::OPT_OUT_META, 1 );

		$this->assertSame( array(), Fanfic_Collections::get_visible_story_ids( $this->collection_id ) );
		$this->assertSame( array(), Fanfic_Collections::get_story_collection_ids( $this->story_id ) );
		$this->assertErrorCode( 'not_allowed', Fanfic_Collections::add_story( $this->collection_id, $this->create_story( $this->author_id ) ) );
		$this->assertTrue( Fanfic_Collections::collect( $this->author_id, $this->story_id, 0, 'My own' ) );
	}

	public function test_moderators_manage_any_collection() {
		$this->assertTrue( Fanfic_Collections::can_manage( $this->collection_id, $this->owner_id ) );
		$this->assertTrue( Fanfic_Collections::can_manage( $this->collection_id, $this->moderator_id ) );
		$this->assertFalse( Fanfic_Collections::can_manage( $this->collection_id, $this->author_id ) );
		$this->assertErrorCode( 'forbidden', Fanfic_Collections::collect( $this->author_id, $this->story_id, $this->collection_id ) );
	}

	public function test_limits() {
		Fanfic_Settings::update_setting( 'max_collections_per_user', 1 );
		Fanfic_Settings::update_setting( 'max_stories_per_collection', 1 );

		$this->assertErrorCode( 'limit', Fanfic_Collections::create( $this->owner_id, 'Second' ) );
		$this->add( $this->story_id );
		$this->assertErrorCode( 'limit', Fanfic_Collections::add_story( $this->collection_id, $this->create_story( $this->author_id ) ) );

		$this->set_private();
		$this->assertErrorCode( 'limit', Fanfic_Collections::create( $this->owner_id, 'Second' ), 'Private collections count.' );

		Fanfic_Settings::update_setting( 'max_collections_per_user', 0 );
		$this->assertIsInt( Fanfic_Collections::create( $this->owner_id, 'Second' ) );
	}

	public function test_a_new_collection_is_not_kept_when_the_story_cannot_enter() {
		update_user_meta( $this->author_id, Fanfic_Collections::OPT_OUT_META, 1 );

		$this->assertErrorCode( 'not_allowed', Fanfic_Collections::collect( $this->owner_id, $this->story_id, 0, 'New' ) );
		$this->assertCount( 1, Fanfic_Collections::get_user_collections( $this->owner_id ) );
	}

	public function test_collections_are_deleted_with_the_account() {
		global $wpdb;
		$this->add( $this->story_id );
		$this->set_private();

		wp_delete_user( $this->owner_id, $this->moderator_id );

		$this->assertNull( get_post( $this->collection_id ), 'Nobody else gets the collection.' );
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fanfic_collection_stories" ) );
		$this->assertNotNull( get_post( $this->story_id ) );
	}

	public function test_deleted_stories_leave_the_collection() {
		global $wpdb;
		$this->add( $this->story_id );
		wp_delete_post( $this->story_id, true );

		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fanfic_collection_stories" ) );
	}

	public function test_a_report_is_about_the_text_of_the_collection() {
		$token = fanfic_get_report_revision_token( $this->collection_id, 'collection' );
		$this->assertSame( $token, fanfic_get_report_revision_token( $this->collection_id, 'fanfic_collection' ) );

		$this->add( $this->story_id );
		$this->assertSame( $token, fanfic_get_report_revision_token( $this->collection_id, 'collection' ) );

		Fanfic_Collections::save_details( $this->collection_id, 'Rain & Tea', 'New text', false, false );
		$this->assertNotSame( $token, fanfic_get_report_revision_token( $this->collection_id, 'collection' ) );
	}

	public function test_personal_data_has_the_collections() {
		$this->add( $this->story_id );
		$export = wp_json_encode( Fanfic_Privacy::export( 'owner@example.org' )['data'] );
		$this->assertStringContainsString( 'Rain &amp; Tea', $export );
		$this->assertStringContainsString( 'Night Train', $export );

		Fanfic_Privacy::erase( 'owner@example.org' );
		$this->assertSame( array(), Fanfic_Collections::get_user_collections( $this->owner_id ) );
	}
}
