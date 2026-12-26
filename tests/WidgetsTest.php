<?php
/**
 * Widgets of the columns.
 */

class WidgetsTest extends Fictop_Test_Case {

	private $author_id;
	private $reader_id;
	private $stories = array();

	public function set_up() {
		parent::set_up();
		$this->author_id = $this->create_user( 'author', 'fictopolis_author' );
		$this->reader_id = $this->create_user( 'reader', 'fictopolis_reader' );
		foreach ( array( 'Night Train' => 5, 'Slow Boat' => 9 ) as $title => $views ) {
			$story_id = $this->create_story( $this->author_id, $title );
			$this->create_chapter( $story_id, 1 );
			$this->create_chapter( $story_id, 2 );
			Fictop_Search_Index::update_index( $story_id );
			$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->prefix . 'fictop_story_search_index', array( 'view_count' => $views ), array( 'story_id' => $story_id ) );
			$this->stories[ $title ] = $story_id;
		}
		wp_set_current_user( 0 );
	}

	private function render( $name, $settings = array() ) {
		$class = Fictop_Widgets::WIDGETS[ 'fictop_widget_' . $name ];
		$args  = array_fill_keys( array( 'before_widget', 'after_widget', 'before_title', 'after_title' ), '' );
		ob_start();
		( new $class() )->widget( $args, $settings );
		return ob_get_clean();
	}

	public function test_all_the_widgets_are_registered_and_have_a_form() {
		global $wp_widget_factory;
		foreach ( Fictop_Widgets::WIDGETS as $id => $class ) {
			$this->assertArrayHasKey( $class, $wp_widget_factory->widgets );
			$widget = $wp_widget_factory->widgets[ $class ];
			$this->assertSame( $id, $widget->id_base );
			ob_start();
			$widget->form( array() );
			$this->assertStringContainsString( '<label', ob_get_clean(), $id );
		}
	}

	public function test_settings_keep_only_known_values() {
		$widget = new Fictop_Widget_Top_Stories();
		$this->assertSame(
			array(
				'title' => 'Top',
				'order' => 'view_count',
				'count' => 20,
			),
			$widget->update( array( 'title' => '<b>Top</b>', 'order' => 'post_password', 'count' => '900', 'other' => 1 ), array() )
		);
		$this->assertSame( 'follow_count', $widget->sanitize( array( 'order' => 'follow_count' ) )['order'] );
	}

	public function test_top_stories_go_from_the_most_read() {
		$html = $this->render( 'top_stories' );
		$this->assertStringStartsWith( 'Most read', $html );
		$this->assertLessThan( strpos( $html, 'Night Train' ), strpos( $html, 'Slow Boat' ) );
		$this->assertSame( '', $this->render( 'top_stories', array( 'order' => 'comment_count' ) ), 'Without comments it hides.' );
	}

	public function test_the_last_story_rated_goes_first() {
		global $wpdb;
		$this->assertSame( '', $this->render( 'rated_stories' ), 'Without ratings it hides.' );
		wp_set_current_user( $this->reader_id );
		foreach ( array( 'Night Train' => 'INTERVAL 2 DAY', 'Slow Boat' => 'INTERVAL 1 HOUR' ) as $title => $age ) {
			$chapters = Fictop_Shortcodes_Navigation::get_story_chapters( $this->stories[ $title ] );
			$this->assertNotWPError( Fictop_Interactions::record_rating( $chapters[0]->ID, 4, $this->reader_id ) );
			$wpdb->query( "UPDATE {$wpdb->prefix}fictop_interactions SET updated_at = NOW() - {$age} WHERE chapter_id = {$chapters[0]->ID} AND interaction_type = 'rating'" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		Fictop_Cache::clear_all();
		$html = $this->render( 'rated_stories' );
		$this->assertStringContainsString( 'Night Train', $html );
		$this->assertLessThan( strpos( $html, 'Night Train' ), strpos( $html, 'Slow Boat' ) );
		$this->assertStringContainsString( '★ 4.0', $html );
	}

	public function test_blocked_and_hidden_stories_do_not_show() {
		$this->assertStringContainsString( 'Slow Boat', $this->render( 'recent_stories' ) );
		update_post_meta( $this->stories['Slow Boat'], '_fictop_story_blocked', 1 );
		$this->assertStringNotContainsString( 'Slow Boat', $this->render( 'recent_stories' ), 'Also when the list is cached.' );
		$this->set_status( $this->stories['Night Train'], 'draft' );
		$this->assertSame( '', $this->render( 'recent_stories' ) );
	}

	public function test_personal_widgets_only_show_to_their_person() {
		$this->assertSame( '', $this->render( 'my_stories' ) );
		$this->assertSame( '', $this->render( 'my_readings' ) );
		$this->assertStringContainsString( 'Log In', $this->render( 'reader_panel' ) );

		wp_set_current_user( $this->author_id );
		$this->assertStringContainsString( 'Night Train', $this->render( 'my_stories' ) );

		wp_set_current_user( $this->reader_id );
		$this->assertSame( '', $this->render( 'my_stories' ) );
		$chapters = Fictop_Shortcodes_Navigation::get_story_chapters( $this->stories['Night Train'] );
		$GLOBALS['wpdb']->insert(
			$GLOBALS['wpdb']->prefix . 'fictop_interactions',
			array(
				'user_id'          => $this->reader_id,
				'chapter_id'       => $chapters[0]->ID,
				'interaction_type' => 'read',
			)
		);
		$this->assertStringContainsString( '<dd>1</dd>', $this->render( 'my_readings' ) );
		$this->assertStringContainsString( 'Continue at Chapter 2', $this->render( 'reader_panel' ) );
		set_query_var( 'fictop_page', 'dashboard' );
		$this->assertSame( '', $this->render( 'reader_panel' ), 'The dashboard already shows it.' );

		$this->go_to( get_permalink( $chapters[1] ) );
		$GLOBALS['post'] = $chapters[1];
		$html            = $this->render( 'chapters' );
		$this->assertStringContainsString( '<small>already read</small>', $html );
		$this->assertStringContainsString( '<small>you are here</small>', $html );
	}

	public function test_story_widgets_leave_the_open_story_out() {
		$this->assertSame( '', $this->render( 'same_author' ) . $this->render( 'similar_stories' ) . $this->render( 'chapters' ), 'They only show on a story.' );

		$GLOBALS['post'] = get_post( $this->stories['Night Train'] );
		$html            = $this->render( 'same_author' );
		$this->assertStringContainsString( 'Slow Boat', $html );
		$this->assertStringNotContainsString( 'Night Train', $html );
		$this->assertSame( '', $this->render( 'similar_stories' ), 'The stories of the same author have their own widget.' );

		wp_update_post(
			array(
				'ID'          => $this->stories['Slow Boat'],
				'post_author' => $this->reader_id,
			)
		);
		Fictop_Search_Index::update_index( $this->stories['Slow Boat'] );
		Fictop_Cache::clear_all();
		wp_cache_flush();
		$html = $this->render( 'similar_stories' );
		$this->assertStringContainsString( 'Slow Boat', $html );
		$this->assertStringNotContainsString( 'Night Train', $html );
	}

	public function test_first_widgets_only_go_to_empty_columns_and_once() {
		$general = Fictop_Columns::AREAS['general'];
		wp_set_sidebars_widgets( array( $general => array( 'search-2' ) ) );
		delete_option( Fictop_Widgets::DEFAULTS_OPTION );
		Fictop_Widgets::add_defaults();
		$this->assertSame( array( 'search-2' ), wp_get_sidebars_widgets()[ $general ] );

		wp_set_sidebars_widgets( array() );
		Fictop_Widgets::add_defaults();
		$this->assertArrayNotHasKey( $general, array_filter( wp_get_sidebars_widgets() ), 'It only happens once.' );

		delete_option( Fictop_Widgets::DEFAULTS_OPTION );
		Fictop_Widgets::add_defaults();
		$areas = wp_get_sidebars_widgets();
		$this->assertCount( 2, $areas[ $general ] );
		$this->assertCount( 3, $areas[ Fictop_Columns::AREAS['story'] ] );
		$this->assertEmpty( isset( $areas[ Fictop_Columns::AREAS['chapter'] ] ) ? $areas[ Fictop_Columns::AREAS['chapter'] ] : array() );
	}
}
