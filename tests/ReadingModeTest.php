<?php
/**
 * Reading mode on chapter pages.
 */
class ReadingModeTest extends Fanfic_Test_Case {

	private function render_chapter() {
		$story_id   = $this->create_story( $this->create_user( 'author', 'fanfiction_author' ) );
		$chapter_id = $this->create_chapter( $story_id );
		$this->create_chapter( $story_id, 2 );
		$GLOBALS['post'] = get_post( $chapter_id );

		return do_shortcode( '[fanfic-chapter-content]' );
	}

	public function test_chapter_has_reading_mode_by_default() {
		$html = $this->render_chapter();

		$this->assertStringContainsString( 'data-fanfic-reading-mode-open', $html );
		$this->assertStringContainsString( 'chapter-nav-next', $html );
		$this->assertSame( 1, substr_count( $html, '<div class="fanfic-reading-mode-text">' ) );
	}

	public function test_admin_can_turn_reading_mode_off() {
		Fanfic_Settings::update_setting( 'enable_reading_mode', false );
		$html = $this->render_chapter();

		$this->assertStringContainsString( 'lorem ipsum', $html );
		$this->assertStringNotContainsString( 'fanfic-reading-mode', $html );
	}

	public function test_text_size_stays_without_reading_mode() {
		Fanfic_Settings::update_setting( 'enable_reading_mode', false );

		$this->assertStringContainsString( 'fanfic-reading-steps', $this->render_chapter() );
	}
}
