<?php
/**
 * The translation files, and the texts and counts that depend on the language.
 */

class TranslationsTest extends Fanfic_Test_Case {

	const LOCALES = array( 'es_ES', 'fr_FR', 'id_ID', 'ja', 'pt_BR', 'pt_PT', 'ru_RU', 'tl', 'zh_CN' );

	private function language_file( $name ) {
		return FANFIC_PLUGIN_DIR . 'languages/fanfiction-manager' . $name;
	}

	private function read( $file ) {
		$class = '.mo' === substr( $file, -3 ) ? 'MO' : 'PO';
		require_once ABSPATH . WPINC . '/pomo/' . strtolower( $class ) . '.php';

		$reader = new $class();
		$this->assertTrue( $reader->import_from_file( $file ), $file );

		return $reader->entries;
	}

	private function placeholders( $text ) {
		preg_match_all( '/%(?:\d+\$)?[sd]|\{\{\w+\}\}/', (string) $text, $found );
		sort( $found[0] );

		return $found[0];
	}

	public function data_locales() {
		return array_combine( self::LOCALES, array_map( fn( $locale ) => array( $locale ), self::LOCALES ) );
	}

	/**
	 * @dataProvider data_locales
	 */
	public function test_translation_is_complete_and_keeps_the_placeholders( $locale ) {
		$translated = $this->read( $this->language_file( "-$locale.po" ) );
		$compiled   = $this->read( $this->language_file( "-$locale.mo" ) );
		$not_text   = '#^(https?://|Samuel Leça$)#';

		foreach ( $this->read( $this->language_file( '.pot' ) ) as $key => $entry ) {
			if ( preg_match( $not_text, $entry->singular ) ) {
				continue;
			}

			$this->assertArrayHasKey( $key, $translated, "$locale: {$entry->singular}" );
			$allowed = array( $this->placeholders( $entry->singular ), $this->placeholders( $entry->plural ) );
			foreach ( $translated[ $key ]->translations as $translation ) {
				$this->assertNotSame( '', $translation, "$locale: {$entry->singular}" );
				$this->assertContains( $this->placeholders( $translation ), $allowed, "$locale: {$entry->singular}" );
			}

			// The texts that only the scripts use are in the .json files, not in the .mo file.
			if ( preg_grep( '/\.php\b/', $entry->references ) ) {
				$this->assertArrayHasKey( $key, $compiled, "$locale: {$entry->singular}" );
				$this->assertSame( array_values( $translated[ $key ]->translations ), array_values( $compiled[ $key ]->translations ) );
			}
		}
	}

	/**
	 * @dataProvider data_locales
	 */
	public function test_every_translation_has_the_files_of_the_scripts( $locale ) {
		$this->assertSameSize(
			glob( $this->language_file( '-pt_PT-*.json' ) ),
			glob( $this->language_file( "-$locale-*.json" ) )
		);
	}

	public function test_a_country_without_its_own_translation_uses_a_similar_one() {
		$this->assertSame( $this->language_file( '-es_ES.mo' ), Fanfic_Core::use_similar_translation( $this->language_file( '-es_MX.mo' ) ) );
		$this->assertSame( $this->language_file( '-fr_FR.mo' ), Fanfic_Core::use_similar_translation( $this->language_file( '-fr_CA.mo' ) ) );
		$this->assertSame( $this->language_file( '-pt_PT.mo' ), Fanfic_Core::use_similar_translation( $this->language_file( '-pt_AO.mo' ) ) );
		$this->assertSame( $this->language_file( '-pt_BR.mo' ), Fanfic_Core::use_similar_translation( $this->language_file( '-pt_BR.mo' ) ) );
		$this->assertSame( $this->language_file( '-de_DE.mo' ), Fanfic_Core::use_similar_translation( $this->language_file( '-de_DE.mo' ) ) );
	}

	public function test_default_genres_and_statuses_are_in_the_site_language() {
		add_filter( 'get_available_languages', fn() => self::LOCALES );
		$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher(); // It reads the languages only once.
		$GLOBALS['wp_locale_switcher']->init();
		$GLOBALS['wp_textdomain_registry']->set_custom_path( 'fanfiction-manager', FANFIC_PLUGIN_DIR . 'languages' ); // The tests run outside the plugins folder.
		add_filter( 'locale', fn() => 'es_ES', 1 );
		add_filter( 'determine_locale', fn() => 'en_US', 1 ); // The language of the user who runs the setup.
		foreach ( array( 'fanfiction_genre', 'fanfiction_status' ) as $taxonomy ) {
			foreach ( get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) ) as $term ) {
				wp_delete_term( $term->term_id, $taxonomy );
			}
		}

		Fanfic_Taxonomies::ensure_default_terms();

		$spanish = $this->read( $this->language_file( '-es_ES.mo' ) );
		$this->assertSame( $spanish['Horror']->translations[0], get_term_by( 'slug', 'horror', 'fanfiction_genre' )->name );
		$this->assertSame( $spanish['Finished']->translations[0], get_term_by( 'slug', 'finished', 'fanfiction_status' )->name );
		$this->assertNotSame( 'Finished', $spanish['Finished']->translations[0] );
	}

	public function test_words_are_counted_in_every_alphabet() {
		$this->assertSame( 0, fanfic_count_words( '' ) );
		$this->assertSame( 5, fanfic_count_words( "<p>She didn't look back, ever.</p>" ) );
		$this->assertSame( 3, fanfic_count_words( 'Olá, coração valente!' ) );
		$this->assertSame( 4, fanfic_count_words( 'Она вернулась домой ночью.' ) );
		$this->assertSame( 6, fanfic_count_words( '彼女は帰った。' ) );
		$this->assertSame( 5, fanfic_count_words( '她回家了，OK' ) );
	}

	public function test_the_color_of_a_status_does_not_depend_on_its_name() {
		wp_insert_term( '休載中', 'fanfiction_status', array( 'slug' => 'paused-test' ) );
		$story_id = $this->create_story( $this->create_user( 'author' ) );
		wp_set_object_terms( $story_id, 'paused-test', 'fanfiction_status' );
		Fanfic_Search_Index::update_index( $story_id );

		$this->assertStringContainsString( 'fanfic-status status-paused-test"', fanfic_get_story_card_html( $story_id ) );
	}
}
