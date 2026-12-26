<?php
/**
 * The author corrects a blocked story and asks the moderators for a new review.
 */

class BlockReviewTest extends Fictop_Test_Case {

	private $moderator;
	private $author;
	private $story_id;
	private $chapter_id;

	public static function set_up_before_class() {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-messages-table.php';
	}

	public function set_up() {
		parent::set_up();
		$this->moderator  = $this->create_user( 'moderator', 'fictopolis_moderator' );
		$this->author     = $this->create_user( 'author', 'fictopolis_author' );
		$this->story_id   = $this->create_story( $this->author );
		$this->chapter_id = $this->create_chapter( $this->story_id );
		$_SERVER['REQUEST_METHOD'] = 'POST';
	}

	public function tear_down() {
		$_POST    = array();
		$_REQUEST = array();
		$_SERVER['REQUEST_METHOD'] = 'GET';
		parent::tear_down();
	}

	private function block( $post_id = 0 ) {
		wp_set_current_user( $this->moderator );
		if ( $post_id ) {
			fictop_block_chapter( $post_id, 'spam', $this->moderator );
		} else {
			fictop_block_story( $this->story_id, 'spam', $this->moderator, 'A link to a shop.' );
		}
		wp_set_current_user( $this->author );
	}

	private function save_story( $data = array() ) {
		return $this->ajax(
			array( 'Fictop_Story_Handler', 'handle_unified_story_form' ),
			array_merge(
				array(
					'fictop_story_nonce'        => wp_create_nonce( 'fictop_story_form_action_' . $this->story_id ),
					'fictop_story_form_mode'    => 'edit',
					'fictop_story_id'           => $this->story_id,
					'fictop_form_action'        => 'update',
					'fictop_story_title'        => 'Story',
					'fictop_story_introduction' => 'Introduction',
					'fictop_story_genres'       => wp_get_object_terms( $this->story_id, 'fictopolis_genre', array( 'fields' => 'ids' ) ),
					'fictop_story_status'       => wp_get_object_terms( $this->story_id, 'fictopolis_status', array( 'fields' => 'ids' ) )[0],
				),
				$data
			)
		);
	}

	private function save_chapter( $data = array() ) {
		return $this->ajax(
			array( 'Fictop_Chapter_Handler', 'handle_edit_chapter_submission' ),
			array_merge(
				array(
					'fictop_edit_chapter_submit' => '1',
					'fictop_edit_chapter_nonce'  => wp_create_nonce( 'fictop_edit_chapter_action_' . $this->chapter_id ),
					'fictop_chapter_id'          => $this->chapter_id,
					'fictop_chapter_action'      => 'update',
					'fictop_chapter_type'        => 'chapter',
					'fictop_chapter_number'      => 1,
					'fictop_chapter_title'       => 'Chapter title 1',
					'fictop_chapter_content'     => '<p>New text.</p>',
				),
				$data
			)
		);
	}

	private function moderate( $action, $data = array(), $target_id = 0 ) {
		wp_set_current_user( $this->moderator );
		$target_id = $target_id ? $target_id : $this->story_id;
		$thread    = Fictop_Moderation_Messages::get_active_message( $this->author, 'fictopolis_chapter' === get_post_type( $target_id ) ? 'chapter' : 'story', $target_id );
		$answer    = $this->ajax(
			array( 'Fictop_Ajax_Handlers', 'ajax_mod_message_action' ),
			array_merge(
				array(
					'message_id'  => $thread['id'],
					'action_type' => $action,
				),
				$data
			)
		);
		wp_set_current_user( $this->author );

		return $answer;
	}

	public function test_the_author_corrects_the_story_and_it_stays_blocked() {
		$this->block();
		$answer = $this->save_story( array( 'fictop_story_introduction' => 'Corrected' ) );

		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$this->assertSame( 'Corrected', get_post_field( 'post_excerpt', $this->story_id ) );
		$this->assertTrue( fictop_is_story_blocked( $this->story_id ) );
		$this->assertSame( 'blocked', $answer['data']['status_class'] );
		$this->assertStringContainsString( 'name="fictop_request_review"', $answer['data']['block_notice'] );
		$this->assertStringNotContainsString( 'disabled', $answer['data']['block_notice'] );
	}

	public function test_a_correction_never_changes_the_visibility() {
		$this->block();
		$this->assertTrue( $this->save_story( array( 'fictop_form_action' => 'save_draft' ) )['success'] );
		$this->assertSame( 'publish', get_post_status( $this->story_id ) );
		$this->assertTrue( $this->save_chapter( array( 'fictop_chapter_action' => 'draft' ) )['success'] );
		$this->assertSame( 'publish', get_post_status( $this->chapter_id ) );
		$this->assertFalse( fictop_current_user_can_edit( 'story', $this->story_id ) );
		$this->assertFalse( fictop_current_user_can_delete_chapter( $this->chapter_id ) );
		$this->assertFalse( current_user_can( 'delete_fictopolis_story', $this->story_id ) );
	}

	public function test_only_the_author_corrects() {
		$this->block();
		$this->assertTrue( Fictop_Block_Review::can_correct( $this->story_id ) );
		$this->assertTrue( Fictop_Block_Review::can_correct( $this->chapter_id ) );

		wp_set_current_user( $this->create_user( 'other', 'fictopolis_author' ) );
		$this->assertFalse( Fictop_Block_Review::can_correct( $this->story_id ) );
		$this->assertFalse( $this->save_story( array( 'fictop_story_introduction' => 'Other' ) )['success'] );
		$this->assertFalse( $this->save_chapter()['success'] );
		$this->assertSame( 'Introduction', get_post_field( 'post_excerpt', $this->story_id ) );

		wp_set_current_user( $this->author );
		update_post_meta( $this->story_id, '_fictop_block_type', 'ban' );
		$this->assertFalse( Fictop_Block_Review::can_correct( $this->story_id ), 'Not when the account is suspended.' );
		$this->assertFalse( $this->save_story( array( 'fictop_story_introduction' => 'Other' ) )['success'] );
	}

	public function test_the_request_needs_a_change() {
		$this->block();
		$this->assertWPError( Fictop_Block_Review::request( $this->story_id ) );

		$this->save_story();
		$this->assertFalse( Fictop_Block_Review::has_changes( $this->story_id ), 'The same content is not a correction.' );

		$this->save_story( array( 'fictop_story_introduction' => 'Corrected' ) );
		$this->assertTrue( Fictop_Block_Review::request( $this->story_id ) );
		$this->assertTrue( Fictop_Block_Review::is_requested( $this->story_id ) );
		$this->assertStringContainsString( 'is-waiting', Fictop_Block_Review::get_notice( $this->story_id, 'edit-story' ) );
		$this->assertSame( 1, Fictop_Moderation_Messages::count_needing_moderator() );
		$this->assertWPError( Fictop_Block_Review::request( $this->story_id ), 'Only one request at a time.' );
	}

	public function test_the_moderator_sees_what_changed() {
		wp_update_post(
			array(
				'ID'           => $this->chapter_id,
				'post_content' => '<p>First line stays.</p><p>Buy <a href="https://shop.example">here</a> now.</p>',
			)
		);
		$this->block();
		$this->save_story( array( 'fictop_story_introduction' => 'Introduction corrected' ) );
		$this->save_chapter( array( 'fictop_chapter_content' => '<p>First line stays.</p><p>Read now. <script>alert(1)</script></p>' ) );

		$changes = array_column( Fictop_Block_Review::get_changes( $this->story_id ), 1, 0 );
		$this->assertSame( array( 'Introduction', 'Chapter 1: Chapter title 1' ), array_keys( $changes ) );
		$this->assertStringContainsString( '<ins>', $changes['Introduction'] );
		$this->assertStringContainsString( 'shop.example', $changes['Chapter 1: Chapter title 1'] );
		$this->assertStringContainsString( '<del>', $changes['Chapter 1: Chapter title 1'] );
		$this->assertStringNotContainsString( '<script', $changes['Chapter 1: Chapter title 1'] );
	}

	public function test_formatting_alone_is_a_change_and_is_named() {
		$this->block();
		$text = str_repeat( 'lorem ipsum dolor ', 50 );
		$this->save_chapter( array( 'fictop_chapter_content' => '<strong>' . $text . '</strong>' ) );
		$changes = Fictop_Block_Review::get_changes( $this->story_id );
		$this->assertCount( 1, $changes );
		$this->assertStringContainsString( 'Only the formatting changed.', $changes[0][1] );
	}

	public function test_the_comparison_does_not_depend_on_the_language() {
		$this->block();
		$version = Fictop_Block_Review::get_version( $this->story_id );
		$french  = static function ( $text, $single ) {
			return 'Chapter %s' === $single ? 'Chapitre %s' : $text;
		};
		add_filter( 'gettext', $french, 10, 2 );
		$this->assertFalse( Fictop_Block_Review::has_changes( $this->story_id ) );
		$this->assertSame( $version, Fictop_Block_Review::get_version( $this->story_id ) );
	}

	public function test_new_corrections_need_words_and_a_new_change() {
		$this->block();
		$this->save_story( array( 'fictop_story_introduction' => 'Corrected' ) );
		Fictop_Block_Review::request( $this->story_id );

		$this->assertFalse( $this->moderate( 'corrections' )['success'] );
		$this->assertTrue( Fictop_Block_Review::is_requested( $this->story_id ) );

		$this->assertTrue( $this->moderate( 'corrections', array( 'author_reply' => 'Chapter 1 still has the link.' ) )['success'] );
		$this->assertTrue( fictop_is_story_blocked( $this->story_id ) );
		$this->assertFalse( Fictop_Block_Review::can_request( $this->story_id ), 'The refused version is not reviewed again.' );
		$notice = Fictop_Block_Review::get_notice( $this->story_id, 'edit-story' );
		$this->assertStringContainsString( '</strong> Chapter 1 still has the link.<', $notice );

		$this->save_chapter();
		$this->assertTrue( Fictop_Block_Review::request( $this->story_id ) );
	}

	public function test_the_approval_counts_only_for_the_version_that_was_read() {
		$this->block();
		$this->save_story( array( 'fictop_story_introduction' => 'Corrected' ) );
		Fictop_Block_Review::request( $this->story_id );
		$read = Fictop_Block_Review::get_version( $this->story_id );

		$this->save_chapter( array( 'fictop_chapter_content' => '<p>Buy at my shop.</p>' ) );
		$answer = $this->moderate( 'unblock', array( 'version' => $read ) );
		$this->assertFalse( $answer['success'] );
		$this->assertStringContainsString( '<ins>shop.</ins>', $answer['data']['changes'] );
		$this->assertTrue( fictop_is_story_blocked( $this->story_id ) );
		$this->assertFalse( $this->moderate( 'unblock' )['success'], 'Without a version it is refused too.' );

		preg_match( '/data-version="([^"]+)"/', $answer['data']['changes'], $match );
		$this->assertTrue( $this->moderate( 'unblock', array( 'version' => $match[1] ) )['success'] );
		$this->assertFalse( fictop_is_story_blocked( $this->story_id ) );
	}

	public function test_nothing_is_left_after_the_block() {
		$this->block();
		$this->assertNotEmpty( wp_get_post_revisions( $this->chapter_id, array( 'check_enabled' => false ) ) );
		$this->save_story( array( 'fictop_story_introduction' => 'Corrected' ) );
		Fictop_Block_Review::request( $this->story_id );
		fictop_unblock_story( $this->story_id, $this->moderator );

		$this->assertSame( array(), wp_get_post_revisions( $this->chapter_id, array( 'check_enabled' => false ) ) );
		foreach ( array( Fictop_Block_Review::SNAPSHOT_META, Fictop_Block_Review::REQUESTED_META, Fictop_Block_Review::REFUSED_META ) as $key ) {
			$this->assertSame( '', get_post_meta( $this->story_id, $key, true ) );
		}
		$this->assertTrue( fictop_current_user_can_edit( 'story', $this->story_id ) );
	}

	public function test_a_blocked_chapter_has_its_own_review() {
		$this->block( $this->chapter_id );
		$this->assertTrue( fictop_current_user_can_edit( 'story', $this->story_id ), 'The story is not blocked.' );
		$answer = $this->save_chapter( array( 'fictop_chapter_action' => 'draft' ) );
		$this->assertTrue( $answer['success'] );
		$this->assertStringContainsString( 'This chapter is blocked', $answer['data']['block_notice'] );
		$this->assertSame( 'publish', get_post_status( $this->chapter_id ) );

		$this->assertTrue( Fictop_Block_Review::request( $this->chapter_id ) );
		$version = Fictop_Block_Review::get_version( $this->chapter_id );
		$this->assertTrue( $this->moderate( 'unblock', array( 'version' => $version ), $this->chapter_id )['success'] );
		$this->assertFalse( fictop_is_chapter_blocked( $this->chapter_id ) );
	}

	public function test_the_list_of_messages_shows_the_request() {
		$this->block();
		$this->save_story( array( 'fictop_story_introduction' => 'Corrected' ) );
		Fictop_Block_Review::request( $this->story_id );

		wp_set_current_user( $this->moderator );
		set_current_screen( 'fictopolis-moderation' );
		$table = new Fictop_Messages_Table();
		$table->prepare_items();
		ob_start();
		$table->display_rows();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Asks for a new review', $html );
		$this->assertStringContainsString( 'fictop-msg-action-corrections', $html );
		$this->assertStringContainsString( 'data-version="' . Fictop_Block_Review::get_version( $this->story_id ) . '"', $html );
		$this->assertStringNotContainsString( 'fictop-msg-action-ignore', $html );
	}
}
