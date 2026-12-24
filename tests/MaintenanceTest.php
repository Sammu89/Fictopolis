<?php
/**
 * Redirects of old addresses, daily tasks and what is deleted with a story.
 */

class MaintenanceTest extends Fictop_Test_Case {

	public function test_old_slugs_go_to_the_current_address() {
		Fictop_Slug_Tracker::add_redirect( 'browse', 'search' );
		Fictop_Slug_Tracker::add_redirect( 'search', 'explore' );

		$this->assertSame( home_url( user_trailingslashit( '/fanfiction/explore' ) ) . '?page=2', Fictop_Redirects::get_new_url( '/fanfiction/browse/?page=2' ) );
		$this->assertSame( home_url( user_trailingslashit( '/fanfiction/explore' ) ), Fictop_Redirects::get_new_url( '/fanfiction/search/' ) );
		$this->assertSame( '', Fictop_Redirects::get_new_url( '/fanfiction/explore/' ) );
		$this->assertSame( '', Fictop_Redirects::get_new_url( '/' ) );
	}

	public function test_a_slug_that_comes_back_does_not_redirect_in_a_loop() {
		Fictop_Slug_Tracker::add_redirect( 'browse', 'search' );
		Fictop_Slug_Tracker::add_redirect( 'search', 'browse' );

		$this->assertSame( '', Fictop_Redirects::get_new_url( '/browse/' ) );
		$this->assertSame( home_url( user_trailingslashit( '/browse' ) ), Fictop_Redirects::get_new_url( '/search/' ) );
	}

	public function test_redirects_work_in_a_subdirectory() {
		update_option( 'home', 'http://example.org/browse' );
		Fictop_Slug_Tracker::add_redirect( 'browse', 'search' );

		$this->assertSame( '', Fictop_Redirects::get_new_url( '/browse/other/' ) );
		$this->assertSame( 'http://example.org/browse' . user_trailingslashit( '/search' ), Fictop_Redirects::get_new_url( '/browse/browse/' ) );
	}

	public function test_daily_tasks_run_at_the_hour_of_the_site() {
		update_option( 'timezone_string', 'Asia/Tokyo' );

		$next = Fictop_Settings::get_next_daily_run( 3, 20 );

		$this->assertSame( '03:20', wp_date( 'H:i', $next ) );
		$this->assertGreaterThan( time(), $next );
		$this->assertLessThanOrEqual( time() + DAY_IN_SECONDS, $next );
	}

	public function test_a_deleted_chapter_leaves_no_interactions() {
		global $wpdb;
		$author  = $this->create_user( 'author', 'fictopolis_author' );
		$reader  = $this->create_user( 'reader' );
		$story   = $this->create_story( $author );
		$chapter = $this->create_chapter( $story );
		$table   = $wpdb->prefix . 'fictop_interactions';
		foreach ( array( 'like', 'view', 'follow_author' ) as $type ) {
			$wpdb->insert(
				$table,
				array(
					'user_id'          => $reader,
					'chapter_id'       => $chapter,
					'interaction_type' => $type,
				)
			);
		}

		wp_delete_post( $chapter, true );

		$this->assertSame( array( 'follow_author' ), $wpdb->get_col( $wpdb->prepare( "SELECT interaction_type FROM {$table} WHERE chapter_id = %d", $chapter ) ) );
	}

	public function test_delete_data_also_deletes_the_trash() {
		$author = $this->create_user( 'author', 'fictopolis_author' );
		$story  = $this->create_story( $author );
		wp_trash_post( $story );

		$delete = new ReflectionMethod( 'Fictop_Settings', 'delete_posts_by_type' );
		$delete->setAccessible( true );
		$delete->invoke( null, 'fictopolis_story' );

		$this->assertNull( get_post( $story ) );
	}
}
