<?php
/**
 * Comments Shortcodes Class
 *
 * Handles all comment-related shortcodes for displaying comments, comment forms, and counts.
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
 * Class Fictop_Shortcodes_Comments
 *
 * Comment display and interaction shortcodes.
 *
 * @since 1.0.0
 */
class Fictop_Shortcodes_Comments {

	/**
	 * Check if current logged-in user has banned role.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function is_current_user_banned() {
		if ( ! fictop_effective_is_user_logged_in() ) {
			return false;
		}

		$current_user = wp_get_current_user();
		return in_array( 'fictopolis_banned_user', fictop_get_effective_user_roles( $current_user->ID ), true );
	}

	/**
	 * Register comment shortcodes
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'fictopolis-story-comments', array( __CLASS__, 'story_comments' ) );
		add_shortcode( 'fictopolis-chapter-comments', array( __CLASS__, 'chapter_comments' ) );
	}

	/**
	 * Display story-specific comments section
	 *
	 * [fictopolis-story-comments]
	 * [fictopolis-story-comments story_id="123"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Story comments section HTML.
	 */
	public static function story_comments( $atts ) {
		$enable_comments = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_comments', true ) : true;
		if ( ! $enable_comments ) {
			return '';
		}

		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'story_id' => 0,
			),
			'fictopolis-story-comments'
		);

		// Get story ID
		$story_id = absint( $atts['story_id'] );
		if ( ! $story_id ) {
			global $post;
			if ( $post && 'fictopolis_story' === get_post_type( $post ) ) {
				$story_id = $post->ID;
			}
		}

		if ( ! $story_id || 'fictopolis_story' !== get_post_type( $story_id ) ) {
			return '';
		}

		// Check if comments are open
		if ( ! comments_open( $story_id ) ) {
			return '<div class="fictop-story-comments-closed" role="status" aria-live="polite">' .
				'<p>' . esc_html__( 'Comments are closed.', 'fictopolis' ) . '</p>' .
				'</div>';
		}

		// Get comments
		$comments = get_comments(
			array(
				'post_id' => $story_id,
				'status'  => 'approve',
				'order'   => 'ASC',
			)
		);

		ob_start();
		?>
		<div class="fictop-story-comments-wrapper" role="region" aria-label="<?php esc_attr_e( 'Story Comments', 'fictopolis' ); ?>">
			<div id="comments" class="fictop-comments-area">
				<?php if ( ! empty( $comments ) ) : ?>
					<h3 class="fictop-comments-title">
						<?php
						printf(
							/* translators: %s: Number of comments */
							esc_html( _n( '%s Comment on this Story', '%s Comments on this Story', count( $comments ), 'fictopolis' ) ),
							esc_html( number_format_i18n( count( $comments ) ) )
						);
						?>
					</h3>

					<ol class="fictop-comment-list">
						<?php
						wp_list_comments(
							array(
								'style'       => 'ol',
								'short_ping'  => true,
								'avatar_size' => 64,
								'max_depth'   => 4,
								'callback'    => 'fictop_custom_comment_template',
							),
							$comments
						);
						?>
					</ol>
				<?php endif; ?>

				<?php
				// Check if user must be logged in
				if ( get_option( 'comment_registration' ) && ! fictop_effective_is_user_logged_in() ) {
					?>
					<p class="must-log-in">
						<?php
						printf(
							/* translators: %s: Login URL */
							wp_kses_post( __( 'You must be <a href="%s">logged in</a> to post a comment.', 'fictopolis' ) ),
							esc_url( wp_login_url( get_permalink( $story_id ) ) )
						);
						?>
					</p>
					<?php
				} elseif ( self::is_current_user_banned() ) {
					?>
					<p class="fictop-no-comments">
						<?php esc_html_e( 'Your account is suspended. You cannot post comments.', 'fictopolis' ); ?>
					</p>
					<?php
				} elseif ( fictop_is_frontend_preview_mode( 'guest' ) ) {
					?>
					<p class="fictop-no-comments" role="status">
						<?php esc_html_e( 'Guest preview hides the interactive comment form.', 'fictopolis' ); ?>
					</p>
					<?php
				} else {
					comment_form(
						array(
							'post_id'              => $story_id,
							'title_reply'          => __( 'Leave a Comment on this Story', 'fictopolis' ),
							/* translators: %s: comment author name */
							'title_reply_to'       => __( 'Reply to %s', 'fictopolis' ),
							'cancel_reply_link'    => __( 'Cancel Reply', 'fictopolis' ),
							'label_submit'         => __( 'Post Comment', 'fictopolis' ),
							'comment_field'        => '<p class="comment-form-comment"><label for="comment">' . __( 'Comment', 'fictopolis' ) . ' <span class="required" aria-label="' . esc_attr__( 'required', 'fictopolis' ) . '">*</span></label><textarea id="comment" name="comment" cols="45" rows="8" maxlength="65525" required="required" aria-required="true" aria-describedby="comment-notes"></textarea></p>',
							'comment_notes_before' => '',
							'comment_notes_after'  => '<p id="comment-notes" class="comment-notes">' . esc_html__( 'Your comment will be visible immediately after posting.', 'fictopolis' ) . '</p>',
						)
					);
				}
				?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Display chapter-specific comments section
	 *
	 * [fictopolis-chapter-comments]
	 * [fictopolis-chapter-comments chapter_id="123"]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Chapter comments section HTML.
	 */
	public static function chapter_comments( $atts ) {
		$enable_comments = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_comments', true ) : true;
		if ( ! $enable_comments ) {
			return '';
		}

		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'chapter_id' => 0,
			),
			'fictopolis-chapter-comments'
		);

		// Get chapter ID
		$chapter_id = absint( $atts['chapter_id'] );
		if ( ! $chapter_id ) {
			global $post;
			if ( $post && 'fictopolis_chapter' === get_post_type( $post ) ) {
				$chapter_id = $post->ID;
			}
		}

		if ( ! $chapter_id || 'fictopolis_chapter' !== get_post_type( $chapter_id ) ) {
			return '';
		}

		// Check if comments are open
		if ( ! comments_open( $chapter_id ) ) {
			return '<div class="fictop-chapter-comments-closed" role="status" aria-live="polite">' .
				'<p>' . esc_html__( 'Comments are closed.', 'fictopolis' ) . '</p>' .
				'</div>';
		}

		// Get comments
		$comments = get_comments(
			array(
				'post_id' => $chapter_id,
				'status'  => 'approve',
				'order'   => 'ASC',
			)
		);

		ob_start();
		?>
		<div class="fictop-chapter-comments-wrapper" role="region" aria-label="<?php esc_attr_e( 'Chapter Comments', 'fictopolis' ); ?>">
			<div id="comments" class="fictop-comments-area">
				<?php if ( ! empty( $comments ) ) : ?>
					<h3 class="fictop-comments-title">
						<?php
						printf(
							/* translators: %s: Number of comments */
							esc_html( _n( '%s Comment on this Chapter', '%s Comments on this Chapter', count( $comments ), 'fictopolis' ) ),
							esc_html( number_format_i18n( count( $comments ) ) )
						);
						?>
					</h3>

					<ol class="fictop-comment-list">
						<?php
						wp_list_comments(
							array(
								'style'       => 'ol',
								'short_ping'  => true,
								'avatar_size' => 64,
								'max_depth'   => 4,
								'callback'    => 'fictop_custom_comment_template',
							),
							$comments
						);
						?>
					</ol>
				<?php endif; ?>

				<?php
				// Check if user must be logged in
				if ( get_option( 'comment_registration' ) && ! fictop_effective_is_user_logged_in() ) {
					?>
					<p class="must-log-in">
						<?php
						printf(
							/* translators: %s: Login URL */
							wp_kses_post( __( 'You must be <a href="%s">logged in</a> to post a comment.', 'fictopolis' ) ),
							esc_url( wp_login_url( get_permalink( $chapter_id ) ) )
						);
						?>
					</p>
					<?php
				} elseif ( self::is_current_user_banned() ) {
					?>
					<p class="fictop-no-comments">
						<?php esc_html_e( 'Your account is suspended. You cannot post comments.', 'fictopolis' ); ?>
					</p>
					<?php
				} elseif ( fictop_is_frontend_preview_mode( 'guest' ) ) {
					?>
					<p class="fictop-no-comments" role="status">
						<?php esc_html_e( 'Guest preview hides the interactive comment form.', 'fictopolis' ); ?>
					</p>
					<?php
				} else {
					comment_form(
						array(
							'post_id'              => $chapter_id,
							'title_reply'          => __( 'Leave a Comment on this Chapter', 'fictopolis' ),
							/* translators: %s: comment author name */
							'title_reply_to'       => __( 'Reply to %s', 'fictopolis' ),
							'cancel_reply_link'    => __( 'Cancel Reply', 'fictopolis' ),
							'label_submit'         => __( 'Post Comment', 'fictopolis' ),
							'comment_field'        => '<p class="comment-form-comment"><label for="comment">' . __( 'Comment', 'fictopolis' ) . ' <span class="required" aria-label="' . esc_attr__( 'required', 'fictopolis' ) . '">*</span></label><textarea id="comment" name="comment" cols="45" rows="8" maxlength="65525" required="required" aria-required="true" aria-describedby="comment-notes"></textarea></p>',
							'comment_notes_before' => '',
							'comment_notes_after'  => '<p id="comment-notes" class="comment-notes">' . esc_html__( 'Your comment will be visible immediately after posting.', 'fictopolis' ) . '</p>',
						)
					);
				}
				?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
