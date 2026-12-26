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

$series_id  = get_the_ID();
$story_ids  = Fictop_Series::get_visible_story_ids( $series_id );
$can_manage = Fictop_Series::can_manage( $series_id, fictop_get_effective_current_user_id() );
$cover      = get_post_meta( $series_id, Fictop_Series::COVER_META, true );
$drawing    = $cover ? '' : Fictop_Cover_Maker::get_html( $series_id );
$creator    = get_userdata( get_post_field( 'post_author', $series_id ) );

if ( ! $story_ids ) {
	add_action( 'fictop_page_alerts', function() {
		?>
		<div class="fictop-message fictop-message-warning" role="status">
			<span class="fictop-message-content"><?php esc_html_e( 'Readers cannot see this series until it has a visible story.', 'fictopolis' ); ?></span>
		</div>
		<?php
	} );
}

fictop_render_page_header( 'view-series', array( 'series_id' => $series_id ) );
?>

<div class="fictop-series-single">
	<header class="fictop-story-header">
		<div class="fictop-story-title-row">
			<h1 class="fictop-title fictop-series-title"><?php the_title(); ?></h1>
			<?php if ( $can_manage ) : ?>
				<a href="<?php echo esc_url( Fictop_URL_Manager::get_instance()->get_edit_url( 'series', $series_id ) ); ?>" class="fictop-button small">
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<p class="fictop-series-meta">
			<?php
			/* translators: %d: number of stories */
			echo esc_html( sprintf( _n( 'Series with %d story', 'Series with %d stories', count( $story_ids ), 'fictopolis' ), count( $story_ids ) ) );

			if ( $creator ) {
				echo ' &middot; ' . wp_kses_post(
					sprintf(
						/* translators: %s: link to the profile of the user */
						__( 'Created by %s', 'fictopolis' ),
						'<a href="' . esc_url( fictop_get_user_profile_url( $creator ) ) . '">' . esc_html( $creator->display_name ) . '</a>'
					)
				);
			}
			?>
		</p>
	</header>

	<?php if ( $cover ) : ?>
		<figure class="fictop-story-featured-image">
			<img src="<?php echo esc_url( $cover ); ?>" class="fictop-story-image" alt="<?php the_title_attribute(); ?>">
		</figure>
	<?php elseif ( $drawing ) : ?>
		<div class="fictop-drawn-cover"><?php echo $drawing; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when drawn. ?></div>
	<?php endif; ?>

	<?php if ( '' !== get_post_field( 'post_content', $series_id ) ) : ?>
		<div class="fictop-series-description"><?php echo wpautop( esc_html( get_post_field( 'post_content', $series_id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php endif; ?>

	<?php echo Fictop_Shortcodes_Buttons::action_buttons( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<section class="fictop-stories-page" aria-labelledby="series-stories-heading">
		<h2 id="series-stories-heading"><?php esc_html_e( 'Stories in reading order', 'fictopolis' ); ?></h2>
		<ol class="fictop-list-stories">
			<?php
			fictop_preload_story_card_index_data( $story_ids );
			foreach ( $story_ids as $index => $story_id ) :
				?>
				<li>
					<?php /* translators: %d: place of the story in the series */ ?>
					<p class="fictop-list-part"><?php echo esc_html( sprintf( __( 'Part %d', 'fictopolis' ), $index + 1 ) ); ?></p>
					<?php echo fictop_get_story_card_html( $story_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
</div>
