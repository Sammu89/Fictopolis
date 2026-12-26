<?php
/**
 * Counters match the stored votes and follows.
 */
class InteractionsTest extends Fictop_Test_Case {

	private $story_id;
	private $chapter_id;

	public function set_up() {
		parent::set_up();
		$this->story_id   = $this->create_story( $this->create_user( 'author', 'fictopolis_author' ) );
		$this->chapter_id = $this->create_chapter( $this->story_id );
	}

	private function get_follow_count() {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT follow_count FROM {$wpdb->prefix}fictop_story_search_index WHERE story_id = %d", $this->story_id ) );
	}

	public function test_follow_counter_goes_up_and_down() {
		$user_id = $this->create_user( 'reader' );

		$this->assertTrue( Fictop_Interactions::toggle_follow( $this->story_id, $user_id )['is_followed'] );
		$this->assertSame( 1, $this->get_follow_count() );

		$this->assertFalse( Fictop_Interactions::toggle_follow( $this->story_id, $user_id )['is_followed'] );
		$this->assertSame( 0, $this->get_follow_count() );
	}

	public function test_follow_needs_an_account() {
		$this->assertWPError( Fictop_Interactions::toggle_follow( $this->story_id, 0 ) );
	}

	public function test_favorite_chapter_does_not_follow_the_story() {
		$user_id = $this->create_user( 'reader' );

		Fictop_Interactions::toggle_follow( $this->chapter_id, $user_id );

		$this->assertTrue( Fictop_Interactions::has_follow( $this->chapter_id, $user_id ) );
		$this->assertFalse( Fictop_Interactions::has_follow( $this->story_id, $user_id ) );
		$this->assertSame( 0, $this->get_follow_count() );
	}

	public function test_a_new_browser_keeps_what_the_account_did() {
		global $wpdb;

		$user_id = $this->create_user( 'reader' );
		// record_like() commits, and the test could not undo it.
		foreach ( array( 'like' => null, 'rating' => 4 ) as $type => $value ) {
			$wpdb->insert( $wpdb->prefix . 'fictop_interactions', array( 'user_id' => $user_id, 'chapter_id' => $this->chapter_id, 'interaction_type' => $type, 'value' => $value ) );
		}
		$before = Fictop_Interactions::get_user_states( $user_id, array( $this->chapter_id ) );

		Fictop_Interactions::receive_visitor_data( $user_id, array(), 'new-browser' );

		$this->assertSame( $before, Fictop_Interactions::get_user_states( $user_id, array( $this->chapter_id ) ) );
		$this->assertNotEmpty( $before );
	}
}
