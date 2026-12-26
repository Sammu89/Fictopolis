<?php
/**
 * Profile page: what others see, and what its owner sees.
 */

class ProfileTest extends Fictop_Test_Case {

	private $author_id;
	private $reader_id;
	private $story_id;

	public function set_up() {
		parent::set_up();
		$this->author_id = $this->create_user( 'maria', 'fictopolis_author' );
		$this->reader_id = $this->create_user( 'reader', 'fictopolis_reader' );
		$this->story_id  = $this->create_story( $this->author_id, 'Night Train' );
		$this->create_chapter( $this->story_id );
		Fictop_Search_Index::update_index( $this->story_id );
	}

	public function tear_down() {
		$_GET = array();
		parent::tear_down();
	}

	private function render( $user_id, $tab = '' ) {
		wp_set_current_user( $user_id );
		$this->go_to( home_url( '/?fictop_page=members&member_name=maria' . ( $tab ? '&tab=' . $tab : '' ) ) );
		$fictop_load_template = true;
		ob_start();
		include FICTOP_PLUGIN_DIR . 'templates/template-profile-view.php';
		return ob_get_clean();
	}

	public function test_the_owner_edits_and_the_others_follow() {
		$own = $this->render( $this->author_id );
		$this->assertStringContainsString( 'fictop-profile-own', $own );
		$this->assertStringContainsString( esc_url( fictop_get_edit_profile_url( $this->author_id ) ), $own );
		$this->assertStringNotContainsString( 'fictop-buttons-author', $own );

		foreach ( array( $this->reader_id, 0 ) as $user_id ) {
			$other = $this->render( $user_id );
			$this->assertStringNotContainsString( 'fictop-profile-own', $other );
			$this->assertStringContainsString( 'fictop-buttons-author', $other );
		}
	}

	public function test_reading_history_only_shows_to_its_person() {
		$chapters = Fictop_Shortcodes_Navigation::get_story_chapters( $this->story_id );
		foreach ( array( $this->author_id, $this->reader_id ) as $user_id ) {
			$GLOBALS['wpdb']->insert(
				$GLOBALS['wpdb']->prefix . 'fictop_interactions',
				array(
					'user_id'          => $user_id,
					'chapter_id'       => $chapters[0]->ID,
					'interaction_type' => 'read',
				)
			);
		}

		$this->assertStringContainsString( 'tab=history', $this->render( $this->author_id ) );
		$this->assertStringContainsString( 'Read ', $this->render( $this->author_id, 'history' ) );
		foreach ( array( $this->reader_id, 0 ) as $user_id ) {
			$this->assertStringNotContainsString( 'tab=history', $this->render( $user_id ) );
			$this->assertStringNotContainsString( 'Read 1', $this->render( $user_id, 'history' ) );
		}
	}

	public function test_moderators_do_not_moderate_themselves() {
		get_userdata( $this->author_id )->set_role( 'fictopolis_moderator' );
		$this->assertStringNotContainsString( 'fictop-message-mod-btn', $this->render( $this->author_id ) );

		get_userdata( $this->author_id )->set_role( 'fictopolis_author' );
		get_userdata( $this->reader_id )->set_role( 'fictopolis_moderator' );
		$this->assertStringContainsString( 'fictop-message-mod-btn', $this->render( $this->reader_id ) );
	}

	public function test_summary_is_one_line_with_the_numbers() {
		wp_update_user(
			array(
				'ID'              => $this->author_id,
				'user_registered' => '2025-11-21 10:00:00',
			)
		);
		$this->assertSame( '1 story · 1 chapter · 0 views · here since November 2025', wp_strip_all_tags( do_shortcode( '[fic-author-summary author_id="' . $this->author_id . '"]' ) ) );
		$this->assertStringStartsWith( 'here since', wp_strip_all_tags( do_shortcode( '[fic-author-summary author_id="' . $this->reader_id . '"]' ) ), 'A person without stories has no zeros.' );
	}

	public function test_tabs_show_series_and_only_public_collections() {
		$settings                       = get_option( 'fictop_settings', array() );
		$settings['enable_series']      = true;
		$settings['enable_collections'] = true;
		update_option( 'fictop_settings', $settings );
		wp_set_current_user( $this->author_id );

		$this->assertStringNotContainsString( 'tab=series', $this->render( $this->author_id ), 'An empty tab does not show.' );

		$series_id = Fictop_Series::create( $this->author_id, 'Rails' );
		Fictop_Series::add_story( $series_id, $this->story_id, $this->author_id );
		foreach ( array( 'Open list' => false, 'Secret list' => true ) as $title => $is_private ) {
			Fictop_Collections::add_story( Fictop_Collections::create( $this->author_id, $title, $is_private ), $this->story_id );
		}

		$stories = $this->render( $this->reader_id );
		$this->assertStringContainsString( 'Night Train', $stories );
		$this->assertStringContainsString( 'tab=series', $stories );

		$this->assertStringContainsString( 'Rails', $this->render( $this->reader_id, 'series' ) );

		$collections = $this->render( $this->author_id, 'collections' );
		$this->assertStringContainsString( 'Open list', $collections );
		$this->assertStringNotContainsString( 'Secret list', $collections );

		$this->assertStringContainsString( 'Night Train', $this->render( $this->reader_id, 'unknown' ) );
	}
}
