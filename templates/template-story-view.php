<?php
/**
 * Template for single story display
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
 * Get the template of a ready-made story layout
 *
 * The layouts have the same content, and the class of the first element gives each one its look.
 * An administrator can edit a copy in the block editor, so it can only have the HTML that
 * Fictop_Own_Layouts::to_blocks() knows.
 *
 * @param string $layout Layout: 'cover' or 'light'.
 * @return string Template with shortcodes.
 */
function fictop_get_default_story_view_template( $layout ) {
	$enable_likes    = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_likes', true ) : true;
	$enable_comments = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_comments', true ) : true;
	ob_start();
	?>
<div class="fictop-story-page fictop-story-page--<?php echo esc_attr( $layout ); ?>">
	<div class="fictop-story-hero">
		<?php echo 'cover' === $layout ? '[fictopolis-story-cover-small]' : ''; ?>

		<figure class="fictop-story-featured-image">[fictopolis-story-cover]</figure>
		<header class="fictop-story-header">
			[fictopolis-story-fandoms]
			[fictopolis-story-title dates="false"]
			<div class="fictop-story-meta-details">
				[fictopolis-story-age-badge]
				<div class="fictop-story-meta-details-left">[fictopolis-story-genres]</div>
			</div>
		</header>
	</div>

	<div class="fictop-story-columns">
		<div class="fictop-story-main">
			<div class="fictop-story-actions">
				[fictopolis-story-first-chapter]
				[fictopolis-action-buttons]
			</div>

			<section class="fictop-story-intro">
				[fictopolis-story-intro]
			</section>

			<div class="fictop-story-stats" role="group" aria-label="<?php esc_attr_e( 'Story statistics', 'fictopolis' ); ?>">
				<div class="fictop-story-metric fictop-story-metric-chapters"><?php esc_html_e( 'Chapters', 'fictopolis' ); ?> [fictopolis-story-chapter-count]</div>
				<div class="fictop-story-metric fictop-story-metric-words"><?php esc_html_e( 'Words', 'fictopolis' ); ?> [fictopolis-story-word-count]</div>
				<div class="fictop-story-metric fictop-story-metric-views"><?php esc_html_e( 'Views', 'fictopolis' ); ?> [fictopolis-story-view-count]</div>
				<?php if ( $enable_likes ) : ?>
					<div class="fictop-story-metric fictop-story-metric-likes"><?php esc_html_e( 'Likes', 'fictopolis' ); ?> [fictopolis-story-like-count]</div>
				<?php endif; ?>
				<section class="fictop-story-metric fictop-story-metric-rating">[fictopolis-story-rating]</section>
			</div>

			[fictopolis-story-series]

			<section class="fictop-story-chapters-list" aria-labelledby="chapters-heading">
				<h2 id="chapters-heading"><?php esc_html_e( 'Chapters', 'fictopolis' ); ?></h2>
				[fictopolis-story-chapter-list]
			</section>
		</div>

		<details class="fictop-story-details">
			<summary><?php esc_html_e( 'About this story', 'fictopolis' ); ?></summary>
			[fictopolis-story-classifications exclude="fandoms"]
			<div class="fictop-story-taxonomies-group">
				<div class="fictop-story-taxonomy-row fictop-story-metric-followers"><strong><?php esc_html_e( 'Followers', 'fictopolis' ); ?>:</strong> [fictopolis-story-follow-count]</div>
				<div class="fictop-story-taxonomy-row"><strong><?php esc_html_e( 'Posted', 'fictopolis' ); ?>:</strong> [fictopolis-story-published]</div>
				[fictopolis-story-updated with-label]
			</div>
			[fictopolis-story-translations]
			<div class="fictop-story-tags-row">
				[fictopolis-story-tags show_label="false" format="pills"]
			</div>
		</details>
	</div>

	[fictopolis-story-collections]

	[fictopolis-author-more-stories]

	<?php if ( $enable_comments ) : ?>
		<section class="fictop-story-comments" aria-labelledby="comments-heading">
			<h2 id="comments-heading"><?php esc_html_e( 'Comments', 'fictopolis' ); ?></h2>
			[fictopolis-story-comments]
		</section>
	<?php endif; ?>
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
 * This section only runs when displaying the story on frontend.
 */

$fictop_template = Fictop_Layouts::get_template( 'story' );

$fictop_enable_likes    = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_likes', true ) : true;
$fictop_enable_comments = class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_comments', true ) : true;

if ( ! $fictop_enable_likes ) {
	$fictop_template = Fictop_Display::remove_part( (string) $fictop_template, 'fictop-story-metric-likes', 'fictopolis-story-like-count' );
}

if ( ! $fictop_enable_comments ) {
	$fictop_template = Fictop_Display::remove_part( (string) $fictop_template, 'fictop-story-comments', 'fictopolis-story-comments' );
}

$fictop_template = Fictop_Display::filter_template( 'story', (string) $fictop_template );

$fictop_story_post       = get_post();
$fictop_is_story_author  = $fictop_story_post && fictop_effective_is_user_logged_in() && function_exists( 'fictop_user_is_story_author_or_coauthor' ) && fictop_user_is_story_author_or_coauthor( $fictop_story_post->ID, fictop_get_effective_current_user_id() );
$fictop_is_story_blocked = $fictop_story_post && fictop_is_story_blocked( $fictop_story_post->ID );

add_action(
	'fictop_page_alerts',
	function ( $context ) use ( $fictop_story_post, $fictop_is_story_author, $fictop_is_story_blocked ) {
		if ( 'view-story' !== $context || ! $fictop_story_post || 'fictopolis_story' !== $fictop_story_post->post_type ) {
			return;
		}
		if ( $fictop_is_story_author && $fictop_is_story_blocked && function_exists( 'fictop_render_restriction_notice' ) ) {
			fictop_render_restriction_notice(
				'story',
				$fictop_story_post->ID,
				'view-story',
				array(
					array(
						'label' => __( 'Back to Dashboard', 'fictopolis' ),
						'url'   => fictop_get_dashboard_url(),
					),
				)
			);
		} elseif ( 'publish' !== $fictop_story_post->post_status ) {
			?>
		<div class="fictop-message fictop-message-warning" role="status" aria-live="polite">
			<span class="fictop-message-content">
				<?php esc_html_e( 'This story is hidden from the public.', 'fictopolis' ); ?>
			</span>
		</div>
			<?php
		}
	}
);

fictop_render_page_header( 'view-story', array( 'story_id' => get_the_ID() ) );
fictop_render_moderation_controls( 'view-story', array( 'story_id' => get_the_ID() ) );

// Process shortcodes in the template
$fictop_rendered_template     = do_shortcode( $fictop_template );
$fictop_action_buttons_markup = fictop_get_dynamic_action_buttons_markup();
$fictop_rendered_template     = str_replace( '[fictopolis-action-buttons]', $fictop_action_buttons_markup, $fictop_rendered_template );
echo fictop_wrap_story_age_confirmation_gate( $fictop_rendered_template, get_the_ID(), 'story' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
