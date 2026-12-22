<?php
/**
 * Counters match the stored votes and follows.
 */
class InteractionsTest extends Fanfic_Test_Case {

	private $story_id;
	private $chapter_id;

	public function set_up() {
		parent::set_up();
		$this->story_id   = $this->create_story( $this->create_user( 'author', 'fanfiction_author' ) );
		$this->chapter_id = $this->create_chapter( $this->story_id );
	}

	private function get_follow_count() {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT follow_count FROM {$wpdb->prefix}fanfic_story_search_index WHERE story_id = %d", $this->story_id ) );
	}

	public function test_follow_counter_goes_up_and_down() {
		$user_id = $this->create_user( 'reader' );

		$this->assertTrue( Fanfic_Interactions::toggle_follow( $this->story_id, $user_id )['is_followed'] );
		$this->assertSame( 1, $this->get_follow_count() );

		$this->assertFalse( Fanfic_Interactions::toggle_follow( $this->story_id, $user_id )['is_followed'] );
		$this->assertSame( 0, $this->get_follow_count() );
	}

	public function test_anonymous_visitors_follow_separately() {
		Fanfic_Interactions::toggle_follow( $this->story_id, 0, 'visitor-one' );
		Fanfic_Interactions::toggle_follow( $this->story_id, 0, 'visitor-two' );

		$this->assertSame( 2, $this->get_follow_count() );
	}

	public function test_follow_needs_an_identity() {
		$this->assertWPError( Fanfic_Interactions::toggle_follow( $this->story_id, 0, '' ) );
	}
}
