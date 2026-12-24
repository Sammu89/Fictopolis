<?php
/**
 * Template for single chapter display
 *
 * This template contains two parts:
 * 1. The template of the ready-made layouts (for admin settings)
 * 2. PHP logic and rendering (for frontend display)
 *
 * @package Fictopolis
 * @subpackage Templates
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the template of a ready-made chapter layout
 *
 * The class of the first element gives each layout its look.
 * An administrator can edit this template, so it can only have HTML that wp_kses_post() keeps.
 *
 * @param string $layout Layout: 'centred' or 'strip'.
 * @return string Template with shortcodes.
 */
function fictop_get_default_chapter_view_template( $layout ) {
	ob_start();
	?>
<div class="fictop-chapter-page fictop-chapter-page--<?php echo esc_attr( $layout ); ?>">
	<header class="fictop-chapter-header">
		<div class="fictop-chapter-story">
			<?php echo 'strip' === $layout ? '[story-cover-small]' : ''; ?>

			[fictop-story-title]
		</div>
		[chapter-label]
		<h1 class="fictop-chapter-title">[fictop-chapter-title with-badge]</h1>
		<div class="fictop-chapter-meta">
			[chapter-length]
			<span class="fictop-published"><?php esc_html_e( 'Published', 'fictopolis' ); ?> [fictop-chapter-published]</span>
			[fictop-chapter-updated with-label]
		</div>
		[fictop-chapter-image]
		[chapter-translations]
	</header>

	<div class="fictop-chapter-content">
		[fictop-chapter-content]
	</div>

	<section class="fictop-chapter-rating" aria-labelledby="rating-heading">
		<h2 id="rating-heading"><?php esc_html_e( 'Did you like this chapter?', 'fictopolis' ); ?></h2>
		<div class="fictop-rating-row">
			[chapter-rating-form]
			[fictop-like-dislike]
		</div>
	</section>

	<div class="fictop-chapter-navigation">
		[chapters-nav with-title]
	</div>

	[fictopolis-action-buttons]

	<section class="fictop-chapter-comments" aria-labelledby="comments-heading">
		<h2 id="comments-heading"><?php esc_html_e( 'Comments', 'fictopolis' ); ?></h2>
		[chapter-comments]
	</section>
</div>
<?php
	return ob_get_clean();
}

// Stop here if we're just loading the function definition (e.g., in admin settings)
// The rest of this file is the actual template rendering logic
if ( ! isset( $fictop_load_template ) || ! $fictop_load_template ) {
	return;
}

/**
 * =========================================
 * TEMPLATE RENDERING (Frontend Only)
 * =========================================
 * This section only runs when displaying the chapter on frontend.
 * It handles filters, permissions, and rendering.
 *
 * Note: This template is loaded through fictopolis-page-template.php,
 * so get_header() and get_footer() are NOT needed here.
 */

// Check if parent story is draft and user has permission to view
$chapter_post = get_post();
if ( $chapter_post && 'fictopolis_chapter' === $chapter_post->post_type ) {
	$story_id = $chapter_post->post_parent;

	if ( $story_id ) {
		$story = get_post( $story_id );

		// If story is hidden, check if user has permission to view restricted content.
		if ( $story && 'publish' !== $story->post_status ) {
			if ( ! fictop_current_user_can_view_post( $chapter_post->ID ) ) {
				// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the method.
				echo Fictop_System_Pages::get_message_html(
					'private',
					__( 'This chapter is not public', 'fictopolis' ),
					__( 'This chapter is part of a story that is not currently visible to the public.', 'fictopolis' ),
					'<div class="fictop-buttons"><a href="' . esc_url( fictop_get_story_archive_url() ) . '" class="fictop-button">' . esc_html__( 'Back to Stories', 'fictopolis' ) . '</a></div>'
				);
				// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
				return;
			}
		}
	}
}

$template = Fictop_Layouts::get_template( 'chapter' );

$enable_comments = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_comments', true ) : true;
if ( ! $enable_comments ) {
	$template = Fictop_Display::remove_part( (string) $template, 'fictop-chapter-comments', 'chapter-comments' );
}
$template = Fictop_Display::filter_template( 'chapter', (string) $template );
$template = fictop_inject_dynamic_action_buttons_placeholder( $template, 'view-chapter' );
$template = preg_replace( '/<div[^>]*fictop-chapter-actions[^>]*>\s*<\/div>/is', '', (string) $template );

$parent_story_id      = $chapter_post ? absint( $chapter_post->post_parent ) : 0;
$is_chapter_author    = false;
$current_user_id      = fictop_get_effective_current_user_id();
if ( $chapter_post && fictop_effective_is_user_logged_in() ) {
	$is_chapter_author = (int) $chapter_post->post_author === $current_user_id;
	if ( ! $is_chapter_author && $parent_story_id && function_exists( 'fictop_user_is_story_author_or_coauthor' ) ) {
		$is_chapter_author = fictop_user_is_story_author_or_coauthor( $parent_story_id, $current_user_id );
	}
}
$parent_story_blocked = $parent_story_id ? fictop_is_story_blocked( $parent_story_id ) : false;
$chapter_blocked      = $chapter_post ? fictop_is_chapter_blocked( $chapter_post->ID ) : false;
$parent_story         = $parent_story_id ? get_post( $parent_story_id ) : null;

add_action( 'fictop_page_alerts', function( $context ) use ( $chapter_post, $is_chapter_author, $parent_story_id, $parent_story_blocked, $chapter_blocked, $parent_story ) {
	if ( 'view-chapter' !== $context || ! $chapter_post || 'fictopolis_chapter' !== $chapter_post->post_type ) {
		return;
	}
	if ( $is_chapter_author && $parent_story_blocked && function_exists( 'fictop_render_restriction_notice' ) ) {
		fictop_render_restriction_notice(
			'story',
			$parent_story_id,
			'view-chapter',
			array(
				array( 'label' => __( 'Back to Dashboard', 'fictopolis' ), 'url' => fictop_get_dashboard_url() ),
			)
		);
	} elseif ( $is_chapter_author && $chapter_blocked && function_exists( 'fictop_render_restriction_notice' ) ) {
		fictop_render_restriction_notice(
			'chapter',
			$chapter_post->ID,
			'view-chapter',
			array(
				array( 'label' => __( 'Back to Story', 'fictopolis' ), 'url' => get_permalink( $parent_story_id ) ),
			)
		);
	} else {
		$warning_parts = array();

		if ( 'publish' !== $chapter_post->post_status ) {
			$chapter_status_labels = array(
				'publish' => __( 'Visible', 'fictopolis' ),
				'draft'   => __( 'Hidden', 'fictopolis' ),
			);
			$chapter_status_obj   = get_post_status_object( $chapter_post->post_status );
			$chapter_status_label = isset( $chapter_status_labels[ $chapter_post->post_status ] )
				? $chapter_status_labels[ $chapter_post->post_status ]
				: ( $chapter_status_obj && ! empty( $chapter_status_obj->label ) ? $chapter_status_obj->label : $chapter_post->post_status );
			$warning_parts[] = sprintf(
				/* translators: %s: visibility status */
				esc_html__( 'this chapter is %s', 'fictopolis' ),
				esc_html( $chapter_status_label )
			);
		}

		if ( $chapter_blocked ) {
			$warning_parts[] = esc_html__( 'this chapter is blocked', 'fictopolis' );
		}

		if ( $parent_story && 'publish' !== $parent_story->post_status ) {
			$story_status_labels = array(
				'publish' => __( 'Visible', 'fictopolis' ),
				'draft'   => __( 'Hidden', 'fictopolis' ),
			);
			$story_status_obj   = get_post_status_object( $parent_story->post_status );
			$story_status_label = isset( $story_status_labels[ $parent_story->post_status ] )
				? $story_status_labels[ $parent_story->post_status ]
				: ( $story_status_obj && ! empty( $story_status_obj->label ) ? $story_status_obj->label : $parent_story->post_status );
			$warning_parts[] = sprintf(
				/* translators: %s: visibility status */
				esc_html__( 'the parent story is %s', 'fictopolis' ),
				esc_html( $story_status_label )
			);
		}

		if ( ! empty( $warning_parts ) ) {
			$text = sprintf(
				/* translators: %s: reasons why it is hidden */
				esc_html__( 'This chapter is not visible to the public because %s.', 'fictopolis' ),
				esc_html( implode( esc_html__( ' and ', 'fictopolis' ), $warning_parts ) )
			);

			$text = mb_strtolower( $text, 'UTF-8' );
			$text = mb_strtoupper( mb_substr( $text, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $text, 1, null, 'UTF-8' );
			?>
			<div class="fictop-message fictop-message-warning fictop-draft-warning" role="status" aria-live="polite">
				<span class="fictop-message-icon" aria-hidden="true">&#9888;</span>
				<span class="fictop-message-content"><?php echo esc_html( $text ); ?></span>
			</div>
			<?php
		}
	}
} );

fictop_render_page_header( 'view-chapter', array(
	'story_id'   => $parent_story_id,
	'chapter_id' => $chapter_post ? absint( $chapter_post->ID ) : 0,
) );
fictop_render_moderation_controls( 'view-chapter', array(
	'story_id'   => $parent_story_id,
	'chapter_id' => $chapter_post ? absint( $chapter_post->ID ) : 0,
) );

// Process shortcodes in the template
$rendered_template = do_shortcode( $template );
$action_buttons_markup = fictop_get_dynamic_action_buttons_markup();
$rendered_template = str_replace( '[fictopolis-action-buttons]', $action_buttons_markup, $rendered_template );
echo fictop_wrap_story_age_confirmation_gate( $rendered_template, $parent_story_id, 'chapter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
