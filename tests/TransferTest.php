<?php
/**
 * Exported content and settings arrive complete on another site, and a changed file cannot do harm.
 */
class TransferTest extends Fictop_Test_Case {

	private $author_id;
	private $reader_id;
	private $files = array();

	public function set_up() {
		parent::set_up();
		require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-export-import-admin.php'; // As in a request of the admin area.
		$this->author_id = $this->create_user( 'author', 'fictopolis_author' );
		$this->reader_id = $this->create_user( 'reader', 'fictopolis_reader' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down() {
		array_map( 'wp_delete_file', $this->files );
		parent::tear_down();
	}

	private function get_path() {
		$path          = wp_tempnam( 'fictop-transfer' );
		$this->files[] = $path;

		return $path;
	}

	private function export( $kind, $argument = null, $with_readers = false ) {
		$path   = $this->get_path();
		$result = Fictop_Export::KIND_AUTHOR === $kind
			? Fictop_Export::export_author( $path, $argument )
			: Fictop_Export::export_content( $path, (array) $argument, $with_readers );
		$this->assertTrue( $result );

		return $path;
	}

	private function read( $path, $name ) {
		$zip = new ZipArchive();
		$zip->open( $path );
		$text = $zip->getFromName( $name );
		$zip->close();

		return json_decode( $text, true );
	}

	/**
	 * Change the data in a file.
	 */
	private function edit( $path, $name, $callback ) {
		$data = $callback( $this->read( $path, $name ) );
		$zip  = new ZipArchive();
		$zip->open( $path );
		$zip->addFromString( $name, wp_json_encode( $data ) );
		$zip->close();
	}

	/**
	 * Make a file look like it comes from another site.
	 */
	private function move_site( $path ) {
		$this->edit(
			$path,
			'manifest.json',
			function ( $manifest ) {
				return array( 'site' => 'https://old.example' ) + $manifest;
			}
		);

		return $path;
	}

	private function make_file( $kind, $story ) {
		$path = $this->get_path();
		$zip  = new ZipArchive();
		$zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
		$zip->addFromString( 'manifest.json', wp_json_encode( array( 'site' => 'https://old.example' ) + Fictop_Export::get_manifest( $kind ) ) );
		$zip->addFromString( 'stories/7.json', wp_json_encode( $story + array( 'id' => 7, 'title' => 'Forged' ) ) );
		$zip->close();

		return $path;
	}

	private function import_as_author( $path ) {
		wp_set_current_user( $this->author_id );
		$report = Fictop_Import::import_author( $path, $this->author_id );
		$this->assertIsArray( $report );

		return $report;
	}

	private function find( $title, $post_type = 'fictopolis_story' ) {
		$posts = get_posts(
			array(
				'post_type'        => $post_type,
				'post_status'      => array( 'publish', 'draft', 'private', 'future' ),
				'title'            => wp_slash( $title ),
				'posts_per_page'   => -1,
				'suppress_filters' => true,
			)
		);
		$this->assertCount( 1, $posts, $title );

		return $posts[0];
	}

	private function get_chapters( $story_id ) {
		return get_posts(
			array(
				'post_type'        => 'fictopolis_chapter',
				'post_parent'      => $story_id,
				'post_status'      => array( 'publish', 'draft', 'future' ),
				'posts_per_page'   => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
	}

	/**
	 * Create an image in the media library.
	 */
	private function create_image( $owner_id ) {
		$upload = wp_upload_bits( 'cover.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) );
		$this->files[] = $upload['file'];

		return fictop_create_image_attachment( $upload, 'cover.png', false, $owner_id );
	}

	/**
	 * A story with all kinds of data.
	 */
	private function create_full_story() {
		global $wpdb;

		$image    = $this->create_image( $this->author_id );
		$story_id = $this->create_story( $this->author_id, wp_slash( 'It\'s a "full" \\ story' ) );
		update_post_meta( $story_id, '_fictop_featured_image', $image['url'] );
		$fandom_id  = Fictop_Settings_Transfer::find_row( 'fandoms', array( 'slug' => 'transfer-fandom' ) );
		if ( ! $fandom_id ) {
			$wpdb->insert( $wpdb->prefix . 'fictop_fandoms', array( 'slug' => 'transfer-fandom', 'name' => 'Transfer Fandom', 'category' => 'books', 'is_active' => 1 ) );
			$fandom_id = $wpdb->insert_id;
		}
		$warning_id = Fictop_Warnings::create_warning( array( 'slug' => 'transfer-warning', 'name' => 'Transfer Warning', 'min_age' => 16 ) );
		Fictop_Fandoms::save_story_fandoms( $story_id, array( $fandom_id ), false );
		Fictop_Warnings::save_story_warnings( $story_id, array( $warning_id ) );
		fictop_save_all_tags( $story_id, array( 'slow burn' ), array( 'secret' ) );

		$first = $this->create_chapter( $story_id, 1 );
		wp_update_post(
			wp_slash(
				array(
					'ID'            => $first,
					'post_title'    => 'Back\\slash',
					'post_content'  => 'Text with \\ and <img src="' . $image['url'] . '"> ' . str_repeat( 'word ', 50 ),
					'post_date'     => '2020-01-02 03:04:05',
					'post_date_gmt' => '2020-01-02 03:04:05',
				)
			)
		);
		$this->create_chapter( $story_id, 2, 'draft' );
		$this->set_status( $story_id, 'publish' );

		$comment = wp_insert_comment( array( 'comment_post_ID' => $first, 'user_id' => $this->reader_id, 'comment_author' => 'Reader', 'comment_author_email' => 'reader@example.org', 'comment_author_IP' => '203.0.113.9', 'comment_content' => 'Great', 'comment_approved' => 1 ) );
		wp_insert_comment( array( 'comment_post_ID' => $first, 'user_id' => $this->author_id, 'comment_author' => 'author', 'comment_content' => 'Thanks', 'comment_approved' => 1, 'comment_parent' => $comment ) );
		$wpdb->insert( $wpdb->prefix . 'fictop_interactions', array( 'user_id' => $this->reader_id, 'chapter_id' => $first, 'interaction_type' => 'rating', 'value' => 4.5, 'created_at' => '2021-01-01 00:00:00', 'updated_at' => '2021-01-01 00:00:00' ) );
		$wpdb->insert( $wpdb->prefix . 'fictop_interactions', array( 'user_id' => $this->reader_id, 'chapter_id' => $story_id, 'interaction_type' => 'follow', 'created_at' => '2021-01-01 00:00:00', 'updated_at' => '2021-01-01 00:00:00' ) );

		$series_id = Fictop_Series::create( $this->author_id, 'Transfer series' );
		Fictop_Series::add_story( $series_id, $story_id, $this->author_id );

		Fictop_Search_Index::update_index( $story_id );
		$totals = array( 'likes_total' => 7, 'dislikes_total' => 1, 'rating_sum_total' => 9.5, 'rating_count_total' => 2, 'rating_avg_total' => 4.75 );
		$wpdb->update( $wpdb->prefix . 'fictop_story_search_index', $totals + array( 'view_count' => 123, 'follow_count' => 1, 'comment_count' => 2 ), array( 'story_id' => $story_id ) );
		$wpdb->replace( $wpdb->prefix . 'fictop_chapter_search_index', $totals + array( 'chapter_id' => $first, 'story_id' => $story_id, 'views_total' => 120 ) );
		$this->run_notifications();

		return $story_id;
	}

	private function delete_everything( $story_id ) {
		foreach ( $this->get_chapters( $story_id ) as $chapter ) {
			wp_delete_post( $chapter->ID, true );
		}
		wp_delete_post( $story_id, true );
		wp_delete_post( $this->find( 'Transfer series', Fictop_Series::POST_TYPE )->ID, true );
		wp_delete_user( $this->author_id );
		wp_delete_user( $this->reader_id );
	}

	private function get_index( $story_id ) {
		global $wpdb;

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}fictop_story_search_index WHERE story_id = %d", $story_id ) );
	}

	public function test_content_arrives_complete() {
		global $wpdb;

		$old_id = $this->create_full_story();
		$path   = $this->move_site( $this->export( Fictop_Export::KIND_CONTENT, null, true ) );
		$this->delete_everything( $old_id );

		$preview = Fictop_Import::import_content( $path, true );
		$this->assertSame( array( 1, 2, 2 ), array( $preview['stories'], $preview['chapters'], $preview['comments'] ) );
		$this->assertFalse( email_exists( 'author@example.org' ) );

		$report = Fictop_Import::import_content( $path );
		$this->assertSame( array(), $report['messages'] );
		$this->assertSame( array( 1, 2, 2, 2, 0 ), array( $report['stories'], $report['chapters'], $report['comments'], $report['users'], $report['failed_images'] ) );

		$author = get_user_by( 'email', 'author@example.org' );
		$reader = get_user_by( 'email', 'reader@example.org' );
		$this->assertSame( array( 'fictopolis_author' ), $author->roles );
		$this->assertSame( array( 'fictopolis_reader' ), $reader->roles );

		$story = $this->find( 'It\'s a "full" \\ story' );
		$this->assertSame( 'publish', $story->post_status );
		$this->assertSame( $author->ID, (int) $story->post_author );
		$this->assertSame( 'Introduction', $story->post_excerpt );
		$this->assertSame( '16', get_post_meta( $story->ID, '_fictop_age_rating', true ) );
		$this->assertSame( array( 'slow burn' ), get_post_meta( $story->ID, FICTOP_META_VISIBLE_TAGS, true ) );
		$this->assertSame( array( 'Adventure' ), wp_get_post_terms( $story->ID, 'fictopolis_genre', array( 'fields' => 'names' ) ) );
		$this->assertCount( 1, Fictop_Fandoms::get_story_fandom_ids( $story->ID ) );
		$cover = get_post_meta( $story->ID, '_fictop_featured_image', true );
		$this->assertSame( $cover, wp_get_attachment_url( get_post_thumbnail_id( $story->ID ) ) );

		$chapters = $this->get_chapters( $story->ID );
		$this->assertSame( array( 'publish', 'draft' ), wp_list_pluck( $chapters, 'post_status' ) );
		$this->assertSame( 'Back\\slash', $chapters[0]->post_title );
		$this->assertStringContainsString( 'Text with \\ and <img src="' . $cover . '">', $chapters[0]->post_content );
		$this->assertSame( '2020-01-02 03:04:05', $chapters[0]->post_date_gmt );

		$comments = get_comments( array( 'post_id' => $chapters[0]->ID, 'orderby' => 'comment_ID', 'order' => 'ASC' ) );
		$this->assertSame( array( 'Great', 'Thanks' ), wp_list_pluck( $comments, 'comment_content' ) );
		$this->assertSame( $comments[0]->comment_ID, $comments[1]->comment_parent );
		$this->assertSame( $reader->ID, (int) $comments[0]->user_id );
		$this->assertSame( '', $comments[0]->comment_author_IP );

		$index = $this->get_index( $story->ID );
		$this->assertSame( array( 123, 7, 1, 2, 1, 2 ), array_map( 'intval', array( $index->view_count, $index->likes_total, $index->dislikes_total, $index->rating_count_total, $index->follow_count, $index->comment_count ) ) );
		$this->assertSame( 4.75, (float) $index->rating_avg_total );
		$this->assertSame( '4.5', (string) (float) $wpdb->get_var( $wpdb->prepare( "SELECT value FROM {$wpdb->prefix}fictop_interactions WHERE chapter_id = %d AND user_id = %d AND interaction_type = 'rating'", $chapters[0]->ID, $reader->ID ) ) );

		$series = $this->find( 'Transfer series', Fictop_Series::POST_TYPE );
		$this->assertSame( array( $story->ID ), array_map( 'intval', wp_list_pluck( Fictop_Series::get_entries( $series->ID ), 'story_id' ) ) );

		// Nobody hears about it, and the same file adds nothing.
		$this->assertSame( array( 'mails' => array(), 'notices' => array() ), $this->run_notifications() );
		$again = Fictop_Import::import_content( $path );
		$this->assertSame( array( 0, 1, 0, 0 ), array( $again['stories'], $again['skipped'], $again['users'], $again['comments'] ) );
		$this->find( 'Transfer series', Fictop_Series::POST_TYPE );
	}

	public function test_file_without_readers_has_no_data_of_readers() {
		$story_id = $this->create_full_story();
		$path     = $this->export( Fictop_Export::KIND_CONTENT );

		$this->assertSame( array( 'author@example.org' ), wp_list_pluck( $this->read( $path, 'users.json' ), 'email' ) );
		$chapter = $this->read( $path, "stories/{$story_id}.json" )['chapters'][0];
		$this->assertSame( array(), $chapter['interactions'] );
		$this->assertSame( array( 0, 'Reader' ), array( $chapter['comments'][0]['user'], $chapter['comments'][0]['name'] ) );
		$this->assertSame( 2, $chapter['stats']['rating_count'] );

		$zip = new ZipArchive();
		$zip->open( $path );
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$text = $zip->getFromIndex( $i );
			$this->assertStringNotContainsString( 'reader@example.org', $text );
			$this->assertStringNotContainsString( '203.0.113.9', $text );
			$this->assertStringNotContainsString( get_userdata( $this->author_id )->user_pass, $text );
		}
		$zip->close();
	}

	public function test_content_of_this_site_is_not_repeated() {
		$story_id = $this->create_full_story();
		$path     = $this->export( Fictop_Export::KIND_CONTENT );
		$this->assertSame( 1, Fictop_Import::import_content( $path )['skipped'] );

		// After a new installation, another story can have the same ID.
		wp_update_post( array( 'ID' => $story_id, 'post_title' => 'Another', 'post_date' => '2019-01-01 00:00:00', 'post_date_gmt' => '2019-01-01 00:00:00' ) );
		$this->assertSame( 1, Fictop_Import::import_content( $path )['stories'] );
	}

	public function test_only_chosen_stories_are_exported() {
		$first = $this->create_story( $this->author_id, 'First' );
		$this->create_story( $this->author_id, 'Second' );

		$path = $this->export( Fictop_Export::KIND_CONTENT, $first );
		$this->assertSame( 1, $this->read( $path, 'manifest.json' )['stories'] );
		$this->assertSame( 'First', $this->read( $path, "stories/{$first}.json" )['title'] );
	}

	public function test_import_continues_after_it_stops() {
		$first = $this->create_story( $this->author_id, 'First' );
		$this->create_chapter( $first );
		$this->create_story( $this->author_id, 'Second' );
		$path = $this->move_site( $this->export( Fictop_Export::KIND_CONTENT ) );

		// Without a log, a story is never left halfway.
		$report = Fictop_Import::import_content( $path, false, '', 0 );
		$this->assertSame( array( 1, 1, 1 ), array( $report['stories'], $report['chapters'], $report['remaining'] ) );
		$report = Fictop_Import::import_content( $path );
		$this->assertSame( array( 1, 1, 0 ), array( $report['stories'], $report['skipped'], $report['remaining'] ) );
		$copy = current( get_posts( array( 'post_type' => 'fictopolis_story', 'post_status' => 'any', 'title' => 'First', 'exclude' => array( $first ), 'suppress_filters' => true ) ) );

		// The server stopped in the middle of this one.
		update_post_meta( $copy->ID, Fictop_Import::UNFINISHED_META, 1 );
		$report = Fictop_Import::import_content( $path );
		$this->assertSame( array( 1, 1 ), array( $report['stories'], $report['skipped'] ) );
		$this->assertNull( get_post( $copy->ID ) );
		$this->assertSame( array(), $this->get_chapters( $copy->ID ) );
	}

	public function test_import_gives_no_rights_and_changes_no_account() {
		$path = $this->make_file( Fictop_Export::KIND_CONTENT, array( 'author' => 1 ) );
		$zip  = new ZipArchive();
		$zip->open( $path );
		$zip->addFromString(
			'users.json',
			wp_json_encode(
				array(
					array( 'id' => 1, 'login' => 'author', 'email' => 'author@example.org', 'name' => 'Changed', 'is_author' => true ),
					array( 'id' => 2, 'login' => 'author', 'email' => 'new@example.org', 'name' => 'New', 'role' => 'administrator', 'roles' => array( 'administrator' ), 'is_author' => true ),
					array( 'id' => 3, 'login' => 'bad', 'email' => 'bad@example.org', 'name' => 'Bad', 'is_author' => true, 'suspended' => true ),
				)
			)
		);
		$zip->close();

		$this->assertSame( 2, Fictop_Import::import_content( $path )['users'] );
		$this->assertSame( 'author', get_userdata( $this->author_id )->display_name );
		$this->assertSame( $this->author_id, (int) $this->find( 'Forged' )->post_author );
		$new = get_user_by( 'email', 'new@example.org' );
		$this->assertSame( array( 'author-2', array( 'fictopolis_author' ) ), array( $new->user_login, $new->roles ) );
		$this->assertTrue( fictop_is_user_suspended( get_user_by( 'email', 'bad@example.org' )->ID ) );
		$this->assertSame( array(), $this->mails );
	}

	public function test_author_takes_stories_to_another_site() {
		$old_id = $this->create_full_story();
		$path   = $this->move_site( $this->export( Fictop_Export::KIND_AUTHOR, $this->author_id ) );

		$story = $this->read( $path, "stories/{$old_id}.json" );
		$this->assertArrayNotHasKey( 'comments', $story );
		$this->assertArrayNotHasKey( 'stats', $story['chapters'][0] );
		$this->assertNull( $this->read( $path, 'users.json' ) );
		$this->delete_everything( $old_id );

		$this->author_id = $this->create_user( 'newname', 'fictopolis_author' );
		$report          = $this->import_as_author( $path );
		$this->assertSame( array( 1, 2, array() ), array( $report['stories'], $report['chapters'], $report['messages'] ) );

		$story = $this->find( 'It\'s a "full" \\ story' );
		$this->assertSame( array( 'draft', $this->author_id ), array( $story->post_status, (int) $story->post_author ) );
		$this->assertSame( '16', get_post_meta( $story->ID, '_fictop_age_rating', true ) );
		$this->assertSame( array( 'publish', 'draft' ), wp_list_pluck( $this->get_chapters( $story->ID ), 'post_status' ) );
		$this->assertCount( 1, Fictop_Series::get_entries( $this->find( 'Transfer series', Fictop_Series::POST_TYPE )->ID ) );
		$this->assertTrue( Fictop_Validation::can_publish_story( $story->ID )['can_publish'] );
		$this->assertSame( 1, $this->import_as_author( $path )['skipped'] );
	}

	public function test_author_learns_what_the_site_does_not_have() {
		$report = $this->import_as_author(
			$this->make_file(
				Fictop_Export::KIND_AUTHOR,
				array(
					'classification' => array(
						'genres'   => array( array( 'slug' => 'unknown-genre', 'name' => 'Unknown Genre' ) ),
						'warnings' => array( array( 'slug' => 'unknown-warning', 'name' => 'Unknown Warning' ) ),
						'age'      => '18',
					),
				)
			)
		);

		$this->assertCount( 2, $report['messages'] );
		$this->assertStringContainsString( '18+', $report['messages'][0] );
		$this->assertStringContainsString( 'Unknown Genre, Unknown Warning', $report['messages'][1] );
		$this->assertNull( term_exists( 'unknown-genre', 'fictopolis_genre' ) );
	}

	public function test_changed_author_file_cannot_do_harm() {
		global $wpdb;

		$users  = count_users()['total_users'];
		$future = gmdate( 'Y-m-d H:i:s', time() + YEAR_IN_SECONDS );
		$this->import_as_author(
			$this->make_file(
				Fictop_Export::KIND_AUTHOR,
				array(
					'status'       => 'publish',
					'author'       => 1,
					'date'         => $future,
					'featured'     => true,
					'stats'        => array( 'views' => 9999, 'likes' => 9999 ),
					'comments'     => array( array( 'id' => 1, 'name' => 'Fake', 'content' => 'Fake', 'approved' => true ) ),
					'interactions' => array( array( 'user' => 1, 'type' => 'like' ) ),
					'introduction' => 'Start <script>alert(1)</script><b>end</b>',
					'cover'        => 'javascript:alert(1)',
					// Neither a replacement that adds code, nor a file outside the ZIP file.
					'images'       => array( 'end' => 'images/a.png', 'https://a.example/x.png' => '../../wp-config.php', 'https://a.example/y.png' => 'images/evil.php' ),
					'chapters'     => array(
						array( 'id' => 8, 'number' => 1, 'type' => 'chapter', 'title' => 'One', 'content' => 'One <img src="x" onerror="alert(1)">', 'status' => 'future', 'date' => $future ),
						array( 'id' => 9, 'number' => 1, 'type' => 'bogus', 'title' => 'Two', 'content' => 'Two', 'status' => 'publish', 'date' => $future ),
						'broken',
						array( 'title' => array( 'broken' ), 'content' => 5 ),
					),
				)
			)
		);

		$story = $this->find( 'Forged' );
		$this->assertSame( array( 'draft', $this->author_id ), array( $story->post_status, (int) $story->post_author ) );
		$this->assertLessThanOrEqual( gmdate( 'Y-m-d H:i:s' ), $story->post_date_gmt );
		$this->assertStringNotContainsString( '<script', $story->post_excerpt );
		$this->assertStringContainsString( '<b>end</b>', $story->post_excerpt );
		$this->assertSame( '', get_post_meta( $story->ID, '_fictop_featured_image', true ) );
		$this->assertSame( '', get_post_meta( $story->ID, Fictop_Featured_Stories::META_IS_FEATURED, true ) );
		$this->assertSame( array( 0, 0 ), array( (int) $this->get_index( $story->ID )->view_count, (int) $this->get_index( $story->ID )->likes_total ) );

		$chapters = $this->get_chapters( $story->ID );
		$this->assertSame( array( 'draft', 'publish' ), wp_list_pluck( $chapters, 'post_status' ) );
		$this->assertStringNotContainsString( 'onerror', $chapters[0]->post_content );
		$this->assertSame( array( '1', '2' ), array( get_post_meta( $chapters[0]->ID, '_fictop_chapter_number', true ), get_post_meta( $chapters[1]->ID, '_fictop_chapter_number', true ) ) );

		$this->assertSame( 0, (int) get_comments( array( 'count' => true ) ) );
		$this->assertSame( 0, (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_interactions" ) );
		$this->assertSame( $users, count_users()['total_users'] );
	}

	public function test_wrong_files_are_refused() {
		$content = $this->make_file( Fictop_Export::KIND_CONTENT, array() );
		$author  = $this->make_file( Fictop_Export::KIND_AUTHOR, array() );
		$newer   = $this->make_file( Fictop_Export::KIND_AUTHOR, array() );
		$this->edit(
			$newer,
			'manifest.json',
			function ( $manifest ) {
				return array( 'version' => Fictop_Export::FORMAT_VERSION + 1 ) + $manifest;
			}
		);
		$text = $this->get_path();
		file_put_contents( $text, 'Not a ZIP file' );

		$this->assertSame( 'wrong_kind', Fictop_Import::import_author( $content, $this->author_id )->get_error_code() );
		$this->assertSame( 'wrong_kind', Fictop_Import::import_content( $author )->get_error_code() );
		$this->assertSame( 'newer_version', Fictop_Import::import_author( $newer, $this->author_id )->get_error_code() );
		$this->assertSame( 'invalid_file', Fictop_Import::import_content( $text )->get_error_code() );
		$this->assertSame( 'invalid_file', Fictop_Import::read_settings( $text )->get_error_code() );
	}

	/**
	 * Split a file as the downloads do.
	 */
	private function split( $path, $slice ) {
		$bytes  = filesize( $path );
		$export = array(
			'set'   => 'abc',
			'bytes' => $bytes,
			'slice' => $slice,
			'parts' => (int) ceil( $bytes / $slice ),
		);
		$parts  = array();
		foreach ( str_split( file_get_contents( $path ), $slice ) as $index => $data ) {
			$header  = Fictop_Transfer_Files::get_part_header( $export, $index + 1 );
			$parts[] = array(
				'header' => $header,
				'size'   => strlen( $header . $data ),
				'data'   => $data,
			);
		}

		return $parts;
	}

	/**
	 * Send files as the script does, and return the token.
	 */
	private function send( $kind, $files ) {
		$plan = Fictop_Transfer_Files::start( $kind, $files );
		$this->assertIsArray( $plan );
		$data = '';
		foreach ( $plan['files'] as $file ) {
			$data .= $files[ $file['index'] ]['data'];
		}
		$sent = 0;
		while ( $sent < $plan['bytes'] ) {
			$answer = Fictop_Transfer_Files::add_chunk( $plan['token'], $sent, substr( $data, $sent, 700 ) );
			$this->assertGreaterThan( $sent, $answer['received'] );
			// The answer was lost, so the same piece arrives again.
			$this->assertSame( $answer, Fictop_Transfer_Files::add_chunk( $plan['token'], $sent, substr( $data, $sent, 700 ) ) );
			$sent = $answer['received'];
		}

		return $plan['token'];
	}

	public function test_parts_in_any_order_are_imported_in_several_requests() {
		$this->create_chapter( $this->create_story( $this->author_id, 'First' ) );
		$this->create_story( $this->author_id, 'Second' );
		$parts = $this->split( $this->move_site( $this->export( Fictop_Export::KIND_CONTENT ) ), 1000 );
		$this->assertGreaterThan( 2, count( $parts ) );

		$token = $this->send( Fictop_Export::KIND_CONTENT, array_merge( array_reverse( $parts ), array( $parts[0] ) ) );
		$count = function () {
			return count( get_posts( array( 'post_type' => 'fictopolis_story', 'post_status' => 'any', 'posts_per_page' => -1, 'suppress_filters' => true ) ) );
		};

		add_filter( 'fictop_transfer_seconds', '__return_zero' );
		$start = $count();
		for ( $requests = 1; ! Fictop_Transfer_Files::import( $token )['finished']; $requests++ ) {
			$this->assertLessThan( 50, $requests );
		}
		$this->assertGreaterThan( 3, $requests );
		$this->assertSame( $start + 2, $count() );

		$done = array( 'finished' => true, 'done' => 2, 'total' => 2 );
		// The last answer was lost, so the browser asks again.
		$this->assertSame( $done, Fictop_Transfer_Files::import( $token ) );
		$this->assertSame( $start + 2, $count() );
	}

	private function count_images() {
		global $wpdb;

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment'" );
	}

	/**
	 * Export and import again and again with no time, so that every place where the work can stop is used.
	 */
	public function test_export_and_import_can_stop_anywhere() {
		$old_id = $this->create_full_story();
		$other  = $this->create_story( $this->author_id, 'Other' );
		$this->create_chapter( $other );
		$whole  = $this->export( Fictop_Export::KIND_CONTENT, null, true );

		$path = $this->get_path();
		$this->assertTrue( Fictop_Export::start_content( $path, array(), true ) );
		for ( $steps = 1; ! Fictop_Export::advance( $path, 0 )['finished']; $steps++ ) {
			$this->assertLessThan( 50, $steps );
			// The server stopped while it was writing.
			file_put_contents( $path, 'half of an entry', FILE_APPEND );
			file_put_contents( $path . '.list', 'half of an entry', FILE_APPEND );
		}
		$this->assertGreaterThan( 4, $steps );
		$this->assertFileDoesNotExist( $path . '.state' );

		$zips = array( new ZipArchive(), new ZipArchive() );
		$this->assertTrue( $zips[0]->open( $whole ) );
		$this->assertTrue( $zips[1]->open( $path, ZipArchive::CHECKCONS ) );
		$this->assertSame( $zips[0]->numFiles, $zips[1]->numFiles );
		for ( $i = 0; $i < $zips[0]->numFiles; $i++ ) {
			$name = $zips[0]->getNameIndex( $i );
			if ( 'manifest.json' !== $name ) {
				$this->assertSame( $zips[0]->getFromName( $name ), $zips[1]->getFromName( $name ), $name );
			}
		}

		$this->move_site( $path );
		wp_delete_post( $other, true );
		$this->delete_everything( $old_id );
		$images = $this->count_images();
		$log    = $this->get_path();
		for ( $steps = 1; true; $steps++ ) {
			$report = Fictop_Import::import_content( $path, false, $log, 0 );
			if ( ! $report['remaining'] ) {
				break;
			}
			$this->assertLessThan( 60, $steps );
			// The server stopped before it wrote the last line completely.
			file_put_contents( $log, '["current","chap', FILE_APPEND );
		}
		$this->assertGreaterThan( 10, $steps );
		$this->assertSame( array( 2, 3, 2, 2, 0, 0, array() ), array( $report['stories'], $report['chapters'], $report['comments'], $report['users'], $report['skipped'], $report['failed_images'], $report['messages'] ) );
		$this->assertSame( $images + 1, $this->count_images() );

		$story    = $this->find( 'It\'s a "full" \\ story' );
		$chapters = $this->get_chapters( $story->ID );
		$this->assertSame( 'publish', $story->post_status );
		$this->assertSame( array( 'publish', 'draft' ), wp_list_pluck( $chapters, 'post_status' ) );
		$comments = get_comments( array( 'post_id' => $chapters[0]->ID, 'orderby' => 'comment_ID', 'order' => 'ASC' ) );
		$this->assertSame( array( 'Great', 'Thanks' ), wp_list_pluck( $comments, 'comment_content' ) );
		$this->assertSame( $comments[0]->comment_ID, $comments[1]->comment_parent );
		$index = $this->get_index( $story->ID );
		$this->assertSame( array( 123, 7, 1, 2 ), array_map( 'intval', array( $index->view_count, $index->likes_total, $index->follow_count, $index->comment_count ) ) );
		$this->assertCount( 1, Fictop_Series::get_entries( $this->find( 'Transfer series', Fictop_Series::POST_TYPE )->ID ) );
	}

	public function test_what_the_server_stopped_is_not_repeated() {
		$old_id = $this->create_full_story();
		$path   = $this->move_site( $this->export( Fictop_Export::KIND_CONTENT, null, true ) );
		$this->delete_everything( $old_id );

		// The server stops after each new chapter and comment, before the log knows about it.
		$log  = $this->get_path();
		$stop = function () {
			throw new RuntimeException( 'stopped' );
		};
		foreach ( array( 'save_post_fictopolis_chapter', 'wp_insert_comment' ) as $hook ) {
			add_action( $hook, $stop, 999 );
			try {
				Fictop_Import::import_content( $path, false, $log );
				$this->fail( 'It did not stop.' );
			} catch ( RuntimeException $error ) {
				$this->assertSame( 'stopped', $error->getMessage() );
			}
			remove_action( $hook, $stop, 999 );
		}

		$report = Fictop_Import::import_content( $path, false, $log );
		$this->assertSame( array( 1, 2, 2 ), array( $report['stories'], $report['chapters'], $report['comments'] ) );
		$chapters = $this->get_chapters( $this->find( 'It\'s a "full" \\ story' )->ID );
		$this->assertCount( 2, $chapters );
		$this->assertCount( 2, get_comments( array( 'post_id' => $chapters[0]->ID ) ) );
	}

	public function test_image_that_stops_the_server_is_left_out() {
		$old_id = $this->create_full_story();
		$path   = $this->move_site( $this->export( Fictop_Export::KIND_CONTENT ) );
		$this->delete_everything( $old_id );

		$log  = $this->get_path();
		$stop = function () {
			throw new RuntimeException( 'stopped' );
		};
		add_action( 'add_attachment', $stop );
		for ( $i = 0; $i < Fictop_Import::IMAGE_ATTEMPTS; $i++ ) {
			try {
				Fictop_Import::import_content( $path, false, $log );
				$this->fail( 'It did not stop.' );
			} catch ( RuntimeException $error ) {
				$this->assertSame( 'stopped', $error->getMessage() );
			}
		}
		$report = Fictop_Import::import_content( $path, false, $log );
		$this->assertSame( array( 1, 1 ), array( $report['stories'], $report['failed_images'] ) );
	}

	public function test_export_in_several_requests() {
		$story_id = $this->create_story( $this->author_id, 'First' );
		$this->create_chapter( $story_id );
		wp_set_current_user( $this->author_id );
		$this->assertSame( 'permission', Fictop_Transfer_Files::start_export( Fictop_Export::KIND_CONTENT )->get_error_code() );
		$this->assertSame( 'expired', Fictop_Transfer_Files::continue_export( Fictop_Export::KIND_AUTHOR, 'x' )->get_error_code() );

		add_filter( 'fictop_transfer_seconds', '__return_zero' );
		$token = Fictop_Transfer_Files::start_export( Fictop_Export::KIND_AUTHOR )['token'];
		for ( $steps = 1; ! Fictop_Transfer_Files::continue_export( Fictop_Export::KIND_AUTHOR, $token )['finished']; $steps++ ) {
			$this->assertLessThan( 10, $steps );
		}
		$this->assertSame( 2, $steps );
		// The last answer was lost, so the browser asks again.
		$this->assertSame( array( 'finished' => true, 'done' => 1, 'total' => 1 ), Fictop_Transfer_Files::continue_export( Fictop_Export::KIND_AUTHOR, $token ) );

		ob_start();
		Fictop_Transfer_Files::render_parts( Fictop_Export::KIND_AUTHOR, 'button' );
		$html = ob_get_clean();
		$this->assertSame( 1, substr_count( $html, '<li>' ) );
		$this->assertStringContainsString( '.zip</a>', $html );
	}

	public function test_requests_get_shorter_when_the_server_stops_them() {
		$this->create_story( $this->author_id, 'First' );
		$token   = $this->send( Fictop_Export::KIND_CONTENT, $this->split( $this->move_site( $this->export( Fictop_Export::KIND_CONTENT ) ), 1000 ) );
		$seconds = function () {
			return get_transient( Fictop_Transfer_Files::UPLOAD_TRANSIENT . get_current_user_id() )['seconds'];
		};
		$stop    = function () {
			throw new RuntimeException( 'stopped' );
		};
		add_action( 'save_post_fictopolis_story', $stop );
		foreach ( array( 10, 5, 2.5 ) as $expected ) {
			try {
				Fictop_Transfer_Files::import( $token );
				$this->fail( 'It did not stop.' );
			} catch ( RuntimeException $error ) {
				$this->assertEquals( $expected, $seconds() );
			}
		}
		remove_action( 'save_post_fictopolis_story', $stop );
		$this->assertTrue( Fictop_Transfer_Files::import( $token )['finished'] );
	}

	public function test_import_that_does_not_fit_is_refused_before_it_is_sent() {
		add_filter( 'fictop_free_disk_space', function () {
			return 15;
		} );
		$start = function ( $bytes ) {
			$result = Fictop_Transfer_Files::start( Fictop_Export::KIND_CONTENT, array( array( 'size' => $bytes ) ) );
			return is_wp_error( $result ) ? $result->get_error_code() : 'ok';
		};
		$this->assertSame( array( 'ok', 'no_space' ), array( $start( 5 ), $start( 20 ) ) );
	}

	public function test_images_can_be_larger_than_an_upload() {
		$this->create_full_story();
		$path = $this->move_site( $this->export( Fictop_Export::KIND_CONTENT ) );
		add_filter( 'upload_size_limit', function () {
			return 10;
		} );
		$this->assertSame( 0, Fictop_Import::import_content( $path )['failed_images'] );
	}

	public function test_missing_mixed_and_incomplete_parts_are_refused() {
		$this->create_story( $this->author_id, 'First' );
		$parts = $this->split( $this->export( Fictop_Export::KIND_CONTENT ), 500 );
		$start = function ( $files ) {
			return Fictop_Transfer_Files::start( Fictop_Export::KIND_CONTENT, $files )->get_error_code();
		};

		$result = Fictop_Transfer_Files::start( Fictop_Export::KIND_CONTENT, array_slice( $parts, 2 ) );
		$this->assertSame( 'missing_parts', $result->get_error_code() );
		$this->assertStringContainsString( '1, 2.', $result->get_error_message() );
		$this->assertSame( 'mixed_files', $start( array_merge( $parts, array( array( 'size' => 10 ) ) ) ) );
		$this->assertSame( 'mixed_files', $start( array( array( 'size' => 10 ), array( 'size' => 10 ) ) ) );
		$this->assertSame( 'no_file', $start( array() ) );

		$other = $parts;
		$other[1]['header'] = str_replace( '"abc"', '"xyz"', $other[1]['header'] );
		$this->assertSame( 'mixed_files', $start( $other ) );
		$parts[1]['size']--;
		$this->assertSame( 'damaged_part', $start( $parts ) );
	}

	public function test_uploads_are_only_for_who_can_import() {
		$file = array( array( 'size' => 10, 'data' => '0123456789' ) );
		$this->assertSame( 'invalid_file', Fictop_Transfer_Files::import( $this->send( Fictop_Export::KIND_CONTENT, $file ) )->get_error_code() );
		$token = Fictop_Transfer_Files::start( Fictop_Export::KIND_CONTENT, $file )['token'];
		$this->assertSame( array( 'received' => 0 ), Fictop_Transfer_Files::add_chunk( $token, 0, '01234567890' ) );
		$this->assertSame( 'incomplete', Fictop_Transfer_Files::import( $token )->get_error_code() );

		wp_set_current_user( $this->author_id );
		$this->assertSame( 'expired', Fictop_Transfer_Files::add_chunk( $token, 0, '0' )->get_error_code() );
		$this->assertSame( 'permission', Fictop_Transfer_Files::start( Fictop_Export::KIND_CONTENT, $file )->get_error_code() );
		$this->assertSame( 'permission', Fictop_Transfer_Files::start( Fictop_Settings_Transfer::KIND, $file )->get_error_code() );
		$this->assertSame( 'too_large', Fictop_Transfer_Files::start( Fictop_Export::KIND_AUTHOR, array( array( 'size' => Fictop_Transfer_Files::MAX_AUTHOR_BYTES + 1 ) ) )->get_error_code() );

		for ( $i = 0; $i < Fictop_Author_Transfer::HOURLY_LIMIT; $i++ ) {
			$token = Fictop_Transfer_Files::start( Fictop_Export::KIND_AUTHOR, $file )['token'];
		}
		$this->assertSame( 'rate_limit', Fictop_Transfer_Files::start( Fictop_Export::KIND_AUTHOR, $file )->get_error_code() );

		get_userdata( $this->author_id )->set_role( 'fictopolis_banned_user' );
		$this->assertSame( 'permission', Fictop_Transfer_Files::add_chunk( $token, 0, '0' )->get_error_code() );
	}

	public function test_suspended_author_can_only_export() {
		$this->assertTrue( Fictop_Author_Transfer::can_import( $this->author_id ) );
		get_userdata( $this->author_id )->set_role( 'fictopolis_banned_user' );
		update_user_meta( $this->author_id, 'fictop_banned', '1' );
		$this->assertFalse( Fictop_Author_Transfer::can_import( $this->author_id ) );
		$this->assertFalse( Fictop_Author_Transfer::can_import( 0 ) );

		$this->create_story( $this->author_id, 'First' );
		wp_set_current_user( $this->author_id );
		$token = Fictop_Transfer_Files::start_export( Fictop_Export::KIND_AUTHOR )['token'];
		$this->assertTrue( Fictop_Transfer_Files::continue_export( Fictop_Export::KIND_AUTHOR, $token )['finished'] );
		$this->assertSame( 'permission', Fictop_Transfer_Files::start( Fictop_Export::KIND_AUTHOR, array( array( 'size' => 10 ) ) )->get_error_code() );
	}

	public function test_settings_arrive_without_the_keys_of_the_site() {
		update_option( Fictop_Settings::OPTION_NAME, array( 'max_series_per_author' => 7, 'maintenance_mode' => true ) + (array) get_option( Fictop_Settings::OPTION_NAME, array() ) );
		update_option( 'fictop_recaptcha_secret_key', 'top-secret' );
		update_option( 'fictop_page_width', '900px' );
		$warning_id = Fictop_Warnings::create_warning( array( 'slug' => 'settings-warning', 'name' => 'Settings Warning', 'min_age' => 12 ) );
		$term       = wp_insert_term( 'Settings Genre', 'fictopolis_genre' );

		$path = $this->get_path();
		file_put_contents( $path, wp_json_encode( Fictop_Settings_Transfer::export() ) );
		$this->assertStringNotContainsString( 'top-secret', file_get_contents( $path ) );

		update_option( Fictop_Settings::OPTION_NAME, array( 'max_series_per_author' => 3, 'maintenance_mode' => false ) + get_option( Fictop_Settings::OPTION_NAME ) );
		update_option( 'fictop_page_width', '100%' );
		wp_delete_term( $term['term_id'], 'fictopolis_genre' );
		Fictop_Warnings::update_warning( $warning_id, array( 'slug' => 'settings-warning', 'name' => 'Settings Warning', 'min_age' => 5 ) );

		$count = Fictop_Settings_Transfer::import( Fictop_Import::read_settings( $path ) );
		$this->assertSame( array( 1, 1 ), array( $count['added'], $count['updated'] ) );
		$this->assertSame( 7, (int) Fictop_Settings::get_setting( 'max_series_per_author' ) );
		$this->assertFalse( (bool) Fictop_Settings::get_setting( 'maintenance_mode' ) );
		$this->assertSame( '900px', get_option( 'fictop_page_width' ) );
		$this->assertNotNull( term_exists( 'settings-genre', 'fictopolis_genre' ) );
		$this->assertSame( 12, (int) Fictop_Warnings::get_by_id( $warning_id )['min_age'] );
	}

	public function test_settings_take_the_pages_and_the_layouts() {
		$page_ids = (array) get_option( 'fictop_system_page_ids', array() );
		$login    = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Come in', 'post_name' => 'enter', 'post_content' => 'It\'s "us" [fictop-login-form]' ) );
		update_option( 'fictop_system_page_ids', array( 'login' => $login ) + $page_ids );
		$layout  = Fictop_Own_Layouts::create( 'chapter' );
		$content = get_post( $layout )->post_content;
		wp_publish_post( $layout );
		$this->assertSame( 'custom', Fictop_Layouts::get( 'chapter' ) );
		$data = json_decode( wp_json_encode( Fictop_Settings_Transfer::export() ), true );

		// A site without layouts, with other texts and another address.
		wp_delete_post( $layout, true );
		Fictop_Layouts::set( 'chapter', Fictop_Layouts::DEFAULTS['chapter'] );
		wp_update_post( array( 'ID' => $login, 'post_title' => 'Login', 'post_name' => 'login-here', 'post_content' => '[fictop-login-form]' ) );
		$count = Fictop_Settings_Transfer::import( $data );

		$this->assertSame( array( 1, 1 ), array( $count['pages'], $count['layouts'] ) );
		$this->assertSame( array( 'Come in', 'It\'s "us" [fictop-login-form]', 'login-here' ), array( get_post( $login )->post_title, get_post( $login )->post_content, get_post( $login )->post_name ) );
		$this->assertSame( $content, Fictop_Own_Layouts::get_post( 'chapter' )->post_content );
		$this->assertSame( 'custom', Fictop_Layouts::get( 'chapter' ) );

		// The second time, the same layout changes, and one without the text of the chapter stays out.
		$layout = Fictop_Own_Layouts::get_post( 'chapter' )->ID;
		$this->assertSame( array( 0, 1 ), array_values( array_intersect_key( Fictop_Settings_Transfer::import( $data ), array( 'pages' => 0, 'layouts' => 0 ) ) ) );
		$this->assertSame( $layout, Fictop_Own_Layouts::get_post( 'chapter' )->ID );
		$data['layouts']['chapter']['content'] = 'Nothing';
		$data['pages']                         = 'wrong';
		$this->assertSame( 0, Fictop_Settings_Transfer::import( $data )['layouts'] );
		$this->assertSame( $content, Fictop_Own_Layouts::get_post( 'chapter' )->post_content );
	}

	public function test_saving_a_story_keeps_its_counters() {
		$story_id = $this->create_full_story();
		wp_update_post( array( 'ID' => $story_id, 'post_excerpt' => 'New introduction' ) );
		Fictop_Search_Index::update_index( $story_id );

		$index = $this->get_index( $story_id );
		$this->assertSame( array( 123, 1, 2 ), array_map( 'intval', array( $index->view_count, $index->follow_count, $index->comment_count ) ) );
	}
}
