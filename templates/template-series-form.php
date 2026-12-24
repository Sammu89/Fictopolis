<?php
/**
 * Template for editing a series
 *
 * Every change is a normal form post, handled by Fictop_Series::handle_request().
 *
 * @package Fictopolis
 * @subpackage Templates
 * @since 2.8.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$series_id = get_the_ID();
$user_id   = fictop_get_effective_current_user_id();

if ( ! Fictop_Series::can_manage( $series_id, $user_id ) ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content"><?php esc_html_e( 'You do not have permission to edit this series.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

add_action( 'fictop_page_alerts', array( 'Fictop_Flash_Messages', 'render_messages' ) );
fictop_render_page_header( 'edit-series', array( 'series_id' => $series_id ) );

$entries   = Fictop_Series::get_entries( $series_id );
$available = Fictop_Series::get_available_stories( $user_id, $series_id );
$form_url  = Fictop_URL_Manager::get_instance()->get_edit_url( 'series', $series_id );
$part      = 0;
?>

<div class="fictop-list-edit">
	<header class="fictop-story-title-row">
		<h1 class="fictop-title"><?php esc_html_e( 'Edit Series', 'fictopolis' ); ?></h1>
		<a href="<?php the_permalink(); ?>" class="fictop-button small secondary">
			<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View Series', 'fictopolis' ), 'dashicons-visibility' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	</header>

	<section id="series-stories" aria-labelledby="series-stories-heading">
		<h2 id="series-stories-heading"><?php esc_html_e( 'Stories in reading order', 'fictopolis' ); ?></h2>

		<?php if ( $entries ) : ?>
			<div class="fictop-stories-table-wrapper">
				<table class="fictop-stories-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Part', 'fictopolis' ); ?></th>
							<th><?php esc_html_e( 'Story', 'fictopolis' ); ?></th>
							<th><?php esc_html_e( 'Status', 'fictopolis' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $entries as $index => $entry ) : ?>
							<?php
							$story_id   = (int) $entry->story_id;
							$is_pending = Fictop_Series::STATUS_PENDING === $entry->status;
							$is_visible = fictop_is_story_publicly_visible( $story_id );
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
											echo esc_html( sprintf( __( 'by %s', 'fictopolis' ), $author->display_name ) );
											?>
										</small>
									<?php endif; ?>
								</td>
								<td>
									<?php
									if ( $is_pending ) {
										esc_html_e( 'Waiting for the author to accept', 'fictopolis' );
									} elseif ( ! $is_visible ) {
										esc_html_e( 'Hidden from readers', 'fictopolis' );
									} else {
										esc_html_e( 'In the series', 'fictopolis' );
									}
									?>
								</td>
								<td>
									<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="fictop-list-actions">
										<?php
										Fictop_Series::render_form_fields( $series_id, $story_id );
										Fictop_Series::render_form_button( 'move_up', __( 'Up', 'fictopolis' ), 'dashicons-arrow-up-alt2', 'small', 0 === $index );
										Fictop_Series::render_form_button( 'move_down', __( 'Down', 'fictopolis' ), 'dashicons-arrow-down-alt2', 'small', count( $entries ) - 1 === $index );
										Fictop_Series::render_form_button( 'remove', $is_pending ? __( 'Cancel Invitation', 'fictopolis' ) : __( 'Remove', 'fictopolis' ), 'dashicons-no-alt', 'small danger' );
										?>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p><?php esc_html_e( 'This series has no stories yet.', 'fictopolis' ); ?></p>
		<?php endif; ?>
	</section>

	<section aria-labelledby="series-add-heading">
		<h2 id="series-add-heading"><?php esc_html_e( 'Add a Story', 'fictopolis' ); ?></h2>

		<?php if ( $available ) : ?>
			<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="fictop-form-field fictop-inline-form">
				<?php Fictop_Series::render_form_fields( $series_id ); ?>
				<label for="fictop_series_story_id"><?php esc_html_e( 'One of your stories', 'fictopolis' ); ?></label>
				<select id="fictop_series_story_id" name="fictop_series_story_id" class="fictop-select" required>
					<option value=""><?php esc_html_e( 'Select...', 'fictopolis' ); ?></option>
					<?php foreach ( $available as $story ) : ?>
						<option value="<?php echo absint( $story->ID ); ?>">
							<?php
							echo esc_html( $story->post_title );
							if ( 'publish' !== $story->post_status ) {
								echo esc_html( ' (' . __( 'Hidden', 'fictopolis' ) . ')' );
							}
							?>
						</option>
					<?php endforeach; ?>
				</select>
				<?php Fictop_Series::render_form_button( 'add', __( 'Add Story', 'fictopolis' ), 'dashicons-plus-alt' ); ?>
			</form>
		<?php endif; ?>

		<?php if ( ! Fictop_Individual_Mode::is_active() ) : ?>
			<form method="post" action="<?php echo esc_url( $form_url ); ?>" class="fictop-form-field fictop-inline-form">
				<?php Fictop_Series::render_form_fields( $series_id ); ?>
				<label for="fictop_series_story_url"><?php esc_html_e( 'A story by another author', 'fictopolis' ); ?></label>
				<input type="url" id="fictop_series_story_url" name="fictop_series_story_url" class="fictop-input" placeholder="<?php esc_attr_e( 'Paste the link of the story', 'fictopolis' ); ?>" aria-describedby="fictop-series-story-url-help" required>
				<?php Fictop_Series::render_form_button( 'add', __( 'Invite', 'fictopolis' ), 'dashicons-email-alt' ); ?>
				<p class="description" id="fictop-series-story-url-help"><?php esc_html_e( 'The author gets an invitation. The story enters the series only if the author accepts.', 'fictopolis' ); ?></p>
			</form>
		<?php endif; ?>
	</section>

	<section aria-labelledby="series-details-heading">
		<h2 id="series-details-heading"><?php esc_html_e( 'Series Details', 'fictopolis' ); ?></h2>

		<form method="post" action="<?php echo esc_url( $form_url ); ?>">
			<?php Fictop_Series::render_form_fields( $series_id ); ?>

			<div class="fictop-form-field">
				<label for="fictop_series_title"><?php esc_html_e( 'Title', 'fictopolis' ); ?></label>
				<input type="text" id="fictop_series_title" name="fictop_series_title" class="fictop-input" maxlength="200" value="<?php echo esc_attr( get_post_field( 'post_title', $series_id ) ); ?>" required>
			</div>

			<div class="fictop-form-field">
				<label for="fictop_series_description"><?php esc_html_e( 'Description', 'fictopolis' ); ?></label>
				<textarea id="fictop_series_description" name="fictop_series_description" class="fictop-textarea" rows="5"><?php echo esc_html( get_post_field( 'post_content', $series_id ) ); ?></textarea>
			</div>

			<div class="fictop-form-field fictop-has-dropzone">
				<label for="fictop_series_cover"><?php esc_html_e( 'Cover image', 'fictopolis' ); ?></label>
				<?php if ( fictop_current_user_can_add_images() ) : ?>
					<div
						id="fictop_series_cover_dropzone"
						class="fictop-image-dropzone"
						data-target="#fictop_series_cover"
						data-title="<?php esc_attr_e( 'Select Series Cover Image', 'fictopolis' ); ?>"
						role="button"
						tabindex="0"
						aria-label="<?php esc_attr_e( 'Click or drag to upload series cover image', 'fictopolis' ); ?>"
					>
						<div class="fictop-dropzone-placeholder">
							<span class="fictop-dropzone-placeholder-icon dashicons dashicons-cloud-upload" aria-hidden="true"></span>
							<span class="fictop-dropzone-placeholder-text"><?php esc_html_e( 'Click to select image', 'fictopolis' ); ?></span>
							<span class="fictop-dropzone-placeholder-hint"><?php esc_html_e( 'or drag and drop here', 'fictopolis' ); ?></span>
						</div>
					</div>
				<?php endif; ?>
				<input type="url" id="fictop_series_cover" name="fictop_series_cover" class="fictop-input" value="<?php echo esc_attr( get_post_meta( $series_id, Fictop_Series::COVER_META, true ) ); ?>" placeholder="<?php esc_attr_e( 'Image URL will appear here', 'fictopolis' ); ?>">
				<p class="description">
					<?php echo esc_html( fictop_current_user_can_add_images() ? __( 'Select an image or enter a URL directly.', 'fictopolis' ) : __( 'Enter the URL of an image.', 'fictopolis' ) ); ?>
				</p>
			</div>

			<?php Fictop_Series::render_form_button( 'save', __( 'Save Series', 'fictopolis' ), 'dashicons-saved' ); ?>
		</form>
	</section>

	<section aria-labelledby="series-delete-heading">
		<h2 id="series-delete-heading"><?php esc_html_e( 'Delete Series', 'fictopolis' ); ?></h2>
		<p><?php esc_html_e( 'The stories are not deleted.', 'fictopolis' ); ?></p>
		<form method="post" action="<?php echo esc_url( $form_url ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete this series? This action cannot be undone.', 'fictopolis' ) ); ?>');">
			<?php
			Fictop_Series::render_form_fields( $series_id );
			Fictop_Series::render_form_button( 'delete', __( 'Delete Series', 'fictopolis' ), 'dashicons-trash', 'danger' );
			?>
		</form>
	</section>
</div>
