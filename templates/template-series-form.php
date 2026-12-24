<?php
/**
 * Template for editing a series
 *
 * Every change is a normal form post, handled by Fanfic_Series::handle_request().
 *
 * @package FanfictionManager
 * @subpackage Templates
 * @since 2.8.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$series_id = get_the_ID();
$user_id   = fanfic_get_effective_current_user_id();

if ( ! Fanfic_Series::can_manage( $series_id, $user_id ) ) {
	?>
	<div class="fanfic-message fanfic-message-error" role="alert">
		<span class="fanfic-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fanfic-message-content"><?php esc_html_e( 'You do not have permission to edit this series.', 'fanfiction-manager' ); ?></span>
	</div>
	<?php
	return;
}

add_action( 'fanfic_page_alerts', array( 'Fanfic_Flash_Messages', 'render_messages' ) );
fanfic_render_page_header( 'edit-series', array( 'series_id' => $series_id ) );

$entries   = Fanfic_Series::get_entries( $series_id );
$available = Fanfic_Series::get_available_stories( $user_id, $series_id );
$form_url  = Fanfic_URL_Manager::get_instance()->get_edit_url( 'series', $series_id );
$part      = 0;
?>

<div class="fanfic-list-edit">
	<header class="fanfic-story-title-row">
		<h1 class="fanfic-title"><?php esc_html_e( 'Edit Series', 'fanfiction-manager' ); ?></h1>
		<a href="<?php the_permalink(); ?>" class="fanfic-button small secondary">
			<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'View Series', 'fanfiction-manager' ), 'dashicons-visibility' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	</header>

	<section id="series-stories" aria-labelledby="series-stories-heading">
		<h2 id="series-stories-heading"><?php esc_html_e( 'Stories in reading order', 'fanfiction-manager' ); ?></h2>

		<?php if ( $entries ) : ?>
			<div class="fanfic-stories-table-wrapper">
				<table class="fanfic-stories-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Part', 'fanfiction-manager' ); ?></th>
							<th><?php esc_html_e( 'Story', 'fanfiction-manager' ); ?></th>
							<th><?php esc_html_e( 'Status', 'fanfiction-manager' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'fanfiction-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $entries as $index => $entry ) : ?>
							<?php
							$story_id   = (int) $entry->story_id;
							$is_pending = Fanfic_Series::STATUS_PENDING === $entry->status;
							$is_visible = fanfic_is_story_publicly_visible( $story_id );
							$author     = get_userdata( get_post_field( 'post_author', $story_id ) );
							?>
							<tr>
								<td><?php echo $is_visible && ! $is_pending ? absint( ++$part ) : '&ndash;'; ?></td>
								<td>
									<a href="<?php echo esc_url( get_permalink( $story_id ) ); ?>"><?php echo esc_html( get_the_title( $story_id ) ); ?></a>
									<?php if ( $author ) : ?>
										<br><small>
											<?php
											/* translators: %s: author name */
											echo esc_html( sprintf( __( 'by %s', 'fanfiction-manager' ), $author->display_name ) );
											?>
										</small>
									<?php endif; ?>
								</td>
								<td>
									<?php
									if ( $is_pending ) {
										esc_html_e( 'Waiting for the author to accept', 'fanfiction-manager' );
									} elseif ( ! $is_visible ) {
										esc_html_e( 'Hidden from readers', 'fanfiction-manager' );
									} else {
										esc_html_e( 'In the series', 'fanfiction-manager' );
									}
									?>
								</td>
								<td>
									<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="fanfic-list-actions">
										<?php
										Fanfic_Series::render_form_fields( $series_id, $story_id );
										Fanfic_Series::render_form_button( 'move_up', __( 'Up', 'fanfiction-manager' ), 'dashicons-arrow-up-alt2', 'small', 0 === $index );
										Fanfic_Series::render_form_button( 'move_down', __( 'Down', 'fanfiction-manager' ), 'dashicons-arrow-down-alt2', 'small', count( $entries ) - 1 === $index );
										Fanfic_Series::render_form_button( 'remove', $is_pending ? __( 'Cancel Invitation', 'fanfiction-manager' ) : __( 'Remove', 'fanfiction-manager' ), 'dashicons-no-alt', 'small danger' );
										?>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p><?php esc_html_e( 'This series has no stories yet.', 'fanfiction-manager' ); ?></p>
		<?php endif; ?>
	</section>

	<section aria-labelledby="series-add-heading">
		<h2 id="series-add-heading"><?php esc_html_e( 'Add a Story', 'fanfiction-manager' ); ?></h2>

		<?php if ( $available ) : ?>
			<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="fanfic-form-field fanfic-inline-form">
				<?php Fanfic_Series::render_form_fields( $series_id ); ?>
				<label for="fanfic_series_story_id"><?php esc_html_e( 'One of your stories', 'fanfiction-manager' ); ?></label>
				<select id="fanfic_series_story_id" name="fanfic_series_story_id" class="fanfic-select" required>
					<option value=""><?php esc_html_e( 'Select...', 'fanfiction-manager' ); ?></option>
					<?php foreach ( $available as $story ) : ?>
						<option value="<?php echo absint( $story->ID ); ?>">
							<?php
							echo esc_html( $story->post_title );
							if ( 'publish' !== $story->post_status ) {
								echo esc_html( ' (' . __( 'Hidden', 'fanfiction-manager' ) . ')' );
							}
							?>
						</option>
					<?php endforeach; ?>
				</select>
				<?php Fanfic_Series::render_form_button( 'add', __( 'Add Story', 'fanfiction-manager' ), 'dashicons-plus-alt' ); ?>
			</form>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="fanfic-form-field fanfic-inline-form">
			<?php Fanfic_Series::render_form_fields( $series_id ); ?>
			<label for="fanfic_series_story_url"><?php esc_html_e( 'A story by another author', 'fanfiction-manager' ); ?></label>
			<input type="url" id="fanfic_series_story_url" name="fanfic_series_story_url" class="fanfic-input" placeholder="<?php esc_attr_e( 'Paste the link of the story', 'fanfiction-manager' ); ?>" aria-describedby="fanfic-series-story-url-help" required>
			<?php Fanfic_Series::render_form_button( 'add', __( 'Invite', 'fanfiction-manager' ), 'dashicons-email-alt' ); ?>
			<p class="description" id="fanfic-series-story-url-help"><?php esc_html_e( 'The author gets an invitation. The story enters the series only if the author accepts.', 'fanfiction-manager' ); ?></p>
		</form>
	</section>

	<section aria-labelledby="series-details-heading">
		<h2 id="series-details-heading"><?php esc_html_e( 'Series Details', 'fanfiction-manager' ); ?></h2>

		<form method="post" action="<?php echo esc_url( $form_url ); ?>">
			<?php Fanfic_Series::render_form_fields( $series_id ); ?>

			<div class="fanfic-form-field">
				<label for="fanfic_series_title"><?php esc_html_e( 'Title', 'fanfiction-manager' ); ?></label>
				<input type="text" id="fanfic_series_title" name="fanfic_series_title" class="fanfic-input" maxlength="200" value="<?php echo esc_attr( get_post_field( 'post_title', $series_id ) ); ?>" required>
			</div>

			<div class="fanfic-form-field">
				<label for="fanfic_series_description"><?php esc_html_e( 'Description', 'fanfiction-manager' ); ?></label>
				<textarea id="fanfic_series_description" name="fanfic_series_description" class="fanfic-textarea" rows="5"><?php echo esc_textarea( get_post_field( 'post_content', $series_id ) ); ?></textarea>
			</div>

			<div class="fanfic-form-field fanfic-has-dropzone">
				<label for="fanfic_series_cover"><?php esc_html_e( 'Cover image', 'fanfiction-manager' ); ?></label>
				<?php if ( fanfic_current_user_can_add_images() ) : ?>
					<div
						id="fanfic_series_cover_dropzone"
						class="fanfic-image-dropzone"
						data-target="#fanfic_series_cover"
						data-title="<?php esc_attr_e( 'Select Series Cover Image', 'fanfiction-manager' ); ?>"
						role="button"
						tabindex="0"
						aria-label="<?php esc_attr_e( 'Click or drag to upload series cover image', 'fanfiction-manager' ); ?>"
					>
						<div class="fanfic-dropzone-placeholder">
							<span class="fanfic-dropzone-placeholder-icon dashicons dashicons-cloud-upload" aria-hidden="true"></span>
							<span class="fanfic-dropzone-placeholder-text"><?php esc_html_e( 'Click to select image', 'fanfiction-manager' ); ?></span>
							<span class="fanfic-dropzone-placeholder-hint"><?php esc_html_e( 'or drag and drop here', 'fanfiction-manager' ); ?></span>
						</div>
					</div>
				<?php endif; ?>
				<input type="url" id="fanfic_series_cover" name="fanfic_series_cover" class="fanfic-input" value="<?php echo esc_attr( get_post_meta( $series_id, Fanfic_Series::COVER_META, true ) ); ?>" placeholder="<?php esc_attr_e( 'Image URL will appear here', 'fanfiction-manager' ); ?>">
				<p class="description">
					<?php echo esc_html( fanfic_current_user_can_add_images() ? __( 'Select an image or enter a URL directly.', 'fanfiction-manager' ) : __( 'Enter the URL of an image.', 'fanfiction-manager' ) ); ?>
				</p>
			</div>

			<?php Fanfic_Series::render_form_button( 'save', __( 'Save Series', 'fanfiction-manager' ), 'dashicons-saved' ); ?>
		</form>
	</section>

	<section aria-labelledby="series-delete-heading">
		<h2 id="series-delete-heading"><?php esc_html_e( 'Delete Series', 'fanfiction-manager' ); ?></h2>
		<p><?php esc_html_e( 'The stories are not deleted.', 'fanfiction-manager' ); ?></p>
		<form method="post" action="<?php echo esc_url( $form_url ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete this series? This action cannot be undone.', 'fanfiction-manager' ) ); ?>');">
			<?php
			Fanfic_Series::render_form_fields( $series_id );
			Fanfic_Series::render_form_button( 'delete', __( 'Delete Series', 'fanfiction-manager' ), 'dashicons-trash', 'danger' );
			?>
		</form>
	</section>
</div>
