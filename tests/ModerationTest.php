<?php
/**
 * What moderators can and cannot do.
 */

class ModerationTest extends Fictop_Test_Case {

	private $moderator;
	private $author;

	public static function set_up_before_class() {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		foreach ( array( 'admin', 'stories-table', 'moderation', 'moderation-table', 'blocks-table', 'messages-table', 'users-admin', 'url-config' ) as $file ) {
			require_once FICTOP_INCLUDES_DIR . "class-fictop-$file.php";
		}
		require_once FICTOP_INCLUDES_DIR . 'admin/class-fictop-export-import-admin.php';
	}

	public function set_up() {
		parent::set_up();
		$this->moderator = $this->create_user( 'moderator', 'fictopolis_moderator' );
		$this->author    = $this->create_user( 'author', 'fictopolis_author' );
		wp_set_current_user( $this->moderator );
	}

	public function tear_down() {
		$_POST    = array();
		$_GET     = array();
		$_REQUEST = array();
		unset( $GLOBALS['pagenow'] );
		parent::tear_down();
	}

	/**
	 * Call an AJAX handler and get its answer.
	 */
	private function ajax( $callback, $data ) {
		$_POST    = $data;
		$_REQUEST = $data;
		$stop     = static function () {
			return static function () {
				throw new WPDieException( 'stop' );
			};
		};
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $stop );
		ob_start();
		try {
			call_user_func( $callback );
		} catch ( WPDieException $e ) {
			unset( $e );
		}
		$answer = json_decode( ob_get_clean(), true );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', $stop );

		return $answer;
	}

	private function user_action( $action, $user_id, $data = array() ) {
		return $this->ajax(
			array( 'Fictop_Users_Admin', "ajax_{$action}_user" ),
			$data + array(
				'user_id' => $user_id,
				'nonce'   => wp_create_nonce( 'fictop_user_action_' . $user_id ),
			)
		);
	}

	private function change_role( $user_id, $change ) {
		$data = array( 'user_id' => $user_id, 'change' => $change, 'nonce' => wp_create_nonce( 'fictop_user_action_' . $user_id ) );

		return $this->ajax( array( 'Fictop_Users_Admin', 'ajax_change_role' ), $data )['success'];
	}

	private function get_log_actions() {
		return wp_list_pluck( Fictop_Moderation_Log::get_logs(), 'action' );
	}

	public function test_moderators_manage_stories_but_not_the_site() {
		$page_id  = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$story_id = $this->create_story( $this->author );

		$this->assertTrue( current_user_can( 'edit_post', $story_id ) );
		$this->assertTrue( current_user_can( 'edit_post', $this->create_chapter( $story_id ) ) );
		$this->assertTrue( current_user_can( 'moderate_fictopolis' ) );
		foreach ( array( 'edit_posts', 'edit_others_posts', 'edit_pages', 'upload_files', 'unfiltered_html', 'moderate_comments', 'manage_categories', 'manage_fictopolis_settings', 'manage_options' ) as $capability ) {
			$this->assertFalse( current_user_can( $capability ), $capability );
		}
		$this->assertFalse( current_user_can( 'edit_post', $page_id ) );

		// Only administrators delete, but moderators delete their own stories, as any author.
		$this->assertFalse( current_user_can( 'delete_post', $story_id ) );
		$this->assertTrue( current_user_can( 'delete_post', $this->create_story( $this->moderator ) ) );
		fictop_block_story( $story_id, 'spam', $this->moderator );
		$this->assertFalse( current_user_can( 'delete_post', $story_id ) );
		wp_set_current_user( $this->create_user( 'boss', 'fictopolis_admin' ) );
		$this->assertTrue( current_user_can( 'delete_post', $story_id ) );
	}

	public function test_plugin_admins_manage_the_plugin_but_not_the_site() {
		$page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$term_id = self::factory()->term->create( array( 'taxonomy' => 'fictopolis_genre' ) );
		$tabs    = array(
			'render_settings_page' => array( 'general', 'readers', 'authors', 'emails', 'recaptcha', 'import-export', 'advanced', 'addresses', 'logs' ),
		);

		wp_set_current_user( $this->create_user( 'boss', 'fictopolis_admin' ) );
		foreach ( array( 'edit_posts', 'edit_others_posts', 'edit_pages', 'upload_files', 'unfiltered_html', 'moderate_comments', 'manage_categories', 'manage_options' ) as $capability ) {
			$this->assertFalse( current_user_can( $capability ), $capability );
		}
		$this->assertFalse( current_user_can( 'edit_post', $page_id ) );
		$this->assertTrue( current_user_can( 'edit_term', $term_id ) );

		foreach ( $tabs as $render => $names ) {
			foreach ( $names as $name ) {
				$_GET['tab'] = $name;
				ob_start();
				Fictop_Admin::$render();
				$html = ob_get_clean();
				$this->assertStringContainsString( 'nav-tab-active', $html, $name );
				$this->assertStringNotContainsString( 'fictop_delete_data', $html, 'Only WordPress administrators delete all the data.' );
				$this->assertStringNotContainsString( 'fictop-setup-wizard', $html );
			}
		}

		$_POST['fictop_delete_data_nonce'] = wp_create_nonce( 'fictop_delete_data_nonce' );
		try {
			Fictop_Settings::handle_delete_data();
			$this->fail( 'A plugin administrator deleted all the data.' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'sufficient permissions', $e->getMessage() );
		}
	}

	public function test_moderators_and_editors_cannot_open_the_settings() {
		$term_id = self::factory()->term->create( array( 'taxonomy' => 'fictopolis_genre' ) );
		foreach ( array( $this->moderator, $this->create_user( 'editor', 'editor' ) ) as $user_id ) {
			wp_set_current_user( $user_id );
			$this->assertFalse( current_user_can( 'edit_term', $term_id ) );
			try {
				Fictop_Admin::render_settings_page();
				$this->fail( 'The settings opened.' );
			} catch ( WPDieException $e ) {
				$this->assertStringContainsString( 'sufficient permissions', $e->getMessage() );
			}
		}
	}

	public function test_update_changes_the_roles_of_an_existing_site() {
		get_role( 'fictopolis_moderator' )->add_cap( 'edit_others_posts' );
		get_role( 'fictopolis_admin' )->add_cap( 'edit_others_posts' );
		$chosen = get_userdata( $this->create_user( 'chosen' ) );
		$chosen->add_cap( 'manage_fictopolis' );
		$chosen->add_cap( 'moderate_fictopolis' );

		update_option( Fictop_Database_Setup::VERSION_OPTION, '2.17.0' );
		$migrate = new ReflectionMethod( Fictop_Database_Setup::class, 'maybe_run_migrations' );
		$migrate->setAccessible( true );
		$migrate->invoke( null );

		$this->assertFalse( get_role( 'fictopolis_moderator' )->has_cap( 'edit_others_posts' ) );
		$this->assertTrue( get_role( 'fictopolis_moderator' )->has_cap( 'moderate_fictopolis' ) );
		$this->assertFalse( get_role( 'fictopolis_admin' )->has_cap( 'edit_others_posts' ) );
		$this->assertTrue( get_role( 'fictopolis_admin' )->has_cap( 'manage_fictopolis_settings' ) );
		$this->assertSame( 'Fictopolis Admin', wp_roles()->role_names['fictopolis_admin'] );
		$this->assertSame( array( 'subscriber', 'fictopolis_admin' ), array_values( get_userdata( $chosen->ID )->roles ) );
		$this->assertArrayNotHasKey( 'moderate_fictopolis', get_userdata( $chosen->ID )->caps );
		$this->assertSame( array( 'fictopolis_author' ), get_userdata( $this->author )->roles );
	}

	public function test_moderators_cannot_appoint_moderators() {
		$user_id = $this->create_user( 'reader' );

		$this->assertFalse( $this->change_role( $user_id, 'moderator' ) );
		$this->assertSame( array( 'subscriber' ), get_userdata( $user_id )->roles );
		$this->assertSame( array( 'ban' ), Fictop_Users_Admin::get_actions( get_userdata( $user_id ) ) );

		wp_set_current_user( $this->create_user( 'boss', 'fictopolis_admin' ) );
		$this->assertTrue( $this->change_role( $user_id, 'moderator' ) );
	}

	public function test_roles_are_given_and_taken_without_touching_the_ones_of_the_site() {
		get_userdata( $this->author )->add_role( 'contributor' );
		$story_id = $this->create_story( $this->author );
		$this->create_chapter( $story_id );
		$this->set_status( $story_id, 'publish' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		foreach ( array( 'moderator' => 'fictopolis_moderator', 'admin' => 'fictopolis_admin', 'remove' => 'fictopolis_author' ) as $change => $role ) {
			$this->assertTrue( $this->change_role( $this->author, $change ), $change );
			$this->assertEqualSets( array( 'contributor', $role ), get_userdata( $this->author )->roles );
		}
		// There is no role left to take away, and nobody changes their own role.
		$this->assertFalse( $this->change_role( $this->author, 'remove' ) );
		$this->assertFalse( $this->change_role( get_current_user_id(), 'remove' ) );

		$this->user_action( 'ban', $this->author );
		$this->assertFalse( $this->change_role( $this->author, 'admin' ) );
		$this->assertSame( array( 'unban' ), Fictop_Users_Admin::get_actions( get_userdata( $this->author ) ) );
	}

	public function test_moderators_cannot_suspend_their_equals() {
		foreach ( array( 'fictopolis_moderator', 'fictopolis_admin', 'administrator', 'editor' ) as $role ) {
			$user_id = $this->create_user( "target-$role", $role );
			$this->assertFalse( $this->user_action( 'ban', $user_id )['success'], $role );
			$this->assertSame( array( $role ), get_userdata( $user_id )->roles );
		}
	}

	public function test_suspension_keeps_the_other_roles_and_the_earlier_blocks() {
		get_userdata( $this->author )->add_role( 'contributor' );
		$story_id   = $this->create_story( $this->author );
		$blocked_id = $this->create_story( $this->author, 'Blocked' );
		$this->create_chapter( $story_id );
		$this->set_status( $story_id, 'publish' );
		fictop_block_story( $blocked_id, 'spam', $this->moderator );

		$this->assertTrue( $this->user_action( 'ban', $this->author, array( 'suspension_reason' => 'tos_violation' ) )['success'] );
		$this->assertSame( array( 'fictopolis_banned_user' ), get_userdata( $this->author )->roles );
		$this->assertTrue( fictop_is_story_blocked( $story_id ) );

		$this->assertTrue( $this->user_action( 'unban', $this->author )['success'] );
		$this->assertEqualSets( array( 'contributor', 'fictopolis_author' ), get_userdata( $this->author )->roles );
		$this->assertFalse( fictop_is_story_blocked( $story_id ) );
		$this->assertTrue( fictop_is_story_blocked( $blocked_id ) );
		$this->assertSame( '', get_user_meta( $this->author, 'fictop_suspension_reason', true ) );
	}

	public function test_ticket_does_not_reinstate_someone_of_equal_rank() {
		$other = $this->create_user( 'other', 'fictopolis_moderator' );
		foreach ( array( $other => false, $this->author => true ) as $user_id => $allowed ) {
			wp_set_current_user( $this->create_user( "boss$user_id", 'fictopolis_admin' ) );
			$this->user_action( 'ban', $user_id );
			Fictop_Moderation_Messages::create_message( $user_id, 'user', $user_id, 'Please' );
			$message = Fictop_Moderation_Messages::get_active_message( $user_id, 'user', $user_id );

			wp_set_current_user( $this->moderator );
			$answer = $this->ajax( array( 'Fictop_AJAX_Handlers', 'ajax_mod_message_action' ), array( 'message_id' => $message['id'], 'action_type' => 'unblock' ) );

			$this->assertSame( $allowed, $answer['success'] );
			$this->assertSame( ! $allowed, in_array( 'fictopolis_banned_user', get_userdata( $user_id )->roles, true ) );
			$this->assertSame( $allowed ? 'resolved' : 'unread', Fictop_Moderation_Messages::get_message( $message['id'] )['status'] );
		}
	}

	public function test_story_list_only_changes_stories() {
		$page_id  = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$story_id = $this->create_story( $this->author, 'Gone' );
		$_REQUEST = array(
			'story'    => array( $page_id, $story_id ),
			'_wpnonce' => wp_create_nonce( 'bulk-stories' ),
		);
		$process  = new ReflectionMethod( Fictop_Stories_Table::class, 'process_bulk_action' );
		$process->setAccessible( true );

		$table = new Fictop_Stories_Table( array( 'screen' => 'stories' ) );
		$this->assertArrayNotHasKey( 'delete', $table->get_bulk_actions() );
		$this->assertArrayNotHasKey( 'change_author', $table->get_bulk_actions() );
		$_REQUEST['action'] = 'delete';
		try {
			$process->invoke( $table );
			$this->fail( 'Moderators cannot delete stories.' );
		} catch ( WPDieException $e ) {
			$this->assertNotNull( get_post( $story_id ) );
		}

		wp_set_current_user( $this->create_user( 'boss', 'fictopolis_admin' ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bulk-stories' );
		foreach ( array( 'set_draft', 'delete' ) as $action ) {
			$_REQUEST['action'] = $action;
			$process->invoke( new Fictop_Stories_Table( array( 'screen' => 'stories' ) ) );
			$this->assertSame( 'publish', get_post_status( $page_id ) );
		}

		$this->assertNull( get_post( $story_id ) );
		$this->assertSame( 'Gone (author)', Fictop_Moderation_Log::get_logs( array( 'action' => 'story_deleted' ) )[0]['reason'] );
	}

	public function test_story_list_sorts_by_status() {
		set_current_screen( 'fictopolis' );
		foreach ( array( 'Finished', 'Abandoned', 'Ongoing', 'Abandoned' ) as $status ) {
			wp_set_object_terms( $this->create_story( $this->author ), $status, 'fictopolis_status' );
		}

		$expected = array( 'Abandoned', 'Abandoned', 'Finished', 'Ongoing' );
		foreach ( array( 'asc' => $expected, 'desc' => array_reverse( $expected ) ) as $order => $statuses ) {
			$_REQUEST = array( 'orderby' => 'status', 'order' => $order );
			$table    = new Fictop_Stories_Table();
			$table->prepare_items();
			$this->assertSame( $statuses, array_map( array( $table, 'column_status' ), $table->items ) );
		}
	}

	public function test_new_author_also_receives_the_chapters() {
		$story_id   = $this->create_story( $this->author );
		$chapter_id = $this->create_chapter( $story_id );
		$new_author = $this->create_user( 'heir', 'fictopolis_author' );
		wp_set_current_user( $this->create_user( 'boss', 'fictopolis_admin' ) );

		$this->ajax(
			array( 'Fictop_AJAX_Handlers', 'ajax_bulk_change_author' ),
			array(
				'nonce'         => wp_create_nonce( 'fictop_bulk_change_author' ),
				'story_ids'     => array( $story_id ),
				'new_author_id' => $new_author,
			)
		);

		$this->assertTrue( user_can( $new_author, 'edit_post', $chapter_id ) );
		$this->assertFalse( user_can( $this->author, 'edit_post', $story_id ) );
		$this->assertFalse( user_can( $this->author, 'edit_post', $chapter_id ) );
		$this->assertContains( 'author_changed', $this->get_log_actions() );
	}

	public function test_moderators_do_not_delete_chapters_of_others() {
		$chapter_id = $this->create_chapter( $this->create_story( $this->author ) );
		$delete     = function () use ( $chapter_id ) {
			return $this->ajax( array( 'Fictop_Chapter_Handler', 'ajax_delete_chapter' ), array( 'chapter_id' => $chapter_id, 'nonce' => wp_create_nonce( 'fictop_delete_chapter' ) ) );
		};

		$this->assertFalse( $delete()['success'] );
		$this->assertNotNull( get_post( $chapter_id ) );

		wp_set_current_user( $this->author );
		$this->assertTrue( $delete()['success'] );
		$this->assertNull( get_post( $chapter_id ) );
	}

	public function test_only_comments_that_moderation_blocked_can_be_unblocked() {
		$chapter_id = $this->create_chapter( $this->create_story( $this->author ) );
		$spam       = self::factory()->comment->create( array( 'comment_post_ID' => $chapter_id, 'comment_approved' => 'spam' ) );
		$blocked    = self::factory()->comment->create( array( 'comment_post_ID' => $chapter_id, 'comment_approved' => 'spam' ) );
		update_comment_meta( $blocked, 'fictop_moderation_action', 'spam' );

		foreach ( array( $spam => 'spam', $blocked => 'approved' ) as $comment_id => $status ) {
			$this->ajax(
				array( 'Fictop_Moderation_Ajax', 'ajax_unblock_content' ),
				array(
					'nonce'       => wp_create_nonce( 'fictop_moderation_action' ),
					'target_type' => 'comment',
					'target_id'   => $comment_id,
				)
			);
			$this->assertSame( $status, wp_get_comment_status( $comment_id ) );
		}
		$this->assertContains( 'comment_unblocked', $this->get_log_actions() );
	}

	public function test_moderators_can_send_the_forms_of_the_site() {
		$redirects = 0;
		add_filter(
			'wp_redirect',
			static function () use ( &$redirects ) {
				++$redirects;
				throw new WPDieException( 'redirect' );
			}
		);

		foreach ( array( 'admin-post.php' => 0, 'users.php' => 1 ) as $file => $expected ) {
			$GLOBALS['pagenow'] = $file;
			$redirects          = 0;
			try {
				Fictop_Admin::restrict_fictop_staff_admin_pages();
			} catch ( WPDieException $e ) {
				unset( $e );
			}
			$this->assertSame( $expected, $redirects, $file );
		}
	}

	private function report( $type, $id, $data = array() ) {
		global $wpdb;

		$wpdb->insert(
			$wpdb->prefix . 'fictop_reports',
			$data + array(
				'reported_item_id'   => $id,
				'reported_item_type' => $type,
				'reason'             => 'spam',
				'details'            => '',
				'status'             => 'pending',
				'created_at'         => current_time( 'mysql' ),
			)
		);
	}

	private function decide( $decision, $contents, $data = array() ) {
		return $this->ajax(
			array( 'Fictop_Moderation_Ajax', 'ajax_decide_reports' ),
			$data + array(
				'nonce'    => wp_create_nonce( 'fictop_moderation_action' ),
				'decision' => $decision,
				'contents' => $contents,
			)
		);
	}

	private function get_reported( $query = array() ) {
		$_GET     = $query;
		$_REQUEST = $query;
		$table    = new Fictop_Moderation_Table();
		$table->prepare_items();

		return array_map( 'intval', wp_list_pluck( $table->items, 'total', 'id' ) );
	}

	public function test_reports_have_one_row_for_each_content() {
		set_current_screen( 'fictopolis' );
		$first   = $this->create_story( $this->author, 'Apple' );
		$second  = $this->create_story( $this->author, 'Zebra' );
		$comment = self::factory()->comment->create( array( 'comment_post_ID' => $this->create_chapter( $first ), 'comment_content' => 'A rude thing', 'comment_author' => 'Juno' ) );
		$this->report( 'fictopolis_story', $first, array( 'created_at' => '2026-01-03 10:00:00' ) );
		$this->report( 'fictopolis_story', $first, array( 'created_at' => '2026-01-01 10:00:00', 'reason' => 'copyright' ) );
		$this->report( 'fictopolis_story', $second, array( 'created_at' => '2026-01-02 10:00:00' ) );
		$this->report( 'comment', $comment, array( 'created_at' => '2026-01-01 09:00:00', 'reason' => 'harassment' ) );
		$this->report( 'fictopolis_story', $second, array( 'status' => 'dismissed' ) );

		$this->assertSame( array( $first => 2, $second => 1, $comment => 1 ), $this->get_reported() );
		$this->assertSame( array( $second => 1 ), $this->get_reported( array( 'status' => 'dismissed' ) ) );
		$this->assertSame( array( 'pending' => 3, 'blocked' => 0, 'dismissed' => 1, 'all' => 4 ), Fictop_Moderation_Table::count_contents() );
		$this->assertSame( 3, Fictop_Admin::get_pending_moderation_counts()['reports'] );

		$this->assertSame( array( $second, $first ), array_slice( array_keys( $this->get_reported( array( 'orderby' => 'content', 'order' => 'desc' ) ) ), 0, 2 ) );
		$this->assertSame( array( $comment => 1 ), $this->get_reported( array( 'report_type' => 'comment' ) ) );
		$this->assertSame( array( $first => 2 ), $this->get_reported( array( 'report_reason' => 'copyright' ) ) );
		$this->assertSame( array( $second => 1 ), $this->get_reported( array( 's' => 'zeb' ) ) );
		$this->assertSame( array( $comment => 1 ), $this->get_reported( array( 's' => 'juno' ) ) );
		$this->assertCount( 2, $this->get_reported( array( 's' => get_userdata( $this->author )->display_name ) ) );
	}

	public function test_a_decision_closes_all_the_reports_of_the_content() {
		$story   = $this->create_story( $this->author );
		$other   = $this->create_story( $this->author );
		$chapter = $this->create_chapter( $other );
		$this->report( 'fictopolis_story', $story );
		$this->report( 'fictopolis_story', $story, array( 'reason' => 'copyright' ) );
		$this->report( 'fictopolis_story', $story, array( 'reason' => 'copyright' ) );
		$this->report( 'fictopolis_story', $other );
		$this->report( 'fictopolis_chapter', $chapter );

		$this->assertTrue( $this->decide( 'block', array( "fictopolis_story:$story:pending" ), array( 'author_message' => 'Please change it.' ) )['success'] );
		$this->assertTrue( fictop_is_story_blocked( $story ) );
		$this->assertSame( 'copyright', get_post_meta( $story, '_fictop_block_reason', true ) );
		$this->assertCount( 3, Fictop_Moderation_Table::get_reports( 'fictopolis_story', $story, 'blocked' ) );

		$this->assertTrue( $this->decide( 'dismiss', array( "fictopolis_story:$other:pending", "fictopolis_chapter:$chapter:pending" ) )['success'] );
		$this->assertFalse( fictop_is_story_blocked( $other ) );
		$this->assertSame( array( 'pending' => 0, 'blocked' => 1, 'dismissed' => 2, 'all' => 3 ), Fictop_Moderation_Table::count_contents() );

		// What is decided does not change again, and only the reports on the screen are deleted.
		$this->assertFalse( $this->decide( 'block', array( "fictopolis_story:$other:dismissed" ) )['success'] );
		$this->report( 'fictopolis_story', $other );
		$this->assertTrue( $this->decide( 'delete', array( "fictopolis_story:$other:dismissed" ) )['success'] );
		$this->assertCount( 1, Fictop_Moderation_Table::get_reports( 'fictopolis_story', $other, 'pending' ) );

		$actions = array_count_values( $this->get_log_actions() );
		$this->assertSame( array( 1, 2, 1 ), array( $actions['block_manual'], $actions['report_dismissed'], $actions['report_deleted'] ) );
	}

	public function test_only_moderators_decide_reports() {
		$story = $this->create_story( $this->author );
		$this->report( 'fictopolis_story', $story );
		wp_set_current_user( $this->author );

		$this->assertFalse( $this->decide( 'dismiss', array( "fictopolis_story:$story:pending" ) )['success'] );
		$this->assertSame( 1, Fictop_Moderation_Table::count_contents()['pending'] );
	}

	public function test_the_list_shows_what_was_deleted_and_what_cannot_be_blocked() {
		set_current_screen( 'fictopolis' );
		$this->report( 'fictopolis_story', 999999 );
		$this->assertFalse( $this->decide( 'block', array( 'fictopolis_story:999999:pending' ) )['success'] );

		ob_start();
		Fictop_Moderation::render();
		$html = ob_get_clean();
		$this->assertStringContainsString( '(Deleted)', $html );
		$this->assertStringContainsString( 'data-fictop-do="dismiss"', $html );
		$this->assertStringNotContainsString( 'data-fictop-panel="block"', $html );
	}
}
