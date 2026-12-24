<?php
/**
 * Utility Shortcodes Class
 *
 * Handles utility shortcodes for error messages, maintenance messages, etc.
 *
 * @package Fictopolis
 * @subpackage Shortcodes
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Shortcodes_Utility
 *
 * Utility shortcodes for system messages and status displays.
 *
 * @since 1.0.0
 */
class Fictop_Shortcodes_Utility {

	/**
	 * Register utility shortcodes
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'edit-story-button', array( __CLASS__, 'edit_story_button' ) );
		add_shortcode( 'edit-chapter-button', array( __CLASS__, 'edit_chapter_button' ) );
		add_shortcode( 'add-chapter-button', array( __CLASS__, 'add_chapter_button' ) );
		add_shortcode( 'fictop-story-status', array( __CLASS__, 'story_status' ) );
		add_shortcode( 'fictop-chapter-status', array( __CLASS__, 'chapter_status' ) );
		add_shortcode( 'edit-author-button', array( __CLASS__, 'edit_author_button' ) );
	}

	/**
	 * Edit story button shortcode
	 *
	 * [edit-story-button story_id="123"]
	 *
	 * Displays an edit button for a story if the current user has permission to edit it.
	 * Only shows if user can edit the story. Returns empty string otherwise.
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Edit button HTML or empty string.
	 */
	public static function edit_story_button( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'story_id' => 0,
			),
			'edit-story-button'
		);

		// Get story ID from attribute or current post
		$story_id = absint( $atts['story_id'] );

		if ( empty( $story_id ) ) {
			$story_id = Fictop_Shortcodes::get_current_story_id();
		}

		// If no story ID, return empty
		if ( empty( $story_id ) ) {
			return '';
		}

		// Check if user can edit this story
		if ( ! fictop_current_user_can_edit( 'story', $story_id ) ) {
			return '';
		}

		// Get edit story URL
		$edit_url = fictop_get_edit_story_url( $story_id );
		if ( empty( $edit_url ) ) {
			return '';
		}

		// Return button HTML
		return sprintf(
			'<a href="%1$s" class="fictop-button fictop-edit-button">%2$s</a>',
			esc_url( $edit_url ),
			fictop_get_button_content_markup( __( 'Edit Story', 'fictopolis' ), 'dashicons-edit' )
		);
	}

	/**
	 * Edit chapter button shortcode
	 *
	 * [edit-chapter-button chapter_id="123"]
	 *
	 * Displays an edit button for a chapter if the current user has permission to edit it.
	 * Only shows if user can edit the chapter. Returns empty string otherwise.
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Edit button HTML or empty string.
	 */
	public static function edit_chapter_button( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'chapter_id' => 0,
			),
			'edit-chapter-button'
		);

		$chapter_id = absint( $atts['chapter_id'] );
		if ( empty( $chapter_id ) ) {
			$chapter_id = Fictop_Shortcodes::get_current_chapter_id();
		}

		if ( empty( $chapter_id ) ) {
			return '';
		}

		if ( ! fictop_current_user_can_edit( 'chapter', $chapter_id ) ) {
			return '';
		}

		$story_id = wp_get_post_parent_id( $chapter_id );
		$edit_url = fictop_get_edit_chapter_url( $chapter_id, $story_id );
		if ( empty( $edit_url ) ) {
			return '';
		}

		return sprintf(
			'<a href="%1$s" class="fictop-button fictop-edit-button">%2$s</a>',
			esc_url( $edit_url ),
			fictop_get_button_content_markup( __( 'Edit Chapter', 'fictopolis' ), 'dashicons-edit' )
		);
	}

	/**
	 * Add chapter button shortcode
	 *
	 * [add-chapter-button story_id="123"]
	 *
	 * Displays an add chapter button for a story if the current user can edit it.
	 * Only shows if user can edit the parent story. Returns empty string otherwise.
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Add chapter button HTML or empty string.
	 */
	public static function add_chapter_button( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'story_id' => 0,
			),
			'add-chapter-button'
		);

		$story_id = absint( $atts['story_id'] );
		if ( empty( $story_id ) ) {
			$story_id = Fictop_Shortcodes::get_current_story_id();
		}

		if ( empty( $story_id ) ) {
			return '';
		}

		if ( ! fictop_current_user_can_edit( 'story', $story_id ) ) {
			return '';
		}

		$add_chapter_url = fictop_get_edit_chapter_url( 0, $story_id );
		if ( empty( $add_chapter_url ) ) {
			return '';
		}

		return sprintf(
			'<a href="%1$s" class="fictop-button fictop-edit-button fictop-add-chapter-button">%2$s</a>',
			esc_url( $add_chapter_url ),
			fictop_get_button_content_markup( __( 'Add Chapter', 'fictopolis' ), 'dashicons-plus-alt' )
		);
	}

	/**
	 * Edit author button shortcode
	 *
	 * [edit-author-button user_id="789"]
	 *
	 * Displays an edit profile button if the current user is viewing their own profile
	 * or if they have admin capabilities.
	 * Only shows if current user matches user_id OR has manage_options capability.
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Edit button HTML or empty string.
	 */
	public static function edit_author_button( $atts ) {
		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'user_id' => 0,
			),
			'edit-author-button'
		);

		// Get user ID from attribute or current user
		$user_id = absint( $atts['user_id'] );
		if ( empty( $user_id ) ) {
			$user_id = get_current_user_id();
		}

		// If no user ID, return empty
		if ( empty( $user_id ) ) {
			return '';
		}

		// Get current user ID
		$current_user_id = get_current_user_id();

		// Check if current user can edit this profile
		// User can edit if: it's their own profile OR they have manage_options capability
		if ( $current_user_id !== $user_id && ! current_user_can( 'manage_options' ) ) {
			return '';
		}

		// Get edit profile URL
		$edit_url = fictop_get_edit_profile_url();
		if ( empty( $edit_url ) ) {
			return '';
		}

		// Return button HTML
		return sprintf(
			'<a href="%1$s" class="fictop-button fictop-edit-button">%2$s</a>',
			esc_url( $edit_url ),
			fictop_get_button_content_markup( __( 'Edit Profile', 'fictopolis' ), 'dashicons-edit' )
		);

	}
	/**
	 * Display status indicator for current story
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes (story_id optional)
	 * @return string Status badge HTML
	 */
	public static function story_status( $atts ) {
		$atts = shortcode_atts( array(
			'story_id' => 0,
		), $atts );

		// Get story
		$story_id = $atts['story_id'] ? absint( $atts['story_id'] ) : get_the_ID();
		$story = get_post( $story_id );
		
		if ( ! $story || 'fictopolis_story' !== $story->post_type ) {
			return '';
		}

		$status      = sanitize_key( (string) $story->post_status );
		$status_tone = function_exists( 'fictop_get_badge_tone_for_status' ) ? fictop_get_badge_tone_for_status( $status ) : 'is-muted';
		$status_class = 'fictop-badge fictop-badge--status ' .
			sanitize_html_class( $status_tone ) . ' fictop-status-' . sanitize_html_class( $status );
		
		// Only Hidden or Visible
		$status_label = ( 'publish' === $status ) 
			? __( 'Visible', 'fictopolis' )
			: __( 'Hidden', 'fictopolis' );

		return sprintf(
			'<span class="%s" data-badge-type="status" data-badge-scope="story-shortcode-status" data-status="%s">%s</span>',
			esc_attr( $status_class ),
			esc_attr( $status ),
			esc_html( $status_label )
		);
	}

	/**
	 * Display status indicator for current chapter
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes (chapter_id optional)
	 * @return string Status badge HTML
	 */
	public static function chapter_status( $atts ) {
		$atts = shortcode_atts( array(
			'chapter_id' => 0,
		), $atts );

		// Get chapter
		$chapter_id = $atts['chapter_id'] ? absint( $atts['chapter_id'] ) : get_the_ID();
		$chapter = get_post( $chapter_id );
		
		if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type ) {
			return '';
		}

		$status      = sanitize_key( (string) $chapter->post_status );
		$status_tone = function_exists( 'fictop_get_badge_tone_for_status' ) ? fictop_get_badge_tone_for_status( $status ) : 'is-muted';
		$status_class = 'fictop-badge fictop-badge--status ' .
			sanitize_html_class( $status_tone ) . ' fictop-status-' . sanitize_html_class( $status );
		
		// Only Hidden or Visible
		$status_label = ( 'publish' === $status ) 
			? __( 'Visible', 'fictopolis' )
			: __( 'Hidden', 'fictopolis' );

		return sprintf(
			'<span class="%s" data-badge-type="status" data-badge-scope="chapter-shortcode-status" data-status="%s">%s</span>',
			esc_attr( $status_class ),
			esc_attr( $status ),
			esc_html( $status_label )
		);
	}
}
