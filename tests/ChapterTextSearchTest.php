<?php
/**
 * Optional search in the text of the chapters.
 */
class ChapterTextSearchTest extends Fictop_Test_Case {

	private $author_id;

	public function set_up() {
		parent::set_up();
		$this->author_id = $this->create_user( 'author', 'fictopolis_author' );
	}

	private function create_text( $story_id, $number, $text, $status = 'publish' ) {
		$chapter_id = $this->create_chapter( $story_id, $number, 'draft' );
		wp_update_post( wp_slash( array( 'ID' => $chapter_id, 'post_content' => $text, 'post_status' => $status ) ) );

		return $chapter_id;
	}

	private function turn( $enabled ) {
		Fictop_Settings::update_setting( 'enable_chapter_text_search', $enabled );
	}

	private function count_rows() {
		return Fictop_Chapter_Text_Index::get_progress()['indexed'];
	}

	public function test_nothing_is_stored_by_default() {
		$this->create_text( $this->create_story( $this->author_id ), 1, 'Text' );

		$this->assertSame( 0, $this->count_rows() );
		$this->assertFalse( wp_next_scheduled( Fictop_Chapter_Text_Index::BUILD_HOOK, array( 0 ) ) );
	}

	public function test_index_follows_the_chapters() {
		global $wpdb;
		$story_id = $this->create_story( $this->author_id );
		$visible  = $this->create_text( $story_id, 1, 'Old text' );
		$this->create_text( $story_id, 2, 'Hidden text', 'draft' );

		$this->turn( true );
		$this->assertNotFalse( wp_next_scheduled( Fictop_Chapter_Text_Index::BUILD_HOOK, array( 0 ) ) );
		Fictop_Chapter_Text_Index::build_batch();
		$this->assertSame( array( 'indexed' => 1, 'total' => 1 ), Fictop_Chapter_Text_Index::get_progress() );

		wp_update_post( wp_slash( array( 'ID' => $visible, 'post_content' => "<p>L'été</p><p>caf&eacute;</p>" ) ) );
		$this->assertSame( 'L été café', $wpdb->get_var( "SELECT content FROM {$wpdb->prefix}fictop_chapter_text" ) );

		$this->set_status( $visible, 'draft' );
		$this->assertSame( 0, $this->count_rows() );
		$this->set_status( $visible, 'publish' );
		$this->assertSame( 1, $this->count_rows() );
		wp_delete_post( $visible, true );
		$this->assertSame( 0, $this->count_rows() );
	}

	public function test_readers_find_stories_by_the_text() {
		$this->turn( true );
		$first   = $this->create_story( $this->author_id, 'First' );
		$second  = $this->create_story( $this->author_id, 'Second' );
		$posts   = array( $first, $second );
		$posts[] = $this->create_text( $first, 1, "<p>The dragon ate l'orange.</p>" );
		$posts[] = $this->create_text( $second, 1, 'A dragon slept.' );
		$blocked = $this->create_text( $second, 2, 'A secret unicorn.' );
		$posts[] = $blocked;
		update_post_meta( $blocked, '_fictop_chapter_blocked', 1 );
		// A full-text index only finds saved rows, and tests normally save nothing.
		self::commit_transaction();

		$found = array();
		foreach ( array( 'dragon', 'the DRAGON orange', 'unicorn', 'dragon unicorn', 'of', '+-"(*' ) as $search ) {
			$ids = Fictop_Chapter_Text_Index::search( $search );
			sort( $ids );
			$found[ $search ] = $ids;
		}
		$merged = Fictop_Search_Index::search( 'orange' );
		$this->turn( false );
		$off = Fictop_Search_Index::search( 'orange' );

		foreach ( $posts as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		wp_delete_user( $this->author_id );
		self::commit_transaction();

		$this->assertSame(
			array(
				'dragon'            => array( $first, $second ),
				'the DRAGON orange' => array( $first ),
				'unicorn'           => array(),
				'dragon unicorn'    => array(),
				'of'                => array(),
				'+-"(*'             => array(),
			),
			$found
		);
		$this->assertSame( array( $first ), $merged );
		$this->assertSame( array(), $off );
	}
}
