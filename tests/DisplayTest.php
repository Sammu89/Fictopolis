<?php
/**
 * Information that each page shows, and more stories from the same author.
 */
class DisplayTest extends Fictop_Test_Case {

	private $author_id;

	public function set_up() {
		parent::set_up();
		$this->author_id = $this->create_user( 'author', 'fictopolis_author' );
		wp_set_current_user( 0 );
	}

	/**
	 * Hide items, as the settings form does.
	 */
	private function hide( $page, $items ) {
		$form = array();
		foreach ( Fictop_Display::get_pages() as $key => $settings ) {
			$form[ $key ] = $key === $page ? array_diff( array_keys( $settings['items'] ), $items ) : array_keys( $settings['items'] );
		}
		update_option( Fictop_Display::OPTION_NAME, Fictop_Display::from_form( $form ) );
	}

	public function test_everything_shows_by_default_and_unknown_items_are_ignored() {
		$this->assertTrue( Fictop_Display::shows( 'list', 'cover' ) );

		$hidden = Fictop_Display::from_form( array( 'chapter' => array( 'cover', 'unknown', array( 'broken' ) ) ) );
		$this->assertSame( array( 'published', 'updated', 'translations', 'rating' ), $hidden['chapter'] );
		$this->assertCount( 18, $hidden['list'] );
	}

	public function test_story_card_hides_items() {
		$story_id = $this->create_story( $this->author_id );
		$this->create_chapter( $story_id );
		$html = fictop_get_story_card_html( $story_id );
		foreach ( array( 'search-story-card-cover', 'Adventure', 'Ongoing', 'dashicons-visibility', 'Introduction' ) as $text ) {
			$this->assertStringContainsString( $text, $html );
		}

		$this->hide( 'list', array( 'cover', 'genres', 'views' ) );
		$html = fictop_get_story_card_html( $story_id );
		foreach ( array( 'search-story-card-cover', 'Adventure', 'dashicons-visibility' ) as $text ) {
			$this->assertStringNotContainsString( $text, $html );
		}
		$this->assertStringContainsString( 'dashicons-thumbs-up', $html );

		$this->hide( 'list', array_keys( Fictop_Display::get_pages()['list']['items'] ) );
		$html = fictop_get_story_card_html( $story_id );
		$this->assertStringNotContainsString( '<dialog', $html );
		$this->assertStringContainsString( 'Story', $html );
	}

	public function test_templates_lose_only_the_hidden_items() {
		require_once dirname( __DIR__ ) . '/templates/template-story-view.php';
		require_once dirname( __DIR__ ) . '/templates/template-chapter-view.php';
		$story   = fictop_get_default_story_view_template( 'cover' );
		$chapter = fictop_get_default_chapter_view_template( 'centred' );
		$this->assertSame( $story, Fictop_Display::filter_template( 'story', $story ) );

		// Every part must still be in the default templates.
		foreach ( Fictop_Display::TEMPLATE_PARTS as $page => $parts ) {
			foreach ( $parts as $item => $part ) {
				if ( 'story' === $page && 'language' === $item ) {
					// The list of taxonomies has the language, and hides it by itself.
					$this->assertStringContainsString( '[story-taxonomies', $story );
				} elseif ( 'chapter' !== $page || 'updated' !== $item ) {
					$this->assertStringContainsString( '' !== $part[0] ? $part[0] : '[' . $part[1], 'story' === $page ? $story : $chapter, "{$page}: {$item}" );
				}
			}
		}

		$this->hide( 'story', array( 'views', 'cover' ) );
		$filtered = Fictop_Display::filter_template( 'story', $story );
		$this->assertStringNotContainsString( '[story-views]', $filtered );
		$this->assertStringNotContainsString( '<figure', $filtered );
		$this->assertStringContainsString( '[story-chapters]', $filtered );
		$this->assertSame( substr_count( $filtered, '<div' ), substr_count( $filtered, '</div>' ) );

		$this->hide( 'story', array( 'views', 'chapters', 'words', 'likes', 'followers', 'rating' ) );
		$this->assertStringNotContainsString( 'fictop-story-stats', Fictop_Display::filter_template( 'story', $story ) );

		$this->hide( 'chapter', array( 'rating' ) );
		$filtered = Fictop_Display::filter_template( 'chapter', $chapter );
		$this->assertStringNotContainsString( '[chapter-rating-form]', $filtered );
		$this->assertStringContainsString( '[chapters-nav with-title]', $filtered );
	}

	public function test_more_from_author_lists_other_visible_stories() {
		$story_id = $this->create_story( $this->author_id, 'This one' );
		$GLOBALS['post'] = get_post( $story_id );
		$this->assertSame( '', do_shortcode( '[more-from-author]' ) );

		$this->create_chapter( $this->create_story( $this->author_id, 'Second story' ) );
		$this->create_story( $this->author_id, 'Hidden story', 'draft' );
		$this->create_chapter( $this->create_story( $this->create_user( 'other', 'fictopolis_author' ), 'Foreign story' ) );

		$html = do_shortcode( '[more-from-author]' );
		$this->assertStringContainsString( 'Second story', $html );
		foreach ( array( 'This one', 'Hidden story', 'Foreign story' ) as $title ) {
			$this->assertStringNotContainsString( $title, $html );
		}
	}
}
