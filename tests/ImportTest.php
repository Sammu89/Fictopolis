<?php
/**
 * The CSV import reports bad rows, and a dry run changes nothing.
 */
class ImportTest extends Fanfic_Test_Case {

	private $author_id;
	private $files = array();

	public function set_up() {
		parent::set_up();
		$this->author_id = $this->create_user( 'author', 'fanfiction_author' );
	}

	public function tear_down() {
		array_map( 'unlink', $this->files );
		parent::tear_down();
	}

	private function csv( $lines ) {
		$file          = wp_tempnam( 'fanfic-import' );
		$this->files[] = $file;
		file_put_contents( $file, implode( "\n", $lines ) );

		return $file;
	}

	private function stories_csv() {
		wp_insert_term( 'Adventure', 'fanfiction_genre' );
		wp_insert_term( 'Ongoing', 'fanfiction_status' );

		return $this->csv(
			array(
				'ID,Title,Author ID,Introduction,Genres,Status',
				"900001,\"'=SUM(1) \\ back\",{$this->author_id},Intro,Adventure,Ongoing",
				'bad,row',
			)
		);
	}

	public function test_dry_run_changes_nothing() {
		$terms = $this->csv( array( 'Taxonomy,Term Name,Slug', 'fanfiction_genre,Dry,dry-run-genre' ) );

		$this->assertSame( 1, Fanfic_Import::import_stories( $this->stories_csv(), true )['success_count'] );
		$this->assertSame( 1, Fanfic_Import::import_taxonomies( $terms, true )['success_count'] );

		$this->assertSame( array(), get_posts( array( 'post_type' => 'fanfiction_story', 'post_status' => 'any', 'author' => $this->author_id ) ) );
		$this->assertNull( term_exists( 'dry-run-genre', 'fanfiction_genre' ) );
	}

	public function test_import_reports_bad_rows_and_links_chapters() {
		$result = Fanfic_Import::import_stories( $this->stories_csv(), false );
		$this->assertSame( 1, $result['success_count'] );
		$this->assertSame( 1, $result['error_count'] );

		$story = get_posts( array( 'post_type' => 'fanfiction_story', 'post_status' => 'any', 'author' => $this->author_id ) )[0];
		$this->assertSame( '=SUM(1) \\ back', $story->post_title );
		$this->assertSame( 'draft', $story->post_status );

		$chapters = $this->csv(
			array(
				'Story ID,Title,Content,Chapter Number',
				'900001,One,Text,1',
				'900001,Again,Text,1',
				'900001,,Text,',
			)
		);
		$result = Fanfic_Import::import_chapters( $chapters, false );
		$this->assertSame( 2, $result['success_count'] );
		$this->assertSame( 1, $result['error_count'], 'A chapter number is used once.' );

		$numbers = array();
		foreach ( get_posts( array( 'post_type' => 'fanfiction_chapter', 'post_parent' => $story->ID, 'numberposts' => -1 ) ) as $chapter ) {
			$numbers[] = (int) get_post_meta( $chapter->ID, '_fanfic_chapter_number', true );
		}
		sort( $numbers );
		$this->assertSame( array( 1, 2 ), $numbers );
	}
}
