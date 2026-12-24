<?php
/**
 * Template for Comments Display
 *
 * Custom comment template with 4-level threaded display and accessibility features.
 *
 * @package Fictopolis
 * @subpackage Templates
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div id="comments" class="fictop-comments-section" role="region" aria-label="<?php esc_attr_e( 'Comments', 'fictopolis' ); ?>">
	<?php if ( have_comments() ) : ?>
		<h2 class="fictop-comments-title">
			<?php
			$comments_number = get_comments_number();
			printf(
				/* translators: %s: Number of comments */
				esc_html( _n( '%s Comment', '%s Comments', $comments_number, 'fictopolis' ) ),
				esc_html( number_format_i18n( $comments_number ) )
			);
			?>
		</h2>

		<ol class="fictop-comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 64,
					'max_depth'   => 4,
					'callback'    => 'fictop_custom_comment_template',
				)
			);
			?>
		</ol>

		<?php
		// Comment pagination
		if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) :
			?>
			<nav class="fictop-comment-navigation" role="navigation" aria-label="<?php esc_attr_e( 'Comment navigation', 'fictopolis' ); ?>">
				<div class="nav-previous">
					<?php previous_comments_link( __( '&larr; Older Comments', 'fictopolis' ) ); ?>
				</div>
				<div class="nav-next">
					<?php next_comments_link( __( 'Newer Comments &rarr;', 'fictopolis' ) ); ?>
				</div>
			</nav>
		<?php endif; ?>

	<?php endif; ?>

	<?php
	$is_banned_commenter = false;
	if ( fictop_effective_is_user_logged_in() ) {
		$current_user = wp_get_current_user();
		$is_banned_commenter = in_array( 'fictopolis_banned_user', fictop_get_effective_user_roles( $current_user->ID ), true );
	}

	// Display comment form
	if ( comments_open() ) :
		if ( $is_banned_commenter ) :
			?>
			<p class="fictop-no-comments">
				<?php esc_html_e( 'Your account is suspended. You cannot post comments.', 'fictopolis' ); ?>
			</p>
			<?php
		elseif ( fictop_is_frontend_preview_mode( 'guest' ) ) :
			?>
			<p class="fictop-no-comments" role="status">
				<?php esc_html_e( 'Guest preview hides the interactive comment form.', 'fictopolis' ); ?>
			</p>
			<?php
		else :
			comment_form();
		endif;
	elseif ( is_singular( array( 'fictopolis_story', 'fictopolis_chapter' ) ) ) :
		?>
		<p class="fictop-no-comments">
			<?php esc_html_e( 'Comments are closed for this content.', 'fictopolis' ); ?>
		</p>
	<?php endif; ?>

</div>

<?php
if ( class_exists( 'Fictop_Shortcodes_Buttons' ) ) {
	echo Fictop_Shortcodes_Buttons::render_report_modal(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
?>
