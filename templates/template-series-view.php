<?php
/**
 * Template for the page of a series
 *
 * @package Fictopolis
 * @subpackage Templates
 * @since 2.8.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fictop_series_id  = get_the_ID();
$fictop_story_ids  = Fictop_Series::get_visible_story_ids( $fictop_series_id );
$fictop_can_manage = Fictop_Series::can_manage( $fictop_series_id, fictop_get_effective_current_user_id() );
$fictop_cover      = get_post_meta( $fictop_series_id, Fictop_Series::COVER_META, true );
$fictop_drawing    = $fictop_cover ? '' : Fictop_Cover_Maker::get_html( $fictop_series_id );
$fictop_creator    = get_userdata( get_post_field( 'post_author', $fictop_series_id ) );

if ( ! $fictop_story_ids ) {
	add_action( 'fictop_page_alerts', function() {
		?>
		<div class="fictop-message fictop-message-warning" role="status">
			<span class="fictop-message-content"><?php esc_html_e( 'Readers cannot see this series until it has a visible story.', 'fictopolis' ); ?></span>
		</div>
		<?php
	} );
}

fictop_render_page_header( 'view-series', array( 'series_id' => $fictop_series_id ) );
?>

<div class="fictop-series-single">
	<header class="fictop-story-header">
		<div class="fictop-story-title-row">
			<h1 class="fictop-title fictop-series-title"><?php the_title(); ?></h1>
			<?php if ( $fictop_can_manage ) : ?>
				<a href="<?php echo esc_url( Fictop_URL_Manager::get_instance()->get_edit_url( 'series', $fictop_series_id ) ); ?>" class="fictop-button small">
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<p class="fictop-series-meta">
			<?php
			/* translators: %d: number of stories */
			echo esc_html( sprintf( _n( 'Series with %d story', 'Series with %d stories', count( $fictop_story_ids ), 'fictopolis' ), count( $fictop_story_ids ) ) );

			if ( $fictop_creator ) {
				echo ' &middot; ' . wp_kses_post(
					sprintf(
						/* translators: %s: link to the profile of the user */
						__( 'Created by %s', 'fictopolis' ),
						'<a href="' . esc_url( fictop_get_user_profile_url( $fictop_creator ) ) . '">' . esc_html( $fictop_creator->display_name ) . '</a>'
					)
				);
			}
			?>
		</p>
	</header>

	<?php if ( $fictop_cover ) : ?>
		<figure class="fictop-story-featured-image">
			<img src="<?php echo esc_url( $fictop_cover ); ?>" class="fictop-story-image" alt="<?php the_title_attribute(); ?>">
		</figure>
	<?php elseif ( $fictop_drawing ) : ?>
		<div class="fictop-drawn-cover"><?php echo $fictop_drawing; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when drawn. ?></div>
	<?php endif; ?>

	<?php if ( '' !== get_post_field( 'post_content', $fictop_series_id ) ) : ?>
		<div class="fictop-series-description"><?php echo wpautop( esc_html( get_post_field( 'post_content', $fictop_series_id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php endif; ?>

	<?php echo Fictop_Shortcodes_Buttons::action_buttons( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<section class="fictop-stories-page" aria-labelledby="series-stories-heading">
		<h2 id="series-stories-heading"><?php esc_html_e( 'Stories in reading order', 'fictopolis' ); ?></h2>
		<ol class="fictop-list-stories">
			<?php
			fictop_preload_story_card_index_data( $fictop_story_ids );
			foreach ( $fictop_story_ids as $fictop_index => $fictop_story_id ) :
				?>
				<li>
					<?php /* translators: %d: place of the story in the series */ ?>
					<p class="fictop-list-part"><?php echo esc_html( sprintf( __( 'Part %d', 'fictopolis' ), $fictop_index + 1 ) ); ?></p>
					<?php echo fictop_get_story_card_html( $fictop_story_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
</div>
