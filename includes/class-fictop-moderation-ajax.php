<?php
/**
 * The AJAX handlers of moderation
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Moderation_Ajax
 *
 * @since 1.0.0
 */
class Fictop_Moderation_Ajax {

	public static function init() {
		add_action( 'wp_ajax_fictop_decide_reports', array( __CLASS__, 'ajax_decide_reports' ) );
		add_action( 'wp_ajax_fictop_blacklist_reporter', array( __CLASS__, 'ajax_blacklist_reporter' ) );
		add_action( 'wp_ajax_fictop_blacklist_message_sender', array( __CLASS__, 'ajax_blacklist_message_sender' ) );
		add_action( 'wp_ajax_fictop_remove_blacklist', array( __CLASS__, 'ajax_remove_blacklist' ) );
		add_action( 'wp_ajax_fictop_unblock_content', array( __CLASS__, 'ajax_unblock_content' ) );
	}

	private static function verify_request() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_moderation_action' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'fictopolis' ) ) );
		}
	}

	/**
	 * Say what happened, for the log.
	 *
	 * @param array  $reports        Reports of the same content.
	 * @param string $block_reason   Reason of the block.
	 * @param string $internal_note  Note for the moderators.
	 * @param string $author_message Message to the author.
	 * @return string
	 */
	private static function build_log_reason( $reports, $block_reason = '', $internal_note = '', $author_message = '' ) {
		$reasons = array_map( 'fictop_get_block_reason_label', array_unique( wp_list_pluck( $reports, 'reason' ) ) );
		/* translators: %s: report reason */
		$parts = array( sprintf( __( 'Report: %s.', 'fictopolis' ), implode( ', ', $reasons ) ) );
		if ( '' !== $block_reason ) {
			/* translators: %s: block reason */
			$parts[] = sprintf( __( 'Block: %s.', 'fictopolis' ), fictop_get_block_reason_label( $block_reason ) );
		}
		if ( '' !== $internal_note ) {
			/* translators: %s: note text */
			$parts[] = sprintf( __( 'Internal note: %s', 'fictopolis' ), $internal_note );
		}
		if ( '' !== $author_message ) {
			/* translators: %s: message text */
			$parts[] = sprintf( __( 'Author message: %s', 'fictopolis' ), $author_message );
		}
		return implode( ' ', $parts );
	}

	/**
	 * AJAX handler: block, close or delete all the reports of one or more contents.
	 *
	 * @since 1.0.78
	 * @return void
	 */
	public static function ajax_decide_reports() {
		self::verify_request();

		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
		$keys     = isset( $_POST['contents'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['contents'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
		if ( ! in_array( $decision, array( 'block', 'dismiss', 'delete' ), true ) || ! $keys ) {
			wp_send_json_error( array( 'message' => __( 'Report not found.', 'fictopolis' ) ) );
		}

		$block = array(
			'reason'  => isset( $_POST['block_reason'] ) ? sanitize_key( wp_unslash( $_POST['block_reason'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
			'note'    => isset( $_POST['internal_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['internal_note'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
			'message' => isset( $_POST['author_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['author_message'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
		);

		$done = 0;
		foreach ( $keys as $key ) {
			$done += (int) self::decide( $decision, $key, $block );
		}

		$texts  = array(
			/* translators: %s: number of stories, chapters and comments */
			'block'   => _n( '%s item blocked.', '%s items blocked.', $done, 'fictopolis' ),
			/* translators: %s: number of stories, chapters, collections and comments */
			'dismiss' => _n( 'Reports of %s item ignored.', 'Reports of %s items ignored.', $done, 'fictopolis' ),
			/* translators: %s: number of stories, chapters, collections and comments */
			'delete'  => _n( 'Reports of %s item deleted.', 'Reports of %s items deleted.', $done, 'fictopolis' ),
		);
		$text   = $done ? sprintf( $texts[ $decision ], number_format_i18n( $done ) ) : '';
		$failed = count( $keys ) - $done;
		if ( $failed ) {
			/* translators: %s: number of stories, chapters, collections and comments */
			$text .= ' ' . sprintf( _n( '%s item did not change. Collections and deleted content cannot be blocked.', '%s items did not change. Collections and deleted content cannot be blocked.', $failed, 'fictopolis' ), number_format_i18n( $failed ) );
		}
		if ( ! $done ) {
			wp_send_json_error( array( 'message' => trim( $text ) ) );
		}

		Fictop_Moderation_Table::add_admin_notice( $failed ? 'warning' : 'success', $text );
		wp_send_json_success( array( 'message' => $text ) );
	}

	/**
	 * Do what the moderator decided about the reports of a content.
	 *
	 * @since 1.0.78
	 * @param string $decision block, dismiss or delete.
	 * @param string $key      Type, ID and status, from the row.
	 * @param array  $block    Reason, note and message of the block.
	 * @return bool Whether something changed.
	 */
	private static function decide( $decision, $key, $block ) {
		global $wpdb;

		$parts = explode( ':', $key );
		if ( 3 !== count( $parts ) ) {
			return false;
		}
		list( $type, $id, $status ) = $parts;

		$reports = Fictop_Moderation_Table::get_reports( $type, absint( $id ), $status );
		if ( ! $reports || ( 'delete' !== $decision && 'pending' !== $status ) ) {
			return false;
		}

		$content      = Fictop_Moderation_Table::get_content( $type, $id );
		$moderator_id = get_current_user_id();
		$notes        = self::build_log_reason( $reports );
		$where        = array(
			'reported_item_id'   => absint( $id ),
			'reported_item_type' => $type,
			'status'             => $status,
		);

		if ( 'delete' === $decision ) {
			$wpdb->delete( $wpdb->prefix . 'fictop_reports', $where );
			Fictop_Moderation_Log::insert( $moderator_id, 'report_deleted', $content['target_type'], $content['target_id'], $notes );
			return true;
		}

		if ( 'dismiss' === $decision ) {
			Fictop_Moderation_Log::insert( $moderator_id, 'report_dismissed', $content['target_type'], $content['target_id'], $notes );
		} else {
			$notes = self::block( $content, $reports, $block );
			if ( '' === $notes ) {
				return false;
			}
		}

		$wpdb->update(
			$wpdb->prefix . 'fictop_reports',
			array(
				'status'          => 'block' === $decision ? 'blocked' : 'dismissed',
				'moderator_id'    => $moderator_id,
				'moderator_notes' => $notes,
				'updated_at'      => current_time( 'mysql' ),
			),
			$where
		);

		return true;
	}

	/**
	 * Block a reported content.
	 *
	 * @since 1.0.78
	 * @param array $content Content, from Fictop_Moderation_Table::get_content().
	 * @param array $reports Reports of the content.
	 * @param array $block   Reason, note and message. Without a reason, the one of most reports.
	 * @return string Text for the log. Empty if it was not blocked.
	 */
	private static function block( $content, $reports, $block ) {
		$moderator_id = get_current_user_id();
		$target_type  = $content['target_type'];
		$target_id    = $content['target_id'];

		if ( 'comment' === $target_type ) {
			if ( ! wp_spam_comment( $target_id ) ) {
				return '';
			}
			update_comment_meta( $target_id, 'fictop_moderated_at', current_time( 'mysql' ) );
			update_comment_meta( $target_id, 'fictop_moderated_by', $moderator_id );
			update_comment_meta( $target_id, 'fictop_moderation_action', 'spam' );
			$notes = self::build_log_reason( $reports, '', $block['note'] );
			Fictop_Moderation_Log::insert( $moderator_id, 'comment_blocked', 'comment', $target_id, $notes );
			return $notes;
		}

		if ( ! in_array( $target_type, array( 'story', 'chapter' ), true ) || ! get_post( $target_id ) ) {
			return '';
		}

		$reason = fictop_normalize_block_reason_code( $block['reason'], Fictop_Moderation_Table::get_main_reason( $reports ) );
		$done   = 'story' === $target_type ? fictop_block_story( $target_id, $reason, $moderator_id, '' ) : fictop_block_chapter( $target_id, $reason, $moderator_id, '' );
		if ( ! $done ) {
			return '';
		}

		fictop_set_restriction_reply_message( $target_type, $target_id, $block['message'] );
		if ( '' !== $block['message'] && $content['author_id'] ) {
			Fictop_Notifications::create_notification(
				$content['author_id'],
				Fictop_Notifications::TYPE_MOD_CONTENT_BLOCKED,
				/* translators: 1: title of the story or chapter, 2: moderator message */
				sprintf( __( '"%1$s" was blocked. Moderator message: %2$s', 'fictopolis' ), $content['title'], $block['message'] ),
				array(),
				true
			);
		}

		$notes  = self::build_log_reason( $reports, $reason, $block['note'], $block['message'] );
		$action = 'story' === $target_type ? 'block_manual' : 'chapter_block_manual';
		if ( ! Fictop_Moderation_Log::update_latest_reason( $moderator_id, $action, $target_type, $target_id, $notes ) ) {
			Fictop_Moderation_Log::insert( $moderator_id, $action, $target_type, $target_id, $notes );
		}

		return $notes;
	}

	public static function ajax_blacklist_reporter() {
		self::verify_request();

		$user_id      = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
		$ip_address   = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
		$moderator_id = get_current_user_id();

		if ( ! $user_id && '' === trim( $ip_address ) ) {
			wp_send_json_error( array( 'message' => __( 'No reporter data was provided.', 'fictopolis' ) ) );
		}

		$result = Fictop_Blacklist::add( 'report', $user_id, $ip_address, $moderator_id, '' );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$reason = $user_id
			? sprintf( /* translators: %d: user ID */ __( 'Reporter user ID: %d', 'fictopolis' ), $user_id )
			: sprintf( /* translators: %s: IP address */ __( 'Reporter IP: %s', 'fictopolis' ), $ip_address );
		if ( class_exists( 'Fictop_Moderation_Log' ) ) {
			Fictop_Moderation_Log::insert( $moderator_id, 'reporter_blacklisted', 'user', $user_id, $reason );
		}

		$message = __( 'Reporter blacklisted successfully.', 'fictopolis' );
		Fictop_Moderation_Table::add_admin_notice( 'success', $message );
		wp_send_json_success( array( 'message' => $message ) );
	}

	public static function ajax_blacklist_message_sender() {
		self::verify_request();

		$user_id      = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
		$moderator_id = get_current_user_id();

		if ( ! $user_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user.', 'fictopolis' ) ) );
		}

		$result = Fictop_Blacklist::add( 'message', $user_id, '', $moderator_id, '' );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		if ( class_exists( 'Fictop_Moderation_Log' ) ) {
			Fictop_Moderation_Log::insert(
				$moderator_id,
				'message_sender_blacklisted',
				'user',
				$user_id,
				/* translators: %d: user ID */
				sprintf( __( 'Message sender user ID: %d', 'fictopolis' ), $user_id )
			);
		}

		$message = __( 'Author blacklisted successfully.', 'fictopolis' );
		Fictop_Moderation_Table::add_admin_notice( 'success', $message );
		wp_send_json_success( array( 'message' => $message ) );
	}

	public static function ajax_remove_blacklist() {
		self::verify_request();

		$blacklist_id = isset( $_POST['blacklist_id'] ) ? absint( $_POST['blacklist_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
		$moderator_id = get_current_user_id();

		if ( ! $blacklist_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid blacklist entry.', 'fictopolis' ) ) );
		}

		$entry = Fictop_Blacklist::get_entry( $blacklist_id );
		if ( ! $entry ) {
			wp_send_json_error( array( 'message' => __( 'Blacklist entry not found.', 'fictopolis' ) ) );
		}

		if ( ! Fictop_Blacklist::remove( $blacklist_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to remove blacklist entry.', 'fictopolis' ) ) );
		}

		$entry_type = isset( $entry['blacklist_type'] ) ? sanitize_key( $entry['blacklist_type'] ) : '';
		$user_id    = isset( $entry['user_id'] ) ? absint( $entry['user_id'] ) : 0;
		$ip_address = isset( $entry['ip_address'] ) ? sanitize_text_field( $entry['ip_address'] ) : '';

		$log_action = 'report' === $entry_type ? 'reporter_unblacklisted' : 'message_sender_unblacklisted';
		$message    = 'report' === $entry_type
			? __( 'Reporter removed from blacklist.', 'fictopolis' )
			: __( 'Author removed from blacklist.', 'fictopolis' );
		$reason     = $user_id
			? sprintf( /* translators: %d: user ID */ __( 'User ID: %d', 'fictopolis' ), $user_id )
			: sprintf( /* translators: %s: IP address */ __( 'IP: %s', 'fictopolis' ), $ip_address );

		if ( class_exists( 'Fictop_Moderation_Log' ) ) {
			Fictop_Moderation_Log::insert( $moderator_id, $log_action, 'user', $user_id, $reason );
		}

		Fictop_Moderation_Table::add_admin_notice( 'success', $message );
		wp_send_json_success( array( 'message' => $message ) );
	}

	public static function ajax_unblock_content() {
		self::verify_request();

		$target_type  = isset( $_POST['target_type'] ) ? sanitize_key( wp_unslash( $_POST['target_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
		$target_id    = isset( $_POST['target_id'] ) ? absint( $_POST['target_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() verifies it above.
		$moderator_id = get_current_user_id();

		if ( ! $target_id || ! in_array( $target_type, array( 'story', 'chapter', 'comment' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid unblock target.', 'fictopolis' ) ) );
		}

		$message = '';
		if ( 'story' === $target_type ) {
			$post = get_post( $target_id );
			if ( ! $post || 'fictopolis_story' !== $post->post_type ) {
				wp_send_json_error( array( 'message' => __( 'Story not found.', 'fictopolis' ) ) );
			}

			$result = function_exists( 'fictop_remove_post_block' )
				? fictop_remove_post_block(
					$target_id,
					array(
						'actor_id'       => $moderator_id,
						'restore_status' => false,
					)
				)
				: false;
			if ( ! $result ) {
				wp_send_json_error( array( 'message' => __( 'Failed to unblock story.', 'fictopolis' ) ) );
			}
			$message = __( 'Story unblocked successfully.', 'fictopolis' );
		} elseif ( 'chapter' === $target_type ) {
			$post = get_post( $target_id );
			if ( ! $post || 'fictopolis_chapter' !== $post->post_type ) {
				wp_send_json_error( array( 'message' => __( 'Chapter not found.', 'fictopolis' ) ) );
			}

			$result = function_exists( 'fictop_remove_post_block' )
				? fictop_remove_post_block(
					$target_id,
					array(
						'actor_id'       => $moderator_id,
						'restore_status' => false,
					)
				)
				: false;
			if ( ! $result ) {
				wp_send_json_error( array( 'message' => __( 'Failed to unblock chapter.', 'fictopolis' ) ) );
			}
			$message = __( 'Chapter unblocked successfully.', 'fictopolis' );
		} else {
			$comment = get_comment( $target_id );
			// Other spam of the site is not a moderation block.
			if ( ! $comment || 'spam' !== get_comment_meta( $target_id, 'fictop_moderation_action', true ) ) {
				wp_send_json_error( array( 'message' => __( 'Comment not found.', 'fictopolis' ) ) );
			}

			wp_set_comment_status( $target_id, 'approve' );
			delete_comment_meta( $target_id, 'fictop_moderation_action' );
			Fictop_Moderation_Log::insert( $moderator_id, 'comment_unblocked', 'comment', $target_id );
			$message = __( 'Comment unblocked successfully.', 'fictopolis' );
		}

		Fictop_Moderation_Table::add_admin_notice( 'success', $message );
		wp_send_json_success( array( 'message' => $message ) );
	}
}

// Initialize AJAX handlers
Fictop_Moderation_Ajax::init();
