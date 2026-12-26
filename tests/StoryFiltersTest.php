<?php
/**
 * Filters of the story list.
 */
class StoryFiltersTest extends Fictop_Test_Case {

	/**
	 * Get the titles of the stories that a set of filters finds.
	 */
	private function find( $filters ) {
		$result = fictop_build_stories_query_args( fictop_get_stories_params( $filters ), 1, 20 );
		$titles = wp_list_pluck( get_posts( $result['args'] ), 'post_title' );
		sort( $titles );

		return $titles;
	}

	public function test_match_all_chooses_between_every_filter_and_any_filter() {
		$author_id = $this->create_user( 'author', 'fictopolis_author' );
		$stories   = array(
			'Both'    => array( 'romance', 'finished' ),
			'Genre'   => array( 'romance', 'ongoing' ),
			'Status'  => array( 'horror', 'finished' ),
			'Neither' => array( 'horror', 'ongoing' ),
		);
		foreach ( $stories as $title => $terms ) {
			$story_id = $this->create_story( $author_id, $title );
			$this->create_chapter( $story_id );
			wp_set_object_terms( $story_id, $terms[0], 'fictopolis_genre' );
			wp_set_object_terms( $story_id, $terms[1], 'fictopolis_status' );
			Fictop_Search_Index::update_index( $story_id );
		}
		$filters = array(
			'genre'  => 'romance',
			'status' => 'finished',
		);

		$this->assertSame( array( 'Both', 'Genre', 'Status' ), $this->find( $filters ) );
		$this->assertSame( array( 'Both' ), $this->find( $filters + array( 'match_all_filters' => '1' ) ) );
		$this->assertCount( 4, $this->find( array() ) );
	}

	public function test_warnings_and_age_work_together() {
		global $wpdb;

		$author_id = $this->create_user( 'author', 'fictopolis_author' );
		$warnings  = $wpdb->get_results( "SELECT id, slug FROM {$wpdb->prefix}fictop_warnings WHERE min_age = 16 ORDER BY id LIMIT 2" );
		$stories   = array(
			'Two'  => wp_list_pluck( $warnings, 'id' ),
			'One'  => array( $warnings[0]->id ),
			'None' => array(),
		);
		foreach ( $stories as $title => $warning_ids ) {
			$story_id = $this->create_story( $author_id, $title );
			$this->create_chapter( $story_id );
			Fictop_Warnings::save_story_warnings( $story_id, $warning_ids );
			Fictop_Search_Index::update_index( $story_id );
		}
		$filters = array( 'warnings_include' => $warnings[0]->slug . ' ' . $warnings[1]->slug );
		$all     = array( 'match_all_filters' => '1' );

		$this->assertSame( array( 'One', 'Two' ), $this->find( $filters ) );
		$this->assertSame( array( 'Two' ), $this->find( $filters + $all ) );
		$this->assertSame( array(), $this->find( $filters + $all + array( 'age' => 'PG' ) ) );
	}
}
