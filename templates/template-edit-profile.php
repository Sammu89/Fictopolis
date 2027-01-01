<?php
/**
 * Template: Edit Profile
 * Description: User profile editing form
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Security check
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-content">
			<?php esc_html_e( 'Please log in to edit your profile.', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( wp_login_url( fictop_get_current_url() ) ); ?>" class="fictop-button"><?php esc_html_e( 'Login', 'fictopolis' ); ?></a>
		</span>
	</div>
	<?php
	return;
}

// Get current user data
$fictop_current_user          = wp_get_current_user();
$fictop_display_name          = $fictop_current_user->display_name;
$fictop_user_email            = $fictop_current_user->user_email;
$fictop_user_url              = $fictop_current_user->user_url;
$fictop_bio                   = $fictop_current_user->description;
$fictop_avatar_url            = get_user_meta( $fictop_current_user->ID, '_fictop_avatar_url', true );
$fictop_image_upload_settings = function_exists( 'fictop_get_image_upload_settings' ) ? fictop_get_image_upload_settings() : array(
	'enabled'   => false,
	'max_value' => 1,
	'max_unit'  => 'mb',
);
$fictop_image_upload_enabled  = ! empty( $fictop_image_upload_settings['enabled'] );

?>

<?php fictop_render_page_header( 'edit-profile' ); ?>

<?php
if ( isset( $_GET['updated'] ) && 'success' === $_GET['updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
	Fictop_Flash_Messages::show_now( 'success', __( 'Profile updated successfully.', 'fictopolis' ) );
}

// Validation errors from transient
$fictop_errors = get_transient( 'fictop_profile_errors_' . $fictop_current_user->ID );
if ( $fictop_errors ) {
	delete_transient( 'fictop_profile_errors_' . $fictop_current_user->ID );
	Fictop_Flash_Messages::show_now( 'error', '', $fictop_errors );
}

/**
 * Hook for adding messages to the profile form.
 *
 * @since 1.2.0
 * @param WP_User $fictop_current_user The current user object.
 */
do_action( 'fictop_profile_form_messages', $fictop_current_user );
?>

<p><?php esc_html_e( 'Update your author profile information.', 'fictopolis' ); ?></p>

<section class="fictop-content-section" role="region" aria-label="<?php esc_attr_e( 'Profile edit form', 'fictopolis' ); ?>">
	<div class="fictop-form-wrapper fictop-profile-form">
		<div class="fictop-form-header">
			<h2><?php esc_html_e( 'Edit Profile', 'fictopolis' ); ?></h2>
		</div>

		<form method="post" class="fictop-profile-form" id="fictop-profile-form"<?php echo $fictop_image_upload_enabled ? ' enctype="multipart/form-data"' : ''; ?>>
			<div class="fictop-form-content">
				<?php wp_nonce_field( 'fictop_edit_profile_action', 'fictop_edit_profile_nonce' ); ?>

				<!-- Display Name -->
				<div class="fictop-form-field">
					<label for="display_name"><?php esc_html_e( 'Display Name', 'fictopolis' ); ?></label>
					<input
						type="text"
						id="display_name"
						name="display_name"
						class="fictop-input"
						required
						value="<?php echo isset( $_POST['display_name'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) ) : esc_attr( $fictop_display_name ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent. ?>"
					/>
				</div>

				<!-- Email -->
				<div class="fictop-form-field">
					<label for="user_email"><?php esc_html_e( 'Email Address', 'fictopolis' ); ?></label>
					<input
						type="email"
						id="user_email"
						name="user_email"
						class="fictop-input"
						required
						value="<?php echo isset( $_POST['user_email'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['user_email'] ) ) ) : esc_attr( $fictop_user_email ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent. ?>"
					/>
				</div>

				<!-- Password -->
				<div class="fictop-form-field">
					<label for="fictop_current_password"><?php esc_html_e( 'Current Password', 'fictopolis' ); ?></label>
					<input
						type="password"
						id="fictop_current_password"
						name="fictop_current_password"
						class="fictop-input"
						autocomplete="current-password"
					/>
					<p class="fictop-field-description"><?php esc_html_e( 'Fill in the three password fields only to change your password.', 'fictopolis' ); ?></p>
				</div>
				<?php Fictop_Account_Pages::render_password_fields( false ); ?>

				<!-- Website -->
				<div class="fictop-form-field">
					<label for="user_url"><?php esc_html_e( 'Website', 'fictopolis' ); ?></label>
					<input
						type="url"
						id="user_url"
						name="user_url"
						class="fictop-input"
						value="<?php echo isset( $_POST['user_url'] ) ? esc_attr( esc_url_raw( wp_unslash( $_POST['user_url'] ) ) ) : esc_attr( $fictop_user_url ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent. ?>"
					/>
				</div>

				<!-- Bio -->
				<div class="fictop-form-field">
					<label for="description"><?php esc_html_e( 'Bio', 'fictopolis' ); ?></label>
					<textarea
						id="description"
						name="description"
						class="fictop-textarea"
						rows="6"
						maxlength="5000"
					><?php echo isset( $_POST['description'] ) ? esc_textarea( sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) ) : esc_textarea( $fictop_bio ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent. ?></textarea>
				</div>

				<?php if ( Fictop_Collections::is_enabled() ) : ?>
				<!-- Collections. Hidden, not removed, in individual use: saving the form must keep the choice. -->
				<div class="fictop-form-field fictop-checkbox-field"<?php echo Fictop_Individual_Mode::is_active() ? ' hidden' : ''; ?>>
					<label for="fictop_no_collections">
						<input type="hidden" name="fictop_collections_choice" value="1">
						<input
							type="checkbox"
							id="fictop_no_collections"
							name="fictop_no_collections"
							value="1"
							<?php checked( (bool) get_user_meta( $fictop_current_user->ID, Fictop_Collections::OPT_OUT_META, true ) ); ?>
						/>
						<?php esc_html_e( 'Do not allow my stories in the collections of other people', 'fictopolis' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'You can also take a single story out of a collection, on the page of the story.', 'fictopolis' ); ?></p>
				</div>
				<?php endif; ?>

				<!-- Favorites -->
				<div class="fictop-form-field fictop-checkbox-field">
					<label for="fictop_public_favorites">
						<input
							type="checkbox"
							id="fictop_public_favorites"
							name="fictop_public_favorites"
							value="1"
							<?php checked( (bool) get_user_meta( $fictop_current_user->ID, Fictop_Follows::PUBLIC_META, true ) ); ?>
						/>
						<?php esc_html_e( 'Show my favorites on my profile', 'fictopolis' ); ?>
					</label>
				</div>

				<!-- Avatar Upload -->
				<div class="fictop-form-field fictop-has-dropzone">
					<label><?php esc_html_e( 'Avatar Image', 'fictopolis' ); ?></label>

					<?php if ( $fictop_image_upload_enabled ) : ?>
					<!--
						File-input dropzone: uses <label for="fictop_avatar_file"> so a plain click
						opens the native file picker — no wp.media dependency needed on the frontend.
						data-target is intentionally absent so FictopMediaUploader does NOT auto-init.
					-->
					<label
						for="fictop_avatar_file"
						id="fictop_avatar_dropzone"
						class="fictop-image-dropzone"
						tabindex="0"
						aria-label="<?php esc_attr_e( 'Click or drag to upload avatar image', 'fictopolis' ); ?>"
					>
						<div class="fictop-dropzone-placeholder" id="fictop-avatar-placeholder"<?php echo $fictop_avatar_url ? ' style="display:none;"' : ''; ?>>
							<span class="fictop-dropzone-placeholder-icon dashicons dashicons-cloud-upload" aria-hidden="true"></span>
							<span class="fictop-dropzone-placeholder-text"><?php esc_html_e( 'Click to select avatar', 'fictopolis' ); ?></span>
							<span class="fictop-dropzone-placeholder-hint"><?php esc_html_e( 'or drag and drop here', 'fictopolis' ); ?></span>
						</div>
						<div class="fictop-dropzone-preview" id="fictop-avatar-preview"<?php echo $fictop_avatar_url ? '' : ' style="display:none;"'; ?>>
							<img src="<?php echo $fictop_avatar_url ? esc_url( $fictop_avatar_url ) : ''; ?>" alt="" id="fictop-avatar-preview-img">
							<button type="button" class="fictop-dropzone-remove" id="fictop-avatar-remove-btn" aria-label="<?php esc_attr_e( 'Remove avatar', 'fictopolis' ); ?>">&times;</button>
						</div>
					</label>

					<!-- Hidden file input triggered by the label above -->
					<input
						type="file"
						id="fictop_avatar_file"
						name="fictop_avatar_file"
						accept="image/jpeg,image/png,image/gif,image/webp"
						style="position:absolute;width:1px;height:1px;overflow:hidden;opacity:0;"
						aria-hidden="true"
						tabindex="-1"
					>

					<!-- Preserves the current avatar URL on save; JS clears it to remove the avatar -->
					<input type="hidden" id="fictop_avatar_url" name="fictop_avatar_url" value="<?php echo esc_attr( $fictop_avatar_url ); ?>">

					<p class="description">
						<?php esc_html_e( 'JPG, PNG, GIF or WebP. Click or drag-and-drop to upload.', 'fictopolis' ); ?>
					</p>

					<?php else : ?>
					<!-- File uploads disabled: fall back to plain URL input -->
					<input
						type="url"
						id="fictop_avatar_url"
						name="fictop_avatar_url"
						class="fictop-input"
						value="<?php echo isset( $_POST['fictop_avatar_url'] ) ? esc_attr( esc_url_raw( wp_unslash( $_POST['fictop_avatar_url'] ) ) ) : esc_attr( $fictop_avatar_url ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent. ?>"
						placeholder="<?php esc_attr_e( 'Image URL', 'fictopolis' ); ?>"
						aria-label="<?php esc_attr_e( 'Avatar image URL', 'fictopolis' ); ?>"
					>
					<p class="description">
						<?php esc_html_e( 'Enter a direct URL to your avatar image.', 'fictopolis' ); ?>
					</p>
					<?php endif; ?>
				</div>
			</div>

			<!-- Hidden fields -->
			<input type="hidden" name="fictop_edit_profile_submit" value="1" />

			<!-- Form Actions -->
			<div class="fictop-form-actions">
				<button type="submit" class="fictop-button">
					<?php esc_html_e( 'Update Profile', 'fictopolis' ); ?>
				</button>
				<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button secondary">
					<?php esc_html_e( 'Cancel', 'fictopolis' ); ?>
				</a>
			</div>
		</form>
	</div>
</section>

<nav aria-label="<?php esc_attr_e( 'Profile navigation', 'fictopolis' ); ?>">
	<p><a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button-link"><?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?></a></p>
</nav>

<?php
if ( $fictop_image_upload_enabled ) {
	fictop_enqueue_script( 'fictopolis-edit-profile' );
}
?>
