<?php
/**
 * Email Queue System Class
 *
 * Emails followers and subscribers through WP-Cron, in batches, so that
 * publishing never waits for the mail server.
 *
 * @package Fictopolis
 * @subpackage EmailQueue
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Email_Queue
 *
 * @since 1.0.0
 */
class Fictop_Email_Queue {

	/**
	 * Batch size for email sending
	 */
	const BATCH_SIZE = 50;

	/**
	 * Delay between batches (seconds)
	 */
	const BATCH_DELAY = 60;

	/**
	 * Initialize the class
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'fictop_send_email_batch', array( __CLASS__, 'send_batch' ), 10, 4 );
	}

	/**
	 * Schedule the emails of one announcement
	 *
	 * @since 2.7.0
	 * @param string $type      Notification type.
	 * @param int    $post_id   Announced story or chapter ID.
	 * @param int    $series_id Series that the story entered.
	 * @return int Number of recipients.
	 */
	public static function schedule_announcement( $type, $post_id, $series_id = 0 ) {
		$recipients = self::get_recipients( $type, $post_id, $series_id );

		foreach ( array_chunk( $recipients, self::BATCH_SIZE ) as $i => $chunk ) {
			wp_schedule_single_event(
				time() + ( $i * self::BATCH_DELAY ),
				'fictop_send_email_batch',
				array( $chunk, $type, $post_id, $series_id )
			);
		}

		return count( $recipients );
	}

	/**
	 * Get who receives the email of an announcement
	 *
	 * An address that both subscribed and follows receives one email.
	 *
	 * @since 2.7.0
	 * @param string $type      Notification type.
	 * @param int    $post_id   Announced story or chapter ID.
	 * @param int    $series_id Series that the story entered.
	 * @return array<int,array<string,mixed>> Rows with email, and user_id or subscription_type and target_id.
	 */
	private static function get_recipients( $type, $post_id, $series_id ) {
		$post       = get_post( $post_id );
		$is_chapter = 'fictopolis_chapter' === $post->post_type;
		$story      = $is_chapter ? get_post( $post->post_parent ) : $post;
		$author_id  = (int) $story->post_author;
		$recipients = array();

		$subscriptions = array();
		$followers     = array();
		switch ( $type ) {
			case Fictop_Notifications::TYPE_NEW_CHAPTER:
				$subscriptions = array(
					'story'  => $story->ID,
					'author' => $author_id,
				);
				$followers     = array(
					'email_followed_stories' => Fictop_Follows::get_post_follower_user_ids( $story->ID, $author_id ),
					'email_followed_authors' => Fictop_Follows::get_author_follower_user_ids( $author_id ),
				);
				break;

			case Fictop_Notifications::TYPE_NEW_STORY:
				$subscriptions = array( 'author' => $author_id );
				$followers     = array(
					'email_followed_authors' => Fictop_Follows::get_author_follower_user_ids( $author_id ),
				);
				break;

			case Fictop_Notifications::TYPE_CHAPTER_UPDATE:
				$followers = array(
					'email_followed_chapters' => Fictop_Follows::get_post_follower_user_ids( $post->ID, $author_id ),
					'email_followed_authors'  => Fictop_Follows::get_author_follower_user_ids( $author_id ),
				);
				break;

			case Fictop_Notifications::TYPE_STORY_STATUS_CHANGE:
				$followers = array(
					'email_followed_stories' => Fictop_Follows::get_post_follower_user_ids( $story->ID, $author_id ),
				);
				break;

			case Fictop_Notifications::TYPE_SERIES_STORY:
				$subscriptions = array( 'series' => $series_id );
				$followers     = array(
					'email_followed_series' => Fictop_Series::get_follower_user_ids( $series_id, $story->ID ),
				);
				break;
		}

		foreach ( $subscriptions as $subscription_type => $target_id ) {
			foreach ( Fictop_Email_Subscriptions::get_verified_subscribers( $target_id, $subscription_type ) as $email ) {
				$recipients += array(
					strtolower( $email ) => array(
						'email'             => $email,
						'subscription_type' => $subscription_type,
						'target_id'         => $target_id,
					),
				);
			}
		}

		foreach ( $followers as $setting => $user_ids ) {
			foreach ( $user_ids as $user_id ) {
				$user = get_userdata( $user_id );
				if ( ! $user || ! Fictop_Notification_Preferences::is_enabled( $user_id, $setting ) ) {
					continue;
				}
				$recipients += array(
					strtolower( $user->user_email ) => array(
						'email'   => $user->user_email,
						'user_id' => $user_id,
					),
				);
			}
		}

		return array_values( $recipients );
	}

	/**
	 * Send batch of emails
	 *
	 * WP-Cron action handler. Uses the templates edited in Settings > Emails.
	 *
	 * @since 1.0.0
	 * @param array  $recipients Rows from get_recipients().
	 * @param string $type       Notification type.
	 * @param int    $post_id    Announced story or chapter ID.
	 * @param int    $series_id  Series that the story entered.
	 * @return void
	 */
	public static function send_batch( $recipients, $type, $post_id, $series_id = 0 ) {
		// The content may have been hidden or blocked since the batch was scheduled.
		if ( ! Fictop_Notifications::can_announce( $post_id ) || ( $series_id && ! Fictop_Series::can_announce( $series_id, $post_id ) ) ) {
			return;
		}

		if ( Fictop_Notifications::TYPE_STORY_STATUS_CHANGE === $type ) {
			$type = Fictop_Email_Templates::get_status_type( $post_id );
		}
		if ( ! Fictop_Email_Templates::is_on( $type ) ) {
			return;
		}

		$variables = self::get_post_variables( get_post( $post_id ) );
		if ( $series_id ) {
			$variables['series_title'] = wp_specialchars_decode( get_post_field( 'post_title', $series_id ), ENT_QUOTES );
			$variables['series_url']   = get_permalink( $series_id );
		}

		foreach ( $recipients as $recipient ) {
			$user = isset( $recipient['user_id'] ) ? get_userdata( $recipient['user_id'] ) : false;

			$variables['user_name'] = $user ? $user->display_name : __( 'Reader', 'fictopolis' );
			unset( $variables['settings_url'] );

			// Subscribers without an account stop the emails with a personal link.
			if ( ! $user && isset( $recipient['subscription_type'] ) ) {
				$subscription = Fictop_Email_Subscriptions::get_subscription( $recipient['email'], $recipient['target_id'], $recipient['subscription_type'] );
				if ( ! $subscription ) {
					continue;
				}
				$variables['settings_url'] = add_query_arg(
					array(
						'action'    => 'unsubscribe',
						'email'     => rawurlencode( $recipient['email'] ),
						'token'     => $subscription->token,
						'target_id' => $recipient['target_id'],
						'type'      => $recipient['subscription_type'],
					),
					home_url( '/' )
				);
			}

			$rendered = Fictop_Email_Templates::render_template( $type, $variables );
			$sent     = Fictop_Email_Sender::send_email( $recipient['email'], $rendered['subject'], $rendered['body'] );

			Fictop_Email_Sender::log_email( $user ? $user->ID : 0, $type, $sent ? 'success' : 'failed' );
		}
	}

	/**
	 * Get the template variables that describe a story or chapter
	 *
	 * @since 2.7.0
	 * @param WP_Post $post Story or chapter.
	 * @return array<string,string>
	 */
	public static function get_post_variables( $post ) {
		$is_chapter = 'fictopolis_chapter' === $post->post_type;
		$story      = $is_chapter ? get_post( $post->post_parent ) : $post;
		$status     = wp_get_object_terms( $story->ID, 'fictopolis_status', array( 'fields' => 'names' ) );

		$variables = array(
			'author_name'   => get_the_author_meta( 'display_name', $story->post_author ),
			'story_title'   => $story->post_title,
			'story_url'     => get_permalink( $story ),
			'story_status'  => is_wp_error( $status ) ? '' : implode( ', ', $status ),
			'chapter_title' => $is_chapter ? fictop_get_chapter_notification_label( $post ) : '',
			'chapter_url'   => $is_chapter ? get_permalink( $post ) : get_permalink( $story ),
		);

		// WordPress stores "&" as "&amp;"; each output escapes the plain text itself.
		foreach ( array( 'author_name', 'story_title', 'story_status', 'chapter_title' ) as $key ) {
			$variables[ $key ] = wp_specialchars_decode( $variables[ $key ], ENT_QUOTES );
		}

		return $variables;
	}
}
