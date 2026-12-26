<?php
/**
 * Appearance in the Customizer, columns and the list of stories.
 */

class CustomizerTest extends Fictop_Test_Case {

	private $previous_manager;

	public function set_up() {
		parent::set_up();
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$this->previous_manager = $GLOBALS['wp_customize'] ?? null;
		wp_set_current_user( $this->create_user( 'boss', 'fictopolis_admin' ) );
	}

	public function tear_down() {
		$GLOBALS['wp_customize'] = $this->previous_manager;
		wp_set_sidebars_widgets( array() );
		parent::tear_down();
	}

	private function get_manager() {
		$GLOBALS['wp_customize'] = new WP_Customize_Manager();
		Fictop_Customizer::register( $GLOBALS['wp_customize'] );
		return $GLOBALS['wp_customize'];
	}

	/**
	 * Send values as the Customizer does, and save them.
	 */
	private function publish( $values ) {
		$manager = $this->get_manager();
		foreach ( $values as $id => $value ) {
			$manager->set_post_value( $id, $value );
			$manager->get_setting( $id )->save();
		}
	}

	public function test_only_administrators_of_the_plugin_open_it() {
		$this->assertTrue( current_user_can( 'customize' ) );
		$this->assertFalse( current_user_can( 'edit_theme_options' ) );

		wp_set_current_user( $this->create_user( 'mod', 'fictopolis_moderator' ) );
		$this->assertFalse( current_user_can( 'customize' ) );
		foreach ( $this->get_manager()->settings() as $setting ) {
			$this->assertFalse( 0 === strpos( $setting->id, 'fictop_' ) && $setting->check_capabilities(), $setting->id );
		}
	}

	public function test_published_choices_are_cleaned_and_keep_the_others() {
		$this->publish(
			array(
				'fictop_appearance[color]'     => '#123456',
				'fictop_appearance[font]'      => 'broken',
				'fictop_layouts[story]'        => 'light',
				'fictop_layouts[chapter]'      => 'custom',
				'fictop_columns[story]'        => 'own',
				'fictop_columns[list]'         => 'own',
				'fictop_display_hidden[story]' => 'views,unknown,cover',
				'fictop_home[blocks]'          => 'search,-welcome,unknown,featured',
				'fictop_page_width'            => '120%',
			)
		);
		$this->publish( array( 'fictop_appearance[corners]' => 'soft' ) );

		$this->assertSame( array( '#123456', 'modern', 'soft' ), array( Fictop_Appearance::get()['color'], Fictop_Appearance::get()['font'], Fictop_Appearance::get()['corners'] ) );
		$this->assertSame( array( 'light', 'centred' ), array( Fictop_Layouts::get( 'story' ), Fictop_Layouts::get( 'chapter' ) ) );
		$this->assertSame( array( 'list' => 'site', 'story' => 'own' ), array_intersect_key( Fictop_Columns::sanitize( get_option( 'fictop_columns' ) ), array( 'list' => 1, 'story' => 1 ) ) );
		$this->assertFalse( Fictop_Display::shows( 'story', 'views' ) );
		$this->assertTrue( Fictop_Display::shows( 'story', 'likes' ) );
		$this->assertTrue( Fictop_Display::shows( 'list', 'cover' ) );
		$this->assertSame( array( 'search' => true, 'welcome' => false, 'featured' => true ), array_slice( Fictop_Home::get()['blocks'], 0, 3 ) );
		$this->assertSame( '100%', get_option( 'fictop_page_width' ) );

		$manager = $this->get_manager();
		$this->assertSame( 'cover,views', $manager->get_setting( 'fictop_display_hidden[story]' )->js_value() );
		$this->assertStringStartsWith( 'search,-welcome,featured,', $manager->get_setting( 'fictop_home[blocks]' )->js_value() );
	}

	public function test_width_is_a_number_with_a_unit_or_the_one_of_the_theme() {
		foreach ( array( '900px' => '900px', '20px' => '300px', '90%' => '90%', '0px' => 'automatic', '12em' => 'automatic', '' => 'automatic' ) as $value => $expected ) {
			$this->assertSame( $expected, Fictop_Customizer::sanitize_width( $value ) );
		}
	}

	public function test_every_control_shows() {
		$controls = 0;
		foreach ( $this->get_manager()->controls() as $control ) {
			// WordPress draws the colors and the images with a script, so there is no HTML to read here.
			if ( 0 !== strpos( $control->section, 'fictop_' ) || $control instanceof WP_Customize_Color_Control || $control instanceof WP_Customize_Media_Control ) {
				continue;
			}
			++$controls;
			$html = $control->get_content();
			$this->assertStringContainsString( esc_html( $control->label ), $html );
			if ( 'fictop_own_layout' === $control->type ) {
				$this->assertStringContainsString( 'fictop_open_own_layout', $html );
			} else {
				$this->assertStringContainsString( 'data-customize-setting-link="' . esc_attr( $control->setting->id ) . '"', $html );
			}
		}
		$this->assertSame( 26, $controls );
	}

	public function test_each_section_opens_its_own_page() {
		$this->set_permalink_structure( '/%postname%/' );
		$this->assertArrayNotHasKey( 'fictop_story', Fictop_Customizer::get_preview_urls() );

		$author_id  = $this->create_user( 'author', 'fictopolis_author' );
		$story_id   = $this->create_story( $author_id );
		$chapter_id = $this->create_chapter( $story_id );
		Fictop_Search_Index::update_index( $story_id );
		$urls = Fictop_Customizer::get_preview_urls();
		$this->assertSame( get_permalink( $story_id ), $urls['fictop_story'] );
		$this->assertSame( get_permalink( $chapter_id ), $urls['fictop_chapter'] );
		$this->assertSame( fictop_get_user_profile_url( $author_id ), $urls['fictop_profile'] );
	}

	public function test_own_column_only_replaces_the_general_one_when_it_has_widgets() {
		$general = Fictop_Columns::AREAS['general'];
		$this->assertSame( '', Fictop_Columns::get_area( 'story' ), 'Without widgets there is no column.' );

		wp_set_sidebars_widgets( array( $general => array( 'search-2' ) ) );
		$this->assertSame( $general, Fictop_Columns::get_area( 'story' ) );
		$this->assertSame( $general, Fictop_Columns::get_area( '' ) );
		$this->assertSame( '', Fictop_Columns::get_area( 'chapter' ), 'Chapters start without a column.' );

		wp_set_sidebars_widgets( array( $general => array( 'search-2' ), Fictop_Columns::AREAS['story'] => array( 'search-3' ) ) );
		$this->assertSame( Fictop_Columns::AREAS['story'], Fictop_Columns::get_area( 'story' ) );
		$this->assertSame( $general, Fictop_Columns::get_area( 'list' ) );

		update_option( Fictop_Columns::OPTION_NAME, array( 'story' => 'general', 'chapter' => 'own' ) );
		update_option( 'fictop_show_sidebar', '0' );
		$this->assertSame( $general, Fictop_Columns::get_area( 'story' ), 'The choice of the page wins over the settings.' );
		$this->assertSame( $general, Fictop_Columns::get_area( 'chapter' ) );
		$this->assertSame( '', Fictop_Columns::get_area( 'list' ) );
		$this->assertSame( '', Fictop_Columns::get_current_area( 'template-story-form.php' ) );
	}

	public function test_story_list_is_a_template_of_the_plugin() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'All of them', 'post_content' => '' ) );
		$main_id = self::factory()->post->create( array( 'post_type' => 'page', 'post_content' => 'My own words' ) );
		update_option( 'fictop_system_page_ids', array( 'stories' => $page_id, 'main' => $main_id ) );
		update_option( 'fictop_main_page_mode', 'stories_homepage' );

		$this->go_to( get_permalink( $page_id ) );
		$this->assertTrue( Fictop_Templates::is_story_index() );
		$this->assertStringEndsWith( 'fictopolis-page-template.php', Fictop_Templates::template_loader( 'theme.php' ) );
		the_post();
		ob_start();
		include FICTOP_PLUGIN_DIR . 'templates/template-story-index.php';
		$html = ob_get_clean();
		$this->assertStringContainsString( 'All of them</h1>', $html );
		$this->assertStringNotContainsString( '[fictop-', $html );

		$this->go_to( get_permalink( $main_id ) );
		$this->assertFalse( Fictop_Templates::is_story_index(), 'A home page that someone wrote stays.' );
		wp_update_post( array( 'ID' => $main_id, 'post_content' => '' ) );
		$this->go_to( get_permalink( $main_id ) );
		$this->assertTrue( Fictop_Templates::is_story_index() );
	}
}
