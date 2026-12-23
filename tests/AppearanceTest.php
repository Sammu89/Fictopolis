<?php
/**
 * Appearance settings: colour, background, font and corners.
 */

class AppearanceTest extends WP_UnitTestCase {

	public function test_unknown_choices_become_the_defaults() {
		$this->assertSame( Fanfic_Appearance::DEFAULTS, Fanfic_Appearance::sanitize( 'broken' ) );
		$this->assertSame(
			Fanfic_Appearance::DEFAULTS,
			Fanfic_Appearance::sanitize(
				array(
					'color'      => 'red;}body{display:none',
					'background' => 'nope',
					'font'       => array( 'classic' ),
					'corners'    => '',
				)
			)
		);
	}

	public function test_saved_choices_reach_the_css() {
		update_option(
			Fanfic_Appearance::OPTION_NAME,
			array(
				'color'      => '#2B4C9B',
				'background' => 'paper',
				'font'       => 'classic',
				'corners'    => 'straight',
			)
		);
		$css = Fanfic_Appearance::get_css();

		$this->assertStringContainsString( '--fanfic-accent:#2b4c9b;', $css );
		$this->assertStringContainsString( 'background-color:#f6f1e7', $css );
		$this->assertStringContainsString( 'newsreader-latin-wght-normal.woff2', $css );
		$this->assertStringContainsString( '--fanfic-radius:0px;', $css );
	}

	public function test_theme_choices_load_no_font_and_paint_no_background() {
		update_option(
			Fanfic_Appearance::OPTION_NAME,
			array(
				'background' => 'theme',
				'font'       => 'theme',
			)
		);
		$css = Fanfic_Appearance::get_css();

		$this->assertStringNotContainsString( '@font-face', $css );
		$this->assertStringNotContainsString( 'background-color', $css );
	}

	public function test_every_font_file_exists() {
		foreach ( Fanfic_Appearance::get_fonts() as $font ) {
			foreach ( $font['files'] as $file ) {
				$this->assertFileExists( FANFIC_PLUGIN_DIR . "assets/fonts/{$file}-latin-wght-normal.woff2" );
				$this->assertFileExists( FANFIC_PLUGIN_DIR . "assets/fonts/{$file}-latin-ext-wght-normal.woff2" );
			}
		}
	}

	/**
	 * @dataProvider colors
	 */
	public function test_text_can_be_read_with_any_colour( $color ) {
		$this->assertGreaterThanOrEqual( 4, Fanfic_Appearance::get_contrast( Fanfic_Appearance::get_text_on( $color ), $color ) );
		$this->assertGreaterThanOrEqual( 4.5, Fanfic_Appearance::get_contrast( Fanfic_Appearance::darken_until_readable( $color, '#ffffff' ), '#ffffff' ) );
	}

	public function colors() {
		return array( array( '#d9431e' ), array( '#ffd400' ), array( '#ffffff' ), array( '#000000' ), array( '#808080' ), array( '#ff69b4' ) );
	}
}
