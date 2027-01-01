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

$fictop_series_id = get_the_ID();
$fictop_user_id   = fictop_get_effective_current_user_id();

if ( ! Fictop_Series::can_manage( $fictop_series_id, $fictop_user_id ) ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert">
		<span class="fictop-message-content"><?php esc_html_e( 'You do not have permission to edit this series.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

fictop_render_page_header( 'edit-series', array( 'series_id' => $fictop_series_id ) );

$fictop_entries   = Fictop_Series::get_entries( $fictop_series_id );
$fictop_available = Fictop_Series::get_available_stories( $fictop_user_id, $fictop_series_id );
$fictop_form_url  = Fictop_URL_Manager::get_instance()->get_edit_url( 'series', $fictop_series_id );
$fictop_part      = 0;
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

		<?php if ( $fictop_entries ) : ?>
			<ul class="fictop-rows">
				<?php foreach ( $fictop_entries as $fictop_index => $fictop_entry ) : ?>
					<?php
					$fictop_story_id   = (int) $fictop_entry->story_id;
					$fictop_is_pending = Fictop_Series::STATUS_PENDING === $fictop_entry->status;
					$fictop_is_visible = fictop_is_story_publicly_visible( $fictop_story_id );
					$fictop_author     = get_userdata( get_post_field( 'post_author', $fictop_story_id ) );
					$fictop_details    = array();
					if ( $fictop_is_visible && ! $fictop_is_pending ) {
						/* translators: %d: position of the story in the series */
						$fictop_details[] = sprintf( __( 'Part %d', 'fictopolis' ), ++$fictop_part );
					}
					if ( $fictop_author ) {
						$fictop_details[] = $fictop_author->display_name;
					}
					if ( $fictop_is_pending ) {
						$fictop_details[] = __( 'Waiting for the author to accept', 'fictopolis' );
					} elseif ( ! $fictop_is_visible ) {
						$fictop_details[] = __( 'Hidden from readers', 'fictopolis' );
					}
					?>
					<li class="fictop-row">
						<span class="fictop-row-cover" aria-hidden="true"><?php echo fictop_get_story_cover_html( $fictop_story_id, '44px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></span>
						<div class="fictop-row-text">
							<a href="<?php echo esc_url( get_permalink( $fictop_story_id ) ); ?>"><?php echo esc_html( get_the_title( $fictop_story_id ) ); ?></a>
							<p><?php echo esc_html( implode( ' · ', $fictop_details ) ); ?></p>
						</div>
						<form method="post" action="<?php echo esc_url( $fictop_form_url ); ?>" class="fictop-list-actions">
							<?php
							Fictop_Series::render_form_fields( $fictop_series_id, $fictop_story_id );
							Fictop_Series::render_form_button( 'move_up', __( 'Up', 'fictopolis' ), 'dashicons-arrow-up-alt2', 'small', 0 === $fictop_index );
							Fictop_Series::render_form_button( 'move_down', __( 'Down', 'fictopolis' ), 'dashicons-arrow-down-alt2', 'small', count( $fictop_entries ) - 1 === $fictop_index );
							Fictop_Series::render_form_button( 'remove', $fictop_is_pending ? __( 'Cancel Invitation', 'fictopolis' ) : __( 'Remove', 'fictopolis' ), '', 'small secondary' );
							?>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'This series has no stories yet.', 'fictopolis' ); ?></p>
		<?php endif; ?>
	</section>

	<section aria-labelledby="series-add-heading">
		<h2 id="series-add-heading"><?php esc_html_e( 'Add a Story', 'fictopolis' ); ?></h2>

		<?php if ( $fictop_available ) : ?>
			<form method="post" action="<?php echo esc_url( $fictop_form_url ); ?>" class="fictop-form-field fictop-inline-form">
				<?php Fictop_Series::render_form_fields( $fictop_series_id ); ?>
				<label for="fictop_series_story_id"><?php esc_html_e( 'One of your stories', 'fictopolis' ); ?></label>
				<select id="fictop_series_story_id" name="fictop_series_story_id" class="fictop-select" required>
					<option value=""><?php esc_html_e( 'Select...', 'fictopolis' ); ?></option>
					<?php foreach ( $fictop_available as $fictop_story ) : ?>
						<option value="<?php echo absint( $fictop_story->ID ); ?>">
							<?php
							echo esc_html( $fictop_story->post_title );
							if ( 'publish' !== $fictop_story->post_status ) {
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
			<?php Fictop_Series::render_story_search( $fictop_series_id, __( 'Invite another author: search by title or author', 'fictopolis' ), 'series-stories' ); ?>
			<p class="description"><?php esc_html_e( 'The author gets an invitation. The story enters the series only if the author accepts.', 'fictopolis' ); ?></p>
		<?php endif; ?>
	</section>

	<section aria-labelledby="series-details-heading">
		<h2 id="series-details-heading"><?php esc_html_e( 'Series Details', 'fictopolis' ); ?></h2>

		<form method="post" action="<?php echo esc_url( $fictop_form_url ); ?>">
			<?php Fictop_Series::render_form_fields( $fictop_series_id ); ?>

			<div class="fictop-form-field">
				<label for="fictop_series_title"><?php esc_html_e( 'Title', 'fictopolis' ); ?></label>
				<input type="text" id="fictop_series_title" name="fictop_series_title" class="fictop-input" maxlength="200" value="<?php echo esc_attr( get_post_field( 'post_title', $fictop_series_id ) ); ?>" required>
			</div>

			<div class="fictop-form-field">
				<label for="fictop_series_description"><?php esc_html_e( 'Description', 'fictopolis' ); ?></label>
				<textarea id="fictop_series_description" name="fictop_series_description" class="fictop-textarea" rows="5"><?php echo esc_html( get_post_field( 'post_content', $fictop_series_id ) ); ?></textarea>
			</div>

			<?php
			Fictop_Cover_Maker::render_field(
				array(
					'field'       => 'fictop_series_cover',
					'label'       => __( 'Cover', 'fictopolis' ),
					'image_url'   => (string) get_post_meta( $fictop_series_id, Fictop_Series::COVER_META, true ),
					'post_id'     => $fictop_series_id,
					'title_field' => 'fictop_series_title',
					'plain_cover' => '',
					'empty_text'  => __( 'No cover', 'fictopolis' ),
				)
			);
			?>

			<?php Fictop_Series::render_form_button( 'save', __( 'Save Series', 'fictopolis' ), 'dashicons-saved' ); ?>
		</form>
	</section>

	<section aria-labelledby="series-delete-heading">
		<h2 id="series-delete-heading"><?php esc_html_e( 'Delete Series', 'fictopolis' ); ?></h2>
		<p><?php esc_html_e( 'The stories are not deleted.', 'fictopolis' ); ?></p>
		<form method="post" action="<?php echo esc_url( $fictop_form_url ); ?>" data-fictop-confirm="<?php echo esc_attr( __( 'Are you sure you want to delete this series? This action cannot be undone.', 'fictopolis' ) ); ?>" data-fictop-confirm-label="<?php esc_attr_e( 'Delete Series', 'fictopolis' ); ?>">
			<?php
			Fictop_Series::render_form_fields( $fictop_series_id );
			Fictop_Series::render_form_button( 'delete', __( 'Delete Series', 'fictopolis' ), 'dashicons-trash', 'danger' );
			?>
		</form>
	</section>
</div>
