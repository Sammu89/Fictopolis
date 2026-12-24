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

<?php
if ( ! function_exists( 'fanfic_custom_comment_template' ) ) :
	/**
	 * Custom comment template callback
 *
 * Displays a single comment with custom HTML structure and accessibility features.
 *
 * @since 1.0.0
 * @param WP_Comment $comment Comment object.
 * @param array      $args    Comment display arguments.
 * @param int        $depth   Comment depth level.
	 */
	function fanfic_custom_comment_template( $comment, $args, $depth ) {
		$tag = ( 'div' === $args['style'] ) ? 'div' : 'li';
		?>
		<<?php echo esc_html( $tag ); ?> id="comment-<?php comment_ID(); ?>" <?php comment_class( empty( $args['has_children'] ) ? '' : 'parent', $comment ); ?> role="article" aria-label="<?php echo esc_attr( sprintf( __( 'Comment by %s', 'fanfiction-manager' ), get_comment_author() ) ); ?>">
		<article id="div-comment-<?php comment_ID(); ?>" class="fanfic-comment-body">
			<footer class="fanfic-comment-meta">
				<div class="fanfic-comment-author vcard">
					<?php
					// Display avatar
					if ( 0 !== $args['avatar_size'] ) {
						echo get_avatar(
							$comment,
							$args['avatar_size'],
							'',
							get_comment_author(),
							array( 'class' => 'fanfic-comment-avatar' )
						);
					}
					?>
					<b class="fn" itemprop="author">
						<?php
						// Generate custom author link to plugin member profile
						$author_name = get_comment_author( $comment );
						$author_user_id = $comment->user_id;

						if ( $author_user_id ) {
							// Registered user - link to plugin member profile
							$url_manager = Fanfic_URL_Manager::get_instance();
							$profile_url = $url_manager->get_user_profile_url( $author_user_id );
							echo '<a href="' . esc_url( $profile_url ) . '" class="url" rel="nofollow">' . esc_html( $author_name ) . '</a>';
						} else {
							// Guest comment - just show name (or link to URL if they provided one)
							$author_url = get_comment_author_url( $comment );
							if ( $author_url && 'http://' !== $author_url ) {
								echo '<a href="' . esc_url( $author_url ) . '" class="url" rel="external nofollow ugc">' . esc_html( $author_name ) . '</a>';
							} else {
								echo esc_html( $author_name );
							}
						}
						?>
					</b>
					<span class="says screen-reader-text"><?php esc_html_e( 'says:', 'fanfiction-manager' ); ?></span>
				</div>

				<div class="fanfic-comment-metadata">
					<a href="<?php echo esc_url( get_comment_link( $comment, $args ) ); ?>" class="fanfic-comment-permalink">
						<time datetime="<?php comment_time( 'c' ); ?>" itemprop="datePublished">
							<?php
							/* translators: 1: Comment date, 2: Comment time */
							printf(
								esc_html__( '%1$s at %2$s', 'fanfiction-manager' ),
								esc_html( get_comment_date( '', $comment ) ),
								esc_html( get_comment_time() )
							);
							?>
						</time>
					</a>

					<?php
					// Display edit stamp if comment was edited
					$edited_at = get_comment_meta( $comment->comment_ID, 'fanfic_edited_at', true );
					if ( $edited_at ) :
						?>
						<span class="fanfic-comment-edited">
							<?php esc_html_e( '(edited)', 'fanfiction-manager' ); ?>
						</span>
					<?php endif; ?>

					<?php
					// Display moderation notice if comment is not approved
					if ( '0' === $comment->comment_approved ) :
						?>
						<p class="fanfic-comment-awaiting-moderation">
							<?php esc_html_e( 'Your comment is awaiting moderation.', 'fanfiction-manager' ); ?>
						</p>
					<?php endif; ?>
				</div>
			</footer>

			<div class="fanfic-comment-content" itemprop="text">
				<?php comment_text(); ?>
			</div>

			<div class="fanfic-comment-actions">
				<?php
				// Reply link
				comment_reply_link(
					array_merge(
						$args,
						array(
							'add_below' => 'div-comment',
							'depth'     => $depth,
							'max_depth' => $args['max_depth'],
							'before'    => '<div class="reply">',
							'after'     => '</div>',
						)
					)
				);

				// Report button - hide for comment owners; anonymous viewers may report only if enabled globally.
				$reporting_enabled = class_exists( 'Fanfic_Settings' ) ? (bool) Fanfic_Settings::get_setting( 'enable_report', true ) : true;
				$allow_anonymous_reports = class_exists( 'Fanfic_Settings' ) ? (bool) Fanfic_Settings::get_setting( 'allow_anonymous_reports', false ) : false;
				$can_report_comment = false;

				if ( $reporting_enabled ) {
					if ( fanfic_effective_is_user_logged_in() ) {
						$can_report_comment = fanfic_get_effective_current_user_id() !== absint( $comment->user_id );
					} else {
						$can_report_comment = $allow_anonymous_reports;
					}
				}

				if ( $can_report_comment && class_exists( 'Fanfic_Shortcodes_Buttons' ) ) :
					echo Fanfic_Shortcodes_Buttons::render_report_trigger( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
						$comment->comment_ID,
						'comment',
						esc_html__( 'Report this comment', 'fanfiction-manager' ),
						'comment-report-link'
					);
				endif;
				?>
			</div>
		</article>
		<?php
	}
endif;
