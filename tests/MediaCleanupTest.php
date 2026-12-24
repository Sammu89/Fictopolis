<?php
/**
 * The daily cleanup only deletes unused images that came from the forms of the plugin.
 */
class MediaCleanupTest extends Fictop_Test_Case {

	private function create_image( $name, $is_upload = true, $date = '2020-01-01 00:00:00' ) {
		$id = self::factory()->attachment->create_object(
			"2020/01/{$name}.webp",
			0,
			array(
				'post_mime_type' => 'image/webp',
				'post_author'    => 1,
				'post_date'      => $date,
				'post_date_gmt'  => $date,
			)
		);
		if ( $is_upload ) {
			add_post_meta( $id, Fictop_Media_Cleanup::UPLOAD_META, 1 );
		}

		return $id;
	}

	public function test_only_unused_uploads_are_deleted() {
		$author_id = $this->create_user( 'author', 'fictopolis_author' );
		$story_id  = $this->create_story( $author_id );
		$images    = array();
		foreach ( array( 'cover', 'thumbnail', 'chapter', 'avatar', 'text', 'series' ) as $name ) {
			$images[ $name ] = $this->create_image( $name );
		}
		$images['logo'] = $this->create_image( 'logo', false );
		$images['new']  = $this->create_image( 'new', true, gmdate( 'Y-m-d H:i:s' ) );
		$unused         = $this->create_image( 'unused' );

		update_post_meta( $story_id, '_fictop_featured_image', wp_get_attachment_url( $images['cover'] ) );
		update_post_meta( $this->create_story( $author_id ), '_thumbnail_id', $images['thumbnail'] );
		$chapter_id = $this->create_chapter( $story_id );
		update_post_meta( $chapter_id, '_fictop_chapter_image_url', wp_get_attachment_url( $images['chapter'] ) );
		// The profile saves a small size.
		update_user_meta( $author_id, '_fictop_avatar_url', str_replace( '.webp', '-80x80.webp', wp_get_attachment_url( $images['avatar'] ) ) );
		wp_update_post( array( 'ID' => $chapter_id, 'post_content' => '<img src="' . wp_get_attachment_url( $images['text'] ) . '">' ) );
		update_post_meta( Fictop_Series::create( $author_id, 'Series' ), Fictop_Series::COVER_META, wp_get_attachment_url( $images['series'] ) );

		$result = Fictop_Media_Cleanup::start_cleanup_run();

		foreach ( $images as $name => $id ) {
			$this->assertNotNull( get_post( $id ), $name );
		}
		$this->assertNull( get_post( $unused ) );
		$this->assertSame( 1, $result['deleted'] );
	}
}
