<?php
/**
 * Admin screens: menu, options, content permission, filters of the users list and email templates.
 */
class AdminScreensTest extends Fictop_Test_Case {

	public static function set_up_before_class() {
		parent::set_up_before_class();

		// The plugin loads these files only in the admin area.
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		foreach ( array( 'class-fictop-wizard.php', 'class-fictop-admin.php', 'class-fictop-held-comments-table.php', 'class-fictop-url-config.php', 'admin/class-fictop-health.php', 'admin/class-fictop-log-admin.php', 'admin/class-fictop-emails-admin.php', 'admin/class-fictop-options-admin.php', 'admin/class-fictop-start-admin.php', 'admin/class-fictop-docs-admin.php', 'admin/class-fictop-export-import-admin.php', 'class-fictop-members-table.php', 'class-fictop-users-admin.php', 'class-fictop-taxonomies-admin.php', 'admin/class-fictop-classification-list.php', 'admin/class-fictop-warnings-admin.php', 'admin/class-fictop-languages-admin.php', 'admin/class-fictop-fandoms-admin.php', 'admin/class-fictop-custom-taxonomies-admin.php' ) as $file ) {
			require_once FICTOP_INCLUDES_DIR . $file;
		}
	}

	public function set_up() {
		parent::set_up();
		wp_set_current_user( $this->create_user( 'boss', 'fictopolis_admin' ) );
	}

	public function tear_down() {
		$_GET  = array();
		$_POST = array();
		parent::tear_down();

		// The database goes back to the first addresses, and so must the addresses in memory.
		Fictop_URL_Manager::get_instance()->flush_cache();
	}

	/**
	 * Get the output of a function.
	 */
	private function render( $callback ) {
		ob_start();
		call_user_func( $callback );
		return ob_get_clean();
	}

	/**
	 * Send the form of a tab of the settings, and get the address where it goes after.
	 */
	private function save_options( $tab, $fields ) {
		return $this->send_form(
			array( 'Fictop_Settings', 'save_general_settings' ),
			array(
				'fictop_general_settings_nonce' => wp_create_nonce( 'fictop_general_settings_nonce' ),
				'fictop_tab'                    => $tab,
				'fictop_settings'               => $fields,
			)
		);
	}

	/**
	 * Send a form and get the address where it goes after.
	 */
	private function send_form( $handler, $fields ) {
		$_POST = $fields;
		$stop  = static function ( $location ) {
			throw new RuntimeException( $location );
		};
		add_filter( 'wp_redirect', $stop );
		try {
			call_user_func( $handler );
			$this->fail( 'The form did not redirect.' );
		} catch ( RuntimeException $e ) {
			return $e->getMessage();
		} finally {
			remove_filter( 'wp_redirect', $stop );
		}
	}

	/**
	 * Get the pages of the plugin in the menu.
	 */
	private function get_menu() {
		global $submenu;
		$submenu = array();
		Fictop_Admin::add_admin_menu();
		return array_values( preg_grep( '/^fictopolis/', wp_list_pluck( $submenu['fictopolis'] ?? array(), 2 ) ) );
	}

	public function test_content_for_adults_is_in_the_general_settings() {
		$fields = array( 'allow_pornographic_content' => '1', 'enable_story_age_confirmation' => '1', 'story_age_confirmation_minimum' => '16' );
		$this->save_options( 'general', $fields );
		$this->assertFalse( Fictop_Settings::get_setting( 'allow_sexual_content' ) );
		$this->assertFalse( Fictop_Settings::get_setting( 'allow_pornographic_content' ), 'It needs sexual content.' );
		$this->assertTrue( Fictop_Settings::get_setting( 'enable_story_age_confirmation' ) );
		$this->assertSame( 16, Fictop_Settings::get_setting( 'story_age_confirmation_minimum' ) );

		$this->save_options( 'general', $fields + array( 'allow_sexual_content' => '1' ) );
		$this->assertTrue( Fictop_Settings::get_setting( 'allow_pornographic_content' ) );

		// Without the warnings, the options do not show and keep their values.
		$this->assertStringEndsWith( 'page=fictopolis-taxonomies&tab=general&updated=true', $this->save_options( 'classifications', array() ) );
		$html = $this->render( static function () { Fictop_Options_Admin::render( 'general' ); } );
		$this->assertStringContainsString( 'id="fictop-adult"', $html );
		$this->assertStringNotContainsString( 'allow_sexual_content', $html );
		$this->save_options( 'general', array() );
		$this->assertTrue( Fictop_Settings::get_setting( 'allow_sexual_content' ) );
	}

	/**
	 * Open a tab of the classifications.
	 */
	private function render_classifications( $tab = 'general' ) {
		$_GET['tab'] = $tab;
		$html        = $this->render( array( 'Fictop_Taxonomies_Admin', 'render' ) );
		unset( $_GET['tab'] );
		return $html;
	}

	/**
	 * Send a form of the classifications, and get the address where it goes after.
	 */
	private function send_classification_form( $handler, $action, $fields ) {
		return $this->send_form( $handler, $fields + array( $action . '_nonce' => wp_create_nonce( $action ) ) );
	}

	public function test_classifications_are_turned_on_in_the_general_page() {
		$this->save_options( 'classifications', array( 'enable_warnings' => '1' ) );
		$html = $this->render_classifications();
		foreach ( array( 'taxonomy=fictopolis_genre', 'taxonomy=fictopolis_status', 'tab=warnings', 'name="fictop_settings[enable_language_classification]"' ) as $text ) {
			$this->assertStringContainsString( $text, $html );
		}
		$this->assertStringNotContainsString( 'tab=fandoms', $html );
		$this->assertStringNotContainsString( 'tab=languages', $html );
		$this->assertStringNotContainsString( '[fic-story-', $html );
		// The tab of one that is off opens the general page.
		$this->assertStringContainsString( 'name="fictop_settings[enable_language_classification]"', $this->render_classifications( 'languages' ) );

		$this->save_options( 'classifications', array( 'enable_fandom_classification' => '1', 'enable_language_classification' => '1' ) );
		$html = $this->render_classifications();
		$this->assertStringContainsString( 'tab=fandoms', $html );
		$this->assertStringContainsString( 'tab=languages', $html );
		$this->assertStringNotContainsString( 'tab=warnings', $html );
	}

	public function test_the_lists_of_options_save_only_what_they_receive() {
		global $wpdb;
		Fictop_Warnings::maybe_seed_warnings();
		$ids    = $wpdb->get_col( "SELECT id FROM {$wpdb->prefix}fictop_warnings ORDER BY id LIMIT 2" );
		$get    = static function () use ( $wpdb, $ids ) {
			return $wpdb->get_col( "SELECT enabled FROM {$wpdb->prefix}fictop_warnings WHERE id IN (" . implode( ',', $ids ) . ') ORDER BY id' );
		};
		$fields = array( 'fictop_type' => 'warning', 'fictop_tab' => 'warnings', 'fictop_items' => array( $ids[0] => '0' ), 'fictop_classification_list_nonce' => wp_create_nonce( 'fictop_save_classification_list' ) );
		$this->assertStringEndsWith( 'tab=warnings&updated=true', $this->send_form( array( 'Fictop_Classification_List', 'save' ), $fields ) );
		$this->assertSame( array( '0', '1' ), $get() );

		$html = $this->render_classifications( 'warnings' );
		$this->assertStringContainsString( 'name="fictop_items[' . $ids[0] . ']" value="1" >', $html );
		$this->assertStringContainsString( 'page=fictopolis-settings&#038;tab=general#fictop-adult', $html );

		// "Change" keeps the switch as it is.
		$this->send_classification_form( array( 'Fictop_Warnings_Admin', 'handle_update_warning' ), 'fictop_update_warning', array( 'warning_id' => $ids[0], 'warning_name' => 'Ghosts', 'warning_min_age' => '16' ) );
		$this->assertSame( array( '0', '1' ), $get() );
		$this->assertStringContainsString( 'Ghosts', $this->render_classifications( 'warnings' ) );
	}

	public function test_the_site_creates_its_own_classifications() {
		$class    = 'Fictop_Custom_Taxonomies_Admin';
		$location = $this->send_classification_form( array( $class, 'handle_create_taxonomy' ), 'fictop_create_custom_taxonomy', array( 'taxonomy_name' => 'couples', 'taxonomy_selection_type' => 'multi', 'taxonomy_display_format' => 'search', 'taxonomy_is_searchable' => '1' ) );
		$this->assertStringEndsWith( 'tab=custom-couples&success=taxonomy_created', $location );
		$taxonomy = Fictop_Custom_Taxonomies::get_taxonomy_by_slug( 'couples' );
		$this->assertSame( array( 'Couples', 'search' ), array( $taxonomy['name'], $taxonomy['display_format'] ) );

		// Repeated names do not stop the others.
		$fields = array( 'taxonomy_id' => $taxonomy['id'], 'taxonomy_slug' => 'couples' );
		$this->send_classification_form( array( $class, 'handle_add_term' ), 'fictop_add_custom_term', $fields + array( 'term_names' => "Romeo and Juliet, Romeo and Juliet\nElizabeth and Darcy" ) );
		$this->assertSame( array( 'Elizabeth and Darcy', 'Romeo and Juliet' ), wp_list_pluck( Fictop_Custom_Taxonomies::get_taxonomy_terms( $taxonomy['id'] ), 'name' ) );
		$this->assertStringContainsString( 'Elizabeth and Darcy', $this->render_classifications( 'custom-couples' ) );
		$html = $this->render_classifications();
		$this->assertStringContainsString( 'couples=elizabeth-and-darcy', $html );

		// The name changes and the address stays. With one choice, there is only one way to show it.
		$this->assertStringEndsWith( 'tab=custom-couples&success=taxonomy_updated', $this->send_classification_form( array( $class, 'handle_update_taxonomy' ), 'fictop_update_custom_taxonomy', $fields + array( 'taxonomy_name' => 'Pairs', 'taxonomy_selection_type' => 'single' ) ) );
		$taxonomy = Fictop_Custom_Taxonomies::get_taxonomy_by_slug( 'couples' );
		$this->assertSame( array( 'Pairs', 'single', 'grid', 0 ), array( $taxonomy['name'], $taxonomy['selection_type'], $taxonomy['display_format'], (int) $taxonomy['is_active'] ) );

		$this->send_classification_form( array( $class, 'handle_delete_taxonomy' ), 'fictop_delete_custom_taxonomy', $fields );
		$this->assertEmpty( Fictop_Custom_Taxonomies::get_taxonomy_by_slug( 'couples' ) );
	}

	public function test_fandoms_go_back_to_their_tab() {
		$location = $this->send_classification_form( array( 'Fictop_Fandoms_Admin', 'handle_bulk_add_fandoms' ), 'fictop_bulk_add_fandoms', array( 'fandom_names' => 'My saga', 'fandom_category' => 'literature' ) );
		$this->assertStringContainsString( 'page=fictopolis-taxonomies&tab=fandoms&success=', $location );
	}

	public function test_the_statuses_of_the_plugin_cannot_be_deleted() {
		Fictop_Taxonomies::ensure_default_statuses();
		$ongoing = get_term_by( 'slug', 'ongoing', 'fictopolis_status' );
		$mine    = self::factory()->term->create( array( 'taxonomy' => 'fictopolis_status' ) );
		wp_update_term( $ongoing->term_id, 'fictopolis_status', array( 'name' => 'Writing', 'slug' => 'writing' ) );
		$this->assertFalse( current_user_can( 'delete_term', $ongoing->term_id ) );
		$this->assertTrue( current_user_can( 'edit_term', $ongoing->term_id ) );
		$this->assertTrue( current_user_can( 'delete_term', $mine ) );
	}

	public function test_members_are_one_list_with_filters_and_search() {
		$people = array(
			'reader'    => $this->create_user( 'ana', 'fictopolis_reader' ),
			'author'    => $this->create_user( 'bia', 'fictopolis_author' ),
			'moderator' => $this->create_user( 'caio', 'fictopolis_moderator' ),
			'admin'     => $this->create_user( 'duda', 'fictopolis_admin' ),
			'suspended' => $this->create_user( 'eva', 'fictopolis_banned_user' ),
		);
		$site   = $this->create_user( 'only-site' );
		// The highest role is the one that counts.
		get_userdata( $people['moderator'] )->add_role( 'fictopolis_author' );
		$this->create_story( $people['author'] );
		$this->create_story( $people['author'], 'Draft', 'draft' );

		foreach ( $people as $filter => $user_id ) {
			$found = wp_list_pluck( Fictop_Users_Admin::get_members( $filter )->get_results(), 'ID' );
			$this->assertSame( array( $user_id ), array_values( array_intersect( $found, $people ) ), $filter );
			$this->assertNotContains( $site, $found );
		}
		$this->assertContains( $site, wp_list_pluck( Fictop_Users_Admin::get_members()->get_results(), 'ID' ) );
		$this->assertSame( 0, Fictop_Users_Admin::get_members( 'reader', 'bia' )->get_total() );

		$_GET['s'] = get_userdata( $people['author'] )->user_email;
		$html      = $this->render( array( 'Fictop_Users_Admin', 'render' ) );
		$this->assertSame( 1, substr_count( $html, 'data-user-id=' ) );
		$this->assertStringContainsString( '>1</a>', $html );
		$this->assertStringContainsString( 'data-actions="moderator admin ban"', $html );
	}

	public function test_emails_show_common_names_and_follow_the_colors_of_the_site() {
		add_filter( 'user_can_richedit', '__return_true' );
		$_GET['email'] = 'new_comment';
		$html          = $this->render( array( 'Fictop_Emails_Admin', 'render' ) );
		unset( $_GET['email'] );
		$this->assertStringContainsString( '<span class="fictop-word" contenteditable="false" data-fictop-word="story_title">Story title</span>', $html );
		$this->assertStringNotContainsString( '{{story_title}}', $html );

		// The editor sends the body with the names and the colors.
		preg_match( '/<textarea[^>]*>(.*?)<\/textarea>/s', $html, $textarea );
		$body  = html_entity_decode( $textarea[1] );
		$body .= '<p>Mine: <span class="fictop-word" data-fictop-word="site_name">Site name</span><script>alert(1)</script></p>';

		$_REQUEST['_wpnonce'] = wp_create_nonce( 'fictop_email' );
		$this->send_form( array( 'Fictop_Emails_Admin', 'save' ), array( 'fictop_type' => 'new_comment', 'fictop_subject' => 'About {{story_title}}', 'fictop_body' => $body ) );
		$saved = Fictop_Email_Templates::get_template( 'new_comment' )['body'];
		$this->assertStringContainsString( '<p>Mine: {{site_name}}', $saved );
		$this->assertStringNotContainsString( '<script', $saved );
		$this->assertStringContainsString( 'href="{{chapter_url}}"', $saved );
		$this->assertStringNotContainsString( Fictop_Appearance::DEFAULTS['color'], $saved );

		// A light color needs dark text on it, and darker links.
		update_option( Fictop_Appearance::OPTION_NAME, array( 'color' => '#ffd700' ) );
		$email = Fictop_Email_Templates::render_template( 'new_comment', array( 'story_title' => 'A & B' ) );
		$this->assertSame( 'About A & B', $email['subject'] );
		$this->assertStringContainsString( 'background: #ffd700;color: ' . Fictop_Appearance::TEXT_COLOR, $email['body'] );
		$this->assertStringContainsString( 'color: ' . Fictop_Appearance::darken_until_readable( '#ffd700', '#ffffff' ), $email['body'] );
		$this->assertStringNotContainsString( 'fictop-color', $email['body'] );

		$this->send_form( array( 'Fictop_Emails_Admin', 'save' ), array( 'fictop_type' => 'new_comment', 'fictop_reset' => '1' ) );
		$this->assertSame( Fictop_Email_Templates::get_default_template( 'new_comment' ), Fictop_Email_Templates::get_template( 'new_comment' ) );
	}

	public function test_each_email_can_be_turned_off() {
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'fictop_emails_on' );
		$this->assertStringEndsWith( '&tab=emails&updated=true', $this->send_form( array( 'Fictop_Emails_Admin', 'save_on' ), array( 'fictop_on' => array( 'new_chapter', 'other' ) ) ) );
		$this->assertTrue( Fictop_Email_Templates::is_on( 'new_chapter' ) );
		$this->assertFalse( Fictop_Email_Templates::is_on( 'story_finished' ) );
		$this->assertSame( 1, substr_count( $this->render( array( 'Fictop_Emails_Admin', 'render' ) ), "checked='checked'" ) );

		$this->send_form( array( 'Fictop_Emails_Admin', 'save_on' ), array() );
		$this->assertFalse( Fictop_Email_Templates::is_on( 'new_chapter' ) );
	}

	public function test_menu_follows_the_role_and_the_individual_use() {
		$this->set_permalink_structure( '/%postname%/' );
		update_option( 'fictop_wizard_completed', true );
		$all = array( 'fictopolis', 'fictopolis-settings', 'fictopolis-stories', 'fictopolis-users', 'fictopolis-moderation', 'fictopolis-taxonomies', 'fictopolis-docs' );
		$this->assertSame( $all, $this->get_menu() );
		$this->assertContains( 'customize.php?autofocus[panel]=fictopolis', wp_list_pluck( $GLOBALS['submenu']['fictopolis'], 2 ) );

		Fictop_Individual_Mode::set_active( true );
		$this->assertSame( array_values( array_diff( $all, array( 'fictopolis-users', 'fictopolis-moderation' ) ) ), $this->get_menu() );
		Fictop_Individual_Mode::set_active( false );

		wp_set_current_user( $this->create_user( 'mod', 'fictopolis_moderator' ) );
		$this->assertSame( array( 'fictopolis', 'fictopolis-stories', 'fictopolis-users', 'fictopolis-moderation' ), $this->get_menu() );
		$this->assertStringNotContainsString( 'maintenance_mode', $this->render( array( 'Fictop_Start_Admin', 'render' ) ) );
	}

	public function test_help_answers_with_links_and_lists_the_shortcodes() {
		$this->set_permalink_structure( '/%postname%/' );
		$html = $this->render( array( 'Fictop_Docs_Admin', 'render_page' ) );
		$this->assertStringContainsString( 'tab=general#fictop-menu"', $html );
		$this->assertStringContainsString( 'page=fictopolis-users"', $html );
		$this->assertStringContainsString( 'tab=recaptcha"', $html );

		// The tabs of the links exist.
		preg_match_all( '/page=fictopolis-settings&#038;tab=([a-z-]+)/', $html, $tabs );
		$this->assertNotEmpty( $tabs[1] );
		foreach ( array_unique( $tabs[1] ) as $tab ) {
			$_GET['tab'] = $tab;
			$this->assertMatchesRegularExpression( '/tab=' . $tab . '" class="nav-tab nav-tab-active"/', $this->render( array( 'Fictop_Admin', 'render_settings_page' ) ) );
		}

		$_GET = array( 'view' => 'shortcodes' );
		$html = $this->render( array( 'Fictop_Docs_Admin', 'render_page' ) );
		$this->assertStringContainsString( '<code>[fic-home]</code>', $html );
		$this->assertSame( substr_count( file_get_contents( FICTOP_PLUGIN_DIR . 'docs/backend/shortcodes.md' ), "\n| [" ), substr_count( $html, '<code>' ) );
		$_GET = array();

		Fictop_Individual_Mode::set_active( true );
		$html = $this->render( array( 'Fictop_Docs_Admin', 'render_page' ) );
		$this->assertStringNotContainsString( 'page=fictopolis-users"', $html );
		$this->assertStringContainsString( 'tab=recaptcha"', $html );
	}

	public function test_first_screen_links_to_the_own_pages() {
		$this->set_permalink_structure( '/%postname%/' );
		Fictop_Templates::create_system_pages();
		Fictop_URL_Manager::get_instance()->flush_cache();
		wp_set_current_user( $this->create_user( 'mod', 'fictopolis_moderator' ) );
		$html = $this->render( array( 'Fictop_Start_Admin', 'render' ) );
		foreach ( array( fictop_get_dashboard_url(), fictop_get_user_profile_url( get_current_user_id() ), fictop_get_create_story_url() ) as $url ) {
			$this->assertNotSame( '', $url );
			$this->assertStringContainsString( 'href="' . esc_url( $url ) . '"', $html );
		}
	}

	public function test_first_screen_closes_the_site() {
		$this->assertStringEndsWith( 'page=fictopolis&updated=true', $this->save_options( 'home', array( 'maintenance_mode' => '1' ) ) );
		$this->assertTrue( Fictop_Settings::get_setting( 'maintenance_mode' ) );
		$this->assertStringContainsString( 'name="fictop_settings[maintenance_mode]" value="0"', $this->render( array( 'Fictop_Start_Admin', 'render' ) ) );

		$this->save_options( 'home', array( 'maintenance_mode' => '0' ) );
		$this->assertFalse( Fictop_Settings::get_setting( 'maintenance_mode' ) );
	}

	public function test_a_tab_only_changes_its_own_options() {
		$before = Fictop_Settings::sanitize_settings( Fictop_Settings::get_default_settings() );
		update_option( 'fictop_settings', $before );

		// Fields of other tabs in the same form are ignored.
		$this->save_options( 'authors', array( 'enable_series' => '1', 'max_series_per_author' => '7', 'cron_hour' => '9' ) );
		$expected = array_merge(
			$before,
			array( 'enable_series' => true, 'max_series_per_author' => 7, 'enable_tags' => false, 'enable_licence' => false, 'enable_coauthors' => false )
		);
		$this->assertEqualSetsWithIndex( $expected, get_option( 'fictop_settings' ) );

		$this->save_options( 'advanced', array( 'cron_hour' => '9' ) );
		$this->assertSame( 9, Fictop_Settings::get_setting( 'cron_hour' ) );
		$this->assertTrue( Fictop_Settings::get_setting( 'enable_series' ) );
	}

	public function test_every_option_of_a_tab_is_in_its_form() {
		foreach ( array_keys( Fictop_Options_Admin::get_tabs() ) as $tab ) {
			$html = $this->render( static function () use ( $tab ) { Fictop_Options_Admin::render( $tab ); } );
			$this->assertStringContainsString( 'name="fictop_tab" value="' . $tab . '"', $html );
			foreach ( wp_list_pluck( Fictop_Options_Admin::get_sections( $tab ), 'options' ) as $options ) {
				foreach ( $options as $key => $option ) {
					$name = isset( $option['fields'] ) ? key( $option['fields'] ) : $key . ( isset( $option['units'] ) ? '_value' : '' );
					$this->assertStringContainsString( "name=\"fictop_settings[$name]\"", $html );
				}
			}
		}
	}

	public function test_individual_use_hides_options_and_keeps_their_values() {
		update_option( 'fictop_recaptcha_site_key', 'a' );
		update_option( 'fictop_recaptcha_secret_key', 'b' );
		$settings = array_merge( Fictop_Settings::get_default_settings(), array( 'enable_coauthors' => true, 'enable_report' => true, 'allow_anonymous_reports' => true, 'enable_comments' => true, 'enable_likes' => true ) );
		update_option( 'fictop_settings', $settings );

		$this->save_options( 'general', array( 'accounts' => 'me' ) );
		$this->assertTrue( Fictop_Individual_Mode::is_active() );
		$this->assertFalse( Fictop_Settings::get_setting( 'enable_comments' ) );
		$this->assertFalse( Fictop_Settings::get_setting( 'enable_likes' ) );

		$this->save_options( 'readers', array( 'enable_comments' => '1' ) );
		$this->save_options( 'authors', array() );
		$this->save_options( 'general', array( 'accounts' => 'added' ) );
		$this->assertFalse( Fictop_Individual_Mode::is_active() );
		foreach ( array( 'enable_comments', 'enable_report', 'allow_anonymous_reports', 'enable_coauthors' ) as $key ) {
			$this->assertTrue( Fictop_Settings::get_setting( $key ), $key );
		}
	}

	public function test_comments_from_visitors_need_the_recaptcha_keys() {
		$this->save_options( 'recaptcha', array( 'fictop_recaptcha_site_key' => 'a', 'fictop_recaptcha_secret_key' => 'b' ) );
		$this->save_options( 'readers', array( 'enable_comments' => '1', 'allow_anonymous_comments' => '1' ) );
		$this->assertTrue( Fictop_Settings::get_setting( 'allow_anonymous_comments' ) );

		$this->save_options( 'recaptcha', array( 'fictop_recaptcha_site_key' => '', 'fictop_recaptcha_secret_key' => 'b' ) );
		$this->assertFalse( Fictop_Settings::get_setting( 'allow_anonymous_comments' ) );
	}

	public function test_only_wordpress_administrators_open_the_registrations() {
		update_option( 'users_can_register', 0 );
		$this->save_options( 'general', array( 'accounts' => 'everyone' ) );
		$this->assertEquals( 0, get_option( 'users_can_register' ) );

		wp_set_current_user( $this->create_user( 'wpadmin', 'administrator' ) );
		$this->save_options( 'general', array( 'accounts' => 'everyone' ) );
		$this->assertEquals( 1, get_option( 'users_can_register' ) );

		// Leaving the individual use also closes registrations that were open before it.
		$this->save_options( 'general', array( 'accounts' => 'me' ) );
		$this->assertSame( 'me', Fictop_Individual_Mode::get_accounts() );
		$this->save_options( 'general', array( 'accounts' => 'added' ) );
		$this->assertSame( 'added', Fictop_Individual_Mode::get_accounts() );
		$this->assertEquals( 0, get_option( 'users_can_register' ) );
	}

	public function test_general_settings_are_saved() {
		$fields = array( 'first_page' => 'wordpress_archive', 'fictop_show_sidebar' => '1', 'fictop_column_side' => 'left', 'featured_mode' => 'both', 'featured_max_count' => '9', 'enable_share' => '1', 'hiatus_threshold_value' => '6', 'hiatus_threshold_unit' => 'weeks', 'maintenance_mode' => '1' );
		$this->assertStringEndsWith( '&tab=general&updated=true', $this->save_options( 'general', $fields ) );
		$this->assertSame( array( '1', '0', 'left' ), array( get_option( 'fictop_show_sidebar' ), get_option( 'fictop_show_breadcrumbs' ), Fictop_Columns::get_side() ) );
		$this->assertSame( 'wordpress_archive', get_option( 'fictop_homepage_source' ) );
		$this->assertSame( array( 'both', 9 ), array( Fictop_Settings::get_setting( 'featured_mode' ), Fictop_Settings::get_setting( 'featured_max_count' ) ) );
		$this->assertSame( array( true, false, 6, 'weeks' ), array_map( array( 'Fictop_Settings', 'get_setting' ), array( 'enable_share', 'enable_image_uploads', 'hiatus_threshold_value', 'hiatus_threshold_unit' ) ) );
		$this->assertFalse( Fictop_Settings::get_setting( 'maintenance_mode' ) );

		// The box to use the blocks wins over the page that opens first.
		$page_id = self::factory()->post->create( array( 'post_type' => 'page', 'post_content' => 'Mine' ) );
		update_option( 'fictop_system_page_ids', array( 'main' => $page_id ) );
		$this->save_options( 'general', array( 'use_home_blocks' => '1', 'fictop_column_side' => 'middle' ) + $fields );
		$this->assertStringContainsString( '[fic-home]', get_post( $page_id )->post_content );
		$this->assertSame( 'fictopolis_page', get_option( 'fictop_homepage_source' ) );
		$this->assertSame( 'left', Fictop_Columns::get_side() );
	}

	/**
	 * Send the form with the addresses.
	 */
	private function save_addresses( $slugs, $use_folder = true ) {
		$_REQUEST['fictop_url_config_nonce'] = wp_create_nonce( 'fictop_save_url_config' );
		return $this->send_form( array( 'Fictop_URL_Config', 'save' ), array( 'fictop_slugs' => $slugs ) + ( $use_folder ? array( 'fictop_use_base_slug' => '1' ) : array() ) );
	}

	public function test_addresses_are_saved_together() {
		$this->assertStringEndsWith( '&updated=true', $this->save_addresses( array( 'base' => 'Arquivo', 'story_path' => 'Histórias', 'chapter' => 'parte', 'dashboard' => 'painel', 'members' => 'pessoas', 'login' => 'entrar' ) ) );
		$slugs = Fictop_URL_Schema::get_current_slugs();
		$this->assertSame( array( 'arquivo', 'historias', 'parte', 'painel', 'pessoas', 'entrar', 'series' ), array( $slugs['base'], $slugs['story_path'], $slugs['chapter'], $slugs['dashboard'], $slugs['members'], $slugs['login'], $slugs['series'] ) );

		$page_ids = get_option( 'fictop_system_page_ids' );
		$this->assertSame( 'arquivo', get_post( $page_ids['main'] )->post_name );
		$this->assertSame( 'historias', get_post( $page_ids['stories'] )->post_name );
		$this->assertSame( 'entrar', get_post( $page_ids['login'] )->post_name );
		$this->assertStringEndsWith( '/arquivo/historias/x/', untrailingslashit( Fictop_Redirects::get_new_url( '/fanfiction/stories/x/' ) ) . '/' );

		$this->save_addresses( array(), false );
		$this->assertSame( '', get_option( 'fictop_base_slug' ) );
		$this->assertSame( 0, get_post( $page_ids['login'] )->post_parent );
		$this->assertSame( 'pessoas', get_option( 'fictop_members_slug' ) );
	}

	public function test_wrong_addresses_change_nothing_and_stay_in_the_form() {
		$before = Fictop_URL_Schema::get_current_slugs();
		$this->save_addresses( array( 'series' => 'stories', 'chapter' => '', 'members' => 'feed', 'login' => 'entrar' ) );
		$this->assertSame( $before, Fictop_URL_Schema::get_current_slugs() );

		$html = $this->render( array( 'Fictop_URL_Config', 'render' ) );
		$this->assertSame( 3, substr_count( $html, '<p>' ) - substr_count( $this->render( array( 'Fictop_URL_Config', 'render' ) ), '<p>' ) - 1 );
		$this->assertStringContainsString( 'value="entrar"', $html );
	}

	public function test_first_page_is_chosen_in_the_appearance() {
		$page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$draft   = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'draft' ) );
		foreach ( array( 'stories', "page:$page_id", "page:$draft", 'other', 'wordpress_archive', 'fictopolis_page' ) as $value ) {
			list( $choice, $chosen_page ) = array_pad( explode( ':', $value ), 2, 0 );
			Fictop_URL_Config::save_first_page( $choice, (int) $chosen_page );
			$html     = $this->render( array( 'Fictop_URL_Config', 'render_first_page_choice' ) );
			$expected = in_array( $value, array( "page:$page_id", "page:$draft", 'other' ), true ) ? 'page' : $value;
			$this->assertMatchesRegularExpression( '/value="' . $expected . '"\s+checked/', $html );
			if ( 'page' === $expected ) {
				$this->assertMatchesRegularExpression( '/value="' . $page_id . '"\s+selected/', $html );
			}
		}
	}

	/**
	 * Create the pages, as the wizard does.
	 */
	private function create_pages() {
		$this->set_permalink_structure( '/%postname%/' );
		update_option( 'fictop_wizard_completed', true );
		Fictop_Templates::create_system_pages();
		return get_option( 'fictop_system_page_ids' );
	}

	/**
	 * Press "Fix" or "Repair".
	 */
	private function repair( $page = '' ) {
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'fictop_repair_site' );
		return $this->send_form( array( 'Fictop_Health', 'handle_repair' ), '' === $page ? array() : array( 'fictop_page' => $page ) );
	}

	public function test_first_screen_says_that_everything_works() {
		$this->create_pages();
		$this->assertSame( array(), Fictop_Health::get_problems() );
		$this->assertStringContainsString( 'fictop-panel--good', $this->render( array( 'Fictop_Start_Admin', 'render' ) ) );
		$this->assertSame( '', $this->render( array( 'Fictop_Health', 'show_notice' ) ) );

		wp_set_current_user( $this->create_user( 'helper', 'fictopolis_moderator' ) );
		$this->assertStringNotContainsString( 'fictop-panel--good', $this->render( array( 'Fictop_Start_Admin', 'render' ) ) );
	}

	public function test_missing_pages_and_the_first_page_are_repaired() {
		update_option( 'fictop_use_base_slug', 0 );
		$page_ids = $this->create_pages();
		wp_delete_post( $page_ids['login'], true );
		wp_trash_post( $page_ids['stories'] );
		wp_update_post( array( 'ID' => $page_ids['register'], 'post_title' => 'Join us' ) );
		wp_update_post( array( 'ID' => $page_ids['error'], 'post_status' => 'draft' ) );
		update_option( 'show_on_front', 'posts' );

		$this->assertSame( array( '3 pages of the plugin are missing', 'The site opens another page first' ), wp_list_pluck( Fictop_Health::get_problems(), 'label' ) );
		$this->assertStringContainsString( 'page=fictopolis"', $this->render( array( 'Fictop_Health', 'show_notice' ) ) );
		$this->assertSame( 1, substr_count( Fictop_Log_Admin::get_technical_data(), 'The site opens another page first' ) );

		set_transient( Fictop_Cache::BASE_PREFIX . 'old', 'old', HOUR_IN_SECONDS );
		$this->assertStringContainsString( 'object_cache: no', Fictop_Log_Admin::get_technical_data() );

		$this->assertStringEndsWith( '&repaired=1', $this->repair() );
		$this->assertFalse( get_transient( Fictop_Cache::BASE_PREFIX . 'old' ) );
		$this->assertSame( array(), Fictop_Health::get_problems() );
		$this->assertSame( $page_ids['error'], get_option( 'fictop_system_page_ids' )['error'] );
		$this->assertSame( 'Join us', get_the_title( $page_ids['register'] ) );
		$this->assertNotFalse( wp_next_scheduled( Fictop_Cron_Cleanup::CLEANUP_HOOK ) );
	}

	public function test_the_text_of_a_page_only_changes_when_asked() {
		$page_ids = $this->create_pages();
		wp_update_post( array( 'ID' => $page_ids['login'], 'post_content' => 'Welcome' ) );
		wp_update_post( array( 'ID' => $page_ids['register'], 'post_content' => 'Hello [fic-register-form]' ) );
		$this->assertSame( array( 'login' ), wp_list_pluck( Fictop_Health::get_problems(), 'page' ) );

		$this->repair();
		$this->assertSame( 'Welcome', get_post_field( 'post_content', $page_ids['login'] ) );

		$this->repair( 'register' );
		$this->assertSame( 'Hello [fic-register-form]', get_post_field( 'post_content', $page_ids['register'] ) );

		$this->repair( 'login' );
		$this->assertStringContainsString( '[fic-login-form]', get_post_field( 'post_content', $page_ids['login'] ) );
		$this->assertSame( array(), Fictop_Health::get_problems() );
	}

	public function test_only_emails_that_never_went_out_are_shown() {
		$this->create_pages();
		$ana = $this->create_user( 'ana' );
		$rui = $this->create_user( 'rui' );
		Fictop_Email_Sender::log_email( $ana, 'new_chapter', 'failed' );
		Fictop_Email_Sender::log_email( $ana, 'new_chapter', 'success' );
		Fictop_Email_Sender::log_email( $rui, 'new_chapter', 'failed', 'wp_mail() returned false' );
		Fictop_Email_Sender::log_email( $rui, 'new_chapter', 'failed', 'wp_mail() returned false' );
		$log   = get_option( Fictop_Email_Sender::LOG_OPTION );
		$log[] = array( 'timestamp' => current_time( 'timestamp' ) - MONTH_IN_SECONDS, 'notification_type' => 'new_story' ) + $log[0];
		update_option( Fictop_Email_Sender::LOG_OPTION, $log );

		$html = $this->render( array( 'Fictop_Emails_Admin', 'render' ) );
		$this->assertStringContainsString( '1 email did not go out', $html );
		$this->assertStringContainsString( 'To: ' . get_userdata( $rui )->display_name, $html );
		$this->assertStringNotContainsString( 'wp_mail', $html );

		// The first screen tells it, but the other screens of WordPress do not.
		$this->assertStringContainsString( '1 email did not go out', $this->render( array( 'Fictop_Start_Admin', 'render' ) ) );
		$this->assertSame( '', $this->render( array( 'Fictop_Health', 'show_notice' ) ) );
	}

	public function test_the_log_file_has_everything_except_secrets() {
		update_option( 'fictop_recaptcha_secret_key', 'top-secret' );
		Fictop_Email_Sender::log_email( get_current_user_id(), 'new_chapter', 'failed', 'wp_mail() returned false' );
		Fictop_Security::log_security_event( 'invalid_nonce', array( 'action' => 'fictop_like' ) );

		$text = Fictop_Log_Admin::get_file_text();
		$this->assertStringContainsString( 'boss | invalid_nonce | {"action":"fictop_like"}', $text );
		$this->assertStringContainsString( 'boss | new_chapter | failed | wp_mail() returned false', $text );
		$this->assertStringContainsString( 'WordPress: ' . get_bloginfo( 'version' ), $text );
		$this->assertStringNotContainsString( 'top-secret', $text );
	}
}
