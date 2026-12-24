<?php
/**
 * Template for single story display
 *
 * This template contains two parts:
 * 1. The template of the ready-made layouts (for admin settings)
 * 2. PHP logic and rendering (for frontend display)
 *
 * @package FanfictionManager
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
 * An administrator can edit this template, so it can only have HTML that wp_kses_post() keeps.
 *
 * @param string $layout Layout: 'cover' or 'light'.
 * @return string Template with shortcodes.
 */
function fanfic_get_default_story_view_template( $layout ) {
	$enable_likes = class_exists( 'Fanfic_Settings' ) ? (bool) Fanfic_Settings::get_setting( 'enable_likes', true ) : true;
	$enable_comments = class_exists( 'Fanfic_Settings' ) ? (bool) Fanfic_Settings::get_setting( 'enable_comments', true ) : true;
	ob_start();
	?>
<div class="fanfic-story-page fanfic-story-page--<?php echo esc_attr( $layout ); ?>">
	<div class="fanfic-story-hero">
		<?php echo 'cover' === $layout ? '[story-cover-small]' : ''; ?>

		<figure class="fanfic-story-featured-image">[fanfic-story-image]</figure>
		<header class="fanfic-story-header">
			[story-fandoms]
			[fanfic-story-title with-badge dates="false"]
			<div class="fanfic-story-meta-details">
				[story-age-badge]
				<div class="fanfic-story-meta-details-left">[story-genres-pills]</div>
			</div>
		</header>
	</div>

	<div class="fanfic-story-columns">
		<div class="fanfic-story-main">
			<div class="fanfic-story-actions">
				[first-chapter]
				[fanfiction-action-buttons]
			</div>

			<section class="fanfic-story-intro">
				[story-intro]
			</section>

			<div class="fanfic-story-stats" role="group" aria-label="<?php esc_attr_e( 'Story statistics', 'fanfiction-manager' ); ?>">
				<div class="fanfic-story-metric fanfic-story-metric-chapters"><?php esc_html_e( 'Chapters', 'fanfiction-manager' ); ?> [story-chapters]</div>
				<div class="fanfic-story-metric fanfic-story-metric-words"><?php esc_html_e( 'Words', 'fanfiction-manager' ); ?> [story-word-count-estimate]</div>
				<div class="fanfic-story-metric fanfic-story-metric-views"><?php esc_html_e( 'Views', 'fanfiction-manager' ); ?> [story-views]</div>
				<?php if ( $enable_likes ) : ?>
					<div class="fanfic-story-metric fanfic-story-metric-likes"><?php esc_html_e( 'Likes', 'fanfiction-manager' ); ?> [story-likes]</div>
				<?php endif; ?>
				<section class="fanfic-story-metric fanfic-story-metric-rating">[story-rating-display]</section>
			</div>

			[story-series]

			<section class="fanfic-story-chapters-list" aria-labelledby="chapters-heading">
				<h2 id="chapters-heading"><?php esc_html_e( 'Chapters', 'fanfiction-manager' ); ?></h2>
				[chapters-list]
			</section>
		</div>

		<details class="fanfic-story-details">
			<summary><?php esc_html_e( 'About this story', 'fanfiction-manager' ); ?></summary>
			[story-taxonomies exclude="fandoms"]
			<div class="fanfic-story-taxonomies-group">
				<div class="fanfic-story-taxonomy-row fanfic-story-metric-followers"><strong><?php esc_html_e( 'Followers', 'fanfiction-manager' ); ?>:</strong> [story-follow-count]</div>
				<div class="fanfic-story-taxonomy-row"><strong><?php esc_html_e( 'Posted', 'fanfiction-manager' ); ?>:</strong> [story-publication-date]</div>
				<div class="fanfic-story-taxonomy-row"><strong><?php esc_html_e( 'Updated', 'fanfiction-manager' ); ?>:</strong> [story-last-updated]</div>
			</div>
			[story-translations]
			<div class="fanfic-story-tags-row">
				[story-visible-tags show_label="false" format="pills"]
			</div>
		</details>
	</div>

	[story-collections]

	[more-from-author]

	<?php if ( $enable_comments ) : ?>
		<section class="fanfic-story-comments" aria-labelledby="comments-heading">
			<h2 id="comments-heading"><?php esc_html_e( 'Comments', 'fanfiction-manager' ); ?></h2>
			[story-comments]
		</section>
	<?php endif; ?>
</div>
<?php
	return ob_get_clean();
}

// Stop here if we're just loading the function definition (e.g., in admin settings)
// The rest of this file is the actual template rendering logic
if ( ! isset( $fanfic_load_template ) || ! $fanfic_load_template ) {
	return;
}

/**
 * =========================================
 * TEMPLATE RENDERING (Frontend Only)
 * =========================================
 * This section only runs when displaying the story on frontend.
 */

$template = Fanfic_Layouts::get_template( 'story' );

$enable_likes = class_exists( 'Fanfic_Settings' ) ? (bool) Fanfic_Settings::get_setting( 'enable_likes', true ) : true;
$enable_comments = class_exists( 'Fanfic_Settings' ) ? (bool) Fanfic_Settings::get_setting( 'enable_comments', true ) : true;

if ( ! $enable_likes ) {
	$template = Fanfic_Display::remove_part( (string) $template, 'fanfic-story-metric-likes', 'story-likes' );
}

if ( ! $enable_comments ) {
	$template = Fanfic_Display::remove_part( (string) $template, 'fanfic-story-comments', 'story-comments' );
}

$template = Fanfic_Display::filter_template( 'story', (string) $template );
$template = fanfic_inject_dynamic_action_buttons_placeholder( $template, 'view-story' );

$story_post       = get_post();
$is_story_author  = $story_post && fanfic_effective_is_user_logged_in() && function_exists( 'fanfic_user_is_story_author_or_coauthor' ) && fanfic_user_is_story_author_or_coauthor( $story_post->ID, fanfic_get_effective_current_user_id() );
$is_story_blocked = $story_post && fanfic_is_story_blocked( $story_post->ID );

add_action( 'fanfic_page_alerts', array( 'Fanfic_Flash_Messages', 'render_messages' ) );
add_action( 'fanfic_page_alerts', function( $context ) use ( $story_post, $is_story_author, $is_story_blocked ) {
	if ( 'view-story' !== $context || ! $story_post || 'fanfiction_story' !== $story_post->post_type ) {
		return;
	}
	if ( $is_story_author && $is_story_blocked && function_exists( 'fanfic_render_restriction_notice' ) ) {
		fanfic_render_restriction_notice( 'story', $story_post->ID, 'view-story', array(
			array( 'label' => __( 'Back to Dashboard', 'fanfiction-manager' ), 'url' => fanfic_get_dashboard_url() ),
		) );
	} elseif ( 'publish' !== $story_post->post_status ) {
		?>
		<div class="fanfic-message fanfic-message-warning fanfic-draft-warning" role="status" aria-live="polite">
			<span class="fanfic-message-icon" aria-hidden="true">&#9888;</span>
			<span class="fanfic-message-content">
				<?php esc_html_e( 'This story is hidden from the public.', 'fanfiction-manager' ); ?>
			</span>
		</div>
		<?php
	}
} );

fanfic_render_page_header( 'view-story', array( 'story_id' => get_the_ID() ) );
fanfic_render_moderation_controls( 'view-story', array( 'story_id' => get_the_ID() ) );

// Process shortcodes in the template
$rendered_template = do_shortcode( $template );
$action_buttons_markup = fanfic_get_dynamic_action_buttons_markup();
$rendered_template = str_replace( '[fanfiction-action-buttons]', $action_buttons_markup, $rendered_template );
echo fanfic_wrap_story_age_confirmation_gate( $rendered_template, get_the_ID(), 'story' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
