<?php
/**
 * Template Name: Story Form (Unified Create/Edit)
 * Description: Unified form for creating new stories and editing existing ones
 *
 * This template handles both:
 * - Create mode: /fanfiction/?action=create-story (no story_id)
 * - Edit mode: /fanfiction/stories/{story-slug}/?action=edit (has story_id from singular context)
 *
 * @package Fictopolis
 * @since 2.0.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if user is logged in
if ( ! is_user_logged_in() ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-content">
			<?php esc_html_e( 'You must be logged in to create or edit stories.', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( wp_login_url( fictop_get_current_url() ) ); ?>" class="fictop-button">
				<?php esc_html_e( 'Log In', 'fictopolis' ); ?>
			</a>
		</span>
	</div>
	<?php
	return;
}

$fictop_story_form_user = wp_get_current_user();
if ( in_array( 'fictopolis_banned_user', (array) $fictop_story_form_user->roles, true ) ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-content">
			<?php esc_html_e( 'Your account is suspended. You can view your stories, but you cannot create or edit them.', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button">
				<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
			</a>
		</span>
	</div>
	<?php
	return;
}

// ========================================================================
// MODE DETECTION: Create vs Edit
// ========================================================================

// Detect if we're in edit mode based on whether we're viewing a singular story
$fictop_is_edit_mode = is_singular( 'fictopolis_story' );
$fictop_story_id     = $fictop_is_edit_mode ? get_the_ID() : 0;
$fictop_story        = null;
$fictop_story_title  = '';

// The author of a blocked story only corrects it
$fictop_is_correction = false;

// For edit mode, validate story exists and user has permission
if ( $fictop_is_edit_mode ) {
	$fictop_story = get_post( $fictop_story_id );

	if ( ! $fictop_story || 'fictopolis_story' !== $fictop_story->post_type ) {
		?>
		<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
			<span class="fictop-message-content">
				<?php esc_html_e( 'Story not found.', 'fictopolis' ); ?>
				<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button">
					<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
				</a>
			</span>
		</div>
		<?php
		return;
	}

	// Check if user has permission to edit this story
	if ( ! current_user_can( 'edit_fictopolis_story', $fictop_story_id ) ) {
		?>
		<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
			<span class="fictop-message-content">
				<?php esc_html_e( 'Access Denied: You do not have permission to edit this story.', 'fictopolis' ); ?>
				<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button">
					<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
				</a>
			</span>
		</div>
		<?php
		return;
	}

	$fictop_is_blocked = (bool) get_post_meta( $fictop_story_id, '_fictop_story_blocked', true );
	if ( $fictop_is_blocked ) {
		$fictop_is_moderator_view = function_exists( 'fictop_current_user_can_use_moderation_controls' ) && fictop_current_user_can_use_moderation_controls();
		if ( ! $fictop_is_moderator_view && function_exists( 'fictop_render_restriction_notice' ) ) {
			fictop_render_restriction_notice(
				'story',
				$fictop_story_id,
				'edit-story',
				array(
					array(
						'label' => __( 'Back to Dashboard', 'fictopolis' ),
						'url'   => fictop_get_dashboard_url(),
					),
					array(
						'label' => __( 'View Story', 'fictopolis' ),
						'url'   => get_permalink( $fictop_story_id ),
						'class' => 'secondary',
					),
				)
			);
		}
		if ( ! $fictop_is_moderator_view && ! Fictop_Block_Review::can_correct( $fictop_story_id ) ) {
			return;
		}
		$fictop_is_correction = ! $fictop_is_moderator_view;
	}

	$fictop_story_title = $fictop_story->post_title;
} elseif ( ! current_user_can( 'edit_fictopolis_stories' ) ) {
	// Create mode - check if user has capability to create stories
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-content"><?php esc_html_e( 'Access Denied: You do not have permission to create stories.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

// ========================================================================
// FORM SUBMISSION HANDLING
// ========================================================================
// NOTE: Form submission is handled in includes/handlers/class-fictop-story-handler.php
// via the handle_unified_story_form() method hooked to template_redirect.
// This ensures processing happens before any output (headers) are sent.
// ========================================================================

?>

<!-- Include Warning Modals Template -->
<?php require __DIR__ . '/modal-warnings.php'; ?>

<?php
fictop_render_page_header(
	'edit-story',
	array(
		'story_id'     => $fictop_story_id,
		'story_title'  => $fictop_story_title,
		'is_edit_mode' => $fictop_is_edit_mode,
	)
);
?>

<?php
if ( isset( $_GET['success'] ) && 'true' === $_GET['success'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
	Fictop_Flash_Messages::show_now( 'success', __( 'Story updated successfully!', 'fictopolis' ) );
}

if ( isset( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
	Fictop_Flash_Messages::show_now( 'error', sanitize_text_field( wp_unslash( $_GET['error'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
}

// Validation errors from transient
$fictop_errors = get_transient( 'fictop_story_errors_' . get_current_user_id() );
if ( $fictop_errors ) {
	delete_transient( 'fictop_story_errors_' . get_current_user_id() );
	Fictop_Flash_Messages::show_now( 'error', '', $fictop_errors );
}

// Pre-save validation errors
$fictop_validation_errors = $fictop_is_edit_mode ? get_transient( 'fictop_story_validation_errors_' . get_current_user_id() . '_' . $fictop_story_id ) : false;
if ( $fictop_validation_errors ) {
	delete_transient( 'fictop_story_validation_errors_' . get_current_user_id() . '_' . $fictop_story_id );
	Fictop_Flash_Messages::show_now( 'error', fictop_get_validation_error_heading( 'story' ), $fictop_validation_errors );
}

/**
 * Hook for adding messages to the story form.
 *
 * @since 1.2.0
 * @param int  $story_id     Story ID (0 for create mode).
 * @param bool $is_edit_mode Whether we're in edit mode.
 */
do_action( 'fictop_story_form_messages', $fictop_story_id, $fictop_is_edit_mode );
?>
<?php
if ( $fictop_is_edit_mode ) {
	fictop_render_moderation_controls( 'view-story', array( 'story_id' => $fictop_story_id ) );
}
?>

<?php
// ========================================================================
// PREPARE FORM VARIABLES
// ========================================================================

$fictop_current_genres        = array();
$fictop_current_status        = '';
$fictop_current_fandoms       = array();
$fictop_current_fandom_labels = array();
$fictop_current_coauthors     = array();
$fictop_is_original_work      = false;
$fictop_featured_image        = '';
$fictop_story_introduction    = '';
$fictop_default_create_status = 0;
$fictop_can_edit_publish_date = function_exists( 'fictop_can_edit_publish_date' ) ? fictop_can_edit_publish_date( get_current_user_id() ) : false;
$fictop_story_publish_date    = current_time( 'Y-m-d' );
$fictop_story_licence         = 'all-rights-reserved';
$fictop_story_licence_type    = 'all-rights-reserved';

if ( $fictop_is_edit_mode ) {
	// Pre-populate variables for edit mode
	$fictop_current_genres     = wp_get_object_terms( $fictop_story->ID, 'fictopolis_genre', array( 'fields' => 'ids' ) );
	$fictop_current_status_obj = wp_get_object_terms( $fictop_story->ID, 'fictopolis_status', array( 'fields' => 'ids' ) );
	$fictop_current_status     = ! empty( $fictop_current_status_obj ) ? $fictop_current_status_obj[0] : '';
	if ( class_exists( 'Fictop_Fandoms' ) && Fictop_Fandoms::is_enabled() ) {
		$fictop_current_fandoms       = Fictop_Fandoms::get_story_fandom_ids( $fictop_story->ID );
		$fictop_current_fandom_labels = Fictop_Fandoms::get_story_fandom_labels( $fictop_story->ID, true );
		$fictop_is_original_work      = (bool) get_post_meta( $fictop_story->ID, Fictop_Fandoms::META_ORIGINAL, true );
	}
	if ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() ) {
		$fictop_db_coauthors = Fictop_Coauthors::get_all_story_coauthors( $fictop_story->ID );
		foreach ( (array) $fictop_db_coauthors as $fictop_coauthor ) {
			$fictop_coauthor_id = isset( $fictop_coauthor->ID ) ? absint( $fictop_coauthor->ID ) : 0;
			if ( ! $fictop_coauthor_id ) {
				continue;
			}
			$fictop_current_coauthors[] = array(
				'id'           => $fictop_coauthor_id,
				'display_name' => isset( $fictop_coauthor->display_name ) ? (string) $fictop_coauthor->display_name : '',
				'status'       => isset( $fictop_coauthor->status ) ? sanitize_key( $fictop_coauthor->status ) : '',
			);
		}
	}
	$fictop_featured_image = (string) get_post_meta( $fictop_story->ID, '_fictop_featured_image', true );
	if ( '' === $fictop_featured_image ) {
		$fictop_featured_image = (string) get_the_post_thumbnail_url( $fictop_story->ID, 'full' );
	}
	$fictop_story_introduction = $fictop_story->post_excerpt;
	$fictop_story_publish_date = mysql2date( 'Y-m-d', $fictop_story->post_date, false );
	if ( class_exists( 'Fictop_Licence' ) && Fictop_Licence::is_enabled() ) {
		$fictop_story_licence = Fictop_Licence::get_story_licence( $fictop_story->ID );
	}
}
if ( isset( $_POST['fictop_story_publish_date'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
	$fictop_story_publish_date = sanitize_text_field( wp_unslash( $_POST['fictop_story_publish_date'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
}
if ( isset( $_POST['fictop_story_licence'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
	$fictop_story_licence = sanitize_text_field( wp_unslash( $_POST['fictop_story_licence'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
}
if ( in_array( $fictop_story_licence, array( 'cc-by', 'cc-by-sa', 'cc-by-nc', 'cc-by-nc-sa', 'cc-by-nd', 'cc-by-nc-nd' ), true ) ) {
	$fictop_story_licence_type = 'creative-commons';
} elseif ( 'public-domain' === $fictop_story_licence ) {
	$fictop_story_licence_type = 'public-domain';
}
if ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() && isset( $_POST['fictop_story_coauthors'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
	$fictop_posted_coauthor_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $_POST['fictop_story_coauthors'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
	$fictop_status_map          = array();
	foreach ( $fictop_current_coauthors as $fictop_existing_coauthor ) {
		if ( isset( $fictop_existing_coauthor['id'] ) ) {
			$fictop_status_map[ absint( $fictop_existing_coauthor['id'] ) ] = isset( $fictop_existing_coauthor['status'] ) ? (string) $fictop_existing_coauthor['status'] : '';
		}
	}

	$fictop_current_coauthors = array();
	if ( ! empty( $fictop_posted_coauthor_ids ) ) {
		$fictop_coauthor_users = get_users(
			array(
				'include' => $fictop_posted_coauthor_ids,
				'fields'  => array( 'ID', 'display_name' ),
			)
		);

		$fictop_users_by_id = array();
		foreach ( (array) $fictop_coauthor_users as $fictop_coauthor_user ) {
			$fictop_users_by_id[ absint( $fictop_coauthor_user->ID ) ] = (string) $fictop_coauthor_user->display_name;
		}

		foreach ( $fictop_posted_coauthor_ids as $fictop_posted_coauthor_id ) {
			if ( ! isset( $fictop_users_by_id[ $fictop_posted_coauthor_id ] ) ) {
				continue;
			}
			$fictop_current_coauthors[] = array(
				'id'           => $fictop_posted_coauthor_id,
				'display_name' => $fictop_users_by_id[ $fictop_posted_coauthor_id ],
				'status'       => isset( $fictop_status_map[ $fictop_posted_coauthor_id ] ) ? $fictop_status_map[ $fictop_posted_coauthor_id ] : '',
			);
		}
	}
}

$fictop_form_mode = $fictop_is_edit_mode ? 'edit' : 'create';
if ( ! $fictop_is_edit_mode ) {
	// Default new stories to the canonical "ongoing" status term.
	$fictop_status_map = get_option( 'fictop_default_status_term_ids', array() );
	if ( isset( $fictop_status_map['ongoing'] ) ) {
		$fictop_default_create_status = absint( $fictop_status_map['ongoing'] );
	}

	if ( ! $fictop_default_create_status ) {
		$fictop_ongoing_term = get_term_by( 'slug', 'ongoing', 'fictopolis_status' );
		if ( $fictop_ongoing_term && ! is_wp_error( $fictop_ongoing_term ) ) {
			$fictop_default_create_status = absint( $fictop_ongoing_term->term_id );
		}
	}
}
$fictop_image_upload_settings = function_exists( 'fictop_get_image_upload_settings' ) ? fictop_get_image_upload_settings() : array(
	'enabled'   => false,
	'max_value' => 1,
	'max_unit'  => 'mb',
);
$fictop_image_upload_enabled  = ! empty( $fictop_image_upload_settings['enabled'] );

?>

<!-- Main Content Area -->
<div class="fictop-content-layout">
	<!-- Story Form -->
	<div class="fictop-content-primary">
		<section class="fictop-content-section" class="fictop-form-section" aria-labelledby="form-heading">
			<h2 id="form-heading" class="screen-reader-text"><?php echo $fictop_is_edit_mode ? esc_html__( 'Story Edit Form', 'fictopolis' ) : esc_html__( 'Story Creation Form', 'fictopolis' ); ?></h2>

			<!-- Story Form -->
			<div class="fictop-form-wrapper fictop-story-form-<?php echo esc_attr( $fictop_form_mode ); ?>">
				<div class="fictop-form-header">
					<h2><?php echo $fictop_is_edit_mode ? sprintf( /* translators: %s: story title */ esc_html__( 'Edit Story: "%s"', 'fictopolis' ), esc_html( $fictop_story->post_title ) ) : esc_html__( 'Create New Story', 'fictopolis' ); ?></h2>
					<?php if ( $fictop_is_edit_mode ) : ?>
						<?php
						$fictop_post_status = get_post_status( $fictop_story_id );
						if ( fictop_is_story_blocked( $fictop_story_id ) ) {
							$fictop_status_class = 'blocked';
							$fictop_status_text  = __( 'Blocked', 'fictopolis' );
						} else {
							$fictop_status_class = 'publish' === $fictop_post_status ? 'published' : 'draft';
							// Use plain-language labels: "Visible" and "Hidden" instead of "Published" / "Draft"
							$fictop_status_text = 'publish' === $fictop_post_status ? __( 'Visible', 'fictopolis' ) : __( 'Hidden', 'fictopolis' );
						}
						$fictop_status_tone_class = function_exists( 'fictop_get_badge_tone_for_status' ) ? fictop_get_badge_tone_for_status( $fictop_status_class ) : 'is-muted';
						$fictop_status_icons      = array(
							'blocked'   => 'lock',
							'published' => 'visibility',
							'draft'     => 'hidden',
						);
						?>
						<span class="fictop-badge fictop-badge--status fictop-badge--status-lg <?php echo esc_attr( $fictop_status_tone_class ); ?> fictop-status-<?php echo esc_attr( $fictop_status_class ); ?>" data-badge-type="status" data-badge-scope="story-form-status" data-status="<?php echo esc_attr( $fictop_status_class ); ?>">
							<span class="dashicons dashicons-<?php echo esc_attr( $fictop_status_icons[ $fictop_status_class ] ); ?>" aria-hidden="true"></span>
							<?php echo esc_html( $fictop_status_text ); ?>
						</span>
					<?php endif; ?>
				</div>

				<form method="post" class="fictop-story-form" id="fictop-story-form" novalidate<?php echo $fictop_image_upload_enabled ? ' enctype="multipart/form-data"' : ''; ?>>
					<?php wp_nonce_field( 'fictop_story_form_action' . ( $fictop_is_edit_mode ? '_' . $fictop_story_id : '' ), 'fictop_story_nonce' ); ?>
					<?php
					$fictop_notes_enabled  = $fictop_is_edit_mode ? get_post_meta( $fictop_story_id, '_fictop_author_notes_enabled', true ) : '0';
					$fictop_notes_position = $fictop_is_edit_mode && 'above' === get_post_meta( $fictop_story_id, '_fictop_author_notes_position', true ) ? 'above' : 'below';
					$fictop_notes_content  = $fictop_is_edit_mode ? get_post_meta( $fictop_story_id, '_fictop_author_notes', true ) : '';
					if ( isset( $_POST['fictop_author_notes_enabled'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
						$fictop_notes_enabled = '1';
					}
					if ( isset( $_POST['fictop_author_notes_position'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
						$fictop_notes_position = ( 'above' === sanitize_key( wp_unslash( $_POST['fictop_author_notes_position'] ) ) ) ? 'above' : 'below'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
					}
					if ( isset( $_POST['fictop_author_notes'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
						$fictop_notes_content = wp_kses_post( wp_unslash( $_POST['fictop_author_notes'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
					}
					?>

					<div class="fictop-form-content">

						<!-- Story Title -->
						<div class="fictop-form-field">
							<label for="fictop_story_title"><?php esc_html_e( 'Story Title', 'fictopolis' ); ?><?php fictop_required_field_indicator(); ?></label>
							<input
								type="text"
								id="fictop_story_title"
								name="fictop_story_title"
								class="fictop-input"
								maxlength="200"
								required
								value="<?php echo isset( $_POST['fictop_story_title'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fictop_story_title'] ) ) ) : ( $fictop_is_edit_mode ? esc_attr( $fictop_story->post_title ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent. ?>"
							/>
						</div>

						<!-- Story Introduction -->
						<div class="fictop-form-field">
							<label for="fictop_story_intro"><?php esc_html_e( 'Story Introduction', 'fictopolis' ); ?><?php fictop_required_field_indicator(); ?></label>
							<textarea
								id="fictop_story_intro"
								name="fictop_story_introduction"
								class="fictop-textarea"
								rows="8"
								maxlength="10000"
								required
							><?php echo isset( $_POST['fictop_story_introduction'] ) ? esc_html( wp_kses_post( wp_unslash( $_POST['fictop_story_introduction'] ) ) ) : ( $fictop_is_edit_mode ? esc_html( $fictop_story->post_excerpt ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent. ?></textarea>
						</div>

						<!-- Author's Notes -->
						<div class="fictop-form-field fictop-author-notes-field">
							<label>
								<input type="checkbox" name="fictop_author_notes_enabled" value="1" class="fictop-author-notes-toggle" <?php checked( '1', $fictop_notes_enabled ); ?> />
								<?php esc_html_e( "Enable Author's Notes", 'fictopolis' ); ?>
							</label>
							<div class="fictop-author-notes-options" <?php echo '1' !== $fictop_notes_enabled ? 'style="display:none;"' : ''; ?>>
								<div class="fictop-author-notes-position-row">
									<span><?php esc_html_e( 'Notes', 'fictopolis' ); ?></span>
									<select name="fictop_author_notes_position" class="fictop-select">
										<option value="above" <?php selected( 'above', $fictop_notes_position ); ?>><?php esc_html_e( 'above', 'fictopolis' ); ?></option>
										<option value="below" <?php selected( 'below', $fictop_notes_position ); ?>><?php esc_html_e( 'below', 'fictopolis' ); ?></option>
									</select>
									<span><?php esc_html_e( 'the story content', 'fictopolis' ); ?></span>
								</div>
								<?php
								wp_editor(
									$fictop_notes_content,
									'fictop_story_author_notes',
									array(
										'textarea_name' => 'fictop_author_notes',
										'media_buttons' => false,
										'teeny'         => false,
										'quicktags'     => false,
										'tinymce'       => array(
											'toolbar1'  => 'bold italic underline bullist numlist blockquote undo redo',
											'toolbar2'  => '',
											'menubar'   => false,
											'statusbar' => true,
											'resize'    => 'vertical',
											'height'    => 220,
										),
									)
								);
								?>
							</div>
						</div>
					</div>

					<?php
					$fictop_is_cc = 'creative-commons' === $fictop_story_licence_type;
					?>
					<!-- Two columns with fixed contents, so a field never moves to the other side -->
					<div class="fictop-form-content fictop-form-columns">
						<div class="fictop-form-column">
							<!-- Status -->
							<div class="fictop-form-field">
								<label for="fictop_story_status"><?php esc_html_e( 'Status', 'fictopolis' ); ?><?php fictop_required_field_indicator(); ?></label>
								<select id="fictop_story_status" name="fictop_story_status" class="fictop-select" required>
									<option value=""><?php esc_html_e( 'Select a status...', 'fictopolis' ); ?></option>
									<?php
									$fictop_statuses = get_terms(
										array(
											'taxonomy'   => 'fictopolis_status',
											'hide_empty' => false,
										)
									);

									foreach ( $fictop_statuses as $fictop_story_status ) {
										$fictop_posted_status = isset( $_POST['fictop_story_status'] ) ? absint( $_POST['fictop_story_status'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
										$fictop_is_selected   = isset( $_POST['fictop_story_status'] ) ? // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
											absint( $fictop_story_status->term_id ) === $fictop_posted_status :
											( absint( $fictop_story_status->term_id ) === ( $fictop_is_edit_mode ? absint( $fictop_current_status ) : $fictop_default_create_status ) );
										?>
										<option value="<?php echo esc_attr( $fictop_story_status->term_id ); ?>" <?php selected( $fictop_is_selected ); ?>>
											<?php echo esc_html( $fictop_story_status->name ); ?>
										</option>
										<?php
									}
									?>
								</select>
							</div>

							<?php $fictop_current_language_id = 0; ?>
							<?php if ( class_exists( 'Fictop_Languages' ) && Fictop_Languages::is_enabled() ) : ?>
								<?php
								// Get current language for edit mode, or default to WP site language for new stories
								if ( $fictop_is_edit_mode ) {
									$fictop_current_language_id = Fictop_Languages::get_story_language_id( $fictop_story_id );
								} else {
									// Default to WordPress locale with explicit pt/es/zh fallback priority.
									$fictop_site_locale      = strtolower( str_replace( '_', '-', (string) get_locale() ) );
									$fictop_site_locale_base = strtok( $fictop_site_locale, '-' );
									$fictop_candidates       = array();

									if ( 'pt' === $fictop_site_locale_base ) {
										$fictop_candidates = ( 'pt-br' === $fictop_site_locale )
											? array( 'pt-br', 'pt', 'en' )
											: array( 'pt', 'pt-br', 'en' );
									} elseif ( 'es' === $fictop_site_locale_base ) {
										$fictop_candidates = ( 'es-es' === $fictop_site_locale || 'es' === $fictop_site_locale )
											? array( 'es-es', 'es-419', 'en' )
											: array( 'es-419', 'es-es', 'en' );
									} elseif ( 'zh' === $fictop_site_locale_base ) {
										$fictop_candidates = in_array( $fictop_site_locale, array( 'zh-tw', 'zh-hk' ), true )
											? array( 'zh-hant', 'zh', 'en' )
											: array( 'zh-hans', 'zh', 'en' );
									} elseif ( 'tl' === $fictop_site_locale_base ) {
										$fictop_candidates = array( 'fil', 'en' );
									} else {
										$fictop_candidates = array( $fictop_site_locale, $fictop_site_locale_base, 'en' );
									}

									$fictop_candidates = array_values( array_unique( array_filter( array_map( 'sanitize_title', $fictop_candidates ) ) ) );
									foreach ( $fictop_candidates as $fictop_candidate_slug ) {
										$fictop_wp_lang = Fictop_Languages::get_by_slug( $fictop_candidate_slug );
										if ( $fictop_wp_lang && ! empty( $fictop_wp_lang['is_active'] ) ) {
											$fictop_current_language_id = (int) $fictop_wp_lang['id'];
											break;
										}
									}
								}
								// Check for POST data
								if ( isset( $_POST['fictop_story_language'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
									$fictop_current_language_id = absint( $_POST['fictop_story_language'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
								}
								$fictop_available_languages = Fictop_Languages::get_active_languages();
								?>
								<!-- Language -->
								<div class="fictop-form-field">
									<label for="fictop_story_language"><?php esc_html_e( 'Language', 'fictopolis' ); ?></label>
									<select id="fictop_story_language" name="fictop_story_language" class="fictop-select">
										<option value=""><?php esc_html_e( 'Select a language...', 'fictopolis' ); ?></option>
										<?php foreach ( $fictop_available_languages as $fictop_lang ) : ?>
											<?php
											$fictop_lang_label = esc_html( $fictop_lang['name'] );
											if ( ! empty( $fictop_lang['native_name'] ) && $fictop_lang['native_name'] !== $fictop_lang['name'] ) {
												$fictop_lang_label .= ' (' . esc_html( $fictop_lang['native_name'] ) . ')';
											}
											?>
											<option value="<?php echo esc_attr( $fictop_lang['id'] ); ?>" <?php selected( $fictop_current_language_id, $fictop_lang['id'] ); ?>>
												<?php echo esc_html( $fictop_lang_label ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'Select the language your story is written in.', 'fictopolis' ); ?></p>
								</div>
							<?php endif; ?>

							<?php if ( class_exists( 'Fictop_Translations' ) && Fictop_Translations::is_enabled() ) : ?>
								<?php
								$fictop_current_translation_siblings = $fictop_is_edit_mode ? Fictop_Translations::get_translation_siblings( $fictop_story_id, false ) : array();
								?>
								<!-- Translation Links -->
								<div class="fictop-form-field fictop-translations-field" data-story-id="<?php echo esc_attr( $fictop_story_id ); ?>" data-story-language="<?php echo esc_attr( $fictop_current_language_id ); ?>">
									<label for="fictop_translation_search"><?php esc_html_e( 'Linked Translations', 'fictopolis' ); ?></label>
									<div class="fictop-pill-input-wrapper">
										<div class="fictop-selected-translations fictop-pill-values" aria-live="polite">
											<?php foreach ( $fictop_current_translation_siblings as $fictop_sibling ) : ?>
												<span class="fictop-pill-value" data-id="<?php echo esc_attr( $fictop_sibling['story_id'] ); ?>">
													<span class="fictop-pill-value-text"><?php echo esc_html( $fictop_sibling['title'] . ' - ' . $fictop_sibling['language_label'] ); ?></span>
													<button type="button" class="fictop-pill-value-remove" aria-label="<?php esc_attr_e( 'Remove translation link', 'fictopolis' ); ?>">&times;</button>
													<input type="hidden" name="fictop_story_translations[]" value="<?php echo esc_attr( $fictop_sibling['story_id'] ); ?>">
												</span>
											<?php endforeach; ?>
										</div>
										<input
											type="text"
											id="fictop_translation_search"
											class="fictop-input fictop-pill-input"
											autocomplete="off"
											placeholder="<?php esc_attr_e( 'Search your stories to link as translation...', 'fictopolis' ); ?>"
										/>
									</div>
									<div class="fictop-translation-results" role="listbox" aria-label="<?php esc_attr_e( 'Translation search results', 'fictopolis' ); ?>"></div>
									<p class="description"><?php esc_html_e( 'Link other stories you wrote in different languages as translations of this story. Genres, fandoms, and warnings will stay synchronized across linked translations. Changes here will automatically update the sister translated stories, and their changes will update this story as well.', 'fictopolis' ); ?></p>
								</div>
							<?php endif; ?>

							<?php if ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() ) : ?>
								<div class="fictop-form-field fictop-coauthors-field" data-story-id="<?php echo esc_attr( $fictop_story_id ); ?>" data-max-coauthors="<?php echo esc_attr( Fictop_Coauthors::get_max_coauthors() ); ?>">
									<label for="fictop_coauthor_search"><?php esc_html_e( 'Co-Authors', 'fictopolis' ); ?></label>
									<input
										type="text"
										id="fictop_coauthor_search"
										class="fictop-input"
										autocomplete="off"
										placeholder="<?php esc_attr_e( 'Search users to invite as co-authors...', 'fictopolis' ); ?>"
									/>
									<div class="fictop-coauthor-results" role="listbox" aria-label="<?php esc_attr_e( 'Co-author search results', 'fictopolis' ); ?>"></div>
									<div class="fictop-selected-coauthors fictop-pill-values" aria-live="polite">
										<?php foreach ( $fictop_current_coauthors as $fictop_coauthor ) : ?>
											<?php
											$fictop_coauthor_id     = isset( $fictop_coauthor['id'] ) ? absint( $fictop_coauthor['id'] ) : 0;
											$fictop_coauthor_name   = isset( $fictop_coauthor['display_name'] ) ? (string) $fictop_coauthor['display_name'] : '';
											$fictop_coauthor_status = isset( $fictop_coauthor['status'] ) ? sanitize_key( $fictop_coauthor['status'] ) : '';
											if ( ! $fictop_coauthor_id || '' === $fictop_coauthor_name ) {
												continue;
											}
											?>
											<span class="fictop-pill-value" data-id="<?php echo esc_attr( $fictop_coauthor_id ); ?>" data-status="<?php echo esc_attr( $fictop_coauthor_status ); ?>">
												<?php
												echo wp_kses_post(
													get_avatar(
														$fictop_coauthor_id,
														20,
														'',
														$fictop_coauthor_name,
														array(
															'class'   => 'fictop-coauthor-avatar',
															'loading' => 'lazy',
														)
													)
												);
												?>
												<span class="fictop-pill-value-text"><?php echo esc_html( $fictop_coauthor_name ); ?></span>
												<?php if ( 'pending' === $fictop_coauthor_status ) : ?>
													<span class="fictop-badge is-muted" data-badge-type="status" data-badge-scope="coauthor-status" data-status="pending"><?php esc_html_e( 'Pending', 'fictopolis' ); ?></span>
												<?php endif; ?>
												<button type="button" class="fictop-pill-value-remove" aria-label="<?php esc_attr_e( 'Remove co-author', 'fictopolis' ); ?>">&times;</button>
												<input type="hidden" name="fictop_story_coauthors[]" value="<?php echo esc_attr( $fictop_coauthor_id ); ?>">
											</span>
										<?php endforeach; ?>
									</div>
									<p class="description">
										<?php
										$fictop_max_coauthors = Fictop_Coauthors::get_max_coauthors();
										if ( $fictop_max_coauthors ) {
											/* translators: %d: max co-authors per story. */
											echo esc_html( sprintf( __( 'Maximum number of co-authors: %d.', 'fictopolis' ), $fictop_max_coauthors ) ) . ' ';
										}
										esc_html_e( 'Accepted co-authors can edit story metadata and chapters. Pending users can preview the story until they accept or refuse.', 'fictopolis' );
										?>
									</p>
								</div>
							<?php endif; ?>

							<!-- Cover -->
							<?php
							Fictop_Cover_Maker::render_field(
								array(
									'field'       => 'fictop_story_image',
									'label'       => __( 'Cover', 'fictopolis' ),
									'image_url'   => isset( $_POST['fictop_story_image'] ) ? esc_url_raw( wp_unslash( $_POST['fictop_story_image'] ) ) : (string) $fictop_featured_image, // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
									'post_id'     => absint( $fictop_story_id ),
									'title_field' => 'fictop_story_title',
									'plain_cover' => $fictop_is_edit_mode ? Fictop_Auto_Cover::draw_plain( $fictop_story_id, $fictop_story->post_title ) : '',
									'empty_text'  => __( 'A plain cover with the title', 'fictopolis' ),
								)
							);
							?>

							<!-- Genres -->
							<div class="fictop-form-field">
								<label><?php esc_html_e( 'Genres', 'fictopolis' ); ?><?php fictop_required_field_indicator(); ?></label>
								<div class="fictop-checkboxes fictop-checkboxes-grid">
									<?php
									$fictop_genres = get_terms(
										array(
											'taxonomy'   => 'fictopolis_genre',
											'hide_empty' => false,
										)
									);

									foreach ( $fictop_genres as $fictop_genre ) {
										$fictop_is_checked = isset( $_POST['fictop_story_genres'] ) ? // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
											in_array( (int) $fictop_genre->term_id, array_map( 'absint', (array) wp_unslash( $_POST['fictop_story_genres'] ) ), true ) : // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
											( $fictop_is_edit_mode && in_array( (int) $fictop_genre->term_id, array_map( 'absint', $fictop_current_genres ), true ) );
										?>
										<label class="fictop-checkbox-label">
											<input
												type="checkbox"
												name="fictop_story_genres[]"
												value="<?php echo esc_attr( $fictop_genre->term_id ); ?>"
												class="fictop-checkbox"
												<?php checked( $fictop_is_checked ); ?>
											/>
											<?php echo esc_html( $fictop_genre->name ); ?>
										</label>
										<?php
									}
									?>
								</div>
							</div>
						</div>
						<div class="fictop-form-column">
							<?php if ( class_exists( 'Fictop_Fandoms' ) && Fictop_Fandoms::is_enabled() ) : ?>
								<!-- Original Work -->
								<div class="fictop-form-field fictop-group-original-fandoms">
									<label><?php esc_html_e( 'Original Work', 'fictopolis' ); ?></label>
									<label class="fictop-checkbox-label">
										<input
											type="checkbox"
											name="fictop_is_original_work"
											value="1"
											class="fictop-checkbox"
											<?php checked( $fictop_is_original_work ); ?>
										/>
										<?php esc_html_e( 'This story is an original work', 'fictopolis' ); ?>
									</label>
									<p class="description"><?php esc_html_e( 'Original works do not use fandom tags.', 'fictopolis' ); ?></p>
								</div>

								<!-- Fandoms -->
								<?php
								echo fictop_render_fandom_multiselect_field( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
									array(
										'wrapper_class'    => 'fictop-form-field fictop-fandoms-field fictop-group-original-fandoms',
										'input_id'         => 'fictop_fandom_search',
										'selected_fandoms' => $fictop_current_fandom_labels,
										'trigger_placeholder' => __( 'Select Fandoms', 'fictopolis' ),
										'search_placeholder' => __( 'Search fandoms...', 'fictopolis' ),
										'description'      => ( Fictop_Fandoms::get_max_fandoms()
											/* translators: %d: max fandoms per story. */
											? sprintf( __( 'Maximum number of fandoms: %d.', 'fictopolis' ), Fictop_Fandoms::get_max_fandoms() ) . ' '
											: '' ) . __( 'Search requires at least 2 characters.', 'fictopolis' ),
										'max_fandoms'      => Fictop_Fandoms::get_max_fandoms(),
									)
								);
								?>
							<?php endif; ?>

							<?php
							// ========================================================================
							// CUSTOM TAXONOMIES SECTION
							// ========================================================================
							if ( class_exists( 'Fictop_Custom_Taxonomies' ) ) :
								$fictop_custom_taxonomies = Fictop_Custom_Taxonomies::get_active_taxonomies();
								foreach ( $fictop_custom_taxonomies as $fictop_custom_taxonomy ) :
									$fictop_custom_terms = Fictop_Custom_Taxonomies::get_active_terms( $fictop_custom_taxonomy['id'] );
									if ( empty( $fictop_custom_terms ) ) {
										continue;
									}

									// Get current values for edit mode
									$fictop_current_term_ids = array();
									if ( $fictop_is_edit_mode ) {
										$fictop_current_term_ids = Fictop_Custom_Taxonomies::get_story_term_ids( $fictop_story_id, $fictop_custom_taxonomy['id'] );
									}
									// Check for POST data
									$fictop_post_key = 'fictop_custom_' . $fictop_custom_taxonomy['slug'];
									if ( isset( $_POST[ $fictop_post_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
										$fictop_current_term_ids = array_map( 'absint', (array) $_POST[ $fictop_post_key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
									}
									?>
									<?php $fictop_ct_display_format = isset( $fictop_custom_taxonomy['display_format'] ) ? $fictop_custom_taxonomy['display_format'] : 'grid'; ?>
									<div class="fictop-form-field">
										<label for="fictop_custom_<?php echo esc_attr( $fictop_custom_taxonomy['slug'] ); ?>"><?php echo esc_html( $fictop_custom_taxonomy['name'] ); ?></label>
										<?php if ( 'single' === $fictop_custom_taxonomy['selection_type'] ) : ?>
											<select id="fictop_custom_<?php echo esc_attr( $fictop_custom_taxonomy['slug'] ); ?>" name="fictop_custom_<?php echo esc_attr( $fictop_custom_taxonomy['slug'] ); ?>" class="fictop-select">
												<option value=""><?php esc_html_e( 'Select...', 'fictopolis' ); ?></option>
												<?php foreach ( $fictop_custom_terms as $fictop_term ) : ?>
													<option value="<?php echo esc_attr( $fictop_term['id'] ); ?>" <?php selected( in_array( (int) $fictop_term['id'], $fictop_current_term_ids, true ) ); ?>>
														<?php echo esc_html( $fictop_term['name'] ); ?>
													</option>
												<?php endforeach; ?>
											</select>
										<?php elseif ( 'dropdown' === $fictop_ct_display_format ) : ?>
											<!-- Multi-select dropdown -->
											<?php
											$fictop_ct_selected_names = array();
											foreach ( $fictop_custom_terms as $fictop_term ) {
												if ( in_array( (int) $fictop_term['id'], $fictop_current_term_ids, true ) ) {
													$fictop_ct_selected_names[] = $fictop_term['name'];
												}
											}
											$fictop_ct_placeholder = sprintf(
												/* translators: %s: taxonomy name */
												esc_attr__( 'Select %s...', 'fictopolis' ),
												esc_attr( strtolower( $fictop_custom_taxonomy['name'] ) )
											);
											?>
											<div class="multi-select fictop-custom-multiselect" data-placeholder="<?php echo esc_attr( $fictop_ct_placeholder ); ?>">
												<button type="button" class="multi-select__trigger" aria-haspopup="listbox">
													<?php
													if ( ! empty( $fictop_ct_selected_names ) ) {
														if ( count( $fictop_ct_selected_names ) <= 2 ) {
															echo esc_html( implode( ', ', $fictop_ct_selected_names ) );
														} else {
															printf(
																/* translators: %d: number of items selected */
																esc_html__( '%d selected', 'fictopolis' ),
																count( $fictop_ct_selected_names )
															);
														}
													} else {
														echo esc_html( $fictop_ct_placeholder );
													}
													?>
												</button>
												<div class="multi-select__dropdown">
													<?php foreach ( $fictop_custom_terms as $fictop_term ) : ?>
														<?php $fictop_is_checked = in_array( (int) $fictop_term['id'], $fictop_current_term_ids, true ); ?>
														<label>
															<input type="checkbox" name="fictop_custom_<?php echo esc_attr( $fictop_custom_taxonomy['slug'] ); ?>[]" value="<?php echo esc_attr( $fictop_term['id'] ); ?>" <?php checked( $fictop_is_checked ); ?>>
															<span class="fictop-custom-term-name"><?php echo esc_html( $fictop_term['name'] ); ?></span>
														</label>
													<?php endforeach; ?>
												</div>
											</div>
										<?php elseif ( 'search' === $fictop_ct_display_format ) : ?>
											<!-- Searchable field -->
											<div class="fictop-custom-search-field" data-taxonomy="<?php echo esc_attr( $fictop_custom_taxonomy['slug'] ); ?>" data-taxonomy-id="<?php echo esc_attr( $fictop_custom_taxonomy['id'] ); ?>">
												<div class="fictop-pill-input-wrapper">
													<div class="fictop-selected-custom-terms fictop-pill-values" aria-live="polite">
														<?php foreach ( $fictop_custom_terms as $fictop_term ) : ?>
															<?php if ( in_array( (int) $fictop_term['id'], $fictop_current_term_ids, true ) ) : ?>
																<span class="fictop-pill-value" data-id="<?php echo esc_attr( $fictop_term['id'] ); ?>">
																	<span class="fictop-pill-value-text"><?php echo esc_html( $fictop_term['name'] ); ?></span>
																	<button type="button" class="fictop-pill-value-remove" aria-label="<?php esc_attr_e( 'Remove', 'fictopolis' ); ?>">&times;</button>
																	<input type="hidden" name="fictop_custom_<?php echo esc_attr( $fictop_custom_taxonomy['slug'] ); ?>[]" value="<?php echo esc_attr( $fictop_term['id'] ); ?>">
																</span>
															<?php endif; ?>
														<?php endforeach; ?>
													</div>
													<input
														type="text"
														class="fictop-input fictop-pill-input fictop-custom-search-input"
														autocomplete="off"
														placeholder="<?php printf( /* translators: %s: taxonomy name */ esc_attr__( 'Search %s...', 'fictopolis' ), esc_attr( strtolower( $fictop_custom_taxonomy['name'] ) ) ); ?>"
													/>
												</div>
												<div class="fictop-custom-search-results" role="listbox" aria-label="<?php printf( /* translators: %s: taxonomy name */ esc_attr__( '%s search results', 'fictopolis' ), esc_attr( $fictop_custom_taxonomy['name'] ) ); ?>"></div>
												<p class="description"><?php esc_html_e( 'Type at least 2 characters to search.', 'fictopolis' ); ?></p>
											</div>
										<?php else : ?>
											<!-- Grid (default for multi) -->
											<div class="fictop-checkboxes fictop-checkboxes-grid">
												<?php foreach ( $fictop_custom_terms as $fictop_term ) : ?>
													<?php $fictop_is_checked = in_array( (int) $fictop_term['id'], $fictop_current_term_ids, true ); ?>
													<label class="fictop-checkbox-label">
														<input type="checkbox" name="fictop_custom_<?php echo esc_attr( $fictop_custom_taxonomy['slug'] ); ?>[]" value="<?php echo esc_attr( $fictop_term['id'] ); ?>" class="fictop-checkbox" <?php checked( $fictop_is_checked ); ?>>
														<?php echo esc_html( $fictop_term['name'] ); ?>
													</label>
												<?php endforeach; ?>
											</div>
										<?php endif; ?>
									</div>
									<?php
								endforeach;
							endif;
							?>

							<?php
							// ========================================================================
							// WARNINGS AND TAGS SECTION (Phase 4.1)
							// ========================================================================
							?>

							<!-- Content Warnings -->
							<?php
							$fictop_enable_warnings = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_warnings', true ) : true;
							$fictop_enable_tags     = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_tags', true ) : true;

							$fictop_available_warnings = array();
							if ( $fictop_enable_warnings && class_exists( 'Fictop_Warnings' ) ) {
								$fictop_available_warnings = Fictop_Warnings::get_available_warnings();
							}
							$fictop_current_warnings = array();
							if ( $fictop_enable_warnings && $fictop_is_edit_mode && class_exists( 'Fictop_Warnings' ) ) {
								$fictop_story_warnings   = Fictop_Warnings::get_story_warnings( $fictop_story_id );
								$fictop_current_warnings = wp_list_pluck( $fictop_story_warnings, 'id' );
							}
							?>
							<?php if ( $fictop_enable_warnings && ! empty( $fictop_available_warnings ) ) : ?>
							<div class="fictop-form-field">
								<label><?php esc_html_e( 'Content Warnings', 'fictopolis' ); ?></label>
								<div class="multi-select fictop-warnings-multiselect" data-placeholder="<?php esc_attr_e( 'Select warnings...', 'fictopolis' ); ?>">
									<button type="button" class="multi-select__trigger" aria-haspopup="listbox">
										<?php esc_html_e( 'Select warnings...', 'fictopolis' ); ?>
									</button>
									<div class="multi-select__dropdown">
										<?php foreach ( $fictop_available_warnings as $fictop_warning ) : ?>
											<?php
											$fictop_is_checked         = isset( $_POST['fictop_story_warnings'] ) ? // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
												in_array( (int) $fictop_warning['id'], array_map( 'absint', (array) wp_unslash( $_POST['fictop_story_warnings'] ) ), true ) : // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
												( $fictop_is_edit_mode && in_array( (int) $fictop_warning['id'], array_map( 'absint', $fictop_current_warnings ), true ) );
											$fictop_age_class          = function_exists( 'fictop_get_age_badge_class' ) ? fictop_get_age_badge_class( $fictop_warning['min_age'], 'fictop-warning-age-' ) : 'fictop-warning-age-18-plus';
											$fictop_age_modifier_class = function_exists( 'fictop_get_age_badge_class' ) ? fictop_get_age_badge_class( $fictop_warning['min_age'] ) : 'is-age-18-plus';
											$fictop_age_label          = function_exists( 'fictop_get_age_display_label' ) ? fictop_get_age_display_label( $fictop_warning['min_age'], false ) : (string) $fictop_warning['min_age'];
											if ( '' === $fictop_age_label ) {
												$fictop_age_label = (string) $fictop_warning['min_age'];
											}
											?>
											<label class="fictop-warning-item <?php echo esc_attr( $fictop_age_class ); ?>" title="<?php echo esc_attr( $fictop_warning['description'] ); ?>">
												<input
													type="checkbox"
													name="fictop_story_warnings[]"
													value="<?php echo esc_attr( $fictop_warning['id'] ); ?>"
													class="fictop-checkbox"
													<?php checked( $fictop_is_checked ); ?>
												/>
												<span class="fictop-warning-name"><?php echo esc_html( $fictop_warning['name'] ); ?></span>
												<span class="fictop-badge fictop-badge--age <?php echo esc_attr( $fictop_age_modifier_class ); ?>"><?php echo esc_html( $fictop_age_label ); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								</div>
								<p class="description">
								<?php
								if ( Fictop_Warnings::get_max_warnings() ) {
									/* translators: %d: number of content warnings. */
									echo esc_html( sprintf( __( 'Maximum number of content warnings: %d.', 'fictopolis' ), Fictop_Warnings::get_max_warnings() ) ) . ' ';
								}
								esc_html_e( 'Select content warnings that apply to your story. Warnings affect the minimum age rating.', 'fictopolis' );
								?>
								</p>
							</div>
							<?php endif; ?>

							<!-- Visible Tags -->
							<?php
							$fictop_current_visible_tags = array();
							if ( $fictop_enable_tags && $fictop_is_edit_mode && function_exists( 'fictop_get_visible_tags' ) ) {
								$fictop_current_visible_tags = fictop_get_visible_tags( $fictop_story_id );
							}
							$fictop_visible_tags_value = isset( $_POST['fictop_visible_tags'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_visible_tags'] ) ) : implode( ', ', $fictop_current_visible_tags ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
							?>
							<?php if ( $fictop_enable_tags ) : ?>
								<div class="fictop-form-field">
									<label for="fictop_visible_tags_input"><?php esc_html_e( 'Visible Tags', 'fictopolis' ); ?></label>
									<div class="fictop-tags-input-wrapper">
										<div class="fictop-pill-values fictop-tags-pills" data-target="fictop_visible_tags" aria-live="polite"></div>
										<input
											type="text"
											id="fictop_visible_tags_input"
											class="fictop-tags-typing"
											placeholder="<?php esc_attr_e( 'Type a tag and press Enter or comma...', 'fictopolis' ); ?>"
											data-max-tags="<?php echo esc_attr( fictop_get_max_tags( 'visible' ) ); ?>"
											data-target="fictop_visible_tags"
										/>
									</div>
									<input
										type="hidden"
										id="fictop_visible_tags"
										name="fictop_visible_tags"
										value="<?php echo esc_attr( $fictop_visible_tags_value ); ?>"
									/>
									<p class="description">
										<?php
										if ( fictop_get_max_tags( 'visible' ) ) {
											/* translators: %d: Maximum number of visible tags */
											echo esc_html( sprintf( __( 'Maximum number of tags: %d.', 'fictopolis' ), fictop_get_max_tags( 'visible' ) ) ) . ' ';
										}
										esc_html_e( 'Add tags to further help classify your story. Press Enter or comma to add each tag.', 'fictopolis' );
										?>
									</p>
								</div>
							<?php endif; ?>

							<!-- Invisible Tags (for search only) -->
							<?php
							$fictop_current_invisible_tags = array();
							if ( $fictop_enable_tags && $fictop_is_edit_mode && function_exists( 'fictop_get_invisible_tags' ) ) {
								$fictop_current_invisible_tags = fictop_get_invisible_tags( $fictop_story_id );
							}
							$fictop_invisible_tags_value = isset( $_POST['fictop_invisible_tags'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_invisible_tags'] ) ) : implode( ', ', $fictop_current_invisible_tags ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
							?>
							<?php if ( $fictop_enable_tags ) : ?>
								<div class="fictop-form-field">
									<label for="fictop_invisible_tags_input"><?php esc_html_e( 'Search Tags (Hidden)', 'fictopolis' ); ?></label>
									<div class="fictop-tags-input-wrapper">
										<div class="fictop-pill-values fictop-tags-pills" data-target="fictop_invisible_tags" aria-live="polite"></div>
										<input
											type="text"
											id="fictop_invisible_tags_input"
											class="fictop-tags-typing"
											placeholder="<?php esc_attr_e( 'Type a tag and press Enter or comma...', 'fictopolis' ); ?>"
											data-max-tags="<?php echo esc_attr( fictop_get_max_tags( 'invisible' ) ); ?>"
											data-target="fictop_invisible_tags"
										/>
									</div>
									<input
										type="hidden"
										id="fictop_invisible_tags"
										name="fictop_invisible_tags"
										value="<?php echo esc_attr( $fictop_invisible_tags_value ); ?>"
									/>
									<p class="description">
										<?php
										if ( fictop_get_max_tags( 'invisible' ) ) {
											/* translators: %d: Maximum number of invisible tags */
											echo esc_html( sprintf( __( 'Maximum number of search tags: %d.', 'fictopolis' ), fictop_get_max_tags( 'invisible' ) ) ) . ' ';
										}
										esc_html_e( 'These tags will not be visible, but they will help your story appear in search results when someone looks for them. Press Enter or a comma to add each tag.', 'fictopolis' );
										?>
									</p>
								</div>
							<?php endif; ?>

							<?php if ( $fictop_can_edit_publish_date ) : ?>
								<div class="fictop-form-field">
									<label for="fictop_story_publish_date"><?php esc_html_e( 'Publication Date', 'fictopolis' ); ?></label>
									<input
										type="date"
										id="fictop_story_publish_date"
										name="fictop_story_publish_date"
										class="fictop-input"
										max="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"
										value="<?php echo esc_attr( $fictop_story_publish_date ); ?>"
									/>
									<p class="description"><?php esc_html_e( 'Changing this date does not count as a update for inactivity status.', 'fictopolis' ); ?></p>
								</div>
							<?php endif; ?>

							<?php if ( class_exists( 'Fictop_Licence' ) && Fictop_Licence::is_enabled() ) : ?>
								<div class="fictop-form-field fictop-licence-field">
									<label><?php esc_html_e( 'Licence', 'fictopolis' ); ?></label>
									<select id="fictop_story_licence_type" class="fictop-select fictop-licence-select">
										<option value="all-rights-reserved" <?php selected( $fictop_story_licence_type, 'all-rights-reserved' ); ?>><?php esc_html_e( 'All Rights Reserved', 'fictopolis' ); ?></option>
										<option value="creative-commons" <?php selected( $fictop_story_licence_type, 'creative-commons' ); ?>><?php esc_html_e( 'Creative Commons', 'fictopolis' ); ?></option>
										<option value="public-domain" <?php selected( $fictop_story_licence_type, 'public-domain' ); ?>><?php esc_html_e( 'Public Domain / CC0', 'fictopolis' ); ?></option>
									</select>

									<div class="fictop-licence-details" aria-live="polite">
										<div class="fictop-licence-detail<?php echo 'all-rights-reserved' === $fictop_story_licence_type ? ' is-active' : ''; ?>" data-licence-detail="all-rights-reserved">
											<h4><?php esc_html_e( 'All Rights Reserved', 'fictopolis' ); ?></h4>
											<p class="description fictop-licence-explanation"><?php esc_html_e( 'People can read it here, but they cannot repost, translate, adapt, or sell it without asking you first.', 'fictopolis' ); ?></p>
											<p class="description fictop-licence-warning"><?php esc_html_e( 'Use this when you want to keep full control over reuse.', 'fictopolis' ); ?></p>
										</div>

										<div class="fictop-licence-detail<?php echo $fictop_is_cc ? ' is-active' : ''; ?>" data-licence-detail="creative-commons">
											<h4><?php esc_html_e( 'Creative Commons', 'fictopolis' ); ?></h4>
											<p class="description fictop-licence-explanation"><?php esc_html_e( 'You choose what others are allowed to do with your text, and the site maps those choices to the correct CC licence below.', 'fictopolis' ); ?></p>

											<div id="fictop-cc-toggles" class="fictop-cc-toggles" style="display: <?php echo $fictop_is_cc ? 'block' : 'none'; ?>;">
												<div class="fictop-cc-toggle-row">
													<span class="fictop-cc-toggle-label">
														<?php esc_html_e( 'Allow reposting / sharing (with credit)', 'fictopolis' ); ?>
													</span>
													<span class="fictop-cc-toggle-value fictop-cc-always-on"><?php esc_html_e( 'Always on', 'fictopolis' ); ?></span>
												</div>

												<div class="fictop-cc-toggle-row">
													<label for="fictop_cc_commercial">
														<?php esc_html_e( 'Allow commercial use?', 'fictopolis' ); ?>
														<span class="fictop-tooltip" title="<?php esc_attr_e( 'Commercial = someone can make money from it. For example: selling it, putting it behind a paywall, printing it, or monetizing videos/audiobooks with ads/sponsors.', 'fictopolis' ); ?>">(?)</span>
													</label>
													<select id="fictop_cc_commercial" class="fictop-select fictop-select-inline">
														<option value="yes"><?php esc_html_e( 'Yes', 'fictopolis' ); ?></option>
														<option value="no"><?php esc_html_e( 'No', 'fictopolis' ); ?></option>
													</select>
												</div>

												<div class="fictop-cc-toggle-row">
													<label for="fictop_cc_modifications">
														<?php esc_html_e( 'Allow modifications?', 'fictopolis' ); ?>
														<span class="fictop-tooltip" title="<?php esc_attr_e( 'This includes translating, rewriting, making an audio version, or using it as a base.', 'fictopolis' ); ?>">(?)</span>
													</label>
													<select id="fictop_cc_modifications" class="fictop-select fictop-select-inline">
														<option value="yes"><?php esc_html_e( 'Yes', 'fictopolis' ); ?></option>
														<option value="no"><?php esc_html_e( 'No', 'fictopolis' ); ?></option>
													</select>
												</div>

												<div class="fictop-cc-toggle-row" id="fictop-cc-sharealike-row">
													<label for="fictop_cc_sharealike">
														<?php esc_html_e( 'Require ShareAlike?', 'fictopolis' ); ?>
														<span class="fictop-tooltip" title="<?php esc_attr_e( 'If someone adapts your work, they must share it under the same rules.', 'fictopolis' ); ?>">(?)</span>
													</label>
													<select id="fictop_cc_sharealike" class="fictop-select fictop-select-inline">
														<option value="no"><?php esc_html_e( 'No', 'fictopolis' ); ?></option>
														<option value="yes"><?php esc_html_e( 'Yes', 'fictopolis' ); ?></option>
													</select>
												</div>

												<p class="description fictop-cc-result">
													<?php esc_html_e( 'Selected licence:', 'fictopolis' ); ?>
													<strong id="fictop-cc-result-label">CC BY</strong>
												</p>
											</div>
										</div>

										<div class="fictop-licence-detail<?php echo 'public-domain' === $fictop_story_licence_type ? ' is-active' : ''; ?>" data-licence-detail="public-domain">
											<h4><?php esc_html_e( 'Public Domain / CC0', 'fictopolis' ); ?></h4>
											<p class="description fictop-licence-explanation"><?php esc_html_e( 'Anyone can copy, remix, repost, translate, and even sell it without asking you first.', 'fictopolis' ); ?></p>
											<p class="description fictop-licence-warning"><?php esc_html_e( 'Only choose this if you truly do not care how it is used.', 'fictopolis' ); ?></p>
										</div>
									</div>

									<input type="hidden" id="fictop_story_licence" name="fictop_story_licence" value="<?php echo esc_attr( $fictop_story_licence ); ?>">

									<p class="description fictop-licence-footer"><?php esc_html_e( 'This controls rights over your original text. It doesn\'t give anyone rights over the original fandom/characters.', 'fictopolis' ); ?></p>
									<p class="description fictop-licence-hint"><?php esc_html_e( 'Not sure? Pick All Rights Reserved.', 'fictopolis' ); ?></p>
								</div>
							<?php endif; ?>

							<!-- Enable Comments -->
							<?php
							$fictop_comments_enabled = $fictop_is_edit_mode ? get_post_meta( $fictop_story_id, '_fictop_comments_enabled', true ) : '1';
							if ( '' === $fictop_comments_enabled ) {
								$fictop_comments_enabled = '1';
							}
							if ( isset( $_POST['fictop_comments_enabled'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
								$fictop_comments_enabled = '1';
							} elseif ( ! empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
								$fictop_comments_enabled = '0';
							}
							$fictop_global_comments = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_comments', true ) : true;
							?>
							<div class="fictop-form-field fictop-comment-option">
								<div class="fictop-comment-toggle-row">
									<label for="fictop_comments_enabled" class="fictop-comment-toggle-label">
										<?php esc_html_e( 'Comments', 'fictopolis' ); ?>
									</label>
									<label class="fictop-switch fictop-comment-switch<?php echo ! $fictop_global_comments ? ' is-disabled' : ''; ?>">
										<input
											type="checkbox"
											id="fictop_comments_enabled"
											name="fictop_comments_enabled"
											value="1"
											<?php checked( '1', $fictop_comments_enabled ); ?>
											<?php disabled( ! $fictop_global_comments ); ?>
										/>
										<span class="fictop-slider round" aria-hidden="true">
											<span class="fictop-slider-state fictop-slider-state-off"><?php esc_html_e( 'Off', 'fictopolis' ); ?></span>
											<span class="fictop-slider-state fictop-slider-state-on"><?php esc_html_e( 'On', 'fictopolis' ); ?></span>
										</span>
									</label>
								</div>
								<?php if ( ! $fictop_global_comments ) : ?>
									<input type="hidden" name="fictop_comments_enabled" value="<?php echo esc_attr( $fictop_comments_enabled ); ?>" />
									<p class="description"><?php esc_html_e( 'Comments are disabled globally by the site administrator.', 'fictopolis' ); ?></p>
								<?php else : ?>
									<p class="description"><?php esc_html_e( 'Allow comments on this story and its chapters. You can disable comments on individual chapters.', 'fictopolis' ); ?></p>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<!-- Hidden fields -->
					<?php if ( $fictop_is_edit_mode ) : ?>
						<input type="hidden" name="fictop_story_id" value="<?php echo esc_attr( $fictop_story_id ); ?>" />
					<?php endif; ?>
					<input type="hidden" name="fictop_story_form_mode" value="<?php echo esc_attr( $fictop_form_mode ); ?>" />

					<!-- Form Actions -->
					<div class="fictop-form-actions">
						<?php if ( ! $fictop_is_edit_mode ) : ?>
							<button type="submit" name="fictop_form_action" value="add_chapter" class="fictop-button">
								<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Add Chapter', 'fictopolis' ), 'dashicons-plus-alt2' ) ); ?>
							</button>
							<button type="submit" name="fictop_form_action" value="save_draft" class="fictop-button secondary">
								<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Save', 'fictopolis' ), 'dashicons-yes-alt' ) ); ?>
							</button>
							<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-form-leave"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></a>
							<p class="fictop-form-note"><?php esc_html_e( 'Without chapters, the story is saved but only you see it.', 'fictopolis' ); ?></p>
						<?php else : ?>
							<?php
							$fictop_is_published           = 'publish' === get_post_status( $fictop_story_id );
							$fictop_has_published_chapters = ! empty( Fictop_Validation::get_published_story_children( $fictop_story_id ) );
							$fictop_has_chapters           = $fictop_has_published_chapters || ! empty(
								get_posts(
									array(
										'post_type'      => 'fictopolis_chapter',
										'post_parent'    => $fictop_story_id,
										'post_status'    => array( 'draft', 'pending', 'future' ),
										'posts_per_page' => 1,
										'fields'         => 'ids',
									)
								)
							);
							?>

							<!-- Disabled until something changes -->
							<button type="submit" name="fictop_form_action" value="update" class="fictop-button" id="update-button" disabled>
								<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Save', 'fictopolis' ), 'dashicons-yes-alt' ) ); ?>
							</button>

							<?php if ( $fictop_is_correction ) : ?>
								<p class="fictop-form-note"><?php esc_html_e( 'Saving does not show the story to the readers.', 'fictopolis' ); ?></p>
							<?php elseif ( $fictop_is_published ) : ?>
								<button type="submit" name="fictop_form_action" value="save_draft" class="fictop-button secondary">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Hide Story', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
								</button>
								<a href="<?php echo esc_url( get_permalink( $fictop_story_id ) ); ?>" class="fictop-button secondary" target="_blank" rel="noopener noreferrer">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View', 'fictopolis' ), 'dashicons-external' ) ); ?>
								</a>
							<?php elseif ( $fictop_has_published_chapters ) : ?>
								<button type="submit" name="fictop_form_action" value="publish" class="fictop-button secondary">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Make Visible', 'fictopolis' ), 'dashicons-visibility' ) ); ?>
								</button>
							<?php else : ?>
								<p class="fictop-form-note">
									<span class="dashicons dashicons-hidden" aria-hidden="true"></span>
									<?php echo $fictop_has_chapters ? esc_html__( 'The story is saved, but it is not visible, because none of its chapters is visible yet.', 'fictopolis' ) : esc_html__( 'The story is saved, but it is not visible, because you have not added chapters yet.', 'fictopolis' ); ?>
								</p>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				</form>
			</div>
		</section>
	</div><!-- /.fictop-content-primary -->

	<!-- Help Sidebar (Create mode only) -->
	<?php if ( ! $fictop_is_edit_mode ) : ?>
		<?php
		$fictop_help_genres = array();
		$fictop_genre_terms = get_terms(
			array(
				'taxonomy'   => 'fictopolis_genre',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $fictop_genre_terms ) && ! empty( $fictop_genre_terms ) ) {
			foreach ( $fictop_genre_terms as $fictop_genre_term ) {
				$fictop_name = trim( (string) $fictop_genre_term->name );
				if ( '' === $fictop_name ) {
					continue;
				}

				$fictop_help_genres[] = array(
					'name'        => $fictop_name,
					'description' => trim( wp_strip_all_tags( (string) $fictop_genre_term->description ) ),
				);
			}
		}

		$fictop_help_warnings             = array();
		$fictop_warnings_enabled_for_help = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_warnings', true ) : true;
		if ( $fictop_warnings_enabled_for_help && class_exists( 'Fictop_Warnings' ) ) {
			$fictop_available_help_warnings = Fictop_Warnings::get_available_warnings();
			foreach ( (array) $fictop_available_help_warnings as $fictop_warning ) {
				$fictop_name = isset( $fictop_warning['name'] ) ? trim( (string) $fictop_warning['name'] ) : '';
				if ( '' === $fictop_name ) {
					continue;
				}

				$fictop_help_warnings[] = array(
					'name'        => $fictop_name,
					'description' => isset( $fictop_warning['description'] ) ? trim( wp_strip_all_tags( (string) $fictop_warning['description'] ) ) : '',
				);
			}
		}
		?>
	<aside class="fictop-content-sidebar" aria-labelledby="help-heading">
		<h2 id="help-heading"><?php esc_html_e( 'Tips & Guidelines', 'fictopolis' ); ?></h2>

		<!-- Tips for Good Story Titles -->
		<section class="fictop-content-section" class="fictop-help-widget" aria-labelledby="title-tips-heading">
			<h3 id="title-tips-heading">
				<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
				<?php esc_html_e( 'Tips for Good Story Titles', 'fictopolis' ); ?>
			</h3>
			<ul class="fictop-help-list">
				<li><?php esc_html_e( 'Make it memorable and unique', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Keep it concise (50-100 characters)', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Avoid generic titles like "Untitled"', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Consider including keywords from your story', 'fictopolis' ); ?></li>
			</ul>
		</section>

		<!-- Tips for Writing Good Introductions -->
		<section class="fictop-content-section" class="fictop-help-widget" aria-labelledby="intro-tips-heading">
			<h3 id="intro-tips-heading">
				<span class="dashicons dashicons-edit" aria-hidden="true"></span>
				<?php esc_html_e( 'Writing Good Story Descriptions', 'fictopolis' ); ?>
			</h3>
			<ul class="fictop-help-list">
				<li><?php esc_html_e( 'Hook readers with the first sentence', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Summarize the main plot without spoilers', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Mention key themes or genres', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Keep it between 100-300 words', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'If a non-finished story has no qualifying updates for 4 months, it is automatically marked as On Hiatus.', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'If a story has no qualifying updates for 10 months, it is automatically marked as Abandoned.', 'fictopolis' ); ?></li>
			</ul>
		</section>

		<!-- Genre Information -->
		<section class="fictop-content-section" class="fictop-help-widget" aria-labelledby="genre-tips-heading">
			<h3 id="genre-tips-heading">
				<span class="dashicons dashicons-category" aria-hidden="true"></span>
				<?php esc_html_e( 'Understanding Genres', 'fictopolis' ); ?>
			</h3>
			<?php if ( ! empty( $fictop_help_genres ) ) : ?>
				<ul class="fictop-help-list">
					<?php foreach ( $fictop_help_genres as $fictop_help_genre ) : ?>
						<li>
							<strong><?php echo esc_html( $fictop_help_genre['name'] ); ?>:</strong>
							<?php echo '' !== $fictop_help_genre['description'] ? esc_html( $fictop_help_genre['description'] ) : esc_html__( 'No description provided yet.', 'fictopolis' ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="fictop-help-text"><?php esc_html_e( 'No active genres are currently available.', 'fictopolis' ); ?></p>
			<?php endif; ?>
		</section>

		<!-- Warning Information -->
		<section class="fictop-content-section" class="fictop-help-widget" aria-labelledby="warning-tips-heading">
			<h3 id="warning-tips-heading">
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<?php esc_html_e( 'Available Content Warnings', 'fictopolis' ); ?>
			</h3>
			<?php if ( ! empty( $fictop_help_warnings ) ) : ?>
				<ul class="fictop-help-list">
					<?php foreach ( $fictop_help_warnings as $fictop_help_warning ) : ?>
						<li>
							<strong><?php echo esc_html( $fictop_help_warning['name'] ); ?>:</strong>
							<?php echo '' !== $fictop_help_warning['description'] ? esc_html( $fictop_help_warning['description'] ) : esc_html__( 'No description provided yet.', 'fictopolis' ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="fictop-help-text"><?php esc_html_e( 'No active warnings are currently available.', 'fictopolis' ); ?></p>
			<?php endif; ?>
		</section>

		<!-- Back to Dashboard Link -->
		<div class="fictop-help-footer">
			<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button-link">
				<span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
			</a>
		</div>
	</aside>
	<?php endif; ?>
	</div><!-- /.fictop-content-layout -->

	<!-- Chapters Management Section (Edit mode only) — outside the column layout -->
	<?php if ( $fictop_is_edit_mode ) : ?>
		<?php $fictop_add_chapter_url = fictop_get_edit_chapter_url( 0, $fictop_story_id ); ?>
	<section class="fictop-content-section fictop-chapters-section" aria-labelledby="chapters-heading">
		<div class="fictop-section-header">
			<h2 id="chapters-heading"><?php esc_html_e( 'Chapters', 'fictopolis' ); ?></h2>
		</div>

	<!-- Chapters List -->
	<div class="fictop-chapters-list">
		<?php
		// Get all chapters for this story
		$fictop_chapters_args = array(
			'post_type'      => 'fictopolis_chapter',
			'post_parent'    => $fictop_story_id,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
		);

		$fictop_chapters_query = new WP_Query( $fictop_chapters_args );
		$fictop_chapters       = $fictop_chapters_query->posts;

		// Sort chapters by chapter number
		if ( ! empty( $fictop_chapters ) ) {
			usort(
				$fictop_chapters,
				function ( $a, $b ) {
					$number_a = get_post_meta( $a->ID, '_fictop_chapter_number', true );
					$number_b = get_post_meta( $b->ID, '_fictop_chapter_number', true );

					// Convert to integers for proper comparison
					$number_a = absint( $number_a );
					$number_b = absint( $number_b );

					// Prologue (0) comes first, then regular chapters (1-999), then epilogue (1000+)
					return $number_a - $number_b;
				}
			);
		}

		if ( ! empty( $fictop_chapters ) ) :
			?>
			<div class="fictop-chapter-order-bar" id="chapter-order-bar" hidden>
				<p><?php esc_html_e( 'The new order is not saved yet. Saving it changes the numbers of the chapters and their links.', 'fictopolis' ); ?></p>
				<button type="button" class="fictop-button small" id="chapter-order-save"><?php esc_html_e( 'Save Order', 'fictopolis' ); ?></button>
				<button type="button" class="fictop-button small secondary" id="chapter-order-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
			</div>
			<span class="screen-reader-text" id="chapter-order-status" role="status"></span>
			<table class="fictop-table" role="table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Chapter #', 'fictopolis' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Title', 'fictopolis' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Visibility', 'fictopolis' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Word Count', 'fictopolis' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $fictop_chapters as $fictop_chapter ) :
						$fictop_chapter_id            = $fictop_chapter->ID;
						$fictop_chapter_type          = get_post_meta( $fictop_chapter_id, '_fictop_chapter_type', true );
						$fictop_stored_chapter_number = get_post_meta( $fictop_chapter_id, '_fictop_chapter_number', true );

						// Display chapter label based on type
						if ( 'prologue' === $fictop_chapter_type ) {
							$fictop_display_number = __( 'Prologue', 'fictopolis' );
						} elseif ( 'epilogue' === $fictop_chapter_type ) {
							$fictop_display_number = __( 'Epilogue', 'fictopolis' );
						} else {
							/* translators: %s: chapter number */
							$fictop_display_number = sprintf( __( 'Chapter %s', 'fictopolis' ), $fictop_stored_chapter_number );
						}

						// Get word count
						$fictop_content    = $fictop_chapter->post_content;
						$fictop_word_count = fictop_count_words( $fictop_content );

						// Get status
						$fictop_chapter_status         = $fictop_chapter->post_status;
						$fictop_is_chapter_blocked     = fictop_is_chapter_blocked( $fictop_chapter_id );
						$fictop_can_moderate_chapter   = function_exists( 'fictop_current_user_can_use_moderation_controls' ) && fictop_current_user_can_use_moderation_controls();
						$fictop_chapter_block_endpoint = admin_url( 'admin-post.php' );
						$fictop_status_labels          = array(
							'publish' => __( 'Visible', 'fictopolis' ),
							'draft'   => __( 'Hidden', 'fictopolis' ),
							'pending' => __( 'Pending', 'fictopolis' ),
							'future'  => __( 'Scheduled', 'fictopolis' ),
						);
						$fictop_status_label           = $fictop_is_chapter_blocked ? __( 'Blocked', 'fictopolis' ) : ( isset( $fictop_status_labels[ $fictop_chapter_status ] ) ? $fictop_status_labels[ $fictop_chapter_status ] : $fictop_chapter_status );
						$fictop_status_class           = $fictop_is_chapter_blocked ? 'blocked' : $fictop_chapter_status;
						$fictop_status_tone_class      = function_exists( 'fictop_get_badge_tone_for_status' ) ? fictop_get_badge_tone_for_status( $fictop_status_class ) : 'is-muted';
						?>
						<?php $fictop_is_movable = ! $fictop_is_correction && ! in_array( $fictop_chapter_type, array( 'prologue', 'epilogue' ), true ); ?>
						<tr class="fictop-chapter-row<?php echo $fictop_is_movable ? ' fictop-chapter-movable' : ''; ?>" data-chapter-id="<?php echo absint( $fictop_chapter_id ); ?>" data-post-status="<?php echo esc_attr( $fictop_chapter_status ); ?>">
							<td data-label="<?php esc_attr_e( 'Chapter #', 'fictopolis' ); ?>">
								<strong class="fictop-chapter-label"><?php echo esc_html( $fictop_display_number ); ?></strong>
								<?php if ( $fictop_is_movable ) : ?>
									<span class="fictop-chapter-move-buttons">
										<button type="button" class="fictop-button small fictop-move-chapter" data-offset="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: chapter title */ __( 'Move "%s" up', 'fictopolis' ), $fictop_chapter->post_title ) ); ?>" title="<?php esc_attr_e( 'Up', 'fictopolis' ); ?>"><?php echo wp_kses_post( fictop_get_button_icon_markup( 'dashicons-arrow-up-alt2' ) ); ?></button>
										<button type="button" class="fictop-button small fictop-move-chapter" data-offset="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: chapter title */ __( 'Move "%s" down', 'fictopolis' ), $fictop_chapter->post_title ) ); ?>" title="<?php esc_attr_e( 'Down', 'fictopolis' ); ?>"><?php echo wp_kses_post( fictop_get_button_icon_markup( 'dashicons-arrow-down-alt2' ) ); ?></button>
									</span>
								<?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Title', 'fictopolis' ); ?>">
								<?php echo esc_html( $fictop_chapter->post_title ); ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Visibility', 'fictopolis' ); ?>">
								<span class="fictop-badge fictop-badge--status <?php echo esc_attr( $fictop_status_tone_class ); ?> fictop-status-<?php echo esc_attr( $fictop_status_class ); ?>" data-badge-type="status" data-badge-scope="chapter-row-status" data-status="<?php echo esc_attr( $fictop_status_class ); ?>">
									<?php echo esc_html( $fictop_status_label ); ?>
								</span>
								<?php if ( 'future' === $fictop_chapter_status && ! $fictop_is_chapter_blocked ) : ?>
									<small class="fictop-chapter-schedule"><?php echo esc_html( get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $fictop_chapter ) ); ?></small>
								<?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Word Count', 'fictopolis' ); ?>">
								<?php echo esc_html( number_format_i18n( $fictop_word_count ) ); ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Actions', 'fictopolis' ); ?>">
								<div class="fictop-actions-buttons">
									<?php if ( $fictop_can_moderate_chapter ) : ?>
										<a href="<?php echo esc_url( fictop_get_edit_chapter_url( $fictop_chapter_id ) ); ?>" class="fictop-button small fictop-edit-button" aria-label="<?php esc_attr_e( 'Edit chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); ?>
										</a>
										<a href="<?php echo esc_url( get_permalink( $fictop_chapter_id ) ); ?>" class="fictop-button small" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'View chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View', 'fictopolis' ), 'dashicons-external' ) ); ?>
										</a>
										<?php if ( 'publish' === $fictop_chapter_status ) : ?>
											<button type="button" class="fictop-button small fictop-button-warning fictop-hide-chapter" data-chapter-id="<?php echo absint( $fictop_chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $fictop_chapter->post_title ); ?>" data-story-id="<?php echo absint( $fictop_story_id ); ?>" aria-label="<?php esc_attr_e( 'Hide chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Hide', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
											</button>
										<?php else : ?>
											<button type="button" class="fictop-button small fictop-button-primary fictop-publish-chapter" data-chapter-id="<?php echo absint( $fictop_chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $fictop_chapter->post_title ); ?>" aria-label="<?php esc_attr_e( 'Make chapter visible', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Make Visible', 'fictopolis' ), 'dashicons-visibility' ) ); ?>
											</button>
										<?php endif; ?>
										<?php if ( $fictop_is_chapter_blocked ) : ?>
											<form method="post" action="<?php echo esc_url( $fictop_chapter_block_endpoint ); ?>" class="fictop-inline-block-toggle fictop-chapter-block-toggle fictop-chapter-block-toggle--unblock">
												<input type="hidden" name="action" value="fictop_toggle_chapter_block">
												<input type="hidden" name="chapter_id" value="<?php echo esc_attr( $fictop_chapter_id ); ?>">
												<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'fictop_toggle_chapter_block_' . $fictop_chapter_id ) ); ?>">
												<button type="submit" class="fictop-button small fictop-button-primary" aria-label="<?php esc_attr_e( 'Unblock chapter', 'fictopolis' ); ?>">
													<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Unblock', 'fictopolis' ), 'dashicons-unlock' ) ); ?>
												</button>
											</form>
										<?php else : ?>
											<button
												type="button"
												class="fictop-button small fictop-button-warning fictop-open-block-modal fictop-inline-block-toggle fictop-chapter-block-toggle"
												data-fictop-block-target-type="chapter"
												data-fictop-block-target-id="<?php echo absint( $fictop_chapter_id ); ?>"
												data-fictop-block-target-input="chapter_id"
												data-fictop-block-target-action="fictop_toggle_chapter_block"
												data-fictop-block-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_toggle_chapter_block_' . $fictop_chapter_id ) ); ?>"
												data-fictop-block-title="<?php echo esc_attr__( 'Block Chapter', 'fictopolis' ); ?>"
												data-fictop-block-warning="<?php echo esc_attr__( 'Choose a reason and optional details for the author before blocking this chapter.', 'fictopolis' ); ?>"
												data-fictop-block-submit-label="<?php echo esc_attr__( 'Block Chapter', 'fictopolis' ); ?>"
												aria-label="<?php esc_attr_e( 'Block chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Block', 'fictopolis' ), 'dashicons-lock' ) ); ?>
											</button>
										<?php endif; ?>
										<?php if ( fictop_current_user_can_delete_chapter( $fictop_chapter_id ) ) : ?>
											<button type="button" class="fictop-button small danger fictop-delete-chapter" data-chapter-id="<?php echo absint( $fictop_chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $fictop_chapter->post_title ); ?>" aria-label="<?php esc_attr_e( 'Delete chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Delete', 'fictopolis' ), 'dashicons-trash' ) ); ?>
											</button>
										<?php endif; ?>
									<?php elseif ( $fictop_is_correction || $fictop_is_chapter_blocked ) : ?>
										<?php if ( Fictop_Block_Review::can_correct( $fictop_chapter_id ) ) : ?>
											<a href="<?php echo esc_url( fictop_get_edit_chapter_url( $fictop_chapter_id ) ); ?>" class="fictop-button small fictop-edit-button" aria-label="<?php esc_attr_e( 'Correct the chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Correct', 'fictopolis' ), 'dashicons-edit' ) ); ?>
											</a>
										<?php endif; ?>
									<?php else : ?>
										<a href="<?php echo esc_url( fictop_get_edit_chapter_url( $fictop_chapter_id ) ); ?>" class="fictop-button small fictop-edit-button" aria-label="<?php esc_attr_e( 'Edit chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); ?>
										</a>
										<a href="<?php echo esc_url( get_permalink( $fictop_chapter_id ) ); ?>" class="fictop-button small" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'View chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View', 'fictopolis' ), 'dashicons-external' ) ); ?>
										</a>
										<?php if ( 'publish' === $fictop_chapter_status ) : ?>
											<button type="button" class="fictop-button small fictop-button-warning fictop-hide-chapter" data-chapter-id="<?php echo absint( $fictop_chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $fictop_chapter->post_title ); ?>" data-story-id="<?php echo absint( $fictop_story_id ); ?>" aria-label="<?php esc_attr_e( 'Hide chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Hide', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
											</button>
										<?php else : ?>
											<button type="button" class="fictop-button small fictop-button-primary fictop-publish-chapter" data-chapter-id="<?php echo absint( $fictop_chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $fictop_chapter->post_title ); ?>" aria-label="<?php esc_attr_e( 'Make chapter visible', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Make Visible', 'fictopolis' ), 'dashicons-visibility' ) ); ?>
											</button>
										<?php endif; ?>
										<button type="button" class="fictop-button small danger fictop-delete-chapter" data-chapter-id="<?php echo absint( $fictop_chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $fictop_chapter->post_title ); ?>" aria-label="<?php esc_attr_e( 'Delete chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Delete', 'fictopolis' ), 'dashicons-trash' ) ); ?>
										</button>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php
			wp_reset_postdata();
		else :
			?>
			<p class="fictop-chapters-empty"><?php esc_html_e( 'There are no chapters yet.', 'fictopolis' ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $fictop_add_chapter_url && ! $fictop_is_correction ) : ?>
			<a href="<?php echo esc_url( $fictop_add_chapter_url ); ?>" class="fictop-add-chapter-row">
				<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
				<?php esc_html_e( 'Add Chapter', 'fictopolis' ); ?>
			</a>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<!-- Breadcrumb Navigation (Bottom) -->
<?php
fictop_render_breadcrumb(
	'edit-story',
	array(
		'story_id'     => $fictop_story_id,
		'story_title'  => $fictop_story_title,
		'is_edit_mode' => $fictop_is_edit_mode,
		'position'     => 'bottom',
	)
);
?>

<?php
fictop_enqueue_script(
	'fictopolis-story-form',
	array( 'fictopolis-frontend', 'fictopolis-form-modals' ),
	'fictopStoryForm',
	array(
		'isEditMode'            => $fictop_is_edit_mode,
		'termSearchUrl'         => rest_url( 'fictopolis/v1/custom-terms/search' ),
		'nonceWpRest'           => wp_create_nonce( 'wp_rest' ),
		'ajaxUrl'               => admin_url( 'admin-ajax.php' ),
		'storyId'               => $fictop_story_id,
		'nonceReorderChapters'  => wp_create_nonce( 'fictop_reorder_chapters' ),
		'nonceCheckLastChapter' => wp_create_nonce( 'fictop_check_last_chapter' ),
		'nonceHideChapter'      => wp_create_nonce( 'fictop_hide_chapter' ),
		'noncePublishChapter'   => wp_create_nonce( 'fictop_publish_chapter' ),
		'nonceDeleteChapter'    => wp_create_nonce( 'fictop_delete_chapter' ),
	)
);
?>
