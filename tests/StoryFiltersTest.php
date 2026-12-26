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
}
