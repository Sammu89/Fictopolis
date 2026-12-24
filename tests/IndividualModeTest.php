<?php
/**
 * Individual use closes the community features, and nothing is lost when it is turned off.
 */
class IndividualModeTest extends Fictop_Test_Case {

	private function turn_on() {
		Fictop_Individual_Mode::set_active( true );
	}

	public function test_nobody_can_register_while_it_is_on() {
		update_option( 'users_can_register', 1 );
		$this->turn_on();
		$this->assertSame( 0, get_option( 'users_can_register' ) );
		$this->assertStringNotContainsString( '<form', do_shortcode( '[fictop-register-form]' ) );

		Fictop_Individual_Mode::set_active( false );
		$this->assertEquals( 1, get_option( 'users_can_register' ) );
		$this->assertStringContainsString( '<form', do_shortcode( '[fictop-register-form]' ) );
	}

	public function test_coauthors_and_reports_come_back_with_the_community() {
		Fictop_Settings::update_setting( 'enable_coauthors', true );
		Fictop_Settings::update_setting( 'enable_report', true );

		$this->turn_on();
		$this->assertFalse( Fictop_Coauthors::is_enabled() );
		$this->assertFalse( Fictop_Settings::get_setting( 'enable_report', true ) );

		Fictop_Individual_Mode::set_active( false );
		$this->assertTrue( Fictop_Coauthors::is_enabled() );
		$this->assertTrue( Fictop_Settings::get_setting( 'enable_report' ) );
	}

	public function test_comments_and_votes_start_off_and_can_be_turned_on() {
		$this->turn_on();
		$this->assertFalse( Fictop_Settings::get_setting( 'enable_comments' ) );
		$this->assertFalse( Fictop_Settings::get_setting( 'enable_likes' ) );
		$this->assertFalse( Fictop_Display::shows( 'chapter', 'rating' ) );

		$old = get_option( 'fictop_settings' );
		$new = Fictop_Settings::sanitize_settings( array_merge( $old, array( 'enable_comments' => 1, 'enable_likes' => 1 ) ) );
		update_option( 'fictop_settings', $new );
		Fictop_Individual_Mode::sync_ratings( $old, $new );
		$this->assertTrue( Fictop_Display::shows( 'chapter', 'rating' ) );

		// A second run of the wizard keeps what the owner turned on.
		$this->turn_on();
		$this->assertTrue( Fictop_Settings::get_setting( 'enable_comments' ) );
		$this->assertTrue( Fictop_Display::shows( 'chapter', 'rating' ) );
	}

	public function test_stars_come_back_with_the_community() {
		update_option( 'fictop_display_hidden', array( 'story' => array( 'views' ) ) );
		$this->turn_on();
		Fictop_Individual_Mode::set_active( false );

		$this->assertTrue( Fictop_Display::shows( 'chapter', 'rating' ) );
		$this->assertFalse( Fictop_Display::shows( 'story', 'views' ) );
	}

	public function test_visitors_only_see_comments_when_they_can_write_them() {
		$story_id = $this->create_story( $this->create_user( 'owner', 'administrator' ) );
		$this->turn_on();
		Fictop_Settings::update_setting( 'enable_comments', true );
		$this->assertFalse( comments_open( $story_id ) );

		Fictop_Settings::update_setting( 'allow_anonymous_comments', true );
		update_option( 'fictop_recaptcha_site_key', 'site' );
		update_option( 'fictop_recaptcha_secret_key', 'secret' );
		$this->assertTrue( comments_open( $story_id ) );
	}

	public function test_the_menu_loses_members_login_and_register() {
		update_option( 'users_can_register', 1 );
		$menu_id = Fictop_Menu::create();
		$args    = array(
			'menu' => $menu_id,
			'echo' => false,
		);
		$this->assertStringContainsString( 'Members', wp_nav_menu( $args ) );

		$this->turn_on();
		$html = wp_nav_menu( $args );
		$this->assertStringContainsString( 'Most popular', $html );
		foreach ( array( 'Members', 'Login', 'Register' ) as $title ) {
			$this->assertStringNotContainsString( $title, $html );
		}
	}
}
