<?php
/**
 * Template for the page of a series
 *
 * @package FanfictionManager
 * @subpackage Templates
 * @since 2.8.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$series_id  = get_the_ID();
$story_ids  = Fanfic_Series::get_visible_story_ids( $series_id );
$can_manage = Fanfic_Series::can_manage( $series_id, fanfic_get_effective_current_user_id() );
$cover      = get_post_meta( $series_id, Fanfic_Series::COVER_META, true );
$creator    = get_userdata( get_post_field( 'post_author', $series_id ) );

if ( ! $story_ids ) {
	add_action( 'fanfic_page_alerts', function() {
		?>
		<div class="fanfic-message fanfic-message-warning" role="status">
			<span class="fanfic-message-icon" aria-hidden="true">&#9888;</span>
			<span class="fanfic-message-content"><?php esc_html_e( 'Readers cannot see this series until it has a visible story.', 'fanfiction-manager' ); ?></span>
		</div>
		<?php
	} );
}

fanfic_render_page_header( 'view-series', array( 'series_id' => $series_id ) );
?>

<div class="fanfic-series-single">
	<header class="fanfic-story-header">
		<div class="fanfic-story-title-row">
			<h1 class="fanfic-title fanfic-series-title"><?php the_title(); ?></h1>
			<?php if ( $can_manage ) : ?>
				<a href="<?php echo esc_url( Fanfic_URL_Manager::get_instance()->get_edit_url( 'series', $series_id ) ); ?>" class="fanfic-button small">
					<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Edit', 'fanfiction-manager' ), 'dashicons-edit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<p class="fanfic-series-meta">
			<?php
			/* translators: %d: number of stories */
			echo esc_html( sprintf( _n( 'Series with %d story', 'Series with %d stories', count( $story_ids ), 'fanfiction-manager' ), count( $story_ids ) ) );

			if ( $creator ) {
				echo ' &middot; ' . wp_kses_post(
					sprintf(
						/* translators: %s: link to the profile of the user */
						__( 'Created by %s', 'fanfiction-manager' ),
						'<a href="' . esc_url( fanfic_get_user_profile_url( $creator ) ) . '">' . esc_html( $creator->display_name ) . '</a>'
					)
				);
			}
			?>
		</p>
	</header>

	<?php if ( $cover ) : ?>
		<figure class="fanfic-story-featured-image">
			<img src="<?php echo esc_url( $cover ); ?>" class="fanfic-story-image" alt="<?php the_title_attribute(); ?>">
		</figure>
	<?php endif; ?>

	<?php if ( '' !== get_post_field( 'post_content', $series_id ) ) : ?>
		<div class="fanfic-series-description"><?php echo wpautop( esc_html( get_post_field( 'post_content', $series_id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php endif; ?>

	<?php echo Fanfic_Shortcodes_Buttons::action_buttons( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<section class="fanfic-stories-page" aria-labelledby="series-stories-heading">
		<h2 id="series-stories-heading"><?php esc_html_e( 'Stories in reading order', 'fanfiction-manager' ); ?></h2>
		<ol class="fanfic-list-stories">
			<?php
			fanfic_preload_story_card_index_data( $story_ids );
			foreach ( $story_ids as $index => $story_id ) :
				?>
				<li>
					<?php /* translators: %d: place of the story in the series */ ?>
					<p class="fanfic-list-part"><?php echo esc_html( sprintf( __( 'Part %d', 'fanfiction-manager' ), $index + 1 ) ); ?></p>
					<?php echo fanfic_get_story_card_html( $story_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
</div>
