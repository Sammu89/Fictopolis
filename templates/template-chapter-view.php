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
 * An administrator can edit a copy in the block editor, so it can only have the HTML that
 * Fictop_Own_Layouts::to_blocks() knows.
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
			<?php echo 'strip' === $layout ? '[fictopolis-story-cover-small]' : ''; ?>

			[fictopolis-story-title]
		</div>
		[fictopolis-chapter-label]
		<h1 class="fictop-chapter-title">[fictopolis-chapter-title]</h1>
		<div class="fictop-chapter-meta">
			[fictopolis-chapter-length]
			<span class="fictop-published"><?php esc_html_e( 'Published', 'fictopolis' ); ?> [fictopolis-chapter-published]</span>
			[fictopolis-chapter-updated with-label]
			[fictopolis-chapter-state]
		</div>
		[fictopolis-chapter-image]
		[fictopolis-chapter-translations]
	</header>

	<div class="fictop-chapter-content">
		[fictopolis-chapter-content]
	</div>

	[fictopolis-action-buttons]

	<section class="fictop-chapter-rating" aria-labelledby="rating-heading">
		<h2 id="rating-heading"><?php esc_html_e( 'Rate this chapter', 'fictopolis' ); ?></h2>
		<div class="fictop-rating-row">
			[fictopolis-chapter-rating-form]
			[fictopolis-chapter-like-dislike]
		</div>
	</section>

	<div class="fictop-chapter-navigation">
		[fictopolis-chapter-nav]
	</div>

	<section class="fictop-chapter-comments" aria-labelledby="comments-heading">
		<h2 id="comments-heading"><?php esc_html_e( 'Comments', 'fictopolis' ); ?></h2>
		[fictopolis-chapter-comments]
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
$fictop_chapter_post = get_post();
if ( $fictop_chapter_post && 'fictopolis_chapter' === $fictop_chapter_post->post_type ) {
	$fictop_story_id = $fictop_chapter_post->post_parent;

	if ( $fictop_story_id ) {
		$fictop_story = get_post( $fictop_story_id );

		// If story is hidden, check if user has permission to view restricted content.
		if ( $fictop_story && 'publish' !== $fictop_story->post_status ) {
			if ( ! fictop_current_user_can_view_post( $fictop_chapter_post->ID ) ) {
				echo Fictop_System_Pages::get_message_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
					'private',
					__( 'This chapter is not public', 'fictopolis' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
					__( 'This chapter is part of a story that is not currently visible to the public.', 'fictopolis' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
					'<div class="fictop-buttons"><a href="' . esc_url( fictop_get_story_archive_url() ) . '" class="fictop-button">' . esc_html__( 'Back to Stories', 'fictopolis' ) . '</a></div>'
				);
				return;
			}
		}
	}
}

$fictop_template = Fictop_Layouts::get_template( 'chapter' );

$fictop_enable_comments = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_comments', true ) : true;
if ( ! $fictop_enable_comments ) {
	$fictop_template = Fictop_Display::remove_part( (string) $fictop_template, 'fictop-chapter-comments', 'fictopolis-chapter-comments' );
}
$fictop_template = Fictop_Display::filter_template( 'chapter', (string) $fictop_template );

$fictop_parent_story_id   = $fictop_chapter_post ? absint( $fictop_chapter_post->post_parent ) : 0;
$fictop_is_chapter_author = false;
$fictop_current_user_id   = fictop_get_effective_current_user_id();
if ( $fictop_chapter_post && fictop_effective_is_user_logged_in() ) {
	$fictop_is_chapter_author = (int) $fictop_chapter_post->post_author === $fictop_current_user_id;
	if ( ! $fictop_is_chapter_author && $fictop_parent_story_id && function_exists( 'fictop_user_is_story_author_or_coauthor' ) ) {
		$fictop_is_chapter_author = fictop_user_is_story_author_or_coauthor( $fictop_parent_story_id, $fictop_current_user_id );
	}
}
$fictop_parent_story_blocked = $fictop_parent_story_id ? fictop_is_story_blocked( $fictop_parent_story_id ) : false;
$fictop_chapter_blocked      = $fictop_chapter_post ? fictop_is_chapter_blocked( $fictop_chapter_post->ID ) : false;
$fictop_parent_story         = $fictop_parent_story_id ? get_post( $fictop_parent_story_id ) : null;

add_action(
	'fictop_page_alerts',
	function ( $context ) use ( $fictop_chapter_post, $fictop_is_chapter_author, $fictop_parent_story_id, $fictop_parent_story_blocked, $fictop_chapter_blocked, $fictop_parent_story ) {
		if ( 'view-chapter' !== $context || ! $fictop_chapter_post || 'fictopolis_chapter' !== $fictop_chapter_post->post_type ) {
			return;
		}
		if ( $fictop_is_chapter_author && $fictop_parent_story_blocked && function_exists( 'fictop_render_restriction_notice' ) ) {
			fictop_render_restriction_notice(
				'story',
				$fictop_parent_story_id,
				'view-chapter',
				array(
					array(
						'label' => __( 'Back to Dashboard', 'fictopolis' ),
						'url'   => fictop_get_dashboard_url(),
					),
				)
			);
		} elseif ( $fictop_is_chapter_author && $fictop_chapter_blocked && function_exists( 'fictop_render_restriction_notice' ) ) {
			fictop_render_restriction_notice(
				'chapter',
				$fictop_chapter_post->ID,
				'view-chapter',
				array(
					array(
						'label' => __( 'Back to Story', 'fictopolis' ),
						'url'   => get_permalink( $fictop_parent_story_id ),
					),
				)
			);
		} else {
			$warning_parts = array();

			if ( 'publish' !== $fictop_chapter_post->post_status ) {
				$chapter_status_labels = array(
					'publish' => __( 'Visible', 'fictopolis' ),
					'draft'   => __( 'Hidden', 'fictopolis' ),
				);
				$chapter_status_obj    = get_post_status_object( $fictop_chapter_post->post_status );
				$chapter_status_label  = isset( $chapter_status_labels[ $fictop_chapter_post->post_status ] )
					? $chapter_status_labels[ $fictop_chapter_post->post_status ]
					: ( $chapter_status_obj && ! empty( $chapter_status_obj->label ) ? $chapter_status_obj->label : $fictop_chapter_post->post_status );
				$warning_parts[]       = sprintf(
					/* translators: %s: visibility status */
					esc_html__( 'this chapter is %s', 'fictopolis' ),
					esc_html( $chapter_status_label )
				);
			}

			if ( $fictop_chapter_blocked ) {
				$warning_parts[] = esc_html__( 'this chapter is blocked', 'fictopolis' );
			}

			if ( $fictop_parent_story && 'publish' !== $fictop_parent_story->post_status ) {
				$story_status_labels = array(
					'publish' => __( 'Visible', 'fictopolis' ),
					'draft'   => __( 'Hidden', 'fictopolis' ),
				);
				$story_status_obj    = get_post_status_object( $fictop_parent_story->post_status );
				$story_status_label  = isset( $story_status_labels[ $fictop_parent_story->post_status ] )
					? $story_status_labels[ $fictop_parent_story->post_status ]
					: ( $story_status_obj && ! empty( $story_status_obj->label ) ? $story_status_obj->label : $fictop_parent_story->post_status );
				$warning_parts[]     = sprintf(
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
			<div class="fictop-message fictop-message-warning" role="status" aria-live="polite">
				<span class="fictop-message-content"><?php echo esc_html( $text ); ?></span>
			</div>
				<?php
			}
		}
	}
);

fictop_render_page_header(
	'view-chapter',
	array(
		'story_id'   => $fictop_parent_story_id,
		'chapter_id' => $fictop_chapter_post ? absint( $fictop_chapter_post->ID ) : 0,
	)
);
fictop_render_moderation_controls(
	'view-chapter',
	array(
		'story_id'   => $fictop_parent_story_id,
		'chapter_id' => $fictop_chapter_post ? absint( $fictop_chapter_post->ID ) : 0,
	)
);

// Process shortcodes in the template
$fictop_rendered_template     = do_shortcode( $fictop_template );
$fictop_action_buttons_markup = fictop_get_dynamic_action_buttons_markup();
$fictop_rendered_template     = str_replace( '[fictopolis-action-buttons]', $fictop_action_buttons_markup, $fictop_rendered_template );
echo fictop_wrap_story_age_confirmation_gate( $fictop_rendered_template, $fictop_parent_story_id, 'chapter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
