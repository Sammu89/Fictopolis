<?php
/**
 * Registration uses WordPress and asks for reCAPTCHA when the keys are set.
 */
class RegistrationTest extends Fanfic_Test_Case {

	/**
	 * Requests sent to Google.
	 *
	 * @var array
	 */
	private $requests = array();

	public function set_up() {
		parent::set_up();
	}

	public function tear_down() {
		unset( $_POST['g-recaptcha-response'] );
		parent::tear_down();
	}

	private function set_recaptcha( $answer_is_valid ) {
		update_option( 'fanfic_recaptcha_site_key', 'site' );
		update_option( 'fanfic_recaptcha_secret_key', 'secret' );
		add_filter(
			'pre_http_request',
			function ( $response, $args, $url ) use ( $answer_is_valid ) {
				$this->requests[] = array( $url, $args['body'] );
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => wp_json_encode( array( 'success' => $answer_is_valid ) ),
				);
			},
			10,
			3
		);
	}

	public function test_account_is_created_and_the_password_link_is_emailed() {
		$user_id = Fanfic_Shortcodes_Forms::register_reader( 'maria', 'maria@example.org', "Maria D'Arc", 'My \\o/ bio' );

		$user = get_userdata( $user_id );
		$this->assertSame( array( 'fanfiction_reader' ), $user->roles );
		$this->assertSame( "Maria D'Arc", $user->display_name );
		$this->assertSame( 'My \\o/ bio', $user->description );

		$mails = array_values( wp_list_filter( $this->mails, array( 'to' => 'maria@example.org' ) ) );
		$this->assertCount( 1, $mails );
		$this->assertStringContainsString( 'action=rp', $mails[0]['message'] );
	}

	public function test_wrong_data_creates_no_account() {
		$this->create_user( 'taken' );

		$this->assertWPError( Fanfic_Shortcodes_Forms::register_reader( 'taken', 'new@example.org' ) );
		$this->assertWPError( Fanfic_Shortcodes_Forms::register_reader( 'new', 'taken@example.org' ) );
		$this->assertWPError( Fanfic_Shortcodes_Forms::register_reader( 'new', 'new@example.org', '', str_repeat( 'a', 3001 ) ) );
		$this->assertFalse( username_exists( 'new' ) );
	}

	public function test_recaptcha_is_required_when_the_keys_are_set() {
		$this->set_recaptcha( true );

		$error = Fanfic_Shortcodes_Forms::register_reader( 'maria', 'maria@example.org' );
		$this->assertSame( 'missing_recaptcha_token', $error->get_error_code() );
		$this->assertSame( array(), $this->requests );

		$_POST['g-recaptcha-response'] = 'token';
		$this->assertIsInt( Fanfic_Shortcodes_Forms::register_reader( 'maria', 'maria@example.org' ) );
		$this->assertSame( 'token', $this->requests[0][1]['response'] );
	}

	public function test_wrong_recaptcha_answer_creates_no_account() {
		$this->set_recaptcha( false );
		$_POST['g-recaptcha-response'] = 'token';

		// The registration screen of WordPress uses the same function.
		$error = register_new_user( 'maria', 'maria@example.org' );
		$this->assertSame( 'invalid_recaptcha', $error->get_error_code() );
		$this->assertFalse( username_exists( 'maria' ) );
	}

	public function test_form_shows_recaptcha_only_with_keys() {
		update_option( 'users_can_register', 1 );
		wp_set_current_user( 0 );
		$this->assertStringNotContainsString( 'g-recaptcha', do_shortcode( '[fanfic-register-form]' ) );

		$this->set_recaptcha( true );
		$this->assertStringContainsString( 'data-sitekey="site"', do_shortcode( '[fanfic-register-form]' ) );
	}

	public function test_reading_history_lists_the_last_chapters_read() {
		global $wpdb;

		$reader   = $this->create_user( 'reader' );
		$story_id = $this->create_story( $this->create_user( 'author', 'fanfiction_author' ), 'My story' );
		$first    = $this->create_chapter( $story_id, 1 );
		$second   = $this->create_chapter( $story_id, 2 );
		foreach ( array( $first => 'INTERVAL 2 DAY', $second => 'INTERVAL 1 HOUR' ) as $chapter_id => $age ) {
			$wpdb->query( "INSERT INTO {$wpdb->prefix}fanfic_interactions (user_id, chapter_id, interaction_type, updated_at) VALUES ({$reader}, {$chapter_id}, 'read', NOW() - {$age})" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}

		wp_set_current_user( $reader );
		$html = do_shortcode( '[user-reading-history]' );
		$this->assertStringContainsString( '2 days', $html );
		$this->assertStringContainsString( '1 hour', $html );
		$this->assertLessThan( strpos( $html, get_permalink( $first ) ), strpos( $html, get_permalink( $second ) ) );
	}
}
