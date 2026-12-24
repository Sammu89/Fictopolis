<?php
/**
 * Template for Comments Display
 *
 * Custom comment template with 4-level threaded display and accessibility features.
 *
 * @package FanfictionManager
 * @subpackage Templates
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div id="comments" class="fanfic-comments-section" role="region" aria-label="<?php esc_attr_e( 'Comments', 'fanfiction-manager' ); ?>">
	<?php if ( have_comments() ) : ?>
		<h2 class="fanfic-comments-title">
			<?php
			$comments_number = get_comments_number();
			printf(
				/* translators: %s: Number of comments */
				esc_html( _n( '%s Comment', '%s Comments', $comments_number, 'fanfiction-manager' ) ),
				esc_html( number_format_i18n( $comments_number ) )
			);
			?>
		</h2>

		<ol class="fanfic-comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 64,
					'max_depth'   => 4,
					'callback'    => 'fanfic_custom_comment_template',
				)
			);
			?>
		</ol>

		<?php
		// Comment pagination
		if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) :
			?>
			<nav class="fanfic-comment-navigation" role="navigation" aria-label="<?php esc_attr_e( 'Comment navigation', 'fanfiction-manager' ); ?>">
				<div class="nav-previous">
					<?php previous_comments_link( __( '&larr; Older Comments', 'fanfiction-manager' ) ); ?>
				</div>
				<div class="nav-next">
					<?php next_comments_link( __( 'Newer Comments &rarr;', 'fanfiction-manager' ) ); ?>
				</div>
			</nav>
		<?php endif; ?>

	<?php endif; ?>

	<?php
	$is_banned_commenter = false;
	if ( fanfic_effective_is_user_logged_in() ) {
		$current_user = wp_get_current_user();
		$is_banned_commenter = in_array( 'fanfiction_banned_user', fanfic_get_effective_user_roles( $current_user->ID ), true );
	}

	// Display comment form
	if ( comments_open() ) :
		if ( $is_banned_commenter ) :
			?>
			<p class="fanfic-no-comments">
				<?php esc_html_e( 'Your account is suspended. You cannot post comments.', 'fanfiction-manager' ); ?>
			</p>
			<?php
		elseif ( fanfic_is_frontend_preview_mode( 'guest' ) ) :
			?>
			<p class="fanfic-no-comments" role="status">
				<?php esc_html_e( 'Guest preview hides the interactive comment form.', 'fanfiction-manager' ); ?>
			</p>
			<?php
		else :
			comment_form();
		endif;
	elseif ( is_singular( array( 'fanfiction_story', 'fanfiction_chapter' ) ) ) :
		?>
		<p class="fanfic-no-comments">
			<?php esc_html_e( 'Comments are closed for this content.', 'fanfiction-manager' ); ?>
		</p>
	<?php endif; ?>

</div>

<?php
if ( class_exists( 'Fanfic_Shortcodes_Buttons' ) ) {
	echo Fanfic_Shortcodes_Buttons::render_report_modal(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
?>
