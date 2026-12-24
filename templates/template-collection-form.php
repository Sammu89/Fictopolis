<?php
/**
 * Template for editing a collection
 *
 * Every change is a normal form post, handled by Fanfic_Collections::handle_request().
 *
 * @package FanfictionManager
 * @subpackage Templates
 * @since 2.9.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$collection_id = get_the_ID();

if ( ! Fanfic_Collections::can_manage( $collection_id, fanfic_get_effective_current_user_id() ) ) {
	?>
	<div class="fanfic-message fanfic-message-error" role="alert">
		<span class="fanfic-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fanfic-message-content"><?php esc_html_e( 'You do not have permission to edit this collection.', 'fanfiction-manager' ); ?></span>
	</div>
	<?php
	return;
}

add_action( 'fanfic_page_alerts', array( 'Fanfic_Flash_Messages', 'render_messages' ) );
fanfic_render_page_header( 'edit-collection', array( 'collection_id' => $collection_id ) );

$entries    = Fanfic_Collections::get_entries( $collection_id );
$visible    = Fanfic_Collections::get_visible_story_ids( $collection_id );
$is_ordered = Fanfic_Collections::is_ordered( $collection_id );
$form_url   = Fanfic_URL_Manager::get_instance()->get_edit_url( 'collection', $collection_id );
?>

<div class="fanfic-list-edit">
	<header class="fanfic-story-title-row">
		<h1 class="fanfic-title"><?php esc_html_e( 'Edit Collection', 'fanfiction-manager' ); ?></h1>
		<a href="<?php the_permalink(); ?>" class="fanfic-button small secondary">
			<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'View Collection', 'fanfiction-manager' ), 'dashicons-visibility' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	</header>

	<section id="collection-stories" aria-labelledby="collection-stories-heading">
		<h2 id="collection-stories-heading"><?php echo esc_html( $is_ordered ? __( 'Stories in reading order', 'fanfiction-manager' ) : __( 'Stories', 'fanfiction-manager' ) ); ?></h2>

		<?php if ( $entries ) : ?>
			<div class="fanfic-stories-table-wrapper">
				<table class="fanfic-stories-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Story', 'fanfiction-manager' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'fanfiction-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $entries as $index => $entry ) : ?>
							<?php
							$story_id = (int) $entry->story_id;
							$author   = get_userdata( get_post_field( 'post_author', $story_id ) );
							?>
							<tr>
								<td>
									<?php if ( in_array( $story_id, $visible, true ) ) : ?>
										<a href="<?php echo esc_url( get_permalink( $story_id ) ); ?>"><?php echo esc_html( get_the_title( $story_id ) ); ?></a>
										<?php if ( $author ) : ?>
											<br><small>
												<?php
												/* translators: %s: author name */
												echo esc_html( sprintf( __( 'by %s', 'fanfiction-manager' ), $author->display_name ) );
												?>
											</small>
										<?php endif; ?>
									<?php else : ?>
										<?php // The title of a hidden story stays secret. ?>
										<em><?php esc_html_e( 'This story is not available at the moment', 'fanfiction-manager' ); ?></em>
									<?php endif; ?>
								</td>
								<td>
									<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="fanfic-list-actions">
										<?php
										Fanfic_Collections::render_form_fields( $collection_id, $story_id );
										if ( $is_ordered ) {
											Fanfic_Collections::render_form_button( 'move_up', __( 'Up', 'fanfiction-manager' ), 'dashicons-arrow-up-alt2', 'small', 0 === $index );
											Fanfic_Collections::render_form_button( 'move_down', __( 'Down', 'fanfiction-manager' ), 'dashicons-arrow-down-alt2', 'small', count( $entries ) - 1 === $index );
										}
										Fanfic_Collections::render_form_button( 'remove', __( 'Remove', 'fanfiction-manager' ), 'dashicons-no-alt', 'small danger' );
										?>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p><?php esc_html_e( 'This collection has no stories yet.', 'fanfiction-manager' ); ?></p>
		<?php endif; ?>
	</section>

	<section aria-labelledby="collection-add-heading">
		<h2 id="collection-add-heading"><?php esc_html_e( 'Add a Story', 'fanfiction-manager' ); ?></h2>

		<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="fanfic-form-field fanfic-inline-form">
			<?php Fanfic_Collections::render_form_fields( $collection_id ); ?>
			<label for="fanfic_collection_story_url"><?php esc_html_e( 'Link of the story', 'fanfiction-manager' ); ?></label>
			<input type="url" id="fanfic_collection_story_url" name="fanfic_collection_story_url" class="fanfic-input" placeholder="<?php esc_attr_e( 'Paste the link of the story', 'fanfiction-manager' ); ?>" aria-describedby="fanfic-collection-story-url-help" required>
			<?php Fanfic_Collections::render_form_button( 'add', __( 'Add Story', 'fanfiction-manager' ), 'dashicons-plus-alt' ); ?>
			<p class="description" id="fanfic-collection-story-url-help"><?php esc_html_e( 'You can also add a story from its own page, with "Add to a collection".', 'fanfiction-manager' ); ?></p>
		</form>
	</section>

	<section aria-labelledby="collection-details-heading">
		<h2 id="collection-details-heading"><?php esc_html_e( 'Collection Details', 'fanfiction-manager' ); ?></h2>

		<form method="post" action="<?php echo esc_url( $form_url ); ?>">
			<?php Fanfic_Collections::render_form_fields( $collection_id ); ?>

			<div class="fanfic-form-field">
				<label for="fanfic_collection_title"><?php esc_html_e( 'Title', 'fanfiction-manager' ); ?></label>
				<input type="text" id="fanfic_collection_title" name="fanfic_collection_title" class="fanfic-input" maxlength="200" value="<?php echo esc_attr( get_post_field( 'post_title', $collection_id ) ); ?>" required>
			</div>

			<div class="fanfic-form-field">
				<label for="fanfic_collection_description"><?php esc_html_e( 'Description', 'fanfiction-manager' ); ?></label>
				<textarea id="fanfic_collection_description" name="fanfic_collection_description" class="fanfic-textarea" rows="5"><?php echo esc_textarea( get_post_field( 'post_content', $collection_id ) ); ?></textarea>
			</div>

			<div class="fanfic-form-field fanfic-checkbox-field">
				<label for="fanfic_collection_ordered">
					<input type="checkbox" id="fanfic_collection_ordered" name="fanfic_collection_ordered" value="1" <?php checked( $is_ordered ); ?>>
					<?php esc_html_e( 'The stories have a reading order', 'fanfiction-manager' ); ?>
				</label>
				<label for="fanfic_collection_private">
					<input type="checkbox" id="fanfic_collection_private" name="fanfic_collection_private" value="1" <?php checked( 'private', get_post_status( $collection_id ) ); ?>>
					<?php esc_html_e( 'Private: only the owner and the moderators can see it', 'fanfiction-manager' ); ?>
				</label>
			</div>

			<?php Fanfic_Collections::render_form_button( 'save', __( 'Save Collection', 'fanfiction-manager' ), 'dashicons-saved' ); ?>
		</form>
	</section>

	<section aria-labelledby="collection-delete-heading">
		<h2 id="collection-delete-heading"><?php esc_html_e( 'Delete Collection', 'fanfiction-manager' ); ?></h2>
		<p><?php esc_html_e( 'The stories are not deleted.', 'fanfiction-manager' ); ?></p>
		<form method="post" action="<?php echo esc_url( $form_url ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete this collection? This action cannot be undone.', 'fanfiction-manager' ) ); ?>');">
			<?php
			Fanfic_Collections::render_form_fields( $collection_id );
			Fanfic_Collections::render_form_button( 'delete', __( 'Delete Collection', 'fanfiction-manager' ), 'dashicons-trash', 'danger' );
			?>
		</form>
	</section>
</div>
