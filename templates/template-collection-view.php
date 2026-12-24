<?php
/**
 * Template for the page of a collection
 *
 * @package Fictopolis
 * @subpackage Templates
 * @since 2.9.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$collection_id = get_the_ID();
$story_ids     = Fictop_Collections::get_visible_story_ids( $collection_id );
$is_ordered    = Fictop_Collections::is_ordered( $collection_id );
$is_private    = 'private' === get_post_status();
$can_manage    = Fictop_Collections::can_manage( $collection_id, fictop_get_effective_current_user_id() );
$owner         = get_userdata( get_post_field( 'post_author', $collection_id ) );
$list_tag      = $is_ordered ? 'ol' : 'ul';

if ( $is_private || ! $story_ids ) {
	add_action( 'fictop_page_alerts', function() use ( $is_private ) {
		?>
		<div class="fictop-message fictop-message-warning" role="status">
			<span class="fictop-message-icon" aria-hidden="true">&#9888;</span>
			<span class="fictop-message-content">
				<?php echo esc_html( $is_private ? __( 'This collection is private. Only its owner and the moderators can see it.', 'fictopolis' ) : __( 'Readers cannot see this collection until it has a visible story.', 'fictopolis' ) ); ?>
			</span>
		</div>
		<?php
	} );
}

fictop_render_page_header( 'view-collection', array( 'collection_id' => $collection_id ) );
?>

<div class="fictop-collection-single">
	<header class="fictop-story-header">
		<div class="fictop-story-title-row">
			<h1 class="fictop-title fictop-collection-title"><?php echo esc_html( get_post_field( 'post_title', $collection_id ) ); ?></h1>
			<?php if ( $can_manage ) : ?>
				<a href="<?php echo esc_url( Fictop_URL_Manager::get_instance()->get_edit_url( 'collection', $collection_id ) ); ?>" class="fictop-button small">
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<p class="fictop-collection-meta">
			<?php
			/* translators: %d: number of stories */
			echo esc_html( sprintf( _n( 'Collection with %d story', 'Collection with %d stories', count( $story_ids ), 'fictopolis' ), count( $story_ids ) ) );

			if ( $owner ) {
				echo ' &middot; ' . wp_kses_post(
					sprintf(
						/* translators: %s: link to the profile of the user */
						__( 'Created by %s', 'fictopolis' ),
						'<a href="' . esc_url( fictop_get_user_profile_url( $owner ) ) . '">' . esc_html( $owner->display_name ) . '</a>'
					)
				);
			}
			?>
		</p>
	</header>

	<?php if ( '' !== get_post_field( 'post_content', $collection_id ) ) : ?>
		<div class="fictop-collection-description"><?php echo wpautop( esc_html( get_post_field( 'post_content', $collection_id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php endif; ?>

	<?php echo Fictop_Shortcodes_Buttons::action_buttons( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<section class="fictop-stories-page" aria-labelledby="collection-stories-heading">
		<h2 id="collection-stories-heading"><?php echo esc_html( $is_ordered ? __( 'Stories in reading order', 'fictopolis' ) : __( 'Stories', 'fictopolis' ) ); ?></h2>
		<<?php echo esc_html( $list_tag ); ?> class="fictop-list-stories">
			<?php
			fictop_preload_story_card_index_data( $story_ids );
			foreach ( $story_ids as $index => $story_id ) :
				?>
				<li>
					<?php if ( $is_ordered ) : ?>
						<p class="fictop-list-part"><?php echo absint( $index + 1 ); ?></p>
					<?php endif; ?>
					<?php echo fictop_get_story_card_html( $story_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</li>
			<?php endforeach; ?>
		</<?php echo esc_html( $list_tag ); ?>>
	</section>
</div>
