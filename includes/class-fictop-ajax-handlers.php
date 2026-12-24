<?php
/**
 * AJAX Handlers Class
 *
 * Centralized AJAX endpoint registration and handling for all user interactions.
 * Uses Fictop_AJAX_Security wrapper for automatic security, rate limiting, and logging.
 *
 * @package Fictopolis
 * @since 1.0.15
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_AJAX_Handlers
 *
 * Registers and handles all AJAX endpoints for user interactions including:
 * - Chapter ratings (anonymous + authenticated)
 * - Chapter likes (anonymous + authenticated)
 * - Reading progress (authenticated only)
 * - Story/chapter follows (anonymous + authenticated)
 * - Email subscriptions (anonymous + authenticated)
 * - Batch stats loading
 *
 * @since 1.0.15
 */
class Fictop_AJAX_Handlers {

	/**
	 * Initialize AJAX handlers
	 *
	 * Registers all AJAX endpoints with security wrapper.
	 *
	 * @since 1.0.15
	 * @return void
	 */
	public static function init() {
		// Follow endpoints (public + authenticated)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_toggle_follow',
			array( __CLASS__, 'ajax_toggle_follow' ),
			false, // Allow anonymous
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Legacy: email subscription handler removed in 1.8.0.
		// Email subscription is now handled via the follow toggle with optional email param.

		// Batch stats loading (public + authenticated)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_get_chapter_stats',
			array( __CLASS__, 'ajax_get_chapter_stats' ),
			false, // Allow anonymous
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Unified interactions (public + authenticated)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_record_interaction',
			array( __CLASS__, 'ajax_record_interaction' ),
			false, // Allow anonymous
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// View tracking (public + authenticated)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_record_view',
			array( __CLASS__, 'ajax_record_view' ),
			false, // Allow anonymous
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Sync localStorage interactions on login (authenticated only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_sync_interactions',
			array( __CLASS__, 'ajax_sync_interactions' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Notification endpoints (authenticated only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_delete_notification',
			array( __CLASS__, 'ajax_delete_notification' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_get_notifications',
			array( __CLASS__, 'ajax_get_notifications' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Toggle featured story (moderators/admins only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_toggle_featured',
			array( __CLASS__, 'ajax_toggle_featured' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'moderate_fictopolis',
			)
		);

		// Follow pagination (authenticated only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_load_user_follows',
			array( __CLASS__, 'ajax_load_user_follows' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Mark notification as read (authenticated only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_mark_notification_read',
			array( __CLASS__, 'ajax_mark_notification_read' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Mark all notifications as read (authenticated only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_mark_all_notifications_read',
			array( __CLASS__, 'ajax_mark_all_notifications_read' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Get unread notification count (authenticated only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_get_unread_count',
			array( __CLASS__, 'ajax_get_unread_count' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Clear all notifications except invites (authenticated only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_clear_all_notifications',
			array( __CLASS__, 'ajax_clear_all_notifications' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// Report content (public + authenticated)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_report_content',
			array( __CLASS__, 'ajax_report_content' ),
			false, // Allow anonymous (with stricter rate limits)
			array(
				'rate_limit'  => true,
				'capability'  => 'read',
			)
		);

		// AJAX Image Upload (authenticated only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_ajax_image_upload',
			array( __CLASS__, 'ajax_image_upload' ),
			true, // Require login
			array(
				'rate_limit' => true,
				'capability' => 'edit_fictopolis_stories', // Authors upload covers without media library access
			)
		);

		// Admin: Bulk change story author
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_bulk_change_author',
			array( __CLASS__, 'ajax_bulk_change_author' ),
			true, // Require login
			array(
				'rate_limit' => true,
				'capability' => 'manage_fictopolis_settings', // Only administrators change the author,
			)
		);

		// Admin: Bulk apply genre
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_bulk_apply_genre',
			array( __CLASS__, 'ajax_bulk_apply_genre' ),
			true, // Require login
			array(
				'rate_limit' => true,
				'capability' => 'moderate_fictopolis',
			)
		);

		// Admin: Bulk change story status
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_bulk_change_status',
			array( __CLASS__, 'ajax_bulk_change_status' ),
			true, // Require login
			array(
				'rate_limit' => true,
				'capability' => 'moderate_fictopolis',
			)
		);

		// Author: send a message to moderation about a restriction (authenticated only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_send_moderation_message',
			array( __CLASS__, 'ajax_send_moderation_message' ),
			true, // Require login
			array(
				'rate_limit' => true,
				'capability' => 'read',
			)
		);

		// Load moderation thread chat data (author + moderator)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_get_moderation_thread',
			array( __CLASS__, 'ajax_get_moderation_thread' ),
			true, // Require login
			array(
				'rate_limit' => true,
				'capability' => 'read',
			)
		);

		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_get_block_comparison',
			array( __CLASS__, 'ajax_get_block_comparison' ),
			true, // Require login
			array(
				'rate_limit' => true,
				'capability' => 'moderate_fictopolis',
			)
		);

		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_toggle_chapter_block_ajax',
			array( __CLASS__, 'ajax_toggle_chapter_block' ),
			true, // Require login
			array(
				'rate_limit' => true,
				'capability' => 'moderate_fictopolis',
			)
		);

		// Moderator: take action on a moderation message (mod/admin only)
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_mod_message_action',
			array( __CLASS__, 'ajax_mod_message_action' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'moderate_fictopolis',
			)
		);

		// Moderator: send chat reply in a moderation message thread.
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_send_moderation_reply',
			array( __CLASS__, 'ajax_send_moderation_reply' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'moderate_fictopolis',
			)
		);

		// Moderator: toggle chat open/closed for a blocked target.
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_toggle_mod_chat',
			array( __CLASS__, 'ajax_toggle_mod_chat' ),
			true, // Require login
			array(
				'rate_limit'  => true,
				'capability'  => 'moderate_fictopolis',
			)
		);
	}

	/**
	 * AJAX: Bulk change the author for multiple stories.
	 *
	 * @since 1.2.0
	 * @return void Sends JSON response.
	 */
	public static function ajax_bulk_change_author() {
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'nonce', 'story_ids', 'new_author_id' ),
			array()
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response( $params->get_error_code(), $params->get_error_message(), 400 );
		}

		// Verify nonce
		$nonce = sanitize_text_field( $params['nonce'] );
		if ( ! wp_verify_nonce( $nonce, 'fictop_bulk_change_author_nonce' ) && ! wp_verify_nonce( $nonce, 'fictop_bulk_change_author' ) ) {
			Fictop_AJAX_Security::send_error_response( 'invalid_nonce', __( 'Security check failed.', 'fictopolis' ), 403 );
		}

		$story_ids = is_array( $params['story_ids'] ) ? array_map( 'absint', $params['story_ids'] ) : array();
		$new_author_id = absint( $params['new_author_id'] );
		$moderator_id = get_current_user_id();

		if ( empty( $story_ids ) ) {
			Fictop_AJAX_Security::send_error_response( 'no_stories', __( 'No stories were selected.', 'fictopolis' ), 400 );
		}

		// Verify the new author is a valid user
		$new_author = get_user_by( 'id', $new_author_id );
		if ( ! $new_author ) {
			Fictop_AJAX_Security::send_error_response( 'invalid_user', __( 'The selected new author is not a valid user.', 'fictopolis' ), 404 );
		}

		$updated_count = 0;
		$errors = array();

		foreach ( $story_ids as $story_id ) {
			$story = get_post( $story_id );
			if ( ! $story || 'fictopolis_story' !== $story->post_type ) {
				$errors[] = sprintf(
					/* translators: %d: story ID */
					__( 'Story ID %d not found.', 'fictopolis' ),
					$story_id
				);
				continue;
			}

			$original_author_id = absint( $story->post_author );

			// Don't do anything if the author is already correct
			if ( $original_author_id === $new_author_id ) {
				$updated_count++;
				continue;
			}

			$result = wp_update_post( array(
				'ID' => $story_id,
				'post_author' => $new_author_id,
			), true );

			if ( is_wp_error( $result ) ) {
				$errors[] = sprintf(
					/* translators: 1: story ID, 2: error message */
					__( 'Failed to update story %1$d: %2$s', 'fictopolis' ),
					$story_id,
					$result->get_error_message()
				);
			} else {
				// The previous author must not keep the right to edit the chapters.
				$chapter_ids = get_posts(
					array(
						'post_type'      => 'fictopolis_chapter',
						'post_parent'    => $story_id,
						'author'         => $original_author_id,
						'post_status'    => 'any',
						'posts_per_page' => -1,
						'fields'         => 'ids',
					)
				);
				foreach ( $chapter_ids as $chapter_id ) {
					wp_update_post(
						array(
							'ID'          => $chapter_id,
							'post_author' => $new_author_id,
						)
					);
				}

				// Add to audit log
				$log_entry = array(
					'timestamp'      => current_time( 'timestamp', true ),
					'moderator_id'   => $moderator_id,
					'original_author_id' => $original_author_id,
					'new_author_id'  => $new_author_id,
				);
				add_post_meta( $story_id, '_fictop_author_change_log', $log_entry );

				$original_author = get_userdata( $original_author_id );
				Fictop_Moderation_Log::insert(
					$moderator_id,
					'author_changed',
					'story',
					$story_id,
					( $original_author ? $original_author->display_name : '#' . $original_author_id ) . ' → ' . $new_author->display_name
				);
				$updated_count++;
			}
		}

		if ( $updated_count > 0 && empty( $errors ) ) {
			Fictop_AJAX_Security::send_success_response(
				array( 'updated_count' => $updated_count ),
				sprintf(
					/* translators: %d: number of stories updated. */
					_n( '%d story has been successfully updated.', '%d stories have been successfully updated.', $updated_count, 'fictopolis' ),
					$updated_count
				)
			);
		} else {
			$error_message = sprintf(
				/* translators: 1: number of stories updated, 2: number of errors */
				__( 'Stories updated: %1$d. Errors: %2$d.', 'fictopolis' ),
				$updated_count,
				count( $errors )
			);
			$error_message .= ' ' . implode( ' ', $errors );
			Fictop_AJAX_Security::send_error_response( 'bulk_update_errors', $error_message, 500 );
		}
	}

	/**
	 * AJAX: Bulk apply a genre to multiple stories.
	 *
	 * @since 1.2.0
	 * @return void Sends JSON response.
	 */
	public static function ajax_bulk_apply_genre() {
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'nonce', 'story_ids' ),
			array( 'genre_id', 'genre_ids' )
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response( $params->get_error_code(), $params->get_error_message(), 400 );
		}

		// Verify nonce
		$nonce = sanitize_text_field( $params['nonce'] );
		if ( ! wp_verify_nonce( $nonce, 'fictop_bulk_apply_genre_nonce' ) && ! wp_verify_nonce( $nonce, 'fictop_bulk_apply_genre' ) ) {
			Fictop_AJAX_Security::send_error_response( 'invalid_nonce', __( 'Security check failed.', 'fictopolis' ), 403 );
		}

		$story_ids = is_array( $params['story_ids'] ) ? array_map( 'absint', $params['story_ids'] ) : array();
		$genre_ids = array();
		if ( ! empty( $params['genre_ids'] ) && is_array( $params['genre_ids'] ) ) {
			$genre_ids = array_filter( array_map( 'absint', $params['genre_ids'] ) );
		} elseif ( ! empty( $params['genre_id'] ) ) {
			$genre_ids = array( absint( $params['genre_id'] ) );
		}

		if ( empty( $story_ids ) ) {
			Fictop_AJAX_Security::send_error_response( 'no_stories', __( 'No stories were selected.', 'fictopolis' ), 400 );
		}

		if ( empty( $genre_ids ) ) {
			Fictop_AJAX_Security::send_error_response( 'invalid_genre', __( 'Please select at least one genre.', 'fictopolis' ), 400 );
		}

		$genres = get_terms( array(
			'taxonomy'   => 'fictopolis_genre',
			'hide_empty' => false,
			'include'    => $genre_ids,
		) );

		if ( empty( $genres ) || is_wp_error( $genres ) ) {
			Fictop_AJAX_Security::send_error_response( 'invalid_genre', __( 'The selected genre is not valid.', 'fictopolis' ), 404 );
		}

		$updated_count = 0;
		foreach ( $story_ids as $story_id ) {
			if ( 'fictopolis_story' !== get_post_type( $story_id ) ) {
				continue;
			}

			// true for append
			wp_set_post_terms( $story_id, $genre_ids, 'fictopolis_genre', true );
			if ( class_exists( 'Fictop_Translations' ) && Fictop_Translations::is_enabled() ) {
				Fictop_Translations::sync_story_classification( $story_id );
			}
			if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
				Fictop_Search_Index::update_index( $story_id );
			}
			if ( class_exists( 'Fictop_Cache' ) && method_exists( 'Fictop_Cache', 'invalidate_story' ) ) {
				Fictop_Cache::invalidate_story( $story_id );
			}
			$updated_count++;
		}

		$genre_names = implode( ', ', wp_list_pluck( $genres, 'name' ) );

		Fictop_AJAX_Security::send_success_response(
			array( 'updated_count' => $updated_count ),
			sprintf(
				/* translators: %1$s: genre names, %2$d: number of stories. */
				_n( 'Genre "%1$s" has been applied to %2$d story.', 'Genres "%1$s" have been applied to %2$d stories.', $updated_count, 'fictopolis' ),
				$genre_names,
				$updated_count
			)
		);
	}

	/**
	 * AJAX: Bulk change the status for multiple stories.
	 *
	 * @since 1.2.0
	 * @return void Sends JSON response.
	 */
	public static function ajax_bulk_change_status() {
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'nonce', 'story_ids', 'status_id' ),
			array()
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response( $params->get_error_code(), $params->get_error_message(), 400 );
		}

		// Verify nonce
		$nonce = sanitize_text_field( $params['nonce'] );
		if ( ! wp_verify_nonce( $nonce, 'fictop_bulk_change_status_nonce' ) && ! wp_verify_nonce( $nonce, 'fictop_bulk_change_status' ) ) {
			Fictop_AJAX_Security::send_error_response( 'invalid_nonce', __( 'Security check failed.', 'fictopolis' ), 403 );
		}

		$story_ids = is_array( $params['story_ids'] ) ? array_map( 'absint', $params['story_ids'] ) : array();
		$status_id = absint( $params['status_id'] );

		if ( empty( $story_ids ) ) {
			Fictop_AJAX_Security::send_error_response( 'no_stories', __( 'No stories were selected.', 'fictopolis' ), 400 );
		}

		// Verify the status exists
		$status = get_term( $status_id, 'fictopolis_status' );
		if ( ! $status || is_wp_error( $status ) ) {
			Fictop_AJAX_Security::send_error_response( 'invalid_status', __( 'The selected status is not valid.', 'fictopolis' ), 404 );
		}

		$updated_count = 0;
		foreach ( $story_ids as $story_id ) {
			if ( 'fictopolis_story' !== get_post_type( $story_id ) ) {
				continue;
			}

			// false for append, to overwrite existing status
			wp_set_post_terms( $story_id, $status_id, 'fictopolis_status', false );
			if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
				Fictop_Search_Index::update_index( $story_id );
			}
			if ( class_exists( 'Fictop_Cache' ) && method_exists( 'Fictop_Cache', 'invalidate_story' ) ) {
				Fictop_Cache::invalidate_story( $story_id );
			}
			$updated_count++;
		}

		Fictop_AJAX_Security::send_success_response(
			array( 'updated_count' => $updated_count ),
			sprintf(
				/* translators: %1$s: status name, %2$d: number of stories. */
				_n( 'Status "%1$s" has been set for %2$d story.', 'Status "%1$s" has been set for %2$d stories.', $updated_count, 'fictopolis' ),
				$status->name,
				$updated_count
			)
		);
	}

	/**
	 * AJAX: Handle asynchronous image uploads.
	 *
	 * Processes an image upload, resizes and converts it, and returns the URL.
	 *
	 * @since 2.1.0
	 * @return void Sends JSON response.
	 */
	public static function ajax_image_upload() {
		// Get and validate parameters
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'upload_file_key', 'context' ),
			array()
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		if ( ! fictop_get_image_upload_settings()['enabled'] ) {
			Fictop_AJAX_Security::send_error_response(
				'uploads_disabled',
				__( 'Image uploads are disabled.', 'fictopolis' ),
				403
			);
		}

		$file_key = sanitize_key( $params['upload_file_key'] );
		$context = sanitize_text_field( $params['context'] );

		// Double-check that a file was actually sent
		if ( empty( $_FILES[ $file_key ] ) || UPLOAD_ERR_NO_FILE === $_FILES[ $file_key ]['error'] ) {
			Fictop_AJAX_Security::send_error_response(
				'no_file_uploaded',
				__( 'No file was uploaded. Please select a file and try again.', 'fictopolis' ),
				400
			);
		}

		// Use the existing image upload handler function
		$errors = array();
		$upload_result = fictop_handle_image_upload( $file_key, $context, $errors );

		// Check for errors from the handler
		if ( ! empty( $errors ) ) {
			Fictop_AJAX_Security::send_error_response(
				'upload_error',
				implode( ' ', $errors ),
				400
			);
		}

		// Check for a valid result
		if ( is_null( $upload_result ) || empty( $upload_result['url'] ) ) {
			Fictop_AJAX_Security::send_error_response(
				'upload_failed',
				__( 'An unknown error occurred during upload.', 'fictopolis' ),
				500
			);
		}

		// Success! Send back the URL.
		Fictop_AJAX_Security::send_success_response(
			array(
				'url' => $upload_result['url'],
			),
			__( 'Image uploaded successfully.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Record unified interaction.
	 *
	 * Supports: like, remove_like, dislike, remove_dislike, rating, remove_rating, read, remove_read.
	 * Public endpoint (anonymous + authenticated).
	 *
	 * @since 1.6.0
	 * @return void Sends JSON response.
	 */
	public static function ajax_record_interaction() {
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'chapter_id', 'type' ),
			array( 'value', 'anonymous_uuid' )
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		$user_id    = get_current_user_id();
		$chapter_id = absint( $params['chapter_id'] );
		$type       = sanitize_key( $params['type'] );
		$value      = isset( $params['value'] ) ? floatval( $params['value'] ) : 0;
		$anonymous_uuid = isset( $params['anonymous_uuid'] ) ? sanitize_text_field( $params['anonymous_uuid'] ) : '';

		if ( ! $chapter_id ) {
			Fictop_AJAX_Security::send_error_response(
				'invalid_chapter',
				__( 'Invalid chapter.', 'fictopolis' ),
				400
			);
		}

		$chapter = get_post( $chapter_id );
		if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type ) {
			Fictop_AJAX_Security::send_error_response(
				'chapter_not_found',
				__( 'Chapter not found.', 'fictopolis' ),
				404
			);
		}

		if ( ! fictop_current_user_can_view_post( $chapter_id ) ) {
			Fictop_AJAX_Security::send_error_response(
				'chapter_not_found',
				__( 'Chapter not found.', 'fictopolis' ),
				404
			);
		}

		if ( ! $user_id && in_array( $type, array( 'like', 'dislike', 'rating' ), true ) && ! Fictop_Rate_Limit::can_anonymous_vote( $chapter_id, $anonymous_uuid ) ) {
			Fictop_AJAX_Security::send_error_response(
				'too_many_votes',
				__( 'Too many votes on this chapter from your network. Log in to vote.', 'fictopolis' ),
				429
			);
		}

		$result = null;

		switch ( $type ) {
			case 'like':
				$result = Fictop_Interactions::record_like( $chapter_id, $user_id, $anonymous_uuid );
				break;
			case 'remove_like':
				$result = Fictop_Interactions::remove_like( $chapter_id, $user_id, $anonymous_uuid );
				break;
			case 'dislike':
				$result = Fictop_Interactions::record_dislike( $chapter_id, $user_id, $anonymous_uuid );
				break;
			case 'remove_dislike':
				$result = Fictop_Interactions::remove_dislike( $chapter_id, $user_id, $anonymous_uuid );
				break;
			case 'rating':
				$result = Fictop_Interactions::record_rating( $chapter_id, $value, $user_id, $anonymous_uuid );
				break;
			case 'remove_rating':
				$result = Fictop_Interactions::remove_rating( $chapter_id, $user_id, $anonymous_uuid );
				break;
			case 'read':
				if ( ! $user_id ) {
					$result = array(
						'success' => true,
						'changed' => false,
						'stats'   => Fictop_Interactions::get_chapter_stats( $chapter_id ),
					);
					break;
				}
				$result = Fictop_Interactions::record_read( $chapter_id, $user_id );
				break;
			case 'remove_read':
				if ( ! $user_id ) {
					$result = array(
						'success' => true,
						'changed' => false,
						'stats'   => Fictop_Interactions::get_chapter_stats( $chapter_id ),
					);
					break;
				}
				$result = Fictop_Interactions::remove_read( $chapter_id, $user_id );
				break;
			default:
				Fictop_AJAX_Security::send_error_response(
					'invalid_interaction_type',
					__( 'Invalid interaction type.', 'fictopolis' ),
					400
				);
		}

		if ( is_wp_error( $result ) ) {
			Fictop_AJAX_Security::send_error_response(
				$result->get_error_code(),
				$result->get_error_message(),
				400
			);
		}

		// Interaction methods already return stats for like/dislike/rating paths.
		// Reuse those to avoid an extra DB read on every request.
		$stats = ( isset( $result['stats'] ) && is_array( $result['stats'] ) )
			? $result['stats']
			: Fictop_Interactions::get_chapter_stats( $chapter_id );

		Fictop_AJAX_Security::send_success_response(
			array(
				'type'    => $type,
				'stats'   => $stats,
				'changed' => isset( $result['changed'] ) ? (bool) $result['changed'] : true,
			),
			__( 'Interaction recorded successfully.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Record chapter view.
	 *
	 * Public endpoint (used by both anonymous and authenticated users).
	 *
	 * @since 1.6.0
	 * @return void Sends JSON response.
	 */
	public static function ajax_record_view() {
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'chapter_id' ),
			array( 'story_id' )
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		$chapter_id = absint( $params['chapter_id'] );
		$story_id   = isset( $params['story_id'] ) ? absint( $params['story_id'] ) : 0;
		if ( ! $chapter_id ) {
			Fictop_AJAX_Security::send_error_response(
				'invalid_chapter',
				__( 'Invalid chapter.', 'fictopolis' ),
				400
			);
		}

		$result = Fictop_Interactions::record_view( $chapter_id, $story_id );
		if ( is_wp_error( $result ) ) {
			Fictop_AJAX_Security::send_error_response(
				$result->get_error_code(),
				$result->get_error_message(),
				400
			);
		}

		$stats = Fictop_Interactions::get_chapter_stats( $chapter_id );
		Fictop_AJAX_Security::send_success_response(
			array(
				'stats'   => $stats,
				'skipped' => isset( $result['skipped'] ) ? (bool) $result['skipped'] : false,
			),
			__( 'View recorded successfully.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Sync localStorage interactions with database.
	 *
	 * Authenticated users only.
	 *
	 * @since 1.6.0
	 * @return void Sends JSON response.
	 */
	public static function ajax_sync_interactions() {
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array(),
			array( 'local_data', 'anonymous_uuid' )
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		$user_id = get_current_user_id();
		$local_raw = isset( $params['local_data'] ) ? $params['local_data'] : array();
		$local_data = array();

		if ( is_string( $local_raw ) && '' !== $local_raw ) {
			$decoded = json_decode( $local_raw, true );
			$local_data = is_array( $decoded ) ? $decoded : array();
		} elseif ( is_array( $local_raw ) ) {
			$local_data = $local_raw;
		}

		$anonymous_uuid = isset( $params['anonymous_uuid'] ) ? sanitize_text_field( $params['anonymous_uuid'] ) : '';
		$result = Fictop_Interactions::sync_on_login( $user_id, $local_data, $anonymous_uuid );
		Fictop_AJAX_Security::send_success_response(
			$result,
			__( 'Interactions synchronized successfully.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Toggle follow
	 *
	 * Authenticated users only.
	 *
	 * @since 1.0.15
	 * @return void Sends JSON response.
	 */
	public static function ajax_toggle_follow() {
		// Get and validate parameters
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'post_id' ),
			array( 'follow_type', 'anonymous_uuid', 'email' )
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		$post_id        = absint( $params['post_id'] );
		$user_id        = get_current_user_id();
		$anonymous_uuid = isset( $params['anonymous_uuid'] ) ? sanitize_text_field( $params['anonymous_uuid'] ) : '';
		$follow_type    = isset( $params['follow_type'] ) ? sanitize_key( $params['follow_type'] ) : 'post';

		if ( ! in_array( $follow_type, array( 'post', 'author' ), true ) ) {
			$follow_type = 'post';
		}

		// Toggle follow
		if ( 'author' === $follow_type ) {
			$result = Fictop_Follows::toggle_author_follow( $user_id, $post_id, $anonymous_uuid );
		} else {
			$result = Fictop_Follows::toggle_follow( $user_id, $post_id, $anonymous_uuid );
		}

		if ( ! isset( $result['success'] ) || ! $result['success'] ) {
			Fictop_AJAX_Security::send_error_response(
				'follow_failed',
				isset( $result['error'] ) ? $result['error'] : __( 'Failed to toggle follow.', 'fictopolis' ),
				400
			);
		}

		// Determine the story ID (for email subscription operations).
		$post          = 'author' === $follow_type ? null : get_post( $post_id );
		$story_id      = $post_id;
		$target_id     = $post_id;
		$email_type    = 'author' === $follow_type ? 'author' : 'story';
		$follow_count  = 0;

		if ( 'author' !== $follow_type ) {
			if ( $post && 'fictopolis_chapter' === $post->post_type && $post->post_parent ) {
				$story_id = absint( $post->post_parent );
			}
			if ( $post && Fictop_Series::POST_TYPE === $post->post_type ) {
				$email_type = 'series';
			}
			$target_id    = $story_id;
			$follow_count = Fictop_Follows::get_follow_count( $story_id );
		} else {
			$follow_count = Fictop_Follows::get_author_follow_count( $post_id );
		}

		// Handle email subscription based on follow state.
		$email_message      = '';
		$email_unsubscribed = false;
		$unsubscribed_email = '';

		if ( ! empty( $params['email'] ) && class_exists( 'Fictop_Email_Subscriptions' ) ) {
			$email = sanitize_email( $params['email'] );

			if ( is_email( $email ) ) {
				if ( $result['is_followed'] ) {
					// Follow: subscribe email to story updates.
					$sub_result = Fictop_Email_Subscriptions::subscribe_from_follow( $email, $target_id, $email_type );
					$email_message = is_wp_error( $sub_result ) ? $sub_result->get_error_message() : $sub_result['message'];
				} else {
					// Unfollow: remove email subscription if it exists.
					$email_unsubscribed = Fictop_Email_Subscriptions::unsubscribe_on_unfollow( $email, $target_id, $email_type );
					if ( $email_unsubscribed ) {
						$unsubscribed_email = $email;
					}
				}
			}
		}

		// Build response message.
		if ( $result['is_followed'] ) {
			$message = trim( __( 'Follow added!', 'fictopolis' ) . ' ' . $email_message );
		} elseif ( $email_unsubscribed ) {
			$message = sprintf(
				/* translators: %s: email address */
				__( 'Unfollow successful. "%s" will no longer receive email alerts.', 'fictopolis' ),
				$unsubscribed_email
			);
		} else {
			$message = __( 'Follow removed.', 'fictopolis' );
		}

		// Return success
		Fictop_AJAX_Security::send_success_response(
			array(
				'is_followed'        => $result['is_followed'],
				'email_unsubscribed' => $email_unsubscribed,
				'follow_count'       => $follow_count,
				'story_id'           => $story_id,
				'follow_type'        => $follow_type,
			),
			$message
		);
	}

	// ajax_subscribe_email() removed in 1.8.0 — email subscription
	// is now handled via the follow toggle with optional email param.

	/**
	 * AJAX: Get chapter statistics in batch
	 *
	 * Optimized batch loading to prevent N+1 queries.
	 * Returns ratings, likes, and user-specific states for multiple chapters.
	 *
	 * @since 1.0.15
	 * @return void Sends JSON response.
	 */
	public static function ajax_get_chapter_stats() {
		// Get and validate parameters
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'chapter_ids' ),
			array()
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		// Parse chapter IDs (should be comma-separated string or array)
		$chapter_ids = $params['chapter_ids'];
		if ( is_string( $chapter_ids ) ) {
			$chapter_ids = explode( ',', $chapter_ids );
		}
		$chapter_ids = array_map( 'absint', (array) $chapter_ids );
		$chapter_ids = array_filter( $chapter_ids );

		if ( empty( $chapter_ids ) ) {
			Fictop_AJAX_Security::send_error_response(
				'no_chapter_ids',
				__( 'No chapter IDs provided.', 'fictopolis' ),
				400
			);
		}

		// Limit to 50 chapters per request
		if ( count( $chapter_ids ) > 50 ) {
			$chapter_ids = array_slice( $chapter_ids, 0, 50 );
		}

		$stats = Fictop_Interactions::batch_get_chapter_stats( $chapter_ids );
		$user_states = array();

		if ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
			$all_user_interactions = Fictop_Interactions::get_all_user_interactions( $user_id );

			foreach ( (array) $all_user_interactions as $key => $entry ) {
				if ( ! is_array( $entry ) || ! preg_match( '/^story_(\d+)_chapter_(\d+)$/', (string) $key, $matches ) ) {
					continue;
				}

				$chapter_id = absint( $matches[2] ?? 0 );
				if ( ! $chapter_id || ! in_array( $chapter_id, $chapter_ids, true ) ) {
					continue;
				}

				$user_states[ $chapter_id ] = array(
					'like'    => ! empty( $entry['like'] ),
					'dislike' => ! empty( $entry['dislike'] ),
					'rating'  => isset( $entry['rating'] ) ? floatval( $entry['rating'] ) : null,
					'read'    => ! empty( $entry['read'] ),
					'viewed'  => true,
				);
			}
		}

		// Return stats
		Fictop_AJAX_Security::send_success_response(
			array(
				'stats'       => $stats,
				'user_states' => $user_states,
			),
			__( 'Stats loaded successfully.', 'fictopolis' )
		);
	}


	/**
	 * AJAX: Delete notification
	 *
	 * Permanently deletes a notification from the database.
	 * Authenticated users only.
	 *
	 * @since 1.0.15
	 * @return void Sends JSON response.
	 */
	public static function ajax_delete_notification() {
		// Get and validate parameters
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'notification_id' ),
			array()
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		$notification_id = absint( $params['notification_id'] );
		$user_id = get_current_user_id();

		if ( ! $notification_id ) {
			Fictop_AJAX_Security::send_error_response(
				'invalid_notification',
				__( 'Invalid notification ID.', 'fictopolis' ),
				400
			);
		}

		// Delete notification
		$result = Fictop_Notifications::delete_notification( $notification_id, $user_id );

		if ( ! $result ) {
			Fictop_AJAX_Security::send_error_response(
				'delete_failed',
				__( 'Failed to delete notification. It may not exist or belong to another user.', 'fictopolis' ),
				400
			);
		}

		// Get updated unread count
		$unread_count = Fictop_Notifications::get_unread_count( $user_id );

		// Return success with updated count
		Fictop_AJAX_Security::send_success_response(
			array( 'unread_count' => $unread_count ),
			__( 'Notification dismissed.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Get notifications with pagination
	 *
	 * Retrieves paginated notifications for the current user.
	 * Authenticated users only.
	 *
	 * @since 1.0.15
	 * @return void Sends JSON response.
	 */
	public static function ajax_get_notifications() {
		// Get and validate parameters
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array(),
			array( 'offset' )
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		$offset   = isset( $params['offset'] ) ? absint( $params['offset'] ) : 0;
		$per_page = 30;
		$user_id  = get_current_user_id();

		// Get notifications
		$notifications = Fictop_Notifications::get_user_notifications( $user_id, false, $per_page, $offset );

		// Format notifications for frontend
		$formatted_notifications = array();
		foreach ( $notifications as $notification ) {
			$formatted_notifications[] = array(
				'id'            => $notification->id,
				'type'          => $notification->type,
				'message'       => $notification->message,
				'created_at'    => $notification->created_at,
				'relative_time' => Fictop_Notifications::get_relative_time( $notification->created_at ),
				'is_read'       => (bool) $notification->is_read,
				'data'          => ! empty( $notification->data ) ? json_decode( $notification->data, true ) : array(),
			);
		}

		$total_count  = Fictop_Notifications::get_total_count( $user_id );
		$unread_count = Fictop_Notifications::get_unread_count( $user_id );
		$next_offset  = $offset + $per_page;

		// Return notifications
		Fictop_AJAX_Security::send_success_response(
			array(
				'notifications' => $formatted_notifications,
				'offset'        => $offset,
				'next_offset'   => $next_offset,
				'total_count'   => $total_count,
				'unread_count'  => $unread_count,
				'has_more'      => $next_offset < $total_count,
			),
			__( 'Notifications loaded successfully.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Load user follows with pagination
	 *
	 * Retrieves paginated follows for the current user.
	 * Authenticated users only.
	 *
	 * @since 1.0.15
	 * @return void Sends JSON response.
	 */
	public static function ajax_load_user_follows() {
		// Get and validate parameters
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'offset', 'follow_type' ),
			array()
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		$offset        = absint( $params['offset'] );
		$follow_type = sanitize_text_field( $params['follow_type'] );
		$user_id       = get_current_user_id();

		// Validate follow_type — must be 'story' or 'chapter'
		$allowed_types = array( 'story', 'chapter', 'series' );
		if ( ! in_array( $follow_type, $allowed_types, true ) ) {
			Fictop_AJAX_Security::send_error_response(
				'invalid_follow_type',
				__( 'Invalid follow type. Must be "story" or "chapter".', 'fictopolis' ),
				400
			);
		}

		// Get follows (20 per page)
		$per_page  = 20;
		$follows = Fictop_Follows::get_user_follows( $user_id, $follow_type, $per_page, $offset );

		// Get total count for has_more calculation
		$total_count = Fictop_Follows::get_follows_count( $user_id, $follow_type );

		if ( 'story' === $follow_type && function_exists( 'fictop_preload_story_card_index_data' ) ) {
			$preload_ids = array();
			foreach ( $follows as $follow ) {
				$story_id = isset( $follow['post_id'] ) ? absint( $follow['post_id'] ) : 0;
				if ( $story_id ) {
					$preload_ids[] = $story_id;
				}
			}

			if ( ! empty( $preload_ids ) ) {
				fictop_preload_story_card_index_data( array_values( array_unique( $preload_ids ) ) );
			}
		}

		// Build HTML for each follow
		$html_output = '';
		foreach ( $follows as $follow ) {
			if ( 'chapter' === $follow_type ) {
				$html_output .= Fictop_Follows::render_chapter_follow_item( $follow );
			} elseif ( 'series' === $follow_type ) {
				$html_output .= Fictop_Follows::render_series_follow_item( $follow );
			} else {
				$html_output .= Fictop_Follows::render_story_follow_item( $follow );
			}
		}

		// Calculate has_more
		$has_more = ( $offset + $per_page ) < $total_count;

		// Return success response
		Fictop_AJAX_Security::send_success_response(
			array(
				'html'        => $html_output,
				'count'       => count( $follows ),
				'total_count' => $total_count,
				'has_more'    => $has_more,
			),
			__( 'Follows loaded successfully.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Mark notification as read
	 *
	 * Marks a single notification as read.
	 * Authenticated users only.
	 *
	 * @since 1.0.16
	 * @return void Sends JSON response.
	 */
	public static function ajax_mark_notification_read() {
		// Get and validate parameters
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'notification_id' ),
			array()
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		$notification_id = absint( $params['notification_id'] );
		$user_id = get_current_user_id();

		if ( ! $notification_id ) {
			Fictop_AJAX_Security::send_error_response(
				'invalid_notification',
				__( 'Invalid notification ID.', 'fictopolis' ),
				400
			);
		}

		// Mark as read
		$result = Fictop_Notifications::mark_as_read( $notification_id, $user_id );

		if ( ! $result ) {
			Fictop_AJAX_Security::send_error_response(
				'mark_failed',
				__( 'Failed to mark notification as read.', 'fictopolis' ),
				400
			);
		}

		// Get updated unread count
		$unread_count = Fictop_Notifications::get_unread_count( $user_id );

		Fictop_AJAX_Security::send_success_response(
			array( 'unread_count' => $unread_count ),
			__( 'Notification marked as read.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Mark all notifications as read
	 *
	 * Marks all notifications as read for the current user.
	 * Authenticated users only.
	 *
	 * @since 1.0.16
	 * @return void Sends JSON response.
	 */
	public static function ajax_mark_all_notifications_read() {
		$user_id = get_current_user_id();

		// Mark all as read
		$result = Fictop_Notifications::mark_all_as_read( $user_id );

		if ( ! $result ) {
			Fictop_AJAX_Security::send_error_response(
				'mark_failed',
				__( 'Failed to mark notifications as read.', 'fictopolis' ),
				400
			);
		}

		Fictop_AJAX_Security::send_success_response(
			array( 'unread_count' => 0 ),
			__( 'All notifications marked as read.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Clear all notifications except co-author invites
	 *
	 * Deletes all notifications for the current user, preserving
	 * co-author and series invites that require a response.
	 * Authenticated users only.
	 *
	 * @since 1.0.16
	 * @return void Sends JSON response.
	 */
	public static function ajax_clear_all_notifications() {
		$user_id = get_current_user_id();

		Fictop_Notifications::delete_clearable_notifications( $user_id );

		$unread_count = Fictop_Notifications::get_unread_count( $user_id );
		$total_count  = Fictop_Notifications::get_total_count( $user_id );

		Fictop_AJAX_Security::send_success_response(
			array(
				'unread_count' => $unread_count,
				'total_count'  => $total_count,
			),
			__( 'Notifications cleared.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Get unread notification count
	 *
	 * Retrieves the count of unread notifications.
	 * Authenticated users only.
	 *
	 * @since 1.0.16
	 * @return void Sends JSON response.
	 */
	public static function ajax_get_unread_count() {
		$user_id = get_current_user_id();
		$unread_count = Fictop_Notifications::get_unread_count( $user_id );

		Fictop_AJAX_Security::send_success_response(
			array( 'unread_count' => $unread_count ),
			__( 'Unread count retrieved.', 'fictopolis' )
		);
	}

	/**
	 * AJAX: Report content
	 *
	 * Allows users to report inappropriate content.
	 * Public endpoint with stricter rate limits.
	 *
	 * @since 1.0.16
	 * @return void Sends JSON response.
	 */
	public static function ajax_report_content() {
		$reporting_enabled = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_report', true ) : true;
		if ( ! $reporting_enabled ) {
			Fictop_AJAX_Security::send_error_response(
				'reporting_disabled',
				__( 'Content reporting is currently disabled.', 'fictopolis' ),
				403
			);
		}

		// Get and validate parameters
		$params = Fictop_AJAX_Security::get_ajax_parameters(
			array( 'post_id', 'post_type' ),
			array( 'reason', 'details', 'recaptcha_token', 'anonymous_uuid' )
		);

		if ( is_wp_error( $params ) ) {
			Fictop_AJAX_Security::send_error_response(
				$params->get_error_code(),
				$params->get_error_message(),
				400
			);
		}

		$post_id   = absint( $params['post_id'] );
		$post_type = sanitize_key( $params['post_type'] );
		$allowed_post_types = array( 'fictopolis_story', 'fictopolis_chapter', 'fictop_collection', 'comment' );
		if ( ! in_array( $post_type, $allowed_post_types, true ) ) {
			Fictop_AJAX_Security::send_error_response(
				'invalid_post_type',
				__( 'Invalid content type.', 'fictopolis' ),
				400
			);
		}

		$reason = isset( $params['reason'] ) ? sanitize_key( $params['reason'] ) : 'other';
		$valid_reasons = array( 'spam', 'harassment', 'inappropriate', 'inappropriate_content', 'copyright', 'rating_mismatch', 'other' );
		if ( ! in_array( $reason, $valid_reasons, true ) ) {
			Fictop_AJAX_Security::send_error_response(
				'invalid_reason',
				__( 'Invalid report reason.', 'fictopolis' ),
				400
			);
		}

		$details = isset( $params['details'] ) ? sanitize_textarea_field( $params['details'] ) : '';
		if ( strlen( $details ) > 1000 ) {
			Fictop_AJAX_Security::send_error_response(
				'invalid_details',
				__( 'Details must be less than 1000 characters.', 'fictopolis' ),
				400
			);
		}
		if ( 'other' === $reason && '' === trim( $details ) ) {
			Fictop_AJAX_Security::send_error_response(
				'missing_details',
				__( 'Please provide details when selecting Other.', 'fictopolis' ),
				400
			);
		}

		// Validate content exists and matches expected type.
		if ( 'comment' === $post_type ) {
			$comment = get_comment( $post_id );
			if ( ! $comment ) {
				Fictop_AJAX_Security::send_error_response(
					'invalid_post',
					__( 'Content not found.', 'fictopolis' ),
					404
				);
			}
		} else {
			$post      = get_post( $post_id );
			$is_hidden = 'fictop_collection' === $post_type && ! Fictop_Collections::can_view( $post_id, get_current_user_id() );
			if ( ! $post || $post_type !== $post->post_type || $is_hidden ) {
				Fictop_AJAX_Security::send_error_response(
					'invalid_post',
					__( 'Content not found.', 'fictopolis' ),
					404
				);
			}
		}

		$reporter_id = is_user_logged_in() ? get_current_user_id() : 0;
		$reporter_ip = Fictop_Rate_Limit::get_ip_address();
		$anonymous_uuid = isset( $params['anonymous_uuid'] ) ? sanitize_text_field( $params['anonymous_uuid'] ) : '';
		$is_anonymous = ( 0 === $reporter_id );

		if ( $reporter_id > 0 && Fictop_Blacklist::is_reporter_blacklisted( $reporter_id ) ) {
			Fictop_AJAX_Security::send_error_response(
				'report_not_allowed',
				__( 'You are unable to submit reports at this time.', 'fictopolis' ),
				403
			);
		}

		if ( $is_anonymous && '' !== $reporter_ip && Fictop_Blacklist::is_reporter_blacklisted_by_ip( $reporter_ip ) ) {
			Fictop_AJAX_Security::send_error_response(
				'report_not_allowed',
				__( 'You are unable to submit reports at this time.', 'fictopolis' ),
				403
			);
		}

		$allow_anonymous_reports = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'allow_anonymous_reports', false ) : false;
		if ( $is_anonymous && ! $allow_anonymous_reports ) {
			Fictop_AJAX_Security::send_error_response(
				'login_required',
				__( 'Anonymous reports are disabled. Please log in to report content.', 'fictopolis' ),
				401
			);
		}

		$settings = get_option( 'fictop_settings', array() );
		$recaptcha_require_logged_in = ! empty( $settings['recaptcha_require_logged_in'] );
		$should_verify_recaptcha = $is_anonymous || $recaptcha_require_logged_in;

		if ( $should_verify_recaptcha ) {
			if ( ! fictop_has_recaptcha_keys() ) {
				Fictop_AJAX_Security::send_error_response(
					'recaptcha_not_configured',
					__( 'reCAPTCHA is not configured. Please contact the site administrator.', 'fictopolis' ),
					500
				);
			}

			$recaptcha_token = isset( $params['recaptcha_token'] ) ? sanitize_text_field( $params['recaptcha_token'] ) : '';
			$recaptcha_result = fictop_verify_recaptcha( $recaptcha_token );
			if ( is_wp_error( $recaptcha_result ) ) {
				Fictop_AJAX_Security::send_error_response(
					$recaptcha_result->get_error_code(),
					$recaptcha_result->get_error_message(),
					400
				);
			}
		}

		if ( class_exists( 'Fictop_Database_Setup' ) ) {
			$table_result = Fictop_Database_Setup::ensure_reports_table();
			if ( is_wp_error( $table_result ) ) {
				Fictop_AJAX_Security::send_error_response(
					'report_failed',
					__( 'Failed to submit report. Please try again.', 'fictopolis' ),
					500
				);
			}
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'fictop_reports';
		$content_revision = fictop_get_report_revision_token( $post_id, $post_type );

		if ( $reporter_id > 0 ) {
			$duplicate = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table_name}
					WHERE reported_item_id = %d
					AND reported_item_type = %s
					AND reporter_id = %d
					AND content_revision = %s",
					$post_id,
					$post_type,
					$reporter_id,
					$content_revision
				)
			);
		} else {
			$duplicate_sql = "SELECT id FROM {$table_name}
				WHERE reported_item_id = %d
				AND reported_item_type = %s
				AND content_revision = %s";
			$duplicate_values = array(
				$post_id,
				$post_type,
				$content_revision,
			);

			if ( '' !== $anonymous_uuid ) {
				$duplicate_sql .= ' AND anonymous_uuid = %s';
				$duplicate_values[] = $anonymous_uuid;
			} else {
				$duplicate_sql .= ' AND reporter_ip = %s';
				$duplicate_values[] = $reporter_ip;
			}

			$duplicate = $wpdb->get_var(
				$wpdb->prepare( $duplicate_sql, $duplicate_values )
			);
		}

		if ( $duplicate ) {
			Fictop_AJAX_Security::send_error_response(
				'duplicate_report',
				__( 'You have already reported this version of the content. You can report it again after it receives a qualifying update.', 'fictopolis' ),
				409
			);
		}

		$reason_label = self::get_report_reason_label( $reason );

		$result = $wpdb->insert(
			$table_name,
			array(
				'reported_item_id'   => $post_id,
				'reported_item_type' => $post_type,
				'reporter_id'        => $reporter_id,
				'anonymous_uuid'     => $anonymous_uuid,
				'reporter_ip'        => $reporter_ip,
				'content_revision'   => $content_revision,
				'reason'             => $reason_label,
				'details'            => $details,
				'status'             => 'pending',
				'created_at'         => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $result ) {
			Fictop_AJAX_Security::send_error_response(
				'report_failed',
				__( 'Failed to submit report. Please try again.', 'fictopolis' ),
				500
			);
		}

		do_action( 'fictop_content_reported', $post_id, $post_type, $reason, $details, $reporter_id );

		Fictop_AJAX_Security::send_success_response(
			array( 'report_id' => $wpdb->insert_id ),
			__( 'Report submitted successfully. Thank you for helping keep our community safe.', 'fictopolis' )
		);
	}

	/**
	 * Get human-readable label for report reason.
	 *
	 * @since 1.0.16
	 * @param string $reason Reason code.
	 * @return string
	 */
	private static function get_report_reason_label( $reason ) {
		$labels = function_exists( 'fictop_get_report_reason_labels' ) ? fictop_get_report_reason_labels() : array();
		$labels['inappropriate_content'] = isset( $labels['inappropriate'] ) ? $labels['inappropriate'] : __( 'Inappropriate Content', 'fictopolis' );

		return isset( $labels[ $reason ] ) ? $labels[ $reason ] : __( 'Other', 'fictopolis' );
	}

	/**
	 * AJAX handler: Toggle featured status on a story.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function ajax_toggle_featured() {
		$story_id = isset( $_POST['story_id'] ) ? absint( $_POST['story_id'] ) : 0;

		if ( ! $story_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid story ID.', 'fictopolis' ) ) );
		}

		$post = get_post( $story_id );
		if ( ! $post || 'fictopolis_story' !== $post->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Story not found.', 'fictopolis' ) ) );
		}

		$mode = Fictop_Settings::get_setting( 'featured_mode', 'manual' );
		if ( 'automatic' === $mode ) {
			wp_send_json_error( array( 'message' => __( 'Manual featuring is not available in automatic mode.', 'fictopolis' ) ) );
		}

		$result = Fictop_Featured_Stories::toggle_featured( $story_id );

		wp_send_json_success( $result );
	}

	/**
	 * Check whether current user owns the requested moderation target.
	 *
	 * @since 2.4.0
	 * @param string $target_type Target type.
	 * @param int    $target_id   Target ID.
	 * @param int    $user_id     Current user ID.
	 * @return bool
	 */
	private static function user_owns_moderation_target( $target_type, $target_id, $user_id ) {
		$target_type = sanitize_key( $target_type );
		$target_id   = absint( $target_id );
		$user_id     = absint( $user_id );

		if ( ! $target_id || ! $user_id ) {
			return false;
		}

		if ( 'story' === $target_type || 'chapter' === $target_type ) {
			$post = get_post( $target_id );
			return ( $post && absint( $post->post_author ) === $user_id );
		}

		if ( 'user' === $target_type ) {
			return $target_id === $user_id;
		}

		return false;
	}

	/**
	 * Normalize moderation thread context to a supported value.
	 *
	 * @since 2.5.0
	 * @param string $thread_context Raw context.
	 * @return string
	 */
	private static function normalize_thread_context( $thread_context ) {
		$thread_context = sanitize_key( (string) $thread_context );
		return in_array( $thread_context, array( 'restriction', 'direct_profile' ), true ) ? $thread_context : 'restriction';
	}

	/**
	 * Build a normalized payload entry for moderation chat responses.
	 *
	 * @since 2.4.0
	 * @param array $entry     Raw DB entry row.
	 * @param int   $author_id Thread author ID.
	 * @return array
	 */
	private static function build_thread_entry_payload( $entry, $author_id ) {
		$sender_id   = isset( $entry['sender_id'] ) ? absint( $entry['sender_id'] ) : 0;
		$sender_role = isset( $entry['sender_role'] ) ? sanitize_key( $entry['sender_role'] ) : 'system';
		$sender_name = __( 'System', 'fictopolis' );

		if ( 'author' === $sender_role ) {
			$author_user = get_userdata( $author_id );
			$sender_name = $author_user ? $author_user->display_name : __( 'Author', 'fictopolis' );
		} elseif ( 'moderator' === $sender_role ) {
			$moderator = $sender_id ? get_userdata( $sender_id ) : null;
			$sender_name = $moderator ? $moderator->display_name : __( 'Moderator', 'fictopolis' );
		}

		$created_at = isset( $entry['created_at'] ) ? (string) $entry['created_at'] : '';
		$created_ts = $created_at ? strtotime( $created_at ) : 0;

		return array(
			'id'         => isset( $entry['id'] ) ? absint( $entry['id'] ) : 0,
			'sender_id'  => $sender_id,
			'sender_role'=> $sender_role,
			'sender_name'=> $sender_name,
			'message'    => isset( $entry['message'] ) ? (string) $entry['message'] : '',
			'created_at' => $created_at,
			'created_human' => $created_ts ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $created_ts ) : '',
		);
	}

	/**
	 * Load moderation chat thread data for author or moderator view.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public static function ajax_get_moderation_thread() {
		if ( ! class_exists( 'Fictop_Moderation_Messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Messages system is not available.', 'fictopolis' ) ) );
		}

		$current_user_id = get_current_user_id();
		$message_id      = isset( $_POST['message_id'] ) ? absint( $_POST['message_id'] ) : 0;
		$target_type     = isset( $_POST['target_type'] ) ? sanitize_key( wp_unslash( $_POST['target_type'] ) ) : '';
		$target_id       = isset( $_POST['target_id'] ) ? absint( $_POST['target_id'] ) : 0;
		$thread_context  = isset( $_POST['thread_context'] ) ? self::normalize_thread_context( wp_unslash( $_POST['thread_context'] ) ) : 'restriction';
		$is_moderator    = current_user_can( 'manage_options' ) || current_user_can( 'moderate_fictopolis' );
		$is_moderator_view = false;
		$thread          = null;

		if ( $message_id > 0 ) {
			$thread = Fictop_Moderation_Messages::get_message( $message_id );
			if ( ! $thread ) {
				wp_send_json_error( array( 'message' => __( 'Message thread not found.', 'fictopolis' ) ) );
			}

			$thread_author_id = isset( $thread['author_id'] ) ? absint( $thread['author_id'] ) : 0;
			if ( ! $is_moderator && $thread_author_id !== $current_user_id ) {
				wp_send_json_error( array( 'message' => __( 'You do not have permission to access this thread.', 'fictopolis' ) ) );
			}

			$is_moderator_view = $is_moderator && $thread_author_id !== $current_user_id;
			$thread_context    = isset( $thread['thread_context'] ) ? self::normalize_thread_context( $thread['thread_context'] ) : 'restriction';
		} else {
			$valid_types = array( 'story', 'chapter', 'user' );
			if ( ! in_array( $target_type, $valid_types, true ) || ! $target_id ) {
				wp_send_json_error( array( 'message' => __( 'Invalid moderation target.', 'fictopolis' ) ) );
			}

			if ( $is_moderator && 'direct_profile' === $thread_context && 'user' === $target_type ) {
				$is_moderator_view = true;
				$target_user       = get_userdata( $target_id );
				if ( ! $target_user ) {
					wp_send_json_error( array( 'message' => __( 'Target user not found.', 'fictopolis' ) ) );
				}

				$thread = Fictop_Moderation_Messages::get_active_message( $target_id, 'user', $target_id, 'direct_profile' );
				if ( ! $thread ) {
					$chat_closed = function_exists( 'fictop_is_mod_chat_closed' ) ? fictop_is_mod_chat_closed( 'user', $target_id ) : false;
					wp_send_json_success(
						array(
							'thread_id'            => 0,
							'status'               => '',
							'target_type'          => 'user',
							'target_id'            => $target_id,
							'thread_context'       => 'direct_profile',
							'is_open'              => false,
							'can_send'             => ! $chat_closed,
							'is_restricted'        => false,
							'is_moderator_view'    => true,
							'unread_for_author'    => false,
							'unread_for_moderator' => false,
							'entries'              => array(),
						)
					);
				}
			} else {
				if ( ! self::user_owns_moderation_target( $target_type, $target_id, $current_user_id ) ) {
					wp_send_json_error( array( 'message' => __( 'You do not own this content.', 'fictopolis' ) ) );
				}

				$thread = Fictop_Moderation_Messages::get_active_message( $current_user_id, $target_type, $target_id, $thread_context );
				if ( ! $thread ) {
					$is_restricted = false;
					$can_send      = false;

					if ( 'restriction' === $thread_context ) {
						$restriction_context = function_exists( 'fictop_get_restriction_context' )
							? fictop_get_restriction_context( $target_type, $target_id )
							: array( 'is_restricted' => false );
						$is_restricted = ! empty( $restriction_context['is_restricted'] );
						$can_send      = $is_restricted;
					}

					if ( $can_send && class_exists( 'Fictop_Blacklist' ) && Fictop_Blacklist::is_message_sender_blacklisted( $current_user_id ) ) {
						$can_send = false;
					}

					if ( $can_send && function_exists( 'fictop_is_mod_chat_closed' ) && fictop_is_mod_chat_closed( $target_type, $target_id ) ) {
						$can_send = false;
					}

					wp_send_json_success(
						array(
							'thread_id'            => 0,
							'status'               => '',
							'target_type'          => $target_type,
							'target_id'            => $target_id,
							'thread_context'       => $thread_context,
							'is_open'              => false,
							'can_send'             => $can_send,
							'is_restricted'        => $is_restricted,
							'is_moderator_view'    => false,
							'unread_for_author'    => false,
							'unread_for_moderator' => false,
							'entries'              => array(),
						)
					);
				}
			}
		}

		$thread_id = absint( $thread['id'] );
		$entries   = Fictop_Moderation_Messages::get_message_entries( $thread_id, false );
		$author_id = absint( $thread['author_id'] );
		$thread_context = isset( $thread['thread_context'] ) ? self::normalize_thread_context( $thread['thread_context'] ) : $thread_context;

		$payload_entries = array();
		foreach ( $entries as $entry ) {
			$payload_entries[] = self::build_thread_entry_payload( $entry, $author_id );
		}

		if ( $is_moderator_view ) {
			if ( ! empty( $thread['unread_for_moderator'] ) ) {
				Fictop_Moderation_Messages::mark_thread_read_for_moderator( $thread_id );
				$thread['unread_for_moderator'] = 0;
			}
		} elseif ( $author_id === $current_user_id && ! empty( $thread['unread_for_author'] ) ) {
			Fictop_Moderation_Messages::mark_thread_read_for_author( $thread_id );
			$thread['unread_for_author'] = 0;
		}

		$target_type       = isset( $thread['target_type'] ) ? sanitize_key( $thread['target_type'] ) : '';
		$target_id         = isset( $thread['target_id'] ) ? absint( $thread['target_id'] ) : 0;
		$status            = isset( $thread['status'] ) ? sanitize_key( $thread['status'] ) : '';
		$is_open           = 'unread' === $status;
		$is_restricted     = false;
		$author_can_send   = false;
		$is_chat_closed    = function_exists( 'fictop_is_mod_chat_closed' ) ? fictop_is_mod_chat_closed( $target_type, $target_id ) : false;
		$is_blacklisted    = class_exists( 'Fictop_Blacklist' ) && Fictop_Blacklist::is_message_sender_blacklisted( $current_user_id );

		if ( 'restriction' === $thread_context ) {
			$restriction_context = function_exists( 'fictop_get_restriction_context' )
				? fictop_get_restriction_context( $target_type, $target_id )
				: array( 'is_restricted' => false );
			$is_restricted   = ! empty( $restriction_context['is_restricted'] );
			$author_can_send = $is_open && $is_restricted && ! $is_blacklisted && ! $is_chat_closed;
		} else {
			$author_can_send = $is_open
				&& 'user' === $target_type
				&& $target_id === $current_user_id
				&& ! $is_blacklisted
				&& ! $is_chat_closed;
		}

		wp_send_json_success(
			array(
				'thread_id'            => $thread_id,
				'status'               => $status,
				'target_type'          => $target_type,
				'target_id'            => $target_id,
				'thread_context'       => $thread_context,
				'is_open'              => $is_open,
				'can_send'             => $is_moderator_view ? ( $is_open && ! $is_chat_closed ) : $author_can_send,
				'is_restricted'        => $is_restricted,
				'is_moderator_view'    => $is_moderator_view,
				'unread_for_author'    => ! empty( $thread['unread_for_author'] ),
				'unread_for_moderator' => ! empty( $thread['unread_for_moderator'] ),
				'entries'              => $payload_entries,
			)
		);
	}

	/**
	 * Handle author submitting a moderation message about a restriction.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function ajax_send_moderation_message() {
		$target_type = isset( $_POST['target_type'] ) ? sanitize_text_field( wp_unslash( $_POST['target_type'] ) ) : '';
		$target_id   = isset( $_POST['target_id'] ) ? absint( $_POST['target_id'] ) : 0;
		$message     = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$thread_context = isset( $_POST['thread_context'] ) ? self::normalize_thread_context( wp_unslash( $_POST['thread_context'] ) ) : 'restriction';

		$valid_types = array( 'story', 'chapter', 'user' );
		if ( ! in_array( $target_type, $valid_types, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid target type.', 'fictopolis' ) ) );
		}

		if ( ! $target_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid target.', 'fictopolis' ) ) );
		}

		$current_user_id = get_current_user_id();
		$is_moderator    = current_user_can( 'manage_options' ) || current_user_can( 'moderate_fictopolis' );

		if ( ! $is_moderator && class_exists( 'Fictop_Blacklist' ) && Fictop_Blacklist::is_message_sender_blacklisted( $current_user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are unable to send messages at this time.', 'fictopolis' ) ) );
		}

		// Check whether the moderator has closed the chat for this target.
		if ( function_exists( 'fictop_is_mod_chat_closed' ) && fictop_is_mod_chat_closed( $target_type, $target_id ) ) {
			wp_send_json_error( array( 'message' => __( 'The moderation team has closed the chat for this item.', 'fictopolis' ) ) );
		}

		$message_length = function_exists( 'mb_strlen' ) ? mb_strlen( $message ) : strlen( $message );
		if ( $message_length < 1 || $message_length > 1000 ) {
			wp_send_json_error( array( 'message' => __( 'Message must be between 1 and 1000 characters.', 'fictopolis' ) ) );
		}

		if ( ! class_exists( 'Fictop_Moderation_Messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'An error occurred. Please try again.', 'fictopolis' ) ) );
		}

		$result = null;

		if ( 'direct_profile' === $thread_context ) {
			if ( 'user' !== $target_type ) {
				wp_send_json_error( array( 'message' => __( 'Direct moderation messages must target a user profile.', 'fictopolis' ) ) );
			}

			if ( $is_moderator ) {
				$result = Fictop_Moderation_Messages::send_direct_profile_message( $target_id, $current_user_id, $message );
			} else {
				if ( $target_id !== $current_user_id ) {
					wp_send_json_error( array( 'message' => __( 'You can only reply to messages sent to your own account.', 'fictopolis' ) ) );
				}
				$result = Fictop_Moderation_Messages::send_author_message( $current_user_id, $target_type, $target_id, $message, 'direct_profile' );
			}
		} else {
			// Validate ownership.
			if ( 'story' === $target_type || 'chapter' === $target_type ) {
				$post = get_post( $target_id );
				if ( ! $post || absint( $post->post_author ) !== $current_user_id ) {
					wp_send_json_error( array( 'message' => __( 'You do not own this content.', 'fictopolis' ) ) );
				}
			} elseif ( 'user' === $target_type && $target_id !== $current_user_id ) {
				wp_send_json_error( array( 'message' => __( 'You can only message about your own account.', 'fictopolis' ) ) );
			}

			// Validate target is still restricted.
			$ctx = function_exists( 'fictop_get_restriction_context' ) ? fictop_get_restriction_context( $target_type, $target_id ) : array( 'is_restricted' => false );
			if ( empty( $ctx['is_restricted'] ) ) {
				wp_send_json_error( array( 'message' => __( 'This item is no longer restricted.', 'fictopolis' ) ) );
			}

			$result = Fictop_Moderation_Messages::send_author_message( $current_user_id, $target_type, $target_id, $message, 'restriction' );
		}

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$thread_id = isset( $result['message_id'] ) ? absint( $result['message_id'] ) : 0;

		if (
			$thread_id > 0
			&& 'direct_profile' === $thread_context
			&& $is_moderator
			&& class_exists( 'Fictop_Notifications' )
		) {
			$notification_message = sprintf(
				/* translators: %s: message text */
				__( 'Moderation sent you a direct message: %s', 'fictopolis' ),
				$message
			);

			Fictop_Notifications::create_notification(
				$target_id,
				Fictop_Notifications::TYPE_MOD_MESSAGE_REPLY,
				$notification_message
			);
		}

		wp_send_json_success(
			array(
				'message'   => __( 'Message sent successfully.', 'fictopolis' ),
				'thread_id' => $thread_id,
				'thread_context' => $thread_context,
			)
		);
	}

	/**
	 * Render a comparison cell value.
	 *
	 * @since 2.3.0
	 * @param array  $row Row definition from fictop_get_block_comparison_rows().
	 * @param string $side Either old or new.
	 * @return string
	 */
	private static function render_block_comparison_cell( $row, $side ) {
		$value_key = 'old' === $side ? 'old_value' : 'new_value';
		$value     = isset( $row[ $value_key ] ) ? (string) $row[ $value_key ] : '';

		if ( 'image' === $row['type'] ) {
			if ( '' === $value ) {
				return '<span class="fictop-comparison-empty">' . esc_html__( 'No cover image', 'fictopolis' ) . '</span>';
			}

			return sprintf(
				'<div class="fictop-comparison-cover"><img src="%1$s" alt="%2$s"></div><div class="fictop-comparison-url"><a href="%1$s" target="_blank" rel="noopener noreferrer">%3$s</a></div>',
				esc_url( $value ),
				esc_attr__( 'Cover image preview', 'fictopolis' ),
				esc_html__( 'Open image', 'fictopolis' )
			);
		}

		if ( '' === $value ) {
			return '<span class="fictop-comparison-empty">' . esc_html__( 'None', 'fictopolis' ) . '</span>';
		}

		if ( 'longtext' === $row['type'] ) {
			return '<div class="fictop-comparison-text">' . nl2br( esc_html( $value ) ) . '</div>';
		}

		return '<span>' . esc_html( $value ) . '</span>';
	}

	/**
	 * Build the moderator comparison HTML for a blocked story.
	 *
	 * @since 2.3.0
	 * @param int $story_id Story ID.
	 * @return string
	 */
	private static function build_block_comparison_html( $story_id ) {
		$rows         = function_exists( 'fictop_get_block_comparison_rows' ) ? fictop_get_block_comparison_rows( $story_id ) : array();
		$snapshot     = function_exists( 'fictop_get_block_snapshot' ) ? fictop_get_block_snapshot( $story_id ) : array();
		$revision_url = function_exists( 'fictop_get_revision_compare_url' ) ? fictop_get_revision_compare_url( $story_id ) : '';
		$changed_rows = array_values(
			array_filter(
				$rows,
				static function ( $row ) {
					return ! empty( $row['changed'] );
				}
			)
		);

		$changed_count = count( $changed_rows );

		ob_start();
		?>
		<div class="fictop-block-comparison">
			<div class="fictop-block-comparison-header">
				<h4><?php esc_html_e( 'Blocked Story Comparison', 'fictopolis' ); ?></h4>
				<?php if ( ! empty( $snapshot['snapshot_time'] ) ) : ?>
					<p class="description">
						<?php
						printf(
							/* translators: %s: formatted snapshot date */
							esc_html__( 'Baseline captured on %s.', 'fictopolis' ),
							esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $snapshot['snapshot_time'] ) )
						);
						?>
					</p>
				<?php endif; ?>
				<?php if ( $revision_url ) : ?>
					<p><a href="<?php echo esc_url( $revision_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open WordPress revision comparison', 'fictopolis' ); ?></a></p>
				<?php endif; ?>
			</div>

			<table class="widefat striped fictop-comparison-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Field', 'fictopolis' ); ?></th>
						<th><?php esc_html_e( 'Blocked Snapshot', 'fictopolis' ); ?></th>
						<th><?php esc_html_e( 'Current Version', 'fictopolis' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $changed_rows as $row ) : ?>
						<?php
						$row_class = 'changed';
						$old_class = 'snapshot-value';
						$new_class = 'current-value';
						$show_native_diff = isset( $row['key'] ) && 'post_excerpt' === $row['key'];
						?>
						<?php if ( $show_native_diff ) : ?>
							<?php
							$native_diff = wp_text_diff( (string) $row['old_value'], (string) $row['new_value'] );
							?>
							<tr class="comparison-row <?php echo esc_attr( $row_class ); ?> fictop-native-diff-row">
								<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
								<td colspan="2" class="fictop-native-diff-cell">
									<?php
									if ( $native_diff ) {
										echo wp_kses_post( $native_diff );
									} else {
										echo '<p class="description">' . esc_html__( 'No text diff output is available for this field.', 'fictopolis' ) . '</p>';
									}
									?>
								</td>
							</tr>
						<?php else : ?>
							<tr class="comparison-row <?php echo esc_attr( $row_class ); ?>">
								<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
								<td class="<?php echo esc_attr( $old_class ); ?>"><?php echo wp_kses_post( self::render_block_comparison_cell( $row, 'old' ) ); ?></td>
								<td class="<?php echo esc_attr( $new_class ); ?>"><?php echo wp_kses_post( self::render_block_comparison_cell( $row, 'new' ) ); ?></td>
							</tr>
						<?php endif; ?>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( 0 === $changed_count ) : ?>
				<p class="description"><?php esc_html_e( 'No changes were detected between the snapshot and the current story state.', 'fictopolis' ); ?></p>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Handle loading the blocked-story comparison for moderators.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function ajax_get_block_comparison() {
		$message_id = isset( $_POST['message_id'] ) ? absint( $_POST['message_id'] ) : 0;

		if ( ! $message_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid message.', 'fictopolis' ) ) );
		}

		if ( ! class_exists( 'Fictop_Moderation_Messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'An error occurred.', 'fictopolis' ) ) );
		}

		$message = Fictop_Moderation_Messages::get_message( $message_id );
		if ( ! $message ) {
			wp_send_json_error( array( 'message' => __( 'Message not found.', 'fictopolis' ) ) );
		}

		$story_id = absint( $message['target_id'] );
		if ( 'story' !== $message['target_type'] || ! $story_id ) {
			wp_send_json_error( array( 'message' => __( 'No blocked-story comparison is available for this message.', 'fictopolis' ) ) );
		}

		$snapshot_rows = function_exists( 'fictop_get_block_snapshot' ) ? fictop_get_block_snapshot( $story_id ) : array();

		if ( empty( $snapshot_rows ) ) {
			wp_send_json_error( array( 'message' => __( 'No block snapshot was found for this story.', 'fictopolis' ) ) );
		}

		$has_reviewable_changes = false;
		if ( function_exists( 'fictop_story_has_reviewable_modifications' ) ) {
			$has_reviewable_changes = fictop_story_has_reviewable_modifications( $story_id );
		} elseif ( function_exists( 'fictop_story_has_block_snapshot_changes' ) ) {
			$has_reviewable_changes = fictop_story_has_block_snapshot_changes( $story_id );
		}

		if ( ! $has_reviewable_changes ) {
			wp_send_json_error( array( 'message' => __( 'No saved modifications were detected yet.', 'fictopolis' ) ) );
		}

		wp_send_json_success(
			array(
				'message_id' => $message_id,
				'html'       => self::build_block_comparison_html( $story_id ),
			)
		);
	}

	/**
	 * Handle moderator blocking or unblocking a chapter from frontend controls.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function ajax_toggle_chapter_block() {
		$chapter_id         = isset( $_POST['chapter_id'] ) ? absint( $_POST['chapter_id'] ) : 0;
		$block_reason       = isset( $_POST['block_reason'] ) ? sanitize_text_field( wp_unslash( $_POST['block_reason'] ) ) : 'other';
		$block_reason_text  = isset( $_POST['block_reason_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['block_reason_text'] ) ) : '';
		$moderator_id       = get_current_user_id();

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		if ( ! $chapter_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid chapter.', 'fictopolis' ) ) );
		}

		$chapter = get_post( $chapter_id );
		if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Chapter not found.', 'fictopolis' ) ) );
		}

		$is_blocked = function_exists( 'fictop_is_chapter_blocked' ) ? fictop_is_chapter_blocked( $chapter_id ) : false;

		if ( $is_blocked ) {
			if ( function_exists( 'fictop_unblock_chapter' ) ) {
				fictop_unblock_chapter( $chapter_id, $moderator_id );
			}

			$post_status  = get_post_status( $chapter_id );
			$status_class = 'publish' === $post_status ? 'published' : ( 'future' === $post_status ? 'future' : 'draft' );
			$status_label = 'publish' === $post_status ? __( 'Visible', 'fictopolis' ) : ( 'future' === $post_status ? __( 'Scheduled', 'fictopolis' ) : __( 'Hidden', 'fictopolis' ) );

			wp_send_json_success(
				array(
					'message'      => __( 'Chapter unblocked successfully.', 'fictopolis' ),
					'chapter_id'   => $chapter_id,
					'is_blocked'   => false,
					'post_status'  => $post_status,
					'status_class' => $status_class,
					'status_label' => $status_label,
				)
			);
		}

		if ( '' === $block_reason ) {
			wp_send_json_error( array( 'message' => __( 'Please choose a block reason.', 'fictopolis' ) ) );
		}

		$normalized_reason = function_exists( 'fictop_normalize_block_reason_code' ) ? fictop_normalize_block_reason_code( $block_reason, '' ) : trim( $block_reason );
		if ( '' === $normalized_reason ) {
			wp_send_json_error( array( 'message' => __( 'Invalid block reason.', 'fictopolis' ) ) );
		}

		if ( function_exists( 'fictop_block_reason_text_exceeds_limit' ) && fictop_block_reason_text_exceeds_limit( $block_reason_text ) ) {
			wp_send_json_error( array( 'message' => __( 'Additional block details must be 500 characters or fewer.', 'fictopolis' ) ) );
		}

		$normalized_reason_text = function_exists( 'fictop_normalize_block_reason_text' ) ? fictop_normalize_block_reason_text( $block_reason_text ) : sanitize_textarea_field( $block_reason_text );

		if ( function_exists( 'fictop_block_chapter' ) ) {
			fictop_block_chapter( $chapter_id, $normalized_reason, $moderator_id, $normalized_reason_text );
		}

		wp_send_json_success(
			array(
				'message'         => __( 'Chapter blocked successfully.', 'fictopolis' ),
				'chapter_id'      => $chapter_id,
				'is_blocked'      => true,
				'post_status'     => get_post_status( $chapter_id ),
				'status_class'    => 'blocked',
				'status_label'    => __( 'Blocked', 'fictopolis' ),
				'reason_label'    => function_exists( 'fictop_get_block_reason_label' ) ? fictop_get_block_reason_label( $normalized_reason ) : $normalized_reason,
				'reason_text'     => $normalized_reason_text,
				'reason_message'  => function_exists( 'fictop_get_blocked_chapter_message' ) ? fictop_get_blocked_chapter_message( $chapter_id ) : '',
			)
		);
	}

	/**
	 * Handle moderator taking action on a moderation message.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function ajax_mod_message_action() {
		$message_id    = isset( $_POST['message_id'] ) ? absint( $_POST['message_id'] ) : 0;
		$action_type   = isset( $_POST['action_type'] ) ? sanitize_text_field( wp_unslash( $_POST['action_type'] ) ) : '';
		$internal_note = isset( $_POST['internal_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['internal_note'] ) ) : '';
		$author_reply  = isset( $_POST['author_reply'] ) ? sanitize_textarea_field( wp_unslash( $_POST['author_reply'] ) ) : '';

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		if ( ! $message_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid message ID.', 'fictopolis' ) ) );
		}

		$valid_actions = array( 'unblock', 'ignore', 'delete' );
		if ( ! in_array( $action_type, $valid_actions, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid action.', 'fictopolis' ) ) );
		}

		if ( ! class_exists( 'Fictop_Moderation_Messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'An error occurred.', 'fictopolis' ) ) );
		}

		$msg = Fictop_Moderation_Messages::get_message( $message_id );
		if ( ! $msg ) {
			wp_send_json_error( array( 'message' => __( 'Message not found.', 'fictopolis' ) ) );
		}

		if ( in_array( $msg['status'], array( 'resolved', 'deleted' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'This message has already been closed.', 'fictopolis' ) ) );
		}

		$mod_id      = get_current_user_id();
		$target_type = $msg['target_type'];
		$target_id   = absint( $msg['target_id'] );
		$author_id   = absint( $msg['author_id'] );
		$thread_context = isset( $msg['thread_context'] ) ? self::normalize_thread_context( $msg['thread_context'] ) : 'restriction';

		$is_restricted = false;
		if ( 'restriction' === $thread_context ) {
			if ( 'story' === $target_type ) {
				$is_restricted = function_exists( 'fictop_is_story_blocked' ) ? fictop_is_story_blocked( $target_id ) : false;
			} elseif ( 'chapter' === $target_type ) {
				$is_restricted = function_exists( 'fictop_is_chapter_blocked' ) ? fictop_is_chapter_blocked( $target_id ) : false;
			} elseif ( 'user' === $target_type ) {
				$is_restricted = ( '1' === get_user_meta( $target_id, 'fictop_banned', true ) );
			}
		}

		$new_status = $msg['status'];

		switch ( $action_type ) {
			case 'unblock':
				if ( 'direct_profile' === $thread_context ) {
					wp_send_json_error( array( 'message' => __( 'Direct profile conversations do not support unblocking actions.', 'fictopolis' ) ) );
				}

				if ( ! $is_restricted ) {
					wp_send_json_error( array( 'message' => __( 'This target is already unblocked.', 'fictopolis' ) ) );
				}

				// Unblock the target.
				if ( 'story' === $target_type ) {
					if ( function_exists( 'fictop_unblock_story' ) ) {
						fictop_unblock_story( $target_id, $mod_id );
					}
				} elseif ( 'chapter' === $target_type ) {
					if ( function_exists( 'fictop_unblock_chapter' ) ) {
						fictop_unblock_chapter( $target_id, $mod_id );
					}
				} elseif ( 'user' === $target_type ) {
					$user = get_userdata( $target_id );
					if ( ! $user || ! Fictop_Roles_Caps::can_current_user_change_target_status( $user ) ) {
						wp_send_json_error( array( 'message' => __( 'You cannot change status for users with equal or higher rank.', 'fictopolis' ) ) );
					}
					Fictop_Users_Admin::unban_user( $user );
				}
				Fictop_Moderation_Messages::update_status( $message_id, 'resolved', $mod_id, $internal_note, $author_reply );
				if ( function_exists( 'fictop_clear_restriction_reply_message' ) ) {
					fictop_clear_restriction_reply_message( $target_type, $target_id );
				}
				$new_status = 'resolved';

				// Notify author.
				if ( class_exists( 'Fictop_Notifications' ) ) {
					$title = 'user' === $target_type ? '' : get_the_title( $target_id );
					$reply_suffix = $author_reply
						? ' ' . sprintf(
							/* translators: %s: moderator reply text */
							__( 'Moderator reply: %s', 'fictopolis' ),
							$author_reply
						)
						: '';
					$notification_msg = $title
						? sprintf(
							/* translators: 1: content type, 2: content title, 3: moderator reply, or empty */
							__( 'Your %1$s "%2$s" has been unblocked.%3$s', 'fictopolis' ),
							$target_type,
							$title,
							$reply_suffix
						)
						: sprintf( /* translators: %s: moderator reply, or empty */ __( 'Your account has been unsuspended.%s', 'fictopolis' ), $reply_suffix );
					Fictop_Notifications::create_notification(
						$author_id,
						Fictop_Notifications::TYPE_MOD_MESSAGE_UNBLOCKED,
						$notification_msg,
						array(),
						true
					);
				}
				break;

			case 'ignore':
				if ( 'ignored' === $msg['status'] ) {
					wp_send_json_error( array( 'message' => __( 'This message is already ignored.', 'fictopolis' ) ) );
				}

				Fictop_Moderation_Messages::update_status( $message_id, 'ignored', $mod_id, $internal_note, $author_reply );
				if ( 'restriction' === $thread_context && function_exists( 'fictop_set_restriction_reply_message' ) ) {
					fictop_set_restriction_reply_message( $target_type, $target_id, $author_reply );
				}
				$new_status = 'ignored';
				if ( 'restriction' === $thread_context && 'story' === $target_type ) {
					delete_post_meta( $target_id, '_fictop_re_review_requested' );
				}

				// Notify author.
				if ( class_exists( 'Fictop_Notifications' ) ) {
					$title = 'user' === $target_type ? '' : get_the_title( $target_id );
					$reply_suffix = $author_reply
						? ' ' . sprintf(
							/* translators: %s: moderator reply text */
							__( 'Moderator reply: %s', 'fictopolis' ),
							$author_reply
						)
						: '';
					$notification_msg = $title
						? sprintf(
							/* translators: 1: content title, 2: moderator reply, or empty */
							__( 'Your message regarding "%1$s" has been reviewed. The restriction remains in place.%2$s', 'fictopolis' ),
							$title,
							$reply_suffix
						)
						: (
							'direct_profile' === $thread_context
								? sprintf(
									/* translators: %s: moderator reply, or empty */
									__( 'Your direct conversation with moderation has been closed.%s', 'fictopolis' ),
									$reply_suffix
								)
								: sprintf(
									/* translators: %s: moderator reply, or empty */
									__( 'Your message regarding your account suspension has been reviewed. The restriction remains in place.%s', 'fictopolis' ),
									$reply_suffix
								)
						);
					Fictop_Notifications::create_notification(
						$author_id,
						Fictop_Notifications::TYPE_MOD_MESSAGE_IGNORED,
						$notification_msg
					);
				}

				// Log the action.
				if ( class_exists( 'Fictop_Moderation_Log' ) ) {
					Fictop_Moderation_Log::insert( $mod_id, 'message_ignored', $target_type, $target_id, $internal_note );
				}
				break;

			case 'delete':
				Fictop_Moderation_Messages::update_status( $message_id, 'deleted', $mod_id, $internal_note, $author_reply );
				if ( 'restriction' === $thread_context && function_exists( 'fictop_set_restriction_reply_message' ) ) {
					fictop_set_restriction_reply_message( $target_type, $target_id, $author_reply );
				}
				$new_status = 'deleted';
				if ( 'restriction' === $thread_context && 'story' === $target_type ) {
					delete_post_meta( $target_id, '_fictop_re_review_requested' );
				}

				if ( $author_reply && class_exists( 'Fictop_Notifications' ) ) {
					$title = 'user' === $target_type ? '' : get_the_title( $target_id );
					$notification_msg = $title
						? sprintf(
							/* translators: 1: content title, 2: message text */
							__( 'A moderator replied regarding "%1$s": %2$s', 'fictopolis' ),
							$title,
							$author_reply
						)
						: (
							'direct_profile' === $thread_context
								? sprintf(
									/* translators: %s: message text */
									__( 'A moderator replied in your direct conversation: %s', 'fictopolis' ),
									$author_reply
								)
								: sprintf(
									/* translators: %s: message text */
									__( 'A moderator replied regarding your account suspension: %s', 'fictopolis' ),
									$author_reply
								)
						);
					Fictop_Notifications::create_notification(
						$author_id,
						Fictop_Notifications::TYPE_MOD_MESSAGE_DELETED,
						$notification_msg
					);
				}

				// Log the action.
				if ( class_exists( 'Fictop_Moderation_Log' ) ) {
					Fictop_Moderation_Log::insert( $mod_id, 'message_deleted', $target_type, $target_id, $internal_note );
				}
				break;
		}

		$restriction_context = ( 'restriction' === $thread_context && function_exists( 'fictop_get_restriction_context' ) )
			? fictop_get_restriction_context( $target_type, $target_id )
			: array();
		$status_labels = array(
			'unread'   => __( 'Unread', 'fictopolis' ),
			'ignored'  => __( 'Ignored', 'fictopolis' ),
			'resolved' => __( 'Resolved', 'fictopolis' ),
			'deleted'  => __( 'Deleted', 'fictopolis' ),
		);

		wp_send_json_success( array(
			'message'            => __( 'Action completed successfully.', 'fictopolis' ),
			'action_type'        => $action_type,
			'message_id'         => $message_id,
			'new_status'         => $new_status,
			'thread_context'     => $thread_context,
			'status_label'       => isset( $status_labels[ $new_status ] ) ? $status_labels[ $new_status ] : ucfirst( $new_status ),
			'target_type'        => $target_type,
			'target_id'          => $target_id,
			'is_restricted'      => ! empty( $restriction_context['is_restricted'] ),
			'reason_message'     => isset( $restriction_context['reason_message'] ) ? $restriction_context['reason_message'] : '',
			'internal_note'      => $internal_note,
			'author_reply'       => $author_reply,
		) );
	}

	/**
	 * Handle moderator sending a chat reply on an open moderation thread.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public static function ajax_send_moderation_reply() {
		$message_id = isset( $_POST['message_id'] ) ? absint( $_POST['message_id'] ) : 0;
		$reply      = isset( $_POST['reply'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reply'] ) ) : '';
		$moderator_id = get_current_user_id();

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		if ( ! $message_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid message thread.', 'fictopolis' ) ) );
		}

		if ( ! class_exists( 'Fictop_Moderation_Messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Messages system is not available.', 'fictopolis' ) ) );
		}

		$result = Fictop_Moderation_Messages::send_moderator_message( $message_id, $moderator_id, $reply );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$thread = Fictop_Moderation_Messages::get_message( $message_id );
		if ( ! $thread ) {
			wp_send_json_error( array( 'message' => __( 'Message thread not found.', 'fictopolis' ) ) );
		}

		$target_type = isset( $thread['target_type'] ) ? sanitize_key( $thread['target_type'] ) : '';
		$target_id   = isset( $thread['target_id'] ) ? absint( $thread['target_id'] ) : 0;
		$author_id   = isset( $thread['author_id'] ) ? absint( $thread['author_id'] ) : 0;
		$thread_context = isset( $thread['thread_context'] ) ? self::normalize_thread_context( $thread['thread_context'] ) : 'restriction';

		if ( 'restriction' === $thread_context && function_exists( 'fictop_set_restriction_reply_message' ) ) {
			fictop_set_restriction_reply_message( $target_type, $target_id, $reply );
		}

		if ( $author_id > 0 && class_exists( 'Fictop_Notifications' ) ) {
			$title = 'user' === $target_type ? '' : get_the_title( $target_id );
			$notification_msg = $title
				? sprintf(
					/* translators: 1: content title, 2: message text */
					__( 'Moderator replied regarding "%1$s": %2$s', 'fictopolis' ),
					$title,
					$reply
				)
				: (
					'direct_profile' === $thread_context
						? sprintf(
							/* translators: %s: message text */
							__( 'Moderator replied in your direct conversation: %s', 'fictopolis' ),
							$reply
						)
						: sprintf(
							/* translators: %s: message text */
							__( 'Moderator replied regarding your account suspension: %s', 'fictopolis' ),
							$reply
						)
				);

			Fictop_Notifications::create_notification(
				$author_id,
				Fictop_Notifications::TYPE_MOD_MESSAGE_REPLY,
				$notification_msg
			);
		}

		wp_send_json_success(
			array(
				'message'    => __( 'Reply sent successfully.', 'fictopolis' ),
				'message_id' => $message_id,
				'thread_context' => $thread_context,
			)
		);
	}

	/**
	 * Toggle the moderation chat open/closed for a blocked target.
	 *
	 * Moderators can end the chat to prevent authors from sending new messages
	 * about a specific blocked story, chapter, or suspended account. The toggle
	 * can be reversed at any time.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function ajax_toggle_mod_chat() {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		$target_type = isset( $_POST['target_type'] ) ? sanitize_text_field( wp_unslash( $_POST['target_type'] ) ) : '';
		$target_id   = isset( $_POST['target_id'] ) ? absint( $_POST['target_id'] ) : 0;

		$valid_types = array( 'story', 'chapter', 'user' );
		if ( ! in_array( $target_type, $valid_types, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid target type.', 'fictopolis' ) ) );
		}

		if ( ! $target_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid target.', 'fictopolis' ) ) );
		}

		if ( ! function_exists( 'fictop_is_mod_chat_closed' ) ) {
			wp_send_json_error( array( 'message' => __( 'An error occurred.', 'fictopolis' ) ) );
		}

		$is_currently_closed = fictop_is_mod_chat_closed( $target_type, $target_id );
		$new_closed          = ! $is_currently_closed;

		if ( 'story' === $target_type || 'chapter' === $target_type ) {
			if ( $new_closed ) {
				update_post_meta( $target_id, '_fictop_mod_chat_closed', '1' );
			} else {
				delete_post_meta( $target_id, '_fictop_mod_chat_closed' );
			}
		} elseif ( 'user' === $target_type ) {
			if ( $new_closed ) {
				update_user_meta( $target_id, 'fictop_mod_chat_closed', '1' );
			} else {
				delete_user_meta( $target_id, 'fictop_mod_chat_closed' );
			}
		}

		$mod_id = get_current_user_id();
		if ( class_exists( 'Fictop_Moderation_Log' ) ) {
			$log_action = $new_closed ? 'chat_closed' : 'chat_opened';
			Fictop_Moderation_Log::insert( $mod_id, $log_action, $target_type, $target_id, '' );
		}

		wp_send_json_success( array(
			'chat_closed' => $new_closed,
			'target_type' => $target_type,
			'target_id'   => $target_id,
		) );
	}
}
