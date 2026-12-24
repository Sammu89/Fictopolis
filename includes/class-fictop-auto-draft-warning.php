<?php
/**
 * Auto-Draft Warning Handler
 *
 * Handles displaying warnings to users when their story is automatically drafted
 * due to having no visible chapters. Warning is shown only on chapter form pages
 * after hide/delete actions.
 *
 * @package Fictopolis
 * @since 1.0.8
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Auto_Draft_Warning
 *
 * Manages warnings when stories are auto-drafted via chapter actions.
 *
 * @since 1.0.8
 */
class Fictop_Auto_Draft_Warning {

	/**
	 * Initialize the warning handler
	 *
	 * @since 1.0.8
	 */
	public static function init() {
		// Register AJAX handlers for chapter status changes
		add_action( 'wp_ajax_fictop_hide_chapter', array( __CLASS__, 'ajax_hide_chapter' ) );
		add_action( 'wp_ajax_fictop_publish_chapter', array( __CLASS__, 'ajax_publish_chapter' ) );
	}

	/**
	 * AJAX handler for hiding a chapter
	 *
	 * @since 1.0.8
	 */
	public static function ajax_hide_chapter() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'fictop_hide_chapter' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'You must be logged in to hide chapters.', 'fictopolis' ) ) );
		}

		$chapter_id = isset( $_POST['chapter_id'] ) ? absint( $_POST['chapter_id'] ) : 0;

		if ( ! $chapter_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid chapter ID.', 'fictopolis' ) ) );
		}

		$chapter = get_post( $chapter_id );

		// Check if chapter exists
		if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Chapter not found.', 'fictopolis' ) ) );
		}

		// Get the story to check permissions
		$story = get_post( $chapter->post_parent );
		if ( ! $story ) {
			wp_send_json_error( array( 'message' => __( 'Parent story not found.', 'fictopolis' ) ) );
		}

		// Check permissions
		if ( ! fictop_current_user_can_edit( 'chapter', $chapter_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to hide this chapter.', 'fictopolis' ) ) );
		}

		if ( fictop_is_chapter_blocked( $chapter_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Blocked chapters cannot have their visibility changed.', 'fictopolis' ) ) );
		}

		// Check if chapter is published
		if ( 'publish' !== $chapter->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Only visible chapters can be hidden.', 'fictopolis' ) ) );
		}

		// Check if story will auto-draft BEFORE hiding
		$story_will_auto_draft = Fictop_Validation::will_story_auto_draft_if_chapter_removed( $chapter_id );

		// Update chapter status to draft
		$result = wp_update_post( array(
			'ID'          => $chapter_id,
			'post_status' => 'draft',
		) );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to hide chapter.', 'fictopolis' ) ) );
		}

		wp_send_json_success( array(
			'message'               => __( 'Chapter hidden.', 'fictopolis' ),
			'story_auto_drafted'    => $story_will_auto_draft,
			'story_id'              => $story->ID,
			'story_title'           => $story->post_title,
			'chapter_title'         => $chapter->post_title,
		) );
	}

	/**
	 * AJAX handler for publishing a draft chapter
	 *
	 * @since 1.0.8
	 */
	public static function ajax_publish_chapter() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'fictop_publish_chapter' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'You must be logged in to make chapters visible.', 'fictopolis' ) ) );
		}

		$chapter_id = isset( $_POST['chapter_id'] ) ? absint( $_POST['chapter_id'] ) : 0;

		if ( ! $chapter_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid chapter ID.', 'fictopolis' ) ) );
		}

		$chapter = get_post( $chapter_id );

		// Check if chapter exists
		if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Chapter not found.', 'fictopolis' ) ) );
		}

		// Get the story to check permissions
		$story = get_post( $chapter->post_parent );
		if ( ! $story ) {
			wp_send_json_error( array( 'message' => __( 'Parent story not found.', 'fictopolis' ) ) );
		}

		// Check permissions
		if ( ! fictop_current_user_can_edit( 'chapter', $chapter_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to make this chapter visible.', 'fictopolis' ) ) );
		}

		if ( fictop_is_chapter_blocked( $chapter_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Blocked chapters cannot be made visible.', 'fictopolis' ) ) );
		}

		// Check if chapter is hidden or scheduled
		if ( ! in_array( $chapter->post_status, array( 'draft', 'future' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Only hidden chapters can be made visible.', 'fictopolis' ) ) );
		}

		// Validate chapter using validation helper
		$validation_result = Fictop_Validation::can_publish_chapter( $chapter_id );

		if ( ! $validation_result['can_publish'] ) {
			wp_send_json_error( array(
				'message'         => __( 'Cannot make chapter visible. Missing required fields:', 'fictopolis' ),
				'missing_fields'  => $validation_result['missing_fields'], // Array of field => message pairs
				'errors'          => array_values( $validation_result['missing_fields'] ), // Just the messages
			) );
		}

		// Update chapter status to publish
		$update_data = array(
			'ID'          => $chapter_id,
			'post_status' => 'publish',
		);
		// With a future date, WordPress would schedule it instead.
		if ( $chapter->post_date > current_time( 'mysql' ) ) {
			$update_data['post_date']     = current_time( 'mysql' );
			$update_data['post_date_gmt'] = current_time( 'mysql', true );
			$update_data['edit_date']     = true;
		}
		$result = wp_update_post( $update_data );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to make chapter visible.', 'fictopolis' ) ) );
		}

		// Check if story just became publishable
		$story_became_publishable = Fictop_Validation::did_story_become_publishable( $story->ID );

		wp_send_json_success( array(
			'message'                  => __( 'Chapter is now visible!', 'fictopolis' ),
			'chapter_url'              => get_permalink( $chapter_id ),
			'chapter_id'               => $chapter_id,
			'story_became_publishable' => $story_became_publishable,
			'story_id'                 => $story->ID,
		) );
	}
}
