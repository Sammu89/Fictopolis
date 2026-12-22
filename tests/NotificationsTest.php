<?php
/**
 * Followers hear about new content once, and only about content they can read.
 */
class NotificationsTest extends Fanfic_Test_Case {

	private $author_id;
	private $follower_id;

	public function set_up() {
		parent::set_up();
		$this->author_id   = $this->create_user( 'author', 'fanfiction_author' );
		$this->follower_id = $this->create_user( 'follower' );
		Fanfic_Follows::toggle_author_follow( $this->follower_id, $this->author_id );
		$this->run_notifications();
	}

	public function test_author_follow_can_be_undone() {
		$this->assertSame( array( $this->follower_id ), array_map( 'intval', Fanfic_Follows::get_author_follower_user_ids( $this->author_id ) ) );

		Fanfic_Follows::toggle_author_follow( $this->follower_id, $this->author_id );

		$this->assertSame( array(), Fanfic_Follows::get_author_follower_user_ids( $this->author_id ) );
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
		update_post_meta( $story_id, '_fanfic_story_blocked', 1 );

		$this->assertSame( array( 'mails' => array(), 'notices' => array() ), $this->run_notifications() );
	}

	public function test_settings_turn_notifications_off() {
		update_user_meta( $this->follower_id, 'fanfic_notification_settings', array_fill_keys( array_keys( Fanfic_Notification_Preferences::get_defaults() ), false ) );

		$this->create_chapter( $this->create_story( $this->author_id ) );

		$this->assertSame( array( 'mails' => array(), 'notices' => array() ), $this->run_notifications() );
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
