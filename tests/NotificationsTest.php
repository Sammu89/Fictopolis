<?php
/**
 * Followers hear about new content once, and only about content they can read.
 */
class NotificationsTest extends Fictop_Test_Case {

	private $author_id;
	private $follower_id;

	public function set_up() {
		parent::set_up();
		$this->author_id   = $this->create_user( 'author', 'fictopolis_author' );
		$this->follower_id = $this->create_user( 'follower' );
		Fictop_Follows::toggle_author_follow( $this->follower_id, $this->author_id );
		$this->run_notifications();
	}

	public function test_author_follow_can_be_undone() {
		$this->assertSame( array( $this->follower_id ), array_map( 'intval', Fictop_Follows::get_author_follower_user_ids( $this->author_id ) ) );

		Fictop_Follows::toggle_author_follow( $this->follower_id, $this->author_id );

		$this->assertSame( array(), Fictop_Follows::get_author_follower_user_ids( $this->author_id ) );
	}

	public function test_new_story_is_announced_once() {
		$story_id = $this->create_story( $this->author_id, 'New', 'draft' );
		$this->create_chapter( $story_id );
		$this->assertSame( array(), $this->run_notifications()['mails'], 'A hidden story is not announced.' );

		$this->set_status( $story_id, 'publish' );
		$sent = $this->run_notifications();
		$this->assertSame( array( 'follower@example.org' ), $sent['mails'] );
		$this->assertSame( array( $this->follower_id => array( 'new_story' ) ), $sent['notices'] );

		$this->set_status( $story_id, 'draft' );
		$this->set_status( $story_id, 'publish' );
		$this->assertSame( array(), $this->run_notifications()['notices'], 'Hiding and showing a story is not news.' );
	}

	public function test_new_chapter_is_announced() {
		$story_id = $this->create_story( $this->author_id );
		$this->create_chapter( $story_id );
		$this->run_notifications();

		$this->create_chapter( $story_id, 2 );

		$this->assertSame( array( $this->follower_id => array( 'new_chapter' ) ), $this->run_notifications()['notices'] );
	}

	public function test_blocked_story_is_not_announced() {
		$story_id = $this->create_story( $this->author_id );
		$this->create_chapter( $story_id );
		$this->run_notifications();

		$this->create_chapter( $story_id, 2 );
		update_post_meta( $story_id, '_fictop_story_blocked', 1 );

		$this->assertSame( array( 'mails' => array(), 'notices' => array() ), $this->run_notifications() );
	}

	public function test_settings_turn_notifications_off() {
		update_user_meta( $this->follower_id, 'fictop_notification_settings', array_fill_keys( array_keys( Fictop_Notification_Preferences::get_defaults() ), false ) );

		$this->create_chapter( $this->create_story( $this->author_id ) );

		$this->assertSame( array( 'mails' => array(), 'notices' => array() ), $this->run_notifications() );
	}

	public function test_finished_and_abandoned_stories_have_their_own_email() {
		$story_id = $this->create_story( $this->author_id, 'Dragons' );
		$this->create_chapter( $story_id );
		Fictop_Interactions::toggle_follow( $story_id, $this->follower_id );
		$this->run_notifications();

		$subjects = array();
		add_filter(
			'pre_wp_mail',
			static function ( $result, $mail ) use ( &$subjects ) {
				$subjects[] = $mail['subject'];
				return $result;
			},
			20,
			2
		);
		foreach ( array( 'finished', 'ongoing', 'abandoned', 'On Hiatus' ) as $status ) {
			wp_set_object_terms( $story_id, $status, 'fictopolis_status' );
			$this->assertSame( array( $this->follower_id => array( 'story_status_change' ) ), $this->run_notifications()['notices'], $status );
		}
		$this->assertSame( array( '"Dragons" is finished', '"Dragons" is now Ongoing', '"Dragons" was abandoned', '"Dragons" is now On Hiatus' ), $subjects );

		update_option( Fictop_Email_Templates::OFF_OPTION, array( Fictop_Email_Templates::TYPE_FINISHED ) );
		wp_set_object_terms( $story_id, 'finished', 'fictopolis_status' );
		$sent = $this->run_notifications();
		$this->assertSame( array(), $sent['mails'] );
		$this->assertSame( array( $this->follower_id => array( 'story_status_change' ) ), $sent['notices'] );
	}

	public function test_emails_that_are_off_only_leave_the_notice() {
		update_option( Fictop_Email_Templates::OFF_OPTION, array( 'new_story', 'new_comment' ) );
		$chapter_id = $this->create_chapter( $this->create_story( $this->author_id ) );
		$sent       = $this->run_notifications();
		$this->assertSame( array(), $sent['mails'] );
		$this->assertSame( array( 'new_story' ), $sent['notices'][ $this->follower_id ] );

		wp_insert_comment( array( 'comment_post_ID' => $chapter_id, 'comment_content' => 'Nice', 'user_id' => $this->follower_id, 'comment_approved' => 1 ) );
		$this->assertSame( array( 'mails' => array(), 'notices' => array( $this->author_id => array( 'new_comment' ) ) ), $this->run_notifications() );
		$this->assertTrue( Fictop_Notification_Preferences::is_offered( 'email_new_comment' ), 'Replies still go out.' );

		update_option( Fictop_Email_Templates::OFF_OPTION, array( 'new_comment', 'comment_reply' ) );
		$this->assertFalse( Fictop_Notification_Preferences::is_offered( 'email_new_comment' ) );
	}

	public function test_comment_notifies_author_and_reply_notifies_commenter() {
		$chapter_id = $this->create_chapter( $this->create_story( $this->author_id ) );
		$this->run_notifications();

		$comment = array(
			'comment_post_ID'  => $chapter_id,
			'comment_content'  => 'Nice',
			'user_id'          => $this->follower_id,
			'comment_approved' => 1,
		);
		$comment_id = wp_insert_comment( $comment );
		$this->assertSame( array( $this->author_id => array( 'new_comment' ) ), $this->run_notifications()['notices'] );

		wp_insert_comment( array_merge( $comment, array( 'user_id' => $this->author_id, 'comment_parent' => $comment_id ) ) );
		$this->assertSame( array( $this->follower_id => array( 'comment_reply' ) ), $this->run_notifications()['notices'] );
	}
}
