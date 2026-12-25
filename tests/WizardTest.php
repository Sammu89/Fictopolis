<?php
/**
 * The setup wizard completes one stage per request.
 */
class WizardTest extends Fictop_Test_Case {

	/**
	 * @var Fictop_Wizard
	 */
	private $wizard;

	public function set_up() {
		parent::set_up();

		require_once FICTOP_INCLUDES_DIR . 'class-fictop-wizard.php';
		$this->wizard = Fictop_Wizard::get_instance();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->set_permalink_structure( '/%postname%/' );
		delete_option( 'fictop_wizard_completed' );
	}

	/**
	 * Request one completion stage and return the answer.
	 */
	private function request_stage( $stage ) {
		$_POST = array(
			'nonce' => wp_create_nonce( 'fictop_wizard_nonce' ),
			'stage' => $stage,
		);
		$die   = function () {
			return function () {
				throw new WPDieException();
			};
		};
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $die );

		ob_start();
		try {
			$this->wizard->ajax_complete_wizard();
		} catch ( WPDieException $e ) {
			unset( $e );
		}
		$output = ob_get_clean();

		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', $die );
		$_POST = array();

		// The exception that stands for the end of the request can add a second answer.
		return json_decode( strtok( str_replace( '}{"success"', "}\n{\"success\"", $output ), "\n" ), true );
	}

	private function save_draft( $samples ) {
		update_option(
			'fictop_wizard_draft',
			array(
				'step_1' => array(
					'main_page_mode'     => 'custom_homepage',
					'homepage_source'    => 'fictopolis_page',
					'homepage_source_id' => 0,
				),
				'step_2' => array(
					'use_base_slug' => 1,
					'slugs'         => Fictop_URL_Schema::from_form( array( 'base' => 'archive', 'story_path' => 'tales', 'login' => 'enter', 'chapter' => 'part', 'members' => 'people' ) ),
				),
				'step_4' => array(
					'genre_terms'    => array( 'Adventure' ),
					'status_terms'   => array( 'Ongoing' ),
					'create_samples' => $samples,
				),
			)
		);
	}

	private function count_stories() {
		return count(
			get_posts(
				array(
					'post_type'   => 'fictopolis_story',
					'post_status' => 'any',
					'numberposts' => -1,
				)
			)
		);
	}

	public function test_the_stages_complete_the_setup() {
		$this->save_draft( 1 );

		foreach ( array( 'settings', 'classification', 'pages', 'terms', 'roles', 'samples' ) as $stage ) {
			$this->assertSame( array( 'success' => true ), $this->request_stage( $stage ), $stage );
			$this->assertFalse( get_option( 'fictop_wizard_completed' ), $stage );
		}
		$answer = $this->request_stage( 'finish' );

		$this->assertTrue( $answer['success'] );
		$this->assertStringEndsWith( 'page=fictopolis', $answer['data']['redirect_url'] );
		$this->assertTrue( (bool) get_option( 'fictop_wizard_completed' ) );
		$this->assertSame( 'archive', get_option( 'fictop_base_slug' ) );
		$this->assertSame( array( 'archive', 'tales', 'part', 'people', 'enter' ), array_values( array_intersect_key( Fictop_URL_Schema::get_current_slugs(), array_flip( array( 'base', 'story_path', 'chapter', 'members', 'login' ) ) ) ) );
		$this->assertSame( 3, $this->count_stories() );
	}

	public function test_the_chosen_menu_receives_the_fictopolis_items_once() {
		$menu_id = wp_create_nav_menu( 'Main' );
		$this->save_draft( 0 );
		$draft                      = get_option( 'fictop_wizard_draft' );
		$draft['step_1']['menu_id'] = $menu_id;
		update_option( 'fictop_wizard_draft', $draft );

		$this->request_stage( 'settings' );
		$this->assertSame( array( 'success' => true ), $this->request_stage( 'pages' ) );
		$this->assertSame( array( 'success' => true ), $this->request_stage( 'pages' ) );

		$this->assertCount( 1, wp_list_filter( wp_get_nav_menu_items( $menu_id ), array( 'title' => 'Fanfiction' ) ) );
	}

	public function test_a_repeated_stage_does_not_repeat_the_sample_stories() {
		$this->save_draft( 1 );
		$this->request_stage( 'settings' );
		$this->request_stage( 'terms' );
		$this->request_stage( 'samples' );
		$stories = $this->count_stories();
		$this->request_stage( 'samples' );

		$this->assertSame( 3, $stories );
		$this->assertSame( 3, $this->count_stories() );
	}

	public function test_sample_stories_are_only_a_stage_when_requested() {
		$this->save_draft( 0 );

		$this->assertFalse( $this->request_stage( 'samples' )['success'] );
		$this->assertFalse( $this->request_stage( '' )['success'] );
		$this->assertSame( 0, $this->count_stories() );
	}

	public function test_all_fandoms_are_imported() {
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->prefix}fictop_fandoms" );
		$names = json_decode( file_get_contents( FICTOP_PLUGIN_DIR . 'database/fandoms.json' ), true );

		$inserted = Fictop_Fandoms::import_from_json();

		$this->assertSame( array_sum( array_map( 'count', $names ) ), $inserted );
		$this->assertSame( $inserted, (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_fandoms" ) );
	}
}
