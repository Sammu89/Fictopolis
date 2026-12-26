<?php
/**
 * The stories that the plugin features: recent activity first, and room for more authors.
 */
class FeaturedStoriesTest extends Fictop_Test_Case {

	/**
	 * Create a published story with a chapter, and give it numbers.
	 */
	private function create_counted_story( $author_id, $numbers = array() ) {
		global $wpdb;

		$story_id = $this->create_story( $author_id );
		$this->create_chapter( $story_id );
		$this->set_status( $story_id, 'publish' );
		$wpdb->update( $wpdb->prefix . 'fictop_story_search_index', $numbers + array( 'view_count' => 0 ), array( 'story_id' => $story_id ) );
		return $story_id;
	}

	public function test_recent_activity_wins_over_old_totals() {
		global $wpdb;

		$old    = $this->create_counted_story( $this->create_user( 'veteran', 'fictopolis_author' ), array( 'likes_total' => 500, 'comment_count' => 200, 'view_count' => 90000 ) );
		$recent = $this->create_counted_story( $this->create_user( 'rookie', 'fictopolis_author' ) );
		$quiet  = $this->create_counted_story( $this->create_user( 'quiet', 'fictopolis_author' ) );

		$chapter_id = get_children( array( 'post_parent' => $recent, 'post_type' => 'fictopolis_chapter', 'fields' => 'ids' ) );
		$chapter_id = reset( $chapter_id );
		foreach ( array( 'reader-a', 'reader-b', 'reader-c' ) as $name ) {
			$user_id = $this->create_user( $name );
			Fictop_Interactions::record_rating( $chapter_id, 5, $user_id );
			Fictop_Interactions::toggle_follow( $recent, $user_id );
			self::factory()->comment->create( array( 'comment_post_ID' => $chapter_id, 'user_id' => $user_id, 'comment_approved' => 1 ) );
		}

		$scores = Fictop_Featured_Stories::calculate_scores();
		$this->assertGreaterThan( $scores[ $old ], $scores[ $recent ] );
		$this->assertGreaterThan( $scores[ $quiet ], $scores[ $old ] );

		// The same activity, but from long ago.
		$wpdb->query( "UPDATE {$wpdb->prefix}fictop_interactions SET created_at = '2020-01-01 00:00:00'" );
		$wpdb->query( "UPDATE {$wpdb->comments} SET comment_date_gmt = '2020-01-01 00:00:00'" );
		$scores = Fictop_Featured_Stories::calculate_scores();
		$this->assertGreaterThan( $scores[ $recent ], $scores[ $old ] );
	}

	public function test_an_author_has_at_most_two_stories() {
		$ana = $this->create_user( 'writer-a', 'fictopolis_author' );
		$rui = $this->create_user( 'writer-b', 'fictopolis_author' );
		$a   = array( $this->create_story( $ana ), $this->create_story( $ana ), $this->create_story( $ana ) );
		$b   = array( $this->create_story( $rui ), $this->create_story( $rui ) );

		$scores = array( $a[0] => 9.0, $a[1] => 8.0, $a[2] => 7.0, $b[0] => 2.0, $b[1] => 1.0 );
		$this->assertSame( array( $a[0], $a[1], $b[0] ), Fictop_Featured_Stories::select_top_stories( $scores, 3 ) );
		$this->assertSame( array( $a[0], $a[1], $b[0], $b[1] ), Fictop_Featured_Stories::select_top_stories( $scores, 6 ) );

		// What people chose counts for its author, and stays out of the list.
		$this->assertSame( array( $a[1], $b[0] ), Fictop_Featured_Stories::select_top_stories( $scores, 2, array( $a[0] ) ) );
	}

	public function test_ties_with_the_last_one_enter() {
		$ids = array();
		foreach ( array( 'reader-a', 'reader-b', 'reader-c' ) as $name ) {
			$ids[] = $this->create_story( $this->create_user( $name, 'fictopolis_author' ) );
		}
		$this->assertSame( $ids, Fictop_Featured_Stories::select_top_stories( array( $ids[0] => 5.0, $ids[1] => 3.0, $ids[2] => 3.0 ), 2 ) );
		$this->assertCount( 1, Fictop_Featured_Stories::select_top_stories( array( $ids[0] => 5.0, $ids[1] => 3.0, $ids[2] => 3.0 ), 1 ) );
	}
}
