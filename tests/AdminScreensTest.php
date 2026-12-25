<?php
/**
 * Admin screens: content permission, filters of the users list and email templates.
 */
class AdminScreensTest extends Fictop_Test_Case {

	public static function set_up_before_class() {
		parent::set_up_before_class();

		// The plugin loads these files only in the admin area.
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		foreach ( array( 'class-fictop-users-admin.php', 'class-fictop-taxonomies-admin.php', 'admin/class-fictop-warnings-admin.php' ) as $file ) {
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
	 * Send the form of Taxonomies > General.
	 */
	private function save_taxonomy_settings( $fields ) {
		$_POST = $fields + array( 'fictop_save_taxonomy_settings_nonce' => wp_create_nonce( 'fictop_save_taxonomy_settings' ) );
		$stop  = static function () {
			throw new RuntimeException( 'redirect' );
		};
		add_filter( 'wp_redirect', $stop );
		try {
			Fictop_Taxonomies_Admin::save_taxonomy_settings();
		} catch ( RuntimeException $e ) {
			$this->assertSame( 'redirect', $e->getMessage() );
		}
		remove_filter( 'wp_redirect', $stop );
	}

	/**
	 * Get the logins that the users list shows with a story filter, and the total.
	 */
	private function filter_by_stories( $filter ) {
		$_GET['story_count_filter'] = $filter;
		$table                      = new Fictop_Users_List_Table();
		$table->prepare_items();

		return array( wp_list_pluck( $table->items, 'user_login' ), $table->get_pagination_arg( 'total_items' ) );
	}

	public function test_sexual_content_is_allowed_in_the_taxonomies() {
		$this->save_taxonomy_settings( array( 'enable_warnings' => '1' ) );
		$this->assertFalse( Fictop_Settings::get_setting( 'allow_sexual_content' ) );
		$this->assertFalse( Fictop_Settings::get_setting( 'allow_pornographic_content' ) );

		$this->save_taxonomy_settings( array( 'enable_warnings' => '1', 'allow_sexual_content' => '1' ) );
		$this->assertTrue( Fictop_Settings::get_setting( 'allow_sexual_content' ) );
		$this->assertFalse( Fictop_Settings::get_setting( 'allow_pornographic_content' ) );

		// The browser does not send the disabled box of sexual content.
		$this->save_taxonomy_settings( array( 'enable_warnings' => '1', 'allow_pornographic_content' => '1' ) );
		$this->assertTrue( Fictop_Settings::get_setting( 'allow_sexual_content' ) );
		$this->assertTrue( Fictop_Settings::get_setting( 'allow_pornographic_content' ) );
	}

	public function test_warnings_link_to_the_page_with_the_permission() {
		$link = 'page=fictopolis-taxonomies&#038;tab=general#fictop-content-permission-row';
		$this->assertStringContainsString( $link, $this->render( array( 'Fictop_Warnings_Admin', 'render' ) ) );

		$_GET['tab'] = 'general';
		$html        = $this->render( array( 'Fictop_Taxonomies_Admin', 'render' ) );
		$this->assertStringContainsString( 'id="fictop-content-permission-row"', $html );
		$this->assertStringContainsString( 'name="allow_sexual_content"', $html );
		$this->assertStringContainsString( 'name="allow_pornographic_content"', $html );
	}

	public function test_users_are_filtered_by_number_of_stories() {
		$this->create_story( $this->create_user( 'one', 'fictopolis_author' ) );
		$this->create_story( $this->create_user( 'draft', 'fictopolis_author' ), 'Draft', 'draft' );
		$many = $this->create_user( 'many', 'fictopolis_author' );
		for ( $i = 0; $i < 6; $i++ ) {
			$this->create_story( $many, "Story $i" );
		}

		list( $everyone, $total ) = $this->filter_by_stories( '' );
		$this->assertContains( 'one', $everyone );

		list( $none, $total_none ) = $this->filter_by_stories( '0' );
		$this->assertContains( 'draft', $none );
		$this->assertContains( 'boss', $none );
		$this->assertNotContains( 'one', $none );
		$this->assertNotContains( 'many', $none );
		$this->assertSame( $total - 2, $total_none );

		$this->assertSame( array( array( 'one' ), 1 ), $this->filter_by_stories( '1-5' ) );
		$this->assertSame( array( array( 'many' ), 1 ), $this->filter_by_stories( '6-10' ) );
		$this->assertSame( array( array(), 0 ), $this->filter_by_stories( '11+' ) );
	}

	public function test_email_templates_explain_the_variables_with_a_real_one() {
		$html = $this->render( array( 'Fictop_Settings', 'render_email_templates_tab' ) );
		$this->assertStringNotContainsString( 'double_braces', $html );
		$this->assertStringContainsString( 'such as {{story_title}}', $html );
	}
}
