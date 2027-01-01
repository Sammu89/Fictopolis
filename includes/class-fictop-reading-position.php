<?php
/**
 * The paragraph where a reader stopped
 *
 * @package Fictopolis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Reading_Position
 *
 * One place for each story, kept in the account. The browser keeps the places
 * of visitors by itself.
 *
 * @since 1.0.119
 */
class Fictop_Reading_Position {

	/**
	 * User meta with the places, by story.
	 */
	const META_KEY = 'fictop_reading_positions';

	/**
	 * How many stories are remembered.
	 */
	const MAX_STORIES = 100;

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		Fictop_AJAX_Security::register_ajax_handler(
			'fictop_save_position',
			array( __CLASS__, 'ajax_save' ),
			true,
			array(
				'rate_limit'   => false,
				'log_requests' => false,
			)
		);
	}

	/**
	 * Save or forget the place of the current user in a chapter.
	 *
	 * @return void
	 */
	public static function ajax_save() {
		$chapter_id = isset( $_POST['chapter_id'] ) ? absint( $_POST['chapter_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fictop_AJAX_Security verifies it before this runs.
		$paragraph  = isset( $_POST['paragraph'] ) ? absint( $_POST['paragraph'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fictop_AJAX_Security verifies it before this runs.

		if ( 'fictopolis_chapter' === get_post_type( $chapter_id ) && fictop_current_user_can_view_post( $chapter_id ) ) {
			self::save( get_current_user_id(), $chapter_id, $paragraph );
		}

		wp_send_json_success();
	}

	/**
	 * Save the place. Paragraph 0 means that the reader finished the chapter.
	 *
	 * @param int $user_id    User ID.
	 * @param int $chapter_id Chapter ID.
	 * @param int $paragraph  Position of the paragraph in the chapter.
	 * @return void
	 */
	public static function save( $user_id, $chapter_id, $paragraph ) {
		$story_id  = (int) wp_get_post_parent_id( $chapter_id );
		$positions = self::get_all( $user_id );
		unset( $positions[ $story_id ] );

		if ( $paragraph ) {
			$positions = array(
				$story_id => array(
					'chapter'   => (int) $chapter_id,
					'paragraph' => (int) $paragraph,
					'time'      => current_time( 'mysql' ),
				),
			) + $positions;
		}

		update_user_meta( $user_id, self::META_KEY, array_slice( $positions, 0, self::MAX_STORIES, true ) );
	}

	/**
	 * Get the places of a user, the latest first.
	 *
	 * @param int $user_id User ID.
	 * @return array Chapter, paragraph and time, by story ID.
	 */
	public static function get_all( $user_id ) {
		$positions = $user_id ? get_user_meta( $user_id, self::META_KEY, true ) : array();

		return is_array( $positions ) ? $positions : array();
	}

	/**
	 * Get the paragraph where a user stopped in a chapter.
	 *
	 * @param int $user_id    User ID.
	 * @param int $story_id   Story ID.
	 * @param int $chapter_id Chapter ID.
	 * @return int 0 when there is none.
	 */
	public static function get_paragraph( $user_id, $story_id, $chapter_id ) {
		$positions = self::get_all( $user_id );

		return isset( $positions[ $story_id ] ) && $positions[ $story_id ]['chapter'] === $chapter_id ? $positions[ $story_id ]['paragraph'] : 0;
	}
}
