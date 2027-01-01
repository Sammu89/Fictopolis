<?php
/**
 * Comments System Class
 *
 * Handles WordPress native comments configuration and custom features for fanfiction content.
 *
 * @package Fictopolis
 * @subpackage Comments
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Comments
 *
 * Manages comment functionality for stories and chapters.
 *
 * @since 1.0.0
 */
class Fictop_Comments {

	/**
	 * Grace period duration in minutes
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const GRACE_PERIOD_MINUTES = 30;

	/**
	 * Initialize the comments system
	 *
	 * Sets up WordPress hooks for comment functionality.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		// Enable comments on fanfiction post types
		add_filter( 'comments_open', array( __CLASS__, 'enable_comments' ), 10, 2 );
		add_filter( 'option_comment_registration', array( __CLASS__, 'filter_comment_registration_for_fictop' ) );

		// Set comment threading depth
		add_filter( 'thread_comments_depth', array( __CLASS__, 'set_thread_depth' ) );

		// Add edit/delete links within grace period
		add_filter( 'comment_text', array( __CLASS__, 'add_grace_period_actions' ), 10, 2 );

		// Register AJAX handlers for edit/delete
		add_action( 'wp_ajax_fictop_edit_comment', array( __CLASS__, 'ajax_edit_comment' ) );
		add_action( 'wp_ajax_fictop_delete_comment', array( __CLASS__, 'ajax_delete_comment' ) );

		// Enqueue comment scripts
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_comment_scripts' ), 20 ); // After the script is registered.

		// Customize comment form defaults
		add_filter( 'comment_form_defaults', array( __CLASS__, 'customize_comment_form' ) );

		// The plugin emails authors itself, following their notification settings
		add_filter( 'notify_post_author', array( __CLASS__, 'disable_core_author_email' ), 10, 2 );

		// Block banned users from posting comments.
		add_filter( 'preprocess_comment', array( __CLASS__, 'block_banned_user_comment_submission' ) );
		add_filter( 'preprocess_comment', array( __CLASS__, 'block_comment_on_hidden_content' ) );
		add_filter( 'preprocess_comment', array( __CLASS__, 'validate_guest_comment_recaptcha' ) );
		add_action( 'comment_form_after_fields', array( __CLASS__, 'show_recaptcha' ) );
		add_filter( 'preprocess_comment', array( __CLASS__, 'publish_first_comment' ) );
	}

	/**
	 * Say where the words that hold or refuse comments are. WordPress has the boxes, but they start empty.
	 *
	 * @since 1.0.86
	 * @return void
	 */
	public static function render_words_notice() {
		esc_html_e( 'WordPress can block words in comments. It brings no list: in Settings > Discussion there are two boxes, empty at first, one for the words that hold a comment until it is approved, and another for the words that send it to the trash. They do not apply to stories or chapters.', 'fictopolis' );
		echo ' ';
		if ( current_user_can( 'manage_options' ) ) {
			printf( '<a href="%1$s">%2$s</a>', esc_url( admin_url( 'options-discussion.php#moderation_keys' ) ), esc_html__( 'Write the words', 'fictopolis' ) );
		} else {
			esc_html_e( 'Only an administrator of WordPress can write them.', 'fictopolis' );
		}
	}

	/**
	 * Show the notice about the words below an option of the settings.
	 *
	 * @since 1.0.86
	 * @return void
	 */
	public static function render_words_option() {
		echo '<p>';
		self::render_words_notice();
		echo '</p>';
	}

	/**
	 * Determine whether a post is a fanfiction story/chapter.
	 *
	 * @since 1.0.0
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	private static function is_fictopolis_comment_post( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return false;
		}

		$post = get_post( $post_id );
		return $post && in_array( $post->post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true );
	}

	/**
	 * Check whether guest comments are enabled in plugin settings.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function guest_comments_enabled() {
		return class_exists( 'Fictop_Settings' )
			? (bool) Fictop_Settings::get_setting( 'allow_anonymous_comments', true )
			: true;
	}

	/**
	 * Resolve the target post ID for comment registration checks.
	 *
	 * @since 1.0.0
	 * @return int
	 */
	private static function get_comment_target_post_id() {
		if ( isset( $_POST['comment_post_ID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only reads which post the comment is for.
			return absint( wp_unslash( $_POST['comment_post_ID'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only reads which post the comment is for.
		}

		if ( is_singular( array( 'fictopolis_story', 'fictopolis_chapter' ) ) ) {
			return absint( get_queried_object_id() );
		}

		global $post;
		if ( $post instanceof WP_Post ) {
			return absint( $post->ID );
		}

		return 0;
	}

	/**
	 * Override WordPress comment registration requirement for fanfiction posts.
	 *
	 * Guests may comment only when reCAPTCHA keys are configured.
	 *
	 * @since 1.0.0
	 * @param mixed  $value  Current option value.
	 * @return mixed
	 */
	public static function filter_comment_registration_for_fictop( $value ) {
		if ( is_user_logged_in() ) {
			return $value;
		}

		$post_id = self::get_comment_target_post_id();
		if ( ! self::is_fictopolis_comment_post( $post_id ) ) {
			return $value;
		}

		if ( ! self::guest_comments_enabled() ) {
			return 1;
		}

		return fictop_has_recaptcha_keys() ? 0 : 1;
	}

	/**
	 * Check if a user has banned role.
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @return bool
	 */
	private static function is_user_banned( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return false;
		}

		return in_array( 'fictopolis_banned_user', (array) $user->roles, true );
	}

	/**
	 * Enable comments on fanfiction post types
	 *
	 * @since 1.0.0
	 * @param bool $open    Whether comments are open.
	 * @param int  $post_id Post ID.
	 * @return bool Whether comments are open.
	 */
	public static function enable_comments( $open, $post_id ) {
		$post_type = get_post_type( $post_id );

		if ( ! in_array( $post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
			return $open;
		}

		// Level 1: Global setting
		$global_enabled = class_exists( 'Fictop_Settings' )
			? Fictop_Settings::get_setting( 'enable_comments', true )
			: true;
		if ( ! $global_enabled ) {
			return false;
		}

		// Without registrations, asking a visitor to log in leads nowhere.
		if ( Fictop_Individual_Mode::is_active()
			&& ! fictop_effective_is_user_logged_in()
			&& ( ! self::guest_comments_enabled() || ! fictop_has_recaptcha_keys() )
		) {
			return false;
		}

		// Level 2: Story-level setting
		if ( 'fictopolis_story' === $post_type ) {
			$story_meta = get_post_meta( $post_id, '_fictop_comments_enabled', true );
			return '' === $story_meta || '1' === $story_meta;
		}

		// Level 3: Chapter - check parent story first, then chapter meta
		if ( 'fictopolis_chapter' === $post_type ) {
			$story_id = wp_get_post_parent_id( $post_id );
			if ( $story_id ) {
				$story_meta = get_post_meta( $story_id, '_fictop_comments_enabled', true );
				if ( '1' !== $story_meta && '' !== $story_meta ) {
					return false;
				}
			}
			$chapter_meta = get_post_meta( $post_id, '_fictop_chapter_comments_enabled', true );
			return '' === $chapter_meta || '1' === $chapter_meta;
		}

		return $open;
	}

	/**
	 * Set comment threading depth to 4 levels
	 *
	 * @since 1.0.0
	 * @param int $depth Threading depth.
	 * @return int Threading depth.
	 */
	public static function set_thread_depth( $depth ) {
		// Check if we're on a fanfiction post type
		if ( is_singular( array( 'fictopolis_story', 'fictopolis_chapter' ) ) ) {
			return 4;
		}

		return $depth;
	}

	/**
	 * Add edit/delete action buttons within grace period
	 *
	 * @since 1.0.0
	 * @param string     $comment_text Comment text.
	 * @param WP_Comment $comment      Comment object.
	 * @return string Modified comment text.
	 */
	public static function add_grace_period_actions( $comment_text, $comment ) {
		// Only for logged-in users on fanfiction posts
		if ( ! is_user_logged_in() || ! is_singular( array( 'fictopolis_story', 'fictopolis_chapter' ) ) ) {
			return $comment_text;
		}

		$current_user_id = get_current_user_id();
		if ( self::is_user_banned( $current_user_id ) ) {
			return $comment_text;
		}

		$comment_user_id = absint( $comment->user_id );

		// Check if user owns the comment or is moderator/admin
		$is_owner     = ( $current_user_id === $comment_user_id );
		$is_moderator = current_user_can( 'moderate_fictopolis' ) || current_user_can( 'manage_options' );

		if ( ! $is_owner && ! $is_moderator ) {
			return $comment_text;
		}

		// Check if within grace period (30 minutes)
		$comment_time        = strtotime( $comment->comment_date_gmt );
		$current_time        = time();
		$elapsed_minutes     = ( $current_time - $comment_time ) / 60;
		$within_grace_period = ( $elapsed_minutes <= self::GRACE_PERIOD_MINUTES );

		// Moderators can always edit/delete
		if ( $is_moderator || ( $is_owner && $within_grace_period ) ) {
			$remaining_minutes = max( 0, self::GRACE_PERIOD_MINUTES - floor( $elapsed_minutes ) );

			// Build action buttons
			$actions = '<div class="fictop-comment-actions" data-comment-id="' . esc_attr( $comment->comment_ID ) . '" data-comment-text="' . _wp_specialchars( $comment->comment_content, ENT_QUOTES, false, true ) . '">';

			// Edit button
			$actions .= '<button class="fictop-comment-edit-button" data-comment-id="' . esc_attr( $comment->comment_ID ) . '" aria-label="' . esc_attr__( 'Edit comment', 'fictopolis' ) . '">';
			$actions .= esc_html__( 'Edit', 'fictopolis' );
			$actions .= '</button>';

			// Delete button
			$actions .= '<button class="fictop-comment-delete-button" data-comment-id="' . esc_attr( $comment->comment_ID ) . '" aria-label="' . esc_attr__( 'Delete comment', 'fictopolis' ) . '">';
			$actions .= esc_html__( 'Delete', 'fictopolis' );
			$actions .= '</button>';

			// Grace period timer (only for owners, not moderators)
			if ( $is_owner && ! $is_moderator && $within_grace_period && $remaining_minutes > 0 ) {
				$actions .= '<span class="fictop-comment-timer" data-remaining="' . esc_attr( $remaining_minutes ) . '">';
				$actions .= sprintf(
					/* translators: %d: Remaining minutes */
					esc_html__( '(%d min left)', 'fictopolis' ),
					absint( $remaining_minutes )
				);
				$actions .= '</span>';
			}

			$actions .= '</div>';

			$comment_text .= $actions;
		}

		return $comment_text;
	}

	/**
	 * AJAX handler for editing comments
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_edit_comment() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_comment_action' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'fictopolis' ) ) );
		}

		if ( self::is_user_banned( get_current_user_id() ) ) {
			wp_send_json_error( array( 'message' => __( 'Your account is suspended. You cannot edit comments.', 'fictopolis' ) ) );
		}

		// Get comment ID and new content
		$comment_id  = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
		$new_content = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';

		if ( empty( $comment_id ) || empty( $new_content ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid comment data.', 'fictopolis' ) ) );
		}

		// Get comment
		$comment = get_comment( $comment_id );
		if ( ! $comment || ! in_array( get_post_type( (int) $comment->comment_post_ID ), array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Comment not found.', 'fictopolis' ) ) );
		}

		// Verify permissions
		$current_user_id = get_current_user_id();
		$is_owner        = ( absint( $comment->user_id ) === $current_user_id );
		$is_moderator    = current_user_can( 'moderate_fictopolis' ) || current_user_can( 'manage_options' );

		if ( ! $is_owner && ! $is_moderator ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this comment.', 'fictopolis' ) ) );
		}

		// Check grace period for non-moderators
		if ( ! $is_moderator ) {
			$comment_time    = strtotime( $comment->comment_date_gmt );
			$current_time    = time();
			$elapsed_minutes = ( $current_time - $comment_time ) / 60;

			if ( $elapsed_minutes > self::GRACE_PERIOD_MINUTES ) {
				wp_send_json_error( array( 'message' => __( 'Grace period has expired. You can no longer edit this comment.', 'fictopolis' ) ) );
			}
		}

		// Update comment
		$result = wp_update_comment(
			array(
				'comment_ID'      => $comment_id,
				'comment_content' => wp_slash( $new_content ),
			)
		);

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to update comment.', 'fictopolis' ) ) );
		}

		// Add edit stamp metadata
		update_comment_meta( $comment_id, 'fictop_edited_at', current_time( 'mysql' ) );
		update_comment_meta( $comment_id, 'fictop_edited_by', $current_user_id );

		wp_send_json_success( array( 'message' => __( 'Comment updated successfully.', 'fictopolis' ) ) );
	}

	/**
	 * AJAX handler for deleting comments
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_delete_comment() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_comment_action' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'fictopolis' ) ) );
		}

		if ( self::is_user_banned( get_current_user_id() ) ) {
			wp_send_json_error( array( 'message' => __( 'Your account is suspended. You cannot delete comments.', 'fictopolis' ) ) );
		}

		// Get comment ID
		$comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;

		if ( empty( $comment_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid comment ID.', 'fictopolis' ) ) );
		}

		// Get comment
		$comment = get_comment( $comment_id );
		if ( ! $comment || ! in_array( get_post_type( (int) $comment->comment_post_ID ), array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Comment not found.', 'fictopolis' ) ) );
		}

		// Verify permissions
		$current_user_id = get_current_user_id();
		$is_owner        = ( absint( $comment->user_id ) === $current_user_id );
		$is_moderator    = current_user_can( 'moderate_fictopolis' ) || current_user_can( 'manage_options' );

		if ( ! $is_owner && ! $is_moderator ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to delete this comment.', 'fictopolis' ) ) );
		}

		// Check grace period for non-moderators
		if ( ! $is_moderator ) {
			$comment_time    = strtotime( $comment->comment_date_gmt );
			$current_time    = time();
			$elapsed_minutes = ( $current_time - $comment_time ) / 60;

			if ( $elapsed_minutes > self::GRACE_PERIOD_MINUTES ) {
				wp_send_json_error( array( 'message' => __( 'Grace period has expired. You can no longer delete this comment.', 'fictopolis' ) ) );
			}
		}

		// Delete comment permanently
		$result = wp_delete_comment( $comment_id, true );

		if ( ! $result ) {
			wp_send_json_error( array( 'message' => __( 'Failed to delete comment.', 'fictopolis' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Comment deleted successfully.', 'fictopolis' ) ) );
	}

	/**
	 * Enqueue comment-related scripts
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function enqueue_comment_scripts() {
		// Only on fanfiction single pages
		if ( ! is_singular( array( 'fictopolis_story', 'fictopolis_chapter' ) ) ) {
			return;
		}

		// Localize script with AJAX data
		wp_localize_script(
			'fictopolis-frontend',
			'fictopComments',
			array(
				'ajaxurl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'fictop_comment_action' ),
				'gracePeriod'   => self::GRACE_PERIOD_MINUTES,
				'confirmDelete' => __( 'Are you sure you want to delete this comment? This action cannot be undone.', 'fictopolis' ),
				'editLabel'     => __( 'Edit your comment:', 'fictopolis' ),
				'saveLabel'     => __( 'Save', 'fictopolis' ),
				'cancelLabel'   => __( 'Cancel', 'fictopolis' ),
			)
		);
	}

	/**
	 * Customize comment form defaults
	 *
	 * @since 1.0.0
	 * @param array $defaults Comment form defaults.
	 * @return array Modified defaults.
	 */
	public static function customize_comment_form( $defaults ) {
		// Only on fanfiction post types
		if ( ! is_singular( array( 'fictopolis_story', 'fictopolis_chapter' ) ) ) {
			return $defaults;
		}

		if ( is_user_logged_in() && self::is_user_banned( get_current_user_id() ) ) {
			$defaults['title_reply']          = __( 'Comments Disabled', 'fictopolis' );
			$defaults['comment_field']        = '<p class="fictop-no-comments">' . esc_html__( 'Your account is suspended. You cannot post comments.', 'fictopolis' ) . '</p>';
			$defaults['comment_notes_before'] = '';
			$defaults['comment_notes_after']  = '';
			$defaults['submit_button']        = '';
			$defaults['submit_field']         = '%1$s';
			$defaults['logged_in_as']         = '';

			return $defaults;
		}

		$defaults['title_reply'] = __( 'Leave a Comment', 'fictopolis' );
		/* translators: %s: comment author name */
		$defaults['title_reply_to']    = __( 'Reply to %s', 'fictopolis' );
		$defaults['cancel_reply_link'] = __( 'Cancel Reply', 'fictopolis' );
		$defaults['label_submit']      = __( 'Post Comment', 'fictopolis' );
		$defaults['comment_field']     = '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Comment', 'fictopolis' ) . ' <span class="required">*</span></label><textarea id="comment" name="comment" cols="45" rows="8" maxlength="65525" required="required" aria-required="true"></textarea></p>';
		$defaults['must_log_in']       = '<p class="must-log-in">' . sprintf(
			/* translators: %s: Login URL */
			wp_kses_post( __( 'You must be <a href="%s">logged in</a> to post a comment.', 'fictopolis' ) ),
			esc_url( wp_login_url( fictop_get_current_url() ) )
		) . '</p>';
		$defaults['logged_in_as'] = '<p class="logged-in-as">' . sprintf(
			/* translators: 1: User profile URL, 2: User name, 3: Logout URL */
			wp_kses_post( __( 'Logged in as <a href="%1$s">%2$s</a>. <a href="%3$s">Log out?</a>', 'fictopolis' ) ),
			esc_url( get_edit_user_link() ),
			esc_html( wp_get_current_user()->display_name ),
			esc_url( wp_logout_url( fictop_get_current_url() ) )
		) . '</p>';
		$defaults['comment_notes_before'] = '';
		$defaults['comment_notes_after']  = '<p class="comment-notes">' . esc_html__( 'Your comment will be visible immediately after posting.', 'fictopolis' ) . '</p>';

		return $defaults;
	}

	/**
	 * Stop the WordPress email to authors about comments on fanfiction content
	 *
	 * @since 2.7.0
	 * @param bool $notify     Whether WordPress emails the post author.
	 * @param int  $comment_id Comment ID.
	 * @return bool
	 */
	public static function disable_core_author_email( $notify, $comment_id ) {
		$comment   = get_comment( $comment_id );
		$post_type = $comment ? get_post_type( $comment->comment_post_ID ) : '';

		return in_array( $post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ? false : $notify;
	}

	/**
	 * Block comment submissions for banned users on fanfiction content.
	 *
	 * @since 1.0.0
	 * @param array $commentdata Raw comment payload.
	 * @return array
	 */
	public static function block_banned_user_comment_submission( $commentdata ) {
		if ( ! is_user_logged_in() ) {
			return $commentdata;
		}

		$current_user_id = get_current_user_id();
		if ( ! self::is_user_banned( $current_user_id ) ) {
			return $commentdata;
		}

		$post_id = isset( $commentdata['comment_post_ID'] ) ? absint( $commentdata['comment_post_ID'] ) : 0;
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || ! in_array( $post->post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
			return $commentdata;
		}

		wp_die(
			esc_html__( 'Your account is suspended. You cannot post comments.', 'fictopolis' ),
			esc_html__( 'Commenting Disabled', 'fictopolis' ),
			array( 'response' => 403 )
		);
	}

	/**
	 * Refuse comments on stories and chapters that readers cannot see.
	 *
	 * WordPress only looks at the chapter, not at its hidden or blocked story.
	 *
	 * @since 2.8.1
	 * @param array $commentdata Raw comment payload.
	 * @return array
	 */
	public static function block_comment_on_hidden_content( $commentdata ) {
		$post_id   = isset( $commentdata['comment_post_ID'] ) ? absint( $commentdata['comment_post_ID'] ) : 0;
		$post_type = get_post_type( $post_id );
		$is_hidden = ( 'fictopolis_story' === $post_type && ! fictop_is_story_publicly_visible( $post_id ) )
			|| ( 'fictopolis_chapter' === $post_type && ! fictop_is_chapter_publicly_visible( $post_id ) );

		if ( $is_hidden ) {
			wp_die(
				esc_html__( 'Comments are closed for this content.', 'fictopolis' ),
				esc_html__( 'Commenting Disabled', 'fictopolis' ),
				array( 'response' => 403 )
			);
		}

		return $commentdata;
	}

	/**
	 * Show the first comment of someone at once, as the comment form says.
	 *
	 * WordPress holds it by default until an administrator approves it. Manual approval of
	 * every comment, the limit of links and the list of words to hold still work.
	 *
	 * @since 1.0.54
	 * @param array $commentdata Raw comment payload.
	 * @return array
	 */
	public static function publish_first_comment( $commentdata ) {
		$post_id = isset( $commentdata['comment_post_ID'] ) ? absint( $commentdata['comment_post_ID'] ) : 0;
		if ( self::is_fictopolis_comment_post( $post_id ) ) {
			add_filter( 'pre_option_comment_previously_approved', '__return_zero' );
		} else {
			remove_filter( 'pre_option_comment_previously_approved', '__return_zero' );
		}

		return $commentdata;
	}

	/**
	 * Show reCAPTCHA in the comment form of visitors, whoever prints the form.
	 *
	 * @return void
	 */
	public static function show_recaptcha() {
		if ( self::is_fictopolis_comment_post( get_the_ID() ) && self::guest_comments_enabled() && fictop_has_recaptcha_keys() ) {
			echo '<div class="fictop-comment-recaptcha">' . fictop_get_recaptcha_field() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fictop_get_recaptcha_field() escapes it.
		}
	}

	/**
	 * Validate guest comment reCAPTCHA for fanfiction posts.
	 *
	 * @since 1.0.0
	 * @param array $commentdata Raw comment payload.
	 * @return array
	 */
	public static function validate_guest_comment_recaptcha( $commentdata ) {
		if ( is_user_logged_in() ) {
			return $commentdata;
		}

		$post_id = isset( $commentdata['comment_post_ID'] ) ? absint( $commentdata['comment_post_ID'] ) : 0;
		if ( ! self::is_fictopolis_comment_post( $post_id ) ) {
			return $commentdata;
		}

		if ( ! self::guest_comments_enabled() ) {
			wp_die(
				esc_html__( 'Guest comments are disabled for this site.', 'fictopolis' ),
				esc_html__( 'Commenting Disabled', 'fictopolis' ),
				array( 'response' => 403 )
			);
		}

		if ( ! fictop_has_recaptcha_keys() ) {
			wp_die(
				esc_html__( 'Guest comments are unavailable because reCAPTCHA is not configured.', 'fictopolis' ),
				esc_html__( 'Commenting Disabled', 'fictopolis' ),
				array( 'response' => 403 )
			);
		}

		$verified = fictop_verify_recaptcha( isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The comment form of WordPress has no nonce. reCAPTCHA checks who sends it.
		if ( is_wp_error( $verified ) ) {
			wp_die(
				esc_html( $verified->get_error_message() ),
				esc_html__( 'Verification Failed', 'fictopolis' ),
				array( 'response' => 403 )
			);
		}

		return $commentdata;
	}
}
