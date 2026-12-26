<?php
/**
 * Comments on stories and chapters.
 *
 * @package Fictopolis
 */

class CommentsTest extends Fictop_Test_Case {

	public static function set_up_before_class() {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		foreach ( array( 'admin', 'held-comments-table' ) as $file ) {
			require_once FICTOP_INCLUDES_DIR . "class-fictop-$file.php";
		}
	}

	/**
	 * Post a comment as a reader who never commented, and get its status.
	 */
	private function comment_status( $post_id, $text = 'I liked it.' ) {
		$reader = get_userdata( $this->create_user( 'reader' . wp_rand(), 'fictopolis_reader' ) );

		wp_set_current_user( $reader->ID );

		$comment_id = wp_new_comment(
			array(
				'comment_post_ID'      => $post_id,
				'comment_author'       => $reader->display_name,
				'comment_author_email' => $reader->user_email,
				'comment_author_url'   => '',
				'comment_author_IP'    => '127.0.0.1',
				'comment_agent'        => 'Tests',
				'comment_content'      => $text,
				'comment_type'         => 'comment',
				'user_id'              => $reader->ID,
			)
		);

		return wp_get_comment_status( $comment_id );
	}

	public function test_first_comment_shows_at_once_only_in_the_archive() {
		update_option( 'comment_previously_approved', '1' );
		$story_id = $this->create_story( $this->create_user( 'writer', 'fictopolis_author' ) );

		$this->assertSame( 'approved', $this->comment_status( $this->create_chapter( $story_id ) ) );
		$this->assertSame( 'unapproved', $this->comment_status( self::factory()->post->create() ) );
	}

	public function test_words_to_hold_and_manual_approval_still_work() {
		$story_id = $this->create_story( $this->create_user( 'writer', 'fictopolis_author' ) );

		update_option( 'moderation_keys', 'casino' );
		$this->assertSame( 'unapproved', $this->comment_status( $story_id, 'Visit my casino' ) );

		update_option( 'comment_moderation', '1' );
		$this->assertSame( 'unapproved', $this->comment_status( $story_id ) );
	}

	public function test_moderators_approve_and_refuse_the_held_comments_of_the_archive() {
		$story_id = $this->create_story( $this->create_user( 'writer', 'fictopolis_author' ) );
		$held     = static fn( $post_id ) => self::factory()->comment->create( array( 'comment_post_ID' => $post_id, 'comment_approved' => '0' ) );
		$first    = $held( $story_id );
		$second   = $held( $this->create_chapter( $story_id ) );
		$other    = $held( self::factory()->post->create() );
		wp_set_current_user( $this->create_user( 'moderator', 'fictopolis_moderator' ) );

		$this->assertSame( 2, Fictop_Held_Comments_Table::count() );
		$this->assertSame( 2, Fictop_Admin::get_pending_moderation_counts()['comments'] );
		$this->assertTrue( Fictop_Held_Comments_Table::decide( $first, 'approve' ) );
		$this->assertTrue( Fictop_Held_Comments_Table::decide( $second, 'refuse' ) );
		$this->assertFalse( Fictop_Held_Comments_Table::decide( $other, 'approve' ), 'The comments of the rest of the site are not of the moderators.' );
		$this->assertFalse( Fictop_Held_Comments_Table::decide( $first, 'refuse' ), 'It is no longer held.' );
		$this->assertSame( array( 'approved', 'trash', 'unapproved' ), array_map( 'wp_get_comment_status', array( $first, $second, $other ) ) );

		$held( $story_id );
		set_current_screen( 'fictopolis' );
		ob_start();
		$table = new Fictop_Held_Comments_Table();
		$table->prepare_items();
		$table->display();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'action=approve', $html );
		$this->assertStringContainsString( 'name="comments[]"', $html );
	}

	public function test_comment_form_of_visitors_has_recaptcha() {
		update_option( 'fictop_recaptcha_site_key', 'site' );
		update_option( 'fictop_recaptcha_secret_key', 'secret' );
		Fictop_Settings::update_setting( 'enable_comments', true );
		Fictop_Settings::update_setting( 'allow_anonymous_comments', true );
		$chapter_id = $this->create_chapter( $this->create_story( $this->create_user( 'writer', 'fictopolis_author' ) ) );
		wp_set_current_user( 0 );
		$GLOBALS['post'] = get_post( $chapter_id );
		ob_start();
		// The shortcodes and some themes give their own text field.
		comment_form( array( 'comment_field' => '<textarea name="comment"></textarea>' ), $chapter_id );
		$this->assertSame( 1, substr_count( ob_get_clean(), 'data-fictop-recaptcha' ) );
	}
}
