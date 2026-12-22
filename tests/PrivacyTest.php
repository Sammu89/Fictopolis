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
}
