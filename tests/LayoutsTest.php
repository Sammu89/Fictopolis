<?php
/**
 * Ready-made layouts, templates of the administrator and drawn covers.
 */
class LayoutsTest extends Fanfic_Test_Case {

	public function test_unknown_layouts_become_the_default_ones() {
		$this->assertSame( Fanfic_Layouts::DEFAULTS, Fanfic_Layouts::sanitize( 'broken' ) );

		$layouts = Fanfic_Layouts::sanitize(
			array(
				'story'      => 'light',
				'chapter'    => 'custom',
				'list'       => array( 'rows' ),
				'list_phone' => 'covers',
				'other'      => 'rows',
			)
		);
		$this->assertSame(
			array(
				'story'      => 'light',
				'chapter'    => 'centred',
				'list'       => 'cards',
				'list_phone' => 'covers',
			),
			$layouts
		);
	}

	public function test_only_a_changed_template_becomes_the_custom_layout() {
		$template = wp_kses_post( Fanfic_Layouts::get_template( 'story' ) );
		Fanfic_Layouts::save_template( 'story', str_replace( "\n", "\r\n", $template ) );
		$this->assertFalse( Fanfic_Layouts::has_custom_template( 'story' ) );
		$this->assertSame( 'cover', Fanfic_Layouts::get( 'story' ) );

		Fanfic_Layouts::save_template( 'story', $template . '<p>Mine</p>' );
		$this->assertSame( 'custom', Fanfic_Layouts::get( 'story' ) );
		$this->assertStringContainsString( '<p>Mine</p>', Fanfic_Layouts::get_template( 'story' ) );

		// Another layout keeps the version of the administrator, also after the form is saved again.
		Fanfic_Layouts::set( 'story', 'light' );
		$this->assertStringContainsString( 'fanfic-story-page--light', Fanfic_Layouts::get_template( 'story' ) );
		Fanfic_Layouts::save_template( 'story', Fanfic_Layouts::get_template_to_edit( 'story' ) );
		$this->assertSame( 'light', Fanfic_Layouts::get( 'story' ) );
		$this->assertStringContainsString( '<p>Mine</p>', Fanfic_Layouts::get_template_to_edit( 'story' ) );

		Fanfic_Layouts::set( 'story', 'custom' );
		delete_option( Fanfic_Layouts::TEMPLATE_OPTIONS['story'] );
		$this->assertSame( 'cover', Fanfic_Layouts::get( 'story' ) );
	}

	public function test_saved_form_keeps_all_the_html_of_the_layouts() {
		foreach ( array( 'story', 'chapter' ) as $page ) {
			foreach ( array_keys( Fanfic_Layouts::get_pages()[ $page ]['layouts'] ) as $layout ) {
				Fanfic_Layouts::set( $page, $layout );
				$template = Fanfic_Layouts::get_template( $page );
				$this->assertStringContainsString( '--' . $layout . '"', $template );
				$this->assertSame( $this->get_words( $template ), $this->get_words( wp_kses_post( $template ) ) );
			}
		}
	}

	/**
	 * Get the pieces of the HTML in alphabetical order, because WordPress can change the order of the attributes.
	 */
	private function get_words( $html ) {
		$words = preg_split( '/[\s<>]+/', $html, -1, PREG_SPLIT_NO_EMPTY );
		sort( $words );
		return $words;
	}

	public function test_upgrade_keeps_a_changed_template() {
		update_option( 'fanfic_shortcode_story_view', '<div class="fanfic-story-single">Mine [chapters-list]</div>' );
		update_option( Fanfic_Database_Setup::VERSION_OPTION, '2.16.0' );

		Fanfic_Database_Setup::init();

		$this->assertSame( 'custom', Fanfic_Layouts::get( 'story' ) );
		$this->assertSame( 'centred', Fanfic_Layouts::get( 'chapter' ) );
		$this->assertStringContainsString( 'Mine', Fanfic_Layouts::get_template( 'story' ) );
	}

	public function test_drawn_cover_is_always_the_same_for_a_story() {
		$cover = Fanfic_Auto_Cover::get_html( 12, 'Title & <b>more</b>' );
		$this->assertSame( $cover, Fanfic_Auto_Cover::get_html( 12, 'Title & <b>more</b>' ) );
		$this->assertStringContainsString( 'Title &amp; &lt;b&gt;more&lt;/b&gt;', $cover );

		$covers = array();
		for ( $story_id = 1; $story_id <= 40; $story_id++ ) {
			$covers[] = Fanfic_Auto_Cover::get_html( $story_id, '' );
		}
		$this->assertGreaterThan( 35, count( array_unique( $covers ) ) );
	}

	public function test_lists_show_what_their_layout_needs() {
		$story_id = $this->create_story( $this->create_user( 'author', 'fanfiction_author' ) );
		$this->create_chapter( $story_id );

		update_option( Fanfic_Layouts::OPTION_NAME, array( 'list_phone' => 'cards' ) );
		$this->assertStringNotContainsString( 'search-story-card-teaser', fanfic_get_story_card_html( $story_id ) );

		Fanfic_Layouts::set( 'list_phone', 'rows' );
		$this->assertStringContainsString( 'search-story-card-teaser', fanfic_get_story_card_html( $story_id ) );

		Fanfic_Layouts::set( 'list_phone', 'covers' );
		$html = fanfic_get_story_card_html( $story_id );
		$this->assertStringNotContainsString( 'search-story-card-teaser', $html );
		$this->assertStringContainsString( 'search-story-card-moved', $html );
	}
}
