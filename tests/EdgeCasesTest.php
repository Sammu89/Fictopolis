<?php
/**
 * Unusual but possible situations when writing, publishing and changing roles.
 */
class EdgeCasesTest extends Fanfic_Test_Case {

	private $author_id;

	public function set_up() {
		parent::set_up();

		$this->author_id = $this->create_user( 'author', 'fanfiction_author' );
		wp_set_current_user( $this->author_id );
	}

	/**
	 * Send a form as the browser does, and return the answer.
	 */
	private function send( $handler, $fields ) {
		$die = function () {
			return function () {
				throw new WPDieException();
			};
		};
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $die );
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST                     = wp_slash( $fields );

		ob_start();
		try {
			call_user_func( $handler );
		} catch ( WPDieException $e ) {
			// Every answer ends this way.
			unset( $e );
		}
		$answer = json_decode( ob_get_clean(), true );

		$_POST                     = array();
		$_SERVER['REQUEST_METHOD'] = 'GET';
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', $die );

		return $answer;
	}

	private function send_new_chapter( $story_id, $fields = array() ) {
		return $this->send(
			array( 'Fanfic_Chapter_Handler', 'handle_create_chapter_submission' ),
			$fields + array(
				'fanfic_create_chapter_submit' => '1',
				'fanfic_create_chapter_nonce'  => wp_create_nonce( 'fanfic_create_chapter_action_' . $story_id ),
				'fanfic_story_id'              => $story_id,
				'fanfic_chapter_action'        => 'publish',
				'fanfic_chapter_type'          => 'chapter',
				'fanfic_chapter_number'        => 1,
				'fanfic_chapter_content'       => '<p>Text</p>',
			)
		);
	}

	private function send_chapter( $chapter_id, $fields = array() ) {
		return $this->send(
			array( 'Fanfic_Chapter_Handler', 'handle_edit_chapter_submission' ),
			$fields + array(
				'fanfic_edit_chapter_submit' => '1',
				'fanfic_edit_chapter_nonce'  => wp_create_nonce( 'fanfic_edit_chapter_action_' . $chapter_id ),
				'fanfic_chapter_id'          => $chapter_id,
				'fanfic_chapter_action'      => 'update',
				'fanfic_chapter_type'        => 'chapter',
				'fanfic_chapter_number'      => 1,
				'fanfic_chapter_content'     => '<p>Text</p>',
			)
		);
	}

	private function send_story( $story_id, $fields = array() ) {
		return $this->send(
			array( 'Fanfic_Story_Handler', 'handle_unified_story_form' ),
			$fields + array(
				'fanfic_story_nonce'        => wp_create_nonce( 'fanfic_story_form_action' . ( $story_id ? '_' . $story_id : '' ) ),
				'fanfic_story_form_mode'    => $story_id ? 'edit' : 'create',
				'fanfic_story_id'           => $story_id,
				'fanfic_story_title'        => 'Story',
				'fanfic_story_introduction' => 'Introduction',
				'fanfic_story_genres'       => $this->get_term_ids( 'Adventure', 'fanfiction_genre' ),
				'fanfic_story_status'       => $this->get_term_ids( 'Ongoing', 'fanfiction_status' )[0],
				'fanfic_form_action'        => 'publish',
			)
		);
	}

	private function get_term_ids( $name, $taxonomy ) {
		$term = term_exists( $name, $taxonomy );
		$term = $term ? $term : wp_insert_term( $name, $taxonomy );

		return array( (int) $term['term_id'] );
	}

	private function count_chapters( $story_id ) {
		return count( get_children( array( 'post_parent' => $story_id, 'post_type' => 'fanfiction_chapter' ) ) );
	}

	public function test_refused_chapter_leaves_no_copy() {
		$story_id = $this->create_story( $this->author_id );
		$this->create_chapter( $story_id, 1 );

		$this->assertFalse( $this->send_new_chapter( $story_id )['success'], 'Number in use' );
		$this->assertFalse( $this->send_new_chapter( $story_id, array( 'fanfic_chapter_number' => 2, 'fanfic_chapter_content' => '<p>&nbsp;</p>' ) )['success'], 'No text' );
		$this->assertSame( 1, $this->count_chapters( $story_id ) );

		$this->assertTrue( $this->send_new_chapter( $story_id, array( 'fanfic_chapter_number' => 2 ) )['success'] );
		$this->assertSame( 2, $this->count_chapters( $story_id ) );
	}

	public function test_visible_chapter_stays_valid() {
		$story_id = $this->create_story( $this->author_id );
		$this->create_chapter( $story_id, 1 );
		$chapter_id = $this->create_chapter( $story_id, 2 );

		$this->assertFalse( $this->send_chapter( $chapter_id, array( 'fanfic_chapter_number' => 1 ) )['success'] );
		$this->assertFalse( $this->send_chapter( $chapter_id, array( 'fanfic_chapter_number' => 2, 'fanfic_chapter_content' => '<p></p>' ) )['success'] );
		$this->assertSame( '2', get_post_meta( $chapter_id, '_fanfic_chapter_number', true ) );
	}

	public function test_update_keeps_the_chapter_hidden_or_visible() {
		$story_id = $this->create_story( $this->author_id );
		$visible  = $this->create_chapter( $story_id, 1 );
		$hidden   = $this->create_chapter( $story_id, 2, 'draft' );

		$this->assertTrue( $this->send_chapter( $visible )['success'] );
		$this->assertTrue( $this->send_chapter( $hidden, array( 'fanfic_chapter_number' => 2 ) )['success'] );
		$this->assertSame( 'publish', get_post_status( $visible ) );
		$this->assertSame( 'draft', get_post_status( $hidden ) );
	}

	public function test_epilogue_stays_last_when_updated() {
		$story_id = $this->create_story( $this->author_id );
		$this->create_chapter( $story_id, 1 );
		$epilogue_id = $this->create_chapter( $story_id, 2 );
		update_post_meta( $epilogue_id, '_fanfic_chapter_type', 'epilogue' );

		// Earlier versions could save 0 here, which placed it first.
		foreach ( array( 1000, 0 ) as $number ) {
			update_post_meta( $epilogue_id, '_fanfic_chapter_number', $number );
			$this->assertTrue( $this->send_chapter( $epilogue_id, array( 'fanfic_chapter_type' => 'epilogue', 'fanfic_chapter_number' => '' ) )['success'] );
			$this->assertSame( '1000', get_post_meta( $epilogue_id, '_fanfic_chapter_number', true ) );
		}
	}

	public function test_date_change_is_not_a_content_update() {
		$story_id   = $this->create_story( $this->author_id );
		$chapter_id = $this->create_chapter( $story_id, 1 );
		$text       = "It's a \"quote\"";
		wp_update_post( wp_slash( array( 'ID' => $chapter_id, 'post_content' => $text ) ) );
		update_post_meta( $story_id, '_fanfic_content_updated_date', '2020-01-01 00:00:00' );

		$answer = $this->send_chapter( $chapter_id, array( 'fanfic_chapter_content' => $text, 'fanfic_chapter_publish_date' => '2021-01-01T00:00' ) );

		$this->assertTrue( $answer['success'] );
		$this->assertSame( '2021-01-01', get_the_date( 'Y-m-d', $chapter_id ) );
		$this->assertSame( '2020-01-01 00:00:00', get_post_meta( $story_id, '_fanfic_content_updated_date', true ) );
	}

	public function test_story_needs_a_visible_chapter() {
		$story_id   = $this->create_story( $this->author_id, 'Story', 'draft' );
		$chapter_id = $this->create_chapter( $story_id, 1, 'draft' );

		$this->assertFalse( $this->send_story( $story_id )['success'] );
		$this->assertSame( 'draft', get_post_status( $story_id ) );

		$this->set_status( $chapter_id, 'publish' );
		$this->assertTrue( $this->send_story( $story_id )['success'] );
		$this->assertSame( 'publish', get_post_status( $story_id ) );
	}

	public function test_publishing_checks_the_genres_just_sent() {
		$story_id = $this->create_story( $this->author_id, 'Story', 'draft' );
		$this->create_chapter( $story_id, 1 );

		$this->assertFalse( $this->send_story( $story_id, array( 'fanfic_story_genres' => array() ) )['success'] );
		$this->assertSame( array(), wp_get_post_terms( $story_id, 'fanfiction_genre' ) );
		$this->assertTrue( $this->send_story( $story_id )['success'] );
		$this->assertFalse( $this->send_story( $story_id, array( 'fanfic_story_genres' => array(), 'fanfic_form_action' => 'update' ) )['success'] );
		$this->assertCount( 1, wp_get_post_terms( $story_id, 'fanfiction_genre' ) );
	}

	public function test_hidden_stories_have_their_own_address() {
		$urls = array();
		foreach ( array( 'Same title', 'Same title', '???', '...' ) as $title ) {
			$story_id = $this->send_story( 0, array( 'fanfic_story_title' => $title ) )['data']['story_id'];
			$this->assertNotSame( '', get_post_field( 'post_name', $story_id ) );
			$urls[] = get_permalink( $story_id );
		}

		$this->assertCount( 4, array_unique( $urls ) );
	}

	public function test_roles_follow_the_visible_stories() {
		get_userdata( $this->author_id )->add_role( 'editor' );
		$story_id = $this->create_story( $this->author_id );

		Fanfic_Author_Demotion::run_manual();
		$this->assertContains( 'fanfiction_author', get_userdata( $this->author_id )->roles );

		$this->set_status( $story_id, 'draft' );
		$this->mails = array();
		Fanfic_Author_Demotion::run_manual();
		$this->assertSame( array(), $this->mails );
		$this->assertEqualSets( array( 'editor', 'fanfiction_reader' ), get_userdata( $this->author_id )->roles );
		$this->assertTrue( user_can( $this->author_id, 'edit_post', $story_id ) );

		$this->set_status( $story_id, 'publish' );
		$this->assertEqualSets( array( 'editor', 'fanfiction_author' ), get_userdata( $this->author_id )->roles );
	}

	public function test_translations_hide_blocked_stories_and_repeated_languages() {
		global $wpdb;

		$languages = $wpdb->get_col( "SELECT id FROM {$wpdb->prefix}fanfic_languages LIMIT 2" );
		$first_id  = $this->create_story( $this->author_id, 'First' );
		$second_id = $this->create_story( $this->author_id, 'Second' );
		Fanfic_Languages::save_story_language( $first_id, $languages[0] );
		Fanfic_Languages::save_story_language( $second_id, $languages[1] );
		Fanfic_Translations::save_story_translations( $first_id, array( $second_id ) );
		$this->assertCount( 1, Fanfic_Translations::get_translation_siblings( $first_id ) );

		fanfic_block_story( $second_id, 'manual' );
		$this->assertCount( 0, Fanfic_Translations::get_translation_siblings( $first_id ) );
		$this->assertCount( 1, Fanfic_Translations::get_translation_siblings( $first_id, false ) );

		Fanfic_Languages::save_story_language( $first_id, $languages[1] );
		$this->assertWPError( Fanfic_Translations::save_story_translations( $first_id, array( $second_id ) ) );
		$this->assertCount( 0, Fanfic_Translations::get_translation_siblings( $first_id, false ) );
	}

	public function test_no_comments_on_a_chapter_of_a_hidden_story() {
		$story_id   = $this->create_story( $this->author_id );
		$chapter_id = $this->create_chapter( $story_id, 1 );
		$comment    = array( 'comment_post_ID' => $chapter_id );
		$this->assertSame( $comment, Fanfic_Comments::block_comment_on_hidden_content( $comment ) );

		$this->set_status( $story_id, 'draft' );
		$this->expectException( WPDieException::class );
		Fanfic_Comments::block_comment_on_hidden_content( $comment );
	}

	public function test_chapter_with_a_future_date_waits_and_is_announced_when_visible() {
		$story_id = $this->create_story( $this->author_id );
		$this->create_chapter( $story_id, 1 );
		$reader_id = $this->create_user( 'reader' );
		Fanfic_Follows::toggle_follow( $reader_id, $story_id );
		$this->run_notifications();
		wp_set_object_terms( $story_id, $this->get_term_ids( 'On Hiatus', 'fanfiction_status' ), 'fanfiction_status' );
		$this->run_notifications();

		$date   = wp_date( 'Y-m-d\TH:i', time() + 2 * DAY_IN_SECONDS );
		$answer = $this->send_new_chapter( $story_id, array( 'fanfic_chapter_number' => 2, 'fanfic_chapter_publish_date' => $date ) );
		$id     = $answer['data']['chapter_id'];
		$this->assertStringContainsString( 'scheduled', $answer['data']['message'] );
		$this->assertSame( 'future', get_post_status( $id ) );
		$this->assertNotFalse( wp_next_scheduled( 'publish_future_post', array( $id ) ) );
		$this->assertSame( array(), $this->run_notifications()['mails'] );
		$this->assertCount( 1, Fanfic_Feeds::get_chapters( $story_id ) );

		// Saving it again changes nothing, and it can move further away.
		$this->assertSame( 'future', $this->send_chapter( $id, array( 'fanfic_chapter_number' => 2, 'fanfic_chapter_publish_date' => $date ) )['data']['chapter_status'] );
		$later = wp_date( 'Y-m-d\TH:i', time() + 3 * DAY_IN_SECONDS );
		$this->assertSame( 'future', $this->send_chapter( $id, array( 'fanfic_chapter_number' => 2, 'fanfic_chapter_publish_date' => $later ) )['data']['chapter_status'] );

		update_post_meta( $id, '_fanfic_chapter_content_updated_date', '2020-01-01 00:00:00' );
		wp_publish_post( $id );
		$this->assertSame( array( 'reader@example.org' ), $this->run_notifications()['mails'] );
		$this->assertSame( current_time( 'Y-m-d' ), substr( get_post_meta( $story_id, '_fanfic_content_updated_date', true ), 0, 10 ) );
		$this->assertCount( 2, Fanfic_Feeds::get_chapters( $story_id ) );
	}

	public function test_scheduling_can_be_cancelled_but_not_used_on_a_visible_chapter() {
		$story_id = $this->create_story( $this->author_id );
		$visible  = $this->create_chapter( $story_id, 1 );
		$hidden   = $this->create_chapter( $story_id, 2, 'draft' );
		$date     = wp_date( 'Y-m-d\TH:i', time() + DAY_IN_SECONDS );
		$fields   = array( 'fanfic_chapter_number' => 2, 'fanfic_chapter_publish_date' => $date );

		$new_text = array( 'fanfic_chapter_content' => 'Something completely different', 'fanfic_chapter_publish_date' => $date );
		$this->assertFalse( $this->send_chapter( $visible, $new_text )['success'] );
		$this->assertSame( 'publish', get_post_status( $visible ) );

		$this->assertSame( 'future', $this->send_chapter( $hidden, $fields + array( 'fanfic_chapter_action' => 'publish' ) )['data']['chapter_status'] );
		$this->assertSame( 'draft', $this->send_chapter( $hidden, $fields + array( 'fanfic_chapter_action' => 'draft' ) )['data']['chapter_status'] );
		$this->assertFalse( wp_next_scheduled( 'publish_future_post', array( $hidden ) ) );

		$this->send_chapter( $hidden, $fields + array( 'fanfic_chapter_action' => 'publish' ) );
		$answer = $this->send(
			array( 'Fanfic_Auto_Draft_Warning', 'ajax_publish_chapter' ),
			array( 'chapter_id' => $hidden, 'nonce' => wp_create_nonce( 'fanfic_publish_chapter' ) )
		);
		$this->assertTrue( $answer['success'] );
		$this->assertSame( 'publish', get_post_status( $hidden ) );
		$this->assertLessThanOrEqual( time(), get_post_time( 'U', true, $hidden ) );
	}

	public function test_dates_that_do_not_exist_are_refused() {
		$story_id = $this->create_story( $this->author_id );

		foreach ( array( '2026-02-30T10:00', '2026-02-10T25:00', 'tomorrow' ) as $date ) {
			$this->assertFalse( $this->send_new_chapter( $story_id, array( 'fanfic_chapter_publish_date' => $date ) )['success'], $date );
		}
	}

	public function test_tags_keep_the_letters_of_any_language() {
		$story_id = $this->create_story( $this->create_user( 'tagger', 'fanfiction_author' ) );
		fanfic_save_visible_tags( $story_id, 'Mistério, CORAÇÃO de leão, mistério!, Тайна, 秘密, <b>slow-burn</b>' );

		$this->assertSame( array( 'mistério', 'coração de leão', 'тайна', '秘密' ), array_slice( fanfic_get_visible_tags( $story_id ), 0, 4 ) );
		$this->assertSame( '', fanfic_sanitize_tag( "\xC3\x28" ) );
	}
}
