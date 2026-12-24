<?php
/**
 * Readers and authors never need the WordPress admin.
 */
class AccountPagesTest extends Fictop_Test_Case {

	private $pages = array();

	public function set_up() {
		parent::set_up();
		foreach ( array( 'login', 'register', 'password-reset' ) as $key ) {
			$this->pages[ $key ] = self::factory()->post->create(
				array(
					'post_type'  => 'page',
					'post_title' => $key,
				)
			);
		}
		update_option( 'fictop_system_page_ids', $this->pages );
	}

	public function tear_down() {
		unset( $_COOKIE[ Fictop_Account_Pages::PASSWORD_COOKIE ] );
		$GLOBALS['pagenow'] = 'index.php';
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/**
	 * Open a file of the admin and return the redirect.
	 */
	private function open_admin( $user_id, $file ) {
		$redirect = '';
		$stop     = function ( $location ) use ( &$redirect ) {
			$redirect = $location;
			throw new Exception( 'redirect' );
		};
		wp_set_current_user( $user_id );
		set_current_screen( 'dashboard' );
		$GLOBALS['pagenow'] = $file;

		add_filter( 'wp_redirect', $stop );
		try {
			Fictop_Account_Pages::leave_admin();
		} catch ( Exception $e ) {
			unset( $e );
		}
		remove_filter( 'wp_redirect', $stop );

		return $redirect;
	}

	public function test_only_members_leave_the_admin() {
		foreach ( array( 'subscriber', 'fictopolis_reader', 'fictopolis_author', 'fictopolis_banned_user' ) as $role ) {
			$user_id = $this->create_user( $role, $role );
			$this->assertSame( Fictop_Account_Pages::get_start_url(), $this->open_admin( $user_id, 'profile.php' ), $role );
			$this->assertSame( '', $this->open_admin( $user_id, 'admin-ajax.php' ), $role );
			$this->assertSame( '', $this->open_admin( $user_id, 'admin-post.php' ), $role );
			$this->assertFalse( Fictop_Account_Pages::hide_admin_bar( true ), $role );
		}

		foreach ( array( 'fictopolis_moderator', 'fictopolis_admin', 'administrator', 'editor', 'contributor' ) as $role ) {
			$this->assertSame( '', $this->open_admin( $this->create_user( $role, $role ), 'index.php' ), $role );
			$this->assertTrue( Fictop_Account_Pages::hide_admin_bar( true ), $role );
		}

		$both = $this->create_user( 'both', 'fictopolis_author' );
		get_userdata( $both )->add_role( 'editor' );
		$this->assertSame( '', $this->open_admin( $both, 'index.php' ) );
	}

	public function test_login_links_open_the_page_of_the_site() {
		$login = get_permalink( $this->pages['login'] );
		$story = home_url( '/story/?a=1&b=2' );

		$this->assertSame( $login, wp_login_url() );
		wp_parse_str( wp_parse_url( wp_login_url( $story ), PHP_URL_QUERY ), $args );
		$this->assertSame( $story, $args['redirect_to'] );
		$this->assertSame( get_permalink( $this->pages['register'] ), wp_registration_url() );
		$this->assertSame( get_permalink( $this->pages['password-reset'] ), wp_lostpassword_url() );

		// Administrators can always enter.
		$this->assertStringContainsString( 'wp-login.php', wp_login_url( admin_url( 'plugins.php' ) ) );
		wp_update_post(
			array(
				'ID'          => $this->pages['login'],
				'post_status' => 'draft',
			)
		);
		$this->assertStringContainsString( 'wp-login.php', wp_login_url() );
	}

	public function test_login_and_logout_on_wp_login_do_not_end_in_the_admin() {
		$reader = get_userdata( $this->create_user( 'reader', 'fictopolis_reader' ) );
		$admin  = get_userdata( $this->create_user( 'boss', 'administrator' ) );

		$this->assertSame( Fictop_Account_Pages::get_start_url(), apply_filters( 'login_redirect', admin_url(), '', $reader ) );
		$this->assertSame( home_url( '/x/' ), apply_filters( 'login_redirect', home_url( '/x/' ), home_url( '/x/' ), $reader ) );
		$this->assertSame( admin_url(), apply_filters( 'login_redirect', admin_url(), '', $admin ) );
		$this->assertSame( home_url( '/' ), apply_filters( 'logout_redirect', 'wp-login.php?loggedout=true', '', $reader ) );
		$this->assertSame( 'wp-login.php?loggedout=true', apply_filters( 'logout_redirect', 'wp-login.php?loggedout=true', '', $admin ) );
	}

	public function test_password_email_opens_the_page_of_the_site() {
		// A name can end in a period.
		$this->create_user( 'maria.', 'fictopolis_reader' );
		$this->create_user( 'boss', 'administrator' );
		$this->mails = array();
		retrieve_password( 'maria.' );
		retrieve_password( 'boss' );

		$this->assertStringNotContainsString( 'wp-login.php', $this->mails[0]['message'] );
		$this->assertStringContainsString( 'wp-login.php', $this->mails[1]['message'] );

		preg_match( '~http\S+key=\S+~', $this->mails[0]['message'], $link );
		$this->assertStringStartsWith( get_permalink( $this->pages['password-reset'] ), $link[0] );
		wp_parse_str( wp_parse_url( $link[0], PHP_URL_QUERY ), $args );

		$this->assertNull( Fictop_Account_Pages::get_password_user() );
		$_COOKIE[ Fictop_Account_Pages::PASSWORD_COOKIE ] = wp_slash( $args['login'] . ':' . $args['key'] );
		$this->assertSame( 'maria.', Fictop_Account_Pages::get_password_user()->user_login );
		$this->assertStringContainsString( 'fictop_new_password_repeat', do_shortcode( '[fictop-password-reset-form]' ) );

		$_COOKIE[ Fictop_Account_Pages::PASSWORD_COOKIE ] = 'maria.:wrong';
		$this->assertWPError( Fictop_Account_Pages::get_password_user() );
		$this->assertStringNotContainsString( 'fictop_new_password_repeat', do_shortcode( '[fictop-password-reset-form]' ) );
	}

	public function test_new_password_is_long_enough_and_repeated() {
		$this->assertNotSame( '', Fictop_Account_Pages::get_password_error( 'short', 'short' ) );
		$this->assertNotSame( '', Fictop_Account_Pages::get_password_error( 'long enough', 'long enougj' ) );
		$this->assertSame( '', Fictop_Account_Pages::get_password_error( 'long enough', 'long enough' ) );
	}

	public function test_suspended_user_only_keeps_the_messages_with_moderators() {
		$user_id = $this->create_user( 'suspended', 'fictopolis_banned_user' );
		update_user_meta( $user_id, 'fictop_banned', '1' );

		$this->assertWPError( Fictop_Security::verify_capabilities( $user_id, 'read' ) );
		$this->assertTrue( Fictop_Security::verify_capabilities( $user_id, 'read', true ) );
		$this->assertNotContains( 'fictop_toggle_follow', Fictop_Security::SUSPENDED_USER_ACTIONS );
	}

	public function test_current_address_does_not_repeat_the_folder_of_the_site() {
		$folder = function () {
			return 'http://example.org/blog';
		};
		add_filter( 'pre_option_home', $folder );
		$_SERVER['REQUEST_URI'] = '/blog/story/?a=1';
		$url                    = fictop_get_current_url();
		remove_filter( 'pre_option_home', $folder );

		$this->assertSame( 'http://example.org/blog/story/?a=1', $url );
	}
}
