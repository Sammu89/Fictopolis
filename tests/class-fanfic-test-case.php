<?php
/**
 * Base class with helpers to create content.
 */
abstract class Fanfic_Test_Case extends WP_UnitTestCase {

	/**
	 * Emails sent during the test.
	 *
	 * @var array
	 */
	protected $mails = array();

	public function set_up() {
		parent::set_up();

		add_filter(
			'pre_wp_mail',
			function ( $result, $mail ) {
				$this->mails[] = $mail;
				return true;
			},
			10,
			2
		);
	}

	/**
	 * Create a user.
	 */
	protected function create_user( $login, $role = 'subscriber' ) {
		return self::factory()->user->create(
			array(
				'user_login' => $login,
				'user_email' => $login . '@example.org',
				'role'       => $role,
			)
		);
	}

	/**
	 * Create a story with an introduction, a genre and a status.
	 */
	protected function create_story( $author_id, $title = 'Story', $status = 'publish' ) {
		$story_id = self::factory()->post->create(
			array(
				'post_type'    => 'fanfiction_story',
				'post_title'   => $title,
				'post_excerpt' => 'Introduction',
				'post_status'  => 'draft',
				'post_author'  => $author_id,
			)
		);
		wp_set_object_terms( $story_id, 'Adventure', 'fanfiction_genre' );
		wp_set_object_terms( $story_id, 'Ongoing', 'fanfiction_status' );
		if ( 'publish' === $status ) {
			$this->set_status( $story_id, 'publish' );
		}

		return $story_id;
	}

	/**
	 * Create a chapter.
	 */
	protected function create_chapter( $story_id, $number = 1, $status = 'publish' ) {
		$chapter_id = self::factory()->post->create(
			array(
				'post_type'    => 'fanfiction_chapter',
				'post_title'   => 'Chapter title ' . $number,
				'post_content' => str_repeat( 'lorem ipsum dolor ', 50 ),
				'post_parent'  => $story_id,
				'post_status'  => 'draft',
				'post_author'  => get_post_field( 'post_author', $story_id ),
			)
		);
		update_post_meta( $chapter_id, '_fanfic_chapter_number', $number );
		update_post_meta( $chapter_id, '_fanfic_chapter_type', 'chapter' );
		if ( 'publish' === $status ) {
			$this->set_status( $chapter_id, 'publish' );
		}

		return $chapter_id;
	}

	protected function set_status( $post_id, $status ) {
		wp_update_post( array( 'ID' => $post_id, 'post_status' => $status ) );
	}

	/**
	 * Open the newest confirmation link sent to an address.
	 *
	 * @return string Page shown.
	 */
	protected function confirm_subscription( $email ) {
		foreach ( $this->mails as $mail ) {
			if ( $email === $mail['to'] && preg_match( '/href="([^"]*confirm_subscription[^"]*)"/', $mail['message'], $match ) ) {
				$link = html_entity_decode( $match[1] );
			}
		}
		$this->assertNotEmpty( $link, 'The address received a link.' );

		parse_str( wp_parse_url( $link, PHP_URL_QUERY ), $_GET );
		try {
			Fanfic_Email_Subscriptions::handle_confirmation_link();
			$page = '';
		} catch ( WPDieException $e ) {
			$page = $e->getMessage();
		}
		$_GET = array();

		return $page;
	}

	/**
	 * Run the scheduled notices and emails, and forget earlier ones.
	 *
	 * @return array{mails:string[],notices:array<int,string[]>} Recipients, and notice types by user.
	 */
	protected function run_notifications() {
		global $wpdb;

		$hooks = array( Fanfic_Notifications::ANNOUNCE_HOOK, Fanfic_Series::ANNOUNCE_HOOK, 'fanfic_send_email_batch' );
		// A notice may schedule an email.
		for ( $i = 0; $i < 3; $i++ ) {
			foreach ( _get_cron_array() as $timestamp => $events ) {
				foreach ( array_intersect_key( $events, array_flip( $hooks ) ) as $hook => $instances ) {
					foreach ( $instances as $instance ) {
						wp_unschedule_event( $timestamp, $hook, $instance['args'] );
						do_action_ref_array( $hook, $instance['args'] );
					}
				}
			}
		}
		do_action( 'fanfic_process_email_queue' );

		$notices = array();
		foreach ( $wpdb->get_results( "SELECT user_id, type FROM {$wpdb->prefix}fanfic_notifications ORDER BY id" ) as $row ) {
			$notices[ (int) $row->user_id ][] = $row->type;
		}
		$wpdb->query( "DELETE FROM {$wpdb->prefix}fanfic_notifications" );

		$recipients = array();
		foreach ( $this->mails as $mail ) {
			$recipients[] = is_array( $mail['to'] ) ? reset( $mail['to'] ) : $mail['to'];
		}
		sort( $recipients );
		$this->mails = array();

		return array(
			'mails'   => $recipients,
			'notices' => $notices,
		);
	}
}
