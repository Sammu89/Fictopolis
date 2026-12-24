<?php
/**
 * An address receives updates only after its owner opens the link.
 */
class EmailConfirmationTest extends Fictop_Test_Case {

	private $story_id;

	public function set_up() {
		parent::set_up();
		$this->story_id = $this->create_story( $this->create_user( 'author', 'fictopolis_author' ), 'Tea & "Sugar"' );
		$this->run_notifications();
	}

	private function subscribe( $email ) {
		return Fictop_Email_Subscriptions::subscribe_from_follow( $email, $this->story_id, 'story' );
	}

	private function is_confirmed( $email ) {
		global $wpdb;

		return '1' === $wpdb->get_var( $wpdb->prepare( "SELECT verified FROM {$wpdb->prefix}fictop_email_subscriptions WHERE email = %s", $email ) );
	}

	public function test_a_typed_address_must_confirm() {
		$first = $this->subscribe( 'guest@example.org' );
		$this->assertCount( 1, $this->mails );
		$this->create_chapter( $this->story_id );
		$this->assertFalse( $this->is_confirmed( 'guest@example.org' ) );
		$this->assertSame( array( 'guest@example.org' ), $this->run_notifications()['mails'], 'Only the request to confirm.' );

		$this->subscribe( 'guest@example.org' );
		$this->assertStringContainsString( 'Tea &amp; &quot;Sugar&quot;', $this->confirm_subscription( 'guest@example.org' ) );
		$this->assertTrue( $this->is_confirmed( 'guest@example.org' ) );
		$this->mails = array();
		$this->create_chapter( $this->story_id, 2 );
		$this->assertSame( array( 'guest@example.org' ), $this->run_notifications()['mails'] );

		// Asking again does not reveal that the address is subscribed.
		$this->assertSame( $first, $this->subscribe( 'guest@example.org' ) );
		$this->assertSame( array(), $this->mails );
	}

	public function test_own_address_needs_no_confirmation() {
		wp_set_current_user( $this->create_user( 'reader' ) );

		$this->subscribe( 'reader@example.org' );
		$this->subscribe( 'other@example.org' );

		$this->assertTrue( $this->is_confirmed( 'reader@example.org' ) );
		$this->assertFalse( $this->is_confirmed( 'other@example.org' ) );
		$this->assertCount( 1, $this->mails );
	}

	public function test_requests_to_one_address_have_a_limit() {
		for ( $i = 0; $i < Fictop_Email_Subscriptions::MAX_CONFIRMATIONS_PER_DAY + 3; $i++ ) {
			$this->subscribe( 'guest@example.org' );
		}

		$this->assertCount( Fictop_Email_Subscriptions::MAX_CONFIRMATIONS_PER_DAY, $this->mails );
	}

	public function test_forgotten_requests_are_deleted() {
		global $wpdb;
		$this->subscribe( 'old@example.org' );
		$this->subscribe( 'confirmed@example.org' );
		$this->confirm_subscription( 'confirmed@example.org' );
		$wpdb->query( "UPDATE {$wpdb->prefix}fictop_email_subscriptions SET created_at = '2020-01-01 00:00:00'" );
		$this->subscribe( 'new@example.org' );

		Fictop_Email_Subscriptions::delete_expired_pending();

		$this->assertSame( array( 'confirmed@example.org', 'new@example.org' ), $wpdb->get_col( "SELECT email FROM {$wpdb->prefix}fictop_email_subscriptions ORDER BY email" ) );
	}
}
