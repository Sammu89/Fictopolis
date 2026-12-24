<?php
/**
 * Statistics leave the site only with the permission of an administrator.
 */
class UsageStatisticsTest extends Fictop_Test_Case {

	/**
	 * Data sent during the test.
	 *
	 * @var array
	 */
	private $sent = array();

	/**
	 * Status that the server answers.
	 *
	 * @var int
	 */
	private $status = 200;

	public function set_up() {
		parent::set_up();

		add_filter(
			'fictop_usage_statistics_endpoint',
			function () {
				return 'https://statistics.example.org/';
			}
		);
		add_filter(
			'pre_http_request',
			function ( $response, $args, $url ) {
				if ( 'https://statistics.example.org/' !== $url ) {
					return $response;
				}
				$this->sent[] = json_decode( $args['body'], true );
				return array(
					'headers'  => array(),
					'body'     => '',
					'response' => array( 'code' => $this->status ),
				);
			},
			10,
			3
		);
	}

	public function test_nothing_is_sent_without_permission() {
		do_action( Fictop_Usage_Statistics::SEND_HOOK );

		$this->assertFalse( Fictop_Usage_Statistics::is_allowed() );
		$this->assertFalse( wp_next_scheduled( Fictop_Usage_Statistics::SEND_HOOK ) );
		$this->assertSame( array(), $this->sent );
	}

	public function test_report_has_only_the_totals_of_public_content() {
		$author_id  = $this->create_user( 'writer', 'fictopolis_author' );
		$story_id   = $this->create_story( $author_id, 'Secret title' );
		$chapter_id = $this->create_chapter( $story_id );
		$this->set_status( $story_id, 'publish' );
		$this->create_story( $author_id, 'Draft', 'draft' );
		self::factory()->comment->create( array( 'comment_post_ID' => $chapter_id ) );

		Fictop_Usage_Statistics::set_allowed( true );
		$this->assertNotFalse( wp_next_scheduled( Fictop_Usage_Statistics::SEND_HOOK ) );
		do_action( Fictop_Usage_Statistics::SEND_HOOK );

		$this->assertCount( 1, $this->sent );
		$report = $this->sent[0];
		$this->assertSame( array( 'action', 'plugin', 'key', 'site', 'versions', 'features', 'errors', 'totals' ), array_keys( $report ) );
		$this->assertSame( 'fictopolis', $report['plugin'] );
		$this->assertSame( home_url( '/' ), $report['site'] );
		$this->assertContains( 'likes', $report['features'] );
		$this->assertSame(
			array(
				'stories'  => 1,
				'chapters' => 1,
				'authors'  => 1,
				'views'    => 0,
				'likes'    => 0,
				'comments' => 1,
			),
			$report['totals']
		);
		$this->assertStringNotContainsString( 'writer', wp_json_encode( $report ) );
		$this->assertStringNotContainsString( 'Secret', wp_json_encode( $report ) );
	}

	public function test_only_fatal_errors_of_the_plugin_are_sent_and_without_the_message() {
		$error = array(
			'type'    => E_ERROR,
			'message' => 'Uncaught TypeError: writer@example.org in /home/site/file.php:1',
			'file'    => FICTOP_INCLUDES_DIR . 'functions.php',
			'line'    => 12,
		);
		Fictop_Usage_Statistics::record_error( $error );
		$this->assertFalse( get_option( Fictop_Usage_Statistics::ERRORS_OPTION ), 'Nothing is kept without permission.' );

		Fictop_Usage_Statistics::set_allowed( true );
		Fictop_Usage_Statistics::record_error( null );
		Fictop_Usage_Statistics::record_error( array( 'type' => E_WARNING ) + $error );
		Fictop_Usage_Statistics::record_error( array( 'file' => dirname( FICTOP_PLUGIN_DIR ) . '/other-plugin/file.php' ) + $error );
		Fictop_Usage_Statistics::record_error( $error );
		Fictop_Usage_Statistics::record_error( $error );

		$this->status = 500;
		do_action( Fictop_Usage_Statistics::SEND_HOOK );
		$this->status = 200;
		do_action( Fictop_Usage_Statistics::SEND_HOOK );
		do_action( Fictop_Usage_Statistics::SEND_HOOK );

		$expected = array(
			array(
				'version' => FICTOP_VERSION,
				'type'    => 'TypeError',
				'file'    => 'includes/functions.php',
				'line'    => 12,
				'count'   => 2,
			),
		);
		$this->assertSame( array( $expected, $expected, array() ), array_column( $this->sent, 'errors' ), 'Errors wait until a report arrives, and are sent once.' );
		$this->assertStringNotContainsString( 'writer@', wp_json_encode( $this->sent ) );
	}

	public function test_ending_the_permission_stops_the_reports_and_erases_them() {
		Fictop_Usage_Statistics::set_allowed( true );
		$key = get_option( Fictop_Usage_Statistics::OPTION_NAME )['key'];
		Fictop_Usage_Statistics::set_allowed( false );

		$this->assertFalse( wp_next_scheduled( Fictop_Usage_Statistics::SEND_HOOK ) );
		$this->assertNotFalse( wp_next_scheduled( Fictop_Usage_Statistics::ERASE_HOOK, array( home_url( '/' ), $key, 1 ) ) );

		$this->status = 500;
		do_action( Fictop_Usage_Statistics::ERASE_HOOK, home_url( '/' ), $key, 1 );
		$this->assertSame( 'erase', $this->sent[0]['action'] );
		$this->assertSame( 'fictopolis', $this->sent[0]['plugin'] );
		$this->assertSame( $key, $this->sent[0]['key'] );
		$this->assertNotFalse( wp_next_scheduled( Fictop_Usage_Statistics::ERASE_HOOK, array( home_url( '/' ), $key, 2 ) ), 'A failed request is tried again.' );

		do_action( Fictop_Usage_Statistics::ERASE_HOOK, home_url( '/' ), $key, Fictop_Usage_Statistics::ERASE_ATTEMPTS );
		$this->assertFalse( wp_next_scheduled( Fictop_Usage_Statistics::ERASE_HOOK, array( home_url( '/' ), $key, Fictop_Usage_Statistics::ERASE_ATTEMPTS + 1 ) ) );
	}

	public function test_the_box_starts_unticked() {
		ob_start();
		Fictop_Usage_Statistics::render_consent( Fictop_Usage_Statistics::is_allowed() );
		$html = ob_get_clean();

		$this->assertStringContainsString( Fictop_Usage_Statistics::FIELD, $html );
		$this->assertStringNotContainsString( 'checked', $html );
		$this->assertStringContainsString( Fictop_Usage_Statistics::POLICY_URL, $html );
	}

	public function test_exported_settings_do_not_carry_the_permission() {
		Fictop_Usage_Statistics::set_allowed( true );

		$this->assertStringNotContainsString( Fictop_Usage_Statistics::OPTION_NAME, wp_json_encode( Fictop_Settings_Transfer::export() ) );
	}
}
