<?php
/**
 * Ready-made layouts, templates of the administrator and drawn covers.
 */
class LayoutsTest extends Fictop_Test_Case {

	public function test_unknown_layouts_become_the_default_ones() {
		$this->assertSame( Fictop_Layouts::DEFAULTS, Fictop_Layouts::sanitize( 'broken' ) );

		$layouts = Fictop_Layouts::sanitize(
			array(
				'story'      => 'light',
				'chapter'    => 'custom',
				'list'       => array( 'rows' ),
				'list_phone' => 'rows',
				'other'      => 'rows',
			)
		);
		$this->assertSame(
			array(
				'story'      => 'light',
				'chapter'    => 'centred',
				'profile'    => 'standard',
				'list'       => 'cards',
				'list_phone' => 'rows',
			),
			$layouts
		);
	}

	/**
	 * Log in an administrator, who can make layouts.
	 */
	private function log_in_administrator() {
		$administrator = get_user_by( 'id', $this->create_user( 'administrator', 'administrator' ) );
		$administrator->add_cap( 'manage_fictopolis_settings' );
		wp_set_current_user( $administrator->ID );
	}

	/**
	 * Save a layout as the block editor does.
	 */
	private function save_layout( $post_id, $fields ) {
		$request = new WP_REST_Request( 'POST', '/wp/v2/' . Fictop_Own_Layouts::POST_TYPE . '/' . $post_id );
		$request->set_body_params( $fields );
		return rest_do_request( $request );
	}

	public function test_own_layout_is_used_after_it_is_published() {
		$this->log_in_administrator();
		$post_id = Fictop_Own_Layouts::create( 'story' );
		$this->assertSame( 'cover', Fictop_Layouts::get( 'story' ) );

		$content  = get_post( $post_id )->post_content . "\n<!-- wp:paragraph -->\n<p>Mine</p>\n<!-- /wp:paragraph --><!-- wp:html --><script>alert(1)</script><!-- /wp:html -->";
		$response = $this->save_layout( $post_id, array( 'status' => 'publish', 'content' => $content ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'custom', Fictop_Layouts::get( 'story' ) );
		$this->assertStringContainsString( '>Mine</p>', Fictop_Layouts::get_template( 'story' ) );
		$this->assertStringNotContainsString( '<script', Fictop_Layouts::get_template( 'story' ) );

		// A ready-made layout keeps the one of the administrator, also when it is saved again.
		Fictop_Layouts::set( 'story', 'light' );
		$this->save_layout( $post_id, array( 'content' => $content . '<!-- wp:spacer /-->' ) );
		$this->assertStringContainsString( 'fictop-story-page--light', Fictop_Layouts::get_template( 'story' ) );
		$this->assertTrue( Fictop_Own_Layouts::is_ready( 'story' ) );

		// In the trash, the page has a ready-made layout.
		Fictop_Layouts::set( 'story', 'custom' );
		wp_trash_post( $post_id );
		$this->assertSame( 'cover', Fictop_Layouts::get( 'story' ) );
		$this->assertNull( Fictop_Own_Layouts::get_post( 'story' ) );
	}

	public function test_chapter_layout_needs_the_text_of_the_chapter() {
		$this->log_in_administrator();
		$post_id  = Fictop_Own_Layouts::create( 'chapter' );
		$content  = get_post( $post_id )->post_content;
		$response = $this->save_layout( $post_id, array( 'content' => str_replace( '[fic-chapter-content]', '', $content ), 'status' => 'publish' ) );

		$this->assertSame( 'fictop_no_chapter_text', $response->get_data()['code'] );
		$this->assertSame( $content, get_post( $post_id )->post_content );
		$this->assertSame( 'draft', get_post_status( $post_id ) );
		$this->assertSame( 200, $this->save_layout( $post_id, array( 'content' => $content ) )->get_status() );
	}

	public function test_only_administrators_change_layouts() {
		$this->log_in_administrator();
		$post_id = Fictop_Own_Layouts::create( 'story' );
		wp_set_current_user( $this->create_user( 'moderator', 'fictopolis_moderator' ) );

		$this->assertSame( 403, $this->save_layout( $post_id, array( 'content' => 'Mine' ) )->get_status() );
		$this->assertFalse( current_user_can( 'edit_post', $post_id ) );
	}

	public function test_copy_has_the_classes_and_the_pieces_of_the_ready_made_layout() {
		foreach ( Fictop_Own_Layouts::PAGES as $page ) {
			foreach ( array_keys( Fictop_Layouts::get_pages()[ $page ]['layouts'] ) as $layout ) {
				Fictop_Layouts::set( $page, $layout );
				$ready   = Fictop_Layouts::get_template( $page );
				$post_id = Fictop_Own_Layouts::create( $page );
				$this->assertSame( get_post( $post_id )->post_content, wp_kses_post( get_post( $post_id )->post_content ) );

				$own = Fictop_Own_Layouts::get_template( $page );
				foreach ( array( '/\[[^\]]+\]/', '/ class="fictop-[^"]+"/' ) as $pattern ) {
					$this->assertSame( $this->find( $pattern, $ready ), $this->find( $pattern, $own ) );
				}
				$this->assertSame( $this->get_text( $ready ), $this->get_text( $own ) );
			}
		}
	}

	private function find( $pattern, $html ) {
		preg_match_all( $pattern, $html, $matches );
		return $matches[0];
	}

	private function get_text( $html ) {
		return preg_replace( '/\s+/', '', wp_strip_all_tags( $html ) );
	}

	public function test_all_the_pieces_exist() {
		foreach ( Fictop_Own_Layouts::PAGES as $page ) {
			$pieces = array_merge( ...array_values( wp_list_pluck( Fictop_Pieces::get_groups( $page ), 'pieces' ) ) );
			foreach ( array_keys( $pieces ) as $shortcode ) {
				// The templates put the buttons of the page themselves.
				$this->assertTrue( 'fic-action-buttons' === $shortcode || shortcode_exists( $shortcode ), $shortcode );
			}
			preg_match_all( '/\[([\w-]+)/', Fictop_Layouts::get_template( $page ), $used );
			$this->assertSame( array(), array_diff( $used[1], array_keys( $pieces ) ) );
		}
	}

	public function test_the_editor_offers_every_shortcode_on_any_page() {
		global $shortcode_tags;
		$known  = array_filter(
			array_keys( $shortcode_tags ),
			static function ( $tag ) {
				return 0 === strpos( $tag, 'fic-' );
			}
		);
		$pieces = array_merge( ...array_values( wp_list_pluck( Fictop_Pieces::get_all_groups(), 'pieces' ) ) );
		$this->assertEqualsCanonicalizing( array_values( $known ), array_keys( $pieces ) );
		$this->assertSame( count( $pieces ), count( array_unique( array_column( $pieces, 0 ) ) ), 'No two have the same name.' );

		$GLOBALS['post'] = self::factory()->post->create_and_get( array( 'post_type' => 'page' ) );
		$slugs           = array_column( get_block_categories( new WP_Block_Editor_Context( array( 'post' => $GLOBALS['post'] ) ) ), 'slug' );
		foreach ( array( 'general', 'story', 'chapter', 'author' ) as $key ) {
			$this->assertContains( 'fictop-' . $key, $slugs );
		}
		Fictop_Own_Layouts::enqueue_pieces();
		$this->assertStringContainsString( 'fic-search-bar', wp_scripts()->get_data( 'fictopolis-admin-layout-pieces', 'data' ) );
	}

	public function test_drawn_cover_is_always_the_same_for_a_story() {
		$cover = Fictop_Auto_Cover::get_html( 12, 'Title & <b>more</b>' );
		$this->assertSame( $cover, Fictop_Auto_Cover::get_html( 12, 'Title & <b>more</b>' ) );
		$this->assertStringContainsString( 'Title &amp; &lt;b&gt;more&lt;/b&gt;', $cover );

		$covers = array();
		for ( $story_id = 1; $story_id <= 40; $story_id++ ) {
			$covers[] = Fictop_Auto_Cover::get_html( $story_id, '' );
		}
		$this->assertGreaterThan( 15, count( array_unique( $covers ) ) );
	}

	public function test_only_known_values_of_a_drawn_cover_are_saved() {
		$design = array(
			'background' => 'city',
			'variant'    => 99,
			'title'      => true,
			'colors'     => array( '#12343b', '#ffffff', '#f7dc9b', '#e17055' ),
			'figures'    => array(
				array( 'figure' => 'cat', 'x' => 60, 'y' => 999, 'size' => 90, 'color' => 1 ),
				array( 'figure' => '"><script>', 'x' => 1 ),
			),
		);
		$clean  = Fictop_Cover_Maker::sanitize( $design );
		$this->assertCount( 1, $clean['figures'] );
		$this->assertSame( 300, $clean['figures'][0]['y'] );
		$this->assertSame( $clean, Fictop_Cover_Maker::sanitize( $clean ) );

		$design['colors'][1] = 'red;}';
		$this->assertSame( array(), Fictop_Cover_Maker::sanitize( $design ) );
		$this->assertSame( array(), Fictop_Cover_Maker::sanitize( array( 'background' => 'render' ) + $clean ) );
	}

	public function test_lists_show_what_their_layout_needs() {
		$story_id = $this->create_story( $this->create_user( 'author', 'fictopolis_author' ) );
		$this->create_chapter( $story_id );

		update_option( Fictop_Layouts::OPTION_NAME, array( 'list_phone' => 'cards' ) );
		$this->assertStringNotContainsString( 'search-story-card-teaser', fictop_get_story_card_html( $story_id ) );

		Fictop_Layouts::set( 'list_phone', 'rows' );
		$this->assertStringContainsString( 'search-story-card-teaser', fictop_get_story_card_html( $story_id ) );
	}
}
