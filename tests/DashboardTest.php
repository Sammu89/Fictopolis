<?php
/**
 * Dashboard: its tabs, the totals of the member and the actions on their stories.
 */

class DashboardTest extends Fictop_Test_Case {

	private $author_id;
	private $reader_id;
	private $story_id;
	private $chapter_ids;

	public function set_up() {
		parent::set_up();
		$this->author_id   = $this->create_user( 'author', 'fictopolis_author' );
		$this->reader_id   = $this->create_user( 'reader', 'fictopolis_reader' );
		$this->story_id    = $this->create_story( $this->author_id, 'Night Train' );
		$this->chapter_ids = array( $this->create_chapter( $this->story_id ), $this->create_chapter( $this->story_id, 2 ) );
		Fictop_Search_Index::update_index( $this->story_id );
	}

	public function tear_down() {
		$_GET  = array();
		$_POST = array();
		remove_all_filters( 'wp_redirect' );
		parent::tear_down();
	}

	private function add_interaction( $user_id, $post_id, $type, $created_at = '' ) {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'fictop_interactions',
			array_filter(
				array(
					'user_id'          => $user_id,
					'chapter_id'       => $post_id,
					'interaction_type' => $type,
					'created_at'       => $created_at,
				)
			)
		);
	}

	private function render( $user_id, $tab = '' ) {
		wp_set_current_user( $user_id );
		$_GET = array_filter( array( 'tab' => $tab ) );
		ob_start();
		include FICTOP_PLUGIN_DIR . 'templates/template-dashboard.php';
		return ob_get_clean();
	}

	/**
	 * Send the form that hides a story or makes it visible.
	 *
	 * @return bool Whether the request was accepted, which ends in a redirect.
	 */
	private function send_visibility( $user_id, $status, $nonce = '' ) {
		wp_set_current_user( $user_id );
		$_POST = array(
			'fictop_story_id'               => $this->story_id,
			'fictop_story_visibility'       => $status,
			'fictop_story_visibility_nonce' => $nonce ? $nonce : wp_create_nonce( 'fictop_story_visibility_' . $this->story_id ),
		);
		add_filter(
			'wp_redirect',
			function ( $url ) {
				throw new Exception( $url );
			}
		);
		try {
			Fictop_Story_Handler::handle_visibility();
		} catch ( Exception $e ) {
			$this->assertSame( fictop_get_dashboard_url( 'write' ), $e->getMessage() );
			return true;
		}
		return false;
	}

	public function test_each_tab_shows_only_its_part() {
		$parts = array(
			'read'          => 'My readings',
			'write'         => 'Night Train',
			'notifications' => 'Choose what I receive',
			'account'       => 'What I receive',
		);
		$this->add_interaction( $this->author_id, $this->chapter_ids[0], 'read' );
		foreach ( array_keys( $parts ) as $tab ) {
			$html = $this->render( $this->author_id, $tab );
			$this->assertStringContainsString( $parts[ $tab ], $html, $tab );
			$this->assertSame( 1, preg_match_all( '/data-fictop-tab="[a-z]+"[^>]*aria-current="page"/', $html ), $tab );
			$this->assertSame( 1, substr_count( $html, '<h1' ), $tab );
		}
		$this->assertStringNotContainsString( 'id="my-stories"', $this->render( $this->author_id, 'account' ) );
		$this->assertStringContainsString( 'data-fictop-tab="read" aria-current="page"', preg_replace( '/\s+/', ' ', $this->render( $this->author_id, 'unknown' ) ), 'An unknown tab shows the first one.' );
	}

	public function test_a_reader_continues_where_they_stopped() {
		$this->assertSame( array(), Fictop_Member_Stats::get_unfinished( $this->reader_id ) );

		wp_set_current_user( $this->reader_id );
		$this->add_interaction( $this->reader_id, $this->chapter_ids[0], 'read' );
		$this->assertSame(
			array(
				array(
					'story_id'   => $this->story_id,
					'chapter_id' => $this->chapter_ids[1],
					'read'       => 1,
					'total'      => 2,
				),
			),
			Fictop_Member_Stats::get_unfinished( $this->reader_id, 5 )
		);

		$this->add_interaction( $this->reader_id, $this->chapter_ids[1], 'read' );
		$this->assertSame( array(), Fictop_Member_Stats::get_unfinished( $this->reader_id ) );
	}

	public function test_new_chapters_came_out_after_the_follow_and_were_not_read() {
		global $wpdb;
		wp_set_current_user( $this->reader_id );
		$wpdb->update( $wpdb->posts, array( 'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - 10 * DAY_IN_SECONDS ) ), array( 'ID' => $this->chapter_ids[0] ) );
		$this->add_interaction( $this->reader_id, $this->story_id, 'follow', $wpdb->get_var( 'SELECT DATE_SUB( NOW(), INTERVAL 5 DAY )' ) );
		$this->assertSame( array( $this->chapter_ids[1] ), Fictop_Member_Stats::get_new_chapters( $this->reader_id ) );

		$this->add_interaction( $this->reader_id, $this->chapter_ids[1], 'read' );
		$this->assertSame( array(), Fictop_Member_Stats::get_new_chapters( $this->reader_id ) );
	}

	public function test_new_chapters_include_the_authors_that_the_reader_follows() {
		global $wpdb;
		wp_set_current_user( $this->reader_id );
		$this->add_interaction( $this->reader_id, $this->author_id, 'follow_author', $wpdb->get_var( 'SELECT DATE_SUB( NOW(), INTERVAL 5 DAY )' ) );
		$this->assertCount( 2, Fictop_Member_Stats::get_new_chapters( $this->reader_id ) );

		$this->set_status( $this->story_id, 'draft' );
		$this->assertSame( array(), Fictop_Member_Stats::get_new_chapters( $this->reader_id ), 'Hidden stories do not show.' );
	}

	public function test_reading_totals_count_words_and_finished_stories() {
		foreach ( $this->chapter_ids as $chapter_id ) {
			$this->add_interaction( $this->reader_id, $chapter_id, 'read' );
		}
		$this->assertSame(
			array(
				'chapters' => 2,
				'stories'  => 0,
				'words'    => 300,
			),
			Fictop_Member_Stats::get_reading_totals( $this->reader_id )
		);

		wp_insert_term( 'Done', 'fictopolis_status', array( 'slug' => 'finished' ) );
		wp_set_object_terms( $this->story_id, 'finished', 'fictopolis_status' );
		$this->assertSame( 1, Fictop_Member_Stats::get_reading_totals( $this->reader_id )['stories'] );
	}

	public function test_writing_totals_only_count_visible_stories() {
		$this->create_chapter( $this->create_story( $this->author_id, 'Draft', 'draft' ) );
		$totals = Fictop_Member_Stats::get_writing_totals( $this->author_id );
		$this->assertSame( 1, $totals['stories'] );
		$this->assertSame( 2, $totals['chapters'] );
		$this->assertSame( 0, Fictop_Member_Stats::get_writing_totals( $this->reader_id )['stories'] );
	}

	public function test_an_author_hides_a_story_and_makes_it_visible() {
		$this->assertTrue( $this->send_visibility( $this->author_id, 'draft' ) );
		$this->assertSame( 'draft', get_post_status( $this->story_id ) );
		$this->assertStringContainsString( 'Make visible', $this->render( $this->author_id, 'write' ) );

		$this->assertTrue( $this->send_visibility( $this->author_id, 'publish' ) );
		$this->assertSame( 'publish', get_post_status( $this->story_id ) );
	}

	public function test_a_story_without_visible_chapters_stays_hidden() {
		$this->set_status( $this->story_id, 'draft' );
		foreach ( $this->chapter_ids as $chapter_id ) {
			$this->set_status( $chapter_id, 'draft' );
		}
		$this->assertTrue( $this->send_visibility( $this->author_id, 'publish' ) );
		$this->assertSame( 'draft', get_post_status( $this->story_id ) );
	}

	public function test_only_who_can_edit_changes_the_visibility() {
		$this->assertFalse( $this->send_visibility( $this->reader_id, 'draft' ) );
		$this->assertFalse( $this->send_visibility( $this->author_id, 'draft', 'wrong' ) );
		$this->assertSame( 'publish', get_post_status( $this->story_id ) );

		update_post_meta( $this->story_id, '_fictop_story_blocked', 1 );
		$this->assertFalse( $this->send_visibility( $this->author_id, 'draft' ), 'A blocked story does not change.' );
		$this->assertStringNotContainsString( 'fictop_story_visibility', $this->render( $this->author_id, 'write' ) );
	}

	public function test_a_suspended_author_has_no_actions() {
		get_userdata( $this->author_id )->set_role( 'fictopolis_banned_user' );
		$this->assertFalse( $this->send_visibility( $this->author_id, 'draft' ) );
		$html = $this->render( $this->author_id, 'write' );
		$this->assertStringContainsString( 'Night Train', $html );
		$this->assertStringNotContainsString( 'fictop-row-actions', $html );
	}
}
