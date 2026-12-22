<?php
/**
 * Hidden and blocked content does not reach visitors.
 */
class VisibilityTest extends Fanfic_Test_Case {

	private $visible_id;
	private $blocked_id;
	private $draft_id;

	public function set_up() {
		parent::set_up();
		$author_id        = $this->create_user( 'author', 'fanfiction_author' );
		$this->visible_id = $this->create_story( $author_id, 'Visible' );
		$this->blocked_id = $this->create_story( $author_id, 'Blocked' );
		$this->draft_id   = $this->create_story( $author_id, 'Draft', 'draft' );
		foreach ( array( $this->visible_id, $this->blocked_id, $this->draft_id ) as $story_id ) {
			$this->create_chapter( $story_id );
		}
		fanfic_block_story( $this->blocked_id, 'manual' );
		wp_set_current_user( 0 );
	}

	private function get_chapter_id( $story_id ) {
		return get_posts( array( 'post_type' => 'fanfiction_chapter', 'post_parent' => $story_id, 'post_status' => 'any', 'fields' => 'ids', 'suppress_filters' => true ) )[0];
	}

	public function test_visitor_reads_only_visible_content() {
		$expected = array(
			$this->visible_id => true,
			$this->blocked_id => false,
			$this->draft_id   => false,
		);
		foreach ( $expected as $story_id => $can_read ) {
			$title = get_the_title( $story_id );
			$this->assertSame( $can_read, fanfic_current_user_can_view_post( $story_id ), $title );
			$this->assertSame( $can_read, fanfic_current_user_can_view_post( $this->get_chapter_id( $story_id ) ), $title . ' chapter' );
		}
	}

	public function test_rest_api_does_not_offer_stories_or_chapters() {
		foreach ( array( 'fanfiction_story', 'fanfiction_chapter' ) as $post_type ) {
			$this->assertSame( 404, rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/' . $post_type ) )->get_status() );
		}
	}

	public function test_block_can_be_undone() {
		$this->assertTrue( (bool) fanfic_is_story_blocked( $this->blocked_id ) );
		fanfic_unblock_story( $this->blocked_id );
		$this->assertFalse( (bool) fanfic_is_story_blocked( $this->blocked_id ) );
	}

	public function test_hidden_chapter_of_visible_story_is_hidden() {
		$chapter_id = $this->create_chapter( $this->visible_id, 2, 'draft' );

		$this->assertFalse( fanfic_current_user_can_view_post( $chapter_id ) );
	}
}
