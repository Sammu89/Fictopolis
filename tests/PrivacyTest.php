<?php
/**
 * The privacy tools export and erase a person's data, and only theirs.
 */
class PrivacyTest extends Fanfic_Test_Case {

	private $user_id;
	private $other_id;
	private $story_id;

	public function set_up() {
		global $wpdb;

		parent::set_up();
		$this->user_id  = $this->create_user( 'reader' );
		$this->other_id = $this->create_user( 'other' );
		$this->story_id = $this->create_story( $this->create_user( 'author', 'fanfiction_author' ) );

		foreach ( array( $this->user_id, $this->other_id ) as $id ) {
			Fanfic_Interactions::toggle_follow( $this->story_id, $id );
			$wpdb->insert( $wpdb->prefix . 'fanfic_interactions', array( 'user_id' => $id, 'chapter_id' => $this->story_id, 'interaction_type' => 'like' ) );
			$wpdb->insert( $wpdb->prefix . 'fanfic_notifications', array( 'user_id' => $id, 'type' => 'new_story', 'message' => 'For ' . $id ) );
			$wpdb->insert( $wpdb->prefix . 'fanfic_reports', array( 'reported_item_id' => $this->story_id, 'reported_item_type' => 'story', 'reporter_id' => $id, 'reporter_ip' => '192.0.2.1', 'reason' => 'spam' ) );
		}
	}

	private function count_rows( $table, $column, $value ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}fanfic_{$table} WHERE {$column} = %s", $value ) );
	}

	public function test_tools_are_registered() {
		$this->assertArrayHasKey( 'fanfiction-manager', apply_filters( 'wp_privacy_personal_data_exporters', array() ) );
		$this->assertArrayHasKey( 'fanfiction-manager', apply_filters( 'wp_privacy_personal_data_erasers', array() ) );
	}

	public function test_export_has_only_own_data() {
		$export = Fanfic_Privacy::export( 'reader@example.org' );
		$json   = wp_json_encode( $export['data'] );

		$this->assertTrue( $export['done'] );
		$this->assertStringContainsString( 'For ' . $this->user_id, $json );
		$this->assertStringNotContainsString( 'For ' . $this->other_id, $json );
	}

	public function test_erase_keeps_votes_as_anonymous_numbers() {
		$result = Fanfic_Privacy::erase( 'reader@example.org' );

		$this->assertTrue( $result['items_removed'] );
		foreach ( array( 'interactions' => 'user_id', 'notifications' => 'user_id', 'reports' => 'reporter_id' ) as $table => $column ) {
			$this->assertSame( 0, $this->count_rows( $table, $column, $this->user_id ), $table );
			$this->assertGreaterThan( 0, $this->count_rows( $table, $column, $this->other_id ), $table );
		}
		$this->assertSame( 2, $this->count_rows( 'interactions', 'interaction_type', 'like' ) );
		$this->assertSame( 1, $this->count_rows( 'interactions', 'interaction_type', 'follow' ) );
		$this->assertSame( 1, $this->count_rows( 'reports', 'reporter_ip', '192.0.2.1' ) );
	}

	public function test_deleting_a_user_removes_their_data() {
		wp_delete_user( $this->user_id );

		$this->assertSame( 0, $this->count_rows( 'interactions', 'user_id', $this->user_id ) );
		$this->assertSame( 0, $this->count_rows( 'notifications', 'user_id', $this->user_id ) );
	}

	public function test_deleting_a_user_deletes_only_their_own_stories() {
		global $wpdb;

		$author_id   = $this->create_user( 'leaving', 'fanfiction_author' );
		$coauthor_id = $this->create_user( 'staying', 'fanfiction_author' );
		$banned_id   = $this->create_user( 'banned', 'fanfiction_author' );
		update_user_meta( $banned_id, 'fanfic_banned', '1' );

		$own_story     = $this->create_story( $author_id, 'Own' );
		$own_chapter   = $this->create_chapter( $own_story, 1 );
		$own_draft     = $this->create_story( $author_id, 'Draft', 'draft' );
		$pending_story = $this->create_story( $author_id, 'Pending' );
		$shared_story  = $this->create_story( $author_id, 'Shared' );
		$shared_part   = $this->create_chapter( $shared_story, 1 );
		$other_story   = $this->create_story( $coauthor_id, 'Other' );
		$other_part    = $this->create_chapter( $other_story, 1 );
		$wpdb->update( $wpdb->posts, array( 'post_author' => $author_id ), array( 'ID' => $other_part ) );
		clean_post_cache( $other_part );

		foreach ( array( array( $pending_story, $coauthor_id, 'pending' ), array( $shared_story, $banned_id, 'accepted' ), array( $shared_story, $coauthor_id, 'accepted' ), array( $other_story, $author_id, 'accepted' ) ) as $row ) {
			$wpdb->insert( $wpdb->prefix . 'fanfic_coauthors', array( 'story_id' => $row[0], 'user_id' => $row[1], 'invited_by' => $author_id, 'status' => $row[2] ) );
		}

		$images = array();
		foreach ( array( 'cover', 'inside', 'unused' ) as $name ) {
			$images[ $name ] = self::factory()->attachment->create_object( $name . '.png', 0, array( 'post_mime_type' => 'image/png', 'post_author' => $author_id ) );
		}
		update_post_meta( $shared_story, '_fanfic_featured_image', wp_get_attachment_url( $images['cover'] ) );
		wp_update_post( array( 'ID' => $shared_part, 'post_content' => '<p>Text</p><img src="' . wp_get_attachment_url( $images['inside'] ) . '">' ) );

		wp_delete_user( $author_id );

		foreach ( array( $own_story, $own_chapter, $own_draft, $pending_story, $images['unused'] ) as $post_id ) {
			$this->assertNull( get_post( $post_id ) );
		}
		foreach ( array( $shared_story, $shared_part, $other_story, $other_part, $images['cover'], $images['inside'] ) as $post_id ) {
			$this->assertSame( (string) $coauthor_id, get_post_field( 'post_author', $post_id ) );
		}
		$this->assertSame( 'publish', get_post_status( $shared_story ) );
		$this->assertSame( array( $banned_id ), wp_list_pluck( Fanfic_Coauthors::get_story_coauthors( $shared_story ), 'ID' ) );
		$this->assertSame( array(), Fanfic_Coauthors::get_story_coauthors( $other_story ) );
	}

	public function test_deleting_a_user_can_give_the_stories_to_someone_else() {
		$author_id  = $this->create_user( 'leaving', 'fanfiction_author' );
		$story_id   = $this->create_story( $author_id );
		$chapter_id = $this->create_chapter( $story_id, 1 );

		wp_delete_user( $author_id, $this->other_id );

		$this->assertSame( (string) $this->other_id, get_post_field( 'post_author', $story_id ) );
		$this->assertSame( (string) $this->other_id, get_post_field( 'post_author', $chapter_id ) );
	}
}
