<?php
/**
 * Order of the chapters of a story.
 */
class ChapterOrderTest extends Fanfic_Test_Case {

	private $author_id;
	private $story_id;

	public function set_up() {
		parent::set_up();
		$this->author_id = $this->create_user( 'author', 'fanfiction_author' );
		$this->story_id  = $this->create_story( $this->author_id );
	}

	private function get_number( $chapter_id ) {
		return (int) get_post_meta( $chapter_id, '_fanfic_chapter_number', true );
	}

	/**
	 * Send the request of the "Save Order" button.
	 */
	private function request_order( $user_id, $chapter_ids ) {
		wp_set_current_user( 0 ); // Forget the role the user had in the last request.
		wp_set_current_user( $user_id );
		$_POST = array(
			'nonce'         => wp_create_nonce( 'fanfic_reorder_chapters' ),
			'story_id'      => $this->story_id,
			'chapter_order' => $chapter_ids,
		);

		$die = static function () {
			return static function () {
				throw new WPDieException();
			};
		};
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $die );
		ob_start();
		try {
			do_action( 'wp_ajax_fanfic_chapters_reorder' );
		} catch ( WPDieException $e ) {
			unset( $e );
		}
		$response = json_decode( ob_get_clean(), true );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', $die );
		$_POST = array();

		return $response['success'];
	}

	public function test_chapters_exchange_numbers_and_keep_gaps() {
		$first  = $this->create_chapter( $this->story_id, 1 );
		$second = $this->create_chapter( $this->story_id, 2, 'draft' );
		$fifth  = $this->create_chapter( $this->story_id, 5 );

		$this->assertTrue( Fanfic_Author_Dashboard::reorder_chapters( $this->story_id, array( $fifth, $first, $second ) ) );
		$this->assertSame( array( 1, 2, 5 ), array_map( array( $this, 'get_number' ), array( $fifth, $first, $second ) ) );
	}

	public function test_repeated_numbers_are_fixed() {
		$first  = $this->create_chapter( $this->story_id, 1 );
		$repeat = $this->create_chapter( $this->story_id, 1, 'draft' );
		$second = $this->create_chapter( $this->story_id, 2 );

		$this->assertTrue( Fanfic_Author_Dashboard::reorder_chapters( $this->story_id, array( $repeat, $second, $first ) ) );
		$this->assertSame( array( 1, 2, 3 ), array_map( array( $this, 'get_number' ), array( $repeat, $second, $first ) ) );
	}

	public function test_prologue_and_epilogue_stay_in_place() {
		$prologue = $this->create_chapter( $this->story_id, 0 );
		$epilogue = $this->create_chapter( $this->story_id, 1000 );
		update_post_meta( $prologue, '_fanfic_chapter_type', 'prologue' );
		update_post_meta( $epilogue, '_fanfic_chapter_type', 'epilogue' );
		$first  = $this->create_chapter( $this->story_id, 1 );
		$second = $this->create_chapter( $this->story_id, 2 );

		$this->assertFalse( Fanfic_Author_Dashboard::reorder_chapters( $this->story_id, array( $second, $prologue, $first, $epilogue ) ) );
		$this->assertTrue( Fanfic_Author_Dashboard::reorder_chapters( $this->story_id, array( $second, $first ) ) );
		$this->assertSame( array( 0, 1, 2, 1000 ), array_map( array( $this, 'get_number' ), array( $prologue, $second, $first, $epilogue ) ) );
	}

	public function test_an_outdated_or_wrong_list_changes_nothing() {
		$first  = $this->create_chapter( $this->story_id, 1 );
		$second = $this->create_chapter( $this->story_id, 2 );
		$other  = $this->create_chapter( $this->create_story( $this->author_id ), 1 );

		foreach ( array( array(), array( $second ), array( $second, $second ), array( $second, $other ), array( $second, $first, $other ) ) as $chapter_ids ) {
			$this->assertFalse( Fanfic_Author_Dashboard::reorder_chapters( $this->story_id, $chapter_ids ) );
		}
		$this->assertSame( array( 1, 2, 1 ), array_map( array( $this, 'get_number' ), array( $first, $second, $other ) ) );
	}

	public function test_only_people_who_can_edit_the_story_reorder_it() {
		$first  = $this->create_chapter( $this->story_id, 1 );
		$second = $this->create_chapter( $this->story_id, 2 );
		$order  = array( $second, $first );

		$this->assertFalse( $this->request_order( $this->create_user( 'other', 'fanfiction_author' ), $order ) );

		update_post_meta( $this->story_id, '_fanfic_story_blocked', 1 );
		$this->assertFalse( $this->request_order( $this->author_id, $order ), 'The story is blocked.' );
		delete_post_meta( $this->story_id, '_fanfic_story_blocked' );

		get_userdata( $this->author_id )->set_role( 'fanfiction_banned_user' );
		$this->assertFalse( $this->request_order( $this->author_id, $order ), 'The author is banned.' );
		$this->assertSame( 1, $this->get_number( $first ) );

		get_userdata( $this->author_id )->set_role( 'fanfiction_author' );
		$this->assertTrue( $this->request_order( $this->author_id, $order ) );
		$this->assertSame( 1, $this->get_number( $second ) );

		$this->assertTrue( $this->request_order( $this->create_user( 'moderator', 'fanfiction_moderator' ), array( $first, $second ) ) );
		$this->assertSame( 1, $this->get_number( $first ) );
	}

	public function test_accepted_coauthors_reorder_chapters() {
		$coauthor_id = $this->create_user( 'coauthor', 'fanfiction_author' );
		$first       = $this->create_chapter( $this->story_id, 1 );
		$second      = $this->create_chapter( $this->story_id, 2 );

		update_option( 'fanfic_settings', array_merge( (array) get_option( 'fanfic_settings', array() ), array( 'enable_coauthors' => true ) ) );
		Fanfic_Coauthors::invite_coauthor( $this->story_id, $coauthor_id, $this->author_id );
		$this->assertFalse( $this->request_order( $coauthor_id, array( $second, $first ) ), 'The invitation is pending.' );

		Fanfic_Coauthors::accept_invitation( $this->story_id, $coauthor_id );
		$this->assertTrue( $this->request_order( $coauthor_id, array( $second, $first ) ) );
	}
}
