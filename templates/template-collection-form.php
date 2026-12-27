<?php
/**
 * Template for editing a collection
 *
 * Every change is a normal form post, handled by Fictop_Collections::handle_request().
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

if ( ! Fictop_Collections::can_manage( $collection_id, fictop_get_effective_current_user_id() ) ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert">
		<span class="fictop-message-content"><?php esc_html_e( 'You do not have permission to edit this collection.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

fictop_render_page_header( 'edit-collection', array( 'collection_id' => $collection_id ) );

$entries    = Fictop_Collections::get_entries( $collection_id );
$visible    = Fictop_Collections::get_visible_story_ids( $collection_id );
$is_ordered = Fictop_Collections::is_ordered( $collection_id );
$form_url   = Fictop_URL_Manager::get_instance()->get_edit_url( 'collection', $collection_id );
?>

<div class="fictop-list-edit">
	<header class="fictop-story-title-row">
		<h1 class="fictop-title"><?php esc_html_e( 'Edit Collection', 'fictopolis' ); ?></h1>
		<a href="<?php the_permalink(); ?>" class="fictop-button small secondary">
			<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View Collection', 'fictopolis' ), 'dashicons-visibility' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	</header>

	<section id="collection-stories" aria-labelledby="collection-stories-heading">
		<h2 id="collection-stories-heading"><?php echo esc_html( $is_ordered ? __( 'Stories in reading order', 'fictopolis' ) : __( 'Stories', 'fictopolis' ) ); ?></h2>

		<?php if ( $entries ) : ?>
			<ul class="fictop-rows">
				<?php foreach ( $entries as $index => $entry ) : ?>
					<?php
					$story_id   = (int) $entry->story_id;
					$is_visible = in_array( $story_id, $visible, true );
					$author     = get_userdata( get_post_field( 'post_author', $story_id ) );
					?>
					<li class="fictop-row">
						<span class="fictop-row-cover" aria-hidden="true"><?php echo $is_visible ? fictop_get_story_cover_html( $story_id, '44px' ) : '<span class="dashicons dashicons-hidden"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></span>
						<div class="fictop-row-text">
							<?php if ( $is_visible ) : ?>
								<a href="<?php echo esc_url( get_permalink( $story_id ) ); ?>"><?php echo esc_html( get_the_title( $story_id ) ); ?></a>
								<?php if ( $author ) : ?>
									<p><?php echo esc_html( $author->display_name ); ?></p>
								<?php endif; ?>
							<?php else : ?>
								<?php // The title and the cover of a hidden story stay secret. ?>
								<em><?php esc_html_e( 'This story is not available at the moment', 'fictopolis' ); ?></em>
							<?php endif; ?>
						</div>
						<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="fictop-list-actions">
							<?php
							Fictop_Collections::render_form_fields( $collection_id, $story_id );
							if ( $is_ordered ) {
								Fictop_Collections::render_form_button( 'move_up', __( 'Up', 'fictopolis' ), 'dashicons-arrow-up-alt2', 'small', 0 === $index );
								Fictop_Collections::render_form_button( 'move_down', __( 'Down', 'fictopolis' ), 'dashicons-arrow-down-alt2', 'small', count( $entries ) - 1 === $index );
							}
							Fictop_Collections::render_form_button( 'remove', __( 'Remove', 'fictopolis' ), '', 'small secondary' );
							?>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'This collection has no stories yet.', 'fictopolis' ); ?></p>
		<?php endif; ?>
	</section>

	<section aria-labelledby="collection-add-heading">
		<h2 id="collection-add-heading"><?php esc_html_e( 'Add a Story', 'fictopolis' ); ?></h2>

		<?php Fictop_Collections::render_story_search( $collection_id, __( 'Search by title or author', 'fictopolis' ), 'collection-stories' ); ?>
	</section>

	<section aria-labelledby="collection-details-heading">
		<h2 id="collection-details-heading"><?php esc_html_e( 'Collection Details', 'fictopolis' ); ?></h2>

		<form method="post" action="<?php echo esc_url( $form_url ); ?>">
			<?php Fictop_Collections::render_form_fields( $collection_id ); ?>

			<div class="fictop-form-field">
				<label for="fictop_collection_title"><?php esc_html_e( 'Title', 'fictopolis' ); ?></label>
				<input type="text" id="fictop_collection_title" name="fictop_collection_title" class="fictop-input" maxlength="200" value="<?php echo esc_attr( get_post_field( 'post_title', $collection_id ) ); ?>" required>
			</div>

			<div class="fictop-form-field">
				<label for="fictop_collection_description"><?php esc_html_e( 'Description', 'fictopolis' ); ?></label>
				<textarea id="fictop_collection_description" name="fictop_collection_description" class="fictop-textarea" rows="5"><?php echo esc_html( get_post_field( 'post_content', $collection_id ) ); ?></textarea>
			</div>

			<div class="fictop-form-field fictop-checkbox-field">
				<label for="fictop_collection_ordered">
					<input type="checkbox" id="fictop_collection_ordered" name="fictop_collection_ordered" value="1" <?php checked( $is_ordered ); ?>>
					<?php esc_html_e( 'The stories have a reading order', 'fictopolis' ); ?>
				</label>
				<label for="fictop_collection_private">
					<input type="checkbox" id="fictop_collection_private" name="fictop_collection_private" value="1" <?php checked( 'private', get_post_status( $collection_id ) ); ?>>
					<?php esc_html_e( 'Private: only the owner and the moderators can see it', 'fictopolis' ); ?>
				</label>
			</div>

			<?php Fictop_Collections::render_form_button( 'save', __( 'Save Collection', 'fictopolis' ), 'dashicons-saved' ); ?>
		</form>
	</section>

	<section aria-labelledby="collection-delete-heading">
		<h2 id="collection-delete-heading"><?php esc_html_e( 'Delete Collection', 'fictopolis' ); ?></h2>
		<p><?php esc_html_e( 'The stories are not deleted.', 'fictopolis' ); ?></p>
		<form method="post" action="<?php echo esc_url( $form_url ); ?>" data-fictop-confirm="<?php echo esc_attr( __( 'Are you sure you want to delete this collection? This action cannot be undone.', 'fictopolis' ) ); ?>" data-fictop-confirm-label="<?php esc_attr_e( 'Delete Collection', 'fictopolis' ); ?>">
			<?php
			Fictop_Collections::render_form_fields( $collection_id );
			Fictop_Collections::render_form_button( 'delete', __( 'Delete Collection', 'fictopolis' ), 'dashicons-trash', 'danger' );
			?>
		</form>
	</section>
</div>
